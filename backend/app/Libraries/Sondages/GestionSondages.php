<?php

namespace App\Libraries\Sondages;

use App\Libraries\Messagerie\DepotMessagerie;

/**
 * Façade des sondages de la messagerie : seul point d'entrée du module.
 * Paramètres = identifiants, aucune boucle ni condition, erreurs renvoyées en liste.
 *
 * Un sondage est consultatif : ouvert à tous les membres de la conversation,
 * y compris les moins de 16 ans, et il ne valide aucune proposition.
 */
class GestionSondages
{
    private ServiceSondages $service;

    public function __construct()
    {
        $this->service = new ServiceSondages(
            new DepotSondages(),
            new DepotMessagerie(),
            new VerificateurSondages(),
            new DiffuseurSondages()
        );
    }

    /** Sondages d'une conversation, avec la réponse de l'adhérent·e (champ ma_reponse) */
    public function getSondages(int $idConversation, int $idAdherent): array
    {
        return $this->service->sondages($idConversation, $idAdherent);
    }

    /**
     * @param string[] $options de 2 à 5 réponses possibles
     * @return Erreur[] liste vide si le sondage est publié
     */
    public function creerSondage(int $idAuteur, int $idConversation, string $question, array $options, string $dateFin): array
    {
        return $this->service->creer($idAuteur, $idConversation, $question, $options, $dateFin);
    }

    /** @return Erreur[] liste vide si la réponse est enregistrée */
    public function repondre(int $idAdherent, int $idSondage, int $idOption): array
    {
        return $this->service->repondre($idAdherent, $idSondage, $idOption);
    }
}
