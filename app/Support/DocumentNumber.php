<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DocumentNumber
{
    /**
     * Generate a sequential, human readable document number.
     * Example: PGD/2026/XI/0007
     */
    public static function make(string $prefix, Model $model, ?string $column = 'number', ?string $dateColumn = 'date'): string
    {
        $now = now();
        $roman = self::romanMonth((int) $now->month);
        $year = $now->year;

        $base = sprintf('%s/%s/%s/', $prefix, $year, $roman);
        $last = $model->newQuery()
            ->where($column, 'like', $base.'%')
            ->orderByDesc('id')
            ->value($column);

        $sequence = 1;

        if ($last) {
            $sequence = (int) Str::afterLast((string) $last, '/') + 1;
        }

        return $base.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    public static function romanMonth(int $month): string
    {
        return [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ][$month] ?? (string) $month;
    }
}
