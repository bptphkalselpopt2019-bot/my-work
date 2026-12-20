<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use App\Services\StockLedger;
use App\Support\Concerns\SyncsMeasurementUnitLink;

class PesticideBatch extends Model
{
    use SyncsMeasurementUnitLink;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'production_date' => 'date',
            'expiry_date' => 'date',
            'quantity' => 'decimal:2',
            'reserved_quantity' => 'decimal:2',
            'price' => 'decimal:2',
            'last_expiry_notification_at' => 'datetime',
        ];
    }

    public function pesticide(): BelongsTo
    {
        return $this->belongsTo(Pesticide::class);
    }

    public function scopeWithLedgerQuantity(Builder $query): Builder
    {
        return $query->addSelect(['ledger_quantity' => StockLedger::batchBalanceSubquery()]);
    }

    public function ledgerQuantity(): float
    {
        return array_key_exists('ledger_quantity', $this->attributes)
            ? (float) $this->attributes['ledger_quantity']
            : StockLedger::batchBalance((int) $this->id);
    }

    public function isExpired(): bool
    {
        return $this->expiry_date !== null && $this->expiry_date->isPast() && ! $this->expiry_date->isToday();
    }

    public function available(): float
    {
        return max(0, $this->ledgerQuantity() - (float) $this->reserved_quantity);
    }

    public function status(): string
    {
        if ($this->isExpired()) {
            return 'Kedaluwarsa';
        }

        if ($this->ledgerQuantity() <= 0) {
            return 'Habis';
        }

        $productStock = $this->pesticide?->getAttribute('stock_sum');
        $productStock ??= $this->pesticide?->totalStock();

        if ($this->pesticide && (float) $productStock <= (float) $this->pesticide->min_stock) {
            return 'Menipis';
        }

        return 'Aman';
    }
}
