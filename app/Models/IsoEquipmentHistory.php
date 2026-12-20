<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IsoEquipmentHistory extends Model
{
    public const TYPES = [
        'kalibrasi' => 'Kalibrasi',
        'pemeliharaan' => 'Pemeliharaan',
        'perbaikan' => 'Perbaikan',
        'penggunaan' => 'Penggunaan',
        'mutasi' => 'Mutasi / Perpindahan',
        'verifikasi' => 'Verifikasi',
        'lainnya' => 'Lainnya',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'performed_on' => 'date',
            'next_due_on' => 'date',
            'duration_minutes' => 'integer',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(IsoEquipment::class, 'iso_equipment_id');
    }

    public function performedByPersonnel(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'performed_by_personnel_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function getPerformedByNameAttribute(): ?string
    {
        return $this->performedByPersonnel?->name ?? $this->attributes['performed_by_name'] ?? null;
    }
}
