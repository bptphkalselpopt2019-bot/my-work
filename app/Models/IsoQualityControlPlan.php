<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IsoQualityControlPlan extends Model
{
    public const CONTROL_TYPES = [
        'pemeriksaan_internal' => 'Pemeriksaan Internal',
        'pengujian_ulang' => 'Pengujian Ulang',
        'perbandingan_analis' => 'Perbandingan Antar Analis',
        'uji_profisiensi' => 'Uji Banding / Profisiensi',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function method(): BelongsTo
    {
        return $this->belongsTo(IsoTestMethod::class, 'iso_test_method_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(IsoQualityControlRecord::class)->latest('performed_on')->latest('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getControlTypeLabelAttribute(): string
    {
        return self::CONTROL_TYPES[$this->control_type] ?? $this->control_type;
    }
}
