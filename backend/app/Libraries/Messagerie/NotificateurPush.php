<?php

namespace App\Libraries\Messagerie;

use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Envoie les notifications push (EX-MSG-03, bibliothèque minishlink/web-push).
 *
 * Le contenu des messages n'est jamais envoyé : seulement le nom de la conversation
 * et l'auteur·rice. C'est le service worker du navigateur (frontend/src/sw.js) qui
 * regroupe les notifications d'une même conversation (« Équipe Seniors : 3 nouveaux messages »).
 *
 * Sans clés VAPID dans le .env, rien n'est envoyé (la messagerie marche sans notifications).
 */
class NotificateurPush
{
    private ?WebPush $webPush = null;

    public function __construct(private DepotMessagerie $depot)
    {
        $clePublique = (string) env('VAPID_PUBLIC_KEY', '');
        $clePrivee   = (string) env('VAPID_PRIVATE_KEY', '');

        if ($clePublique !== '' && $clePrivee !== '' && class_exists(WebPush::class)) {
            $this->webPush = new WebPush(['VAPID' => [
                'subject'    => (string) env('VAPID_SUBJECT', 'mailto:contact@myfitamine.fr'),
                'publicKey'  => $clePublique,
                'privateKey' => $clePrivee,
            ]], logger: service('logger')); // avertissements dans writable/logs, pas en page d'erreur
        }
    }

    /** Clé publique VAPID, dont le navigateur a besoin pour s'abonner ('' si non configurée) */
    public static function clePublique(): string
    {
        return (string) env('VAPID_PUBLIC_KEY', '');
    }

    /** Prévient les membres de la conversation (sauf l'auteur·rice) qui ont gardé les notifications */
    public function nouveauMessage(array $conversation, array $message): void
    {
        $this->envoyer((int) $conversation['id'], (int) $message['auteur_id'], [
            'type'            => 'nouveau-message',
            'conversation_id' => (int) $conversation['id'],
            'conversation'    => $conversation['nom'],
            'message_id'      => (int) $message['id'],
            'auteur'          => self::nomCourt((string) $message['auteur']),
        ]);
    }

    /** Retire le message supprimé des notifications déjà affichées */
    public function messageSupprime(array $conversation, array $message): void
    {
        $this->envoyer((int) $conversation['id'], (int) $message['auteur_id'], [
            'type'            => 'message-supprime',
            'conversation_id' => (int) $conversation['id'],
            'conversation'    => $conversation['nom'],
            'message_id'      => (int) $message['id'],
        ]);
    }

    private function envoyer(int $idConversation, int $idAuteur, array $donnees): void
    {
        if ($this->webPush === null) {
            return;
        }

        $contenu = json_encode($donnees, JSON_UNESCAPED_UNICODE);
        foreach ($this->depot->abonnementsAPrevenir($idConversation, $idAuteur) as $abonnement) {
            $this->webPush->queueNotification(Subscription::create([
                'endpoint' => $abonnement['endpoint'],
                'keys'     => ['p256dh' => $abonnement['p256dh'], 'auth' => $abonnement['auth']],
            ]), $contenu);
        }

        // Un appareil désabonné (application désinstallée, autorisation retirée) est oublié
        foreach ($this->webPush->flush() as $rapport) {
            // Trace dans writable/logs : utile pour comprendre une notification qui n'arrive pas
            log_message($rapport->isSuccess() ? 'info' : 'error', 'Push {etat} vers {fin} : {raison}', [
                'etat'   => $rapport->isSuccess() ? 'envoyé' : 'refusé',
                'fin'    => substr($rapport->getEndpoint(), 0, 60),
                'raison' => $rapport->isSuccess() ? 'OK' : $rapport->getReason(),
            ]);
            if ($rapport->isSubscriptionExpired()) {
                $this->depot->supprimerAbonnement($rapport->getEndpoint());
            }
        }
    }

    /** « Julie Lemoine » → « Julie L. » */
    private static function nomCourt(string $nomComplet): string
    {
        $mots = preg_split('/\s+/', trim($nomComplet));

        return count($mots) > 1 ? $mots[0] . ' ' . mb_substr($mots[1], 0, 1) . '.' : $mots[0];
    }
}
