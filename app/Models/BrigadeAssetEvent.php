<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $brigade_asset_id
 * @property string $event_type
 * @property string|null $status
 * @property Carbon|null $performed_on
 * @property Carbon|null $completed_on
 * @property Carbon|null $next_due_on
 * @property Carbon|null $last_maintenance_notification_at
 * @property-read BrigadeAsset|null $asset
 */
class BrigadeAssetEvent extends Model
{
    public const TYPES = [
        'peminjaman' => 'Peminjaman',
        'pengembalian' => 'Pengembalian',
        'kerusakan' => 'Kerusakan',
        'pemeliharaan' => 'Pemeliharaan',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'performed_on' => 'date',
            'completed_on' => 'date',
            'next_due_on' => 'date',
            'last_maintenance_notification_at' => 'datetime',
            'cost' => 'decimal:2',
            'repairs_damage' => 'boolean',
            'attachments' => 'array',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(BrigadeAsset::class, 'brigade_asset_id');
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(BrigadeAssetLoan::class, 'brigade_asset_loan_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(BrigadeAssetUnit::class, 'brigade_asset_unit_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
