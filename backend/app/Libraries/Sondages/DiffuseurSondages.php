<?php

namespace App\Libraries\Sondages;

use Pusher\Pusher;
use Throwable;

/**
 * Envoie les événements des sondages en temps réel, sur la chaîne de la messagerie
 * « conversation-{id} » (même chaîne que les messages, comme prévu dans INTERFACE-MESSAGERIE.md).
 *
 * Sans clés Pusher (démo locale), rien n'est envoyé ; si Pusher ne répond pas, l'erreur
 * est notée dans le journal : le sondage reste enregistré, les autres le verront en rechargeant.
 */
class DiffuseurSondages
{
    private ?Pusher $pusher = null;

    public function __construct()
    {
        $cle = (string) env('PUSHER_KEY', '');

        if ($cle !== '') {
            $this->pusher = new Pusher(
                $cle,
                (string) env('PUSHER_SECRET', ''),
                (string) env('PUSHER_APP_ID', ''),
                ['cluster' => env('PUSHER_CLUSTER'), 'useTLS' => true]
            );
        }
    }

    public function nouveauSondage(int $idConversation, array $sondage): void
    {
        $this->envoyer($idConversation, 'nouveau-sondage', $sondage);
    }

    public function sondageMisAJour(int $idConversation, array $sondage): void
    {
        $this->envoyer($idConversation, 'sondage-mis-a-jour', $sondage);
    }

    private function envoyer(int $idConversation, string $evenement, array $donnees): void
    {
        if ($this->pusher === null) {
            return;
        }

        try {
            $this->pusher->trigger('conversation-' . $idConversation, $evenement, $donnees);
        } catch (Throwable $e) {
            log_message('error', 'Sondages : envoi Pusher impossible (' . $evenement . ') : ' . $e->getMessage());
        }
    }
}
