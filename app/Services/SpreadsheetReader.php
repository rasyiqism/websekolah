<?php

namespace App\Services;

use Carbon\Carbon;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class SpreadsheetReader
{
    /**
     * Baca file .xlsx, .csv, atau .txt menjadi array baris asosiatif menggunakan baris header otomatis.
     *
     * @param  array<int, string>  $expectedHeaderTokens
     * @return array<int, array<string, string>>
     */
    public static function readAssociative(string $path, string $extension, array $expectedHeaderTokens = ['nama', 'nisn', 'nip', 'nuptk']): array
    {
        $ext = strtolower($extension);
        $rawRows = $ext === 'xlsx' ? self::readXlsxRows($path) : self::readCsvRows($path);

        if ($rawRows === []) {
            return [];
        }

        $headerIndex = self::detectHeaderRowIndex($rawRows, $expectedHeaderTokens);
        $headers = array_map([self::class, 'normalizeHeader'], $rawRows[$headerIndex]);

        $records = [];
        $total = count($rawRows);

        for ($i = $headerIndex + 1; $i < $total; $i++) {
            $row = $rawRows[$i];
            $assoc = [];
            $hasValue = false;

            foreach ($headers as $colIdx => $key) {
                if ($key === '') {
                    continue;
                }

                $val = trim((string) ($row[$colIdx] ?? ''));
                if ($val !== '') {
                    $hasValue = true;
                }
                $assoc[$key] = $val;
            }

            if ($hasValue) {
                $records[] = $assoc;
            }
        }

        return $records;
    }

    /**
     * Normalisasi tanggal dari format Indonesia/ISO atau Excel serial date menjadi Y-m-d.
     */
    public static function normalizeDate(?string $value, string $fallback = '2010-01-01'): string
    {
        $val = trim((string) $value);
        if ($val === '' || $val === '-') {
            return $fallback;
        }

        if (is_numeric($val)) {
            $serial = (int) floor((float) $val);
            if ($serial > 1000 && $serial < 100000) {
                return Carbon::create(1899, 12, 30)->addDays($serial)->format('Y-m-d');
            }
        }

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d', 'd M Y'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $val);
                if ($parsed !== false) {
                    return $parsed->format('Y-m-d');
                }
            } catch (\Throwable) {
                // Coba format berikutnya.
            }
        }

        try {
            return Carbon::parse($val)->format('Y-m-d');
        } catch (\Throwable) {
            return $fallback;
        }
    }

    /**
     * Ambil nilai pertama yang tidak kosong dari daftar alias header.
     *
     * @param  array<string, string>  $row
     * @param  array<int, string>  $aliases
     */
    public static function pick(array $row, array $aliases, ?string $default = null): ?string
    {
        foreach ($aliases as $alias) {
            $key = self::normalizeHeader($alias);
            if (isset($row[$key]) && trim($row[$key]) !== '' && trim($row[$key]) !== '-') {
                return trim($row[$key]);
            }
        }

        return $default;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function readCsvRows(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException('Gagal membaca file CSV.');
        }

        $sample = '';
        for ($i = 0; $i < 5 && ! feof($handle); $i++) {
            $sample .= fgets($handle) ?: '';
        }
        rewind($handle);

        $delimiter = substr_count($sample, ';') > substr_count($sample, ',') ? ';' : ',';
        $rows = [];

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($rows === [] && isset($row[0])) {
                $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]) ?? (string) $row[0];
            }
            $rows[] = array_map(static fn ($cell) => trim((string) $cell), $row);
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function readXlsxRows(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia untuk membaca file .xlsx. Gunakan format .csv.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File .xlsx tidak valid atau rusak.');
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sst = @simplexml_load_string($sharedXml);
            if ($sst instanceof SimpleXMLElement) {
                foreach ($sst->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $parts = [];
                        foreach ($si->r as $run) {
                            $parts[] = (string) ($run->t ?? '');
                        }
                        $sharedStrings[] = implode('', $parts);
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException('Worksheet utama tidak ditemukan di dalam file .xlsx.');
        }

        $sheet = @simplexml_load_string($sheetXml);
        if (! $sheet instanceof SimpleXMLElement || ! isset($sheet->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($sheet->sheetData->row as $xmlRow) {
            $cells = [];
            $maxCol = 0;

            foreach ($xmlRow->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colIdx = $ref !== '' ? self::columnLettersToIndex($ref) : count($cells);
                $maxCol = max($maxCol, $colIdx);

                $type = (string) ($cell['t'] ?? '');
                $val = '';

                if ($type === 's') {
                    $idx = (int) ($cell->v ?? 0);
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($cell->is->t ?? '');
                } else {
                    $val = (string) ($cell->v ?? '');
                }

                $cells[$colIdx] = trim($val);
            }

            if ($cells !== []) {
                $row = [];
                for ($c = 0; $c <= $maxCol; $c++) {
                    $row[] = $cells[$c] ?? '';
                }
                $rows[] = $row;
            }
        }

        return $rows;
    }

    private static function columnLettersToIndex(string $cellRef): int
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper($cellRef)) ?? 'A';
        $index = 0;

        for ($i = 0, $len = strlen($letters); $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @param  array<int, string>  $expectedTokens
     */
    private static function detectHeaderRowIndex(array $rows, array $expectedTokens): int
    {
        $limit = min(10, count($rows));

        for ($i = 0; $i < $limit; $i++) {
            $normalized = array_map([self::class, 'normalizeHeader'], $rows[$i]);
            $matches = count(array_intersect($expectedTokens, $normalized));
            if ($matches >= 2) {
                return $i;
            }
        }

        return 0;
    }

    private static function normalizeHeader(string $header): string
    {
        $clean = strtolower(trim($header));
        $clean = preg_replace('/[^a-z0-9]+/', '_', $clean) ?? $clean;

        return trim($clean, '_');
    }
}
