<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\StoreMasterDataRequest;
use App\Http\Requests\MasterData\UpdateMasterDataRequest;
use App\Http\Requests\MasterData\UpdateMasterStatusRequest;
use App\Models\AuditLog;
use App\Support\AuditLogger;
use App\Support\MasterData\MasterResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class ApiController extends Controller
{
    public function index(Request $request, string $resource): JsonResponse
    {
        $modelClass = MasterResource::modelClass($resource);
        $paginationInput = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);
        $filters = $request->only(['search', 'status', 'level', 'group_name', 'type', 'role', 'dimension']);

        $query = $modelClass::query()
            ->withCount(MasterResource::countRelations($resource))
            ->when($filters['search'] ?? null, function ($query, string $search) use ($resource): void {
                $query->where(function ($query) use ($search, $resource): void {
                    foreach (MasterResource::searchColumns($resource) as $column) {
                        $query->orWhere($column, 'like', "%{$search}%");
                    }
                });
            })
            ->when(($filters['status'] ?? '') === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? '') === 'nonaktif', fn ($query) => $query->where('is_active', false))
            ->when($resource === MasterResource::REGIONS, function ($query) use ($filters): void {
                if (filled($filters['level'] ?? null)) {
                    $query->where('level', $filters['level']);
                }
            })
            ->when(filled($filters['group_name'] ?? null) && $resource === MasterResource::COMMODITIES, fn ($query) => $query->where('group_name', $filters['group_name']))
            ->when(filled($filters['type'] ?? null) && $resource === MasterResource::OPT_TARGETS, fn ($query) => $query->where('type', $filters['type']))
            ->when(filled($filters['role'] ?? null) && $resource === MasterResource::USERS, fn ($query) => $query->where('role', $filters['role']))
            ->when(filled($filters['dimension'] ?? null) && $resource === MasterResource::MEASUREMENT_UNITS, fn ($query) => $query->where('dimension', $filters['dimension']))
            ->orderBy(MasterResource::orderColumn($resource));

        $paginator = $query->paginate((int) ($paginationInput['per_page'] ?? 15))
            ->withQueryString();

        return response()->json([
            MasterResource::collectionKey($resource) => $paginator->getCollection()->values(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'filters' => $filters,
        ]);
    }

    /**
     * Riwayat per record dengan filter dan pagination server-side. AuditLog
     * sudah menyimpan model_type/model_id sejak 9.8A sehingga tidak ada tabel
     * riwayat baru yang diperlukan.
     */
    public function history(Request $request, string $resource, string $record): JsonResponse
    {
        $model = $this->find($resource, $record);
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:100'],
            'user_id' => ['nullable', 'integer', 'min:1'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = AuditLog::query()
            ->with('user')
            ->where('model_type', $model::class)
            ->where('model_id', $model->getKey())
            ->when(filled($filters['action'] ?? null), fn ($query) => $query->where('action', 'like', $filters['action'].'%'))
            ->when(filled($filters['user_id'] ?? null), fn ($query) => $query->where('user_id', $filters['user_id']))
            ->when(filled($filters['from'] ?? null), fn ($query) => $query->whereDate('created_at', '>=', $filters['from']))
            ->when(filled($filters['to'] ?? null), fn ($query) => $query->whereDate('created_at', '<=', $filters['to']));

        $logs = $query->latest()
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        return response()->json([
            'data' => $logs->getCollection()->map(fn (AuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'description' => $log->description,
                'actor' => $log->user?->name ?? 'Sistem',
                'created_at' => $log->created_at?->toISOString(),
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
            ])->all(),
            'current_page' => $logs->currentPage(),
            'last_page' => $logs->lastPage(),
            'per_page' => $logs->perPage(),
            'total' => $logs->total(),
            'filters' => array_filter([
                'action' => $filters['action'] ?? null,
                'user_id' => isset($filters['user_id']) ? (int) $filters['user_id'] : null,
                'from' => $filters['from'] ?? null,
                'to' => $filters['to'] ?? null,
            ]),
        ]);
    }

    public function show(string $resource, string $record): JsonResponse
    {
        $model = $this->find($resource, $record);

        return response()->json([
            MasterResource::itemKey($resource) => $model,
            'dependencies' => MasterResource::blockers($model),
        ]);
    }

    public function store(StoreMasterDataRequest $request, string $resource): JsonResponse
    {
        $validated = $request->validated();
        $data = MasterResource::prepareForSave(
            $resource,
            MasterResource::normalize($resource, $validated),
        );
        $modelClass = MasterResource::modelClass($resource);
        $model = DB::transaction(function () use ($resource, $modelClass, $data, $validated) {
            $model = $modelClass::create($data);
            MasterResource::afterSave($resource, $model, $validated, true);

            return $model;
        });

        AuditLogger::log(
            MasterResource::auditAction($resource, 'created'),
            'Menambahkan '.strtolower(MasterResource::label($resource)).' '.$this->displayName($model),
            $model,
            [],
            $model->only(MasterResource::snapshotFields($resource)),
        );

        return response()->json([
            MasterResource::itemKey($resource) => $model,
            'message' => MasterResource::label($resource).' berhasil ditambahkan.',
        ], 201);
    }

    public function update(UpdateMasterDataRequest $request, string $resource, string $record): JsonResponse
    {
        $model = $this->find($resource, $record);
        $validated = $request->validated();
        $data = MasterResource::prepareForSave(
            $resource,
            MasterResource::normalize($resource, $validated),
            $model,
        );
        $old = $model->only(MasterResource::snapshotFields($resource));
        DB::transaction(function () use ($resource, $model, $data, $validated): void {
            $model->update($data);
            MasterResource::afterSave($resource, $model, $validated);
        });

        AuditLogger::log(
            MasterResource::auditAction($resource, 'updated'),
            'Memperbarui '.strtolower(MasterResource::label($resource)).' '.$this->displayName($model),
            $model,
            $old,
            $model->only(MasterResource::snapshotFields($resource)),
        );

        return response()->json([
            MasterResource::itemKey($resource) => $model,
            'message' => MasterResource::label($resource).' berhasil diperbarui.',
        ]);
    }

    public function status(UpdateMasterStatusRequest $request, string $resource, string $record): JsonResponse
    {
        $model = $this->find($resource, $record);
        $old = $model->only(MasterResource::snapshotFields($resource));
        $isActive = $request->boolean('is_active');

        if ($resource === MasterResource::USERS && $model->getKey() === $request->user()?->getKey() && ! $isActive) {
            return response()->json([
                'message' => 'Akun sendiri tidak dapat dinonaktifkan.',
            ], 409);
        }

        $model->setAttribute('is_active', $isActive);
        $model->save();

        AuditLogger::log(
            MasterResource::auditAction($resource, 'status_updated'),
            'Mengubah status '.strtolower(MasterResource::label($resource)).' '.$this->displayName($model)
                .' menjadi '.($isActive ? 'aktif' : 'nonaktif'),
            $model,
            $old,
            $model->only(MasterResource::snapshotFields($resource)),
        );

        return response()->json([
            MasterResource::itemKey($resource) => $model,
            'message' => 'Status '.strtolower(MasterResource::label($resource)).' berhasil diperbarui.',
        ]);
    }

    public function destroy(string $resource, string $record): JsonResponse
    {
        $model = $this->find($resource, $record);
        $blockers = MasterResource::blockers($model, request()->user()?->getKey());

        if ($blockers !== []) {
            return response()->json([
                'message' => MasterResource::label($resource).' tidak dapat dihapus karena masih digunakan oleh '.implode(', ', $blockers).'. Nonaktifkan sebagai gantinya.',
                'dependencies' => $blockers,
            ], 409);
        }

        $old = $model->only(MasterResource::snapshotFields($resource));
        $name = $this->displayName($model);
        $model->delete();

        AuditLogger::log(
            MasterResource::auditAction($resource, 'deleted'),
            'Menghapus '.strtolower(MasterResource::label($resource)).' '.$name,
            null,
            $old,
        );

        return response()->json([
            'message' => MasterResource::label($resource).' berhasil dihapus.',
        ]);
    }

    private function find(string $resource, string $record): Model
    {
        $modelClass = MasterResource::modelClass($resource);

        return $modelClass::query()->findOrFail($record);
    }

    private function displayName(Model $model): string
    {
        return (string) ($model->getAttribute('name') ?: $model->getKey());
    }
}
