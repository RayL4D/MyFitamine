<?php

namespace App\Libraries\Paiements;

/**
 * Vérifie les règles avant chaque action (EX-PA-01, 02, 03).
 * Renvoie la liste des erreurs trouvées, vide si tout est permis.
 */
class VerificateurPaiements
{
    /** Seul le trésorier ou un membre du bureau gère les paiements */
    public function verifierBureau(bool $estBureau, ContexteErreur $ctx): array
    {
        return $estBureau ? [] : [new Erreur(TypeErreur::PAS_BUREAU, $ctx, 'Seul le trésorier ou un membre du bureau peut gérer les paiements.')];
    }

    /**
     * EX-PA-03 : saisie ou modification d'un paiement.
     *
     * @param array|null  $cotisation ligne de v_cotisations de l'adhérent (null si inconnu)
     * @param string|null $date       date au format SQL (null si invalide)
     * @param float       $reste      reste à payer de l'adhérent, ancien montant remis en cas de modification
     */
    public function verifierPaiement(?array $cotisation, ?string $date, string $montant, string $periode, float $reste, bool $doublon, ContexteErreur $ctx): array
    {
        if ($cotisation === null) {
            return [new Erreur(TypeErreur::ADHERENT_INCONNU, $ctx, "Choisissez un adhérent qui a une cotisation cette saison.")];
        }

        $erreurs = [];
        if ($date === null) {
            $erreurs[] = new Erreur(TypeErreur::DATE_INVALIDE, $ctx, 'La date est obligatoire et doit exister.');
        }
        if (! $this->montantValide($montant)) {
            $erreurs[] = new Erreur(TypeErreur::MONTANT_INVALIDE, $ctx, 'Le montant doit être un nombre supérieur à 0 €.');
        } elseif ((float) $montant > $reste + 0.001) {
            $erreurs[] = new Erreur(TypeErreur::DEPASSEMENT, $ctx, $this->depassement($reste));
        }
        if (mb_strlen($periode) > 50) {
            $erreurs[] = new Erreur(TypeErreur::PERIODE_INVALIDE, $ctx, 'La période fait 50 caractères au maximum.');
        }
        if ($doublon) {
            $erreurs[] = new Erreur(TypeErreur::DOUBLON, $ctx, 'Ce paiement est déjà enregistré (même adhérent, même date, même montant).');
        }

        return $erreurs;
    }

    /** Suppression : le paiement doit exister */
    public function verifierExistence(?array $paiement, ContexteErreur $ctx): array
    {
        return $paiement === null ? [new Erreur(TypeErreur::PAIEMENT_INCONNU, $ctx, "Ce paiement n'existe pas.")] : [];
    }

    /** EX-PA-01 : fichier .xlsx */
    public function verifierFichier(string $extension): array
    {
        return strtolower($extension) === 'xlsx' ? [] : [new Erreur(TypeErreur::FICHIER_INVALIDE, ContexteErreur::IMPORT, 'Choisissez un fichier .xlsx.')];
    }

    /**
     * Raison du refus d'une ligne du tableur (champs manquants ou invalides), null si elle est lisible.
     *
     * @param array<int, float> $restes reste à payer de chaque adhérent connu
     */
    public function raisonRefusLigne(string $idAdherent, ?string $date, string $montant, array $restes): ?string
    {
        return match (true) {
            $idAdherent === ''                                                   => 'numéro d\'adhérent manquant',
            ! is_numeric($idAdherent) || (float) $idAdherent != (int) $idAdherent || ! array_key_exists((int) $idAdherent, $restes) => "adhérent inconnu (n° {$idAdherent})",
            $date === null                                                       => 'date invalide',
            ! $this->montantValide($montant)                                     => 'montant vide ou invalide',
            default                                                              => null,
        };
    }

    /** Raison du refus si le montant dépasse le reste à payer, null sinon (vérifié après les doublons) */
    public function raisonDepassement(float $montant, float $reste): ?string
    {
        return $montant > $reste + 0.001 ? $this->depassement($reste) : null;
    }

    /** Date SQL AAAA-MM-JJ si la date existe, null sinon */
    public function dateSql(string $valeur): ?string
    {
        $d = \DateTime::createFromFormat('!Y-m-d', $valeur);

        return ($d && $d->format('Y-m-d') === $valeur) ? $valeur : null;
    }

    /** Accepte une date Excel (nombre de jours depuis 1900) ou un texte JJ/MM/AAAA. */
    public function dateTableur(string $valeur): ?string
    {
        if (is_numeric($valeur)) {
            return gmdate('Y-m-d', ((int) $valeur - 25569) * 86400);
        }
        $d = \DateTime::createFromFormat('!d/m/Y', $valeur);

        return ($d && $d->format('d/m/Y') === $valeur) ? $d->format('Y-m-d') : null;
    }

    private function montantValide(string $montant): bool
    {
        return is_numeric($montant) && round((float) $montant, 2) > 0;
    }

    /** Message quand le montant dépasse le reste à payer */
    private function depassement(float $reste): string
    {
        return $reste <= 0
            ? 'La cotisation de cet adhérent est déjà réglée : aucun paiement supplémentaire possible.'
            : 'Le montant dépasse le reste à payer (' . number_format($reste, 2, ',', ' ') . ' €).';
    }
}
