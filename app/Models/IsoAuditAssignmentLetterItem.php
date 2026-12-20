<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $iso_audit_assignment_letter_id
 * @property int|null $iso_personnel_id
 * @property string $name
 * @property string|null $employee_number
 * @property string|null $position
 * @property string|null $team
 * @property bool $is_lead
 * @property int $sort_order
 * @property-read IsoAuditAssignmentLetter $letter
 * @property-read IsoPersonnel|null $personnel
 */
class IsoAuditAssignmentLetterItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_lead' => 'boolean'];
    }

    /** @return BelongsTo<IsoAuditAssignmentLetter, $this> */
    public function letter(): BelongsTo
    {
        return $this->belongsTo(IsoAuditAssignmentLetter::class, 'iso_audit_assignment_letter_id');
    }

    /** @return BelongsTo<IsoPersonnel, $this> */
    public function personnel(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'iso_personnel_id');
    }
}
