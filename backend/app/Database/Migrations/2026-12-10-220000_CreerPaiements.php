<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tables de la partie Paiements (EX-PA-01, 02, 03).
 *
 * Les adhérent·es viennent du socle commun (CreerSocle) : on s'y relie par clé étrangère.
 * Le tarif et la formule d'un adhérent sont dans cotisations, pas dans adherents (décision 6).
 * Un adhérent qui quitte l'association garde ses paiements (deleted_at dans adherents).
 *
 * Documentation : docs/BASE-DE-DONNEES.md et docs/INTERFACE-PAIEMENTS.md
 */
class CreerPaiements extends Migration
{
    public function up()
    {
        // Tarifs de la saison : un montant annuel par statut (Adulte, Étudiant, Jeune…)
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'libelle'    => ['type' => 'VARCHAR', 'constraint' => 50, 'comment' => 'Statut affiché, ex. Adulte'],
            'montant'    => ['type' => 'DECIMAL', 'constraint' => '8,2', 'comment' => 'Montant de la saison en euros'],
            'saison'     => ['type' => 'VARCHAR', 'constraint' => 9, 'comment' => 'ex. 2026-2027'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['libelle', 'saison']);
        $this->forge->createTable('tarifs');

        // Cotisation de chaque adhérent : son tarif et sa façon de payer (une seule par adhérent)
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'adherent_id' => ['type' => 'INT', 'unsigned' => true],
            'tarif_id'    => ['type' => 'INT', 'unsigned' => true],
            'formule'     => ['type' => 'ENUM', 'constraint' => ['annuelle', 'mensuelle'], 'default' => 'annuelle'],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('adherent_id');
        $this->forge->addForeignKey('adherent_id', 'adherents', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('tarif_id', 'tarifs', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('cotisations');

        // Paiements reçus (espèces remises au trésorier), saisis à la main ou importés du tableur
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'adherent_id'   => ['type' => 'INT', 'unsigned' => true],
            'date_paiement' => ['type' => 'DATE'],
            'montant'       => ['type' => 'DECIMAL', 'constraint' => '8,2'],
            'periode'       => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true, 'comment' => 'Libre, ex. Novembre, Saison complète'],
            'origine'       => ['type' => 'ENUM', 'constraint' => ['saisie', 'import_excel'], 'default' => 'saisie'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['adherent_id', 'date_paiement']);
        $this->forge->addForeignKey('adherent_id', 'adherents', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('paiements');

        $paiements = $this->db->prefixTable('paiements');
        $this->db->query("ALTER TABLE {$paiements} ADD CONSTRAINT chk_paiements_montant CHECK (montant > 0)");

        // Vue de lecture : état de la cotisation de chaque adhérent actif (écran Paiements, export)
        $vue         = $this->db->prefixTable('v_cotisations');
        $adherents   = $this->db->prefixTable('adherents');
        $cotisations = $this->db->prefixTable('cotisations');
        $tarifs      = $this->db->prefixTable('tarifs');
        $this->db->query("CREATE OR REPLACE VIEW {$vue} AS
            SELECT x.adherent_id, x.nom, x.prenom, x.statut, x.formule, x.montant_du, x.montant_paye,
                   x.montant_du - x.montant_paye AS reste_a_payer,
                   CASE WHEN x.montant_paye <= 0 THEN 'Non payé'
                        WHEN x.montant_paye >= x.montant_du THEN 'À jour'
                        ELSE 'Partiel' END AS etat
            FROM (
                SELECT a.id AS adherent_id, a.nom, a.prenom, t.libelle AS statut,
                       CASE c.formule WHEN 'annuelle' THEN 'Annuelle' ELSE 'Mensuelle' END AS formule,
                       t.montant AS montant_du,
                       COALESCE((SELECT SUM(p.montant) FROM {$paiements} p WHERE p.adherent_id = a.id), 0) AS montant_paye
                FROM {$cotisations} c
                JOIN {$adherents} a ON a.id = c.adherent_id AND a.deleted_at IS NULL
                JOIN {$tarifs} t ON t.id = c.tarif_id
            ) x");
    }

    public function down()
    {
        $this->db->query('DROP VIEW IF EXISTS ' . $this->db->prefixTable('v_cotisations'));
        $this->forge->dropTable('paiements', true);
        $this->forge->dropTable('cotisations', true);
        $this->forge->dropTable('tarifs', true);
    }
}
