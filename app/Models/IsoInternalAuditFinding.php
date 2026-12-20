<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $iso_internal_audit_id
 * @property int|null $iso_internal_audit_checklist_item_id
 * @property string $classification
 * @property string|null $clause
 * @property string $title
 * @property string $description
 * @property string|null $evidence
 * @property string|null $recommendation
 * @property int|null $created_by
 * @property-read IsoInternalAudit $audit
 * @property-read IsoInternalAuditChecklistItem|null $checklistItem
 * @property-read IsoNonconformity|null $nonconformity
 */
class IsoInternalAuditFinding extends Model
{
    public const CLASSIFICATIONS = [
        'mayor' => 'Ketidaksesuaian Mayor',
        'minor' => 'Ketidaksesuaian Minor',
        'observasi' => 'Observasi',
    ];

    protected $guarded = [];

    /** @return BelongsTo<IsoInternalAudit, $this> */
    public function audit(): BelongsTo
    {
        return $this->belongsTo(IsoInternalAudit::class, 'iso_internal_audit_id');
    }

    /** @return BelongsTo<IsoInternalAuditChecklistItem, $this> */
    public function checklistItem(): BelongsTo
    {
        return $this->belongsTo(IsoInternalAuditChecklistItem::class, 'iso_internal_audit_checklist_item_id');
    }

    /** @return HasOne<IsoNonconformity, $this> */
    public function nonconformity(): HasOne
    {
        return $this->hasOne(IsoNonconformity::class, 'iso_internal_audit_finding_id');
    }
}
