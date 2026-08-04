<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Lightweight CSV / JSON export helpers. The single dependency-free way to
 * turn a set of associative rows into a downloadable payload.
 */
final class Exporter
{
    /**
     * Serialize an array of associative rows into a CSV string.
     *
     * @param array<array<string, mixed>> $rows
     * @param list<string>                $columns Column order; defaults to
     *                                            the keys of the first row.
     */
    public static function csv(array $rows, array $columns = []): string
    {
        if ($columns === []) {
            $columns = array_keys($rows[0] ?? []);
        }

        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return '';
        }

        fputcsv($handle, $columns);

        foreach ($rows as $row) {
            $line = [];
            foreach ($columns as $column) {
                $line[] = is_scalar($row[$column] ?? null) ? (string) $row[$column] : '';
            }
            fputcsv($handle, $line);
        }

        rewind($handle);
        $content = (string) stream_get_contents($handle);
        fclose($handle);

        return $content;
    }

    /**
     * Serialize an array into a pretty-printed JSON string.
     */
    public static function json(array $rows, bool $pretty = true): string
    {
        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
        if ($pretty) {
            $flags |= JSON_PRETTY_PRINT;
        }

        return (string) json_encode($rows, $flags);
    }
}
