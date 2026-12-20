<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\MeasurementUnit;
use App\Models\OptTarget;
use App\Models\Pesticide;
use App\Models\PesticideCategory;
use App\Models\PesticideRequestDetail;
use App\Support\AuditLogger;
use App\Support\ImageThumbnail;
use App\Support\SecureUpload;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PesticideController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only([
            'search',
            'category_id',
            'inventory_type',
            'type',
            'active_ingredient',
            'status',
            'registration_status',
            'commodity_id',
            'opt_target_id',
        ]);

        $pesticides = Pesticide::query()
            ->with([
                'category',
                'activeIngredients',
                'commodities:id,name',
                'optTargets:id,name,type',
            ])
            ->withCount('optTargets')
            ->withLedgerStock()
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('trade_name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('active_ingredient', 'like', "%{$search}%")
                        ->orWhere('registration_number', 'like', "%{$search}%")
                        ->orWhereHas('activeIngredients', fn ($builder) => $builder->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('commodities', fn ($builder) => $builder->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('optTargets', fn ($builder) => $builder->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['category_id'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
            ->when($filters['inventory_type'] ?? null, fn ($query, $type) => $query->where('inventory_type', $type))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['active_ingredient'] ?? null, fn ($query, $value) => $query->whereHas(
                'activeIngredients',
                fn ($builder) => $builder->where('name', 'like', "%{$value}%"),
            ))
            ->when($filters['commodity_id'] ?? null, fn ($query, $id) => $query->forCommodity((int) $id))
            ->when($filters['opt_target_id'] ?? null, fn ($query, $id) => $query->forOptTarget((int) $id))
            ->when(($filters['status'] ?? '') === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? '') === 'nonaktif', fn ($query) => $query->where('is_active', false))
            ->when($filters['registration_status'] ?? null, fn ($query, $status) => $query->where('registration_status', $status))
            ->orderBy('trade_name')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('master/pesticides/index', [
            'pesticides' => $pesticides,
            'categories' => PesticideCategory::orderBy('name')->get(['id', 'name', 'code']),
            'commodities' => Commodity::active()->orderBy('name')->get(['id', 'name', 'group_name']),
            'optTargets' => $this->optTargetOptions(),
            'filters' => $filters,
            'types' => Pesticide::query()->whereNotNull('type')->distinct()->orderBy('type')->pluck('type'),
            'inventoryTypes' => Pesticide::INVENTORY_TYPES,
            'registrationStatuses' => Pesticide::REGISTRATION_STATUSES,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('master/pesticides/form', [
            'pesticide' => null,
            'categories' => PesticideCategory::active()->orderBy('name')->get(['id', 'name']),
            'commodities' => Commodity::active()->orderBy('name')->get(['id', 'name', 'group_name']),
            'optTargets' => $this->optTargetOptions(true),
            'measurementUnits' => MeasurementUnit::active()->orderBy('name')->get(['id', 'code', 'name', 'symbol']),
            'inventoryTypes' => Pesticide::INVENTORY_TYPES,
            'registrationStatuses' => Pesticide::REGISTRATION_STATUSES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['photo_path'] = $this->storePhoto($request);

        $ingredients = $data['active_ingredients'] ?? [];
        $commodityIds = $data['commodity_ids'] ?? [];
        $optTargetIds = $data['opt_target_ids'] ?? [];
        $relations = $data['opt_relations'] ?? [];

        unset($data['active_ingredients'], $data['commodity_ids'], $data['opt_target_ids'], $data['opt_relations'], $data['photo']);
        $data = array_merge($data, Pesticide::summarizeIngredients($ingredients));

        $pesticide = DB::transaction(function () use ($data, $ingredients, $relations, $commodityIds, $optTargetIds, $request) {
            $pesticide = Pesticide::create($data);
            $pesticide->syncIngredients($ingredients);
            $this->syncTargets($request, $pesticide, $relations, $commodityIds, $optTargetIds);

            return $pesticide;
        });

        AuditLogger::log('inventory_item.created', 'Menambahkan barang stok '.$pesticide->trade_name, $pesticide);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data barang stok berhasil ditambahkan.']);

        return to_route('pesticides.index');
    }

    public function show(Pesticide $pesticide): Response
    {
        $pesticide->load([
            'category',
            'activeIngredients',
            'ingredientLinks',
            'commodities:id,name',
            'optTargets',
            'optRelations' => fn ($query) => $query->with([
                'commodity:id,code,name,group_name',
                'optTarget:id,code,name,type',
                'verifier:id,name',
            ]),
            'batches' => fn ($q) => $q->withLedgerQuantity()->orderBy('expiry_date'),
        ]);
        $stockSum = $pesticide->totalStock();
        $pesticide->setAttribute('stock_sum', $stockSum);
        $pesticide->batches->each(fn ($batch) => $batch->setAttribute('quantity', $batch->ledgerQuantity()));

        return Inertia::render('master/pesticides/show', [
            'pesticide' => $pesticide,
            'stockSum' => $stockSum,
            'movements' => \App\Models\StockTransactionDetail::with('transaction')
                ->where('pesticide_id', $pesticide->id)
                ->latest('id')->limit(20)->get(),
        ]);
    }

    public function edit(Pesticide $pesticide): Response
    {
        $pesticide->load([
            'activeIngredients',
            'commodities:id',
            'optTargets:id,name,type',
            'optRelations',
        ]);

        $categories = PesticideCategory::active()->orderBy('name')->get(['id', 'name']);
        if ($pesticide->category_id && ! $categories->contains('id', $pesticide->category_id)) {
            $legacyCategory = PesticideCategory::find($pesticide->category_id, ['id', 'name']);
            if ($legacyCategory) {
                $legacyCategory->name .= ' (nonaktif)';
                $categories->push($legacyCategory);
            }
        }

        $commodities = Commodity::active()->orderBy('name')->get(['id', 'name', 'group_name']);
        foreach ($pesticide->commodities as $commodity) {
            if (! $commodities->contains('id', $commodity->id)) {
                $legacyCommodity = Commodity::find($commodity->id, ['id', 'name', 'group_name']);
                if ($legacyCommodity) {
                    $legacyCommodity->name .= ' (nonaktif)';
                    $commodities->push($legacyCommodity);
                }
            }
        }

        return Inertia::render('master/pesticides/form', [
            'pesticide' => $pesticide,
            'categories' => $categories,
            'commodities' => $commodities,
            'optTargets' => $this->optTargetOptions(true, $pesticide),
            'measurementUnits' => MeasurementUnit::active()->orderBy('name')->get(['id', 'code', 'name', 'symbol']),
            'inventoryTypes' => Pesticide::INVENTORY_TYPES,
            'registrationStatuses' => Pesticide::REGISTRATION_STATUSES,
        ]);
    }

    public function update(Request $request, Pesticide $pesticide)
    {
        $data = $this->validated($request, $pesticide->id, [
            'categories' => $pesticide->category_id ? [$pesticide->category_id] : [],
            'commodities' => $pesticide->commodities()->pluck('commodities.id')->all(),
            'opt_targets' => $pesticide->optTargets()->pluck('opt_targets.id')->all(),
        ]);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $this->storePhoto($request);
        }

        $ingredients = $data['active_ingredients'] ?? [];
        $commodityIds = $data['commodity_ids'] ?? [];
        $optTargetIds = $data['opt_target_ids'] ?? [];
        $relations = $data['opt_relations'] ?? [];

        unset($data['active_ingredients'], $data['commodity_ids'], $data['opt_target_ids'], $data['opt_relations'], $data['photo']);
        $data = array_merge($data, Pesticide::summarizeIngredients($ingredients));

        $old = $pesticide->only(['trade_name', 'inventory_type', 'active_ingredient', 'category_id']);
        DB::transaction(function () use ($pesticide, $data, $ingredients, $relations, $commodityIds, $optTargetIds, $request): void {
            $pesticide->update($data);
            $pesticide->syncIngredients($ingredients);
            $this->syncTargets($request, $pesticide, $relations, $commodityIds, $optTargetIds);
        });

        AuditLogger::log('inventory_item.updated', 'Memperbarui barang stok '.$pesticide->trade_name, $pesticide, $old, $pesticide->only(['trade_name', 'inventory_type', 'active_ingredient', 'category_id']));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data barang stok berhasil diperbarui.']);

        return to_route('pesticides.index');
    }

    public function destroy(Pesticide $pesticide)
    {
        if ($pesticide->batches()->exists() || $pesticide->optTargets()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Pestisida tidak dapat dihapus karena masih memiliki batch stok atau relasi OPT. Nonaktifkan produk ini sebagai gantinya.']);

            return back();
        }

        if (PesticideRequestDetail::where('pesticide_id', $pesticide->id)->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Pestisida tidak dapat dihapus karena sudah digunakan pada permohonan.']);

            return back();
        }

        $name = $pesticide->trade_name;
        $pesticide->delete();
        AuditLogger::log('inventory_item.deleted', 'Menghapus barang stok '.$name);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data pestisida berhasil dihapus.']);

        return back();
    }

    public function photo(Request $request, Pesticide $pesticide)
    {
        abort_unless($pesticide->photo_path && Storage::disk('local')->exists($pesticide->photo_path), 404);

        if ($request->has('thumb')) {
            $thumbnail = ImageThumbnail::path($pesticide->photo_path, (int) $request->query('thumb', 320));

            if ($thumbnail !== null) {
                return Storage::disk('local')->response($thumbnail, null, [
                    'Cache-Control' => 'private, max-age=86400, immutable',
                ]);
            }
        }

        return Storage::disk('local')->response($pesticide->photo_path);
    }

    public function print(Request $request)
    {
        $pesticides = Pesticide::with([
            'category',
            'activeIngredients',
            'commodities:id,name',
            'optTargets:id,name',
        ])->orderBy('trade_name')->get();

        return response()->view('print.pesticides', ['pesticides' => $pesticides]);
    }

    public function export(Request $request)
    {
        $rows = Pesticide::with([
            'category',
            'activeIngredients',
            'ingredientLinks',
            'commodities:id,name',
            'optTargets:id,name',
            'optRelations.commodity:id,name',
            'optRelations.optTarget:id,name',
        ])->orderBy('trade_name')->get()->map(function (Pesticide $row) {
            $relations = $row->optRelations
                ->map(fn ($relation) => trim(implode(' / ', array_filter([
                    $relation->commodity?->name,
                    $relation->optTarget?->name,
                    $relation->dose ? trim($relation->dose.' '.$relation->dose_unit) : null,
                ]))))
                ->implode('; ');

            return [
                $row->code,
                $row->trade_name,
                $row->inventoryTypeLabel(),
                $row->activeIngredients->pluck('name')->implode(' + '),
                $row->activeIngredients->pluck('concentration')->filter()->implode(' + '),
                $row->commodities->pluck('name')->implode(', '),
                $row->optTargets->pluck('name')->implode(', '),
                $relations,
                $row->category?->name,
                $row->type,
                $row->formulation,
                $row->manufacturer,
                $row->registration_holder,
                $row->origin_country,
                $row->registration_number,
                $row->registration_date?->format('d-m-Y'),
                $row->registration_expiry_date?->format('d-m-Y'),
                $row->registration_status,
                $row->unit,
                $row->min_stock,
                $row->is_active ? 'Aktif' : 'Nonaktif',
            ];
        });

        return Spreadsheet::download(
            'master-barang-stok-'.now()->format('Ymd').'.xlsx',
            [
                'Kode', 'Nama Barang', 'Jenis Barang', 'Bahan Aktif', 'Konsentrasi', 'Komoditas', 'OPT',
                'Relasi Komoditas/OPT/Dosis', 'Golongan', 'Jenis', 'Formulasi', 'Produsen',
                'Pemegang Pendaftaran', 'Negara Asal', 'No. Pendaftaran', 'Tanggal Pendaftaran',
                'Masa Berlaku', 'Status Pendaftaran', 'Satuan', 'Stok Minimum', 'Status Produk',
            ],
            $rows->all(),
        );
    }

    /**
     * @param  array<string, array<int, int>>  $legacyIds
     */
    private function validated(Request $request, ?int $ignoreId = null, array $legacyIds = []): array
    {
        $activeOrCurrent = function (string $table, string $key) use ($legacyIds) {
            $current = $legacyIds[$key] ?? [];

            return Rule::exists($table, 'id')->where(function ($query) use ($current): void {
                $query->where('is_active', true);
                if ($current !== []) {
                    $query->orWhereIn('id', $current);
                }
            });
        };

        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('pesticides', 'code')->ignore($ignoreId)],
            'trade_name' => ['required', 'string', 'max:150'],
            'inventory_type' => ['required', Rule::in(array_keys(Pesticide::INVENTORY_TYPES))],
            'active_ingredients' => [
                Rule::requiredIf($request->input('inventory_type') === 'pestisida'),
                'array',
                'min:'.($request->input('inventory_type') === 'pestisida' ? '1' : '0'),
            ],
            'active_ingredients.*.name' => ['required', 'string', 'max:150'],
            'active_ingredients.*.concentration' => ['nullable', 'string', 'max:80'],
            'category_id' => ['required', $activeOrCurrent('pesticide_categories', 'categories')],
            'type' => ['nullable', 'string', 'max:80'],
            'formulation' => ['nullable', 'string', 'max:50'],
            'manufacturer' => ['nullable', 'string', 'max:150'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'registration_holder' => ['nullable', 'string', 'max:150'],
            'origin_country' => ['nullable', 'string', 'max:100'],
            'registration_date' => ['nullable', 'date'],
            'registration_expiry_date' => ['nullable', 'date'],
            'registration_status' => ['nullable', Rule::in(Pesticide::REGISTRATION_STATUSES)],
            'reference_source' => ['nullable', 'string'],
            'unit' => ['required', 'string', 'max:30'],
            'measurement_unit_id' => ['nullable', 'integer', 'exists:measurement_units,id'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'commodity_ids' => ['array'],
            'commodity_ids.*' => [$activeOrCurrent('commodities', 'commodities')],
            'opt_target_ids' => ['array'],
            'opt_target_ids.*' => [$activeOrCurrent('opt_targets', 'opt_targets')],
            'opt_relations' => ['array'],
            'opt_relations.*.commodity_id' => ['required', $activeOrCurrent('commodities', 'commodities')],
            'opt_relations.*.opt_target_id' => ['required', $activeOrCurrent('opt_targets', 'opt_targets')],
            'opt_relations.*.dose' => ['nullable', 'string', 'max:100'],
            'opt_relations.*.dose_unit' => ['nullable', 'string', 'max:50'],
            'opt_relations.*.application_method' => ['nullable', 'string', 'max:150'],
            'opt_relations.*.usage_notes' => ['nullable', 'string'],
            'opt_relations.*.reference_source' => ['nullable', 'string'],
            'opt_relations.*.verification_status' => ['required', Rule::in(\App\Models\PestisidaOpt::VERIFICATION_STATUSES)],
        ]);

        unset($data['photo']);
        $data['active_ingredients'] ??= [];
        if ($data['inventory_type'] !== 'pestisida') {
            $data['active_ingredients'] = [];
            $data['commodity_ids'] = [];
            $data['opt_target_ids'] = [];
            $data['opt_relations'] = [];
        }
        $data['is_active'] = $request->boolean('is_active');
        $data['min_stock'] = $data['min_stock'] ?? 0;
        $data['registration_status'] = $data['registration_status'] ?? 'belum_diverifikasi';

        $unit = ! empty($data['measurement_unit_id'] ?? null)
            ? MeasurementUnit::find((int) $data['measurement_unit_id'])
            : MeasurementUnit::resolve((string) $data['unit']);

        if ($unit) {
            $data['unit'] = $unit->code;
            $data['measurement_unit_id'] = $unit->id;
        }

        $this->validateOptRelations($data['opt_relations'] ?? []);

        return $data;
    }

    /**
     * @param  array<int, array<string, mixed>>  $relations
     */
    private function validateOptRelations(array $relations): void
    {
        $messages = Pesticide::optRelationErrors($relations);

        if ($messages !== []) {
            throw ValidationException::withMessages($messages);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $relations
     * @param  array<int, int|string>  $commodityIds
     * @param  array<int, int|string>  $optTargetIds
     */
    private function syncTargets(Request $request, Pesticide $pesticide, array $relations, array $commodityIds, array $optTargetIds): void
    {
        if ($request->has('opt_relations')) {
            $pesticide->syncOptRelations($relations, $commodityIds, $optTargetIds);

            return;
        }

        // Legacy target-only payloads still produce canonical pestisida_opt
        // rows, but do not invent a komoditas_opt master link.
        $pesticide->syncOptRelations(
            Pesticide::relationsFromTargets($commodityIds, $optTargetIds),
            $commodityIds,
            $optTargetIds,
            false,
        );
    }

    private function optTargetOptions(bool $activeOnly = false, ?Pesticide $pesticide = null)
    {
        $options = OptTarget::query()
            ->when($activeOnly, fn ($query) => $query->active())
            ->with('commodityLinks:id')
            ->orderBy('type')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'type'])
            ->each(fn (OptTarget $target) => $target->setAttribute(
                'commodity_ids',
                $target->commodityLinks->pluck('id')->all(),
            ))
            ->makeHidden('commodityLinks');

        if ($pesticide) {
            foreach ($pesticide->optTargets as $target) {
                if ($options->contains('id', $target->id)) {
                    continue;
                }

                $legacy = OptTarget::find($target->id, ['id', 'code', 'name', 'type']);
                if (! $legacy) {
                    continue;
                }

                $legacy->name .= ' (nonaktif)';
                $legacy->setAttribute('commodity_ids', $legacy->commodityLinks()->pluck('id')->all());
                $legacy->setHidden(['commodityLinks']);
                $options->push($legacy);
            }
        }

        return $options;
    }

    private function storePhoto(Request $request): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }

        return SecureUpload::store($request->file('photo'), 'pesticides');
    }
}
