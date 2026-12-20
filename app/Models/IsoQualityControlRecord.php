<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IsoQualityControlRecord extends Model
{
    public const CONFORMITY_STATUSES = [
        'sesuai' => 'Sesuai',
        'tidak_sesuai' => 'Tidak Sesuai',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'performed_on' => 'date',
            'evaluated_at' => 'datetime',
            'z_score' => 'decimal:4',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(IsoQualityControlPlan::class, 'iso_quality_control_plan_id');
    }

    public function testRecord(): BelongsTo
    {
        return $this->belongsTo(IsoTestRecord::class, 'iso_test_record_id');
    }

    public function analyst(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'analyst_personnel_id');
    }

    public function comparisonAnalyst(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'comparison_analyst_personnel_id');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(IsoQualityControlEvent::class)->latest('created_at')->latest('id');
    }

    public function getConformityStatusLabelAttribute(): string
    {
        return self::CONFORMITY_STATUSES[$this->conformity_status] ?? $this->conformity_status;
    }
}
