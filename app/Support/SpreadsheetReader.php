<?php

namespace App\Support;

use InvalidArgumentException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Pembaca berkas tabel sederhana: .xlsx dan .csv menjadi daftar baris (array string).
 * Memakai ekstensi zip + SimpleXML bawaan PHP, tanpa library tambahan.
 */
class SpreadsheetReader
{
    public const MAX_ROWS = 2000;

    private const MAX_XML_BYTES = 20 * 1024 * 1024;

    /**
     * @return list<list<string>>
     */
    public static function read(string $path, string $extension): array
    {
        return match (strtolower($extension)) {
            'xlsx' => self::readXlsx($path),
            'csv', 'txt' => self::readCsv($path),
            default => throw new InvalidArgumentException('Format berkas tidak didukung. Gunakan .xlsx atau .csv.'),
        };
    }

    /**
     * @return list<list<string>>
     */
    private static function readCsv(string $path): array
    {
        $content = file_get_contents($path);
        if ($content === false) {
            throw new InvalidArgumentException('Berkas tidak bisa dibaca.');
        }

        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $rows = [];
        while (($cells = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $rows[] = array_map(fn ($v) => trim((string) $v), $cells);
            if (count($rows) > self::MAX_ROWS) {
                break;
            }
        }
        fclose($handle);

        return $rows;
    }

    /**
     * @return list<list<string>>
     */
    private static function readXlsx(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new InvalidArgumentException('Berkas .xlsx rusak atau bukan file Excel yang valid.');
        }

        try {
            $sheetXml = self::firstSheetXml($zip);
            $shared = self::sharedStrings($zip);
        } finally {
            $zip->close();
        }

        $rows = [];
        foreach ($sheetXml->sheetData->row ?? [] as $row) {
            $cells = [];
            $max = -1;
            foreach ($row->c as $cell) {
                $index = self::columnIndex((string) $cell['r']);
                $cells[$index] = self::cellValue($cell, $shared);
                $max = max($max, $index);
            }

            $line = [];
            for ($i = 0; $i <= $max; $i++) {
                $line[] = trim($cells[$i] ?? '');
            }
            $rows[] = $line;

            if (count($rows) > self::MAX_ROWS) {
                break;
            }
        }

        return $rows;
    }

    private static function firstSheetXml(ZipArchive $zip): SimpleXMLElement
    {
        $target = 'xl/worksheets/sheet1.xml';

        $workbook = self::xml($zip, 'xl/workbook.xml');
        $rels = self::xml($zip, 'xl/_rels/workbook.xml.rels');
        if ($workbook && $rels && isset($workbook->sheets->sheet[0])) {
            $rid = (string) $workbook->sheets->sheet[0]->attributes('r', true)['id'];
            foreach ($rels->Relationship as $rel) {
                if ((string) $rel['Id'] === $rid) {
                    $t = ltrim((string) $rel['Target'], '/');
                    $target = str_starts_with($t, 'xl/') ? $t : 'xl/'.$t;
                    break;
                }
            }
        }

        $sheet = self::xml($zip, $target);
        if (! $sheet) {
            throw new InvalidArgumentException('Lembar kerja pertama pada berkas Excel tidak ditemukan.');
        }

        return $sheet;
    }

    /**
     * @return list<string>
     */
    private static function sharedStrings(ZipArchive $zip): array
    {
        $xml = self::xml($zip, 'xl/sharedStrings.xml');
        $out = [];
        foreach ($xml->si ?? [] as $si) {
            $out[] = self::richText($si);
        }

        return $out;
    }

    private static function richText(SimpleXMLElement $node): string
    {
        if (isset($node->t)) {
            return (string) $node->t;
        }

        $text = '';
        foreach ($node->r ?? [] as $run) {
            $text .= (string) $run->t;
        }

        return $text;
    }

    /**
     * @param  list<string>  $shared
     */
    private static function cellValue(SimpleXMLElement $cell, array $shared): string
    {
        $type = (string) $cell['t'];

        if ($type === 'inlineStr') {
            return self::richText($cell->is);
        }

        $raw = (string) $cell->v;

        return match ($type) {
            's' => $shared[(int) $raw] ?? '',
            'b' => $raw === '1' ? 'TRUE' : 'FALSE',
            default => is_numeric($raw) && str_contains($raw, 'E')
                ? number_format((float) $raw, 0, '', '')
                : $raw,
        };
    }

    private static function columnIndex(string $ref): int
    {
        preg_match('/^[A-Z]+/i', $ref, $m);
        $letters = strtoupper($m[0] ?? 'A');
        $n = 0;
        foreach (str_split($letters) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return $n - 1;
    }

    private static function xml(ZipArchive $zip, string $name): ?SimpleXMLElement
    {
        $stat = $zip->statName($name);
        if ($stat === false) {
            return null;
        }
        if ($stat['size'] > self::MAX_XML_BYTES) {
            throw new InvalidArgumentException('Isi berkas Excel terlalu besar.');
        }

        $content = $zip->getFromName($name);
        if ($content === false) {
            return null;
        }

        $xml = simplexml_load_string($content, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOBLANKS);

        return $xml === false ? null : $xml;
    }
}
