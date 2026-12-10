<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Notifications push de la messagerie (EX-MSG-03) : un abonnement par appareil.
 * L'endpoint est l'adresse fournie par le navigateur (Chrome, Firefox, Safari…) pour lui envoyer des notifications.
 */
class CreerAbonnementsPush extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'adherent_id' => ['type' => 'INT', 'unsigned' => true],
            'endpoint'    => ['type' => 'VARCHAR', 'constraint' => 500],
            'p256dh'      => ['type' => 'VARCHAR', 'constraint' => 255, 'comment' => 'Clé publique de l\'appareil'],
            'auth'        => ['type' => 'VARCHAR', 'constraint' => 255, 'comment' => 'Secret d\'authentification de l\'appareil'],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('endpoint');
        $this->forge->addForeignKey('adherent_id', 'adherents', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('abonnements_push');
    }

    public function down()
    {
        $this->forge->dropTable('abonnements_push', true);
    }
}
