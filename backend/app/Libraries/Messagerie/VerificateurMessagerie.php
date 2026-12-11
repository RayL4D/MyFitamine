<?php

namespace App\Libraries\Messagerie;

/**
 * Vérifie les droits avant chaque action (EX-MSG-01, 02 et 04).
 * Renvoie la liste des erreurs trouvées, vide si tout est permis.
 */
class VerificateurMessagerie
{
    /**
     * @param array|null $participation participation de l'auteur·rice (null si non membre)
     * @param array|null $messageCite   message cité (null si aucun ou introuvable)
     */
    public function verifierPublication(?array $participation, string $texte, ?int $idCite, ?array $messageCite): array
    {
        $erreurs = [];
        $ctx     = ContexteErreur::PUBLICATION;

        if ($participation === null) {
            return [new Erreur(TypeErreur::PAS_MEMBRE, $ctx, "Vous n'êtes pas membre de cette conversation.")];
        }
        if (trim($texte) === '') {
            $erreurs[] = new Erreur(TypeErreur::MESSAGE_VIDE, $ctx, 'Le message est vide.');
        }
        // EX-MSG-01 : dans un canal, seul·es les modérateur·rices publient
        if ($participation['type'] === 'canal' && ! $participation['est_moderateur']) {
            $erreurs[] = new Erreur(TypeErreur::PAS_MODERATEUR, $ctx, 'Seul·es les modérateur·rices du canal peuvent publier.');
        }
        if ($idCite !== null && ($messageCite === null || (int) $messageCite['conversation_id'] !== (int) $participation['conversation_id'])) {
            $erreurs[] = new Erreur(TypeErreur::MESSAGE_CITE_INCONNU, $ctx, "Le message cité n'existe pas dans cette conversation.");
        }

        return $erreurs;
    }

    /**
     * EX-MSG-04 : l'auteur·rice peut supprimer son message ; dans un canal, un·e modérateur·rice aussi.
     */
    public function verifierSuppression(?array $message, ?array $participation, int $idDemandeur): array
    {
        $ctx = ContexteErreur::SUPPRESSION;

        if ($message === null) {
            return [new Erreur(TypeErreur::MESSAGE_INCONNU, $ctx, "Ce message n'existe pas.")];
        }
        if ($participation === null) {
            return [new Erreur(TypeErreur::PAS_MEMBRE, $ctx, "Vous n'êtes pas membre de cette conversation.")];
        }

        $estAuteur     = (int) $message['auteur_id'] === $idDemandeur;
        $estModerateur = $participation['type'] === 'canal' && $participation['est_moderateur'];

        return ($estAuteur || $estModerateur)
            ? []
            : [new Erreur(TypeErreur::PAS_AUTEUR, $ctx, "Vous ne pouvez supprimer que vos propres messages.")];
    }

    /**
     * EX-MSG-03 : un appareil s'abonne aux notifications pour un·e adhérent·e existant·e.
     *
     * @param array|null $adherent   adhérent·e (null s'il ou elle n'existe pas)
     * @param array      $abonnement endpoint et clés envoyés par le navigateur
     */
    public function verifierAbonnement(?array $adherent, array $abonnement): array
    {
        $ctx = ContexteErreur::ABONNEMENT;

        if ($adherent === null) {
            return [new Erreur(TypeErreur::ADHERENT_INCONNU, $ctx, "Cet·te adhérent·e n'existe pas.")];
        }
        $complet = str_starts_with((string) ($abonnement['endpoint'] ?? ''), 'https://')
            && ($abonnement['p256dh'] ?? '') !== '' && ($abonnement['auth'] ?? '') !== '';

        return $complet
            ? []
            : [new Erreur(TypeErreur::ABONNEMENT_INVALIDE, $ctx, "L'abonnement aux notifications envoyé par le navigateur est incomplet.")];
    }

    /** EX-MSG-03 : seul·e un·e membre règle les notifications d'une conversation */
    public function verifierNotifications(?array $participation): array
    {
        return $participation === null
            ? [new Erreur(TypeErreur::PAS_MEMBRE, ContexteErreur::NOTIFICATIONS, "Vous n'êtes pas membre de cette conversation.")]
            : [];
    }

