<?php

namespace App\Libraries\Messagerie;

/**
 * Façade de la messagerie : seul point d'entrée du module.
 * Paramètres = identifiants, aucune boucle ni condition.
 */
class GestionMessagerie
{
    private DepotMessagerie $depot;
    private ServiceMessages $service;
    private ServiceMembres $membres;

    public function __construct()
    {
        $this->depot   = new DepotMessagerie();
        $verificateur  = new VerificateurMessagerie();
        $diffuseur     = new DiffuseurPusher();
        $this->service = new ServiceMessages($this->depot, $verificateur, $diffuseur, new NotificateurPush($this->depot));
        $this->membres = new ServiceMembres($this->depot, $verificateur, $diffuseur);
    }

    public function getConversations(int $idAdherent): array
    {
        return $this->depot->conversationsDe($idAdherent);
    }

    public function getMessages(int $idConversation): array
    {
        return $this->depot->messages($idConversation);
    }

    /** Adhérent·es proposé·es quand on compose un groupe de discussion */
    public function getAdherents(): array
    {
        return $this->depot->adherents();
    }

    /**
     * Crée un groupe de discussion ; le ou la créateur·rice en fait partie d'office.
     * @param int[] $idsMembres autres membres
     * @return array{erreurs: Erreur[], id: int|null}
     */
    public function creerGroupe(int $idCreateur, string $nom, array $idsMembres): array
    {
        return $this->service->creerGroupe($idCreateur, $nom, $idsMembres);
    }

    /** Groupes du club (avec leurs membres) pour créer leur canal */
    public function getGroupesDuClub(): array
    {
        return $this->depot->groupes();
    }

    /** Membres d'une conversation, modérateur·rices en premier */
    public function getMembres(int $idConversation): array
    {
        return $this->depot->membres($idConversation);
    }

    /**
     * EX-MSG-01 : un membre du bureau crée un canal (par exemple le canal par défaut d'un nouveau groupe du club).
     * Les autres parties peuvent l'appeler à la création d'un groupe ou d'une équipe.
     * @return array{erreurs: Erreur[], id: int|null}
     */
    public function creerCanal(int $idCreateur, string $nom, array $idsMembres, array $idsModerateurs, ?int $idGroupe = null): array
    {
        return $this->membres->creerCanal($idCreateur, $nom, $idsMembres, $idsModerateurs, $idGroupe);
    }

    /** @return Erreur[] */
    public function nommerModerateur(int $idDemandeur, int $idConversation, int $idAdherent): array
    {
        return $this->membres->nommerModerateur($idDemandeur, $idConversation, $idAdherent);
    }

    /** @return Erreur[] */
    public function ajouterMembre(int $idDemandeur, int $idConversation, int $idAdherent): array
    {
        return $this->membres->ajouterMembre($idDemandeur, $idConversation, $idAdherent);
    }

    /** @return Erreur[] */
    public function retirerMembre(int $idDemandeur, int $idConversation, int $idAdherent): array
    {
        return $this->membres->retirerMembre($idDemandeur, $idConversation, $idAdherent);
    }

    /** @return Erreur[] */
    public function quitterConversation(int $idAdherent, int $idConversation): array
    {
        return $this->membres->quitter($idAdherent, $idConversation);
    }

    /** @return Erreur[] liste vide si le message est publié */
    public function publierMessage(int $idAuteur, int $idConversation, string $texte, ?int $idMessageCite): array
    {
        return $this->service->publier($idAuteur, $idConversation, $texte, $idMessageCite);
    }

    /** @return Erreur[] liste vide si le message est supprimé */
    public function supprimerMessage(int $idDemandeur, int $idMessage): array
    {
        return $this->service->supprimer($idDemandeur, $idMessage);
    }

    /** Clé publique VAPID que le navigateur utilise pour s'abonner aux notifications ('' si non configurée) */
    public function getClePubliquePush(): string
    {
        return NotificateurPush::clePublique();
    }

    /**
     * Enregistre l'appareil d'un·e adhérent·e pour les notifications push (EX-MSG-03).
     *
     * @param array $abonnement ['endpoint' => ..., 'p256dh' => ..., 'auth' => ...]
     * @return Erreur[] liste vide si l'appareil est enregistré
     */
    public function abonnerAuxNotifications(int $idAdherent, array $abonnement): array
    {
        return $this->service->abonner($idAdherent, $abonnement);
    }

    /** @return Erreur[] liste vide si le réglage est enregistré */
    public function changerNotifications(int $idAdherent, int $idConversation, bool $actives): array
    {
        return $this->service->changerNotifications($idAdherent, $idConversation, $actives);
    }

    /** L'adhérent·e a lu la conversation jusqu'au dernier message : son compteur de non-lus revient à 0 */
    public function marquerLu(int $idAdherent, int $idConversation): array
    {
        return $this->service->marquerLu($idAdherent, $idConversation);
    }
}
