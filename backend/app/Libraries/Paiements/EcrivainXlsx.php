<?php

namespace App\Libraries\Paiements;

/**
 * Crée un fichier .xlsx sans librairie externe (extension PHP "zip").
 * $feuilles = ['Nom de l'onglet' => [ [en-têtes], [ligne], ... ], ...]
 * La première ligne de chaque onglet est mise en gras.
 */
class EcrivainXlsx
{
    public function creer(array $feuilles): string
    {
        $chemin = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip    = new \ZipArchive();
        $zip->open($chemin, \ZipArchive::OVERWRITE);

        $ct = $wb = $rels = '';
        $n  = 0;
        foreach ($feuilles as $nom => $lignes) {
            $n++;
            $ct   .= "<Override PartName=\"/xl/worksheets/sheet{$n}.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
            $wb   .= '<sheet name="' . $this->x($nom) . "\" sheetId=\"{$n}\" r:id=\"rId{$n}\"/>";
            $rels .= "<Relationship Id=\"rId{$n}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet{$n}.xml\"/>";
            $zip->addFromString("xl/worksheets/sheet{$n}.xml", $this->feuille($lignes));
        }
        $rels .= '<Relationship Id="rIdS" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' . $ct . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>' . $wb . '</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $rels . '</Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="10"/><name val="Arial"/></font><font><b/><sz val="10"/><name val="Arial"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
        $zip->close();

        return $chemin;
    }

    private function feuille(array $lignes): string
    {
        $xml = '';
        foreach (array_values($lignes) as $i => $ligne) {
            $r    = $i + 1;
            $xml .= "<row r=\"{$r}\">";
            foreach (array_values($ligne) as $j => $v) {
                $ref  = chr(65 + $j) . $r; // colonnes A à Z
                $s    = $i === 0 ? ' s="1"' : '';
                $xml .= is_int($v) || is_float($v)
                    ? "<c r=\"{$ref}\"{$s}><v>{$v}</v></c>"
                    : "<c r=\"{$ref}\"{$s} t=\"inlineStr\"><is><t>" . $this->x((string) $v) . '</t></is></c>';
            }
            $xml .= '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . $xml . '</sheetData></worksheet>';
    }

    private function x(string $texte): string
    {
        return htmlspecialchars($texte, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
