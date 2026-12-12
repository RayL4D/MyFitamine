<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Données de démo de la partie Agenda. À lancer après DemoSocle :
 *   php spark db:seed DemoSocle    (une seule fois)
 *   php spark db:seed DemoAgenda   (relançable : remet les événements à zéro)
 *
 * Réutilise les groupes du socle : Seniors (1), U15 (2), Événementiel (3).
 * Les dates sont relatives à la semaine en cours, pour que l'agenda du mois ne soit jamais vide.
 */
class DemoAgenda extends Seeder
{
    public function run()
    {
        $maintenant = date('Y-m-d H:i:s');
        $lundi      = strtotime('monday this week');
        // Jour J (0 = lundi de cette semaine) à l'heure H:MM
        $date = static fn (int $jour, string $heure): string => date('Y-m-d', strtotime("{$jour} days", $lundi)) . " {$heure}:00";

        $this->db->table('evenements')->truncate();

        $salle = 'Salle omnisports, 12 rue de Siam, Brest';
        $stade = 'Stade de Kerlaurent, Brest';

        // [titre, type, couleur, jour, début, fin, visibilité, groupe, modalité, adresse ou lien, annulé]
        $evenements = [
            ['Entraînement Seniors', 'entrainement', null, 1, '19:00', '20:30', 'groupe', 1, 'presentiel', $salle, false],
            ['Entraînement U15', 'entrainement', null, 2, '17:30', '19:00', 'groupe', 2, 'presentiel', $salle, false],
            ['Réunion du bureau', 'reunion', null, 3, '20:00', '21:30', 'prive', null, 'distanciel', 'https://meet.jit.si/myfitamine-bureau', false],
            ['Match Seniors contre Landerneau', 'match', null, 5, '15:00', '17:00', 'public', null, 'presentiel', $stade, false],
            ['Entraînement Seniors', 'entrainement', null, 8, '19:00', '20:30', 'groupe', 1, 'presentiel', $salle, true],
            ['Préparation du goûter de Noël', 'reunion', '#AD1457', 9, '18:30', '19:30', 'groupe', 3, 'distanciel', 'https://meet.jit.si/myfitamine-evenementiel', false],
            ['Tournoi U15', 'match', null, 12, '09:00', '17:00', 'public', null, 'presentiel', $stade, false],
            ['Goûter de Noël du club', 'convivial', null, 13, '15:00', '18:00', 'public', null, 'presentiel', $salle, false],
            ['Entraînement U15', 'entrainement', null, 16, '17:30', '19:00', 'groupe', 2, 'presentiel', $salle, false],
            ['Assemblée générale', 'reunion', null, 24, '18:00', '20:00', 'prive', null, 'presentiel', $salle, false],
        ];

        foreach ($evenements as [$titre, $type, $couleur, $jour, $debut, $fin, $visibilite, $groupe, $modalite, $lieu, $annule]) {
            $this->db->table('evenements')->insert([
                'titre'      => $titre,
                'type'       => $type,
                'couleur'    => $couleur,
                'debut'      => $date($jour, $debut),
                'fin'        => $date($jour, $fin),
                'visibilite' => $visibilite,
                'groupe_id'  => $groupe,
                'modalite'   => $modalite,
                'adresse'    => $modalite === 'presentiel' ? $lieu : null,
                'lien_visio' => $modalite === 'distanciel' ? $lieu : null,
                'est_annule' => $annule,
                'cree_par'   => 1, // Marc, bureau
                'created_at' => $maintenant,
            ]);
        }
    }
}
