<?php

namespace App\Controllers\Api;

use App\Libraries\CurrentUser;
use App\Libraries\DocumentService;

class Documents extends BaseApi
{
    /** Document non supprimé, ou null */
    private function trouver(int $id): ?array
    {
        return $this->db->table('documents')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
    }

    // GET /api/documents
    public function index()
    {
        $user = CurrentUser::get();
        $rows = $this->db->table('documents')->where('deleted_at', null)->orderBy('updated_at', 'DESC')->get()->getResultArray();

        $docs = [];
        foreach ($rows as $d) {
            if ($this->svc->peutVoir($user, $d)) {
                $docs[] = $this->svc->formatDoc($d, $user);
            }
        }

        return $this->respond($docs);
    }

    // GET /api/documents/5
    public function show(int $id)
    {
        $user = CurrentUser::get();
        $doc  = $this->trouver($id);
        if (! $doc) {
            return $this->failNotFound('Document introuvable');
        }
        if (! $this->svc->peutVoir($user, $doc)) {
            return $this->failForbidden("Vous n'avez pas accès à ce document");
        }

        $json = $this->svc->formatDoc($doc, $user);

        // Le responsable / le bureau voient les demandes en cours sur ce document
        $json['demandesEnCours'] = [];
        if ($json['peutGerer']) {
            $rows = $this->svc->requeteDemandes()
                ->where('d.document_id', $id)
                ->whereIn('d.statut', ['en_attente', 'corrigee'])
                ->get()->getResultArray();
            $json['demandesEnCours'] = array_map([$this->svc, 'formatDemande'], $rows);
        }

        return $this->respond($json);
    }

    // GET /api/sans-droit-image?portee=groupe&groupe=1
    public function sansDroitImage()
    {
        $portee = (string) $this->request->getGet('portee');
        $groupe = $this->request->getGet('groupe');

        return $this->respond($this->svc->sansDroitImage($portee, $groupe !== null ? (int) $groupe : null));
    }

    // POST /api/documents (multipart : titre, portee, groupe, fichier, officiel, type_officiel, sans_sante, confirmation_image)
    public function create()
    {
        $user = CurrentUser::get();

        $ok = $this->validate([
            'titre'      => ['rules' => 'required|max_length[150]', 'errors' => ['required' => 'Le titre est obligatoire']],
            'portee'     => ['rules' => 'required|in_list[club,groupe,bureau]', 'errors' => ['in_list' => 'Portée invalide']],
            'fichier'    => ['rules' => DocumentService::REGLE_FICHIER, 'errors' => DocumentService::ERREURS_FICHIER],
            'sans_sante' => ['rules' => 'required|in_list[1]', 'errors' => [
                'required' => 'Coche la case : ce document ne contient pas de données médicales',
                'in_list'  => 'Coche la case : ce document ne contient pas de données médicales',
            ]],
        ]);
        if (! $ok) {
            return $this->erreurValidation();
        }

        $titre    = trim($this->request->getPost('titre'));
        $portee   = $this->request->getPost('portee');
        $groupe   = $portee === 'groupe' ? (int) $this->request->getPost('groupe') : null;
        $officiel = $this->request->getPost('officiel') === '1';
        $fichier  = $this->request->getFile('fichier');
        $image    = DocumentService::estImage($fichier->getClientName());
        $bureau   = $user['role'] === 'bureau';

        // Droits selon la portée
        if ($portee === 'bureau' && ! $bureau) {
            return $this->failForbidden("Seul le bureau peut déposer dans l'espace bureau");
        }
        if ($portee === 'club' && ! $bureau && ! $image) {
            return $this->failForbidden('Pour tout le club, seul le bureau publie des documents (les photos sont autorisées)');
        }
        if ($portee === 'groupe' && ! $bureau && ! in_array($groupe, $user['groupes'], true)) {
            return $this->failForbidden('Tu ne fais pas partie de ce groupe');
        }
        if ($officiel && ! $bureau) {
            return $this->failForbidden('Seul le bureau publie des documents officiels');
        }

        // Droit à l'image
        if ($image && $this->svc->sansDroitImage($portee, $groupe) !== [] && $this->request->getPost('confirmation_image') !== '1') {
            return $this->erreur("Coche la case pour confirmer que les personnes sans droit à l'image ne sont pas reconnaissables");
        }

        $maintenant = $this->maintenant();
        $this->db->transStart();

        $this->db->table('documents')->insert([
            'titre'         => $titre,
            'portee'        => $portee,
            'groupe_id'     => $groupe,
            'auteur_id'     => $user['id'],
            'officiel'      => $officiel ? 1 : 0,
            'type_officiel' => $officiel ? $this->request->getPost('type_officiel') : null,
            'created_at'    => $maintenant,
            'updated_at'    => $maintenant,
        ]);
        $docId = (int) $this->db->insertID();

        $this->ajouterVersion($docId, 1, $fichier, '', $image);
        $this->svc->log($docId, $titre, $image ? "Dépôt (droit à l'image vérifié)" : 'Dépôt');

        $this->db->transComplete();

        return $this->respondCreated(['id' => $docId]);
    }

