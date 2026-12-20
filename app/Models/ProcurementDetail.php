<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Support\Concerns\SyncsMeasurementUnitLink;

class ProcurementDetail extends Model
{
    use SyncsMeasurementUnitLink;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'production_date' => 'date',
            'expiry_date' => 'date',
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function procurement(): BelongsTo
    {
        return $this->belongsTo(Procurement::class);
    }

    public function pesticide(): BelongsTo
    {
        return $this->belongsTo(Pesticide::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PesticideBatch::class, 'batch_id');
    }

    public function receiptDetails(): HasMany
    {
        return $this->hasMany(ProcurementReceiptDetail::class);
    }
}
