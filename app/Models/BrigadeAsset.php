<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BrigadeAsset extends Model
{
    public const CONDITIONS = [
        'baik' => 'Baik',
        'cukup' => 'Cukup',
        'perlu_perbaikan' => 'Perlu Perbaikan',
        'rusak' => 'Rusak',
        'tidak_layak' => 'Tidak Layak',
    ];

    public const USAGE_STATUSES = [
        'tersedia' => 'Tersedia',
        'pemeliharaan' => 'Dalam Pemeliharaan',
        'nonaktif' => 'Nonaktif',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'damaged_quantity' => 'integer',
            'acquired_year' => 'integer',
            'attachments' => 'array',
            'maintenance_interval_months' => 'integer',
            'tracks_units' => 'boolean',
        ];
    }

    public function loans(): HasMany
    {
        return $this->hasMany(BrigadeAssetLoan::class)->latest('borrowed_on')->latest('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(BrigadeAssetEvent::class)->latest('performed_on')->latest('id');
    }

    public function openLoans(): HasMany
    {
        return $this->hasMany(BrigadeAssetLoan::class)
            ->whereIn('status', ['dipinjam', 'sebagian_dikembalikan']);
    }

    public function units(): HasMany
    {
        return $this->hasMany(BrigadeAssetUnit::class, 'brigade_asset_id')->orderBy('unit_code');
    }

    public function kabupaten(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'kabupaten_id');
    }

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'kecamatan_id');
    }

    public function desa(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'desa_id');
    }

    public function availableQuantity(): int
    {
        if ($this->tracks_units) {
            return (int) $this->units()->where('status', 'tersedia')->count();
        }

        $borrowed = $this->openLoans()->sum('quantity') - $this->openLoans()->sum('returned_quantity');

        return max(0, $this->quantity - $this->damaged_quantity - $borrowed);
    }
}
