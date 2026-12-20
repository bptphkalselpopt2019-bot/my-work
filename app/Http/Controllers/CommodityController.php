<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\PesticideRequest;
use App\Models\PestisidaOpt;
use App\Support\AuditLogger;
use App\Support\ImageThumbnail;
use App\Support\SecureUpload;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CommodityController extends Controller
{
    private const IMPORT_HEADERS = [
        'Kode',
        'Nama Komoditas',
        'Nama Ilmiah',
        'Kategori',
        'Populasi per Ha',
        'Keterangan',
        'Status',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'group_name', 'status']);

        $commodities = Commodity::query()
            ->withCount(['optTargets', 'pesticides'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('scientific_name', 'like', "%{$search}%");
                });
            })
            ->when($filters['group_name'] ?? null, fn ($query, $group) => $query->where('group_name', $group))
            ->when(($filters['status'] ?? '') === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? '') === 'nonaktif', fn ($query) => $query->where('is_active', false))
            ->orderBy('group_name')
            ->orderBy('name')
            ->get();

        return Inertia::render('master/commodities/index', [
            'commodities' => $commodities,
            'groups' => Commodity::GROUPS,
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('master/commodities/form', [
            'commodity' => null,
            'groups' => Commodity::GROUPS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        if ($request->hasFile('image')) {
            $data['image_path'] = SecureUpload::store($request->file('image'), 'commodities');
        }

        unset($data['image']);

        $commodity = Commodity::create($data);

        AuditLogger::log('commodity.created', 'Menambahkan komoditas '.$commodity->name, $commodity);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data komoditas berhasil ditambahkan.']);

        return to_route('commodities.index');
    }

    public function edit(Commodity $commodity): Response
    {
        return Inertia::render('master/commodities/form', [
            'commodity' => $commodity,
            'groups' => Commodity::GROUPS,
        ]);
    }

    public function show(Commodity $commodity): Response
    {
        $commodity->load([
            'optTargets:id,code,name,scientific_name,type,is_active',
            'pesticides' => fn ($query) => $query
                ->select([
                    'pesticides.id',
                    'pesticides.code',
                    'pesticides.trade_name',
                    'pesticides.active_ingredient',
                    'pesticides.concentration',
                    'pesticides.registration_number',
                    'pesticides.registration_status',
                    'pesticides.category_id',
                    'pesticides.is_active',
                ])
                ->with('category:id,name'),
        ]);

        $relations = PestisidaOpt::query()
            ->where('commodity_id', $commodity->id)
            ->with([
                'pesticide:id,code,trade_name,registration_number,registration_status,category_id,is_active',
                'pesticide.category:id,name',
                'optTarget:id,name,type',
                'verifier:id,name',
            ])
            ->orderBy('opt_target_id')
            ->get();

        return Inertia::render('master/commodities/show', [
            'commodity' => $commodity,
            'optTargets' => $commodity->optTargets,
            'pesticides' => $commodity->pesticides,
            'relations' => $relations,
            'stats' => [
                'optTargets' => $commodity->optTargets->count(),
                'pesticides' => $commodity->pesticides->count(),
                'usageReferences' => $relations->count(),
                'verifiedReferences' => $relations->where('verification_status', 'terverifikasi')->count(),
            ],
        ]);
    }

    public function update(Request $request, Commodity $commodity)
    {
        $data = $this->validated($request, $commodity->id);

        if ($request->hasFile('image')) {
            if ($commodity->image_path) {
                Storage::disk('local')->delete($commodity->image_path);
            }

            $data['image_path'] = SecureUpload::store($request->file('image'), 'commodities');
        }

        unset($data['image']);

        $old = $commodity->only(['code', 'name', 'group_name', 'is_active']);
        $commodity->update($data);

        AuditLogger::log('commodity.updated', 'Memperbarui komoditas '.$commodity->name, $commodity, $old, $commodity->only(['code', 'name', 'group_name', 'is_active']));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data komoditas berhasil diperbarui.']);

        return to_route('commodities.index');
    }

    public function destroy(Commodity $commodity)
    {
        if ($commodity->optTargets()->exists()
            || $commodity->pesticides()->exists()
            || PestisidaOpt::where('commodity_id', $commodity->id)->exists()
            || PesticideRequest::where('commodity_id', $commodity->id)->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Komoditas tidak dapat dihapus karena masih terhubung dengan OPT, pestisida, atau permohonan. Nonaktifkan komoditas sebagai gantinya.',
            ]);

            return back();
        }

        if ($commodity->image_path) {
            Storage::disk('local')->delete($commodity->image_path);
        }

        $name = $commodity->name;
        $commodity->delete();

        AuditLogger::log('commodity.deleted', 'Menghapus komoditas '.$name);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data komoditas berhasil dihapus.']);

        return back();
    }

    public function photo(Request $request, Commodity $commodity)
    {
        abort_unless($commodity->image_path && Storage::disk('local')->exists($commodity->image_path), 404);

        $headers = ['Cache-Control' => 'private, max-age=86400, immutable'];

        if ($request->has('thumb')) {
            $thumbnail = ImageThumbnail::path($commodity->image_path, (int) $request->query('thumb', 320));

            if ($thumbnail !== null) {
                return Storage::disk('local')->response($thumbnail, null, $headers);
            }
        }

        return Storage::disk('local')->response($commodity->image_path, null, $headers);
    }

    public function export()
    {
        $rows = Commodity::query()
            ->with('optTargets:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (Commodity $commodity) => [
                $commodity->code,
                $commodity->name,
                $commodity->scientific_name,
                $commodity->group_name,
                $commodity->population_per_ha,
                $commodity->optTargets->pluck('name')->implode(', '),
                $commodity->description,
                $commodity->image_path ? 'Ada' : 'Tidak ada',
                $commodity->is_active ? 'Aktif' : 'Nonaktif',
            ]);

        return Spreadsheet::download(
            'master-komoditas-'.now()->format('Ymd').'.xlsx',
            ['Kode', 'Nama Komoditas', 'Nama Ilmiah', 'Kategori', 'Populasi per Ha', 'OPT Terkait', 'Keterangan', 'Gambar', 'Status'],
            $rows->all(),
        );
    }

    public function importTemplate()
    {
        return Spreadsheet::download(
            'template-impor-komoditas.xlsx',
            self::IMPORT_HEADERS,
            [],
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
            foreach ($rows as $row) {
                $name = trim($this->value($row, ['Nama Komoditas', 'Nama', 'name']));

                if ($name === '') {
                    $skipped++;

                    continue;
                }

                $code = trim($this->value($row, ['Kode', 'Kode Komoditas', 'code']));
                $group = $this->normalizeGroup($this->value($row, ['Kategori', 'Kelompok', 'Kelompok Komoditas', 'group_name']));
                $status = strtolower($this->value($row, ['Status', 'status']));
                $population = $this->value($row, ['Populasi per Ha', 'Populasi/ha', 'population_per_ha']);

                if ($code === '') {
                    $code = $this->generateCode($name);
                }

                $commodity = Commodity::query()
                    ->when($code !== '', fn ($query) => $query->where('code', $code))
                    ->orWhere('name', $name)
                    ->first();

                $payload = [
                    'code' => $code,
                    'name' => $name,
                    'scientific_name' => $this->value($row, ['Nama Ilmiah', 'Nama Latin', 'scientific_name']) ?: null,
                    'group_name' => $group,
                    'population_per_ha' => $population !== ''
                        ? (float) str_replace(['.', ','], ['', '.'], preg_replace('/[^0-9.,]/', '', $population))
                        : null,
                    'description' => $this->value($row, ['Keterangan', 'Deskripsi', 'description']) ?: null,
                    'is_active' => $status !== 'nonaktif',
                ];

                if ($commodity) {
                    $commodity->update($payload);
                    $updated++;
                } else {
                    Commodity::create($payload);
                    $created++;
                }
            }
        });

        AuditLogger::log('commodity.imported', "Impor komoditas: {$created} ditambahkan, {$updated} diperbarui, {$skipped} dilewati.");
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Impor komoditas selesai: {$created} baru, {$updated} diperbarui, {$skipped} dilewati.",
        ]);

        return back();
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('commodities', 'code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:150', Rule::unique('commodities', 'name')->ignore($ignoreId)],
            'scientific_name' => ['nullable', 'string', 'max:150'],
            'group_name' => ['required', Rule::in(Commodity::GROUPS)],
            'population_per_ha' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        $data['code'] = strtoupper(trim($data['code']));

        return $data;
    }

    private function normalizeGroup(?string $group): string
    {
        $group = strtolower(trim((string) $group));

        return match (true) {
            str_contains($group, 'pangan') => 'Pangan',
            str_contains($group, 'perkebunan') => 'Perkebunan',
            default => 'Hortikultura',
        };
    }

    private function generateCode(string $name): string
    {
        $letters = preg_replace('/[^A-Za-z]/', '', $name) ?: 'KOM';
        $base = strtoupper(substr($letters, 0, 3));
        $code = $base;
        $counter = 1;

        while (Commodity::where('code', $code)->exists()) {
            $code = $base.str_pad((string) $counter, 2, '0', STR_PAD_LEFT);
            $counter++;
        }

        return $code;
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