    /**
     * Création d'un groupe de discussion (tout·e adhérent·e peut en créer un).
     * @param array|null $createur   adhérent·e qui crée le groupe (null si inconnu·e)
     * @param int[]      $idsMembres autres membres choisis (sans le ou la créateur·rice)
     * @param int[]      $idsConnus  parmi eux, ceux qui existent dans la base
     */
    public function verifierCreationGroupe(?array $createur, string $nom, array $idsMembres, array $idsConnus): array
    {
        $erreurs = [];
        $ctx     = ContexteErreur::CREATION;
        $nom     = trim($nom);

        if ($createur === null) {
            $erreurs[] = new Erreur(TypeErreur::ADHERENT_INCONNU, $ctx, "Cet·te adhérent·e n'existe pas.");
        }
        if ($nom === '' || mb_strlen($nom) > 100) {
            $erreurs[] = new Erreur(TypeErreur::NOM_INVALIDE, $ctx, 'Le nom du groupe doit faire entre 1 et 100 caractères.');
        }
        if ($idsMembres === []) {
            $erreurs[] = new Erreur(TypeErreur::MEMBRES_MANQUANTS, $ctx, 'Choisissez au moins une autre personne.');
        }
        if (count($idsConnus) !== count($idsMembres)) {
            $erreurs[] = new Erreur(TypeErreur::ADHERENT_INCONNU, $ctx, "Un·e des membres choisi·es n'existe pas.");
        }

        return $erreurs;
    }

    /**
     * EX-MSG-01 : seul le bureau crée un canal ; il choisit les membres et au moins un·e modérateur·rice parmi eux.
     * (Le socle commun n'a pas de rôle « administrateur » : le bureau en tient lieu.)
     */
    public function verifierCreationCanal(?array $createur, string $nom, array $membres, array $moderateurs, array $idsConnus, ?array $groupe, ?int $idGroupe): array
    {
        $erreurs = [];
        $ctx     = ContexteErreur::CREATION;
        $nom     = trim($nom);

        if ($createur === null) {
            return [new Erreur(TypeErreur::ADHERENT_INCONNU, $ctx, "Cet·te adhérent·e n'existe pas.")];
        }
        if (! $createur['est_bureau']) {
            $erreurs[] = new Erreur(TypeErreur::PAS_BUREAU, $ctx, 'Seul·es les membres du bureau peuvent créer un canal.');
        }
        if ($nom === '' || mb_strlen($nom) > 100) {
            $erreurs[] = new Erreur(TypeErreur::NOM_INVALIDE, $ctx, 'Le nom du canal doit faire entre 1 et 100 caractères.');
        }
        if ($membres === []) {
            $erreurs[] = new Erreur(TypeErreur::MEMBRES_MANQUANTS, $ctx, 'Choisissez les membres du canal.');
        }
        if (count($idsConnus) !== count($membres)) {
            $erreurs[] = new Erreur(TypeErreur::ADHERENT_INCONNU, $ctx, "Un·e des membres choisi·es n'existe pas.");
        }
        if ($moderateurs === [] || array_diff($moderateurs, $membres) !== []) {
            $erreurs[] = new Erreur(TypeErreur::MODERATEUR_MANQUANT, $ctx, 'Choisissez au moins un·e modérateur·rice parmi les membres.');
        }
        if ($idGroupe !== null && $groupe === null) {
            $erreurs[] = new Erreur(TypeErreur::GROUPE_INCONNU, $ctx, "Ce groupe du club n'existe pas.");
        }

        return $erreurs;
    }

