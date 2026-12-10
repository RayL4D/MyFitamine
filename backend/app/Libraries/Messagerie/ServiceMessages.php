<?php

namespace App\Libraries\Messagerie;

/**
 * Logique de publication et de suppression : la façade lui délègue tout,
 * pour garder la façade sans conditions.
 */
class ServiceMessages
{
    public function __construct(
        private DepotMessagerie $depot,
        private VerificateurMessagerie $verificateur,
        private DiffuseurPusher $diffuseur
    ) {
    }

    /** @return Erreur[] */
    public function publier(int $idAuteur, int $idConversation, string $texte, ?int $idCite): array
    {
        $participation = $this->depot->participation($idConversation, $idAuteur);
        $messageCite   = $idCite !== null ? $this->depot->message($idCite) : null;
        $erreurs       = $this->verificateur->verifierPublication($participation, $texte, $idCite, $messageCite);

        if ($erreurs === []) {
            $id = $this->depot->ajouterMessage($idConversation, $idAuteur, trim($texte), $idCite);
            $this->diffuseur->messagePublie($idConversation, $this->depot->messageAffiche($id));
        }

        return $erreurs;
    }

    /** @return Erreur[] */
    public function supprimer(int $idDemandeur, int $idMessage): array
    {
        $message       = $this->depot->message($idMessage);
        $participation = $message ? $this->depot->participation((int) $message['conversation_id'], $idDemandeur) : null;
        $erreurs       = $this->verificateur->verifierSuppression($message, $participation, $idDemandeur);

        if ($erreurs === []) {
            $this->depot->marquerSupprime($idMessage);
            $this->diffuseur->messageSupprime((int) $message['conversation_id'], $idMessage);
        }

        return $erreurs;
    }
}
