<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\Documents\GestionDocuments;

/**
 * Contrôleur HTTP de la partie Documents : transforme les requêtes en appels à la façade.
 *
 * Connexion simulée pour la démo : l'adhérent·e est donné·e par l'en-tête « X-Adherent-Id ».
 * En production, c'est la partie Adhésions (CodeIgniter Shield) qui fournira l'adhérent connecté.
 */
class Documents extends BaseController
{
    private GestionDocuments $documents;

    public function __construct()
    {
        $this->documents = new GestionDocuments();
    }

    // ---------- Consultation ----------

    /** GET /api/documents/adherents-demo : profils et groupes pour « Connecté en tant que » */
    public function adherentsDemo()
    {
        return $this->response->setJSON($this->documents->getAdherentsDemo());
    }

    /** GET /api/documents : documents visibles par l'adhérent connecté */
    public function index()
    {
        return $this->repondreDonnees($this->documents->getDocuments($this->adherentConnecte()));
    }

    /** GET /api/documents/{id} : détail (403 si l'adhérent n'y a pas accès, même par lien direct) */
    public function detail(int $idDocument)
    {
        return $this->repondreDonnees($this->documents->getDocument($this->adherentConnecte(), $idDocument));
    }

    /** GET /api/documents/sans-droit-image?portee=groupe&groupe_id=1 */
    public function sansDroitImage()
    {
        $idGroupe = $this->request->getGet('groupe_id');

        return $this->response->setJSON($this->documents->getSansDroitImage(
            (string) $this->request->getGet('portee'),
            $idGroupe !== null && $idGroupe !== '' ? (int) $idGroupe : null
        ));
    }

    /** GET /api/documents/{id}/telecharger?version=2 (sans version : la plus récente) */
    public function telecharger(int $idDocument)
    {
        $numero   = $this->request->getGet('version');
        $resultat = $this->documents->telecharger($this->adherentConnecte(), $idDocument, $numero ? (int) $numero : null);

        return $resultat['erreurs'] !== []
            ? $this->repondre($resultat['erreurs'])
            : $this->response
                ->setHeader('Content-Type', $resultat['version']['mime'])
                ->setHeader('Content-Disposition', "attachment; filename=\"document\"; filename*=UTF-8''" . rawurlencode($resultat['version']['nom_original']))
                ->setHeader('Cache-Control', 'no-store')
                ->setBody($resultat['contenu']);
    }

    /** GET /api/documents/mes-demandes */
    public function mesDemandes()
    {
        return $this->response->setJSON($this->documents->getMesDemandes($this->adherentConnecte()));
    }

    /** GET /api/documents/bureau/demandes | corbeille | journal (réservé au bureau) */
    public function bureau(string $quoi)
    {
        return $this->repondreDonnees($this->documents->getBureau($this->adherentConnecte(), $quoi));
    }

    // ---------- Actions ----------

    /**
     * POST /api/documents  (multipart/form-data)
     * titre, portee (club|groupe|bureau), groupe_id, officiel (0|1), type_officiel,
     * sans_sante (1), confirmation_image (0|1), fichier
     */
    public function deposer()
    {
        $groupe = $this->request->getPost('groupe_id');

        return $this->repondre($this->documents->deposer(
            $this->adherentConnecte(),
            (string) $this->request->getPost('titre'),
            (string) $this->request->getPost('portee'),
            $groupe !== null && $groupe !== '' ? (int) $groupe : null,
            $this->fichierEnvoye(),
            $this->request->getPost('officiel') === '1',
            (string) $this->request->getPost('type_officiel'),
            $this->request->getPost('sans_sante') === '1',
            $this->request->getPost('confirmation_image') === '1'
        ));
    }

    /** POST /api/documents/{id}/versions  (multipart) : fichier, commentaire, sans_sante, confirmation_image */
    public function publierVersion(int $idDocument)
    {
        return $this->repondre($this->documents->publierVersion(
            $this->adherentConnecte(),
            $idDocument,
            $this->fichierEnvoye(),
            (string) $this->request->getPost('commentaire'),
            $this->request->getPost('sans_sante') === '1',
            $this->request->getPost('confirmation_image') === '1'
        ));
    }

