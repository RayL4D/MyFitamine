<?php

namespace App\Libraries\Messagerie;

use Pusher\Pusher;

/**
 * Envoie les événements en temps réel (bibliothèque Pusher).
 * Chaque conversation a sa chaîne : « conversation-{id} ».
 */
class DiffuseurPusher
{
    private Pusher $pusher;

    public function __construct()
    {
        $this->pusher = new Pusher(
            env('PUSHER_KEY'),
            env('PUSHER_SECRET'),
            env('PUSHER_APP_ID'),
            ['cluster' => env('PUSHER_CLUSTER'), 'useTLS' => true]
        );
    }

    public function messagePublie(int $idConversation, array $message): void
    {
        $this->pusher->trigger('conversation-' . $idConversation, 'nouveau-message', $message);
    }

    public function messageSupprime(int $idConversation, int $idMessage): void
    {
        $this->pusher->trigger('conversation-' . $idConversation, 'message-supprime', ['id' => $idMessage]);
    }
}
