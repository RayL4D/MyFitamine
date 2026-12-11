<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * EX-MSG-01 : un canal peut être rattaché à un groupe du club (son canal par défaut),
 * et le canal « Annonces » est réservé au bureau.
 */
class AjouterCanauxDeGroupe extends Migration
{
    public function up()
    {
        $this->forge->addColumn('conversations', [
            'groupe_id'    => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'comment' => 'Groupe du club dont c\'est le canal par défaut'],
            'est_annonces' => ['type' => 'BOOLEAN', 'default' => false, 'comment' => 'Canal Annonces : seul le bureau y écrit'],
        ]);
        $this->db->query('ALTER TABLE conversations ADD CONSTRAINT fk_conversations_groupe FOREIGN KEY (groupe_id) REFERENCES groupes(id) ON DELETE SET NULL');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE conversations DROP FOREIGN KEY fk_conversations_groupe');
        $this->forge->dropColumn('conversations', ['groupe_id', 'est_annonces']);
    }
}
