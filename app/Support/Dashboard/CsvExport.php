<?php

namespace App\Support\Dashboard;

use Symfony\Component\HttpFoundation\Response;

/** Port of utils/exportCsv.js: CRLF lines, quoting only when a cell has ", comma or newline, and a BOM for Excel. */
class CsvExport
{
    /**
     * @param  list<string>  $labels
     * @param  iterable<list<mixed>>  $rows
     */
    public static function download(string $filename, array $labels, iterable $rows): Response
    {
        $lines = [implode(',', array_map([self::class, 'cell'], $labels))];
        foreach ($rows as $row) {
            $lines[] = implode(',', array_map([self::class, 'cell'], $row));
        }

        return response("\u{FEFF}".implode("\r\n", $lines), 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public static function cell(mixed $value): string
    {
        $text = match (true) {
            $value === null => '',
            is_bool($value) => $value ? 'true' : 'false',
            default => (string) $value,
        };

        return preg_match('/[",\n]/', $text) === 1 ? '"'.str_replace('"', '""', $text).'"' : $text;
    }
}
