<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tables du module Documents (démo).
 * demo_users / groupes / membres remplacent provisoirement les tables du module Adhésions.
 */
class CreateDocumentsDemo extends Migration
{
    public function up()
    {
        $id = ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true];
        $fk = ['type' => 'INT', 'unsigned' => true];

        // ---------- Utilisateurs de démo ----------
        $this->forge->addField([
            'id'          => $id,
            'nom'         => ['type' => 'VARCHAR', 'constraint' => 80],
            'role'        => ['type' => 'VARCHAR', 'constraint' => 20], // adherent | responsable | bureau
            'droit_image' => ['type' => 'TINYINT', 'default' => 1],
            'mineur'      => ['type' => 'TINYINT', 'default' => 0],
            'demo'        => ['type' => 'TINYINT', 'default' => 0],    // profil choisissable à l'accueil
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('demo_users');

        // ---------- Groupes ----------
        $this->forge->addField([
            'id'  => $id,
            'nom' => ['type' => 'VARCHAR', 'constraint' => 50],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('groupes');

        // ---------- Membres des groupes ----------
        $this->forge->addField([
            'groupe_id'       => $fk,
            'user_id'         => $fk,
            'est_responsable' => ['type' => 'TINYINT', 'default' => 0],
        ]);
        $this->forge->addKey(['groupe_id', 'user_id'], true);
        $this->forge->createTable('membres');

        // ---------- Documents ----------
        $this->forge->addField([
            'id'            => $id,
            'titre'         => ['type' => 'VARCHAR', 'constraint' => 150],
            'portee'        => ['type' => 'VARCHAR', 'constraint' => 10], // club | groupe | bureau
            'groupe_id'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'auteur_id'     => $fk,
            'officiel'      => ['type' => 'TINYINT', 'default' => 0],
            'type_officiel' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'    => ['type' => 'DATETIME', 'null' => true], // rempli = dans la corbeille
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('documents');

        // ---------- Versions (les fichiers) ----------
        $this->forge->addField([
            'id'                 => $id,
            'document_id'        => $fk,
            'numero'             => ['type' => 'INT', 'unsigned' => true],
            'fichier'            => ['type' => 'VARCHAR', 'constraint' => 64],  // nom chiffré sur le disque
            'nom_original'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'mime'               => ['type' => 'VARCHAR', 'constraint' => 120],
            'taille'             => ['type' => 'INT', 'unsigned' => true],
            'auteur_id'          => $fk,
            'commentaire'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'image_verifiee_par' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'image_verifiee_le'  => ['type' => 'DATETIME', 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('document_id', 'documents', 'id', '', 'CASCADE');
        $this->forge->createTable('document_versions');

        // ---------- Demandes de suppression ----------
        $this->forge->addField([
            'id'          => $id,
            'document_id' => $fk,
            'user_id'     => $fk,
            'motif'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'explication' => ['type' => 'TEXT'],
            'statut'      => ['type' => 'VARCHAR', 'constraint' => 20], // en_attente | refusee | acceptee | corrigee | cloturee
            'reponse'     => ['type' => 'TEXT', 'null' => true],
            'date_limite' => ['type' => 'DATE'],
            'traitee_par' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'traitee_le'  => ['type' => 'DATETIME', 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('document_id', 'documents', 'id', '', 'CASCADE');
        $this->forge->createTable('demandes_suppression');

        // ---------- Journal ----------
        $this->forge->addField([
            'id'          => $id,
            'document_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'doc_titre'   => ['type' => 'VARCHAR', 'constraint' => 150],
            'user_id'     => $fk,
            'action'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('journal_documents');
    }

    public function down()
    {
        $this->forge->dropTable('journal_documents', true);
        $this->forge->dropTable('demandes_suppression', true);
        $this->forge->dropTable('document_versions', true);
        $this->forge->dropTable('documents', true);
        $this->forge->dropTable('membres', true);
        $this->forge->dropTable('groupes', true);
        $this->forge->dropTable('demo_users', true);
    }
}
