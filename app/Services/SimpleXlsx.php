<?php
namespace App\Services;

/**
 * Generador XLSX minimalista sin dependencias externas.
 * Crea un archivo .xlsx válido (OpenXML) con múltiples hojas.
 * Solo soporta texto y números (suficiente para reportes).
 */
class SimpleXlsx
{
    private array $sheets = [];

    public function addSheet(string $name, array $rows, array $porcentajes = [], array $moneda = []): self
    {
        $this->sheets[] = ['name' => mb_substr($name, 0, 31), 'rows' => $rows, 'porcentajes' => $porcentajes, 'moneda' => $moneda];
        return $this;
    }

    public function generate(): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

        // [Content_Types].xml
        $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
            '<Default Extension="xml" ContentType="application/xml"/>' .
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' .
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' .
            '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>';
        foreach ($this->sheets as $i => $s) {
            $ct .= '<Override PartName="/xl/worksheets/sheet' . ($i + 1) . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        $ct .= '</Types>';
        $zip->addFromString('[Content_Types].xml', $ct);

        // _rels/.rels
        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' .
            '</Relationships>'
        );

        // Shared strings
        $strings = [];
        $stringIndex = [];
        $totalStrings = 0;
        foreach ($this->sheets as $sheet) {
            foreach ($sheet['rows'] as $row) {
                foreach ($row as $cell) {
                    if (is_string($cell)) {
                        $totalStrings++;
                        if (!isset($stringIndex[$cell])) {
                            $stringIndex[$cell] = count($strings);
                            $strings[] = $cell;
                        }
                    }
                }
            }
        }
        $ss = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . $totalStrings . '" uniqueCount="' . count($strings) . '">';
        foreach ($strings as $s) {
            $ss .= '<si><t>' . htmlspecialchars((string)$s, ENT_XML1 | ENT_DISALLOWED, 'UTF-8') . '</t></si>';
        }
        $ss .= '</sst>';
        $zip->addFromString('xl/sharedStrings.xml', $ss);

        // Styles (minimal — bold header + number format)
        $zip->addFromString('xl/styles.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            '<numFmts count="2"><numFmt numFmtId="164" formatCode="#,##0.00"/><numFmt numFmtId="165" formatCode="&quot;$&quot;#,##0.00"/></numFmts>' .
            '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>' .
            '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>' .
            '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>' .
            '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' .
            '<cellXfs count="6">' .
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' .
            '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>' .
            '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>' .
            '<xf numFmtId="10" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>' .
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>' .
            '<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>' .
            '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>'
        );

        // Worksheets
        foreach ($this->sheets as $si => $sheet) {
            $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
                '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
                '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
            $anchos = [];
            foreach ($sheet['rows'] as $fila) {
                foreach (array_values($fila) as $columna => $celda) {
                    $anchos[$columna] = max($anchos[$columna] ?? 12, min(55, mb_strwidth((string) $celda) + 3));
                }
            }
            if ($anchos) {
                $xml .= '<cols>';
                foreach ($anchos as $columna => $ancho) {
                    $n = $columna + 1;
                    $xml .= '<col min="'.$n.'" max="'.$n.'" width="'.$ancho.'" customWidth="1"/>';
                }
                $xml .= '</cols>';
            }
            $xml .= '<sheetData>';
            foreach ($sheet['rows'] as $ri => $row) {
                $rowNum = $ri + 1;
                $isHeader = ($ri === 0);
                $xml .= '<row r="' . $rowNum . '">';
                foreach (array_values($row) as $ci => $cell) {
                    $col = chr(65 + ($ci < 26 ? $ci : 25));
                    if ($ci >= 26) $col = chr(64 + intdiv($ci, 26)) . chr(65 + ($ci % 26));
                    $ref = $col . $rowNum;
                    if (is_numeric($cell) && !is_string($cell)) {
                        $style = match (true) {
                            $isHeader => '1',
                            in_array($ci, $sheet['porcentajes'], true) => '3',
                            in_array($ci, $sheet['moneda'], true) => '5',
                            is_int($cell) => '0',
                            default => '2',
                        };
                        $xml .= '<c r="' . $ref . '" s="' . $style . '"><v>' . $cell . '</v></c>';
                    } else {
                        $idx = $stringIndex[(string)$cell] ?? 0;
                        $style = $isHeader ? '1' : '4';
                        $xml .= '<c r="' . $ref . '" t="s" s="' . $style . '"><v>' . $idx . '</v></c>';
                    }
                }
                $xml .= '</row>';
            }
            $xml .= '</sheetData></worksheet>';
            $zip->addFromString('xl/worksheets/sheet' . ($si + 1) . '.xml', $xml);
        }

        // xl/_rels/workbook.xml.rels
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rIdSS" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>' .
            '<Relationship Id="rIdSt" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        foreach ($this->sheets as $i => $s) {
            $rels .= '<Relationship Id="rId' . ($i + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . ($i + 1) . '.xml"/>';
        }
        $rels .= '</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $rels);

        // xl/workbook.xml
        $wb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
            '<sheets>';
        foreach ($this->sheets as $i => $s) {
            $wb .= '<sheet name="' . htmlspecialchars($s['name'], ENT_XML1, 'UTF-8') . '" sheetId="' . ($i + 1) . '" r:id="rId' . ($i + 1) . '"/>';
        }
        $wb .= '</sheets></workbook>';
        $zip->addFromString('xl/workbook.xml', $wb);

        $zip->close();
        $content = file_get_contents($tmp);
        @unlink($tmp);
        return $content;
    }
}
