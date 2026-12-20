<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $iso_internal_audit_id
 * @property Carbon $day_date
 * @property string|null $time_start
 * @property string|null $time_end
 * @property string $area
 * @property string $activity
 * @property string|null $auditee_pic
 * @property string|null $auditor
 * @property string|null $auditor_origin_function
 * @property int $sort_order
 * @property-read IsoInternalAudit $audit
 */
class IsoAuditPlanItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['day_date' => 'date'];
    }

    /** @return BelongsTo<IsoInternalAudit, $this> */
    public function audit(): BelongsTo
    {
        return $this->belongsTo(IsoInternalAudit::class, 'iso_internal_audit_id');
    }
}
