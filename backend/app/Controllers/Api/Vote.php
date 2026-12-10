<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\Vote\GestionVote;

/**
 * Contrôleur HTTP de la partie Vote : transforme les requêtes en appels à la façade.
 *
 * Connexion simulée pour la démo : l'adhérent·e est donné·e par l'en-tête « X-Adherent-Id ».
 * En production, c'est la partie Adhésions (CodeIgniter Shield) qui fournira l'adhérent connecté.
 */
class Vote extends BaseController
{
    private GestionVote $vote;

    public function __construct()
    {
        $this->vote = new GestionVote();
    }

    /** GET /api/votes */
    public function index()
    {
        return $this->response->setJSON($this->vote->getVotes($this->adherentConnecte()));
    }

    /** GET /api/votes/parametres */
    public function parametres()
    {
        return $this->response->setJSON($this->vote->getParametres());
    }

    /** GET /api/votes/adherents-demo */
    public function adherentsDemo()
    {
        return $this->response->setJSON($this->vote->getAdherentsDemo());
    }

    /** GET /api/votes/mes-groupes */
    public function mesGroupes()
    {
        return $this->response->setJSON($this->vote->getGroupesResponsable($this->adherentConnecte()));
    }

    /** GET /api/votes/apercu-votants?portee=groupe&groupe_id=1&date_debut=2026-12-14T08:00 */
    public function apercuVotants()
    {
        $idGroupe = $this->request->getGet('groupe_id');

        return $this->response->setJSON($this->vote->getApercuVotants(
            (string) $this->request->getGet('portee'),
            $idGroupe !== null && $idGroupe !== '' ? (int) $idGroupe : null,
            (string) $this->request->getGet('date_debut')
        ));
    }

    /** POST /api/votes/{id}/bulletins  corps JSON : { "choix": "pour" } */
    public function voter(int $idVote)
    {
        $corps = $this->request->getJSON(true) ?? [];

        return $this->repondre($this->vote->voter($this->adherentConnecte(), $idVote, (string) ($corps['choix'] ?? '')));
    }

    /**
     * POST /api/votes  corps JSON :
     * { "portee": "groupe", "groupe_id": 1, "titre": "...", "description": "...",
     *   "date_debut": "2026-12-14T08:00", "date_fin": "2026-12-21T23:59" }
     */
    public function creer()
    {
        $corps = $this->request->getJSON(true) ?? [];

        return $this->repondre($this->vote->creerVote(
            $this->adherentConnecte(),
            (string) ($corps['portee'] ?? ''),
            isset($corps['groupe_id']) ? (int) $corps['groupe_id'] : null,
            (string) ($corps['titre'] ?? ''),
            (string) ($corps['description'] ?? ''),
            (string) ($corps['date_debut'] ?? ''),
            (string) ($corps['date_fin'] ?? '')
        ));
    }

    /** PUT /api/votes/parametres  corps JSON : { "quorum": { "num": 2, "den": 3 }, "majorite": { "num": 2, "den": 3 } } */
    public function modifierParametres()
    {
        $corps = $this->request->getJSON(true) ?? [];

        return $this->repondre($this->vote->modifierParametres(
            $this->adherentConnecte(),
            (int) ($corps['quorum']['num'] ?? 0),
            (int) ($corps['quorum']['den'] ?? 0),
            (int) ($corps['majorite']['num'] ?? 0),
            (int) ($corps['majorite']['den'] ?? 0)
        ));
    }

    /** Identifiant de l'en-tête X-Adherent-Id (0 si absent : la façade répond « adhérent inconnu ») */
    private function adherentConnecte(): int
    {
        return (int) $this->request->getHeaderLine('X-Adherent-Id');
    }

    /** 200 si tout va bien, 403 avec la liste des erreurs sinon */
    private function repondre(array $erreurs)
    {
        return $this->response
            ->setStatusCode($erreurs === [] ? 200 : 403)
            ->setJSON(['ok' => $erreurs === [], 'erreurs' => $erreurs]);
    }
}
