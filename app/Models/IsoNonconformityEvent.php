<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $iso_nonconformity_id
 * @property string $action
 * @property string|null $description
 * @property array<string, mixed>|null $old_values
 * @property array<string, mixed>|null $new_values
 * @property int|null $user_id
 * @property-read IsoNonconformity $nonconformity
 * @property-read User|null $user
 */
class IsoNonconformityEvent extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    /** @return BelongsTo<IsoNonconformity, $this> */
    public function nonconformity(): BelongsTo
    {
        return $this->belongsTo(IsoNonconformity::class, 'iso_nonconformity_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
