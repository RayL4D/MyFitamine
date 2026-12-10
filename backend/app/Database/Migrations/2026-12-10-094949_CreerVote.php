<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tables de la partie Vote (EX-VOT-01, 02, 03).
 *
 * Les adhérent·es, les groupes et leurs responsables viennent du socle commun (CreerSocle) :
 * on s'y relie par clé étrangère, sans les recréer. L'âge se lit dans la vue vue_adherents.
 *
 * votes.proposition_id n'a pas encore de clé étrangère : la table propositions appartient
 * à la partie Propositions, pas encore fusionnée. La clé sera ajoutée par une nouvelle migration.
 *
 * Documentation : docs/BASE-DE-DONNEES.md et docs/INTERFACE-VOTE.md
 */
class CreerVote extends Migration
{
    public function up()
    {
        // Règles par défaut fixées par le bureau (fractions exactes : 2/3 n'est pas 0,66)
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'nom_association'  => ['type' => 'VARCHAR', 'constraint' => 150],
            'quorum_num'       => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 3],
            'quorum_den'       => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 4],
            'majorite_num'     => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 2],
            'majorite_den'     => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 3],
            'age_minimum_vote' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 16],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('parametres_association');

        // Un vote : les règles sont recopiées à la création, puis ne bougent plus (EX-VOT-01)
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'titre'          => ['type' => 'VARCHAR', 'constraint' => 255],
            'description'    => ['type' => 'TEXT', 'null' => true],
            'portee'         => ['type' => 'ENUM', 'constraint' => ['groupe', 'association']],
            'proposition_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'comment' => 'propositions.id (clé étrangère ajoutée après la fusion de la partie Propositions)'],
            'groupe_id'      => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'comment' => 'Rempli seulement pour un vote de groupe'],
            'cree_par'       => ['type' => 'INT', 'unsigned' => true],
            'date_debut'     => ['type' => 'DATETIME'],
            'date_fin'       => ['type' => 'DATETIME'],
            'quorum_num'     => ['type' => 'TINYINT', 'unsigned' => true],
            'quorum_den'     => ['type' => 'TINYINT', 'unsigned' => true],
            'majorite_num'   => ['type' => 'TINYINT', 'unsigned' => true],
            'majorite_den'   => ['type' => 'TINYINT', 'unsigned' => true],
            'etat'           => ['type' => 'ENUM', 'constraint' => ['a_venir', 'ouvert', 'valide', 'rejete'], 'default' => 'a_venir'],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('proposition_id');
        $this->forge->addKey(['etat', 'date_fin']);
        $this->forge->addForeignKey('groupe_id', 'groupes', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('cree_par', 'adherents', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('votes');

        // Liste des votants figée à la création + « a déjà voté ? » (EX-VOT-02)
        $this->forge->addField([
            'vote_id'     => ['type' => 'INT', 'unsigned' => true],
            'adherent_id' => ['type' => 'INT', 'unsigned' => true],
            'a_vote'      => ['type' => 'BOOLEAN', 'default' => false],
            'date_vote'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey(['vote_id', 'adherent_id'], true);
        $this->forge->addForeignKey('vote_id', 'votes', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('adherent_id', 'adherents', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('votants_autorises');

        // Le choix, SANS lien vers l'adhérent ni date : on ne peut pas retrouver qui a voté quoi.
        // (Une colonne created_at permettrait de rapprocher un bulletin de votants_autorises.date_vote.)
        $this->forge->addField([
            'id'      => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'vote_id' => ['type' => 'INT', 'unsigned' => true],
            'choix'   => ['type' => 'ENUM', 'constraint' => ['pour', 'contre']],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('vote_id', 'votes', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('bulletins');
    }

    public function down()
    {
        // Ordre inverse, à cause des clés étrangères
        $this->forge->dropTable('bulletins', true);
        $this->forge->dropTable('votants_autorises', true);
        $this->forge->dropTable('votes', true);
        $this->forge->dropTable('parametres_association', true);
    }
}
