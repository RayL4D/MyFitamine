<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\Agenda\GestionAgenda;

/**
 * Contrôleur HTTP de la partie Agenda : transforme les requêtes en appels à la façade.
 *
 * Connexion simulée pour la démo : l'adhérent·e est donné·e par l'en-tête « X-Adherent-Id »,
 * et sans en-tête c'est Marc (1, bureau).
 * En production, c'est la partie Adhésions (CodeIgniter Shield) qui fournira l'adhérent connecté.
 */
class Agenda extends BaseController
{
    private GestionAgenda $agenda;

    public function __construct()
    {
        $this->agenda = new GestionAgenda();
    }

    /** GET /api/evenements?debut=AAAA-MM-JJ&fin=AAAA-MM-JJ[&public=1] */
    public function index()
    {
        return $this->response->setJSON($this->agenda->getEvenements(
            $this->adherentConnecte(),
            (string) $this->request->getGet('debut'),
            (string) $this->request->getGet('fin'),
            (bool) $this->request->getGet('public')
        ));
    }

    /** GET /api/agenda/groupes : groupes proposés dans le formulaire d'événement */
    public function groupes()
    {
        return $this->response->setJSON($this->agenda->getGroupes());
    }

    /**
     * POST /api/evenements  corps JSON :
     * { "titre": "...", "type": "match", "couleur": "", "debut": "2026-12-19T15:00", "fin": "2026-12-19T17:00",
     *   "visibilite": "groupe", "groupe_id": 1, "modalite": "presentiel", "adresse": "...", "lien_visio": "" }
     */
    public function creer()
    {
        $retour = $this->agenda->creerEvenement($this->adherentConnecte(), ...$this->champs());

        return $this->repondre($retour['erreurs'], ['id' => $retour['id']]);
    }

    /** PUT /api/evenements/{id}  même corps que la création */
    public function modifier(int $idEvenement)
    {
        $erreurs = $this->agenda->modifierEvenement($this->adherentConnecte(), $idEvenement, ...$this->champs());

        return $this->repondre($erreurs, ['id' => $idEvenement]);
    }

    /** PATCH /api/evenements/{id}/annuler */
    public function annuler(int $idEvenement)
    {
        return $this->repondre($this->agenda->annulerEvenement($this->adherentConnecte(), $idEvenement));
    }

    /** Champs du corps JSON, dans l'ordre des paramètres de la façade */
    private function champs(): array
    {
        $c      = $this->request->getJSON(true) ?? [];
        $groupe = $c['groupe_id'] ?? null;

        return [
            (string) ($c['titre'] ?? ''),
            (string) ($c['type'] ?? ''),
            (string) ($c['couleur'] ?? ''),
            (string) ($c['debut'] ?? ''),
            (string) ($c['fin'] ?? ''),
            (string) ($c['visibilite'] ?? ''),
            $groupe === null || $groupe === '' ? null : (int) $groupe,
            (string) ($c['modalite'] ?? ''),
            (string) ($c['adresse'] ?? ''),
            (string) ($c['lien_visio'] ?? ''),
        ];
    }

    /** Identifiant de l'en-tête X-Adherent-Id (Marc, 1, si absent) */
    private function adherentConnecte(): int
    {
        $id = (int) $this->request->getHeaderLine('X-Adherent-Id');

        return $id > 0 ? $id : 1;
    }

    /** 200 si tout va bien, 403 avec la liste des erreurs sinon */
    private function repondre(array $erreurs, array $donnees = [])
    {
        return $this->response
            ->setStatusCode($erreurs === [] ? 200 : 403)
            ->setJSON(['ok' => $erreurs === [], 'erreurs' => $erreurs] + $donnees);
    }
}
