<?php

namespace App\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

/**
 * Données de démo de la partie Vote. À lancer après DemoSocle :
 *   php spark db:seed DemoSocle   (une seule fois)
 *   php spark db:seed DemoVote    (relançable : remet les votes à zéro)
 *
 * Réutilise les personnes et groupes du socle (docs/BASE-DE-DONNEES.md, section 5) :
 *   Marc (1)   bureau, peut créer un vote de l'association et modifier les règles
 *   Julie (2)  bureau et responsable Seniors, peut créer un vote de groupe
 *   Kevin (3)  simple membre des Seniors
 *   Nathan (8) 15 ans : ne peut pas voter
 *
 * Les dates sont relatives à « maintenant » pour que les votes restent en cours.
 */
class DemoVote extends Seeder
{
    private const SENIORS = 1;

    public function run()
    {
        $maintenant = time();
        $date       = static fn (string $decalage): string => date('Y-m-d H:i:s', strtotime($decalage, $maintenant));

        // 1. Vider uniquement les tables du Vote (jamais celles du socle)
        $this->db->disableForeignKeyChecks();
        foreach (['bulletins', 'votants_autorises', 'votes', 'parametres_association'] as $table) {
            $this->db->table($table)->truncate();
        }
        $this->db->enableForeignKeyChecks();

        // 2. Règles par défaut de l'association : quorum 3/4, majorité 2/3, 16 ans
        $this->db->table('parametres_association')->insert([
            'nom_association'  => 'Club Omnisports du Ponant',
            'quorum_num'       => 3,
            'quorum_den'       => 4,
            'majorite_num'     => 2,
            'majorite_den'     => 3,
            'age_minimum_vote' => 16,
            'created_at'       => $date('now'),
            'updated_at'       => $date('now'),
        ]);

        // 3. Les 4 votes (règles recopiées dans chaque vote, comme à la création réelle)
        $regles = ['quorum_num' => 3, 'quorum_den' => 4, 'majorite_num' => 2, 'majorite_den' => 3];
        $votes  = [
            [ // id 1 : en cours, association
                'titre'       => 'Hausse de la cotisation de 5 € pour la saison 2027-2028',
                'description' => 'Passer la cotisation annuelle de 30 € à 35 € à partir de la saison 2027-2028, pour financer le renouvellement du matériel commun. Le prix de la licence ne change pas.',
                'portee'      => 'association', 'groupe_id' => null, 'cree_par' => 1,
                'date_debut'  => $date('-3 days 08:00'), 'date_fin' => $date('+7 days 23:59'),
                'etat'        => 'ouvert', 'created_at' => $date('-4 days'),
            ],
            [ // id 2 : en cours, groupe Seniors
                // proposition_id restera vide tant que la partie Propositions n'est pas fusionnée
                'titre'       => 'Achat de nouveaux maillots pour les Seniors',
                'description' => "Acheter des maillots floqués pour l'équipe Seniors, pour un budget maximum de 600 €, pris sur la réserve du groupe.",
                'portee'      => 'groupe', 'groupe_id' => self::SENIORS, 'cree_par' => 2,
                'date_debut'  => $date('-2 days 08:00'), 'date_fin' => $date('+5 days 23:59'),
                'etat'        => 'ouvert', 'created_at' => $date('-3 days'),
            ],
            [ // id 3 : à venir, association
                'titre'       => "Organisation d'un tournoi de fin de saison",
                'description' => 'Organiser un tournoi ouvert aux familles en juin au stade du club, avec une buvette tenue par les bénévoles.',
                'portee'      => 'association', 'groupe_id' => null, 'cree_par' => 1,
                'date_debut'  => $date('+10 days 08:00'), 'date_fin' => $date('+17 days 23:59'),
                'etat'        => 'a_venir', 'created_at' => $date('-1 day'),
            ],
            [ // id 4 : clôturé et validé, association
                'titre'       => "Achat d'un minibus pour les déplacements",
                'description' => "Acheter un minibus d'occasion de 9 places pour les déplacements des équipes jeunes, financé à moitié par une subvention de la ville.",
                'portee'      => 'association', 'groupe_id' => null, 'cree_par' => 1,
                'date_debut'  => $date('-17 days 08:00'), 'date_fin' => $date('-10 days 23:59'),
                'etat'        => 'valide', 'created_at' => $date('-18 days'),
            ],
        ];
        foreach ($votes as $vote) {
            $this->db->table('votes')->insert(array_merge($vote, $regles, ['updated_at' => $vote['created_at']]));
        }

        // 4. Listes figées de votants (16 ans et plus au début du vote) + bulletins anonymes
        //    Votants de l'association : 1, 2, 3, 4, 5, 6, 9, 10 (Léa 14 ans et Nathan 15 ans exclus)
        //    Votants du groupe Seniors : 2, 3, 6, 10
        $this->ajouterVotants(1, $votes[0], [4, 5, 9, 10]);        // 4 sur 8 : Julie, Kevin et Marc peuvent encore voter
        $this->ajouterBulletins(1, 3, 1);

        $this->ajouterVotants(2, $votes[1], [10]);                 // 1 sur 4
        $this->ajouterBulletins(2, 1, 0);

        $this->ajouterVotants(3, $votes[2], []);                   // 0 sur 8

        $this->ajouterVotants(4, $votes[3], [1, 2, 3, 4, 5, 9, 10]); // 7 sur 8 : quorum 3/4 atteint
        $this->ajouterBulletins(4, 5, 2);                          // 5 pour sur 7 >= 2/3 : validé

        CLI::write('Données de démo du Vote créées : règles 3/4 - 2/3 - 16 ans, 4 votes.', 'green');
    }

    /**
     * Insère la liste figée des votants autorisés d'un vote : adhérent·es actif·ves
     * d'au moins 16 ans à la date de début, limités aux membres du groupe pour un vote de groupe.
     * Ceux de $ontVote sont marqués « a voté ».
     */
    private function ajouterVotants(int $voteId, array $vote, array $ontVote): void
    {
        $requete = $this->db->table('adherents a')
            ->select('a.id')
            ->where('a.deleted_at', null)
            ->where('TIMESTAMPDIFF(YEAR, a.date_naissance, ' . $this->db->escape($vote['date_debut']) . ') >=', 16, false)
            ->orderBy('a.id');

        if ($vote['groupe_id'] !== null) {
            $requete->join('groupe_membres m', 'm.adherent_id = a.id')->where('m.groupe_id', $vote['groupe_id']);
        }

        $lignes = [];
        foreach (array_column($requete->get()->getResultArray(), 'id') as $rang => $adherentId) {
            $aVote    = in_array((int) $adherentId, $ontVote, true);
            $lignes[] = [
                'vote_id'     => $voteId,
                'adherent_id' => $adherentId,
                'a_vote'      => $aVote,
                'date_vote'   => $aVote ? date('Y-m-d H:i:s', strtotime($vote['date_debut']) + 1200 * ($rang + 1)) : null,
            ];
        }
        $this->db->table('votants_autorises')->insertBatch($lignes);
    }

    /** Insère des bulletins anonymes, mélangés (aucun lien avec l'adhérent). */
    private function ajouterBulletins(int $voteId, int $pour, int $contre): void
    {
        $bulletins = array_merge(
            array_fill(0, $pour, ['vote_id' => $voteId, 'choix' => 'pour']),
            array_fill(0, $contre, ['vote_id' => $voteId, 'choix' => 'contre']),
        );
        shuffle($bulletins);
        $this->db->table('bulletins')->insertBatch($bulletins);
    }
}
