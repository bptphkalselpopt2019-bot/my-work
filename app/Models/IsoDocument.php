<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IsoDocument extends Model
{
    public const TYPES = [
        'panduan_mutu' => 'Panduan Mutu',
        'prosedur' => 'Prosedur',
        'instruksi_kerja' => 'Instruksi Kerja',
        'formulir' => 'Formulir',
    ];

    public const STATUSES = [
        'draft' => 'Draf',
        'review' => 'Dalam Tinjauan',
        'berlaku' => 'Berlaku',
        'arsip' => 'Arsip',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'file_size' => 'integer',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
