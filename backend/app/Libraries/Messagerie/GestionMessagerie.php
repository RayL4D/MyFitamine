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

    public function __construct()
    {
        $this->depot   = new DepotMessagerie();
        $this->service = new ServiceMessages(
            $this->depot,
            new VerificateurMessagerie(),
            new DiffuseurPusher(),
            new NotificateurPush($this->depot)
        );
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
