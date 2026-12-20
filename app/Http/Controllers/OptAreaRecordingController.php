<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\OptAreaRecord;
use App\Models\OptTarget;
use App\Models\Region;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\MasterData\MasterLinks;
use App\Support\OptAreaImporter;
use App\Support\Spreadsheet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OptAreaRecordingController extends Controller
{
    private const IMPORT_SESSION_KEY = 'opt_area_import';

    private const SORTABLE_COLUMNS = [
        'id' => 'opt_area_records.id',
        'year' => 'opt_area_records.year',
        'month' => 'opt_area_records.month',
        'period' => 'opt_area_records.period',
        'category' => 'opt_area_records.category',
        'area_unit' => 'opt_area_records.area_unit',
        'created_at' => 'opt_area_records.created_at',
        'lss_light' => 'opt_area_records.lss_light',
        'lss_medium' => 'opt_area_records.lss_medium',
        'lss_heavy' => 'opt_area_records.lss_heavy',
        'lss_puso' => 'opt_area_records.lss_puso',
        'controlled_area' => 'opt_area_records.controlled_area',
        'harvested_area' => 'opt_area_records.harvested_area',
        'lts_light' => 'opt_area_records.lts_light',
        'lts_medium' => 'opt_area_records.lts_medium',
        'lts_heavy' => 'opt_area_records.lts_heavy',
        'lts_puso' => 'opt_area_records.lts_puso',
        'lp_eradication' => 'opt_area_records.lp_eradication',
        'lp_chemical' => 'opt_area_records.lp_chemical',
        'lp_other' => 'opt_area_records.lp_other',
        'lp_biological' => 'opt_area_records.lp_biological',
        'lks_light' => 'opt_area_records.lks_light',
        'lks_medium' => 'opt_area_records.lks_medium',
        'lks_heavy' => 'opt_area_records.lks_heavy',
        'lks_puso' => 'opt_area_records.lks_puso',
        'provinsi' => '(SELECT name FROM regions WHERE id = opt_area_records.provinsi_id)',
        'kabupaten' => '(SELECT name FROM regions WHERE id = opt_area_records.kabupaten_id)',
        'kecamatan' => '(SELECT name FROM regions WHERE id = opt_area_records.kecamatan_id)',
        'desa' => '(SELECT name FROM regions WHERE id = opt_area_records.desa_id)',
        'commodity' => '(SELECT name FROM commodities WHERE id = opt_area_records.commodity_id)',
        'opt' => '(SELECT name FROM opt_targets WHERE id = opt_area_records.opt_target_id)',
    ];

    private const RECAP_GROUPS = [
        'kabupaten' => 'Kabupaten/Kota',
        'kecamatan' => 'Kecamatan',
        'desa' => 'Desa',
        'month' => 'Bulan',
        'year' => 'Tahun',
        'period' => 'Periode',
        'category' => 'Kategori',
        'commodity' => 'Komoditas',
        'opt' => 'Jenis OPT',
    ];

    public function index(Request $request): Response
    {
        $filters = $this->validateFilters($request);
        $perPage = (int) ($filters['per_page'] ?? 25);
        $sort = $filters['sort'] ?? 'year';
        $direction = $filters['direction'] ?? 'desc';

        $records = $this->filteredQuery($filters, $sort, $direction, $request)
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (OptAreaRecord $record) => $this->formatRecord($record));

        return Inertia::render('opt-area-recap/index', [
            'records' => $records,
            'filters' => $this->formatFilters($filters),
            'master' => $this->masterOptions(),
            ...$this->masterIntegrationProps($request),
            'canManage' => $this->canManage($request),
            'stats' => [
                'total' => OptAreaRecord::count(),
                'units' => OptAreaRecord::query()->distinct()->orderBy('area_unit')->pluck('area_unit')->all(),
            ],
            'importPreview' => $request->session()->get(self::IMPORT_SESSION_KEY.'.preview'),
            'importToken' => $request->session()->get(self::IMPORT_SESSION_KEY.'.token'),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('opt-area-recap/create', [
            'record' => null,
            'master' => $this->masterOptions(),
            ...$this->masterIntegrationProps($request),
            'canManage' => $this->canManage($request),
            'duplicateCheckUrl' => '/pendataan-opt/cek-duplikat',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $attributes = $this->resolveManualData($request);
        $this->assertNoDuplicate($attributes);

        /** @var User $user */
        $user = $request->user();

        try {
            $record = DB::transaction(function () use ($attributes, $user) {
                $attributes['created_by'] = $user->id;
                $attributes['updated_by'] = $user->id;

                return OptAreaRecord::query()->create($attributes);
            });
        } catch (QueryException $exception) {
            $this->throwDuplicateException($exception);
        }

        AuditLogger::log('opt_area.created', 'Membuat pendataan OPT '.$record->id, $record, [], $record->toArray());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data pendataan OPT berhasil disimpan.']);

        return to_route('opt-area-recap.show', $record);
    }

    public function show(Request $request, OptAreaRecord $optAreaRecord): Response
    {
        $optAreaRecord->load([
            'provinsi:id,name,level,code',
            'kabupaten:id,name,level,code',
            'kecamatan:id,name,level',
            'desa:id,name,level',
            'commodity:id,name,group_name',
            'optTarget:id,name,type',
            'creator:id,name',
            'updater:id,name',
        ]);

        return Inertia::render('opt-area-recap/show', [
            'record' => $this->formatRecord($optAreaRecord),
            'canManage' => $this->canManageRecord($request, $optAreaRecord),
        ]);
    }

    public function edit(Request $request, OptAreaRecord $optAreaRecord): Response
    {
        $this->assertCanManageRecord($request, $optAreaRecord);
        $optAreaRecord->load([
            'provinsi:id,name,level,code',
            'kabupaten:id,name,level,code',
            'kecamatan:id,name,level',
            'desa:id,name,level',
            'commodity:id,name,group_name',
            'optTarget:id,name,type',
        ]);

        return Inertia::render('opt-area-recap/create', [
            'record' => $this->formatRecord($optAreaRecord),
            'master' => $this->masterOptions(),
            ...$this->masterIntegrationProps($request),
            'canManage' => true,
            'duplicateCheckUrl' => '/pendataan-opt/cek-duplikat',
        ]);
    }

    public function update(Request $request, OptAreaRecord $optAreaRecord): RedirectResponse
    {
        $this->assertCanManageRecord($request, $optAreaRecord);
        $attributes = $this->resolveManualData($request, $optAreaRecord->id);
        $this->assertNoDuplicate($attributes, $optAreaRecord->id);

        /** @var User $user */
        $user = $request->user();
        $old = $optAreaRecord->toArray();
        $attributes['updated_by'] = $user->id;

        try {
            $optAreaRecord->fill($attributes);
            $optAreaRecord->save();
        } catch (QueryException $exception) {
            $this->throwDuplicateException($exception);
        }

        AuditLogger::log('opt_area.updated', 'Memperbarui pendataan OPT '.$optAreaRecord->id, $optAreaRecord, $old, $optAreaRecord->toArray());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data pendataan OPT berhasil diperbarui.']);

        return to_route('opt-area-recap.show', $optAreaRecord);
    }

    public function destroy(Request $request, OptAreaRecord $optAreaRecord): RedirectResponse
    {
        $this->assertCanManageRecord($request, $optAreaRecord);
        $old = $optAreaRecord->toArray();
        $id = $optAreaRecord->id;
        $optAreaRecord->delete();

        AuditLogger::log('opt_area.deleted', 'Menghapus pendataan OPT '.$id, null, $old, []);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data pendataan OPT berhasil dihapus.']);

        return to_route('opt-area-recap.index');
    }

    public function duplicateCheck(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), $this->manualRules((int) $request->input('exclude_id') ?: null));

        if ($validator->fails()) {
            return response()->json(['duplicate' => false, 'errors' => $validator->errors()->toArray()]);
        }

        try {
            $attributes = $this->resolveAttributes($validator->validated());
        } catch (ValidationException $exception) {
            return response()->json(['duplicate' => false, 'errors' => $exception->errors()]);
        }

        $excludeId = (int) $request->input('exclude_id') ?: null;
        $existing = $this->findDuplicate($attributes, $excludeId);

        return response()->json([
            'duplicate' => (bool) $existing,
            'record' => $existing ? [
                'id' => $existing->id,
                'label' => $this->recordLabel($existing),
                'url' => route('opt-area-recap.show', $existing),
                'edit_url' => route('opt-area-recap.edit', $existing),
            ] : null,
        ]);
    }

    public function template(): StreamedResponse
    {
        return Spreadsheet::download(
            'templat-pendataan-luas-opt.xlsx',
            OptAreaRecord::HEADERS,
            [],
        );
    }

    public function preview(Request $request): RedirectResponse
    {
        // Pratinjau dapat memproses hingga 5.000 baris; beri ruang di luar batas default 30 detik.
        set_time_limit(300);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt,html,htm', 'max:10240'],
        ]);

        $result = app(OptAreaImporter::class)->preview($request->file('file'));
        $token = bin2hex(random_bytes(16));

        $request->session()->put(self::IMPORT_SESSION_KEY, [
            'token' => $token,
            'preview' => [
                'token' => $token,
                'rows' => $result['rows'],
                'summary' => $result['summary'],
                'file_name' => $request->file('file')->getClientOriginalName(),
            ],
        ]);

        Inertia::flash('toast', [
            'type' => $result['summary']['error'] > 0 ? 'warning' : 'info',
            'message' => 'Pratinjau siap diperiksa. Periksa penanda baris sebelum menyimpan.',
        ]);

        return to_route('opt-area-recap.index');
    }

    public function import(Request $request): RedirectResponse
    {
        // Penyimpanan dilakukan dalam satu transaksi untuk seluruh baris valid.
        set_time_limit(300);

        $data = $request->validate([
            'token' => ['required', 'string'],
            'duplicate_strategy' => ['required', 'in:skip,update'],
        ]);

        $session = $request->session()->get(self::IMPORT_SESSION_KEY);

        if (! $session || $session['token'] !== $data['token'] || ! isset($session['preview']['rows'])) {
            throw ValidationException::withMessages([
                'file' => 'Pratinjau unggahan tidak ditemukan atau sudah kedaluwarsa. Unggah kembali berkas.',
            ]);
        }

        /** @var User $user */
        $user = $request->user();
        $importer = app(OptAreaImporter::class);
        $summary = $importer->persist($session['preview']['rows'], $data['duplicate_strategy'], $user);

        $request->session()->forget(self::IMPORT_SESSION_KEY);

        Inertia::flash('toast', [
            'type' => $summary['invalid'] > 0 || $summary['duplicates'] > 0 ? 'warning' : 'success',
            'message' => sprintf(
                'Impor selesai: %d berhasil, %d diperbarui, %d duplikat dilewati, %d gagal.',
                $summary['created'],
                $summary['updated'],
                $summary['duplicates'],
                $summary['invalid'],
            ),
        ]);
        Inertia::flash('importSummary', $summary);

        return to_route('opt-area-recap.index');
    }

    public function errorReport(Request $request): StreamedResponse
    {
        $token = (string) $request->query('token', '');
        $session = $request->session()->get(self::IMPORT_SESSION_KEY);

        if (! $session || $token === '' || $session['token'] !== $token) {
            abort(404, 'Laporan kesalahan tidak ditemukan.');
        }

        [$headers, $rows] = app(OptAreaImporter::class)
            ->errorReportRows($session['preview']['rows']);

        return Spreadsheet::download('laporan-kesalahan-pendataan-opt.xlsx', $headers, $rows);
    }

    public function cancelImport(Request $request): RedirectResponse
    {
        $request->session()->forget(self::IMPORT_SESSION_KEY);
        Inertia::flash('toast', ['type' => 'info', 'message' => 'Pratinjau unggahan dibatalkan.']);

        return to_route('opt-area-recap.index');
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validateFilters($request);
        $records = $this->filteredQuery($filters, 'year', 'desc', $request)->get();

        return Spreadsheet::download(
            'pendataan-luas-opt-'.now()->format('Ymd-His').'.xlsx',
            OptAreaRecord::HEADERS,
            $records->map(fn (OptAreaRecord $record) => $this->exportRow($record))->all(),
        );
    }

    public function recap(Request $request): Response
    {
        $filters = $this->validateFilters($request);
        $groupBy = (string) ($filters['group_by'] ?? 'kabupaten');
        $records = $this->filteredQuery($filters, 'year', 'desc', $request)->get();

        /** @var array<string, array<string, mixed>> $rows */
        $rows = [];
        /** @var array<string, array<string, mixed>> $totalsByUnit */
        $totalsByUnit = [];

        foreach ($records as $record) {
            $unit = $record->area_unit ?: '-';
            $key = $this->recapKey($record, $groupBy).'|'.$unit;
            $totals = $record->totals();

            if (! isset($rows[$key])) {
                $rows[$key] = [
                    'key' => $key,
                    'label' => $this->recapLabel($record, $groupBy),
                    'satuan' => $unit,
                    'records' => 0,
                    ...array_map(fn () => 0.0, $totals),
                ];
            }

            $rows[$key]['records']++;
            foreach ($totals as $name => $value) {
                $rows[$key][$name] += $value;
            }

            if (! isset($totalsByUnit[$unit])) {
                $totalsByUnit[$unit] = [
                    'satuan' => $unit,
                    'records' => 0,
                    ...array_map(fn () => 0.0, $totals),
                ];
            }

            $totalsByUnit[$unit]['records']++;
            foreach ($totals as $name => $value) {
                $totalsByUnit[$unit][$name] += $value;
            }
        }

        $rows = array_values($rows);
        usort($rows, fn (array $left, array $right): int => strcmp((string) $left['label'], (string) $right['label']));

        $totalsByUnit = array_values($totalsByUnit);
        usort($totalsByUnit, fn (array $left, array $right): int => strcmp((string) $left['satuan'], (string) $right['satuan']));

        return Inertia::render('opt-area-recap/recap', [
            'rows' => $rows,
            'totalsByUnit' => $totalsByUnit,
            'filters' => $this->formatFilters($filters),
            'groupBy' => $groupBy,
            'groupOptions' => self::RECAP_GROUPS,
            'master' => $this->masterOptions(),
            'stats' => ['records' => $records->count(), 'groups' => count($rows)],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<OptAreaRecord>
     */
    private function filteredQuery(array $filters, string $sort = 'year', string $direction = 'desc', ?Request $request = null): Builder
    {
        $column = self::SORTABLE_COLUMNS[$sort] ?? 'opt_area_records.year';
        $direction = strtolower($direction) === 'asc' ? 'asc' : 'desc';

        $query = OptAreaRecord::query()
            ->with([
                'provinsi:id,name,level,code',
                'kabupaten:id,name,level,code',
                'kecamatan:id,name,level',
                'desa:id,name,level',
                'commodity:id,name,group_name',
                'optTarget:id,name,type',
                'creator:id,name',
                'updater:id,name',
            ])
            ->when($filters['provinsi_id'] ?? null, fn (Builder $query, $id) => $query->where('opt_area_records.provinsi_id', $id))
            ->when($filters['kabupaten_id'] ?? null, fn (Builder $query, $id) => $query->where('opt_area_records.kabupaten_id', $id))
            ->when($filters['kecamatan_id'] ?? null, fn (Builder $query, $id) => $query->where('opt_area_records.kecamatan_id', $id))
            ->when($filters['desa_id'] ?? null, fn (Builder $query, $id) => $query->where('opt_area_records.desa_id', $id))
            ->when($filters['month'] ?? null, fn (Builder $query, $value) => $query->where('opt_area_records.month', $value))
            ->when($filters['year'] ?? null, fn (Builder $query, $value) => $query->where('opt_area_records.year', $value))
            ->when($filters['period'] ?? null, fn (Builder $query, $value) => $query->where('opt_area_records.period', $value))
            ->when($filters['category'] ?? null, fn (Builder $query, $value) => $query->where('opt_area_records.category', $value))
            ->when($filters['commodity_id'] ?? null, fn (Builder $query, $value) => $query->where('opt_area_records.commodity_id', $value))
            ->when($filters['opt_target_id'] ?? null, fn (Builder $query, $value) => $query->where('opt_area_records.opt_target_id', $value))
            ->when($filters['area_unit'] ?? null, fn (Builder $query, $value) => $query->where('opt_area_records.area_unit', $value))
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('opt_area_records.kode_kabupaten', 'like', "%{$search}%")
                        ->orWhere('opt_area_records.category', 'like', "%{$search}%")
                        ->orWhereHas('provinsi', fn (Builder $region) => $region->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('kabupaten', fn (Builder $region) => $region->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('kecamatan', fn (Builder $region) => $region->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('desa', fn (Builder $region) => $region->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('commodity', fn (Builder $commodity) => $commodity->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('optTarget', fn (Builder $target) => $target->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy($column, $direction)
            ->when($sort !== 'id', fn (Builder $query) => $query->orderByDesc('opt_area_records.id'));

        if ($request) {
            $user = $request->user();
            $auth = app(\App\Support\Authorization\AuthorizationService::class);
            $canViewAll = $auth->can($user, 'reports.area.view_all');
            $canViewScope = $auth->can($user, 'reports.area.view_scope');
            $query->visibleTo($user, $canViewAll, $canViewScope);
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateFilters(Request $request): array
    {
        return $request->validate([
            'provinsi_id' => ['nullable', 'integer', 'exists:regions,id'],
            'kabupaten_id' => ['nullable', 'integer', 'exists:regions,id'],
            'kecamatan_id' => ['nullable', 'integer', 'exists:regions,id'],
            'desa_id' => ['nullable', 'integer', 'exists:regions,id'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'period' => ['nullable', 'in:I,II'],
            'category' => ['nullable', 'in:'.implode(',', Commodity::GROUPS)],
            'commodity_id' => ['nullable', 'integer', 'exists:commodities,id'],
            'opt_target_id' => ['nullable', 'integer', 'exists:opt_targets,id'],
            'area_unit' => ['nullable', 'in:Ha,m²'],
            'search' => ['nullable', 'string', 'max:150'],
            'sort' => ['nullable', 'in:'.implode(',', array_keys(self::SORTABLE_COLUMNS))],
            'direction' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'in:10,25,50,100,200'],
            'group_by' => ['nullable', 'in:'.implode(',', array_keys(self::RECAP_GROUPS))],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function formatFilters(array $filters): array
    {
        $formatted = [];

        foreach ($filters as $key => $value) {
            $formatted[$key] = is_scalar($value) ? (string) $value : $value;
        }

        $formatted['per_page'] ??= '25';
        $formatted['sort'] ??= 'year';
        $formatted['direction'] ??= 'desc';
        $formatted['group_by'] ??= 'kabupaten';

        return $formatted;
    }

    /** @return array<string, mixed> */
    private function masterIntegrationProps(Request $request): array
    {
        return [
            'masterLinks' => MasterLinks::for([
                'regions',
                'commodities',
                'opt-targets',
                'measurement-units',
            ]),
            'canManageMaster' => $request->user()->isAdmin(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function masterOptions(): array
    {
        $commodities = Commodity::query()->active()->orderBy('name')->get(['id', 'name', 'group_name']);
        $optTargets = OptTarget::query()->active()->with('commodityLinks:id')->orderBy('name')->get(['id', 'name', 'type'])
            ->map(fn (OptTarget $target) => [
                'id' => $target->id,
                'name' => $target->name,
                'type' => $target->type,
                'commodity_ids' => $target->commodityLinks->pluck('id')->all(),
            ]);
        $regions = Region::query()->active()
            ->orderByRaw("CASE level WHEN 'provinsi' THEN 1 WHEN 'kabupaten' THEN 2 WHEN 'kecamatan' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get(['id', 'parent_id', 'level', 'name', 'code']);

        return [
            'commodities' => $commodities,
            'optTargets' => $optTargets,
            'regions' => $regions,
            'years' => OptAreaRecord::query()->distinct()->orderByDesc('year')->pluck('year')->all(),
            'months' => collect(OptAreaRecord::MONTHS)->map(fn (string $label, int $number) => [
                'value' => $number,
                'label' => $label,
            ])->values()->all(),
            'periods' => [OptAreaRecord::PERIOD_I, OptAreaRecord::PERIOD_II],
            'categories' => Commodity::GROUPS,
            'units' => [OptAreaRecord::UNIT_HECTARE, OptAreaRecord::UNIT_SQUARE_METER],
            'groupOptions' => self::RECAP_GROUPS,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function manualRules(?int $ignoreId = null): array
    {
        return [
            'provinsi_id' => ['required', 'integer', 'exists:regions,id'],
            'kabupaten_id' => ['required', 'integer', 'exists:regions,id'],
            'kode_kabupaten' => ['nullable', 'string', 'max:50'],
            'kecamatan_id' => ['required', 'integer', 'exists:regions,id'],
            'desa_id' => ['required', 'integer', 'exists:regions,id'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'month' => ['required', 'integer', 'between:1,12'],
            'period' => ['required', 'in:I,II'],
            'category' => ['required', 'in:'.implode(',', Commodity::GROUPS)],
            'commodity_id' => ['required', 'integer', 'exists:commodities,id'],
            'area_unit' => ['required', 'in:Ha,m²'],
            'opt_target_id' => ['required', 'integer', 'exists:opt_targets,id'],
            ...collect(OptAreaRecord::NUMERIC_FIELDS)->mapWithKeys(fn (string $field) => [
                $field => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            ])->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveManualData(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate($this->manualRules($ignoreId));

        // Saat mengedit transaksi lama, master yang sedang dipakai transaksi
        // tersebut tetap diterima meski sudah dinonaktifkan (active-or-current).
        $current = $ignoreId !== null
            ? OptAreaRecord::query()->find($ignoreId)
            : null;

        return $this->resolveAttributes($data, $current);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function resolveAttributes(array $data, ?OptAreaRecord $current = null): array
    {
        $region = function (string $level, mixed $id, mixed $currentId) {
            return Region::query()
                ->where('level', $level)
                ->where(function ($query) use ($currentId) {
                    $query->where('is_active', true);

                    if ($currentId !== null) {
                        $query->orWhere('id', $currentId);
                    }
                })
                ->find((int) $id);
        };

        $provinsi = $region(Region::LEVEL_PROVINSI, $data['provinsi_id'], $current?->provinsi_id);
        $kabupaten = $region(Region::LEVEL_KABUPATEN, $data['kabupaten_id'], $current?->kabupaten_id);
        $kecamatan = $region(Region::LEVEL_KECAMATAN, $data['kecamatan_id'], $current?->kecamatan_id);
        $desa = $region(Region::LEVEL_DESA, $data['desa_id'], $current?->desa_id);

        if (! $provinsi || ! $kabupaten || ! $kecamatan || ! $desa
            || $kabupaten->parent_id !== $provinsi->id
            || $kecamatan->parent_id !== $kabupaten->id
            || $desa->parent_id !== $kecamatan->id) {
            throw ValidationException::withMessages([
                'desa_id' => 'Wilayah provinsi, kabupaten, kecamatan, dan desa tidak sesuai dengan hierarki master wilayah.',
            ]);
        }

        $commodity = Commodity::query()
            ->where(function ($query) use ($current) {
                $query->where('is_active', true);

                if ($current !== null) {
                    $query->orWhere('id', $current->commodity_id);
                }
            })
            ->find((int) $data['commodity_id']);

        $optTarget = OptTarget::query()
            ->where(function ($query) use ($current) {
                $query->where('is_active', true);

                if ($current !== null) {
                    $query->orWhere('id', $current->opt_target_id);
                }
            })
            ->find((int) $data['opt_target_id']);

        if (! $commodity) {
            throw ValidationException::withMessages(['commodity_id' => 'Komoditas tidak aktif atau tidak ditemukan.']);
        }

        if (! $optTarget) {
            throw ValidationException::withMessages([
                'opt_target_id' => 'Jenis OPT tidak aktif atau tidak ditemukan.',
            ]);
        }

        // Hubungan komoditas-OPT dan kategori tidak dipaksakan karena data hasil
        // impor boleh memakai komoditas/OPT yang belum terhubung di master.
        $attributes = [
            'provinsi_id' => $provinsi->id,
            'kabupaten_id' => $kabupaten->id,
            'kode_kabupaten' => ($data['kode_kabupaten'] ?? null) ?: $kabupaten->code,
            'kecamatan_id' => $kecamatan->id,
            'desa_id' => $desa->id,
            'year' => (int) $data['year'],
            'month' => (int) $data['month'],
            'period' => $data['period'],
            'category' => $data['category'],
            'commodity_id' => $commodity->id,
            'area_unit' => $data['area_unit'],
            'opt_target_id' => $optTarget->id,
        ];

        foreach (OptAreaRecord::NUMERIC_FIELDS as $field) {
            $value = $data[$field] ?? null;
            $attributes[$field] = $value === null || $value === '' ? null : (string) $value;
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function assertNoDuplicate(array $attributes, ?int $ignoreId = null): void
    {
        if ($this->findDuplicate($attributes, $ignoreId)) {
            throw ValidationException::withMessages([
                'duplicate' => 'Data dengan kombinasi wilayah, periode, kategori, komoditas, satuan, dan jenis OPT ini sudah ada. Lihat atau edit data yang sudah tersimpan.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function findDuplicate(array $attributes, ?int $ignoreId = null): ?OptAreaRecord
    {
        return OptAreaRecord::query()
            ->where($this->duplicateWhere($attributes))
            ->when($ignoreId, fn (Builder $query, int $id) => $query->whereKeyNot($id))
            ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function duplicateWhere(array $attributes): array
    {
        return array_intersect_key($attributes, array_flip([
            'provinsi_id', 'kabupaten_id', 'kecamatan_id', 'desa_id',
            'year', 'month', 'period', 'category', 'commodity_id',
            'area_unit', 'opt_target_id',
        ]));
    }

    private function throwDuplicateException(QueryException $exception): never
    {
        throw ValidationException::withMessages([
            'duplicate' => str_contains($exception->getMessage(), 'opt_area_records_duplicate_key')
                ? 'Data dengan kombinasi wilayah, periode, kategori, komoditas, satuan, dan jenis OPT ini sudah ada.'
                : 'Data gagal disimpan. Periksa kembali nilai yang dimasukkan.',
        ]);
    }

    private function canManage(Request $request): bool
    {
        $user = $request->user();
        $auth = app(\App\Support\Authorization\AuthorizationService::class);

        return $auth->can($user, 'reports.area.create')
            || $auth->can($user, 'reports.area.update')
            || $auth->can($user, 'reports.area.view_all');
    }

    private function canManageRecord(Request $request, OptAreaRecord $record): bool
    {
        $user = $request->user();
        $auth = app(\App\Support\Authorization\AuthorizationService::class);
        $scope = app(\App\Support\Authorization\ScopeService::class);

        // Preserve legacy ownership/verification semantics until RBAC is enforced.
        if (! ($auth->rbacEnabled() && $auth->rbacEnforce())) {
            return $user->isAdmin()
                || $user->canVerifyReports()
                || (int) $record->created_by === (int) $user->id;
        }

        if ($auth->can($user, 'reports.area.view_all')) {
            return $scope->canAccessRegionIds($user, $record->kabupaten_id, $record->kecamatan_id, $record->desa_id);
        }

        if ($auth->can($user, 'reports.area.update')) {
            if ((int) $record->created_by === (int) $user->id) {
                return true;
            }

            return $auth->can($user, 'reports.area.view_scope')
                && $scope->canAccessRegionIds($user, $record->kabupaten_id, $record->kecamatan_id, $record->desa_id);
        }

        return false;
    }

    private function assertCanManageRecord(Request $request, OptAreaRecord $record): void
    {
        abort_unless($this->canManageRecord($request, $record), 403, 'Anda tidak memiliki akses untuk mengubah data ini.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRecord(OptAreaRecord $record): array
    {
        $numeric = [];

        foreach (OptAreaRecord::NUMERIC_FIELDS as $field) {
            $numeric[$field] = $record->{$field} === null ? null : (float) $record->{$field};
        }

        return [
            'id' => $record->id,
            'provinsi_id' => $record->provinsi_id,
            'kabupaten_id' => $record->kabupaten_id,
            'kecamatan_id' => $record->kecamatan_id,
            'desa_id' => $record->desa_id,
            'provinsi' => $record->provinsi?->name,
            'kabupaten' => $record->kabupaten?->name,
            'kode_kabupaten' => $record->kode_kabupaten ?? $record->kabupaten?->code,
            'kecamatan' => $record->kecamatan?->name,
            'desa' => $record->desa?->name,
            'year' => $record->year,
            'month' => $record->month,
            'month_label' => OptAreaRecord::MONTHS[$record->month] ?? (string) $record->month,
            'period' => $record->period,
            'category' => $record->category,
            'commodity_id' => $record->commodity_id,
            'commodity' => $record->commodity?->name,
            'area_unit' => $record->area_unit,
            'opt_target_id' => $record->opt_target_id,
            'opt' => $record->optTarget?->name,
            ...$numeric,
            'totals' => $record->totals(),
            'created_by_name' => $record->creator?->name,
            'updated_by_name' => $record->updater?->name,
            'created_at' => $record->created_at?->toIso8601String(),
            'updated_at' => $record->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private function exportRow(OptAreaRecord $record): array
    {
        return [
            $record->provinsi->name ?? '',
            $record->kabupaten->name ?? '',
            $record->kode_kabupaten ?? $record->kabupaten->code ?? '',
            $record->kecamatan->name ?? '',
            $record->desa->name ?? '',
            OptAreaRecord::MONTHS[$record->month] ?? $record->month,
            $record->year,
            $record->period,
            $record->category,
            $record->commodity->name ?? '',
            $record->area_unit,
            $record->optTarget->name ?? '',
            ...array_map(
                fn (string $field) => $record->{$field} === null ? '' : (string) $record->{$field},
                OptAreaRecord::NUMERIC_FIELDS,
            ),
        ];
    }

    private function recapKey(OptAreaRecord $record, string $groupBy): string
    {
        return match ($groupBy) {
            'kecamatan' => (string) $record->kecamatan_id,
            'desa' => (string) $record->desa_id,
            'month' => (string) $record->month,
            'year' => (string) $record->year,
            'period' => (string) $record->period,
            'category' => (string) $record->category,
            'commodity' => (string) $record->commodity_id,
            'opt' => (string) $record->opt_target_id,
            default => (string) $record->kabupaten_id,
        };
    }

    private function recapLabel(OptAreaRecord $record, string $groupBy): string
    {
        return match ($groupBy) {
            'kecamatan' => $record->kecamatan->name ?? '—',
            'desa' => $record->desa->name ?? '—',
            'month' => OptAreaRecord::MONTHS[$record->month] ?? (string) $record->month,
            'year' => (string) $record->year,
            'period' => 'Periode '.$record->period,
            'category' => $record->category,
            'commodity' => $record->commodity->name ?? '—',
            'opt' => $record->optTarget->name ?? '—',
            default => $record->kabupaten->name ?? '—',
        };
    }

    private function recordLabel(OptAreaRecord $record): string
    {
        return implode(' · ', array_filter([
            $record->kabupaten?->name,
            $record->kecamatan?->name,
            $record->desa?->name,
            ($record->month ? OptAreaRecord::MONTHS[$record->month] : null).' '.$record->year,
            'Periode '.$record->period,
            $record->commodity?->name,
            $record->optTarget?->name,
        ]));
    }
}