    // POST /api/documents/5/versions (multipart : fichier, commentaire, sans_sante, confirmation_image)
    public function nouvelleVersion(int $id)
    {
        $user = CurrentUser::get();
        $doc  = $this->trouver($id);
        if (! $doc) {
            return $this->failNotFound('Document introuvable');
        }
        if (! $this->svc->peutGerer($user, $doc)) {
            return $this->failForbidden("Tu n'as pas le droit d'ajouter une version");
        }

        $ok = $this->validate([
            'fichier'     => ['rules' => DocumentService::REGLE_FICHIER, 'errors' => DocumentService::ERREURS_FICHIER],
            'commentaire' => ['rules' => 'required|min_length[3]', 'errors' => [
                'required'   => 'Explique ce qui change dans cette version',
                'min_length' => 'Explique ce qui change dans cette version',
            ]],
            'sans_sante' => ['rules' => 'required|in_list[1]', 'errors' => [
                'required' => 'Coche la case : ce document ne contient pas de données médicales',
                'in_list'  => 'Coche la case : ce document ne contient pas de données médicales',
            ]],
        ]);
        if (! $ok) {
            return $this->erreurValidation();
        }

        $fichier = $this->request->getFile('fichier');
        $image   = DocumentService::estImage($fichier->getClientName());
        $groupe  = $doc['groupe_id'] !== null ? (int) $doc['groupe_id'] : null;

        if ($image && $this->svc->sansDroitImage($doc['portee'], $groupe) !== [] && $this->request->getPost('confirmation_image') !== '1') {
            return $this->erreur("Coche la case pour confirmer que les personnes sans droit à l'image ne sont pas reconnaissables");
        }

        $numero = (int) $this->db->table('document_versions')->where('document_id', $id)->selectMax('numero')->get()->getRow()->numero + 1;

        $this->db->transStart();
        $this->ajouterVersion($id, $numero, $fichier, trim($this->request->getPost('commentaire')), $image);
        $this->db->table('documents')->where('id', $id)->update(['updated_at' => $this->maintenant()]);

        // Les demandes en attente passent en « corrigée »
        $this->db->table('demandes_suppression')
            ->where('document_id', $id)
            ->where('statut', 'en_attente')
            ->update(['statut' => 'corrigee', 'reponse' => "{$user['nom']} a publié une version corrigée (v{$numero})."]);

        $this->svc->log($id, $doc['titre'], "Nouvelle version (v{$numero})");
        $this->db->transComplete();

        return $this->respondCreated(['numero' => $numero]);
    }

    private function ajouterVersion(int $docId, int $numero, $fichier, string $commentaire, bool $image): void
    {
        $nomStocke = DocumentService::stocker(file_get_contents($fichier->getTempName()));

        $this->db->table('document_versions')->insert([
            'document_id'        => $docId,
            'numero'             => $numero,
            'fichier'            => $nomStocke,
            'nom_original'       => $fichier->getClientName(),
            'mime'               => $fichier->getMimeType(),
            'taille'             => $fichier->getSize(),
            'auteur_id'          => CurrentUser::id(),
            'commentaire'        => $commentaire,
            'image_verifiee_par' => $image ? CurrentUser::id() : null,
            'image_verifiee_le'  => $image ? $this->maintenant() : null,
            'created_at'         => $this->maintenant(),
        ]);
    }

    // GET /api/documents/5/telecharger?version=2 (sans version : la plus récente)
    public function telecharger(int $id)
    {
        $doc = $this->trouver($id);
        if (! $doc) {
            return $this->failNotFound('Document introuvable');
        }
        if (! $this->svc->peutVoir(CurrentUser::get(), $doc)) {
            return $this->failForbidden("Vous n'avez pas accès à ce document");
        }

        $b = $this->db->table('document_versions')->where('document_id', $id);
        $numero = $this->request->getGet('version');
        $numero ? $b->where('numero', (int) $numero) : $b->orderBy('numero', 'DESC');
        $version = $b->get(1)->getRowArray();
        if (! $version) {
            return $this->failNotFound('Version introuvable');
        }

        return $this->response
            ->setHeader('Content-Type', $version['mime'])
            // filename* : garde les accents du nom de fichier (ex : réunion.pdf)
            ->setHeader('Content-Disposition', 'attachment; filename="document"; filename*=UTF-8\'\'' . rawurlencode($version['nom_original']))
            ->setHeader('Cache-Control', 'no-store')
            ->setBody(DocumentService::lire($version['fichier']));
    }

    // POST /api/documents/5/supprimer (bureau uniquement, JSON : motif)
    public function supprimer(int $id)
    {
        if (! CurrentUser::estBureau()) {
            return $this->failForbidden('Seul le bureau peut supprimer directement');
        }
        $doc = $this->trouver($id);
        if (! $doc) {
            return $this->failNotFound('Document introuvable');
        }

        $motif = trim($this->donnees()['motif'] ?? '');
        if (mb_strlen($motif) < 10) {
            return $this->erreur('Indique le motif (10 caractères minimum)');
        }

        $this->db->table('documents')->where('id', $id)->update(['deleted_at' => $this->maintenant()]);
        $this->svc->fermerDemandes($id, 'acceptee', $motif); // le demandeur voit le motif du bureau
        $this->svc->log($id, $doc['titre'], "Suppression directe : {$motif}");

        return $this->respond(['ok' => true]);
    }
}
