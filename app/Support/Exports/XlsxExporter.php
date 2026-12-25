<?php

declare(strict_types=1);

namespace App\Support\Exports;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/**
 * Hardened OOXML (.xlsx) workbook generator using PHP's native ZipArchive + streamed temp file writes.
 *
 * Security & Scale features:
 * - All text cells are strictly written with t="inlineStr" (OOXML inline string type), which Excel,
 *   LibreOffice Calc, and Google Sheets NEVER evaluate as formulas — so values like "+201001234567"
 *   or "=CMD|..." display cleanly as literal text WITHOUT needing a visible apostrophe prefix.
 *   (Use neutralizeFormula() only for plain CSV exports where spreadsheet apps parse raw cells.)
 * - Low-memory streaming: streams worksheet XML rows directly to a temporary file via fwrite()
 *   and attaches it to ZipArchive via addFile(), supporting iterable/Generator datasets cleanly.
 */
final class XlsxExporter
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<list<int|float|string>>  $rows
     */
    public static function download(string $filename, string $sheetTitle, array $headers, iterable $rows): BinaryFileResponse
    {
        $tmpXlsx = self::writeToTempFile($sheetTitle, $headers, $rows);
        $downloadName = str_ends_with(strtolower($filename), '.xlsx') ? $filename : "{$filename}.xlsx";

        return response()
            ->download($tmpXlsx, $downloadName, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Builds the .xlsx workbook on disk using streamed XML generation and returns its temp path.
     *
     * @param  list<string>  $headers
     * @param  iterable<list<int|float|string>>  $rows
     */
    public static function writeToTempFile(string $sheetTitle, array $headers, iterable $rows): string
    {
        $tmpXlsx = tempnam(sys_get_temp_dir(), 'xlsx_');
        $tmpSheet = tempnam(sys_get_temp_dir(), 'xlsx_sheet_');
        if ($tmpXlsx === false || $tmpSheet === false) {
            throw new \RuntimeException('Unable to allocate temporary files for XLSX export.');
        }

        try {
            self::streamSheetXmlToFile($tmpSheet, $headers, $rows);

            $zip = new ZipArchive;
            if ($zip->open($tmpXlsx, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Unable to create XLSX zip archive.');
            }

            $safeSheetTitle = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $sheetTitle) ?: 'Report', 0, 31);

            $zip->addFromString('[Content_Types].xml', self::contentTypesXml());
            $zip->addFromString('_rels/.rels', self::relsXml());
            $zip->addFromString('xl/workbook.xml', self::workbookXml($safeSheetTitle));
            $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelsXml());
            $zip->addFromString('xl/styles.xml', self::stylesXml());
            $zip->addFile($tmpSheet, 'xl/worksheets/sheet1.xml');
            $zip->close();
        } finally {
            @unlink($tmpSheet);
        }

        return $tmpXlsx;
    }

    /**
     * Neutralizes spreadsheet formula injection (OWASP: cells starting with =, +, -, @, tab, CR).
     */
    public static function neutralizeFormula(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $firstChar = $value[0];
        if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    private static function xmlEscape(string $value): string
    {
        // Strip illegal XML 1.0 control characters while preserving tabs/newlines and all UTF-8 (Arabic, etc.)
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? $value;

        return htmlspecialchars($cleaned, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function columnLetter(int $index): string
    {
        $letter = '';
        $i = $index;
        while ($i >= 0) {
            $letter = chr(65 + ($i % 26)).$letter;
            $i = intdiv($i, 26) - 1;
        }

        return $letter;
    }

    /**
     * Streams worksheet XML directly to disk in chunks so large exports do not spike PHP memory.
     *
     * @param  list<string>  $headers
     * @param  iterable<list<int|float|string>>  $rows
     */
    private static function streamSheetXmlToFile(string $path, array $headers, iterable $rows): void
    {
        $handle = fopen($path, 'wb');
        if ($handle === false) {
            throw new \RuntimeException('Unable to open temporary worksheet stream.');
        }

        try {
            fwrite($handle, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>');
            fwrite($handle, '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>');

            $rowNum = 1;
            $headerXml = '<row r="1">';
            foreach ($headers as $colIdx => $header) {
                $ref = self::columnLetter($colIdx).'1';
                $safe = self::xmlEscape($header);
                $headerXml .= '<c r="'.$ref.'" t="inlineStr" s="1"><is><t>'.$safe.'</t></is></c>';
            }
            $headerXml .= '</row>';
            fwrite($handle, $headerXml);

            $buffer = '';
            $bufferedRows = 0;

            foreach ($rows as $row) {
                $rowNum++;
                $line = '<row r="'.$rowNum.'">';
                foreach ($row as $colIdx => $val) {
                    $ref = self::columnLetter($colIdx).$rowNum;
                    if (is_int($val) || is_float($val)) {
                        $line .= '<c r="'.$ref.'"><v>'.$val.'</v></c>';
                    } else {
                        $safe = self::xmlEscape((string) $val);
                        $line .= '<c r="'.$ref.'" t="inlineStr"><is><t>'.$safe.'</t></is></c>';
                    }
                }
                $line .= '</row>';
                $buffer .= $line;
                $bufferedRows++;

                if ($bufferedRows >= 250) {
                    fwrite($handle, $buffer);
                    $buffer = '';
                    $bufferedRows = 0;
                }
            }

            if ($buffer !== '') {
                fwrite($handle, $buffer);
            }

            fwrite($handle, '</sheetData></worksheet>');
        } finally {
            fclose($handle);
        }
    }

    private static function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private static function relsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private static function workbookXml(string $sheetTitle): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.self::xmlEscape($sheetTitle).'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private static function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private static function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            .'</styleSheet>';
    }
}
