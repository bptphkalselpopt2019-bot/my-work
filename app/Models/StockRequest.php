<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockRequest extends Model
{
    public const STATUSES = [
        'draft' => 'Draft',
        'diajukan' => 'Diajukan',
        'dalam_proses' => 'Dalam Proses',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
        'terpenuhi_sebagian' => 'Terpenuhi Sebagian',
        'terpenuhi' => 'Terpenuhi',
    ];

    public const PRIORITIES = ['rendah', 'sedang', 'tinggi'];

    protected $guarded = [];

    protected $appends = ['status_label'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'available_stock' => 'decimal:2',
            'previous_usage' => 'decimal:2',
            'unmet_requests' => 'decimal:2',
            'needed_quantity' => 'decimal:2',
            'proposed_quantity' => 'decimal:2',
        ];
    }

    public function pesticide(): BelongsTo
    {
        return $this->belongsTo(Pesticide::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    protected function getStatusLabelAttribute(): string
    {
        return $this->statusLabel();
    }
}
