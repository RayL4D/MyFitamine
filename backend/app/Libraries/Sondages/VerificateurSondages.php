<?php

namespace App\Libraries\Sondages;

/**
 * Vérifie les règles avant chaque action. Renvoie la liste des erreurs trouvées, vide si tout est permis.
 *
 * Un sondage est consultatif : il n'y a AUCUNE règle d'âge (les moins de 16 ans répondent)
 * et il ne valide aucune proposition.
 */
class VerificateurSondages
{
    public const OPTIONS_MIN        = 2;
    public const OPTIONS_MAX        = 5;
    public const LONGUEUR_QUESTION  = 255;
    public const LONGUEUR_OPTION    = 100;

    /**
     * Créer un sondage : même droit que publier un message
     * (dans un canal, seul·es les modérateur·rices ; dans un groupe de discussion, tout le monde).
     *
     * @param array|null  $participation participation de l'auteur·rice (null si non membre)
     * @param string[]    $libelles      réponses possibles, déjà nettoyées (sans espaces ni lignes vides)
     * @param string|null $dateFin       'Y-m-d H:i:s', null si la date est illisible
     */
    public function verifierCreation(?array $participation, string $question, array $libelles, ?string $dateFin, string $maintenant): array
    {
        $ctx = ContexteErreur::CREATION;

        if ($participation === null) {
            return [new Erreur(TypeErreur::PAS_MEMBRE, $ctx, "Vous n'êtes pas membre de cette conversation.")];
        }

        $erreurs = [];

        if ($participation['type'] === 'canal' && ! $participation['est_moderateur']) {
            $erreurs[] = new Erreur(TypeErreur::PAS_MODERATEUR, $ctx, 'Seul·es les modérateur·rices du canal peuvent créer un sondage.');
        }
        if ($question === '' || mb_strlen($question) > self::LONGUEUR_QUESTION) {
            $erreurs[] = new Erreur(TypeErreur::QUESTION_INVALIDE, $ctx, 'La question doit faire entre 1 et ' . self::LONGUEUR_QUESTION . ' caractères.');
        }
        if (count($libelles) < self::OPTIONS_MIN || count($libelles) > self::OPTIONS_MAX) {
            $erreurs[] = new Erreur(TypeErreur::NOMBRE_OPTIONS, $ctx, 'Il faut entre ' . self::OPTIONS_MIN . ' et ' . self::OPTIONS_MAX . ' réponses.');
        }
        if (array_filter($libelles, static fn (string $l) => mb_strlen($l) > self::LONGUEUR_OPTION) !== []) {
            $erreurs[] = new Erreur(TypeErreur::OPTION_INVALIDE, $ctx, 'Une réponse ne doit pas dépasser ' . self::LONGUEUR_OPTION . ' caractères.');
        }
        if (count(array_unique(array_map('mb_strtolower', $libelles))) !== count($libelles)) {
            $erreurs[] = new Erreur(TypeErreur::OPTIONS_EN_DOUBLE, $ctx, 'Deux réponses sont identiques.');
        }
        if ($dateFin === null || $dateFin <= $maintenant) {
            $erreurs[] = new Erreur(TypeErreur::DATE_FIN_INVALIDE, $ctx, 'La fin du sondage doit être dans le futur.');
        }

        return $erreurs;
    }

    /**
     * Répondre : tout membre de la conversation, une seule fois, avant la fin du sondage.
     *
     * @param array|null $sondage       null si le sondage n'existe pas
     * @param array|null $participation null si non membre
     * @param array|null $option        réponse choisie (null si elle n'existe pas)
     */
    public function verifierReponse(?array $sondage, ?array $participation, ?array $option, bool $dejaRepondu, string $maintenant): array
    {
        $ctx = ContexteErreur::REPONSE;

        if ($sondage === null) {
            return [new Erreur(TypeErreur::SONDAGE_INCONNU, $ctx, "Ce sondage n'existe pas.")];
        }
        if ($participation === null) {
            return [new Erreur(TypeErreur::PAS_MEMBRE, $ctx, "Vous n'êtes pas membre de cette conversation.")];
        }

        $erreurs = [];

        if ($sondage['date_fin'] <= $maintenant) {
            $erreurs[] = new Erreur(TypeErreur::SONDAGE_TERMINE, $ctx, 'Ce sondage est terminé.');
        }
        if ($option === null || (int) $option['sondage_id'] !== (int) $sondage['id']) {
            $erreurs[] = new Erreur(TypeErreur::OPTION_INCONNUE, $ctx, "Cette réponse n'existe pas dans ce sondage.");
        }
        if ($dejaRepondu) {
            $erreurs[] = new Erreur(TypeErreur::DEJA_REPONDU, $ctx, 'Vous avez déjà répondu à ce sondage.');
        }

        return $erreurs;
    }
}
