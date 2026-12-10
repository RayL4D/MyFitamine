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
        private DiffuseurPusher $diffuseur,
        private NotificateurPush $notificateur
    ) {
    }

    /** @return Erreur[] */
    public function publier(int $idAuteur, int $idConversation, string $texte, ?int $idCite): array
    {
        $participation = $this->depot->participation($idConversation, $idAuteur);
        $messageCite   = $idCite !== null ? $this->depot->message($idCite) : null;
        $erreurs       = $this->verificateur->verifierPublication($participation, $texte, $idCite, $messageCite);

        if ($erreurs === []) {
            $id      = $this->depot->ajouterMessage($idConversation, $idAuteur, trim($texte), $idCite);
            $message = $this->depot->messageAffiche($id);
            $this->diffuseur->messagePublie($idConversation, $message);
            $this->notificateur->nouveauMessage($this->depot->conversation($idConversation), $message);
        }

        return $erreurs;
    }

    /**
     * Crée un groupe de discussion avec son ou sa créateur·rice et les membres choisi·es.
     * @return array{erreurs: Erreur[], id: int|null}
     */
    public function creerGroupe(int $idCreateur, string $nom, array $idsMembres): array
    {
        $autres  = array_values(array_unique(array_diff(array_map('intval', $idsMembres), [$idCreateur])));
        $erreurs = $this->verificateur->verifierCreationGroupe(
            $this->depot->adherent($idCreateur), $nom, $autres, $this->depot->adherentsExistants($autres));

        if ($erreurs !== []) {
            return ['erreurs' => $erreurs, 'id' => null];
        }

        $participants = [$idCreateur, ...$autres];
        $id           = $this->depot->creerGroupe(trim($nom), $participants);
        $this->diffuseur->conversationCreee($id, $participants);

        return ['erreurs' => [], 'id' => $id];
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
            $this->notificateur->messageSupprime($this->depot->conversation((int) $message['conversation_id']), $message);
        }

        return $erreurs;
    }

    /** @return Erreur[] */
    public function abonner(int $idAdherent, array $abonnement): array
    {
        $erreurs = $this->verificateur->verifierAbonnement($this->depot->adherent($idAdherent), $abonnement);

        if ($erreurs === []) {
            $this->depot->enregistrerAbonnement($idAdherent, $abonnement['endpoint'], $abonnement['p256dh'], $abonnement['auth']);
        }

        return $erreurs;
    }

    /** @return Erreur[] */
    public function changerNotifications(int $idAdherent, int $idConversation, bool $actives): array
    {
        $erreurs = $this->verificateur->verifierNotifications($this->depot->participation($idConversation, $idAdherent));

        if ($erreurs === []) {
            $this->depot->changerNotifications($idConversation, $idAdherent, $actives);
        }

        return $erreurs;
    }

    public function marquerLu(int $idAdherent, int $idConversation): array
    {
        $erreurs = $this->verificateur->verifierLecture($this->depot->participation($idConversation, $idAdherent));

        if ($erreurs === []) {
            $this->depot->marquerLu($idConversation, $idAdherent);
        }

        return $erreurs;
    }
}
