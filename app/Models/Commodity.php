<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Commodity extends Model
{
    public const GROUPS = ['Pangan', 'Hortikultura', 'Perkebunan'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'population_per_ha' => 'decimal:2',
        ];
    }

    public function pesticides(): BelongsToMany
    {
        return $this->belongsToMany(Pesticide::class, 'commodity_pesticide');
    }

    public function optTargets(): BelongsToMany
    {
        return $this->belongsToMany(OptTarget::class, 'komoditas_opt')
            ->withTimestamps();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
