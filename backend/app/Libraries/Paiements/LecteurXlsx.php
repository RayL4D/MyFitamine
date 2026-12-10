<?php

namespace App\Libraries\Paiements;

/**
 * Lit la première feuille d'un fichier .xlsx sans librairie externe
 * (un .xlsx est un zip de fichiers XML). Nécessite l'extension PHP "zip".
 */
class LecteurXlsx
{
    /** Retourne les lignes non vides (sans l'en-tête), indexées par leur numéro de ligne Excel. Colonnes A à D. */
    public function lire(string $chemin): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($chemin) !== true || ($feuille = $zip->getFromName('xl/worksheets/sheet1.xml')) === false) {
            throw new \RuntimeException('Fichier Excel illisible');
        }

        // Textes partagés : Excel stocke les textes une seule fois et les cellules y font référence
        $textes = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            foreach (simplexml_load_string($xml)->si as $si) {
                $textes[] = implode('', array_map('strval', $si->xpath('.//*[local-name()="t"]')));
            }
        }

        $lignes = [];
        foreach (simplexml_load_string($feuille)->sheetData->row as $row) {
            $valeurs = ['', '', '', ''];
            foreach ($row->c as $c) {
                $lettres = preg_replace('/\d+/', '', (string) $c['r']);
                $col     = ord($lettres) - ord('A');
                if (strlen($lettres) > 1 || $col > 3) {
                    continue;
                }
                $valeurs[$col] = trim(match ((string) $c['t']) {
                    's'         => $textes[(int) $c->v] ?? '',
                    'inlineStr' => (string) $c->is->t,
                    default     => (string) $c->v,
                });
            }
            $num = (int) $row['r'];
            if ($num > 1 && implode('', $valeurs) !== '') {
                $lignes[$num] = $valeurs;
            }
        }

        return $lignes;
    }
}
