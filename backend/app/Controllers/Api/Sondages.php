<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\Sondages\GestionSondages;

/**
 * Contrôleur HTTP des sondages : transforme les requêtes en appels à la façade.
 * Comme la messagerie, l'adhérent·e est envoyé·e dans la requête (connexion simulée pour la démo).
 */
class Sondages extends BaseController
{
    private GestionSondages $sondages;

    public function __construct()
    {
        $this->sondages = new GestionSondages();
    }

    /** GET /api/conversations/{id}/sondages?adherent_id=7 */
    public function liste(int $idConversation)
    {
        $idAdherent = (int) ($this->request->getGet('adherent_id') ?? 0);

        return $this->response->setJSON($this->sondages->getSondages($idConversation, $idAdherent));
    }

    /**
     * POST /api/conversations/{id}/sondages
     * corps JSON : { "auteur_id": 1, "question": "...", "options": ["...", "..."], "date_fin": "2026-12-11T20:00" }
     */
    public function creer(int $idConversation)
    {
        $corps   = $this->request->getJSON(true) ?? [];
        $erreurs = $this->sondages->creerSondage(
            (int) ($corps['auteur_id'] ?? 0),
            $idConversation,
            (string) ($corps['question'] ?? ''),
            is_array($corps['options'] ?? null) ? $corps['options'] : [],
            (string) ($corps['date_fin'] ?? '')
        );

        return $this->repondreJson($erreurs);
    }

    /** POST /api/sondages/{id}/reponses  corps JSON : { "adherent_id": 8, "option_id": 2 } */
    public function repondre(int $idSondage)
    {
        $corps   = $this->request->getJSON(true) ?? [];
        $erreurs = $this->sondages->repondre(
            (int) ($corps['adherent_id'] ?? 0),
            $idSondage,
            (int) ($corps['option_id'] ?? 0)
        );

        return $this->repondreJson($erreurs);
    }

    /** 200 si tout va bien, 403 avec la liste des erreurs sinon */
    private function repondreJson(array $erreurs)
    {
        return $this->response
            ->setStatusCode($erreurs === [] ? 200 : 403)
            ->setJSON(['ok' => $erreurs === [], 'erreurs' => $erreurs]);
    }
}
