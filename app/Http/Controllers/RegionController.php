<?php

namespace App\Http\Controllers;

use App\Models\Region;
use App\Support\AuditLogger;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegionController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'level', 'status']);

        $regions = Region::query()
            ->with('parent:id,name,level')
            ->withCount('children')
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhereHas('parent', fn ($parent) => $parent->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['level'] ?? null, fn ($query, $level) => $query->where('level', $level))
            ->when(($filters['status'] ?? '') === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? '') === 'nonaktif', fn ($query) => $query->where('is_active', false))
            ->orderByRaw(Region::levelOrderSql())
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $counts = Region::query()
            ->selectRaw('level, COUNT(*) as total')
            ->groupBy('level')
            ->pluck('total', 'level');

        $parentOptions = Region::query()
            ->whereIn('level', [
                Region::LEVEL_PROVINSI,
                Region::LEVEL_KABUPATEN,
                Region::LEVEL_KECAMATAN,
            ])
            ->orderByRaw(Region::levelOrderSql())
            ->orderBy('name')
            ->get(['id', 'parent_id', 'level', 'name'])
            ->map(fn (Region $region) => [
                'id' => $region->id,
                'parent_id' => $region->parent_id,
                'level' => $region->level,
                'name' => $region->name,
            ]);

        return Inertia::render('master/regions/index', [
            'regions' => $regions,
            'parentOptions' => $parentOptions,
            'counts' => [
                'total' => (int) $counts->sum(),
                'provinsi' => (int) ($counts['provinsi'] ?? 0),
                'kabupaten' => (int) ($counts['kabupaten'] ?? 0),
                'kecamatan' => (int) ($counts['kecamatan'] ?? 0),
                'desa' => (int) ($counts['desa'] ?? 0),
            ],
            'levels' => Region::LEVELS,
            'parentLevels' => Region::PARENT_LEVELS,
            'filters' => $filters,
        ]);
    }

    public function store(Request $request)
    {
        $region = Region::create($this->validated($request));

        AuditLogger::log('region.created', 'Menambahkan wilayah '.$region->name, $region);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Data wilayah berhasil ditambahkan.',
        ]);

        return back();
    }

    public function update(Request $request, Region $region)
    {
        $data = $this->validated($request, $region);
        $old = $region->only(['parent_id', 'level', 'code', 'name', 'is_active']);

        $region->update($data);

        AuditLogger::log(
            'region.updated',
            'Memperbarui wilayah '.$region->name,
            $region,
            $old,
            $region->only(['parent_id', 'level', 'code', 'name', 'is_active']),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Data wilayah berhasil diperbarui.',
        ]);

        return back();
    }

    public function destroy(Region $region)
    {
        if ($region->children()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Wilayah tidak dapat dihapus karena masih memiliki sub-wilayah. Hapus sub-wilayah terlebih dahulu.',
            ]);

            return back();
        }

        $name = $region->name;
        $region->delete();

        AuditLogger::log('region.deleted', 'Menghapus wilayah '.$name);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Data wilayah berhasil dihapus.',
        ]);

        return back();
    }

    public function export()
    {
        $rows = Region::query()
            ->with('parent:id,name')
            ->orderByRaw(Region::levelOrderSql())
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (Region $region) => [
                $region->level_label,
                $region->code,
                $region->name,
                $region->parent?->name,
                $region->is_active ? 'Aktif' : 'Nonaktif',
            ]);

        return Spreadsheet::download(
            'master-wilayah-'.now()->format('Ymd').'.xlsx',
            ['Tingkat', 'Kode', 'Nama', 'Induk', 'Status'],
            $rows->all(),
        );
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:4096'],
        ]);

        $rows = collect(Spreadsheet::read($request->file('file')))
            ->sortBy(function (array $row) {
                $level = $this->normalizeLevel($this->value($row, ['Tingkat', 'Level', 'level']));
                $order = $level === null ? 99 : array_search($level, array_keys(Region::LEVELS), true);

                return $order === false ? 99 : $order;
            })
            ->values();

        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, &$created, &$updated, &$skipped) {
            foreach ($rows as $row) {
                $level = $this->normalizeLevel($this->value($row, ['Tingkat', 'Level', 'level']));
                $name = trim($this->value($row, ['Nama', 'Nama Wilayah', 'name']));

                if ($level === null || $name === '') {
                    $skipped++;

                    continue;
                }

                $parentLevel = Region::parentLevelFor($level);
                $parentId = null;

                if ($parentLevel !== null) {
                    $parentName = trim($this->value($row, ['Induk', 'Induk Wilayah', 'Parent', 'parent']));
                    $parent = Region::query()
                        ->where('level', $parentLevel)
                        ->where('name', $parentName)
                        ->first();

                    if (! $parent) {
                        $skipped++;

                        continue;
                    }

                    $parentId = $parent->id;
                }

                $existing = Region::query()
                    ->where('level', $level)
                    ->where('name', $name)
                    ->when(
                        $parentId === null,
                        fn ($query) => $query->whereNull('parent_id'),
                        fn ($query) => $query->where('parent_id', $parentId),
                    )
                    ->first();

                $code = strtoupper(trim($this->value($row, ['Kode', 'Kode Wilayah', 'code'])));

                if ($code !== '') {
                    $codeTaken = Region::query()
                        ->where('code', $code)
                        ->when($existing, fn ($query) => $query->whereKeyNot($existing->id))
                        ->exists();

                    if ($codeTaken) {
                        $code = '';
                    }
                }

                $payload = [
                    'parent_id' => $parentId,
                    'level' => $level,
                    'code' => $code !== '' ? $code : null,
                    'name' => $name,
                    'is_active' => strtolower($this->value($row, ['Status', 'status'])) !== 'nonaktif',
                ];

                if ($existing) {
                    $existing->update($payload);
                    $updated++;
                } else {
                    Region::create($payload);
                    $created++;
                }
            }
        });

        AuditLogger::log('region.imported', "Impor wilayah: {$created} ditambahkan, {$updated} diperbarui, {$skipped} dilewati.");

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Impor wilayah selesai: {$created} baru, {$updated} diperbarui, {$skipped} dilewati.",
        ]);

        return back();
    }

    private function validated(Request $request, ?Region $region = null): array
    {
        $data = $request->validate([
            'level' => ['required', Rule::in(array_keys(Region::LEVELS))],
            'code' => ['nullable', 'string', 'max:20', Rule::unique('regions', 'code')->ignore($region?->id)],
            'name' => ['required', 'string', 'max:150'],
            'parent_id' => ['nullable', 'integer', 'exists:regions,id'],
            'is_active' => ['boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        $data['code'] = filled($data['code'] ?? null) ? strtoupper(trim($data['code'])) : null;

        $parentLevel = Region::parentLevelFor($data['level']);

        if ($parentLevel === null) {
            $data['parent_id'] = null;
        } else {
            if (empty($data['parent_id'])) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Induk wilayah wajib dipilih untuk tingkat '.Region::LEVELS[$data['level']].'.',
                ]);
            }

            $parent = Region::find($data['parent_id']);

            if (! $parent || $parent->level !== $parentLevel) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Induk wilayah harus berjenis '.Region::LEVELS[$parentLevel].'.',
                ]);
            }

            if ($region && $this->isSelfOrDescendant($region, $parent)) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Induk wilayah tidak boleh wilayah itu sendiri atau turunannya.',
                ]);
            }
        }

        $duplicate = Region::query()
            ->where('level', $data['level'])
            ->where('name', $data['name'])
            ->when(
                $data['parent_id'] === null,
                fn ($query) => $query->whereNull('parent_id'),
                fn ($query) => $query->where('parent_id', $data['parent_id']),
            )
            ->when($region, fn ($query) => $query->whereKeyNot($region->id))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'name' => 'Nama wilayah sudah terdaftar pada induk yang sama.',
            ]);
        }

        return $data;
    }

    private function isSelfOrDescendant(Region $region, Region $candidateParent): bool
    {
        $current = $candidateParent;
        $guard = 0;

        while ($current !== null && $guard < 25) {
            if ($current->id === $region->id) {
                return true;
            }

            $current = $current->parent;
            $guard++;
        }

        return false;
    }

    private function normalizeLevel(string $value): ?string
    {
        $value = strtolower(trim($value));

        return match (true) {
            str_contains($value, 'provinsi') => Region::LEVEL_PROVINSI,
            str_contains($value, 'kabupaten'),
            str_contains($value, 'kota') => Region::LEVEL_KABUPATEN,
            str_contains($value, 'kecamatan') => Region::LEVEL_KECAMATAN,
            str_contains($value, 'desa'),
            str_contains($value, 'kelurahan') => Region::LEVEL_DESA,
            default => null,
        };
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<int, string>  $keys
     */
    private function value(array $row, array $keys): string
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && trim($row[$key]) !== '') {
                return trim($row[$key]);
            }
        }

        return '';
    }
}
