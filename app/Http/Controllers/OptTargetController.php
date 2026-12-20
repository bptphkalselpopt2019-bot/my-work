<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\OptTarget;
use App\Models\PestisidaOpt;
use App\Models\PesticideRequest;
use App\Support\AuditLogger;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OptTargetController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'type', 'commodity_id', 'status']);

        $targets = OptTarget::query()
            ->with(['commodityLinks:id,code,name,group_name'])
            ->withCount([
                'pesticideRelations as verified_products_count' => fn ($query) => $query
                    ->where('verification_status', 'terverifikasi'),
                'pesticideRelations as products_count',
            ])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('scientific_name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['commodity_id'] ?? null, fn ($query, $id) => $query->whereHas(
                'commodityLinks',
                fn ($builder) => $builder->where('commodities.id', (int) $id),
            ))
            ->when(($filters['status'] ?? '') === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? '') === 'nonaktif', fn ($query) => $query->where('is_active', false))
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return Inertia::render('master/opt-targets/index', [
            'targets' => $targets,
            'commodities' => Commodity::active()->orderBy('name')->get(['id', 'name', 'group_name']),
            'types' => OptTarget::TYPES,
            'filters' => $filters,
        ]);
    }

    public function show(OptTarget $optTarget): Response
    {
        $optTarget->load([
            'commodityLinks:id,code,name,group_name,scientific_name',
        ]);

        $relations = PestisidaOpt::query()
            ->where('opt_target_id', $optTarget->id)
            ->with([
                'pesticide' => fn ($query) => $query->with(['category:id,name', 'ingredientLinks:id,name']),
                'commodity:id,code,name',
                'verifier:id,name',
            ])
            ->orderBy('commodity_id')
            ->orderBy('verification_status')
            ->get();

        return Inertia::render('master/opt-targets/show', [
            'optTarget' => $optTarget,
            'relations' => $relations,
            'verifiedCount' => $relations->where('verification_status', 'terverifikasi')->count(),
            'commodities' => $optTarget->commodityLinks,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('master/opt-targets/form', [
            'optTarget' => null,
            'commodities' => Commodity::active()->orderBy('group_name')->orderBy('name')->get([
                'id', 'code', 'name', 'scientific_name', 'group_name',
            ]),
            'types' => OptTarget::TYPES,
        ]);
    }

    public function edit(OptTarget $optTarget): Response
    {
        $optTarget->load('commodityLinks:id');

        return Inertia::render('master/opt-targets/form', [
            'optTarget' => $optTarget,
            'commodities' => Commodity::active()->orderBy('group_name')->orderBy('name')->get([
                'id', 'code', 'name', 'scientific_name', 'group_name',
            ]),
            'types' => OptTarget::TYPES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $target = DB::transaction(function () use ($data) {
            $commodityIds = $data['commodity_ids'] ?? [];
            unset($data['commodity_ids']);

            $data['code'] = $data['code'] ?: $this->generateCode($data['name']);

            $target = OptTarget::create($data);
            $target->commodityLinks()->sync($commodityIds);
            $this->syncCommoditySummary($target);

            return $target;
        });

        AuditLogger::log('opt.created', 'Menambahkan OPT '.$target->name, $target);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data OPT sasaran berhasil ditambahkan.']);

        return to_route('opt-targets.index');
    }

    public function update(Request $request, OptTarget $optTarget)
    {
        $data = $this->validated($request, $optTarget->id);

        DB::transaction(function () use ($optTarget, $data) {
            $commodityIds = $data['commodity_ids'] ?? [];
            unset($data['commodity_ids']);

            $data['code'] = $data['code'] ?: $optTarget->code ?: $this->generateCode($data['name'], $optTarget->id);

            $optTarget->update($data);
            $optTarget->commodityLinks()->sync($commodityIds);
            $this->syncCommoditySummary($optTarget);
        });

        AuditLogger::log('opt.updated', 'Memperbarui OPT '.$optTarget->name, $optTarget);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data OPT sasaran berhasil diperbarui.']);

        return to_route('opt-targets.index');
    }

    public function destroy(OptTarget $optTarget)
    {
        if ($optTarget->pesticideRelations()->exists()
            || PesticideRequest::where('opt_target_id', $optTarget->id)->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'OPT sasaran tidak dapat dihapus karena masih memiliki relasi produk pestisida atau riwayat permohonan. Nonaktifkan OPT sebagai gantinya.',
            ]);

            return back();
        }

        $name = $optTarget->name;
        $optTarget->commodityLinks()->detach();
        $optTarget->delete();

        AuditLogger::log('opt.deleted', 'Menghapus OPT '.$name);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data OPT sasaran berhasil dihapus.']);

        return back();
    }

    public function export()
    {
        $rows = OptTarget::query()
            ->with('commodityLinks:id,name')
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->map(fn (OptTarget $target) => [
                $target->code,
                $target->name,
                $target->scientific_name,
                $target->type,
                $target->commodityLinks->pluck('name')->implode(', '),
                $target->plant_parts,
                $target->symptoms,
                $target->description,
                $target->is_active ? 'Aktif' : 'Nonaktif',
            ]);

        return Spreadsheet::download(
            'master-opt-'.now()->format('Ymd').'.xlsx',
            ['Kode', 'Nama OPT', 'Nama Ilmiah', 'Jenis', 'Komoditas', 'Bagian Tanaman', 'Gejala', 'Keterangan', 'Status'],
            $rows->all(),
        );
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:4096'],
        ]);

        $rows = Spreadsheet::read($request->file('file'));
        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, &$created, &$updated, &$skipped) {
            $commodityMap = Commodity::query()->get(['id', 'name'])
                ->mapWithKeys(fn (Commodity $commodity) => [mb_strtolower($commodity->name) => $commodity->id]);

            foreach ($rows as $row) {
                $name = trim($this->value($row, ['Nama OPT', 'Nama', 'name']));

                if ($name === '') {
                    $skipped++;

                    continue;
                }

                $code = trim($this->value($row, ['Kode', 'Kode OPT', 'code']));
                $type = $this->normalizeType($this->value($row, ['Jenis', 'Tipe', 'type']));
                $status = strtolower($this->value($row, ['Status', 'status']));
                $commodityNames = $this->split($this->value($row, ['Komoditas', 'commodities']));

                $target = OptTarget::query()
                    ->when($code !== '', fn ($query) => $query->where('code', $code))
                    ->orWhere('name', $name)
                    ->first();

                if (! $target && $code === '') {
                    $code = $this->generateCode($name);
                }

                $payload = [
                    'code' => $code ?: $target?->code ?: $this->generateCode($name),
                    'name' => $name,
                    'scientific_name' => $this->value($row, ['Nama Ilmiah', 'scientific_name']) ?: null,
                    'type' => $type,
                    'plant_parts' => $this->value($row, ['Bagian Tanaman', 'plant_parts']) ?: null,
                    'symptoms' => $this->value($row, ['Gejala', 'symptoms']) ?: null,
                    'description' => $this->value($row, ['Keterangan', 'Deskripsi', 'description']) ?: null,
                    'is_active' => $status !== 'nonaktif',
                ];

                if ($target) {
                    $target->update($payload);
                    $updated++;
                } else {
                    $target = OptTarget::create($payload);
                    $created++;
                }

                $ids = collect($commodityNames)
                    ->map(fn (string $item) => $commodityMap[mb_strtolower($item)] ?? null)
                    ->filter()
                    ->values()
                    ->all();

                if ($ids !== []) {
                    $target->commodityLinks()->sync($ids);
                }

                $this->syncCommoditySummary($target);
            }
        });

        AuditLogger::log('opt.imported', "Impor OPT: {$created} ditambahkan, {$updated} diperbarui, {$skipped} dilewati.");
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Impor OPT selesai: {$created} baru, {$updated} diperbarui, {$skipped} dilewati.",
        ]);

        return back();
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:30', Rule::unique('opt_targets', 'code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:150', Rule::unique('opt_targets', 'name')->ignore($ignoreId)],
            'scientific_name' => ['nullable', 'string', 'max:150'],
            'type' => ['required', Rule::in(OptTarget::TYPES)],
            'plant_parts' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'symptoms' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['boolean'],
            'commodity_ids' => ['array'],
            'commodity_ids.*' => ['integer', 'distinct', 'exists:commodities,id'],
        ]);

        $data['code'] = $data['code'] ? strtoupper(trim($data['code'])) : null;
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }

    private function syncCommoditySummary(OptTarget $target): void
    {
        $target->forceFill([
            'commodities' => $target->commodityLinks()->orderBy('name')->pluck('name')->implode(', '),
        ])->saveQuietly();
    }

    private function generateCode(string $name, ?int $ignoreId = null): string
    {
        $letters = preg_replace('/[^A-Za-z]/', '', $name) ?: 'OPT';
        $base = 'OPT-'.strtoupper(substr($letters, 0, 3));
        $code = $base;
        $counter = 1;

        while (OptTarget::where('code', $code)->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))->exists()) {
            $code = $base.str_pad((string) $counter, 2, '0', STR_PAD_LEFT);
            $counter++;
        }

        return $code;
    }

    private function normalizeType(?string $type): string
    {
        $type = strtolower(trim((string) $type));

        return match (true) {
            str_contains($type, 'penyakit') => 'Penyakit',
            str_contains($type, 'gulma') => 'Gulma',
            str_contains($type, 'hama') => 'Hama',
            default => 'Lainnya',
        };
    }

    /**
     * @return array<int, string>
     */
    private function split(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return [];
        }

        return collect(preg_split('/[,;]+/', $value))
            ->map(fn (string $part) => trim($part))
            ->filter()
            ->values()
            ->all();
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
