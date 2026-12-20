<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $iso_sample_id
 * @property int $iso_test_method_id
 * @property int|null $analyst_personnel_id
 * @property Carbon|null $tested_on
 * @property string $status
 * @property string|null $technical_notes
 * @property int|null $verified_by_personnel_id
 * @property Carbon|null $verified_at
 * @property string|null $verification_notes
 * @property int|null $approved_by_personnel_id
 * @property Carbon|null $approved_at
 * @property string|null $approval_notes
 * @property-read IsoSample $sample
 * @property-read IsoTestMethod $method
 */
class IsoTestRecord extends Model
{
    public const STATUS_PENDING = 'belum_dikerjakan';

    public const STATUS_RECORDED = 'tercatat';

    public const STATUS_VERIFIED = 'terverifikasi';

    public const STATUS_APPROVED = 'disetujui';

    public const STATUS_REVISION = 'perlu_perbaikan';

    public const STATUSES = [
        self::STATUS_PENDING => 'Belum Dikerjakan',
        self::STATUS_RECORDED => 'Menunggu Verifikasi',
        self::STATUS_VERIFIED => 'Menunggu Persetujuan',
        self::STATUS_APPROVED => 'Disetujui',
        self::STATUS_REVISION => 'Perlu Perbaikan',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tested_on' => 'date',
            'verified_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<IsoSample, $this> */
    public function sample(): BelongsTo
    {
        return $this->belongsTo(IsoSample::class, 'iso_sample_id');
    }

    /** @return BelongsTo<IsoTestMethod, $this> */
    public function method(): BelongsTo
    {
        return $this->belongsTo(IsoTestMethod::class, 'iso_test_method_id');
    }

    /** @return BelongsTo<IsoPersonnel, $this> */
    public function analyst(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'analyst_personnel_id');
    }

    /** @return BelongsTo<IsoPersonnel, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'verified_by_personnel_id');
    }

    /** @return BelongsTo<IsoPersonnel, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'approved_by_personnel_id');
    }

    /** @return HasMany<IsoTestRecordResult, $this> */
    public function results(): HasMany
    {
        return $this->hasMany(IsoTestRecordResult::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<IsoTestRecordReagent, $this> */
    public function reagents(): HasMany
    {
        return $this->hasMany(IsoTestRecordReagent::class);
    }

    /** @return BelongsToMany<IsoEquipment, $this> */
    public function equipment(): BelongsToMany
    {
        return $this->belongsToMany(IsoEquipment::class, 'iso_test_record_equipment')
            ->withPivot('usage_notes')
            ->withTimestamps();
    }

    /** @return HasMany<IsoTestRecordEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(IsoTestRecordEvent::class)->latest('created_at')->latest('id');
    }

    /** @return HasMany<IsoRecordArchive, $this> */
    public function archives(): HasMany
    {
        return $this->hasMany(IsoRecordArchive::class, 'iso_test_record_id')
            ->where('record_type', IsoRecordArchive::TYPE_WORKSHEET)
            ->latest('version')
            ->latest('id');
    }
}
