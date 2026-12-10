<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreerMessagerie extends Migration
{
    public function up()
    {
        // Adhérent·es (version minimale pour la démo)
        $this->forge->addField([
            'id'     => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'prenom' => ['type' => 'VARCHAR', 'constraint' => 50],
            'nom'    => ['type' => 'VARCHAR', 'constraint' => 50],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('adherents');

        // Conversations : canaux et groupes de discussion
        $this->forge->addField([
            'id'   => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'nom'  => ['type' => 'VARCHAR', 'constraint' => 100],
            'type' => ['type' => 'ENUM', 'constraint' => ['canal', 'groupe']],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('conversations');

        // Participations : qui est dans quelle conversation, avec quel rôle
        $this->forge->addField([
            'conversation_id'       => ['type' => 'INT', 'unsigned' => true],
            'adherent_id'           => ['type' => 'INT', 'unsigned' => true],
            'est_moderateur'        => ['type' => 'BOOLEAN', 'default' => false],
            'notifications_actives' => ['type' => 'BOOLEAN', 'default' => true],
        ]);
        $this->forge->addKey(['conversation_id', 'adherent_id'], true);
        $this->forge->addForeignKey('conversation_id', 'conversations', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('adherent_id', 'adherents', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('participations');

        // Messages
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'conversation_id' => ['type' => 'INT', 'unsigned' => true],
            'auteur_id'       => ['type' => 'INT', 'unsigned' => true],
            'texte'           => ['type' => 'TEXT'],
            'message_cite_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'supprime'        => ['type' => 'BOOLEAN', 'default' => false],
            'date_envoi'      => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('conversation_id', 'conversations', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('auteur_id', 'adherents', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('messages');
    }

    public function down()
    {
        $this->forge->dropTable('messages', true);
        $this->forge->dropTable('participations', true);
        $this->forge->dropTable('conversations', true);
        $this->forge->dropTable('adherents', true);
    }
}