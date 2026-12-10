<?php

namespace App\Libraries\Vote;

/**
 * Façade de la partie Vote : seul point d'entrée du module (EX-VOT-01, 02, 03).
 * Paramètres = identifiants et valeurs simples, aucune boucle ni condition :
 * tout le travail est délégué à ServiceVotes.
 */
class GestionVote
{
    private ServiceVotes $service;

    public function __construct()
    {
        $depot         = new DepotVote();
        $this->service = new ServiceVotes($depot, new VerificateurVote(), new CompteurResultat());
    }

    // ----- Consultation -----

    /** Votes visibles par l'adhérent : ceux de l'association et ceux de ses groupes */
    public function getVotes(int $idAdherent): array
    {
        return $this->service->lister($idAdherent);
    }

    /** Règles en vigueur : quorum, majorité, âge minimum */
    public function getParametres(): array
    {
        return $this->service->parametres();
    }

    /** Adhérent·es actif·ves proposé·es dans « Connecté en tant que » (connexion simulée) */
    public function getAdherentsDemo(): array
    {
        return $this->service->adherentsDemo();
    }

    /** Groupes dont l'adhérent est responsable (pour créer un vote de groupe) */
    public function getGroupesResponsable(int $idAdherent): array
    {
        return $this->service->groupesResponsable($idAdherent);
    }

    /** Nombre de votants autorisés si le vote commençait à cette date */
    public function getApercuVotants(string $portee, ?int $idGroupe, string $dateDebut): array
    {
        return $this->service->apercuVotants($portee, $idGroupe, $dateDebut);
    }

    // ----- Actions : liste d'erreurs, vide si tout s'est bien passé -----

    /** @return Erreur[] EX-VOT-02 : voter « pour » ou « contre », une seule fois */
    public function voter(int $idAdherent, int $idVote, string $choix): array
    {
        return $this->service->voter($idAdherent, $idVote, $choix);
    }

    /** @return Erreur[] EX-VOT-01 : créer un vote (règles et votants figés) */
    public function creerVote(int $idCreateur, string $portee, ?int $idGroupe, string $titre, string $description, string $dateDebut, string $dateFin): array
    {
        return $this->service->creer($idCreateur, $portee, $idGroupe, $titre, $description, $dateDebut, $dateFin);
    }

    /** @return Erreur[] Le bureau change les règles par défaut (les votes existants gardent les leurs) */
    public function modifierParametres(int $idAdherent, int $quorumNum, int $quorumDen, int $majoriteNum, int $majoriteDen): array
    {
        return $this->service->modifierParametres($idAdherent, $quorumNum, $quorumDen, $majoriteNum, $majoriteDen);
    }

    // ----- Horloge système -----

    /** EX-VOT-03 : ouvre les votes arrivés à leur date de début, clôture ceux arrivés à leur date de fin */
    public function cloturerVotes(): array
    {
        return $this->service->mettreAJourEtats();
    }
}
