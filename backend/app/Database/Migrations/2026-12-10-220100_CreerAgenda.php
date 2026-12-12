<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Table de la partie Agenda (EX-AG-01, 02).
 *
 * Un événement de groupe se relie au socle commun : evenements.groupe_id → groupes.id
 * (remplace groupes_travail). Le créateur : evenements.cree_par → adherents.id.
 * Un événement annulé n'est pas supprimé : il reste affiché, barré (est_annule = 1).
 *
 * Documentation : docs/BASE-DE-DONNEES.md et docs/INTERFACE-AGENDA.md
 */
class CreerAgenda extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'titre'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'type'       => ['type' => 'ENUM', 'constraint' => ['entrainement', 'match', 'reunion', 'convivial']],
            'couleur'    => ['type' => 'VARCHAR', 'constraint' => 7, 'null' => true, 'comment' => 'Code #RRGGBB, vide = couleur du type'],
            'debut'      => ['type' => 'DATETIME'],
            'fin'        => ['type' => 'DATETIME'],
            'visibilite' => ['type' => 'ENUM', 'constraint' => ['public', 'prive', 'groupe'], 'default' => 'prive'],
            'groupe_id'  => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'comment' => 'Rempli seulement si visibilite = groupe'],
            'modalite'   => ['type' => 'ENUM', 'constraint' => ['presentiel', 'distanciel'], 'default' => 'presentiel'],
            'adresse'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'comment' => 'Présentiel'],
            'lien_visio' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'comment' => 'Distanciel, jamais montré dans la partie publique'],
            'est_annule' => ['type' => 'BOOLEAN', 'default' => false],
            'cree_par'   => ['type' => 'INT', 'unsigned' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('debut');
        $this->forge->addForeignKey('groupe_id', 'groupes', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('cree_par', 'adherents', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('evenements');

        $evenements = $this->db->prefixTable('evenements');
        $this->db->query("ALTER TABLE {$evenements} ADD CONSTRAINT chk_evenements_dates CHECK (fin > debut)");
    }

    public function down()
    {
        $this->forge->dropTable('evenements', true);
    }
}
