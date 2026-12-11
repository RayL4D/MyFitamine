<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\Messagerie\GestionMessagerie;

/** Contrôleur HTTP de la messagerie : transforme les requêtes en appels à la façade */
class Messagerie extends BaseController
{
    private GestionMessagerie $messagerie;

    public function __construct()
    {
        $this->messagerie = new GestionMessagerie();
    }

    public function conversations(int $idAdherent)
    {
        return $this->response->setJSON($this->messagerie->getConversations($idAdherent));
    }

    public function messages(int $idConversation)
    {
        return $this->response->setJSON($this->messagerie->getMessages($idConversation));
    }

    /** POST /api/conversations/{id}/messages  corps JSON : { "auteur_id": 1, "texte": "...", "message_cite_id": null } */
    public function publier(int $idConversation)
    {
        $corps   = $this->request->getJSON(true) ?? [];
        $erreurs = $this->messagerie->publierMessage(
            (int) ($corps['auteur_id'] ?? 0),
            $idConversation,
            (string) ($corps['texte'] ?? ''),
            isset($corps['message_cite_id']) ? (int) $corps['message_cite_id'] : null
        );

        return $this->repondre($erreurs);
    }

    /** POST /api/messages/{id}/supprimer  corps JSON : { "demandeur_id": 1 } */
    public function supprimer(int $idMessage)
    {
        $corps   = $this->request->getJSON(true) ?? [];
        $erreurs = $this->messagerie->supprimerMessage((int) ($corps['demandeur_id'] ?? 0), $idMessage);

        return $this->repondre($erreurs);
    }

    /** GET /api/push/cle-publique : clé VAPID pour s'abonner aux notifications ('' si non configurée) */
    public function clePublique()
    {
        return $this->response->setJSON(['cle' => $this->messagerie->getClePubliquePush()]);
    }

    /** POST /api/adherents/{id}/abonnements-push  corps JSON : abonnement du navigateur ({ endpoint, keys: { p256dh, auth } }) */
    public function abonner(int $idAdherent)
    {
        $corps   = $this->request->getJSON(true) ?? [];
        $erreurs = $this->messagerie->abonnerAuxNotifications($idAdherent, [
            'endpoint' => (string) ($corps['endpoint'] ?? ''),
            'p256dh'   => (string) ($corps['keys']['p256dh'] ?? ''),
            'auth'     => (string) ($corps['keys']['auth'] ?? ''),
        ]);

        return $this->repondre($erreurs);
    }

    /** POST /api/conversations/{id}/notifications  corps JSON : { "adherent_id": 3, "actives": false } */
    public function notifications(int $idConversation)
    {
        $corps   = $this->request->getJSON(true) ?? [];
        $erreurs = $this->messagerie->changerNotifications(
            (int) ($corps['adherent_id'] ?? 0),
            $idConversation,
            (bool) ($corps['actives'] ?? true)
        );

        return $this->repondre($erreurs);
    }

    /** POST /api/conversations/{id}/lu  { adherent_id } */
    public function lu(int $idConversation)
    {
        $corps = $this->request->getJSON(true) ?? [];

        return $this->repondre($this->messagerie->marquerLu((int) ($corps['adherent_id'] ?? 0), $idConversation));
    }

    /** GET /api/messagerie/adherents : personnes que l'on peut ajouter à un groupe */
    public function adherents()
    {
        return $this->response->setJSON($this->messagerie->getAdherents());
    }

    /** POST /api/conversations  { createur_id, nom, membres: [id, …] } → { ok, erreurs, id } */
    public function creerGroupe()
    {
        $corps    = $this->request->getJSON(true) ?? [];
        $resultat = $this->messagerie->creerGroupe(
            (int) ($corps['createur_id'] ?? 0),
            (string) ($corps['nom'] ?? ''),
            array_map('intval', (array) ($corps['membres'] ?? []))
        );

        return $this->repondre($resultat['erreurs'])->setJSON(['ok' => $resultat['erreurs'] === [], 'erreurs' => $resultat['erreurs'], 'id' => $resultat['id']]);
    }

    /** GET /api/messagerie/groupes : groupes du club et leurs membres */
    public function groupes()
    {
        return $this->response->setJSON($this->messagerie->getGroupesDuClub());
    }

    /** GET /api/conversations/{id}/membres */
    public function membres(int $idConversation)
    {
        return $this->response->setJSON($this->messagerie->getMembres($idConversation));
    }

    /** POST /api/canaux  { createur_id, nom, membres: [], moderateurs: [], groupe_id? } → { ok, erreurs, id } */
    public function creerCanal()
    {
        $corps    = $this->request->getJSON(true) ?? [];
        $resultat = $this->messagerie->creerCanal(
            (int) ($corps['createur_id'] ?? 0),
            (string) ($corps['nom'] ?? ''),
            array_map('intval', (array) ($corps['membres'] ?? [])),
            array_map('intval', (array) ($corps['moderateurs'] ?? [])),
            isset($corps['groupe_id']) ? (int) $corps['groupe_id'] : null
        );

        return $this->repondre($resultat['erreurs'])->setJSON(['ok' => $resultat['erreurs'] === [], 'erreurs' => $resultat['erreurs'], 'id' => $resultat['id']]);
    }

    /** POST /api/conversations/{id}/moderateurs  { demandeur_id, adherent_id } */
    public function nommerModerateur(int $idConversation)
    {
        $corps = $this->request->getJSON(true) ?? [];

        return $this->repondre($this->messagerie->nommerModerateur((int) ($corps['demandeur_id'] ?? 0), $idConversation, (int) ($corps['adherent_id'] ?? 0)));
    }

    /** POST /api/conversations/{id}/membres  { demandeur_id, adherent_id } */
    public function ajouterMembre(int $idConversation)
    {
        $corps = $this->request->getJSON(true) ?? [];

        return $this->repondre($this->messagerie->ajouterMembre((int) ($corps['demandeur_id'] ?? 0), $idConversation, (int) ($corps['adherent_id'] ?? 0)));
    }

    /** POST /api/conversations/{id}/membres/{adherent}/retirer  { demandeur_id } */
    public function retirerMembre(int $idConversation, int $idAdherent)
    {
        $corps = $this->request->getJSON(true) ?? [];

        return $this->repondre($this->messagerie->retirerMembre((int) ($corps['demandeur_id'] ?? 0), $idConversation, $idAdherent));
    }

    /** POST /api/conversations/{id}/quitter  { adherent_id } */
    public function quitter(int $idConversation)
    {
        $corps = $this->request->getJSON(true) ?? [];

        return $this->repondre($this->messagerie->quitterConversation((int) ($corps['adherent_id'] ?? 0), $idConversation));
    }

    /** 200 si tout va bien, 403 avec la liste des erreurs sinon */
    private function repondre(array $erreurs)
    {
        return $this->response
            ->setStatusCode($erreurs === [] ? 200 : 403)
            ->setJSON(['ok' => $erreurs === [], 'erreurs' => $erreurs]);
    }
}
