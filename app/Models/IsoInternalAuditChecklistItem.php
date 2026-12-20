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
 * @property int|null $parent_id
 * @property string $kind
 * @property string|null $clause
 * @property string $requirement
 * @property string|null $considerations
 * @property int $sort_order
 * @property string $status
 * @property string|null $notes
 * @property string|null $evidence
 * @property string|null $evidence_path
 * @property string|null $evidence_original_name
 * @property int|null $completed_by
 * @property Carbon|null $completed_at
 * @property-read IsoInternalAuditChecklistItem|null $parent
 * @property-read Collection<int, IsoInternalAuditChecklistItem> $children
 * @property-read IsoInternalAudit $audit
 * @property-read Collection<int, IsoInternalAuditFinding> $findings
 */
class IsoInternalAuditChecklistItem extends Model
{
    public const STATUSES = [
        'belum_diperiksa' => 'Belum Diperiksa',
        'sesuai' => 'Sesuai',
        'tidak_sesuai' => 'Tidak Sesuai',
        'observasi' => 'Observasi',
        'tidak_berlaku' => 'Tidak Berlaku',
    ];

    public const KINDS = [
        'group' => 'Kelompok / Klausul Induk',
        'clause' => 'Klausul',
        'item' => 'Butir Pemeriksaan',
    ];

    public const CHECK_RESULTS = [
        'sesuai' => 'Yes',
        'tidak_sesuai' => 'No',
        'tidak_berlaku' => 'N.A.',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }

    /** @return BelongsTo<IsoInternalAuditChecklistItem, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<IsoInternalAuditChecklistItem, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsTo<IsoInternalAudit, $this> */
    public function audit(): BelongsTo
    {
        return $this->belongsTo(IsoInternalAudit::class, 'iso_internal_audit_id');
    }

    /** @return HasMany<IsoInternalAuditFinding, $this> */
    public function findings(): HasMany
    {
        return $this->hasMany(IsoInternalAuditFinding::class, 'iso_internal_audit_checklist_item_id');
    }
}
