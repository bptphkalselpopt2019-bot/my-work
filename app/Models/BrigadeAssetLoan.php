<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $brigade_asset_id
 * @property string $borrower_name
 * @property string $status
 * @property Carbon|null $due_on
 * @property Carbon|null $last_overdue_notification_at
 * @property-read BrigadeAsset|null $asset
 * @property-read User|null $creator
 */
class BrigadeAssetLoan extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'returned_quantity' => 'integer',
            'borrowed_on' => 'date',
            'due_on' => 'date',
            'last_overdue_notification_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(BrigadeAsset::class, 'brigade_asset_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(BrigadeAssetEvent::class, 'brigade_asset_loan_id')->latest('performed_on')->latest('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(BrigadeAssetUnit::class, 'brigade_asset_unit_id');
    }
}
