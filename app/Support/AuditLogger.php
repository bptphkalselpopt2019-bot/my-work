<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public static function log(string $action, string $description, ?Model $model = null, array $old = [], array $new = []): void
    {
        /** @var User|null $user */
        $user = Auth::user();

        $modelType = null;
        $modelId = null;

        if ($model !== null && ! AuditLog::isAllowedModelType($model::class)) {
            throw new \InvalidArgumentException('Refusing to log non-canonical model type: '.$model::class);
        }

        if ($model !== null && $model->exists) {
            $modelType = $model::class;
            $modelId = $model->getKey();
        }

        AuditLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'event' => $action,
            'model_type' => $modelType,
            'model_id' => $modelId,
            'description' => $description,
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip_address' => request()->ip(),
            'target_type' => $modelType,
            'target_id' => $modelId,
        ]);
    }
}
