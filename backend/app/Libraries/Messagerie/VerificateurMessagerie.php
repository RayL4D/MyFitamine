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
}
