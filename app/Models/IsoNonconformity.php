<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $number
 * @property int|null $iso_internal_audit_finding_id
 * @property string $title
 * @property string $problem_description
 * @property Carbon|null $ncr_date
 * @property string|null $auditor_observer_name
 * @property string|null $auditor_function
 * @property string|null $auditi_pic_name
 * @property string|null $auditi_function
 * @property string|null $source_of_finding
 * @property string|null $criteria_violated
 * @property string|null $category
 * @property string|null $clause
 * @property string|null $document_item
 * @property string|null $correction
 * @property string|null $root_cause
 * @property string|null $corrective_action
 * @property string|null $root_cause_investigated_by
 * @property string|null $correction_by
 * @property string|null $corrective_action_by
 * @property string|null $conclusion
 * @property bool $update_risk_register
 * @property string|null $action_evidence_path
 * @property string|null $action_evidence_original_name
 * @property string|null $correction_evidence_path
 * @property string|null $correction_evidence_original_name
 * @property string|null $corrective_evidence_path
 * @property string|null $corrective_evidence_original_name
 * @property int $responsible_personnel_id
 * @property Carbon $due_on
 * @property string $status
 * @property string|null $verification_result
 * @property string|null $verification_notes
 * @property int|null $verified_by
 * @property Carbon|null $verified_at
 * @property string|null $effectiveness_result
 * @property string|null $effectiveness_notes
 * @property int|null $effectiveness_evaluated_by
 * @property Carbon|null $effectiveness_evaluated_at
 * @property Carbon|null $closed_at
 * @property Carbon|null $last_deadline_notification_at
 * @property int|null $created_by
 * @property-read string $status_label
 * @property-read IsoInternalAuditFinding|null $finding
 * @property-read IsoPersonnel $responsible
 * @property-read User|null $creator
 * @property-read User|null $verifier
 * @property-read User|null $effectivenessEvaluator
 * @property-read Collection<int, IsoNonconformityEvent> $events
 */
class IsoNonconformity extends Model
{
    public const STATUSES = [
        'terbuka' => 'Terbuka',
        'dalam_tindakan' => 'Dalam Tindakan',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'menunggu_efektivitas' => 'Menunggu Evaluasi Efektivitas',
        'ditutup' => 'Ditutup',
    ];

    public const ACTIVE_STATUSES = [
        'terbuka',
        'dalam_tindakan',
        'menunggu_verifikasi',
        'menunggu_efektivitas',
    ];

    public const CATEGORIES = [
        'kategori_1' => 'Kategori 1 (Mayor)',
        'kategori_2' => 'Kategori 2 (Minor)',
        'observasi' => 'Observasi',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'ncr_date' => 'date',
            'update_risk_register' => 'boolean',
            'verified_at' => 'datetime',
            'effectiveness_evaluated_at' => 'datetime',
            'closed_at' => 'datetime',
            'last_deadline_notification_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<IsoInternalAuditFinding, $this> */
    public function finding(): BelongsTo
    {
        return $this->belongsTo(IsoInternalAuditFinding::class, 'iso_internal_audit_finding_id');
    }

    /** @return BelongsTo<IsoPersonnel, $this> */
    public function responsible(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'responsible_personnel_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /** @return BelongsTo<User, $this> */
    public function effectivenessEvaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'effectiveness_evaluated_by');
    }

    /** @return HasMany<IsoNonconformityEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(IsoNonconformityEvent::class)->latest();
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true)
            && $this->due_on->isBefore(today());
    }
}
