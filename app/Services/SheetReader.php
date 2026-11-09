<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Reads the first sheet of a CSV or Excel (.xlsx) file into rows of text (first row = headers).
 * No external library: .xlsx is a zip of XML files.
 */
final class SheetReader
{
    public const MAX_ROWS = 20000;

    /** @return array{headers: string[], rows: string[][]} */
    public static function read(string $path, string $originalName): array
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $rows = match ($ext) {
            'csv', 'txt' => self::csv($path),
            'xlsx' => self::xlsx($path),
            default => throw new \RuntimeException('Upload a CSV or Excel (.xlsx) file.'),
        };
        // Drop empty rows; the first non-empty row is the header row.
        $rows = array_values(array_filter($rows, static fn (array $r): bool => implode('', array_map('trim', $r)) !== ''));
        if (!$rows) {
            throw new \RuntimeException('The file has no rows.');
        }
        $headers = array_map(static fn ($h): string => trim((string) $h), array_shift($rows));
        $width = count($headers);
        $rows = array_map(static fn (array $r): array => array_slice(array_pad(array_map(static fn ($v): string => trim((string) $v), $r), $width, ''), 0, $width), $rows);
        if (count($rows) > self::MAX_ROWS) {
            throw new \RuntimeException('The file has more than ' . self::MAX_ROWS . ' rows. Split it into smaller files.');
        }
        return ['headers' => $headers, 'rows' => $rows];
    }

    private static function csv(string $path): array
    {
        $text = (string) file_get_contents($path);
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text; // UTF-8 BOM
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1256');
        }
        $first = strtok($text, "\n") ?: '';
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : (substr_count($first, "\t") > substr_count($first, ',') ? "\t" : ',');
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $text);
        rewind($fh);
        $rows = [];
        while (($r = fgetcsv($fh, 0, $delimiter, '"', '\\')) !== false) {
            $rows[] = $r;
        }
        fclose($fh);
        return $rows;
    }

    private static function xlsx(string $path): array
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('Excel files need the PHP zip extension; save the file as CSV instead.');
        }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('The Excel file could not be opened.');
        }
        $shared = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $sx = simplexml_load_string($xml);
            foreach ($sx->si as $si) {
                $text = '';
                if (isset($si->t)) {
                    $text = (string) $si->t;
                }
                foreach ($si->r as $run) {
                    $text .= (string) $run->t;
                }
                $shared[] = $text;
            }
        }
        // First worksheet listed in the workbook.
        $sheetPath = 'xl/worksheets/sheet1.xml';
        if (($wb = $zip->getFromName('xl/_rels/workbook.xml.rels')) !== false && ($book = $zip->getFromName('xl/workbook.xml')) !== false) {
            $b = simplexml_load_string($book);
            $b->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $first = $b->xpath('//m:sheets/m:sheet')[0] ?? null;
            if ($first) {
                $rid = (string) $first->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                $rels = simplexml_load_string($wb);
                foreach ($rels->Relationship as $rel) {
                    if ((string) $rel['Id'] === $rid) {
                        $target = ltrim((string) $rel['Target'], '/');
                        $sheetPath = str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                    }
                }
            }
        }
        $xml = $zip->getFromName($sheetPath);
        $zip->close();
        if ($xml === false) {
            throw new \RuntimeException('No worksheet found in the Excel file.');
        }
        $sheet = simplexml_load_string($xml);
        $rows = [];
        foreach ($sheet->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                $col = self::colIndex(preg_replace('/\d+/', '', $ref) ?: 'A');
                $type = (string) $c['t'];
                if ($type === 's') {
                    $v = $shared[(int) $c->v] ?? '';
                } elseif ($type === 'inlineStr') {
                    $v = (string) $c->is->t;
                } else {
                    $v = (string) $c->v;
                }
                $cells[$col] = $v;
            }
            if ($cells) {
                $max = max(array_keys($cells));
                $line = array_fill(0, $max + 1, '');
                foreach ($cells as $i => $v) {
                    $line[$i] = $v;
                }
                $rows[] = $line;
            }
        }
        return $rows;
    }

    private static function colIndex(string $letters): int
    {
        $n = 0;
        foreach (str_split(strtoupper($letters)) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }
        return $n - 1;
    }
}
