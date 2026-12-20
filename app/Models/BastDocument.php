<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BastDocument extends Model
{
    public const STATUS_PENDING_UPLOAD = 'menunggu_upload';

    public const STATUS_UPLOADED = 'menunggu_verifikasi';

    public const STATUS_REVISION = 'perlu_perbaikan';

    public const STATUS_VERIFIED = 'terverifikasi';

    public const STATUS_COMPLETED = 'selesai';

    public const STATUSES = [
        self::STATUS_PENDING_UPLOAD => 'Menunggu Upload Petugas',
        self::STATUS_UPLOADED => 'Menunggu Verifikasi Admin',
        self::STATUS_REVISION => 'Perlu Perbaikan',
        self::STATUS_VERIFIED => 'Terverifikasi',
        self::STATUS_COMPLETED => 'Selesai',
    ];

    protected $guarded = [];

    protected $appends = ['status_label'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function distribution(): BelongsTo
    {
        return $this->belongsTo(Distribution::class);
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(PesticideRequest::class, 'pesticide_request_id');
    }

    public function uploads(): HasMany
    {
        return $this->hasMany(BastUpload::class);
    }

    public function latestUpload()
    {
        return $this->hasOne(BastUpload::class)->latestOfMany();
    }

    public function histories(): HasMany
    {
        return $this->hasMany(BastHistory::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    protected function getStatusLabelAttribute(): string
    {
        return $this->statusLabel();
    }
}
