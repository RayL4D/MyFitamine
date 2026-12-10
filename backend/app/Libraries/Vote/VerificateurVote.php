<?php

namespace App\Libraries\Vote;

/**
 * Vérifie les règles avant chaque action (EX-VOT-01, 02, 03).
 * Renvoie la liste des erreurs trouvées, vide si tout est permis.
 */
class VerificateurVote
{
    /** Fractions proposées au bureau pour le quorum et la majorité */
    public const FRACTIONS_AUTORISEES = [[1, 2], [2, 3], [3, 4]];

    /**
     * EX-VOT-02 : vote ouvert, âge minimum atteint au début du vote, votant autorisé, une seule fois.
     *
     * @param array|null $vote   ligne de votes (null si inconnu)
     * @param int|null   $age    âge de l'adhérent·e au début du vote (null si inconnu·e)
     * @param array|null $votant ligne de votants_autorises (null si absent·e de la liste)
     */
    public function verifierVote(?array $vote, ?int $age, ?array $votant, string $choix, string $maintenant, int $ageMinimum): array
    {
        $ctx = ContexteErreur::VOTE;

        if ($vote === null) {
            return [new Erreur(TypeErreur::VOTE_INCONNU, $ctx, "Ce vote n'existe pas.")];
        }
        if ($age === null) {
            return [new Erreur(TypeErreur::ADHERENT_INCONNU, $ctx, 'Adhérent·e inconnu·e.')];
        }

        $erreurs = [];
        if (! in_array($choix, ['pour', 'contre'], true)) {
            $erreurs[] = new Erreur(TypeErreur::CHOIX_INVALIDE, $ctx, 'Le choix doit être « pour » ou « contre ».');
        }
        if ($vote['etat'] !== 'ouvert' || $maintenant < $vote['date_debut'] || $maintenant > $vote['date_fin']) {
            $erreurs[] = new Erreur(TypeErreur::VOTE_FERME, $ctx, "Ce vote n'est pas ouvert.");
        }
        if ($age < $ageMinimum) {
            $erreurs[] = new Erreur(TypeErreur::TROP_JEUNE, $ctx, "Vous devez avoir au moins {$ageMinimum} ans pour voter.");
        } elseif ($votant === null) {
            $erreurs[] = new Erreur(TypeErreur::PAS_AUTORISE, $ctx, 'Vous ne faites pas partie des votants autorisés.');
        } elseif ((bool) $votant['a_vote']) {
            $erreurs[] = new Erreur(TypeErreur::DEJA_VOTE, $ctx, 'Vous avez déjà voté.');
        }

        return $erreurs;
    }

    /**
     * EX-VOT-01 : création d'un vote.
     * - association : réservé au bureau ;
     * - groupe : réservé au ou à la responsable du groupe.
     *
     * @param string|null $debut date de début au format SQL (null si illisible)
     * @param string|null $fin   date de fin au format SQL (null si illisible)
     */
    public function verifierCreation(?array $createur, string $portee, bool $estResponsable, string $titre, ?string $debut, ?string $fin, string $maintenant, int $nbVotants): array
    {
        $ctx = ContexteErreur::CREATION;

        if ($createur === null) {
            return [new Erreur(TypeErreur::ADHERENT_INCONNU, $ctx, 'Adhérent·e inconnu·e.')];
        }
        if (! in_array($portee, ['groupe', 'association'], true)) {
            return [new Erreur(TypeErreur::PORTEE_INVALIDE, $ctx, 'Le type de vote doit être « groupe » ou « association ».')];
        }

        $erreurs = [];
        if ($portee === 'association' && ! (bool) $createur['est_bureau']) {
            $erreurs[] = new Erreur(TypeErreur::PAS_BUREAU, $ctx, "Seul le bureau peut créer un vote de l'association.");
        }
        if ($portee === 'groupe' && ! $estResponsable) {
            $erreurs[] = new Erreur(TypeErreur::PAS_RESPONSABLE, $ctx, 'Seul·e le ou la responsable du groupe peut créer ce vote.');
        }
        if ($titre === '' || mb_strlen($titre) > 255) {
            $erreurs[] = new Erreur(TypeErreur::TITRE_INVALIDE, $ctx, "L'intitulé du vote est obligatoire (255 caractères maximum).");
        }
        if ($debut === null || $fin === null) {
            $erreurs[] = new Erreur(TypeErreur::DATES_INVALIDES, $ctx, 'Les dates de début et de fin sont obligatoires.');
        } elseif ($fin <= $debut) {
            $erreurs[] = new Erreur(TypeErreur::DATES_INVALIDES, $ctx, 'La date de fin doit être après la date de début.');
        } elseif ($fin <= $maintenant) {
            $erreurs[] = new Erreur(TypeErreur::DATES_INVALIDES, $ctx, 'La date de fin est déjà passée.');
        } elseif ($nbVotants === 0) {
            $erreurs[] = new Erreur(TypeErreur::AUCUN_VOTANT, $ctx, "Aucun adhérent n'a l'âge requis pour voter.");
        }

        return $erreurs;
    }

    /** Modification des règles par défaut : bureau uniquement, fractions 1/2, 2/3 ou 3/4 */
    public function verifierParametres(?array $adherent, int $quorumNum, int $quorumDen, int $majoriteNum, int $majoriteDen): array
    {
        $ctx = ContexteErreur::PARAMETRES;

        if ($adherent === null) {
            return [new Erreur(TypeErreur::ADHERENT_INCONNU, $ctx, 'Adhérent·e inconnu·e.')];
        }

        $erreurs = [];
        if (! (bool) $adherent['est_bureau']) {
            $erreurs[] = new Erreur(TypeErreur::PAS_BUREAU, $ctx, 'Action réservée aux membres du bureau.');
        }
        if (! in_array([$quorumNum, $quorumDen], self::FRACTIONS_AUTORISEES, true)) {
            $erreurs[] = new Erreur(TypeErreur::FRACTION_INVALIDE, $ctx, 'Valeur non autorisée pour le quorum : choisissez 1/2, 2/3 ou 3/4.');
        }
        if (! in_array([$majoriteNum, $majoriteDen], self::FRACTIONS_AUTORISEES, true)) {
            $erreurs[] = new Erreur(TypeErreur::FRACTION_INVALIDE, $ctx, 'Valeur non autorisée pour la majorité : choisissez 1/2, 2/3 ou 3/4.');
        }

        return $erreurs;
    }
}
