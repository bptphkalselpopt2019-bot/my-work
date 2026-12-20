<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Master satuan pengukuran. Tidak menggantikan kolom teks `unit` pada
 * tabel transaksi; master ini hanya menyediakan daftar resmi untuk form dan
 * validasi, sehingga data lama tetap dapat dibaca apa adanya.
 */
class MeasurementUnit extends Model
{
    public const DIMENSION_VOLUME = 'volume';

    public const DIMENSION_MASSA = 'massa';

    public const DIMENSION_PANJANG = 'panjang';

    public const DIMENSION_LUAS = 'luas';

    public const DIMENSION_JUMLAH = 'jumlah';

    public const DIMENSION_WAKTU = 'waktu';

    public const DIMENSION_LAINNYA = 'lainnya';

    public const DIMENSIONS = [
        self::DIMENSION_VOLUME => 'Volume',
        self::DIMENSION_MASSA => 'Massa',
        self::DIMENSION_PANJANG => 'Panjang',
        self::DIMENSION_LUAS => 'Luas',
        self::DIMENSION_JUMLAH => 'Jumlah',
        self::DIMENSION_WAKTU => 'Waktu',
        self::DIMENSION_LAINNYA => 'Lainnya',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Resolve a raw transaction unit to a canonical master row.
     *
     * Only exact canonical codes/names/symbols and the explicit alias table
     * below are accepted. Unknown text stays as-is and never creates a new
     * master row, so historical strings remain authoritative.
     */
    public static function resolve(string $value): ?self
    {
        $key = mb_strtolower(trim($value));

        if ($key === '') {
            return null;
        }

        // Alias values are canonical uppercase codes; compare them in lower
        // case so `Liter` and `L` both resolve to the same master row.
        $key = mb_strtolower(self::ALIASES[$key] ?? $key);

        return static::query()
            ->whereRaw('LOWER(code) = ?', [$key])
            ->orWhereRaw('LOWER(name) = ?', [$key])
            ->orWhereRaw('LOWER(symbol) = ?', [$key])
            ->first();
    }

    /** @return array<string, string> */
    public static function legacyDimension(string $unit): string
    {
        return match (mb_strtolower(trim($unit))) {
            'l', 'liter', 'ml', 'mililiter', 'cc' => self::DIMENSION_VOLUME,
            'kg', 'kilogram', 'g', 'gram', 'mg', 'miligram' => self::DIMENSION_MASSA,
            'm', 'meter', 'cm', 'sentimeter' => self::DIMENSION_PANJANG,
            'ha', 'hektar', 'm²', 'm2', 'meter persegi' => self::DIMENSION_LUAS,
            'pcs', 'botol', 'sak', 'set', 'unit', 'tablet', 'kapsul' => self::DIMENSION_JUMLAH,
            'jam', 'hari', 'minggu', 'bulan' => self::DIMENSION_WAKTU,
            default => self::DIMENSION_LAINNYA,
        };
    }

    /** @var array<string, string> */
    private const ALIASES = [
        'liter' => 'L',
        'l' => 'L',
        'mililiter' => 'ML',
        'milliliter' => 'ML',
        'ml' => 'ML',
        'kilogram' => 'KG',
        'kg' => 'KG',
        'gram' => 'G',
        'g' => 'G',
        'meter' => 'M',
        'm' => 'M',
        'hektar' => 'HA',
        'ha' => 'HA',
        'm²' => 'M2',
        'm2' => 'M2',
        'm^2' => 'M2',
        'meter persegi' => 'M2',
        'cfu/g' => 'CFU_G',
        'pcs' => 'PCS',
        'botol' => 'BTL',
        'sak' => 'SAK',
    ];
}
