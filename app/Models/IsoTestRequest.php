<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read Collection<int, IsoSample> $samples
 */
class IsoTestRequest extends Model
{
    public const STATUS_DRAFT = 'draft_permohonan';

    public const STATUS_AWAITING_SIGNATURE = 'menunggu_dokumen_bertanda_tangan';

    public const STATUS_PENDING_REVIEW = 'menunggu_kaji_ulang';

    public const STATUS_REVIEWED = 'kaji_ulang_selesai';

    public const STATUS_TESTING = 'pengujian';

    public const STATUS_AWAITING_VERIFICATION = 'menunggu_verifikasi';

    public const STATUS_TESTED = 'pengujian_selesai';

    public const STATUS_AWAITING_LHU = 'menunggu_penerbitan_lhu';

    public const STATUS_LHU_PENDING_APPROVAL = 'menunggu_pengesahan_lhu';

    public const STATUS_LHU_ISSUED = 'lhu_terbit';

    public const STATUS_HANDED_OVER = 'diserahkan';

    public const STATUS_COMPLETED = 'selesai';

    public const STATUS_NEEDS_REQUEST_REVISION = 'perlu_perbaikan_permohonan';

    public const STATUS_CANNOT_PERFORM = 'tidak_dapat_dilaksanakan';

    public const STATUS_NEEDS_RESULT_REVISION = 'perlu_perbaikan_hasil';

    public const STATUS_CANCELLED = 'dibatalkan';

    public const STATUS_REJECTED = 'ditolak';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Draft Permohonan',
        self::STATUS_AWAITING_SIGNATURE => 'Menunggu Dokumen Ditandatangani',
        self::STATUS_PENDING_REVIEW => 'Menunggu Kaji Ulang',
        self::STATUS_NEEDS_REQUEST_REVISION => 'Perlu Perbaikan Permohonan',
        self::STATUS_CANNOT_PERFORM => 'Tidak Dapat Dilaksanakan',
        self::STATUS_REVIEWED => 'Disetujui untuk Pengujian',
        self::STATUS_TESTING => 'Dalam Proses Pengujian',
        self::STATUS_AWAITING_VERIFICATION => 'Menunggu Verifikasi',
        self::STATUS_TESTED => 'Hasil Disetujui',
        self::STATUS_NEEDS_RESULT_REVISION => 'Perlu Perbaikan Hasil',
        self::STATUS_AWAITING_LHU => 'Menunggu Penerbitan LHU',
        self::STATUS_LHU_PENDING_APPROVAL => 'Menunggu Pengesahan',
        self::STATUS_LHU_ISSUED => 'LHU Terbit',
        self::STATUS_HANDED_OVER => 'LHU Diserahkan',
        self::STATUS_COMPLETED => 'Selesai',
        self::STATUS_CANCELLED => 'Dibatalkan',
        self::STATUS_REJECTED => 'Ditolak',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'received_on' => 'date',
            'target_completion_on' => 'date',
            'reviewed_at' => 'datetime',
            'test_started_on' => 'date',
            'test_completed_on' => 'date',
            'lhu_issued_on' => 'date',
            'lhu_approved_at' => 'datetime',
            'signed_form_uploaded_at' => 'datetime',
            'handover_on' => 'date',
            'completed_at' => 'datetime',
            'decision_history' => 'array',
            'lhu_revision' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'received_by_personnel_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'reviewer_personnel_id');
    }

    public function analyst(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'analyst_personnel_id');
    }

    public function lhuPreparedBy(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'lhu_prepared_by_personnel_id');
    }

    public function lhuApprover(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'lhu_approved_by_personnel_id');
    }

    public function signedFormBy(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'signed_form_by_personnel_id');
    }

    public function handoverBy(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'handover_by_personnel_id');
    }

    /** @return HasMany<IsoSample, $this> */
    public function samples(): HasMany
    {
        return $this->hasMany(IsoSample::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(IsoTestRequestEvent::class)->latest('created_at')->latest('id');
    }

    /** @return HasMany<IsoRecordArchive, $this> */
    public function archives(): HasMany
    {
        return $this->hasMany(IsoRecordArchive::class, 'iso_test_request_id')->latest('version')->latest('id');
    }

    /** @return HasMany<IsoLhuAmendment, $this> */
    public function lhuAmendments(): HasMany
    {
        return $this->hasMany(IsoLhuAmendment::class)->latest('amendment_number');
    }

    /** @return BelongsToMany<IsoTestParameter, $this> */
    public function parameters(): BelongsToMany
    {
        return $this->belongsToMany(IsoTestParameter::class, 'iso_test_request_parameter', 'iso_test_request_id', 'iso_test_parameter_id')
            ->using(IsoTestRequestParameter::class)
            ->withPivot(['id', 'iso_sample_id', 'analyst_personnel_id', 'target_completion_on'])
            ->withTimestamps();
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function canBeSubmitted(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_NEEDS_REQUEST_REVISION], true);
    }

    /**
     * Draft dan permohonan yang dikembalikan masih dapat diubah sampai
     * benar-benar diajukan ke tahap kaji ulang.
     */
    public function canBeEdited(): bool
    {
        return $this->canBeSubmitted();
    }

    public function canUploadSignedForm(): bool
    {
        return $this->status === self::STATUS_AWAITING_SIGNATURE;
    }

    public function canBeReviewed(): bool
    {
        return $this->status === self::STATUS_PENDING_REVIEW;
    }

    public function canStartTest(): bool
    {
        return $this->status === self::STATUS_REVIEWED;
    }

    public function canCompleteTest(): bool
    {
        return $this->status === self::STATUS_TESTING;
    }

    public function canPrepareLhu(): bool
    {
        return $this->status === self::STATUS_TESTED;
    }

    /**
     * Legacy helper untuk record historis. Jalur singkat penerbitan sudah
     * dinonaktifkan; LHU hanya sah bila status terbit dan memiliki bukti
     * pengesahan Kepala Laboratorium.
     */
    public function canIssueLhu(): bool
    {
        return $this->status === self::STATUS_LHU_ISSUED
            && $this->lhu_approved_by_personnel_id !== null
            && $this->lhu_approved_at !== null;
    }

    public function canSubmitLhuForApproval(): bool
    {
        return $this->status === self::STATUS_AWAITING_LHU;
    }

    public function canApproveLhu(): bool
    {
        return $this->status === self::STATUS_LHU_PENDING_APPROVAL;
    }

    public function canAmendLhu(): bool
    {
        return in_array($this->status, [
            self::STATUS_LHU_ISSUED,
            self::STATUS_HANDED_OVER,
            self::STATUS_COMPLETED,
        ], true);
    }

    public function canBeHandedOver(): bool
    {
        return $this->status === self::STATUS_LHU_ISSUED;
    }

    public function canBeCompleted(): bool
    {
        return $this->status === self::STATUS_HANDED_OVER;
    }

    public function isFinal(): bool
    {
        return in_array($this->status, [
            self::STATUS_COMPLETED,
            self::STATUS_CANCELLED,
            self::STATUS_REJECTED,
            self::STATUS_CANNOT_PERFORM,
        ], true);
    }

    public function scopeOpen($query)
    {
        return $query->whereNotIn('status', [
            self::STATUS_COMPLETED,
            self::STATUS_HANDED_OVER,
            self::STATUS_REJECTED,
            self::STATUS_CANCELLED,
            self::STATUS_CANNOT_PERFORM,
        ]);
    }
}
