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
        $this->service = new ServiceMessages($this->depot, new VerificateurMessagerie(), new DiffuseurPusher());
    }

    public function getConversations(int $idAdherent): array
    {
        return $this->depot->conversationsDe($idAdherent);
    }

    public function getMessages(int $idConversation): array
    {
        return $this->depot->messages($idConversation);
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
}
