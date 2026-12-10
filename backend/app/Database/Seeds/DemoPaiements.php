<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Données de démo de la partie Paiements. À lancer après DemoSocle :
 *   php spark db:seed DemoSocle      (une seule fois)
 *   php spark db:seed DemoPaiements  (relançable : remet tarifs, cotisations et paiements à zéro)
 *
 * Réutilise les personnes du socle (docs/BASE-DE-DONNEES.md, section 5).
 * Marc (1) est au bureau : c'est l'adhérent connecté par défaut, il peut tout faire.
 * Les trois états sont représentés : « À jour », « Partiel » et « Non payé ».
 */
class DemoPaiements extends Seeder
{
    public function run()
    {
        $maintenant = date('Y-m-d H:i:s');

        // 1. Vider uniquement les tables des Paiements (jamais celles du socle)
        $this->db->disableForeignKeyChecks();
        foreach (['paiements', 'cotisations', 'tarifs'] as $table) {
            $this->db->table($table)->truncate();
        }
        $this->db->enableForeignKeyChecks();

        // 2. Tarifs de la saison
        $this->db->table('tarifs')->insertBatch([
            ['id' => 1, 'libelle' => 'Adulte', 'montant' => 40, 'saison' => '2026-2027', 'created_at' => $maintenant],
            ['id' => 2, 'libelle' => 'Étudiant', 'montant' => 30, 'saison' => '2026-2027', 'created_at' => $maintenant],
            ['id' => 3, 'libelle' => 'Jeune (moins de 18 ans)', 'montant' => 25, 'saison' => '2026-2027', 'created_at' => $maintenant],
        ]);

        // 3. Cotisation de chaque adhérent : adhérent => [tarif, formule]
        $cotisations = [
            1  => [1, 'annuelle'],  // Marc
            2  => [1, 'mensuelle'], // Julie
            3  => [2, 'mensuelle'], // Kevin
            4  => [1, 'annuelle'],  // Camille
            5  => [1, 'mensuelle'], // Karim
            6  => [2, 'annuelle'],  // Hugo
            7  => [3, 'annuelle'],  // Léa
            8  => [3, 'mensuelle'], // Nathan
            9  => [1, 'annuelle'],  // Sophie
            10 => [1, 'mensuelle'], // Mamadou
        ];
        foreach ($cotisations as $adherent => [$tarif, $formule]) {
            $this->db->table('cotisations')->insert([
                'adherent_id' => $adherent, 'tarif_id' => $tarif, 'formule' => $formule, 'created_at' => $maintenant,
            ]);
        }

        // 4. Paiements : [adhérent, date, montant, période, origine]
        // Julie a déjà payé le 05/11 : en important public/modele_paiements.xlsx, cette ligne sort en « déjà enregistrée ».
        $paiements = [
            [1, '2026-09-04', 40, 'Saison complète', 'saisie'],
            [2, '2026-09-05', 4, 'Septembre', 'import_excel'],
            [2, '2026-10-05', 4, 'Octobre', 'import_excel'],
            [2, '2026-11-05', 4, 'Novembre', 'import_excel'],
            [3, '2026-09-10', 3, 'Septembre', 'saisie'],
            [3, '2026-10-10', 3, 'Octobre', 'saisie'],
            [6, '2026-09-12', 30, 'Saison complète', 'saisie'],
            [7, '2026-09-15', 25, 'Saison complète', 'saisie'],
            [8, '2026-10-02', 10, 'Septembre à décembre', 'saisie'],
            [10, '2026-09-20', 20, 'Septembre à février', 'saisie'],
        ];
        foreach ($paiements as [$adherent, $date, $montant, $periode, $origine]) {
            $this->db->table('paiements')->insert([
                'adherent_id' => $adherent, 'date_paiement' => $date, 'montant' => $montant,
                'periode'     => $periode, 'origine' => $origine, 'created_at' => $maintenant,
            ]);
        }
    }
}
