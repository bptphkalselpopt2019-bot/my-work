<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockTransaction extends Model
{
    public const TYPE_IN = 'in';

    public const TYPE_OUT = 'out';

    public const TYPE_ADJUSTMENT = 'adjustment';

    public const TYPE_REVERSAL = 'reversal';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'total_quantity' => 'decimal:2',
        ];
    }

    public function details(): HasMany
    {
        return $this->hasMany(StockTransactionDetail::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference()
    {
        return $this->morphTo();
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_IN => 'Barang Masuk',
            self::TYPE_OUT => 'Barang Keluar',
            self::TYPE_ADJUSTMENT => 'Penyesuaian',
            self::TYPE_REVERSAL => 'Pembatalan',
            default => ucfirst($this->type),
        };
    }
}
