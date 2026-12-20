<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IsoExternalDocument extends Model
{
    public const CLASSIFICATIONS = [
        'standar' => 'Standar',
        'regulasi' => 'Regulasi / Peraturan',
        'metode' => 'Metode Uji / Kalibrasi',
        'pedoman' => 'Pedoman Teknis',
        'manual' => 'Manual Peralatan',
        'publikasi' => 'Publikasi Ilmiah',
        'lainnya' => 'Lainnya',
    ];

    public const ACQUISITION_METHODS = [
        'situs_web' => 'Situs web resmi',
        'email' => 'Email',
        'pembelian' => 'Pembelian / langganan',
        'instansi' => 'Diterima dari instansi',
        'lainnya' => 'Lainnya',
    ];

    public const STATUSES = [
        'berlaku' => 'Digunakan',
        'perlu_tinjau' => 'Perlu Ditinjau',
        'digantikan' => 'Digantikan',
        'arsip' => 'Arsip',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'published_date' => 'date',
            'effective_date' => 'date',
            'acquired_on' => 'date',
            'review_due_date' => 'date',
            'file_size' => 'integer',
        ];
    }

    public function acquirer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acquired_by');
    }
}
