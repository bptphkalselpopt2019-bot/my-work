<?php

namespace App\Support;

class CsvExport
{
    /**
     * Netralisasi nilai yang bisa dibaca spreadsheet sebagai rumus.
     * Angka tetap dibiarkan sebagai angka agar perhitungan tidak berubah.
     */
    public static function sanitizeCell(mixed $value): string
    {
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        $text = is_string($value) ? $value : '';

        return preg_match('/^[=+\-@\t\r]/', $text) ? "'".$text : $text;
    }
}
