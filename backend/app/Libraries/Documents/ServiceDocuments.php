<?php

namespace App\Libraries\Documents;

/**
 * Logique de la partie Documents : la façade lui délègue tout, pour rester sans conditions.
 * Chaque action vérifie d'abord (VerificateurDocuments), puis agit (DepotDocuments, CoffreFichiers)
 * et écrit une ligne dans le journal.
 */
class ServiceDocuments
{
    public const DELAI_BUREAU    = 7;  // jours pour répondre à une demande
    public const DUREE_CORBEILLE = 30; // jours dans la corbeille

    public function __construct(
        private DepotDocuments $depot,
        private VerificateurDocuments $verificateur,
        private CoffreFichiers $coffre
    ) {
    }

    // ---------- Consultation ----------

    public function adherentsDemo(): array
    {
        return ['adherents' => $this->depot->adherents(), 'groupes' => $this->depot->groupes()];
    }

    /** Documents visibles par l'adhérent : ['erreurs' => [], 'donnees' => [...]] */
    public function lister(int $idAdherent): array
    {
        $adherent = $this->depot->adherent($idAdherent);
        $erreurs  = $this->verificateur->verifierAdherent($adherent, ContexteErreur::CONSULTATION);
        $visibles = $erreurs === []
            ? array_filter($this->depot->documentsActifs(), fn ($d) => $this->verificateur->peutVoir($adherent, $d, $this->depot->estMasque((int) $d['id'])))
            : [];

        return ['erreurs' => $erreurs, 'donnees' => array_values(array_map(fn ($d) => $this->formatDocument($d, $adherent), $visibles))];
    }

    public function detail(int $idAdherent, int $idDocument): array
    {
        $adherent = $this->depot->adherent($idAdherent);
        $document = $this->depot->document($idDocument);
        $erreurs  = $this->verificateur->verifierConsultation($adherent, $document, $this->depot->estMasque($idDocument), ContexteErreur::CONSULTATION);

        if ($erreurs !== []) {
            return ['erreurs' => $erreurs, 'donnees' => null];
        }

        $json                    = $this->formatDocument($document, $adherent);
        $json['demandesEnCours'] = $json['peutGerer'] ? array_map([$this, 'formatDemande'], $this->depot->demandesEnCours($idDocument)) : [];

        return ['erreurs' => [], 'donnees' => $json];
    }

    public function sansDroitImage(string $portee, ?int $idGroupe): array
    {
        return $this->depot->sansDroitImage($portee, $idGroupe);
    }

    /** Fichier déchiffré à télécharger : ['erreurs', 'version', 'contenu'] */
    public function telecharger(int $idAdherent, int $idDocument, ?int $numero): array
    {
        $adherent = $this->depot->adherent($idAdherent);
        $document = $this->depot->document($idDocument);
        $erreurs  = $this->verificateur->verifierConsultation($adherent, $document, $this->depot->estMasque($idDocument), ContexteErreur::TELECHARGEMENT);
        $version  = $erreurs === [] ? $this->depot->version($idDocument, $numero) : null;
        $erreurs  = $erreurs === [] ? $this->verificateur->verifierVersion($version) : $erreurs;

        return [
            'erreurs' => $erreurs,
            'version' => $version,
            'contenu' => $erreurs === [] ? $this->coffre->lire($version['fichier']) : null,
        ];
    }

    // ---------- Dépôt et versions ----------

    /** @return Erreur[] */
    public function deposer(int $idAdherent, string $titre, string $portee, ?int $idGroupe, ?array $fichier,
        bool $officiel, string $typeOfficiel, bool $sansSante, bool $confirmationImage): array
    {
        $adherent  = $this->depot->adherent($idAdherent);
        $sansDroit = count($this->depot->sansDroitImage($portee, $idGroupe));
        $erreurs   = $this->verificateur->verifierDepot($adherent, $titre, $portee, $idGroupe, $fichier, $officiel, $sansSante, $confirmationImage, $sansDroit);

        if ($erreurs === []) {
            $image = VerificateurDocuments::estImage($fichier['nom']);
            $this->depot->debut();
            $idDocument = $this->depot->ajouterDocument(trim($titre), $portee, $portee === 'groupe' ? $idGroupe : null,
                $idAdherent, $officiel, $officiel ? ($typeOfficiel ?: 'Autre') : null);
            $this->depot->ajouterVersion($idDocument, 1, $this->coffre->ranger(file_get_contents($fichier['chemin'])), $fichier, $idAdherent, '', $image);
            $this->depot->journaliser($idDocument, trim($titre), $idAdherent, $image ? "Dépôt (droit à l'image vérifié)" : 'Dépôt');
            $this->depot->fin();
        }

        return $erreurs;
    }

