<?php

namespace App\Support;

use ZipArchive;

/**
 * Just enough .xlsx to hand out a template and read an uploaded sheet, with no package to install
 * (needs only PHP's zip extension). Every value is written as text, so IDs such as 2024-00123 or 0045 stay as typed.
 */
class SimpleXlsx
{
    private const MAX_SHEET_BYTES = 20_000_000;

    public static function available(): bool
    {
        return class_exists(ZipArchive::class);
    }

    /**
     * @param  array<string, array<int, array<int, scalar|null>>>  $sheets  sheet name => rows (the first row is shown as a bold header)
     * @param  array<string, int[]>  $widths  sheet name => column widths in characters
     */
    public static function write(array $sheets, array $widths = []): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE | ZipArchive::CREATE);

        $names = array_keys($sheets);
        $types = $rels = $book = '';
        foreach ($names as $i => $name) {
            $n = $i + 1;
            $types .= "<Override PartName=\"/xl/worksheets/sheet{$n}.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
            $rels  .= "<Relationship Id=\"rId{$n}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet{$n}.xml\"/>";
            $book  .= '<sheet name="' . self::esc(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $name), 0, 31)) . "\" sheetId=\"{$n}\" r:id=\"rId{$n}\"/>";
            $zip->addFromString("xl/worksheets/sheet{$n}.xml", self::sheet($sheets[$name], $widths[$name] ?? []));
        }
        $s = count($names) + 1;

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' . $types . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>' . $book . '</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $rels . "<Relationship Id=\"rId{$s}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles\" Target=\"styles.xml\"/></Relationships>");
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF2563EB"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="49" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/><xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
        $zip->close();

        $bytes = file_get_contents($tmp);
        @unlink($tmp);

        return $bytes;
    }

    private static function sheet(array $rows, array $widths): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><sheetFormatPr defaultRowHeight="15"/>';

        if ($widths) {
            $xml .= '<cols>';
            foreach (array_values($widths) as $i => $w) {
                $c = $i + 1;
                $xml .= "<col min=\"{$c}\" max=\"{$c}\" width=\"{$w}\" customWidth=\"1\"/>";
            }
            $xml .= '</cols>';
        }

        $xml .= '<sheetData>';
        foreach (array_values($rows) as $r => $row) {
            $xml .= '<row r="' . ($r + 1) . '">';
            foreach (array_values($row) as $c => $value) {
                if ($value === null || $value === '') {
                    continue;
                }
                $xml .= '<c r="' . self::col($c) . ($r + 1) . '" t="inlineStr" s="' . ($r === 0 ? 1 : 2) . '"><is><t xml:space="preserve">' . self::esc((string) $value) . '</t></is></c>';
            }
            $xml .= '</row>';
        }

        return $xml . '</sheetData></worksheet>';
    }

    /** First worksheet as rows of strings (empty cells are ''); null when the file is not a readable workbook */
    public static function read(string $path): ?array
    {
        if (! self::available()) {
            return null;
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return null;
        }

        $sheetName = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = $zip->getNameIndex($i);
            if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $n) && ($sheetName === null || strnatcmp($n, $sheetName) < 0)) {
                $sheetName = $n;
            }
        }

        if ($sheetName === null || ($zip->statName($sheetName)['size'] ?? 0) > self::MAX_SHEET_BYTES) {
            $zip->close();

            return null;
        }

        $shared = [];
        $ss     = $zip->getFromName('xl/sharedStrings.xml');
        if ($ss !== false && ($zip->statName('xl/sharedStrings.xml')['size'] ?? 0) <= self::MAX_SHEET_BYTES) {
            $doc = simplexml_load_string($ss, 'SimpleXMLElement', LIBXML_NONET);
            foreach ($doc?->si ?? [] as $si) {
                $text = '';
                foreach ($si->xpath('.//*[local-name()="t"]') ?: [] as $t) {
                    $text .= (string) $t;
                }
                $shared[] = $text;
            }
        }

        $doc = simplexml_load_string($zip->getFromName($sheetName), 'SimpleXMLElement', LIBXML_NONET);
        $zip->close();
        if (! $doc) {
            return null;
        }

        $rows = [];
        foreach ($doc->sheetData->row ?? [] as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $index = self::index((string) $c['r']);
                $type  = (string) $c['t'];

                $value = match ($type) {
                    's'         => $shared[(int) $c->v] ?? '',
                    'inlineStr' => implode('', array_map('strval', $c->xpath('.//*[local-name()="t"]') ?: [])),
                    default     => (string) $c->v,
                };

                // numbers come back as 486 or 486.0: show whole numbers without the decimals
                if ($type === '' || $type === 'n') {
                    $value = preg_match('/^-?\d+\.0+$/', $value) ? (string) (int) $value : $value;
                }

                $cells[$index] = trim($value);
            }

            if ($cells) {
                $line = array_fill(0, max(array_keys($cells)) + 1, '');
                foreach ($cells as $i => $v) {
                    $line[$i] = $v;
                }
                $rows[(int) $row['r'] - 1] = $line;
            }
        }

        // keep blank rows so line numbers in error messages match the sheet
        $out = [];
        for ($i = 0, $last = $rows ? max(array_keys($rows)) : -1; $i <= $last; $i++) {
            $out[] = $rows[$i] ?? [];
        }

        return $out;
    }

    private static function col(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26) . $s;
        }

        return $s;
    }

    private static function index(string $ref): int
    {
        preg_match('/^[A-Z]+/', strtoupper($ref), $m);
        $n = 0;
        foreach (str_split($m[0] ?? 'A') as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return $n - 1;
    }

    private static function esc(string $s): string
    {
        return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
