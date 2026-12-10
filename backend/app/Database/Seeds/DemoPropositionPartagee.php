<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DemoPropositionPartagee extends Seeder
{
    public function run()
    {
        $table = $this->db->table('propositions');

        if ($table->where('id', 1)->countAllResults() === 0) {
            $table->insert([
                'id' => 1,
                'groupe_id' => 1,
                'auteur_id' => 2,
                'titre' => 'Organisation du prochain tournoi',
                'texte' => '',
                'etat' => 'en_edition',
                'created_at' => date('Y-m-d H:i:s')
            ]);
        }
    }
}
