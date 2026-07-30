<?php

namespace App\Support;

use Illuminate\Support\Facades\Response;

class CsvExporter
{
    public static function stream(iterable $rows, array $headersRow, string $filename, string $delimiter = ',')
    {
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $safe = static function ($v) {
            $s = (string) $v;
            if ($s === '') return $s;
            if (preg_match('/^[=+\-@]/', $s)) $s = "'".$s;
            return "'".$s;
        };

        return Response::stream(function () use ($rows, $headersRow, $delimiter, $safe) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
            fputcsv($out, $headersRow, $delimiter);

            foreach ($rows as $r) {
                fputcsv($out, $r($safe), $delimiter); // ver uso abajo
            }
            fclose($out);
        }, 200, $headers);
    }
}