<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $activity_documentation_id
 * @property int|null $monitored_by
 * @property Carbon $monitoring_date
 * @property string $result
 * @property bool $follow_up_required
 * @property string|null $follow_up
 * @property array<int, array{path: string, name: string}> $attachments
 */
class ActivityMonitoring extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'monitoring_date' => 'date',
            'follow_up_required' => 'boolean',
            'attachments' => 'array',
        ];
    }

    /** @return BelongsTo<ActivityDocumentation, $this> */
    public function activityDocumentation(): BelongsTo
    {
        return $this->belongsTo(ActivityDocumentation::class);
    }

    /** @return BelongsTo<User, $this> */
    public function monitorer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'monitored_by');
    }
}
