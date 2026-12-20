<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Support\Concerns\SyncsMeasurementUnitLink;

/**
 * @property int $id
 * @property int $iso_test_record_id
 * @property string $parameter_name
 * @property string $result_value
 * @property string|null $unit
 * @property string|null $calculation
 * @property int $sort_order
 */
class IsoTestRecordResult extends Model
{
    use SyncsMeasurementUnitLink;

    protected $guarded = [];

    /** @return BelongsTo<IsoTestRecord, $this> */
    public function testRecord(): BelongsTo
    {
        return $this->belongsTo(IsoTestRecord::class, 'iso_test_record_id');
    }
}
