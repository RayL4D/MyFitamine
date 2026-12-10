<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Socle commun de la base MyFitamine : adhérent·es, groupes et appartenance aux groupes.
 *
 * Toutes les parties se relient à ces tables par clé étrangère (adherents.id, groupes.id)
 * au lieu de créer leur propre table d'adhérents ou de groupes.
 * Datée du 1er décembre pour s'exécuter avant les migrations des parties.
 *
 * Documentation : docs/BASE-DE-DONNEES.md
 */
class CreerSocle extends Migration
{
    public function up()
    {
        // Adhérent·es de l'association : le profil commun à toutes les parties
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id'          => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'comment' => 'Compte de connexion (table users de Shield, partie Adhésions)'],
            'nom'              => ['type' => 'VARCHAR', 'constraint' => 100],
            'prenom'           => ['type' => 'VARCHAR', 'constraint' => 100],
            'email'            => ['type' => 'VARCHAR', 'constraint' => 150],
            'telephone'        => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'date_naissance'   => ['type' => 'DATE'],
            'droit_image'      => ['type' => 'BOOLEAN', 'default' => false, 'comment' => '1 = accord pour la diffusion de photos'],
            'est_bureau'       => ['type' => 'BOOLEAN', 'default' => false, 'comment' => '1 = membre du bureau'],
            'date_inscription' => ['type' => 'DATE'],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'       => ['type' => 'DATETIME', 'null' => true, 'comment' => 'Rempli = a quitté l\'association (historique conservé)'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('user_id');
        $this->forge->addUniqueKey('email');
        $this->forge->createTable('adherents');

        // Groupes : équipes sportives et groupes de travail, avec un seul responsable
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'nom'            => ['type' => 'VARCHAR', 'constraint' => 100],
            'type'           => ['type' => 'ENUM', 'constraint' => ['equipe', 'travail'], 'default' => 'equipe'],
            'responsable_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('nom');
        $this->forge->addForeignKey('responsable_id', 'adherents', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('groupes');

        // Appartenance d'un·e adhérent·e à un groupe
        $this->forge->addField([
            'groupe_id'   => ['type' => 'INT', 'unsigned' => true],
            'adherent_id' => ['type' => 'INT', 'unsigned' => true],
            'date_entree' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey(['groupe_id', 'adherent_id'], true);
        $this->forge->addForeignKey('groupe_id', 'groupes', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('adherent_id', 'adherents', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('groupe_membres');

        // Vue de lecture : adhérent·es actif·ves avec leur âge (vote, documents, droit à l'image…)
        $adherents = $this->db->prefixTable('adherents');
        $vue       = $this->db->prefixTable('vue_adherents');
        $this->db->query("CREATE OR REPLACE VIEW {$vue} AS
            SELECT id, user_id, nom, prenom, email, telephone, date_naissance,
                   TIMESTAMPDIFF(YEAR, date_naissance, CURDATE()) AS age,
                   TIMESTAMPDIFF(YEAR, date_naissance, CURDATE()) < 18 AS est_mineur,
                   droit_image, est_bureau, date_inscription
            FROM {$adherents}
            WHERE deleted_at IS NULL");
    }

    public function down()
    {
        $this->db->query('DROP VIEW IF EXISTS ' . $this->db->prefixTable('vue_adherents'));
        $this->forge->dropTable('groupe_membres', true);
        $this->forge->dropTable('groupes', true);
        $this->forge->dropTable('adherents', true);
    }
}
