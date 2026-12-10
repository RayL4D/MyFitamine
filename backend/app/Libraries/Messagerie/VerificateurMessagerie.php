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

    /** Marquer une conversation comme lue : il faut en être membre */
    public function verifierLecture(?array $participation): array
    {
        return $participation === null
            ? [new Erreur(TypeErreur::PAS_MEMBRE, ContexteErreur::LECTURE, "Vous n'êtes pas membre de cette conversation.")]
            : [];
    }
}
