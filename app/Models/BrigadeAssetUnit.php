<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BrigadeAssetUnit extends Model
{
    public const STATUSES = [
        'tersedia' => 'Tersedia',
        'dipinjam' => 'Dipinjam',
        'rusak' => 'Rusak',
        'pemeliharaan' => 'Dalam Pemeliharaan',
        'nonaktif' => 'Nonaktif',
    ];

    protected $guarded = [];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(BrigadeAsset::class, 'brigade_asset_id');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(BrigadeAssetLoan::class, 'brigade_asset_unit_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(BrigadeAssetEvent::class, 'brigade_asset_unit_id');
    }
}
