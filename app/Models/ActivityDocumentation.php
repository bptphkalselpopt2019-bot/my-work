<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $created_by
 * @property string $activity_type
 * @property Carbon $activity_date
 * @property string $activity_name
 * @property string $incident_category
 * @property string|null $incident_name
 * @property int|null $commodity_id
 * @property int|null $opt_target_id
 * @property int $kabupaten_id
 * @property int $kecamatan_id
 * @property int|null $desa_id
 * @property int|null $distribution_id
 * @property int|null $opt_report_id
 * @property int|null $dpi_report_id
 * @property string|null $officer
 * @property int|null $participants
 * @property string|null $farmer_group
 * @property numeric-string|null $affected_area
 * @property numeric-string|null $handled_area
 * @property string|null $location_detail
 * @property array<int, string>|null $methods
 * @property string|null $activity_description
 * @property string|null $follow_up
 * @property array<int, array{path: string, name: string}>|null $attachments
 * @property string $status
 * @property-read Commodity|null $commodity
 * @property-read Region $kabupaten
 * @property-read Region $kecamatan
 * @property-read Region|null $desa
 * @property-read Distribution|null $distribution
 * @property-read OptAttackReport|null $optReport
 * @property-read DpiReport|null $dpiReport
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ActivityMonitoring> $monitorings
 */
class ActivityDocumentation extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'affected_area' => 'decimal:2',
            'handled_area' => 'decimal:2',
            'methods' => 'array',
            'attachments' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<Commodity, $this> */
    public function commodity(): BelongsTo
    {
        return $this->belongsTo(Commodity::class);
    }

    /** @return BelongsTo<OptTarget, $this> */
    public function optTarget(): BelongsTo
    {
        return $this->belongsTo(OptTarget::class);
    }

    /** @return MorphOne<StockTransaction, $this> */
    public function stockTransaction(): MorphOne
    {
        return $this->morphOne(StockTransaction::class, 'reference');
    }

    /** @return BelongsTo<Region, $this> */
    public function kabupaten(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'kabupaten_id');
    }

    /** @return BelongsTo<Region, $this> */
    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'kecamatan_id');
    }

    /** @return BelongsTo<Region, $this> */
    public function desa(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'desa_id');
    }

    /** @return BelongsTo<Distribution, $this> */
    public function distribution(): BelongsTo
    {
        return $this->belongsTo(Distribution::class);
    }

    /** @return BelongsTo<OptAttackReport, $this> */
    public function optReport(): BelongsTo
    {
        return $this->belongsTo(OptAttackReport::class);
    }

    /** @return BelongsTo<DpiReport, $this> */
    public function dpiReport(): BelongsTo
    {
        return $this->belongsTo(DpiReport::class);
    }

    /** @return HasMany<ActivityMonitoring, $this> */
    public function monitorings(): HasMany
    {
        return $this->hasMany(ActivityMonitoring::class)->orderBy('monitoring_date')->orderBy('id');
    }
}
