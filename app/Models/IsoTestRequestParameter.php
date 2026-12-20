<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * @property int $iso_test_request_id
 * @property int $iso_test_parameter_id
 * @property int|null $iso_sample_id
 * @property int|null $analyst_personnel_id
 * @property Carbon|null $target_completion_on
 */
class IsoTestRequestParameter extends Pivot
{
    protected $table = 'iso_test_request_parameter';

    public $incrementing = true;

    protected function casts(): array
    {
        return [
            'target_completion_on' => 'date',
        ];
    }

    /** @return BelongsTo<IsoTestRequest, $this> */
    public function testRequest(): BelongsTo
    {
        return $this->belongsTo(IsoTestRequest::class, 'iso_test_request_id');
    }

    /** @return BelongsTo<IsoTestParameter, $this> */
    public function parameter(): BelongsTo
    {
        return $this->belongsTo(IsoTestParameter::class, 'iso_test_parameter_id');
    }

    /** @return BelongsTo<IsoSample, $this> */
    public function sample(): BelongsTo
    {
        return $this->belongsTo(IsoSample::class, 'iso_sample_id');
    }

    /** @return BelongsTo<IsoPersonnel, $this> */
    public function analyst(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'analyst_personnel_id');
    }
}
