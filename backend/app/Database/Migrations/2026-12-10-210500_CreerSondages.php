<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tables des sondages de la messagerie. S'exécute après CreerSocle (adherents)
 * et CreerMessagerie (conversations), sans modifier leurs tables.
 *
 * Un sondage est consultatif : ouvert à tous les membres de la conversation,
 * y compris les moins de 16 ans, et il ne valide aucune proposition.
 */
class CreerSondages extends Migration
{
    public function up()
    {
        // Sondages : publiés dans une conversation, comme un message
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'conversation_id' => ['type' => 'INT', 'unsigned' => true],
            'auteur_id'       => ['type' => 'INT', 'unsigned' => true],
            'question'        => ['type' => 'VARCHAR', 'constraint' => 255],
            'date_fin'        => ['type' => 'DATETIME'],
            'created_at'      => ['type' => 'DATETIME'],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['conversation_id', 'created_at']);
        $this->forge->addForeignKey('conversation_id', 'conversations', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('auteur_id', 'adherents', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('sondages');

        // Réponses possibles d'un sondage : de 2 à 5 (vérifié par le code)
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'sondage_id' => ['type' => 'INT', 'unsigned' => true],
            'libelle'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'position'   => ['type' => 'TINYINT', 'unsigned' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['sondage_id', 'position']);
        $this->forge->addForeignKey('sondage_id', 'sondages', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('sondage_options');

        // Réponses des adhérent·es : une seule par personne et par sondage (clé primaire)
        $this->forge->addField([
            'sondage_id'        => ['type' => 'INT', 'unsigned' => true],
            'adherent_id'       => ['type' => 'INT', 'unsigned' => true],
            'sondage_option_id' => ['type' => 'INT', 'unsigned' => true],
            'created_at'        => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey(['sondage_id', 'adherent_id'], true);
        $this->forge->addForeignKey('sondage_id', 'sondages', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('adherent_id', 'adherents', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('sondage_option_id', 'sondage_options', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('sondage_reponses');
    }

    public function down()
    {
        $this->forge->dropTable('sondage_reponses', true);
        $this->forge->dropTable('sondage_options', true);
        $this->forge->dropTable('sondages', true);
    }
}
