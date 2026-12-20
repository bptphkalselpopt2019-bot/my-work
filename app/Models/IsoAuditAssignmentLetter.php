<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $iso_internal_audit_id
 * @property string|null $letter_number
 * @property Carbon $issued_on
 * @property int|null $issued_by
 * @property string|null $notes
 * @property-read IsoInternalAudit $audit
 * @property-read Collection<int, IsoAuditAssignmentLetterItem> $items
 * @property-read User|null $issuer
 */
class IsoAuditAssignmentLetter extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['issued_on' => 'date'];
    }

    /** @return BelongsTo<IsoInternalAudit, $this> */
    public function audit(): BelongsTo
    {
        return $this->belongsTo(IsoInternalAudit::class, 'iso_internal_audit_id');
    }

    /** @return HasMany<IsoAuditAssignmentLetterItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(IsoAuditAssignmentLetterItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
