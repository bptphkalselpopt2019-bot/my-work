<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $iso_test_request_id
 * @property int $amendment_number
 * @property string $lhu_number
 * @property string $reason
 */
class IsoLhuAmendment extends Model
{
    protected $guarded = [];

    public function testRequest(): BelongsTo
    {
        return $this->belongsTo(IsoTestRequest::class, 'iso_test_request_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(IsoPersonnel::class, 'approved_by_personnel_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
