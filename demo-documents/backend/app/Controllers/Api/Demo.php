<?php

namespace App\Controllers\Api;

use App\Libraries\DocumentService;

/**
 * Écran « Choisis un profil » : liste des profils de démo et des groupes.
 * Route sans filtre (on n'a pas encore choisi de profil).
 */
class Demo extends BaseApi
{
    public function profils()
    {
        $ids = array_column(
            $this->db->table('demo_users')->select('id')->where('demo', 1)->orderBy('id')->get()->getResultArray(),
            'id'
        );

        $groupes = array_map(static fn ($g) => ['id' => (int) $g['id'], 'nom' => $g['nom']],
            $this->db->table('groupes')->orderBy('id')->get()->getResultArray());

        return $this->respond([
            'profils' => array_map(static fn ($id) => DocumentService::chargerUser((int) $id), $ids),
            'groupes' => $groupes,
        ]);
    }

    // POST /api/demo/reinitialiser : relance le DemoSeeder (bouton de l'accueil)
    public function reinitialiser()
    {
        // Sécurité : seulement en développement, jamais sur le vrai serveur
        if (ENVIRONMENT !== 'development') {
            return $this->failForbidden('Disponible seulement en développement');
        }

        $seeder = \Config\Database::seeder();
        $seeder->setSilent(true); // pas d'affichage en mode web
        $seeder->call('DemoSeeder');

        return $this->respond(['ok' => true]);
    }
}
