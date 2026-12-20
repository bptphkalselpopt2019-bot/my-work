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
 * @property string $name
 * @property int $year
 * @property string $status
 * @property string|null $objectives
 * @property string|null $scope
 * @property int|null $created_by
 * @property string|null $audit_type
 * @property string|null $criteria
 * @property string|null $frequency
 * @property Carbon|null $planned_on
 * @property string|null $method
 * @property int|null $lead_auditor_personnel_id
 * @property string|null $audit_team
 * @property string|null $responsibility
 * @property string|null $planning_requirements
 * @property string|null $reporting
 * @property-read string $status_label
 * @property-read IsoPersonnel|null $leadAuditor
 * @property-read Collection<int, IsoInternalAudit> $audits
 */
class IsoInternalAuditProgram extends Model
{
    public const STATUSES = [
        'aktif' => 'Aktif',
        'selesai' => 'Selesai',
        'arsip' => 'Arsip',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['planned_on' => 'date'];
    }

    /** @return BelongsTo<IsoPersonnel, $this> */
    public function leadAuditor(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'lead_auditor_personnel_id');
    }

    /** @return HasMany<IsoInternalAudit, $this> */
    public function audits(): HasMany
    {
        return $this->hasMany(IsoInternalAudit::class)->latest('scheduled_on');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
