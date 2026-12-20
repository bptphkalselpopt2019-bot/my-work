<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $iso_test_request_id
 * @property string $sample_code
 * @property string $sample_name
 * @property string|null $sample_type
 * @property string|null $sample_condition
 * @property int $sample_count
 * @property int|null $commodity_id
 * @property int|null $sampling_region_id
 * @property string|null $sampling_location_detail
 * @property-read IsoTestRequest $testRequest
 * @property-read Commodity|null $commodity
 * @property-read Region|null $samplingRegion
 */
class IsoSample extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'sample_count' => 'integer',
        ];
    }

    /** @return BelongsTo<IsoTestRequest, $this> */
    public function testRequest(): BelongsTo
    {
        return $this->belongsTo(IsoTestRequest::class, 'iso_test_request_id');
    }

    /** @return BelongsTo<Commodity, $this> */
    public function commodity(): BelongsTo
    {
        return $this->belongsTo(Commodity::class);
    }

    /** @return BelongsTo<Region, $this> */
    public function samplingRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'sampling_region_id');
    }

    /** @return HasMany<IsoTestRecord, $this> */
    public function testRecords(): HasMany
    {
        return $this->hasMany(IsoTestRecord::class);
    }

    /** @return BelongsToMany<IsoTestParameter, $this> */
    public function parameters(): BelongsToMany
    {
        return $this->belongsToMany(
            IsoTestParameter::class,
            'iso_test_request_parameter',
            'iso_sample_id',
            'iso_test_parameter_id',
        )
            ->using(IsoTestRequestParameter::class)
            ->withPivot(['id', 'iso_test_request_id', 'analyst_personnel_id', 'target_completion_on'])
            ->withTimestamps();
    }
}
