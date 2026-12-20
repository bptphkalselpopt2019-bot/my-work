<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IsoPersonnelTraining extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'started_on' => 'date',
            'completed_on' => 'date',
        ];
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'iso_personnel_id');
    }
}
