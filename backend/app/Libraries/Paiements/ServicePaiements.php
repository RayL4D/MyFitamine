<?php

namespace App\Libraries\Paiements;

/**
 * Logique de la partie Paiements : la façade lui délègue tout, pour rester sans conditions.
 * Les vérifications sont dans VerificateurPaiements, le SQL dans DepotPaiements,
 * la lecture et l'écriture du tableur dans LecteurXlsx et EcrivainXlsx.
 */
class ServicePaiements
{
    public function __construct(
        private DepotPaiements $depot,
        private VerificateurPaiements $verificateur,
        private LecteurXlsx $lecteur,
        private EcrivainXlsx $ecrivain
    ) {
    }

    // =================================================================
    //  Consultation
    // =================================================================

    public function cotisations(): array
    {
        return $this->depot->cotisations();
    }

    public function historique(int $idAdherent): array
    {
        return $this->depot->historique($idAdherent);
    }

    // =================================================================
    //  EX-PA-03 : saisie, modification, suppression
    // =================================================================

    public function creer(int $idAuteur, int $idAdherent, string $date, string $montant, string $periode): array
    {
        $ctx     = ContexteErreur::SAISIE;
        $erreurs = $this->verificateur->verifierBureau($this->depot->estBureau($idAuteur), $ctx);
        if ($erreurs !== []) {
            return $erreurs;
        }

        $dateSql    = $this->verificateur->dateSql($date);
        $cotisation = $this->depot->cotisation($idAdherent);
        $reste      = (float) ($cotisation['reste_a_payer'] ?? 0);
        $doublon    = $dateSql !== null && is_numeric($montant) && $this->depot->existe($idAdherent, $dateSql, round((float) $montant, 2));
        $erreurs    = $this->verificateur->verifierPaiement($cotisation, $dateSql, $montant, $periode, $reste, $doublon, $ctx);
        if ($erreurs !== []) {
            return $erreurs;
        }

        $ok = $this->depot->ajouter($idAdherent, $dateSql, round((float) $montant, 2), $this->periode($periode), 'saisie', $this->maintenant());

        return $this->resultat($ok, $ctx);
    }

    public function modifier(int $idAuteur, int $idPaiement, int $idAdherent, string $date, string $montant, string $periode): array
    {
        $ctx     = ContexteErreur::MODIFICATION;
        $ancien  = $this->depot->paiement($idPaiement);
        $erreurs = [
            ...$this->verificateur->verifierBureau($this->depot->estBureau($idAuteur), $ctx),
            ...$this->verificateur->verifierExistence($ancien, $ctx),
        ];
        if ($erreurs !== []) {
            return $erreurs;
        }

        // L'ancien montant est remis au reste à payer s'il s'agit du même adhérent
        $dateSql    = $this->verificateur->dateSql($date);
        $cotisation = $this->depot->cotisation($idAdherent);
        $reste      = (float) ($cotisation['reste_a_payer'] ?? 0)
            + ((int) $ancien['adherent_id'] === $idAdherent ? (float) $ancien['montant'] : 0);
        $doublon = $dateSql !== null && is_numeric($montant) && $this->depot->existe($idAdherent, $dateSql, round((float) $montant, 2), $idPaiement);
        $erreurs = $this->verificateur->verifierPaiement($cotisation, $dateSql, $montant, $periode, $reste, $doublon, $ctx);
        if ($erreurs !== []) {
            return $erreurs;
        }

        $ok = $this->depot->modifier($idPaiement, $idAdherent, $dateSql, round((float) $montant, 2), $this->periode($periode), $this->maintenant());

        return $this->resultat($ok, $ctx);
    }

    public function supprimer(int $idAuteur, int $idPaiement): array
    {
        $ctx     = ContexteErreur::SUPPRESSION;
        $erreurs = [
            ...$this->verificateur->verifierBureau($this->depot->estBureau($idAuteur), $ctx),
            ...$this->verificateur->verifierExistence($this->depot->paiement($idPaiement), $ctx),
        ];

        return $erreurs !== [] ? $erreurs : $this->resultat($this->depot->supprimer($idPaiement), $ctx);
    }

    // =================================================================
    //  EX-PA-01 / EX-PA-03 : import du tableur
    // =================================================================

