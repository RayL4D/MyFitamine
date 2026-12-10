<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Personnes et groupes de démo communs à toutes les parties.
 * À lancer après les migrations, avant les seeders des parties :
 *   php spark db:seed DemoSocle
 *
 * Les identifiants sont fixes : les seeders des parties peuvent s'y référer
 * (ex. Julie = 2, groupe Seniors = 1). Liste commentée dans docs/BASE-DE-DONNEES.md.
 */
class DemoSocle extends Seeder
{
    public function run()
    {
        $maintenant = date('Y-m-d H:i:s');

        // id, prénom, nom, date de naissance, droit à l'image, bureau
        $personnes = [
            [1, 'Marc', 'Dupont', '1978-04-12', true, true],
            [2, 'Julie', 'Lemoine', '1990-06-03', true, true],
            [3, 'Kevin', 'Simon', '1998-02-17', true, false],
            [4, 'Camille', 'Martin', '1985-10-21', true, false],
            [5, 'Karim', 'Durand', '1993-01-09', false, false],
            [6, 'Hugo', 'Dubois', '2004-03-30', true, false],
            [7, 'Léa', 'Martin', '2012-05-14', false, false],
            [8, 'Nathan', 'Moreau', '2011-09-02', true, false],
            [9, 'Sophie', 'Bernard', '1988-12-01', true, false],
            [10, 'Mamadou', 'Diallo', '2001-06-20', true, false],
        ];

        $adherents = array_map(static fn (array $p) => [
            'id'               => $p[0],
            'prenom'           => $p[1],
            'nom'              => $p[2],
            'email'            => self::email($p[1], $p[2]),
            'date_naissance'   => $p[3],
            'droit_image'      => $p[4],
            'est_bureau'       => $p[5],
            'date_inscription' => '2026-09-01',
            'created_at'       => $maintenant,
            'updated_at'       => $maintenant,
        ], $personnes);
        $this->db->table('adherents')->insertBatch($adherents);

        // Le ou la responsable fait aussi partie des membres du groupe
        $this->db->table('groupes')->insertBatch([
            ['id' => 1, 'nom' => 'Seniors', 'type' => 'equipe', 'responsable_id' => 2, 'created_at' => $maintenant],
            ['id' => 2, 'nom' => 'U15', 'type' => 'equipe', 'responsable_id' => 1, 'created_at' => $maintenant],
            ['id' => 3, 'nom' => 'Événementiel', 'type' => 'travail', 'responsable_id' => 4, 'created_at' => $maintenant],
        ]);

        // groupe => adhérent·es
        $appartenances = [
            1 => [2, 3, 6, 10],
            2 => [1, 7, 8],
            3 => [4, 5, 2],
        ];
        foreach ($appartenances as $groupe => $membres) {
            $this->db->table('groupe_membres')->insertBatch(array_map(static fn (int $adherent) => [
                'groupe_id'   => $groupe,
                'adherent_id' => $adherent,
                'date_entree' => $maintenant,
            ], $membres));
        }
    }

    /** prenom.nom@example.com, sans accents */
    private static function email(string $prenom, string $nom): string
    {
        $texte = strtolower($prenom . '.' . $nom);

        return strtr($texte, ['é' => 'e', 'è' => 'e', 'ë' => 'e', 'ï' => 'i']) . '@example.com';
    }
}
