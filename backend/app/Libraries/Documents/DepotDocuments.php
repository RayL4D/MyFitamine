<?php

namespace App\Libraries\Documents;

use Config\Database;

/**
 * Accès aux données de la partie Documents. Toutes les requêtes SQL du module sont ici.
 * Les personnes et les groupes viennent du socle commun (vue_adherents, groupes, groupe_membres).
 */
class DepotDocuments
{
    private $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    private function maintenant(): string
    {
        return date('Y-m-d H:i:s');
    }

    // ---------- Personnes et groupes (socle) ----------

    /** Adhérent·e actif·ve avec ses groupes, ou null */
    public function adherent(int $id): ?array
    {
        $ligne = $this->db->table('vue_adherents')->where('id', $id)->get()->getRowArray();

        return $ligne ? $this->completerAdherent($ligne) : null;
    }

    /** Tous les adhérent·es actif·ves (« Connecté en tant que » de la démo) */
    public function adherents(): array
    {
        $lignes = $this->db->table('vue_adherents')->orderBy('id')->get()->getResultArray();

        return array_map([$this, 'completerAdherent'], $lignes);
    }

    private function completerAdherent(array $a): array
    {
        $groupes = $this->db->table('groupe_membres')->select('groupe_id')->where('adherent_id', $a['id'])->get()->getResultArray();
        $resp    = $this->db->table('groupes')->select('id')->where('responsable_id', $a['id'])->get()->getResultArray();

        return [
            'id'            => (int) $a['id'],
            'prenom'        => $a['prenom'],
            'nom'           => $a['nom'],
            'estBureau'     => (bool) $a['est_bureau'],
            'estMineur'     => (bool) $a['est_mineur'],
            'droitImage'    => (bool) $a['droit_image'],
            'groupes'       => array_map('intval', array_column($groupes, 'groupe_id')),
            'responsableDe' => array_map('intval', array_column($resp, 'id')),
        ];
    }

    public function groupes(): array
    {
        return array_map(static fn ($g) => ['id' => (int) $g['id'], 'nom' => $g['nom']],
            $this->db->table('groupes')->select('id, nom')->orderBy('id')->get()->getResultArray());
    }

    /** Membres de l'espace concerné qui n'ont pas donné leur droit à l'image */
    public function sansDroitImage(string $portee, ?int $idGroupe): array
    {
        $requete = $this->db->table('vue_adherents a')->select('a.id, a.prenom, a.nom, a.est_mineur')->where('a.droit_image', 0);

        $portee === 'groupe' && $requete->join('groupe_membres m', 'm.adherent_id = a.id')->where('m.groupe_id', (int) $idGroupe);
        $portee === 'bureau' && $requete->where('a.est_bureau', 1);

        return array_map(static fn ($p) => [
            'id'     => (int) $p['id'],
            'nom'    => $p['prenom'] . ' ' . $p['nom'],
            'mineur' => (bool) $p['est_mineur'],
        ], $requete->orderBy('a.nom')->get()->getResultArray());
    }

    // ---------- Documents ----------

    /** Document (même dans la corbeille), ou null */
    public function document(int $id): ?array
    {
        return $this->db->table('documents')->where('id', $id)->get()->getRowArray();
    }

    public function documentsActifs(): array
    {
        return $this->db->table('documents')->where('deleted_at', null)->orderBy('updated_at', 'DESC')->get()->getResultArray();
    }

    public function corbeille(): array
    {
        return $this->db->table('documents')->where('deleted_at IS NOT NULL')->orderBy('deleted_at', 'DESC')->get()->getResultArray();
    }

    public function ajouterDocument(string $titre, string $portee, ?int $idGroupe, int $idAuteur, bool $officiel, ?string $typeOfficiel): int
    {
        $this->db->table('documents')->insert([
            'titre'         => $titre,
            'portee'        => $portee,
            'groupe_id'     => $idGroupe,
            'auteur_id'     => $idAuteur,
            'est_officiel'  => $officiel ? 1 : 0,
            'type_officiel' => $typeOfficiel,
            'created_at'    => $this->maintenant(),
            'updated_at'    => $this->maintenant(),
        ]);

        return (int) $this->db->insertID();
    }

    public function toucher(int $idDocument): void
    {
        $this->db->table('documents')->where('id', $idDocument)->update(['updated_at' => $this->maintenant()]);
    }

    public function mettreCorbeille(int $idDocument): void
    {
        $this->db->table('documents')->where('id', $idDocument)->update(['deleted_at' => $this->maintenant()]);
    }

    public function restaurer(int $idDocument): void
    {
        $this->db->table('documents')->where('id', $idDocument)->update(['deleted_at' => null]);
    }

    // ---------- Versions ----------

    public function versions(int $idDocument): array
    {
        return $this->db->table('document_versions v')
            ->select('v.*, a.prenom AS auteur_prenom, a.nom AS auteur_nom, i.prenom AS verif_prenom, i.nom AS verif_nom')
            ->join('adherents a', 'a.id = v.auteur_id', 'left')
            ->join('adherents i', 'i.id = v.image_verifiee_par', 'left')
            ->where('v.document_id', $idDocument)
            ->orderBy('v.numero', 'ASC')
            ->get()->getResultArray();
    }

    /** Une version précise, ou la plus récente si $numero vaut null */
    public function version(int $idDocument, ?int $numero): ?array
    {
        $requete = $this->db->table('document_versions')->where('document_id', $idDocument);
        $numero === null ? $requete->orderBy('numero', 'DESC') : $requete->where('numero', $numero);

        return $requete->get(1)->getRowArray();
    }