    /** @return Erreur[] Les demandes en attente passent en « corrigée » */
    public function nouvelleVersion(int $idAdherent, int $idDocument, ?array $fichier, string $commentaire, bool $sansSante, bool $confirmationImage): array
    {
        $adherent  = $this->depot->adherent($idAdherent);
        $document  = $this->depot->document($idDocument);
        $sansDroit = $document ? count($this->depot->sansDroitImage($document['portee'], $document['groupe_id'] !== null ? (int) $document['groupe_id'] : null)) : 0;
        $erreurs   = $this->verificateur->verifierNouvelleVersion($adherent, $document, $this->depot->estMasque($idDocument),
            $fichier, $commentaire, $sansSante, $confirmationImage, $sansDroit);

        if ($erreurs === []) {
            $numero = $this->depot->prochainNumero($idDocument);
            $nom    = $adherent['prenom'] . ' ' . $adherent['nom'];
            $this->depot->debut();
            $this->depot->ajouterVersion($idDocument, $numero, $this->coffre->ranger(file_get_contents($fichier['chemin'])),
                $fichier, $idAdherent, trim($commentaire), VerificateurDocuments::estImage($fichier['nom']));
            $this->depot->toucher($idDocument);
            $this->depot->marquerCorrigees($idDocument, "{$nom} a publié une version corrigée (v{$numero}) : " . trim($commentaire));
            $this->depot->journaliser($idDocument, $document['titre'], $idAdherent, "Nouvelle version (v{$numero})");
            $this->depot->fin();
        }

        return $erreurs;
    }

    // ---------- Demandes de suppression ----------

    /** @return Erreur[] Le document reste visible pendant que le bureau décide */
    public function demander(int $idAdherent, int $idDocument, string $motif, string $explication): array
    {
        $adherent = $this->depot->adherent($idAdherent);
        $document = $this->depot->document($idDocument);
        $erreurs  = $this->verificateur->verifierDemande($adherent, $document, $this->depot->estMasque($idDocument),
            $motif, $explication, $this->depot->aDejaDemande($idDocument, $idAdherent));

        if ($erreurs === []) {
            $this->depot->ajouterDemande($idDocument, $idAdherent, $motif, trim($explication), self::DELAI_BUREAU);
            $this->depot->journaliser($idDocument, $document['titre'], $idAdherent, 'Demande de suppression');
        }

        return $erreurs;
    }

    public function mesDemandes(int $idAdherent): array
    {
        return array_map([$this, 'formatDemande'], $this->depot->demandesDe($idAdherent));
    }

    // ---------- Bureau ----------

    /** Lecture réservée au bureau : ['erreurs', 'donnees'] */
    public function lectureBureau(int $idAdherent, string $quoi): array
    {
        $erreurs = $this->verificateur->verifierBureau($this->depot->adherent($idAdherent), ContexteErreur::BUREAU);
        $lire    = [
            'demandes'  => fn () => array_map([$this, 'formatDemande'], $this->depot->demandes()),
            'corbeille' => fn () => array_map([$this, 'formatCorbeille'], $this->depot->corbeille()),
            'journal'   => fn () => array_map([$this, 'formatJournal'], $this->depot->journal(100)),
        ];

        return ['erreurs' => $erreurs, 'donnees' => $erreurs === [] ? $lire[$quoi]() : []];
    }

    /** @return Erreur[] Le refus est expliqué au demandeur */
    public function refuser(int $idAdherent, int $idDemande, string $reponse): array
    {
        $demande = $this->depot->demande($idDemande);
        $erreurs = $this->verificateur->verifierReponse($this->depot->adherent($idAdherent), $demande, ['en_attente'], $reponse, ContexteErreur::REFUS);

        if ($erreurs === []) {
            $this->depot->traiterDemande($idDemande, 'refusee', trim($reponse), $idAdherent);
            $this->depot->journaliser((int) $demande['document_id'], $demande['doc_titre'], $idAdherent, 'Demande refusée');
        }

        return $erreurs;
    }

    /** @return Erreur[] Document à la corbeille ; le motif est envoyé à tous les demandeurs */
    public function supprimerSuiteDemande(int $idAdherent, int $idDemande, string $motif): array
    {
        $demande = $this->depot->demande($idDemande);
        $erreurs = $this->verificateur->verifierReponse($this->depot->adherent($idAdherent), $demande, ['en_attente', 'corrigee'], $motif, ContexteErreur::SUPPRESSION);

        if ($erreurs === []) {
            $this->mettreCorbeille($idAdherent, (int) $demande['document_id'], $demande['doc_titre'], trim($motif), 'Mis à la corbeille');
        }

        return $erreurs;
    }

    /** @return Erreur[] Le bureau supprime directement, motif obligatoire */
    public function supprimerDirectement(int $idAdherent, int $idDocument, string $motif): array
    {
        $document = $this->depot->document($idDocument);
        $erreurs  = $this->verificateur->verifierSuppressionDirecte($this->depot->adherent($idAdherent), $document, $motif);

        if ($erreurs === []) {
            $this->mettreCorbeille($idAdherent, $idDocument, $document['titre'], trim($motif), 'Suppression directe');
        }

        return $erreurs;
    }

