<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\Paiements\GestionPaiements;

/**
 * Contrôleur HTTP de la partie Paiements : transforme les requêtes en appels à la façade.
 *
 * Connexion simulée pour la démo : l'adhérent·e est donné·e par l'en-tête « X-Adherent-Id »,
 * et sans en-tête c'est Marc (1, bureau, trésorier dans la démo).
 * En production, c'est la partie Adhésions (CodeIgniter Shield) qui fournira l'adhérent connecté.
 */
class Paiements extends BaseController
{
    private GestionPaiements $paiements;

    public function __construct()
    {
        $this->paiements = new GestionPaiements();
    }

    /** GET /api/cotisations : état de la cotisation de chaque adhérent */
    public function cotisations()
    {
        return $this->response->setJSON($this->paiements->getCotisations());
    }

    /** GET /api/adherents/{id}/paiements : historique d'un adhérent */
    public function historique(int $idAdherent)
    {
        return $this->response->setJSON($this->paiements->getHistorique($idAdherent));
    }

    /** POST /api/paiements  corps JSON : { "adherent_id": 2, "date_paiement": "2026-12-05", "montant": "4", "periode": "Décembre" } */
    public function creer()
    {
        $c = $this->request->getJSON(true) ?? [];

        return $this->repondre($this->paiements->creerPaiement(
            $this->adherentConnecte(),
            (int) ($c['adherent_id'] ?? 0),
            (string) ($c['date_paiement'] ?? ''),
            (string) ($c['montant'] ?? ''),
            (string) ($c['periode'] ?? '')
        ));
    }

    /** PUT /api/paiements/{id}  même corps que la création */
    public function modifier(int $idPaiement)
    {
        $c = $this->request->getJSON(true) ?? [];

        return $this->repondre($this->paiements->modifierPaiement(
            $this->adherentConnecte(),
            $idPaiement,
            (int) ($c['adherent_id'] ?? 0),
            (string) ($c['date_paiement'] ?? ''),
            (string) ($c['montant'] ?? ''),
            (string) ($c['periode'] ?? '')
        ));
    }

    /** DELETE /api/paiements/{id} */
    public function supprimer(int $idPaiement)
    {
        return $this->repondre($this->paiements->supprimerPaiement($this->adherentConnecte(), $idPaiement));
    }

    /** POST /api/paiements/import  formulaire multipart, champ « fichier » (.xlsx) */
    public function importer()
    {
        $fichier = $this->request->getFile('fichier');
        $valide  = $fichier !== null && $fichier->isValid();
        $retour  = $this->paiements->importerTableur(
            $this->adherentConnecte(),
            $valide ? $fichier->getTempName() : '',
            $valide ? (string) $fichier->getClientExtension() : ''
        );

        return $this->repondre($retour['erreurs'], ['rapport' => $retour['rapport']]);
    }

    /** GET /api/paiements/export : téléchargement du tableur (même modèle que l'import) */
    public function exporter()
    {
        $retour = $this->paiements->exporterTableur($this->adherentConnecte());
        if ($retour['erreurs'] !== []) {
            return $this->repondre($retour['erreurs']);
        }

        $contenu = file_get_contents($retour['fichier']);
        unlink($retour['fichier']);

        return $this->response->download('MyFitamine_Paiements_' . date('Y-m-d') . '.xlsx', $contenu);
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
