<?php

namespace App\Libraries\Agenda;

/**
 * Vérifie les règles avant chaque action (EX-AG-01, 02).
 * Renvoie la liste des erreurs trouvées, vide si tout est permis.
 */
class VerificateurAgenda
{
    public const TYPES       = ['entrainement', 'match', 'reunion', 'convivial'];
    public const VISIBILITES = ['public', 'prive', 'groupe'];
    public const MODALITES   = ['presentiel', 'distanciel'];

    /** Couleurs proposées dans le formulaire (vide = couleur du type d'événement) */
    public const COULEURS = ['#2C6CA8', '#00796B', '#2E7D32', '#A34A08', '#C62828', '#AD1457', '#6A4C9C', '#5F6B78'];

    /** Seul un membre du bureau crée, modifie ou annule un événement (EX-AG-02) */
    public function verifierBureau(bool $estBureau, ContexteErreur $ctx): array
    {
        return $estBureau ? [] : [new Erreur(TypeErreur::PAS_BUREAU, $ctx, 'Seul un membre du bureau peut créer, modifier ou annuler un événement.')];
    }

    /** Modification ou annulation : l'événement doit exister et ne pas être déjà annulé */
    public function verifierModifiable(?array $evenement, ContexteErreur $ctx): array
    {
        return match (true) {
            $evenement === null               => [new Erreur(TypeErreur::EVENEMENT_INCONNU, $ctx, "Cet événement n'existe pas.")],
            (bool) $evenement['est_annule']   => [new Erreur(TypeErreur::EVENEMENT_ANNULE, $ctx, 'Cet événement est déjà annulé : il ne peut plus être modifié ni annulé.')],
            default                           => [],
        };
    }

    /**
     * EX-AG-02 : contenu d'un événement.
     *
     * @param string|null $debut date de début au format SQL (null si illisible)
     * @param string|null $fin   date de fin au format SQL (null si illisible)
     */
    public function verifierEvenement(string $titre, string $type, string $couleur, ?string $debut, ?string $fin, string $visibilite, ?int $idGroupe, bool $groupeExiste, string $modalite, string $adresse, string $lienVisio, ContexteErreur $ctx): array
    {
        $erreurs = [];
        if ($titre === '' || mb_strlen($titre) > 150) {
            $erreurs[] = new Erreur(TypeErreur::TITRE_INVALIDE, $ctx, 'Le titre est obligatoire (150 caractères maximum).');
        }
        if (! in_array($type, self::TYPES, true)) {
            $erreurs[] = new Erreur(TypeErreur::TYPE_INVALIDE, $ctx, 'Choisissez un type d\'événement.');
        }
        if ($couleur !== '' && ! in_array($couleur, self::COULEURS, true)) {
            $erreurs[] = new Erreur(TypeErreur::COULEUR_INVALIDE, $ctx, 'Choisissez une des couleurs proposées.');
        }
        if ($debut === null) {
            $erreurs[] = new Erreur(TypeErreur::DEBUT_INVALIDE, $ctx, 'La date de début est obligatoire et doit exister.');
        }
        if ($fin === null) {
            $erreurs[] = new Erreur(TypeErreur::FIN_INVALIDE, $ctx, 'La date de fin est obligatoire et doit exister.');
        } elseif ($debut !== null && $fin <= $debut) {
            $erreurs[] = new Erreur(TypeErreur::FIN_INVALIDE, $ctx, 'La fin doit être après le début.');
        }
        if (! in_array($visibilite, self::VISIBILITES, true)) {
            $erreurs[] = new Erreur(TypeErreur::VISIBILITE_INVALIDE, $ctx, 'Choisissez une visibilité.');
        }
        if ($visibilite === 'groupe' && ($idGroupe === null || ! $groupeExiste)) {
            $erreurs[] = new Erreur(TypeErreur::GROUPE_INVALIDE, $ctx, 'Choisissez le groupe concerné.');
        }
        if (! in_array($modalite, self::MODALITES, true)) {
            $erreurs[] = new Erreur(TypeErreur::MODALITE_INVALIDE, $ctx, 'Choisissez présentiel ou distanciel.');
        }
        if ($modalite === 'presentiel' && ($adresse === '' || mb_strlen($adresse) > 255)) {
            $erreurs[] = new Erreur(TypeErreur::ADRESSE_MANQUANTE, $ctx, 'L\'adresse est obligatoire pour un événement en présentiel (255 caractères maximum).');
        }
        if ($modalite === 'distanciel' && (! $this->lienValide($lienVisio))) {
            $erreurs[] = new Erreur(TypeErreur::LIEN_VISIO_INVALIDE, $ctx, 'Le lien de visio est obligatoire pour un événement en distanciel (adresse web complète, https://…).');
        }

        return $erreurs;
    }

    /** Date du champ HTML datetime-local (AAAA-MM-JJTHH:MM) ou SQL → AAAA-MM-JJ HH:MM:00, null si elle n'existe pas */
    public function dateHeure(string $valeur): ?string
    {
        $texte = substr(str_replace('T', ' ', trim($valeur)), 0, 16);
        $d     = \DateTime::createFromFormat('!Y-m-d H:i', $texte);

        return ($d && $d->format('Y-m-d H:i') === $texte) ? $texte . ':00' : null;
    }

    /** Date AAAA-MM-JJ, ou la valeur par défaut si elle est absente ou invalide */
    public function jour(string $valeur, string $parDefaut): string
    {
        $d = \DateTime::createFromFormat('!Y-m-d', $valeur);

        return ($d && $d->format('Y-m-d') === $valeur) ? $valeur : $parDefaut;
    }

    private function lienValide(string $lien): bool
    {
        return mb_strlen($lien) <= 255
            && filter_var($lien, FILTER_VALIDATE_URL) !== false
            && in_array(parse_url($lien, PHP_URL_SCHEME), ['http', 'https'], true);
    }
}
