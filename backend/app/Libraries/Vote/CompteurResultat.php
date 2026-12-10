<?php

namespace App\Libraries\Vote;

/**
 * Applique les règles figées d'un vote (EX-VOT-03), uniquement avec des entiers :
 * - quorum atteint si participants × den ≥ autorisés × num ;
 * - majorité atteinte si pour × den ≥ participants × num.
 * Exemple : 6 participants sur 8 avec un quorum de 3/4 → 6 × 4 = 24 ≥ 8 × 3 = 24, atteint.
 */
class CompteurResultat
{
    /**
     * @param array $vote ligne de la table votes (quorum_num, quorum_den, majorite_num, majorite_den)
     */
    public function calculer(int $autorises, int $participants, int $pour, int $contre, array $vote): array
    {
        $quorumAtteint = $autorises > 0
            && $participants * (int) $vote['quorum_den'] >= $autorises * (int) $vote['quorum_num'];
        $majoriteAtteinte = $participants > 0
            && $pour * (int) $vote['majorite_den'] >= $participants * (int) $vote['majorite_num'];

        return [
            'autorises'        => $autorises,
            'participants'     => $participants,
            'pour'             => $pour,
            'contre'           => $contre,
            'quorumAtteint'    => $quorumAtteint,
            'majoriteAtteinte' => $majoriteAtteinte,
            'etat'             => $quorumAtteint && $majoriteAtteinte ? 'valide' : 'rejete',
        ];
    }
}
