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

    /** 200 si tout va bien, 403 avec la liste des erreurs sinon */
    private function repondre(array $erreurs)
    {
        return $this->response
            ->setStatusCode($erreurs === [] ? 200 : 403)
            ->setJSON(['ok' => $erreurs === [], 'erreurs' => $erreurs]);
    }
}
