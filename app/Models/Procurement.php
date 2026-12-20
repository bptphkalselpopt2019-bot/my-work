<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Procurement extends Model
{
    protected $guarded = [];

    protected $appends = ['status_label'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'verified_at' => 'datetime',
            'total_value' => 'decimal:2',
            'budget_amount' => 'decimal:2',
        ];
    }

    public function details(): HasMany
    {
        return $this->hasMany(ProcurementDetail::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(ProcurementReceipt::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return [
            'draft' => 'Draft',
            'proposed' => 'Usulan Diajukan',
            'approved' => 'Disetujui',
            'ordered' => 'Dalam Pengadaan',
            'pending_verification' => 'Penerimaan Menunggu Verifikasi',
            'partially_received' => 'Diterima Sebagian',
            'received' => 'Selesai Diterima',
            'cancelled' => 'Dibatalkan',
        ][$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function totalQuantity(): float
    {
        return (float) $this->details()->sum('quantity');
    }
}
