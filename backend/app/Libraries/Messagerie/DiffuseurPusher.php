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

    /** Prévient chaque membre qu'il fait partie d'une nouvelle conversation (chaîne « adherent-{id} ») */
    public function conversationCreee(int $idConversation, array $idsMembres): void
    {
        $this->pusher->trigger(array_map(static fn (int $id) => 'adherent-' . $id, $idsMembres),
            'nouvelle-conversation', ['conversation_id' => $idConversation]);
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
