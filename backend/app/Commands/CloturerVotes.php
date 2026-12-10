<?php

namespace App\Commands;

use App\Libraries\Vote\GestionVote;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Acteur « Horloge système » : ouvre et clôture les votes selon leurs dates (EX-VOT-03).
 * Démo : lancée à la main (php spark votes:cloturer).
 * Production : toutes les minutes avec codeigniter4/tasks et une tâche cron.
 */
class CloturerVotes extends BaseCommand
{
    protected $group       = 'MyFitamine';
    protected $name        = 'votes:cloturer';
    protected $description = 'Ouvre les votes dont la date de début est atteinte et clôture ceux dont la date de fin est passée.';

    public function run(array $params)
    {
        $bilan = (new GestionVote())->cloturerVotes();

        foreach ($bilan['ouverts'] as $vote) {
            CLI::write("Ouvert  : #{$vote['id']} {$vote['titre']}", 'cyan');
        }

        foreach ($bilan['clotures'] as $vote) {
            $valide = $vote['etat'] === 'valide';
            CLI::write("Clôturé : #{$vote['id']} {$vote['titre']} → " . ($valide ? 'VALIDÉ' : 'REJETÉ'), $valide ? 'green' : 'red');
            CLI::write(sprintf(
                '          %d participants sur %d (quorum %s), %d pour / %d contre (majorité %s)',
                $vote['participants'],
                $vote['autorises'],
                $vote['quorumAtteint'] ? 'atteint' : 'non atteint',
                $vote['pour'],
                $vote['contre'],
                $vote['majoriteAtteinte'] ? 'atteinte' : 'non atteinte'
            ));
        }

        if ($bilan['ouverts'] === [] && $bilan['clotures'] === []) {
            CLI::write('Aucun vote à ouvrir ou à clôturer.', 'yellow');
        }
    }
}
