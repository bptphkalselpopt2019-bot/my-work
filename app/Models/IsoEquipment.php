<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class IsoEquipment extends Model
{
    protected $table = 'iso_equipment';

    public const STATUSES = [
        'aktif' => 'Aktif',
        'kalibrasi' => 'Dalam Kalibrasi',
        'pemeliharaan' => 'Dalam Pemeliharaan',
        'rusak' => 'Rusak',
        'nonaktif' => 'Nonaktif',
    ];

    public const CONDITIONS = [
        'baik' => 'Baik',
        'cukup' => 'Cukup',
        'perlu_perbaikan' => 'Perlu Perbaikan',
        'tidak_layak' => 'Tidak Layak',
    ];

    public const SUITABILITY_STATUSES = [
        'belum_dievaluasi' => 'Belum Dievaluasi',
        'layak' => 'Layak',
        'tidak_layak' => 'Tidak Layak',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'acquired_on' => 'date',
            'last_calibrated_on' => 'date',
            'next_calibration_on' => 'date',
            'last_interim_check_on' => 'date',
            'next_interim_check_on' => 'date',
            'suitability_evaluated_at' => 'datetime',
        ];
    }

    public function responsiblePersonnel(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'responsible_personnel_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(IsoEquipmentHistory::class)->latest('performed_on')->latest('id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(IsoEquipmentAssessment::class)->latest('performed_on')->latest('id');
    }

    public function latestAssessment(): HasOne
    {
        return $this->hasOne(IsoEquipmentAssessment::class)->latestOfMany();
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getConditionLabelAttribute(): ?string
    {
        return $this->condition ? (self::CONDITIONS[$this->condition] ?? $this->condition) : null;
    }

    public function getSuitabilityStatusLabelAttribute(): string
    {
        return self::SUITABILITY_STATUSES[$this->suitability_status] ?? $this->suitability_status;
    }

    public function calibrationDue(): bool
    {
        return $this->next_calibration_on !== null
            && $this->next_calibration_on->lte(today()->addDays(30));
    }
}
