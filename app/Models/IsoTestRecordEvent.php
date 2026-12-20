<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $iso_test_record_id
 * @property string $action
 * @property string|null $description
 * @property array<string, mixed>|null $old_values
 * @property array<string, mixed>|null $new_values
 * @property-read User|null $user
 * @property-read IsoPersonnel|null $personnel
 */
class IsoTestRecordEvent extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    /** @return BelongsTo<IsoTestRecord, $this> */
    public function testRecord(): BelongsTo
    {
        return $this->belongsTo(IsoTestRecord::class, 'iso_test_record_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<IsoPersonnel, $this> */
    public function personnel(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'personnel_id');
    }
}
