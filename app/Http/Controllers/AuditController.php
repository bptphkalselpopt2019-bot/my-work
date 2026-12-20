<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'model_type' => ['nullable', 'string', 'max:150'],
            'model_id' => ['nullable', 'integer', 'min:1'],
            'action' => ['nullable', 'string', 'max:100'],
            'user_id' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);

        $paginator = AuditLog::query()
            ->with('user')
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('description', 'like', "%{$search}%")
                        ->orWhere('action', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['model_type'] ?? null, fn ($query, $type) => $query->where('model_type', $type))
            ->when($filters['model_id'] ?? null, fn ($query, $id) => $query->where('model_id', $id))
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', 'like', $action.'%'))
            ->when($filters['user_id'] ?? null, fn ($query, $id) => $query->where('user_id', $id))
            ->latest()
            ->paginate((int) ($filters['per_page'] ?? 20))
            ->withQueryString();

        // 9.10B.2: batch-load target per model_type agar tidak ada find() per baris.
        $targets = self::resolveTargets($paginator->items());

        $logs = $paginator->through(function (AuditLog $log) use ($targets): array {
            $target = $targets[self::targetKey($log->model_type, $log->model_id)] ?? null;

            return [
                'id' => $log->id,
                'user' => $log->user,
                'action' => $log->action,
                'description' => $log->description,
                'model_type' => $log->model_type,
                'model_id' => $log->model_id,
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
                'ip_address' => $log->ip_address,
                'created_at' => $log->created_at?->toISOString(),
                'target_exists' => $target !== null,
                'target_label' => $target ? self::targetLabel($target) : 'Target tidak tersedia/arsip',
            ];
        });

        if (isset($filters['model_id'])) {
            $filters['model_id'] = (int) $filters['model_id'];
        }
        if (isset($filters['user_id'])) {
            $filters['user_id'] = (int) $filters['user_id'];
        }
        if (isset($filters['per_page'])) {
            $filters['per_page'] = (int) $filters['per_page'];
        }

        return Inertia::render('audit/index', [
            'logs' => $logs,
            'filters' => $filters,
        ]);
    }

    private static function targetKey(?string $type, mixed $id): string
    {
        return (string) $type.'|'.(string) $id;
    }

    /** @param list<AuditLog> $logs */
    private static function resolveTargets(array $logs): array
    {
        $idsByType = [];

        foreach ($logs as $log) {
            $type = $log->model_type;
            $id = $log->model_id;

            if ($type === null || $id === null || ! AuditLog::isAllowedModelType($type)) {
                continue;
            }

            $idsByType[$type][$id] = $id;
        }

        $targets = [];

        foreach ($idsByType as $type => $ids) {
            foreach ($type::query()->whereIn('id', $ids)->get() as $target) {
                $targets[self::targetKey($type, $target->getKey())] = $target;
            }
        }

        return $targets;
    }

    private static function targetLabel(Model $target): string
    {
        foreach (['name', 'title', 'trade_name', 'number', 'request_number', 'audit_code', 'event_code', 'code'] as $attribute) {
            $value = $target->getAttribute($attribute);

            if (is_scalar($value) && trim((string) $value) !== '') {
                return (string) $value;
            }
        }

        return '#'.$target->getKey();
    }
}