    public function prochainNumero(int $idDocument): int
    {
        $ligne = $this->db->table('document_versions')->selectMax('numero')->where('document_id', $idDocument)->get()->getRowArray();

        return (int) ($ligne['numero'] ?? 0) + 1;
    }

    public function ajouterVersion(int $idDocument, int $numero, string $fichier, array $infos, int $idAuteur, string $commentaire, bool $imageVerifiee): void
    {
        $this->db->table('document_versions')->insert([
            'document_id'        => $idDocument,
            'numero'             => $numero,
            'fichier'            => $fichier,
            'nom_original'       => $infos['nom'],
            'mime'               => $infos['mime'],
            'taille'             => $infos['taille'],
            'auteur_id'          => $idAuteur,
            'commentaire'        => $commentaire,
            'image_verifiee_par' => $imageVerifiee ? $idAuteur : null,
            'image_verifiee_le'  => $imageVerifiee ? $this->maintenant() : null,
            'created_at'         => $this->maintenant(),
        ]);
    }

    // ---------- Demandes de suppression ----------

    private function requeteDemandes()
    {
        return $this->db->table('demandes_suppression d')
            ->select('d.*, doc.titre AS doc_titre, a.prenom AS demandeur_prenom, a.nom AS demandeur_nom')
            ->join('documents doc', 'doc.id = d.document_id')
            ->join('adherents a', 'a.id = d.demandeur_id')
            ->orderBy('d.created_at', 'DESC');
    }

    public function demande(int $id): ?array
    {
        return $this->requeteDemandes()->where('d.id', $id)->get()->getRowArray();
    }

    public function demandes(): array
    {
        return $this->requeteDemandes()->get()->getResultArray();
    }

    public function demandesDe(int $idAdherent): array
    {
        return $this->requeteDemandes()->where('d.demandeur_id', $idAdherent)->get()->getResultArray();
    }

    /** Demandes encore ouvertes (en attente ou corrigées) sur un document */
    public function demandesEnCours(int $idDocument): array
    {
        return $this->requeteDemandes()->where('d.document_id', $idDocument)->whereIn('d.statut', ['en_attente', 'corrigee'])->get()->getResultArray();
    }

    public function aDejaDemande(int $idDocument, int $idAdherent): bool
    {
        return $this->db->table('demandes_suppression')
            ->where(['document_id' => $idDocument, 'demandeur_id' => $idAdherent, 'statut' => 'en_attente'])
            ->countAllResults() > 0;
    }

    /** Masqué : une demande « données personnelles » a dépassé les 7 jours sans réponse */
    public function estMasque(int $idDocument): bool
    {
        return $this->db->table('demandes_suppression')
            ->where(['document_id' => $idDocument, 'motif' => 'donnees_personnelles', 'statut' => 'en_attente'])
            ->where('date_limite <', date('Y-m-d'))
            ->countAllResults() > 0;
    }

    public function ajouterDemande(int $idDocument, int $idAdherent, string $motif, string $explication, int $delaiJours): void
    {
        $this->db->table('demandes_suppression')->insert([
            'document_id'  => $idDocument,
            'demandeur_id' => $idAdherent,
            'motif'        => $motif,
            'explication'  => $explication,
            'statut'       => 'en_attente',
            'date_limite'  => date('Y-m-d', strtotime("+{$delaiJours} days")),
            'created_at'   => $this->maintenant(),
        ]);
    }

    public function traiterDemande(int $id, string $statut, string $reponse, int $idBureau): void
    {
        $this->db->table('demandes_suppression')->where('id', $id)->update([
            'statut' => $statut, 'reponse' => $reponse, 'traitee_par' => $idBureau, 'traitee_le' => $this->maintenant(),
        ]);
    }

    /** Toutes les demandes ouvertes d'un document passent au même statut, avec la même réponse */
    public function fermerDemandes(int $idDocument, string $statut, string $reponse, int $idBureau): void
    {
        $this->db->table('demandes_suppression')
            ->where('document_id', $idDocument)
            ->whereIn('statut', ['en_attente', 'corrigee'])
            ->update(['statut' => $statut, 'reponse' => $reponse, 'traitee_par' => $idBureau, 'traitee_le' => $this->maintenant()]);
    }

    /** Une version corrigée a été publiée : les demandes en attente passent en « corrigée » */
    public function marquerCorrigees(int $idDocument, string $reponse): void
    {
        $this->db->table('demandes_suppression')
            ->where(['document_id' => $idDocument, 'statut' => 'en_attente'])
            ->update(['statut' => 'corrigee', 'reponse' => $reponse]);
    }

    // ---------- Journal ----------

    public function journaliser(?int $idDocument, string $titre, int $idAdherent, string $action): void
    {
        $this->db->table('journal_documents')->insert([
            'document_id' => $idDocument,
            'doc_titre'   => $titre,
            'adherent_id' => $idAdherent,
            'action'      => $action,
            'created_at'  => $this->maintenant(),
        ]);
    }

    public function journal(int $limite): array
    {
        return $this->db->table('journal_documents j')
            ->select('j.*, a.prenom, a.nom')
            ->join('adherents a', 'a.id = j.adherent_id', 'left')
            ->orderBy('j.id', 'DESC')
            ->get($limite)->getResultArray();
    }

    // ---------- Transactions ----------

    public function debut(): void
    {
        $this->db->transStart();
    }

    public function fin(): void
    {
        $this->db->transComplete();
    }
}
