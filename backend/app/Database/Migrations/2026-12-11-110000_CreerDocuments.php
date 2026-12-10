<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tables de la partie Documents, reliées au socle commun (adherents, groupes).
 * Documentation : docs/INTERFACE-DOCUMENTS.md
 */
class CreerDocuments extends Migration
{
    public function up()
    {
        $id     = ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true];
        $lien   = ['type' => 'INT', 'unsigned' => true];
        $option = ['type' => 'INT', 'unsigned' => true, 'null' => true];

        // Documents partagés. deleted_at rempli = dans la corbeille (30 jours, seul le bureau restaure)
        $this->forge->addField([
            'id'            => $id,
            'titre'         => ['type' => 'VARCHAR', 'constraint' => 150],
            'portee'        => ['type' => 'ENUM', 'constraint' => ['club', 'groupe', 'bureau']],
            'groupe_id'     => $option,
            'auteur_id'     => $lien,
            'est_officiel'  => ['type' => 'BOOLEAN', 'default' => false],
            'type_officiel' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('groupe_id', 'groupes', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('auteur_id', 'adherents', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('documents');

        // Versions : chaque nouvelle version garde les anciennes. Le fichier est chiffré (EX-DOC-03)
        $this->forge->addField([
            'id'                 => $id,
            'document_id'        => $lien,
            'numero'             => ['type' => 'INT', 'unsigned' => true],
            'fichier'            => ['type' => 'VARCHAR', 'constraint' => 64, 'comment' => 'Nom du fichier chiffré dans writable/uploads/documents'],
            'nom_original'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'mime'               => ['type' => 'VARCHAR', 'constraint' => 120],
            'taille'             => ['type' => 'INT', 'unsigned' => true, 'comment' => 'En octets, 20 Mo maximum'],
            'auteur_id'          => $lien,
            'commentaire'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'image_verifiee_par' => $option,
            'image_verifiee_le'  => ['type' => 'DATETIME', 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['document_id', 'numero']);
        $this->forge->addForeignKey('document_id', 'documents', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('auteur_id', 'adherents', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('image_verifiee_par', 'adherents', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('document_versions');

        // Demandes de suppression motivées, traitées par le bureau sous 7 jours
        $this->forge->addField([
            'id'           => $id,
            'document_id'  => $lien,
            'demandeur_id' => $lien,
            'motif'        => ['type' => 'ENUM', 'constraint' => ['erreur', 'obsolete', 'donnees_personnelles', 'image', 'autre']],
            'explication'  => ['type' => 'TEXT'],
            'statut'       => ['type' => 'ENUM', 'constraint' => ['en_attente', 'refusee', 'acceptee', 'corrigee', 'cloturee'], 'default' => 'en_attente'],
            'reponse'      => ['type' => 'TEXT', 'null' => true, 'comment' => 'Explication du refus ou motif de la suppression'],
            'date_limite'  => ['type' => 'DATE', 'comment' => 'Date de la demande + 7 jours'],
            'traitee_par'  => $option,
            'traitee_le'   => ['type' => 'DATETIME', 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('document_id', 'documents', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('demandeur_id', 'adherents', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('traitee_par', 'adherents', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('demandes_suppression');

        // Journal : qui a fait quoi (le titre est copié pour garder l'historique)
        $this->forge->addField([
            'id'          => $id,
            'document_id' => $option,
            'doc_titre'   => ['type' => 'VARCHAR', 'constraint' => 150],
            'adherent_id' => $lien,
            'action'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('document_id', 'documents', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('adherent_id', 'adherents', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('journal_documents');
    }

    public function down()
    {
        $this->forge->dropTable('journal_documents', true);
        $this->forge->dropTable('demandes_suppression', true);
        $this->forge->dropTable('document_versions', true);
        $this->forge->dropTable('documents', true);
    }
}
