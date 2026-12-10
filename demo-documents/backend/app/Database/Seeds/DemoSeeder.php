<?php

namespace App\Database\Seeds;

use App\Libraries\DocumentService;
use CodeIgniter\Database\Seeder;

/**
 * Remet les données de démo à zéro : php spark db:seed DemoSeeder
 * (mêmes données que src/data/fakeData.js du front)
 */
class DemoSeeder extends Seeder
{
    public function run()
    {
        // 1. On vide tout (tables + fichiers chiffrés)
        $this->db->disableForeignKeyChecks();
        foreach (['journal_documents', 'demandes_suppression', 'document_versions', 'documents', 'membres', 'groupes', 'demo_users'] as $table) {
            $this->db->table($table)->truncate();
        }
        $this->db->enableForeignKeyChecks();
        array_map('unlink', glob(DocumentService::dossier() . '*.enc') ?: []);

        // 2. Groupes et utilisateurs (viendront plus tard du module Adhésions)
        $this->db->table('groupes')->insertBatch([
            ['id' => 1, 'nom' => 'U15'],
            ['id' => 2, 'nom' => 'Seniors'],
        ]);

        $this->db->table('demo_users')->insertBatch([
            ['id' => 1, 'nom' => 'Léa',           'role' => 'adherent',    'droit_image' => 1, 'mineur' => 0, 'demo' => 1],
            ['id' => 2, 'nom' => 'Matis',         'role' => 'responsable', 'droit_image' => 1, 'mineur' => 0, 'demo' => 1],
            ['id' => 3, 'nom' => 'Sophie',        'role' => 'bureau',      'droit_image' => 1, 'mineur' => 0, 'demo' => 1],
            ['id' => 4, 'nom' => 'Tom Riou',      'role' => 'adherent',    'droit_image' => 0, 'mineur' => 1, 'demo' => 0],
            ['id' => 5, 'nom' => 'Hugo Ferré',    'role' => 'adherent',    'droit_image' => 0, 'mineur' => 0, 'demo' => 0],
            ['id' => 6, 'nom' => 'Chloé Bernard', 'role' => 'adherent',    'droit_image' => 1, 'mineur' => 1, 'demo' => 0],
            ['id' => 7, 'nom' => 'Nina Lopez',    'role' => 'adherent',    'droit_image' => 0, 'mineur' => 1, 'demo' => 0],
        ]);

        $this->db->table('membres')->insertBatch([
            ['groupe_id' => 2, 'user_id' => 1, 'est_responsable' => 0],
            ['groupe_id' => 1, 'user_id' => 2, 'est_responsable' => 1],
            ['groupe_id' => 2, 'user_id' => 2, 'est_responsable' => 1],
            ['groupe_id' => 1, 'user_id' => 4, 'est_responsable' => 0],
            ['groupe_id' => 2, 'user_id' => 5, 'est_responsable' => 0],
            ['groupe_id' => 1, 'user_id' => 6, 'est_responsable' => 0],
            ['groupe_id' => 1, 'user_id' => 7, 'est_responsable' => 0],
        ]);

        // 3. Documents : [id, titre, portée, groupe, auteur, officiel, type, versions[[fichier, date, auteur, commentaire]]]
        $documents = [
            [1, 'Statuts du club', 'club', null, 3, 1, 'Statuts', [['statuts_2026.pdf', '2026-09-01', 3, 'Version votée en AG']]],
            [2, 'Règlement intérieur', 'club', null, 3, 1, 'Règlement intérieur', [['reglement.pdf', '2026-09-01', 3, '']]],
            [3, "PV de l'assemblée générale 2026", 'club', null, 3, 1, "Procès-verbal d'AG", [['pv_ag_2026.pdf', '2026-10-15', 3, '']]],
            [4, 'Planning U15', 'groupe', 1, 2, 0, null, [
                ['planning_v1.pdf', '2026-10-01', 2, ''],
                ['planning_v2.pdf', '2026-11-03', 2, 'Match du 15 déplacé'],
            ]],
            [5, 'Covoiturage Seniors', 'groupe', 2, 2, 0, null, [['covoiturage.pdf', '2026-11-20', 2, '']]],
            [6, 'Photo tournoi Seniors', 'groupe', 2, 2, 0, null, [['tournoi.png', '2026-11-25', 2, '']]],
            [7, 'Liste téléphones Seniors', 'groupe', 2, 2, 0, null, [['telephones.pdf', '2026-11-10', 2, '']]],
            [8, 'Compte-rendu réunion du bureau', 'bureau', null, 3, 0, null, [['cr_novembre.pdf', '2026-11-05', 3, '']]],
        ];

        foreach ($documents as [$id, $titre, $portee, $groupe, $auteur, $officiel, $type, $versions]) {
            $derniere = end($versions)[1] . ' 18:00:00';
            $this->db->table('documents')->insert([
                'id' => $id, 'titre' => $titre, 'portee' => $portee, 'groupe_id' => $groupe, 'auteur_id' => $auteur,
                'officiel' => $officiel, 'type_officiel' => $type,
                'created_at' => $versions[0][1] . ' 18:00:00', 'updated_at' => $derniere,
            ]);

            foreach ($versions as $i => [$nom, $date, $par, $commentaire]) {
                $image   = DocumentService::estImage($nom);
                $contenu = $image ? $this->png() : $this->pdf("$titre - version " . ($i + 1));

                $this->db->table('document_versions')->insert([
                    'document_id' => $id, 'numero' => $i + 1,
                    'fichier' => DocumentService::stocker($contenu),
                    'nom_original' => $nom, 'mime' => $image ? 'image/png' : 'application/pdf', 'taille' => strlen($contenu),
                    'auteur_id' => $par, 'commentaire' => $commentaire,
                    'image_verifiee_par' => $image ? $par : null, 'image_verifiee_le' => $image ? "$date 18:00:00" : null,
                    'created_at' => "$date 18:00:00",
                ]);
            }
        }

        // 4. Deux demandes déjà en retard (plus de 7 jours) pour montrer ce cas
        $this->db->table('demandes_suppression')->insertBatch([
            [
                'document_id' => 6, 'user_id' => 5, 'motif' => 'image',
                'explication' => "Je suis sur la photo alors que je n'ai pas donné mon accord.",
                'statut' => 'en_attente', 'date_limite' => date('Y-m-d', strtotime('-3 days')),
                'created_at' => date('Y-m-d H:i:s', strtotime('-10 days')),
            ],
            [
                'document_id' => 7, 'user_id' => 5, 'motif' => 'donnees_personnelles',
                'explication' => 'Mon numéro personnel est dans la liste sans mon accord.',
                'statut' => 'en_attente', 'date_limite' => date('Y-m-d', strtotime('-2 days')),
                'created_at' => date('Y-m-d H:i:s', strtotime('-9 days')),
            ],
        ]);

        // 5. Quelques lignes de journal
        $this->db->table('journal_documents')->insertBatch([
            ['document_id' => 4, 'doc_titre' => 'Planning U15', 'user_id' => 2, 'action' => 'Nouvelle version (v2)', 'created_at' => '2026-11-03 20:40:00'],
            ['document_id' => 5, 'doc_titre' => 'Covoiturage Seniors', 'user_id' => 2, 'action' => 'Dépôt', 'created_at' => '2026-11-20 09:15:00'],
            ['document_id' => 6, 'doc_titre' => 'Photo tournoi Seniors', 'user_id' => 2, 'action' => "Dépôt (droit à l'image vérifié)", 'created_at' => '2026-11-25 18:02:00'],
        ]);
    }

    /** Petit PDF valide d'une page avec une ligne de texte */
    private function pdf(string $texte): string
    {
        // Les polices de base des PDF n'ont pas les accents : on les enlève
        $texte  = strtr($texte, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ô' => 'o', 'ù' => 'u', 'û' => 'u', 'ç' => 'c', 'É' => 'E', "'" => ' ']);
        $texte  = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $texte);
        $stream = "BT /F1 20 Tf 60 760 Td (MyFitamine - document de demo) Tj 0 -40 Td ({$texte}) Tj ET";

        $objets = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length ' . strlen($stream) . " >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf      = "%PDF-1.4\n";
        $offsets  = [];
        foreach ($objets as $i => $objet) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n{$objet}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objets) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf . 'trailer << /Size ' . (count($objets) + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }

    /** Petite image PNG (1 pixel) pour la photo de démo */
    private function png(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
    }
}
