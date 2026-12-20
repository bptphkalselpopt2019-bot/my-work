<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    public const MODEL_NAMESPACE = 'App\\Models\\';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saving(function (AuditLog $log): void {
            if ($log->model_type !== null && ! self::isAllowedModelType($log->model_type)) {
                throw new \InvalidArgumentException('Invalid audit model_type: '.(string) $log->model_type);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'actor_role_snapshot' => 'array',
            'actor_scope_snapshot' => 'array',
            'metadata' => 'array',
        ];
    }

    public static function isAllowedModelType(?string $type): bool
    {
        return is_string($type)
            && str_starts_with($type, self::MODEL_NAMESPACE)
            && class_exists($type)
            && is_subclass_of($type, Model::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function target(): MorphTo
    {
        return $this->morphTo('model', 'model_type', 'model_id');
    }
}
