<?php

declare(strict_types=1);

namespace App\Modules\Examinations\Services;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Lightweight, dependency-free CSV & XLSX reader for seat and score imports.
 */
final class ExamSpreadsheetReader
{
    /**
     * Reads an uploaded CSV or XLSX file into a list of associative rows keyed by lowercased snake_case headers.
     *
     * @return list<array<string, string>>
     */
    public function read(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        if ($path === false || ! is_file($path)) {
            throw new RuntimeException('Uploaded spreadsheet file cannot be read.');
        }

        if ($ext === 'xlsx') {
            $rawRows = $this->readXlsxRows($path);
        } else {
            $rawRows = $this->readCsvRows($path);
        }

        if ($rawRows === []) {
            return [];
        }

        $headerRow = array_shift($rawRows);
        $headers = array_map(static function (string $h): string {
            $clean = preg_replace('/^\xEF\xBB\xBF/', '', trim($h)) ?? trim($h);
            $clean = strtolower(preg_replace('/[\s\-]+/', '_', $clean) ?? $clean);

            return $clean;
        }, $headerRow);

        $result = [];
        foreach ($rawRows as $cells) {
            $row = [];
            $hasContent = false;
            foreach ($headers as $idx => $key) {
                if ($key === '') {
                    continue;
                }
                $val = trim($cells[$idx] ?? '');
                if ($val !== '') {
                    $hasContent = true;
                }
                $row[$key] = $val;
            }
            if ($hasContent) {
                $result[] = $row;
            }
        }

        return $result;
    }

    /**
     * @return list<list<string>>
     */
    private function readCsvRows(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Unable to open CSV file.');
        }

        $rows = [];
        try {
            while (($data = fgetcsv($handle)) !== false) {
                $rows[] = array_map(static fn (?string $cell): string => (string) ($cell ?? ''), $data);
            }
        } finally {
            fclose($handle);
        }

        return $rows;
    }

    /**
     * @return list<list<string>>
     */
    private function readXlsxRows(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Unable to open XLSX archive.');
        }

        try {
            $sharedStrings = [];
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            if (is_string($sharedXml)) {
                $ss = simplexml_load_string($sharedXml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
                if ($ss instanceof SimpleXMLElement) {
                    foreach ($ss->si as $si) {
                        $text = '';
                        if (isset($si->t)) {
                            $text = (string) $si->t;
                        } elseif (isset($si->r)) {
                            foreach ($si->r as $run) {
                                $text .= (string) $run->t;
                            }
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }

            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if (! is_string($sheetXml)) {
                throw new RuntimeException('XLSX workbook does not contain xl/worksheets/sheet1.xml.');
            }

            $sheet = simplexml_load_string($sheetXml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            if (! $sheet instanceof SimpleXMLElement || ! isset($sheet->sheetData)) {
                return [];
            }

            $rows = [];
            foreach ($sheet->sheetData->row as $rowNode) {
                $rowCells = [];
                $colCursor = 0;

                foreach ($rowNode->c as $cell) {
                    $attrs = $cell->attributes();
                    $ref = $attrs !== null && isset($attrs['r']) ? (string) $attrs['r'] : '';
                    $type = $attrs !== null && isset($attrs['t']) ? (string) $attrs['t'] : '';

                    if ($ref !== '' && preg_match('/^([A-Z]+)/', $ref, $m) === 1) {
                        $colIdx = $this->columnLettersToIndex($m[1]);
                        while ($colCursor < $colIdx) {
                            $rowCells[] = '';
                            $colCursor++;
                        }
                    }

                    $value = '';
                    if ($type === 's') {
                        $idx = (int) $cell->v;
                        $value = $sharedStrings[$idx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $value = isset($cell->is->t) ? (string) $cell->is->t : '';
                    } else {
                        $value = isset($cell->v) ? (string) $cell->v : '';
                    }

                    $rowCells[] = $value;
                    $colCursor++;
                }

                $rows[] = $rowCells;
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    private function columnLettersToIndex(string $letters): int
    {
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return $index - 1;
    }
}
