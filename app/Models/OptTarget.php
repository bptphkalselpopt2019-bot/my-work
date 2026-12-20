<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OptTarget extends Model
{
    public const TYPES = ['Hama', 'Penyakit', 'Gulma', 'Lainnya'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function pesticides(): BelongsToMany
    {
        return $this->belongsToMany(Pesticide::class, 'opt_target_pesticide');
    }

    public function commodityLinks(): BelongsToMany
    {
        return $this->belongsToMany(Commodity::class, 'komoditas_opt')
            ->withTimestamps();
    }

    public function pesticideRelations(): HasMany
    {
        return $this->hasMany(PestisidaOpt::class, 'opt_target_id')
            ->orderBy('commodity_id')
            ->orderBy('opt_target_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeVerifiedRelations(Builder $query): Builder
    {
        return $query->whereHas('pesticideRelations', fn (Builder $builder) => $builder
            ->where('verification_status', 'terverifikasi')
            ->whereHas('pesticide', fn (Builder $pesticide) => $pesticide->recommendable()));
    }
}