    /**
     * @return array{erreurs: Erreur[], rapport: array|null}
     *         rapport = { importes, doublons, refuses: [{ ligne, raison }] }
     */
    public function importer(int $idAuteur, string $chemin, string $extension): array
    {
        $ctx     = ContexteErreur::IMPORT;
        $erreurs = [
            ...$this->verificateur->verifierBureau($this->depot->estBureau($idAuteur), $ctx),
            ...$this->verificateur->verifierFichier($extension),
        ];
        if ($erreurs !== []) {
            return ['erreurs' => $erreurs, 'rapport' => null];
        }

        try {
            $lignes = $this->lecteur->lire($chemin);
        } catch (\Throwable) {
            return ['erreurs' => [new Erreur(TypeErreur::FICHIER_INVALIDE, $ctx, 'Le fichier ne respecte pas le modèle : rien n\'a été importé.')], 'rapport' => null];
        }

        $restes     = $this->depot->restes();
        $maintenant = $this->maintenant();
        $rapport    = ['importes' => 0, 'doublons' => 0, 'refuses' => []];

        foreach ($lignes as $num => [$id, $date, $montant, $periode]) {
            $dateSql = $this->verificateur->dateTableur($date);
            $raison  = $this->verificateur->raisonRefusLigne($id, $dateSql, $montant, $restes);
            if ($raison !== null) {
                $rapport['refuses'][] = ['ligne' => $num, 'raison' => $raison];

                continue;
            }

            $idAdherent = (int) $id;
            $somme      = round((float) $montant, 2);
            if ($this->depot->existe($idAdherent, $dateSql, $somme)) {
                $rapport['doublons']++; // déjà enregistré : ignoré, on peut réimporter le même fichier

                continue;
            }
            $raison = $this->verificateur->raisonDepassement($somme, $restes[$idAdherent]);
            if ($raison !== null) {
                $rapport['refuses'][] = ['ligne' => $num, 'raison' => $raison];

                continue;
            }

            $this->depot->ajouter($idAdherent, $dateSql, $somme, $this->periode($periode), 'import_excel', $maintenant);
            $restes[$idAdherent] -= $somme;
            $rapport['importes']++;
        }

        return ['erreurs' => [], 'rapport' => $rapport];
    }

    // =================================================================
    //  EX-PA-02 : export du tableur
    // =================================================================

    /** @return array{erreurs: Erreur[], fichier: string|null} chemin d'un .xlsx temporaire */
    public function exporter(int $idAuteur): array
    {
        $erreurs = $this->verificateur->verifierBureau($this->depot->estBureau($idAuteur), ContexteErreur::EXPORT);
        if ($erreurs !== []) {
            return ['erreurs' => $erreurs, 'fichier' => null];
        }

        // Onglet 1 « Paiements » : mêmes colonnes que le modèle d'import, pour pouvoir le réimporter tel quel
        $paiements = [['N° adhérent', 'Date (JJ/MM/AAAA)', 'Montant (€)', 'Période']];
        foreach ($this->depot->tousLesPaiements() as $p) {
            $paiements[] = [(int) $p['adherent_id'], date('d/m/Y', strtotime($p['date_paiement'])), (float) $p['montant'], (string) $p['periode']];
        }

        // Onglet 2 « Adhérents » : mêmes valeurs que l'écran Paiements
        $adherents = [['N° adhérent', 'Nom', 'Prénom', 'Statut', 'Formule', 'Montant dû (€)', 'Montant payé (€)', 'Reste à payer (€)', 'État']];
        foreach ($this->depot->cotisations() as $c) {
            $adherents[] = [(int) $c['adherent_id'], $c['nom'], $c['prenom'], $c['statut'], $c['formule'],
                (float) $c['montant_du'], (float) $c['montant_paye'], (float) $c['reste_a_payer'], $c['etat']];
        }

        return ['erreurs' => [], 'fichier' => $this->ecrivain->creer(['Paiements' => $paiements, 'Adhérents' => $adherents])];
    }

    // =================================================================

    private function periode(string $periode): ?string
    {
        return trim($periode) === '' ? null : trim($periode);
    }

    private function resultat(bool $ok, ContexteErreur $ctx): array
    {
        return $ok ? [] : [new Erreur(TypeErreur::ECHEC_ENREGISTREMENT, $ctx, "L'enregistrement a échoué, réessayez.")];
    }

    private function maintenant(): string
    {
        return date('Y-m-d H:i:s');
    }
}