    /** EX-MSG-01 : un·e modérateur·rice nomme un·e autre membre ; dans « Annonces », uniquement le bureau */
    public function verifierNomination(?array $conversation, ?array $demandeur, ?array $cible, ?array $adherentCible): array
    {
        $ctx = ContexteErreur::MEMBRES;

        if ($conversation === null) {
            return [new Erreur(TypeErreur::CONVERSATION_INCONNUE, $ctx, "Cette conversation n'existe pas.")];
        }
        if ($conversation['type'] !== 'canal') {
            return [new Erreur(TypeErreur::RESERVE_AUX_CANAUX, $ctx, "Il n'y a pas de modérateur·rice dans un groupe de discussion.")];
        }
        if ($demandeur === null || ! $demandeur['est_moderateur']) {
            return [new Erreur(TypeErreur::PAS_MODERATEUR, $ctx, 'Seul·es les modérateur·rices du canal peuvent en nommer d\'autres.')];
        }
        if ($cible === null) {
            return [new Erreur(TypeErreur::CIBLE_PAS_MEMBRE, $ctx, "Cette personne n'est pas membre du canal.")];
        }
        if ($cible['est_moderateur']) {
            return [new Erreur(TypeErreur::DEJA_MODERATEUR, $ctx, 'Cette personne est déjà modératrice.')];
        }
        if ($conversation['est_annonces'] && ! ($adherentCible['est_bureau'] ?? false)) {
            return [new Erreur(TypeErreur::PAS_BUREAU, $ctx, 'Dans le canal Annonces, seul le bureau peut écrire.')];
        }

        return [];
    }

    /** EX-MSG-02 : dans un groupe de discussion, tout membre peut en ajouter un autre */
    public function verifierAjout(?array $conversation, ?array $demandeur, ?array $adherentCible, ?array $cible): array
    {
        $ctx = ContexteErreur::MEMBRES;

        if ($conversation === null) {
            return [new Erreur(TypeErreur::CONVERSATION_INCONNUE, $ctx, "Cette conversation n'existe pas.")];
        }
        if ($conversation['type'] !== 'groupe') {
            return [new Erreur(TypeErreur::RESERVE_AUX_GROUPES, $ctx, 'On ajoute des membres seulement dans un groupe de discussion.')];
        }
        if ($demandeur === null) {
            return [new Erreur(TypeErreur::PAS_MEMBRE, $ctx, "Vous n'êtes pas membre de ce groupe.")];
        }
        if ($adherentCible === null) {
            return [new Erreur(TypeErreur::ADHERENT_INCONNU, $ctx, "Cet·te adhérent·e n'existe pas.")];
        }
        if ($cible !== null) {
            return [new Erreur(TypeErreur::DEJA_MEMBRE, $ctx, 'Cette personne fait déjà partie du groupe.')];
        }

        return [];
    }

    /** EX-MSG-02 : dans un groupe de discussion, tout membre peut en retirer un autre */
    public function verifierRetrait(?array $conversation, ?array $demandeur, ?array $cible): array
    {
        $ctx = ContexteErreur::MEMBRES;

        if ($conversation === null) {
            return [new Erreur(TypeErreur::CONVERSATION_INCONNUE, $ctx, "Cette conversation n'existe pas.")];
        }
        if ($conversation['type'] !== 'groupe') {
            return [new Erreur(TypeErreur::RESERVE_AUX_GROUPES, $ctx, 'On retire des membres seulement dans un groupe de discussion.')];
        }
        if ($demandeur === null) {
            return [new Erreur(TypeErreur::PAS_MEMBRE, $ctx, "Vous n'êtes pas membre de ce groupe.")];
        }
        if ($cible === null) {
            return [new Erreur(TypeErreur::CIBLE_PAS_MEMBRE, $ctx, "Cette personne n'est pas membre du groupe.")];
        }

        return [];
    }

    /** EX-MSG-01 et 02 : chacun·e peut quitter un canal ou un groupe à tout moment */
    public function verifierDepart(?array $participation): array
    {
        return $participation === null
            ? [new Erreur(TypeErreur::PAS_MEMBRE, ContexteErreur::MEMBRES, "Vous n'êtes pas membre de cette conversation.")]
            : [];
    }

    /** Marquer une conversation comme lue : il faut en être membre */
    public function verifierLecture(?array $participation): array
    {
        return $participation === null
            ? [new Erreur(TypeErreur::PAS_MEMBRE, ContexteErreur::LECTURE, "Vous n'êtes pas membre de cette conversation.")]
            : [];
    }
}
