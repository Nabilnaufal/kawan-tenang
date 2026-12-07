<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

final class Csv
{
    /**
     * Stream rows as a UTF-8 CSV that opens cleanly in Excel.
     *
     * Cells starting with = + - @ are prefixed with an apostrophe so a
     * spreadsheet app cannot execute them as formulas.
     */
    public static function download(string $filename, array $headings, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows) {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_map(self::safe(...), $headings));

            foreach ($rows as $row) {
                fputcsv($handle, array_map(self::safe(...), $row));
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private static function safe(mixed $value): string
    {
        $text = (string) ($value ?? '');

        return preg_match('/^[=+\-@]/', $text) === 1 ? "'".$text : $text;
    }
}
