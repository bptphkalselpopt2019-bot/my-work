<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IsoEquipmentAssessment extends Model
{
    public const TYPES = [
        'kalibrasi' => 'Kalibrasi',
        'pengecekan_antara' => 'Pengecekan Antara',
    ];

    public const EVALUATIONS = [
        'layak' => 'Layak',
        'tidak_layak' => 'Tidak Layak',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'performed_on' => 'date',
            'next_due_on' => 'date',
            'evaluated_at' => 'datetime',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(IsoEquipment::class, 'iso_equipment_id');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function getEvaluationLabelAttribute(): string
    {
        return self::EVALUATIONS[$this->evaluation] ?? $this->evaluation;
    }
}
