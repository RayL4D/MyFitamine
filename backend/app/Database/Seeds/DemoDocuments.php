<?php

namespace App\Database\Seeds;

use App\Libraries\Documents\CoffreFichiers;
use CodeIgniter\Database\Seeder;

/**
 * Données de démo de la partie Documents. À lancer après DemoSocle :
 *   php spark db:seed DemoSocle
 *   php spark db:seed DemoDocuments
 *
 * Réutilise les personnes et groupes du socle (docs/BASE-DE-DONNEES.md) :
 *   Marc (1, bureau, responsable U15), Julie (2, bureau, responsable Seniors), Kevin (3, Seniors),
 *   Camille (4, responsable Événementiel), Karim (5, sans droit à l'image), Léa (7, mineure U15, sans droit à l'image),
 *   Nathan (8, mineur U15), Mamadou (10, Seniors). Groupes : Seniors = 1, U15 = 2, Événementiel = 3.
 *
 * Les fichiers sont de petits PDF (et une petite image) chiffrés : il faut la clé
 * « encryption.key » dans le .env (php spark key:generate).
 */
class DemoDocuments extends Seeder
{
    public function run()
    {
        $coffre = new CoffreFichiers();

        // 1. On repart de zéro pour la partie Documents (le socle n'est pas touché)
        $this->db->disableForeignKeyChecks();
        foreach (['journal_documents', 'demandes_suppression', 'document_versions', 'documents'] as $table) {
            $this->db->table($table)->truncate();
        }
        $this->db->enableForeignKeyChecks();
        $coffre->vider();

        // 2. Documents : [id, titre, portée, groupe, auteur, type officiel, versions [[fichier, date, auteur, commentaire]]]
        $documents = [
            [1, 'Statuts du club', 'club', null, 1, 'Statuts', [['statuts_2026.pdf', '2026-09-01', 1, 'Version votée en AG']]],
            [2, 'Règlement intérieur', 'club', null, 2, 'Règlement intérieur', [['reglement_interieur.pdf', '2026-09-01', 2, '']]],
            [3, "PV de l'assemblée générale 2026", 'club', null, 1, "Procès-verbal d'AG", [['pv_ag_2026.pdf', '2026-10-15', 1, '']]],
            [4, 'Planning U15', 'groupe', 2, 1, null, [
                ['planning_u15_v1.pdf', '2026-10-01', 1, ''],
                ['planning_u15_v2.pdf', '2026-11-03', 1, 'Match du 15 déplacé au samedi'],
            ]],
            [5, 'Covoiturage Seniors', 'groupe', 1, 2, null, [['covoiturage_seniors.pdf', '2026-11-20', 2, '']]],
            [6, 'Photo tournoi U15', 'groupe', 2, 1, null, [['tournoi_u15.png', '2026-11-25', 1, '']]],
            [7, 'Liste téléphones Seniors', 'groupe', 1, 2, null, [['telephones_seniors.pdf', '2026-11-10', 2, '']]],
            [8, 'Compte-rendu réunion du bureau', 'bureau', null, 1, null, [['cr_bureau_novembre.pdf', '2026-11-05', 1, '']]],
            [9, 'Programme de la fête du club', 'groupe', 3, 4, null, [['programme_fete.pdf', '2026-11-28', 4, '']]],
        ];

        foreach ($documents as [$id, $titre, $portee, $groupe, $auteur, $type, $versions]) {
            $this->db->table('documents')->insert([
                'id' => $id, 'titre' => $titre, 'portee' => $portee, 'groupe_id' => $groupe, 'auteur_id' => $auteur,
                'est_officiel' => $type !== null ? 1 : 0, 'type_officiel' => $type,
                'created_at' => $versions[0][1] . ' 18:00:00', 'updated_at' => end($versions)[1] . ' 18:00:00',
            ]);

            foreach ($versions as $i => [$nom, $date, $par, $commentaire]) {
                $image   = str_ends_with($nom, '.png');
                $contenu = $image ? $this->png() : $this->pdf($titre . ' - version ' . ($i + 1));

                $this->db->table('document_versions')->insert([
                    'document_id' => $id, 'numero' => $i + 1, 'fichier' => $coffre->ranger($contenu),
                    'nom_original' => $nom, 'mime' => $image ? 'image/png' : 'application/pdf', 'taille' => strlen($contenu),
                    'auteur_id' => $par, 'commentaire' => $commentaire,
                    'image_verifiee_par' => $image ? $par : null, 'image_verifiee_le' => $image ? "{$date} 18:00:00" : null,
                    'created_at' => "{$date} 18:00:00",
                ]);
            }
        }

        // 3. Demandes de suppression : 2 en retard (plus de 7 jours), 1 récente
        $jours = static fn (int $n) => date('Y-m-d', strtotime("{$n} days"));
        $this->db->table('demandes_suppression')->insertBatch([
            [
                'document_id' => 6, 'demandeur_id' => 7, 'motif' => 'image',
                'explication' => "On me reconnaît sur la photo alors que je n'ai pas donné mon accord.",
                'statut' => 'en_attente', 'date_limite' => $jours(-3), 'created_at' => $jours(-10) . ' 09:00:00',
            ],
            [
                'document_id' => 7, 'demandeur_id' => 10, 'motif' => 'donnees_personnelles',
                'explication' => 'Mon numéro personnel est dans la liste sans mon accord.',
                'statut' => 'en_attente', 'date_limite' => $jours(-2), 'created_at' => $jours(-9) . ' 09:00:00',
            ],
            [
                'document_id' => 5, 'demandeur_id' => 6, 'motif' => 'obsolete',
                'explication' => "Les horaires de départ ont changé depuis la reprise.",
                'statut' => 'en_attente', 'date_limite' => $jours(5), 'created_at' => $jours(-2) . ' 18:30:00',
            ],
        ]);

        // 4. Quelques lignes de journal
        $this->db->table('journal_documents')->insertBatch([
            ['document_id' => 4, 'doc_titre' => 'Planning U15', 'adherent_id' => 1, 'action' => 'Nouvelle version (v2)', 'created_at' => '2026-11-03 20:40:00'],
            ['document_id' => 5, 'doc_titre' => 'Covoiturage Seniors', 'adherent_id' => 2, 'action' => 'Dépôt', 'created_at' => '2026-11-20 09:15:00'],
            ['document_id' => 6, 'doc_titre' => 'Photo tournoi U15', 'adherent_id' => 1, 'action' => "Dépôt (droit à l'image vérifié)", 'created_at' => '2026-11-25 18:02:00'],
        ]);
    }

    /** Petit PDF valide d'une page avec une ligne de texte */
    private function pdf(string $texte): string
    {
        // Les polices de base des PDF n'ont pas les accents : on les remplace
        $texte  = strtr($texte, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ô' => 'o', 'ù' => 'u', 'û' => 'u', 'ç' => 'c', 'É' => 'E', "'" => ' ']);
        $flux   = "BT /F1 20 Tf 60 760 Td (MyFitamine - document de demo) Tj 0 -40 Td ({$texte}) Tj ET";
        $objets = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length ' . strlen($flux) . " >>\nstream\n{$flux}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf     = "%PDF-1.4\n";
        $offsets = [];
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
