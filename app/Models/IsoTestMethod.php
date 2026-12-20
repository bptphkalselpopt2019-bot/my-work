<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $revision
 * @property string|null $description
 * @property bool $is_active
 */
class IsoTestMethod extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<IsoTestRecord, $this> */
    public function testRecords(): HasMany
    {
        return $this->hasMany(IsoTestRecord::class);
    }

    /** @return HasMany<IsoQualityControlPlan, $this> */
    public function qualityControlPlans(): HasMany
    {
        return $this->hasMany(IsoQualityControlPlan::class, 'iso_test_method_id');
    }
}
