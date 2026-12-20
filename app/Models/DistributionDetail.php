<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Support\Concerns\SyncsMeasurementUnitLink;

class DistributionDetail extends Model
{
    use SyncsMeasurementUnitLink;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'expiry_date' => 'date',
        ];
    }

    public function distribution(): BelongsTo
    {
        return $this->belongsTo(Distribution::class);
    }

    public function pesticide(): BelongsTo
    {
        return $this->belongsTo(Pesticide::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PesticideBatch::class, 'pesticide_batch_id');
    }

    public function requestDetail(): BelongsTo
    {
        return $this->belongsTo(PesticideRequestDetail::class, 'pesticide_request_detail_id');
    }

    public function stockTransactionDetails(): HasMany
    {
        return $this->hasMany(StockTransactionDetail::class);
    }
}
