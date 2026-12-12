<?php

namespace App\Libraries\Paiements;

/**
 * Façade de la partie Paiements : seul point d'entrée du module (EX-PA-01, 02, 03).
 * Paramètres = identifiants et valeurs simples, aucune boucle ni condition :
 * tout le travail est délégué à ServicePaiements.
 */
class GestionPaiements
{
    private ServicePaiements $service;

    public function __construct()
    {
        $this->service = new ServicePaiements(new DepotPaiements(), new VerificateurPaiements(), new LecteurXlsx(), new EcrivainXlsx());
    }

    // ----- Consultation -----

    /** État de la cotisation de chaque adhérent actif : dû, payé, reste, état */
    public function getCotisations(): array
    {
        return $this->service->cotisations();
    }

    /** Paiements d'un adhérent, du plus récent au plus ancien */
    public function getHistorique(int $idAdherent): array
    {
        return $this->service->historique($idAdherent);
    }

    // ----- Actions (bureau) : liste d'erreurs, vide si tout s'est bien passé -----

    /** @return Erreur[] EX-PA-03 : saisir un paiement en espèces */
    public function creerPaiement(int $idAuteur, int $idAdherent, string $date, string $montant, string $periode): array
    {
        return $this->service->creer($idAuteur, $idAdherent, $date, $montant, $periode);
    }

    /** @return Erreur[] EX-PA-03 : modifier un paiement */
    public function modifierPaiement(int $idAuteur, int $idPaiement, int $idAdherent, string $date, string $montant, string $periode): array
    {
        return $this->service->modifier($idAuteur, $idPaiement, $idAdherent, $date, $montant, $periode);
    }

    /** @return Erreur[] EX-PA-03 : supprimer un paiement */
    public function supprimerPaiement(int $idAuteur, int $idPaiement): array
    {
        return $this->service->supprimer($idAuteur, $idPaiement);
    }

    /**
     * EX-PA-01 / EX-PA-03 : importer le tableur Excel (modèle public/modele_paiements.xlsx).
     *
     * @return array{erreurs: Erreur[], rapport: array|null}
     */
    public function importerTableur(int $idAuteur, string $chemin, string $extension): array
    {
        return $this->service->importer($idAuteur, $chemin, $extension);
    }

    /**
     * EX-PA-02 : exporter les paiements et l'état des cotisations en .xlsx.
     *
     * @return array{erreurs: Erreur[], fichier: string|null}
     */
    public function exporterTableur(int $idAuteur): array
    {
        return $this->service->exporter($idAuteur);
    }
}
