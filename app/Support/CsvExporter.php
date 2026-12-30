<?php

namespace App\Support;

use Illuminate\Support\Facades\Response;

class CsvExporter
{
    /**
     * Sanitiza una celda contra CSV / Spreadsheet Formula Injection (OWASP).
     * Prefija una comilla simple (') si el valor comienza con =, +, -, @, \t o \r.
     */
    public static function sanitizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $str = (string) $value;
        if ($str === '') {
            return '';
        }

        if (preg_match('/^[=+\-@\t\r]/', $str) === 1) {
            return "'" . $str;
        }

        return $str;
    }

    public static function stream(iterable $rows, array $headersRow, string $filename, string $delimiter = ',')
    {
        $cleanFilename = preg_replace('/[^A-Za-z0-9._\-]/', '_', $filename) ?: 'export.csv';

        $headers = [
            'Content-Type'           => 'text/csv; charset=UTF-8',
            'Content-Disposition'    => 'attachment; filename="' . $cleanFilename . '"',
            'X-Content-Type-Options' => 'nosniff',
        ];

        $safe = static fn (mixed $v): string => self::sanitizeCell($v);

        return Response::stream(function () use ($rows, $headersRow, $delimiter, $safe) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8

            fputcsv($out, array_map([self::class, 'sanitizeCell'], $headersRow), $delimiter);

            foreach ($rows as $r) {
                $rawRow = is_callable($r) ? $r($safe) : (array) $r;
                $sanitizedRow = array_map([self::class, 'sanitizeCell'], $rawRow);
                fputcsv($out, $sanitizedRow, $delimiter);
            }

            fclose($out);
        }, 200, $headers);
    }
}
