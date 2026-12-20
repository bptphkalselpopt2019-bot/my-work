<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use App\Support\Concerns\SyncsMeasurementUnitLink;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $unit
 * @property string|null $method
 * @property string|null $instruction_number
 * @property string|null $work_form
 * @property string|null $work_form_path
 * @property bool $is_active
 */
class IsoTestParameter extends Model
{
    use SyncsMeasurementUnitLink;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsToMany<IsoTestRequest, $this> */
    public function testRequests(): BelongsToMany
    {
        return $this->belongsToMany(IsoTestRequest::class, 'iso_test_request_parameter', 'iso_test_parameter_id', 'iso_test_request_id')
            ->withPivot(['analyst_personnel_id', 'target_completion_on'])
            ->withTimestamps();
    }

    /** @return BelongsTo<IsoPersonnel, $this> */
    public function defaultAnalyst(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'default_analyst_personnel_id');
    }
}