    /** POST /api/documents/{id}/demandes  corps JSON : { "motif": "erreur", "explication": "..." } */
    public function demanderSuppression(int $idDocument)
    {
        $corps = $this->request->getJSON(true) ?? [];

        return $this->repondre($this->documents->demanderSuppression(
            $this->adherentConnecte(), $idDocument, (string) ($corps['motif'] ?? ''), (string) ($corps['explication'] ?? '')
        ));
    }

    /** POST /api/documents/{id}/supprimer  corps JSON : { "motif": "..." } (bureau) */
    public function supprimer(int $idDocument)
    {
        $corps = $this->request->getJSON(true) ?? [];

        return $this->repondre($this->documents->supprimerDocument($this->adherentConnecte(), $idDocument, (string) ($corps['motif'] ?? '')));
    }

    /** POST /api/documents/{id}/restaurer (bureau) */
    public function restaurer(int $idDocument)
    {
        return $this->repondre($this->documents->restaurerDocument($this->adherentConnecte(), $idDocument));
    }

    /** POST /api/documents/demandes/{id}/refuser  corps JSON : { "reponse": "..." } (bureau) */
    public function refuser(int $idDemande)
    {
        $corps = $this->request->getJSON(true) ?? [];

        return $this->repondre($this->documents->refuserDemande($this->adherentConnecte(), $idDemande, (string) ($corps['reponse'] ?? '')));
    }

    /** POST /api/documents/demandes/{id}/accepter  corps JSON : { "reponse": "motif de la suppression" } (bureau) */
    public function accepter(int $idDemande)
    {
        $corps = $this->request->getJSON(true) ?? [];

        return $this->repondre($this->documents->accepterDemande($this->adherentConnecte(), $idDemande, (string) ($corps['reponse'] ?? '')));
    }

    /** POST /api/documents/demandes/{id}/cloturer (bureau, demande « corrigée ») */
    public function cloturer(int $idDemande)
    {
        return $this->repondre($this->documents->cloturerDemande($this->adherentConnecte(), $idDemande));
    }

    // ---------- Outils ----------

    /** Identifiant de l'en-tête X-Adherent-Id (0 si absent : la façade répond « adhérent inconnu ») */
    private function adherentConnecte(): int
    {
        return (int) $this->request->getHeaderLine('X-Adherent-Id');
    }

    /** Fichier reçu sous forme simple pour la façade, ou null */
    private function fichierEnvoye(): ?array
    {
        $fichier = $this->request->getFile('fichier');

        // Fichier refusé par PHP car plus gros que upload_max_filesize : on le signale comme trop lourd
        $tropLourd = $fichier !== null && in_array($fichier->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
        if ($tropLourd) {
            return ['nom' => $fichier->getClientName(), 'mime' => 'trop-lourd', 'taille' => PHP_INT_MAX, 'chemin' => ''];
        }

        return $fichier !== null && $fichier->isValid()
            ? [
                'nom'    => $fichier->getClientName(),
                'mime'   => $fichier->getMimeType(),
                'taille' => $fichier->getSize(),
                'chemin' => $fichier->getTempName(),
            ]
            : null;
    }

    /** 200 si tout va bien, 403 avec la liste des erreurs sinon */
    private function repondre(array $erreurs)
    {
        return $this->response
            ->setStatusCode($erreurs === [] ? 200 : 403)
            ->setJSON(['ok' => $erreurs === [], 'erreurs' => $erreurs]);
    }

    /** Lecture : les données (200), ou 403 avec les erreurs */
    private function repondreDonnees(array $resultat)
    {
        return $resultat['erreurs'] === []
            ? $this->response->setJSON($resultat['donnees'])
            : $this->repondre($resultat['erreurs']);
    }
}
