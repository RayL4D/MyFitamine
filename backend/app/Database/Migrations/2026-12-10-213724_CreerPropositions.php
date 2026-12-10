<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreerPropositions extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'unsigned' => true,
                'auto_increment' => true
            ],
            'groupe_id' => ['type' => 'INT', 'unsigned' => true],
            'auteur_id' => ['type' => 'INT', 'unsigned' => true],
            'titre' => ['type' => 'VARCHAR', 'constraint' => 150],
            'texte' => ['type' => 'TEXT'],
            'etat' => [
                'type' => 'ENUM',
                'constraint' => ['en_edition', 'bloquee', 'validee', 'rejetee'],
                'default' => 'en_edition'
            ],
            'modifie_par' => [
                'type' => 'INT',
                'unsigned' => true,
                'null' => true
            ],
            'contenu_yjs' => ['type' => 'LONGTEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('groupe_id', 'groupes', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('auteur_id', 'adherents', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('modifie_par', 'adherents', 'id', 'CASCADE', 'SET NULL');

        $this->forge->createTable('propositions');
    }

    public function down()
    {
        $this->forge->dropTable('propositions', true);
    }
}
