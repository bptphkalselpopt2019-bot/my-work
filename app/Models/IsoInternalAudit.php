<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $iso_internal_audit_program_id
 * @property string|null $audit_code
 * @property Carbon $scheduled_on
 * @property Carbon|null $date_to
 * @property Carbon|null $completed_on
 * @property int $auditor_personnel_id
 * @property string $scope
 * @property string $status
 * @property string|null $report_number
 * @property string|null $report_summary
 * @property string|null $report_conclusion
 * @property string|null $report_path
 * @property string|null $report_original_name
 * @property string|null $audit_type
 * @property string|null $criteria
 * @property string|null $lab_name
 * @property string|null $standard
 * @property array<int, string>|null $audit_objectives
 * @property int|null $observation_count
 * @property string|null $observation_notes
 * @property Carbon|null $nc_category1_due_on
 * @property Carbon|null $nc_category2_due_on
 * @property string|null $auditee_representative
 * @property string|null $auditee_paraf
 * @property string|null $auditor_paraf
 * @property Carbon|null $report_signed_on
 * @property Carbon|null $last_schedule_notification_at
 * @property int|null $created_by
 * @property-read string $status_label
 * @property-read IsoInternalAuditProgram $program
 * @property-read IsoPersonnel $auditor
 * @property-read IsoAuditAssignmentLetter|null $assignmentLetter
 * @property-read Collection<int, IsoAuditPlanItem> $planItems
 * @property-read Collection<int, IsoInternalAuditChecklistItem> $checklistItems
 * @property-read Collection<int, IsoInternalAuditFinding> $findings
 */
class IsoInternalAudit extends Model
{
    public const STATUSES = [
        'terjadwal' => 'Terjadwal',
        'berlangsung' => 'Berlangsung',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'scheduled_on' => 'date',
            'date_to' => 'date',
            'completed_on' => 'date',
            'audit_objectives' => 'array',
            'nc_category1_due_on' => 'date',
            'nc_category2_due_on' => 'date',
            'report_signed_on' => 'date',
            'last_schedule_notification_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<IsoInternalAuditProgram, $this> */
    public function program(): BelongsTo
    {
        return $this->belongsTo(IsoInternalAuditProgram::class, 'iso_internal_audit_program_id');
    }

    /** @return BelongsTo<IsoPersonnel, $this> */
    public function auditor(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'auditor_personnel_id');
    }

    /** @return HasMany<IsoInternalAuditChecklistItem, $this> */
    public function checklistItems(): HasMany
    {
        return $this->hasMany(IsoInternalAuditChecklistItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasOne<IsoAuditAssignmentLetter, $this> */
    public function assignmentLetter(): HasOne
    {
        return $this->hasOne(IsoAuditAssignmentLetter::class);
    }

    /** @return HasMany<IsoAuditPlanItem, $this> */
    public function planItems(): HasMany
    {
        return $this->hasMany(IsoAuditPlanItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<IsoInternalAuditFinding, $this> */
    public function findings(): HasMany
    {
        return $this->hasMany(IsoInternalAuditFinding::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
