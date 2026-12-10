<?php

namespace App\Libraries\Agenda;

/**
 * Façade de la partie Agenda : seul point d'entrée du module (EX-AG-01, 02).
 * Paramètres = identifiants et valeurs simples, aucune boucle ni condition :
 * tout le travail est délégué à ServiceAgenda.
 */
class GestionAgenda
{
    private ServiceAgenda $service;

    public function __construct()
    {
        $this->service = new ServiceAgenda(new DepotAgenda(), new VerificateurAgenda());
    }

    // ----- Consultation (EX-AG-01) -----

    /**
     * Événements qui commencent entre deux dates (AAAA-MM-JJ, incluses).
     * $public = vrai : partie publique du site (événements publics, sans lien de visio).
     */
    public function getEvenements(int $idAdherent, string $debut, string $fin, bool $public): array
    {
        return $this->service->evenements($idAdherent, $debut, $fin, $public);
    }

    /** Groupes du socle, proposés pour un événement réservé à un groupe */
    public function getGroupes(): array
    {
        return $this->service->groupes();
    }

    // ----- Actions du bureau (EX-AG-02) -----

    /**
     * Créer un événement. $couleur vide = couleur du type ; $idGroupe seulement si $visibilite = groupe.
     *
     * @return array{erreurs: Erreur[], id: int|null}
     */
    public function creerEvenement(int $idAuteur, string $titre, string $type, string $couleur, string $debut, string $fin, string $visibilite, ?int $idGroupe, string $modalite, string $adresse, string $lienVisio): array
    {
        return $this->service->creer($idAuteur, [
            'titre' => $titre, 'type' => $type, 'couleur' => $couleur, 'debut' => $debut, 'fin' => $fin,
            'visibilite' => $visibilite, 'groupe_id' => $idGroupe, 'modalite' => $modalite, 'adresse' => $adresse, 'lien_visio' => $lienVisio,
        ]);
    }

    /** @return Erreur[] Modifier un événement (pas s'il est annulé) */
    public function modifierEvenement(int $idAuteur, int $idEvenement, string $titre, string $type, string $couleur, string $debut, string $fin, string $visibilite, ?int $idGroupe, string $modalite, string $adresse, string $lienVisio): array
    {
        return $this->service->modifier($idAuteur, $idEvenement, [
            'titre' => $titre, 'type' => $type, 'couleur' => $couleur, 'debut' => $debut, 'fin' => $fin,
            'visibilite' => $visibilite, 'groupe_id' => $idGroupe, 'modalite' => $modalite, 'adresse' => $adresse, 'lien_visio' => $lienVisio,
        ]);
    }

    /** @return Erreur[] Annuler un événement : il reste affiché, barré */
    public function annulerEvenement(int $idAuteur, int $idEvenement): array
    {
        return $this->service->annuler($idAuteur, $idEvenement);
    }
}
