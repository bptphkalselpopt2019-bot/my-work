<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcurementReceiptDetail extends Model
{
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

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(ProcurementReceipt::class, 'procurement_receipt_id');
    }

    public function procurementDetail(): BelongsTo
    {
        return $this->belongsTo(ProcurementDetail::class);
    }

    public function pesticide(): BelongsTo
    {
        return $this->belongsTo(Pesticide::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PesticideBatch::class, 'batch_id');
    }
}
