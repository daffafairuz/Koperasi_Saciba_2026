<?php

namespace App\Services\Import;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SpreadsheetReaderService
{
    public function loadSpreadsheet(string $filePath, ?string $extensionHint = null): Spreadsheet
    {
        $ext = strtolower($extensionHint ?? pathinfo($filePath, PATHINFO_EXTENSION));

        if ($ext === 'csv' || $ext === 'txt') {
            $reader = new Csv;
            $reader->setInputEncoding('UTF-8');
            $reader->setDelimiter($this->detectCsvDelimiter($filePath));
            $reader->setEnclosure('"');
            $reader->setSheetIndex(0);

            return $reader->load($filePath);
        }

        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);

        return $reader->load($filePath);
    }

    public function detectCsvDelimiter(string $filePath): string
    {
        $handle = @fopen($filePath, 'rb');
        if ($handle === false) {
            return ',';
        }

        $firstLine = (string) fgets($handle);
        fclose($handle);

        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine) ?? $firstLine;

        $candidates = [
            ';' => substr_count($firstLine, ';'),
            ',' => substr_count($firstLine, ','),
            "\t" => substr_count($firstLine, "\t"),
        ];

        arsort($candidates);
        $best = array_key_first($candidates);

        return ($candidates[$best] ?? 0) > 0 ? $best : ',';
    }

    /**
     * @param  array<string, string>  $columnMap
     * @param  array<string, list<string>>  $headerAliases
     * @return list<array{row: int, data: array<string, mixed>}>
     */
    public function extractRows(
        Worksheet $sheet,
        array $columnMap,
        array $headerAliases = [],
        int $headerRow = 1,
        int $startRow = 2,
    ): array {
        $highestRow = $sheet->getHighestDataRow();
        $highestColIndex = Coordinate::columnIndexFromString(
            $sheet->getHighestDataColumn($headerRow) ?: 'A',
        );

        $resolvedColumns = $columnMap;
        if ($headerAliases !== []) {
            $headerLookup = [];
            for ($col = 1; $col <= max($highestColIndex, count($columnMap)); $col++) {
                $letter = Coordinate::stringFromColumnIndex($col);
                $norm = $this->normalizeHeader($this->readStringCell($sheet, $letter, $headerRow));
                if ($norm !== '') {
                    $headerLookup[$norm] = $letter;
                }
            }

            $matchedAny = false;
            $aliasResolved = [];
            foreach ($headerAliases as $field => $aliases) {
                $aliasResolved[$field] = null;
                foreach ($aliases as $alias) {
                    $normAlias = $this->normalizeHeader($alias);
                    if (isset($headerLookup[$normAlias])) {
                        $aliasResolved[$field] = $headerLookup[$normAlias];
                        $matchedAny = true;
                        break;
                    }
                }
            }

            // Jika baris header dikenali, gunakan pemetaan berbasis nama header agar kolom yang absen tidak mengambil kolom lain.
            if ($matchedAny) {
                $resolvedColumns = $aliasResolved;
            }
        }

        $rows = [];

        for ($row = $startRow; $row <= $highestRow; $row++) {
            $data = [];
            $hasAnyValue = false;

            foreach ($resolvedColumns as $field => $letter) {
                if ($letter === null) {
                    $data[$field] = null;

                    continue;
                }

                $cellValue = $sheet->getCell($letter.$row)->getValue();
                if (is_string($cellValue) && str_starts_with($cellValue, '=')) {
                    $cellValue = $sheet->getCell($letter.$row)->getCalculatedValue();
                }

                $data[$field] = $cellValue;

                if ($cellValue !== null && trim((string) $cellValue) !== '') {
                    $hasAnyValue = true;
                }
            }

            if (! $hasAnyValue) {
                continue;
            }

            $rows[] = [
                'row' => $row,
                'data' => $data,
            ];
        }

        return $rows;
    }

    public function normalizeHeader(string $header): string
    {
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;
        $header = strtolower(trim($header));
        $header = preg_replace('/[^a-z0-9]+/', '_', $header) ?? $header;

        return trim($header, '_');
    }

    public function readStringCell(Worksheet $sheet, string $column, int $row): string
    {
        $cell = $sheet->getCell($column.$row);
        $value = $cell->getValue();
        if (is_string($value) && str_starts_with($value, '=')) {
            $value = $cell->getCalculatedValue();
        }

        return $this->cleanString($value);
    }

    public function cleanString(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $str = trim((string) $value);

        return preg_replace('/^\xEF\xBB\xBF/', '', $str) ?? $str;
    }

    public function parseNumericValue(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $cleaned = preg_replace('/[^0-9,.\-]/', '', (string) $value) ?? '';
        if ($cleaned === '' || $cleaned === '-') {
            return 0.0;
        }

        if (str_contains($cleaned, ',') && str_contains($cleaned, '.')) {
            if (strrpos($cleaned, ',') > strrpos($cleaned, '.')) {
                $cleaned = str_replace('.', '', $cleaned);
                $cleaned = str_replace(',', '.', $cleaned);
            } else {
                $cleaned = str_replace(',', '', $cleaned);
            }
        } elseif (str_contains($cleaned, ',')) {
            $parts = explode(',', $cleaned);
            if (count($parts) === 2 && strlen($parts[1]) <= 2) {
                $cleaned = str_replace(',', '.', $cleaned);
            } else {
                $cleaned = str_replace(',', '', $cleaned);
            }
        } elseif (substr_count($cleaned, '.') > 1) {
            $cleaned = str_replace('.', '', $cleaned);
        } elseif (preg_match('/^\-?\d{1,3}\.\d{3}$/', $cleaned) === 1) {
            $cleaned = str_replace('.', '', $cleaned);
        }

        return is_numeric($cleaned) ? (float) $cleaned : 0.0;
    }

    public function parseDateValue(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value) && (float) $value > 20000) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value));
            } catch (\Throwable) {
                return null;
            }
        }

        $str = $this->cleanString($value);
        if ($str === '') {
            return null;
        }

        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $str, $m) === 1) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];

            if (checkdate($month, $day, $year)) {
                return Carbon::createFromDate($year, $month, $day)->startOfDay();
            }

            return null;
        }

        try {
            return Carbon::parse($str)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    public function normalizePhoneNumber(string $noHp): string
    {
        $digits = preg_replace('/\D+/', '', $noHp) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '620')) {
            return substr($digits, 2);
        }

        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        if (str_starts_with($digits, '8')) {
            return '0'.$digits;
        }

        return $digits;
    }

    public function parseBooleanValue(mixed $value, bool $default = true): bool
    {
        $raw = strtoupper($this->cleanString($value));
        if ($raw === '') {
            return $default;
        }

        if (in_array($raw, ['0', 'TIDAK', 'NO', 'FALSE', 'N', 'T'], true)) {
            return false;
        }

        if (in_array($raw, ['1', 'YA', 'YES', 'TRUE', 'Y'], true)) {
            return true;
        }

        return $default;
    }

    /**
     * @param  list<string>  $candidates
     */
    public function findSheet(Spreadsheet $spreadsheet, array $candidates): ?Worksheet
    {
        foreach ($candidates as $name) {
            $sheet = $spreadsheet->getSheetByName($name);
            if ($sheet !== null) {
                return $sheet;
            }
        }

        return null;
    }
}
