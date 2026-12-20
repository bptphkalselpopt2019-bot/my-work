<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $iso_test_record_id
 * @property int $iso_reagent_id
 * @property bool $used
 * @property string|null $lot_number
 * @property string|null $quantity_used
 * @property string|null $unit
 * @property string|null $notes
 * @property-read IsoReagent $reagent
 */
class IsoTestRecordReagent extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'used' => 'boolean',
            'quantity_used' => 'decimal:4',
        ];
    }

    /** @return BelongsTo<IsoTestRecord, $this> */
    public function testRecord(): BelongsTo
    {
        return $this->belongsTo(IsoTestRecord::class, 'iso_test_record_id');
    }

    /** @return BelongsTo<IsoReagent, $this> */
    public function reagent(): BelongsTo
    {
        return $this->belongsTo(IsoReagent::class, 'iso_reagent_id');
    }
}
