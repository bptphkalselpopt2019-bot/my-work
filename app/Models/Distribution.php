<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $pesticide_request_id
 * @property Carbon $date
 * @property string $number
 * @property string $status
 * @property float|string $total_quantity
 * @property-read PesticideRequest|null $request
 * @property-read Collection<int, ActivityDocumentation> $activityDocumentations
 */
class Distribution extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'total_quantity' => 'decimal:2',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(PesticideRequest::class, 'pesticide_request_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DistributionDetail::class);
    }

    public function bast(): HasOne
    {
        return $this->hasOne(BastDocument::class);
    }

    public function stockTransaction(): MorphOne
    {
        return $this->morphOne(StockTransaction::class, 'reference');
    }

    public function activityDocumentations(): HasMany
    {
        return $this->hasMany(ActivityDocumentation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
