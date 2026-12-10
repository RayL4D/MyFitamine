<?php

namespace App\Libraries\Documents;

/**
 * Règles de la partie Documents : droits d'accès, fichiers, droit à l'image, demandes, bureau.
 * Chaque méthode verifier…() renvoie la liste des erreurs trouvées (vide si tout est permis).
 */
class VerificateurDocuments
{
    public const TAILLE_MAX = 20 * 1024 * 1024; // 20 Mo
    public const IMAGES     = ['jpg', 'jpeg', 'png'];

    /** Extension autorisée => types MIME acceptés (le contenu réel est vérifié, pas seulement le nom) */
    public const FORMATS = [
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'odt'  => ['application/vnd.oasis.opendocument.text', 'application/zip'],
        'xls'  => ['application/vnd.ms-excel', 'application/msword'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'ods'  => ['application/vnd.oasis.opendocument.spreadsheet', 'application/zip'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
    ];

    public const MOTIFS = ['erreur', 'obsolete', 'donnees_personnelles', 'image', 'autre'];

    // ---------- Droits ----------

    public function peutVoir(array $adherent, array $document, bool $masque): bool
    {
        $membre = in_array((int) $document['groupe_id'], $adherent['groupes'], true)
            || in_array((int) $document['groupe_id'], $adherent['responsableDe'], true);

        return $adherent['estBureau']
            || (! $masque && ($document['portee'] === 'club' || ($document['portee'] === 'groupe' && $membre)));
    }

    /** Publier une nouvelle version : bureau, responsable du groupe ou auteur·rice */
    public function peutGerer(array $adherent, array $document): bool
    {
        return $adherent['estBureau']
            || ($document['portee'] === 'groupe' && in_array((int) $document['groupe_id'], $adherent['responsableDe'], true))
            || (int) $document['auteur_id'] === $adherent['id'];
    }

    public static function estImage(string $nom): bool
    {
        return in_array(strtolower(pathinfo($nom, PATHINFO_EXTENSION)), self::IMAGES, true);
    }

    // ---------- Consultation ----------

    public function verifierAdherent(?array $adherent, ContexteErreur $ctx): array
    {
        return $adherent === null
            ? [new Erreur(TypeErreur::ADHERENT_INCONNU, $ctx, 'Adhérent inconnu : choisissez un profil.')]
            : [];
    }

    /** Document visible par l'adhérent (lien direct compris : 403 si pas le droit) */
    public function verifierConsultation(?array $adherent, ?array $document, bool $masque, ContexteErreur $ctx): array
    {
        if ($adherent === null) {
            return $this->verifierAdherent($adherent, $ctx);
        }
        if ($document === null || $document['deleted_at'] !== null) {
            return [new Erreur(TypeErreur::DOCUMENT_INCONNU, $ctx, "Ce document n'existe pas ou a été supprimé.")];
        }

        return $this->peutVoir($adherent, $document, $masque)
            ? []
            : [new Erreur(TypeErreur::ACCES_REFUSE, $ctx, "Vous n'avez pas accès à ce document.")];
    }

    public function verifierBureau(?array $adherent, ContexteErreur $ctx): array
    {
        if ($adherent === null) {
            return $this->verifierAdherent($adherent, $ctx);
        }

        return $adherent['estBureau'] ? [] : [new Erreur(TypeErreur::PAS_BUREAU, $ctx, 'Action réservée au bureau.')];
    }

    // ---------- Fichiers ----------

    /** $fichier = ['nom', 'mime', 'taille', 'chemin'] ou null */
    public function verifierFichier(?array $fichier, ContexteErreur $ctx): array
    {
        if ($fichier === null) {
            return [new Erreur(TypeErreur::FICHIER_ABSENT, $ctx, 'Choisissez un fichier.')];
        }

        $erreurs   = [];
        $extension = strtolower(pathinfo($fichier['nom'], PATHINFO_EXTENSION));
        $mimes     = self::FORMATS[$extension] ?? [];

        if ($mimes === []) {
            $erreurs[] = new Erreur(TypeErreur::FORMAT_REFUSE, $ctx, 'Format refusé : PDF, Word, ODT, Excel, JPG ou PNG uniquement.');
        } elseif (! in_array($fichier['mime'], $mimes, true)) {
            $erreurs[] = new Erreur(TypeErreur::FORMAT_REFUSE, $ctx, 'Le contenu du fichier ne correspond pas à son format.');
        }
        if ($fichier['taille'] > self::TAILLE_MAX) {
            $erreurs[] = new Erreur(TypeErreur::FICHIER_TROP_LOURD, $ctx, 'Fichier trop lourd : 20 Mo maximum.');
        }

        return $erreurs;
    }

    /** Photo : les personnes de l'espace sans droit à l'image doivent être absentes ou floutées */
    private function verifierImage(?array $fichier, int $nbSansDroitImage, bool $confirmationImage, ContexteErreur $ctx): array
    {
        $aConfirmer = $fichier !== null && self::estImage($fichier['nom']) && $nbSansDroitImage > 0 && ! $confirmationImage;

        return $aConfirmer
            ? [new Erreur(TypeErreur::DROIT_IMAGE_NON_VERIFIE, $ctx, "Confirmez que les personnes sans droit à l'image ne sont pas reconnaissables sur la photo.")]
            : [];
    }

    private function verifierSante(bool $sansSante, ContexteErreur $ctx): array
    {
        return $sansSante ? [] : [new Erreur(TypeErreur::DONNEES_MEDICALES, $ctx, 'Cochez la case : ce document ne contient pas de données médicales.')];
    }

    // ---------- Dépôt et versions ----------

    public function verifierDepot(?array $adherent, string $titre, string $portee, ?int $idGroupe, ?array $fichier,
        bool $officiel, bool $sansSante, bool $confirmationImage, int $nbSansDroitImage): array
    {
        $ctx = ContexteErreur::DEPOT;
        if ($adherent === null) {
            return $this->verifierAdherent($adherent, $ctx);
        }

        $erreurs = [];
        $bureau  = $adherent['estBureau'];
        $image   = $fichier !== null && self::estImage($fichier['nom']);
        $membre  = in_array($idGroupe, $adherent['groupes'], true) || in_array($idGroupe, $adherent['responsableDe'], true);

        if (trim($titre) === '') {
            $erreurs[] = new Erreur(TypeErreur::TITRE_VIDE, $ctx, 'Le titre est obligatoire.');
        }
        if (! in_array($portee, ['club', 'groupe', 'bureau'], true) || ($portee === 'groupe' && $idGroupe === null)) {
            $erreurs[] = new Erreur(TypeErreur::PORTEE_INVALIDE, $ctx, 'Choisissez qui peut voir le document.');
        }
        if ($portee === 'bureau' && ! $bureau) {
            $erreurs[] = new Erreur(TypeErreur::PAS_BUREAU, $ctx, "Seul le bureau peut déposer dans l'espace bureau.");
        }
        if ($portee === 'club' && ! $bureau && ! $image) {
            $erreurs[] = new Erreur(TypeErreur::PAS_BUREAU, $ctx, 'Pour tout le club, seul le bureau publie des documents (les photos sont autorisées).');
        }
        if ($portee === 'groupe' && $idGroupe !== null && ! $bureau && ! $membre) {
            $erreurs[] = new Erreur(TypeErreur::PAS_MEMBRE_GROUPE, $ctx, 'Vous ne faites pas partie de ce groupe.');
        }
        if ($officiel && (! $bureau || $portee !== 'club')) {
            $erreurs[] = new Erreur(TypeErreur::OFFICIEL_RESERVE, $ctx, 'Seul le bureau publie des documents officiels, pour tout le club.');
        }

        return array_merge(
            $erreurs,
            $this->verifierFichier($fichier, $ctx),
            $this->verifierSante($sansSante, $ctx),
            $this->verifierImage($fichier, $nbSansDroitImage, $confirmationImage, $ctx)
        );
    }

    public function verifierNouvelleVersion(?array $adherent, ?array $document, bool $masque, ?array $fichier, string $commentaire,
        bool $sansSante, bool $confirmationImage, int $nbSansDroitImage): array
    {
        $ctx     = ContexteErreur::NOUVELLE_VERSION;
        $erreurs = $this->verifierConsultation($adherent, $document, $masque, $ctx);
        if ($erreurs !== []) {
            return $erreurs;
        }
        if (! $this->peutGerer($adherent, $document)) {
            return [new Erreur(TypeErreur::PAS_GESTIONNAIRE, $ctx, "Seuls le bureau, le responsable du groupe ou l'auteur peuvent publier une version.")];
        }

        $commentaireVide = mb_strlen(trim($commentaire)) < 3
            ? [new Erreur(TypeErreur::COMMENTAIRE_VIDE, $ctx, 'Expliquez ce qui change dans cette version.')]
            : [];

        return array_merge(
            $commentaireVide,
            $this->verifierFichier($fichier, $ctx),
            $this->verifierSante($sansSante, $ctx),
            $this->verifierImage($fichier, $nbSansDroitImage, $confirmationImage, $ctx)
        );
    }

    // ---------- Demandes de suppression ----------

    public function verifierDemande(?array $adherent, ?array $document, bool $masque, string $motif, string $explication, bool $dejaFaite): array
    {
        $ctx     = ContexteErreur::DEMANDE;
        $erreurs = $this->verifierConsultation($adherent, $document, $masque, $ctx);
        if ($erreurs !== []) {
            return $erreurs;
        }

        if (! in_array($motif, self::MOTIFS, true)) {
            $erreurs[] = new Erreur(TypeErreur::MOTIF_INVALIDE, $ctx, 'Choisissez un motif.');
        }
        if (mb_strlen(trim($explication)) < 10) {
            $erreurs[] = new Erreur(TypeErreur::EXPLICATION_TROP_COURTE, $ctx, 'Explication trop courte (10 caractères minimum).');
        }
        if ($dejaFaite) {
            $erreurs[] = new Erreur(TypeErreur::DEMANDE_DEJA_FAITE, $ctx, 'Vous avez déjà une demande en attente pour ce document.');
        }

        return $erreurs;
    }

    /** Refus ou suppression suite à une demande : bureau + réponse expliquée au demandeur */
    public function verifierReponse(?array $adherent, ?array $demande, array $statutsPermis, string $reponse, ContexteErreur $ctx): array
    {
        $erreurs = $this->verifierBureau($adherent, $ctx);
        if ($erreurs !== []) {
            return $erreurs;
        }
        if ($demande === null) {
            return [new Erreur(TypeErreur::DEMANDE_INCONNUE, $ctx, "Cette demande n'existe pas.")];
        }
        if (! in_array($demande['statut'], $statutsPermis, true)) {
            return [new Erreur(TypeErreur::DEMANDE_DEJA_TRAITEE, $ctx, 'Cette demande est déjà traitée.')];
        }

        return mb_strlen(trim($reponse)) < 10
            ? [new Erreur(TypeErreur::REPONSE_TROP_COURTE, $ctx, 'Expliquez votre décision au demandeur (10 caractères minimum).')]
            : [];
    }

    public function verifierCloture(?array $adherent, ?array $demande): array
    {
        $ctx     = ContexteErreur::CLOTURE;
        $erreurs = $this->verifierBureau($adherent, $ctx);
        if ($erreurs !== []) {
            return $erreurs;
        }
        if ($demande === null) {
            return [new Erreur(TypeErreur::DEMANDE_INCONNUE, $ctx, "Cette demande n'existe pas.")];
        }

        return $demande['statut'] === 'corrigee'
            ? []
            : [new Erreur(TypeErreur::DEMANDE_DEJA_TRAITEE, $ctx, 'Seule une demande corrigée peut être clôturée.')];
    }

    /** Suppression directe par le bureau, motif obligatoire */
    public function verifierSuppressionDirecte(?array $adherent, ?array $document, string $motif): array
    {
        $ctx     = ContexteErreur::SUPPRESSION;
        $erreurs = $this->verifierBureau($adherent, $ctx);
        if ($erreurs !== []) {
            return $erreurs;
        }
        if ($document === null || $document['deleted_at'] !== null) {
            return [new Erreur(TypeErreur::DOCUMENT_INCONNU, $ctx, "Ce document n'existe pas ou est déjà dans la corbeille.")];
        }

        return mb_strlen(trim($motif)) < 10
            ? [new Erreur(TypeErreur::REPONSE_TROP_COURTE, $ctx, 'Indiquez le motif de la suppression (10 caractères minimum).')]
            : [];
    }

    public function verifierRestauration(?array $adherent, ?array $document): array
    {
        $ctx     = ContexteErreur::RESTAURATION;
        $erreurs = $this->verifierBureau($adherent, $ctx);
        if ($erreurs !== []) {
            return $erreurs;
        }

        return $document !== null && $document['deleted_at'] !== null
            ? []
            : [new Erreur(TypeErreur::DOCUMENT_INCONNU, $ctx, "Ce document n'est pas dans la corbeille.")];
    }

    public function verifierVersion(?array $version): array
    {
        return $version === null
            ? [new Erreur(TypeErreur::VERSION_INCONNUE, ContexteErreur::TELECHARGEMENT, "Cette version n'existe pas.")]
            : [];
    }
}
