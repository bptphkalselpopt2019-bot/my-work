<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $specification
 * @property string|null $manufacturer
 * @property bool $is_active
 */
class IsoReagent extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<IsoTestRecordReagent, $this> */
    public function testRecordUsages(): HasMany
    {
        return $this->hasMany(IsoTestRecordReagent::class);
    }
}
