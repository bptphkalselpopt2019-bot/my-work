<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Support\Concerns\SyncsMeasurementUnitLink;

class StockTransactionDetail extends Model
{
    use SyncsMeasurementUnitLink;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(StockTransaction::class, 'stock_transaction_id');
    }

    public function pesticide(): BelongsTo
    {
        return $this->belongsTo(Pesticide::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PesticideBatch::class, 'batch_id');
    }

    public function distributionDetail(): BelongsTo
    {
        return $this->belongsTo(DistributionDetail::class);
    }
}