    private function mettreCorbeille(int $idBureau, int $idDocument, string $titre, string $motif, string $action): void
    {
        $this->depot->debut();
        $this->depot->mettreCorbeille($idDocument);
        $this->depot->fermerDemandes($idDocument, 'acceptee', $motif, $idBureau);
        $this->depot->journaliser($idDocument, $titre, $idBureau, "{$action} : {$motif}");
        $this->depot->fin();
    }

    /** @return Erreur[] Une demande « corrigée » (nouvelle version publiée) est close par le bureau */
    public function cloturer(int $idAdherent, int $idDemande): array
    {
        $demande = $this->depot->demande($idDemande);
        $erreurs = $this->verificateur->verifierCloture($this->depot->adherent($idAdherent), $demande);

        if ($erreurs === []) {
            $this->depot->traiterDemande($idDemande, 'cloturee', trim(($demande['reponse'] ?? '') . ' Demande clôturée par le bureau.'), $idAdherent);
            $this->depot->journaliser((int) $demande['document_id'], $demande['doc_titre'], $idAdherent, 'Demande clôturée (version corrigée)');
        }

        return $erreurs;
    }

    /** @return Erreur[] */
    public function restaurer(int $idAdherent, int $idDocument): array
    {
        $document = $this->depot->document($idDocument);
        $erreurs  = $this->verificateur->verifierRestauration($this->depot->adherent($idAdherent), $document);

        if ($erreurs === []) {
            $this->depot->restaurer($idDocument);
            $this->depot->journaliser($idDocument, $document['titre'], $idAdherent, 'Restauré depuis la corbeille');
        }

        return $erreurs;
    }

    // ---------- Mise en forme JSON ----------

    private function formatDocument(array $d, array $adherent): array
    {
        return [
            'id'           => (int) $d['id'],
            'titre'        => $d['titre'],
            'portee'       => $d['portee'],
            'groupe'       => $d['groupe_id'] !== null ? (int) $d['groupe_id'] : null,
            'auteurId'     => (int) $d['auteur_id'],
            'officiel'     => (bool) $d['est_officiel'],
            'typeOfficiel' => $d['type_officiel'],
            'masque'       => $this->depot->estMasque((int) $d['id']),
            'peutGerer'    => $this->verificateur->peutGerer($adherent, $d),
            'versions'     => array_map(static fn ($v) => [
                'numero'        => (int) $v['numero'],
                'nom'           => $v['nom_original'],
                'date'          => substr((string) $v['created_at'], 0, 10),
                'auteur'        => trim($v['auteur_prenom'] . ' ' . $v['auteur_nom']),
                'commentaire'   => $v['commentaire'] ?? '',
                'imageVerifiee' => $v['verif_prenom'] !== null
                    ? ['par' => trim($v['verif_prenom'] . ' ' . $v['verif_nom']), 'date' => substr((string) $v['image_verifiee_le'], 0, 10)]
                    : null,
            ], $this->depot->versions((int) $d['id'])),
        ];
    }

    private function formatDemande(array $d): array
    {
        return [
            'id'          => (int) $d['id'],
            'docId'       => (int) $d['document_id'],
            'docTitre'    => $d['doc_titre'],
            'demandeurId' => (int) $d['demandeur_id'],
            'demandeur'   => trim($d['demandeur_prenom'] . ' ' . $d['demandeur_nom']),
            'motif'       => $d['motif'],
            'explication' => $d['explication'],
            'statut'      => $d['statut'],
            'reponse'     => $d['reponse'] ?? '',
            'date'        => substr((string) $d['created_at'], 0, 10),
            'dateLimite'  => $d['date_limite'],
            'enRetard'    => $d['statut'] === 'en_attente' && $d['date_limite'] < date('Y-m-d'),
        ];
    }

    private function formatCorbeille(array $d): array
    {
        $supprimeLe = substr((string) $d['deleted_at'], 0, 10);

        return [
            'id'                     => (int) $d['id'],
            'titre'                  => $d['titre'],
            'dateSuppression'        => $supprimeLe,
            'suppressionDefinitive'  => date('Y-m-d', strtotime($supprimeLe . ' +' . self::DUREE_CORBEILLE . ' days')),
        ];
    }

    private function formatJournal(array $j): array
    {
        return [
            'id'     => (int) $j['id'],
            'date'   => date('d/m/Y H:i', strtotime((string) $j['created_at'])),
            'user'   => trim(($j['prenom'] ?? '') . ' ' . ($j['nom'] ?? '')),
            'action' => $j['action'],
            'doc'    => $j['doc_titre'],
        ];
    }
}
