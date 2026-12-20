<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\OptAttackReport;
use App\Models\OptTarget;
use App\Models\Region;
use App\Models\User;
use App\Support\MasterData\MasterLinks;
use App\Support\SecureUpload;
use App\Support\Spreadsheet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OptReportController extends Controller
{
    private const MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    private const SEVERITIES = ['light', 'medium', 'heavy', 'puso'];

    private const EXPORT_HEADERS = [
        'Tahun',
        'Bulan',
        'Periode',
        'Kabupaten',
        'Kecamatan',
        'Desa',
        'Komoditi',
        'Varietas',
        'Umur Tanaman (Hari)',
        'Luas Tanam',
        'Satuan Luas',
        'Jenis OPT',
        'Sisa Ringan',
        'Sisa Sedang',
        'Sisa Berat',
        'Sisa Puso',
        'Terkendali',
        'Panen',
        'Tambah Ringan',
        'Tambah Sedang',
        'Tambah Berat',
        'Tambah Puso',
        'Pengendalian Pestisida Sintetik',
        'Pengendalian Agens Hayati',
        'Pengendalian Cara Lain',
        'Pengendalian Eradikasi',
        'Koordinat',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'period' => ['nullable', 'in:I,II'],
            'kabupaten_id' => ['nullable', 'integer', 'exists:regions,id'],
            'kecamatan_id' => ['nullable', 'integer', 'exists:regions,id'],
            'search' => ['nullable', 'string', 'max:120'],
            'per_page' => ['nullable', 'integer', 'in:10,25,50,100,200'],
        ]);

        $perPage = (int) ($filters['per_page'] ?? 25);
        $reports = $this->filteredReportsQuery($request, $filters)
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (OptAttackReport $report) => $this->formatReport($report, $request->user()));

        $auth = app(\App\Support\Authorization\AuthorizationService::class);
        $user = $request->user();

        return Inertia::render('opt-report-recap/index', [
            'reports' => $reports,
            'canVerifyReports' => $auth->can($user, 'reports.opt.verify'),
            'filters' => [
                'year' => $filters['year'] ?? '',
                'month' => $filters['month'] ?? '',
                'period' => $filters['period'] ?? '',
                'kabupaten_id' => $filters['kabupaten_id'] ?? '',
                'kecamatan_id' => $filters['kecamatan_id'] ?? '',
                'search' => $filters['search'] ?? '',
                'per_page' => $perPage,
            ],
            'years' => OptAttackReport::query()
                ->visibleTo($user, $auth->can($user, 'reports.opt.view_all'), $auth->can($user, 'reports.opt.view_scope'))
                ->distinct()
                ->orderByDesc('year')
                ->pluck('year'),
            'regions' => Region::query()
                ->active()
                ->whereIn('level', [Region::LEVEL_KABUPATEN, Region::LEVEL_KECAMATAN])
                ->orderBy('name')
                ->get(['id', 'parent_id', 'level', 'name']),
        ]);
    }

    private function filteredReportsQuery(Request $request, array $filters): Builder
    {
        $user = $request->user();
        $auth = app(\App\Support\Authorization\AuthorizationService::class);
        $canViewAll = $auth->can($user, 'reports.opt.view_all');
        $canViewScope = $auth->can($user, 'reports.opt.view_scope');
        $canVerify = $auth->can($user, 'reports.opt.verify');

        $query = OptAttackReport::query()
            ->with([
                'verifier:id,name',
                'kabupaten:id,name',
                'kecamatan:id,name',
                'desa:id,name',
                'commodity:id,name',
                'optTarget:id,name',
            ])
            ->withCount('activityDocumentations')
            ->visibleTo($user, $canViewAll, $canViewScope);

        // Legacy verifier behavior when SBAC is not enforced: allow broader inspection for verifiers.
        if (! $canViewAll && ! ($auth->rbacEnabled() && $auth->rbacEnforce()) && $canVerify) {
            $query = OptAttackReport::query()
                ->with([
                    'verifier:id,name',
                    'kabupaten:id,name',
                    'kecamatan:id,name',
                    'desa:id,name',
                    'commodity:id,name',
                    'optTarget:id,name',
                ])
                ->withCount('activityDocumentations');
        }

        return $query
            ->when($filters['year'] ?? null, fn (Builder $query, $year) => $query->where('year', $year))
            ->when($filters['month'] ?? null, fn (Builder $query, $month) => $query->where('month', $month))
            ->when($filters['period'] ?? null, fn (Builder $query, $period) => $query->where('period', $period))
            ->when($filters['kabupaten_id'] ?? null, fn (Builder $query, $id) => $query->where('kabupaten_id', $id))
            ->when($filters['kecamatan_id'] ?? null, fn (Builder $query, $id) => $query->where('kecamatan_id', $id))
            ->when($filters['search'] ?? null, function (Builder $query, $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->whereHas('desa', fn (Builder $region) => $region->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('kecamatan', fn (Builder $region) => $region->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('commodity', fn (Builder $commodity) => $commodity->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('optTarget', fn (Builder $target) => $target->where('name', 'like', "%{$search}%"))
                        ->orWhere('variety', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->orderByRaw("CASE period WHEN 'II' THEN 2 ELSE 1 END DESC")
            ->orderByDesc('id');
    }

    public function export(Request $request)
    {
        $filters = $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'period' => ['nullable', 'in:I,II'],
            'kabupaten_id' => ['nullable', 'integer', 'exists:regions,id'],
            'kecamatan_id' => ['nullable', 'integer', 'exists:regions,id'],
            'search' => ['nullable', 'string', 'max:120'],
            'per_page' => ['nullable', 'integer', 'in:10,25,50,100,200'],
        ]);
        $rows = $this->filteredReportsQuery($request, $filters)
            ->get()
            ->map(fn (OptAttackReport $report) => $this->exportRow($report))
            ->all();

        return Spreadsheet::download(
            'rekapitulasi-opt-'.now()->format('Ymd-His').'.xlsx',
            self::EXPORT_HEADERS,
            $rows,
        );
    }

    public function template()
    {
        return Spreadsheet::download(
            'templat-impor-rekapitulasi-opt.xlsx',
            self::EXPORT_HEADERS,
            [],
        );
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
        ]);

        $rows = Spreadsheet::read($request->file('file'));

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'Berkas tidak berisi data laporan.']);
        }

        if (count($rows) > 5000) {
            throw ValidationException::withMessages(['file' => 'Impor dibatasi maksimal 5.000 baris per berkas.']);
        }

        $requiredHeaders = array_slice(self::EXPORT_HEADERS, 0, -1);
        $headers = array_keys($rows[0]);
        $missingHeaders = array_values(array_diff($requiredHeaders, $headers));

        if ($missingHeaders !== []) {
            throw ValidationException::withMessages([
                'file' => 'Kolom berkas tidak sesuai templat. Kolom yang belum ada: '.implode(', ', $missingHeaders).'.',
            ]);
        }

        $rows = collect($rows)
            ->sortBy(fn (array $row) => sprintf(
                '%04d-%02d-%d',
                (int) ($row['Tahun'] ?? 0),
                $this->monthNumber($row['Bulan'] ?? ''),
                strtoupper(trim($row['Periode'] ?? '')) === 'II' ? 2 : 1,
            ))
            ->values();

        $imported = 0;

        DB::transaction(function () use ($request, $rows, &$imported) {
            foreach ($rows as $index => $row) {
                try {
                    $this->importRow($request, $row);
                    $imported++;
                } catch (ValidationException $exception) {
                    $message = collect($exception->errors())->flatten()->first()
                        ?? 'Baris tidak valid.';

                    throw ValidationException::withMessages([
                        'file' => 'Baris '.($index + 2).': '.$message,
                    ]);
                }
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "{$imported} laporan OPT berhasil diimpor dan menunggu pemeriksaan.",
        ]);

        return to_route('opt-report-recap.index');
    }

    /**
     * @param array<string, string> $row
     */
    private function importRow(Request $request, array $row): OptAttackReport
    {
        $month = $this->monthNumber($row['Bulan'] ?? '');
        $period = strtoupper(trim($row['Periode'] ?? ''));
        $kabupaten = $this->findRegionByName($row['Kabupaten'] ?? '', Region::LEVEL_KABUPATEN);
        $kecamatan = $this->findRegionByName($row['Kecamatan'] ?? '', Region::LEVEL_KECAMATAN);
        $desa = $this->findRegionByName($row['Desa'] ?? '', Region::LEVEL_DESA);
        $commodity = Commodity::query()->active()->where('name', trim($row['Komoditi'] ?? ''))->first();
        $optTarget = OptTarget::query()->active()->where('name', trim($row['Jenis OPT'] ?? ''))->first();

        $values = [
            'year' => trim($row['Tahun'] ?? ''),
            'month' => $month,
            'period' => $period,
            'kabupaten_id' => $kabupaten?->id,
            'kecamatan_id' => $kecamatan?->id,
            'desa_id' => $desa?->id,
            'commodity_id' => $commodity?->id,
            'variety' => trim($row['Varietas'] ?? ''),
            'plant_age' => trim($row['Umur Tanaman (Hari)'] ?? '') ?: null,
            'planting_area' => trim($row['Luas Tanam'] ?? ''),
            'area_unit' => trim($row['Satuan Luas'] ?? ''),
            'opt_target_id' => $optTarget?->id,
            'remaining_light_area' => trim($row['Sisa Ringan'] ?? ''),
            'remaining_medium_area' => trim($row['Sisa Sedang'] ?? ''),
            'remaining_heavy_area' => trim($row['Sisa Berat'] ?? ''),
            'remaining_puso_area' => trim($row['Sisa Puso'] ?? ''),
            'controlled_area' => trim($row['Terkendali'] ?? ''),
            'harvested_area' => trim($row['Panen'] ?? ''),
            'added_light_area' => trim($row['Tambah Ringan'] ?? ''),
            'added_medium_area' => trim($row['Tambah Sedang'] ?? ''),
            'added_heavy_area' => trim($row['Tambah Berat'] ?? ''),
            'added_puso_area' => trim($row['Tambah Puso'] ?? ''),
            'control_synthetic_area' => trim($row['Pengendalian Pestisida Sintetik'] ?? '') ?: '0',
            'control_biological_area' => trim($row['Pengendalian Agens Hayati'] ?? '') ?: '0',
            'control_other_area' => trim($row['Pengendalian Cara Lain'] ?? '') ?: '0',
            'control_eradication_area' => trim($row['Pengendalian Eradikasi'] ?? '') ?: '0',
            'coordinates' => trim($row['Koordinat'] ?? '') ?: null,
        ];

        $validated = Validator::make($values, [
            'year' => ['required', 'integer', 'between:2000,2100'],
            'month' => ['required', 'integer', 'between:1,12'],
            'period' => ['required', 'in:I,II'],
            'kabupaten_id' => ['required', 'integer'],
            'kecamatan_id' => ['required', 'integer'],
            'desa_id' => ['required', 'integer'],
            'commodity_id' => ['required', 'integer'],
            'variety' => ['nullable', 'string', 'max:160'],
            'plant_age' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'planting_area' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'area_unit' => ['required', 'in:Ha,m²'],
            'opt_target_id' => ['required', 'integer'],
            'remaining_light_area' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'remaining_medium_area' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'remaining_heavy_area' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'remaining_puso_area' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'controlled_area' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'harvested_area' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'added_light_area' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'added_medium_area' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'added_heavy_area' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'added_puso_area' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'control_synthetic_area' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'control_biological_area' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'control_other_area' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'control_eradication_area' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'coordinates' => ['nullable', 'string', 'max:100'],
        ])->validate();

        $validated['variety'] = trim($validated['variety'] ?? '');
        $regions = $this->validateSelectedMasterData($request, $validated);

        if (! $commodity || ! $optTarget || ! $commodity->optTargets()->whereKey($optTarget->id)->exists()) {
            throw ValidationException::withMessages([
                'opt_target_id' => 'OPT tidak aktif atau tidak terhubung dengan komoditas yang dipilih.',
            ]);
        }

        $previous = $this->previousReportQuery($validated)->lockForUpdate()->first();
        $priorAreas = array_map(
            fn (string $severity) => $previous ? (string) $previous->{"current_{$severity}_area"} : '0.00',
            self::SEVERITIES,
        );
        $priorTotalCents = array_sum(array_map(
            fn (string $area) => $this->cents((float) $area),
            $priorAreas,
        ));

        if ($priorTotalCents > 0) {
            if ($previous->area_unit !== $validated['area_unit']) {
                throw ValidationException::withMessages(['area_unit' => 'Satuan luas harus sama dengan laporan periode sebelumnya.']);
            }

            $remainingTotalCents = array_sum(array_map(
                fn (string $field) => $this->cents((float) $validated[$field]),
                ['remaining_light_area', 'remaining_medium_area', 'remaining_heavy_area', 'remaining_puso_area', 'controlled_area', 'harvested_area'],
            ));

            if ($priorTotalCents !== $remainingTotalCents) {
                throw ValidationException::withMessages(['remaining_light_area' => 'Rekonsiliasi luas sisa, terkendali, dan panen tidak sama dengan keadaan sebelumnya.']);
            }
        }

        if ($this->hasLaterReport($validated)) {
            throw ValidationException::withMessages(['period' => 'Laporan periode yang lebih baru sudah ada; urutan riwayat tidak dapat dilompati.']);
        }

        $alreadyExists = OptAttackReport::query()
            ->where('year', $validated['year'])
            ->where('month', $validated['month'])
            ->where('period', $validated['period'])
            ->where('desa_id', $validated['desa_id'])
            ->where('commodity_id', $validated['commodity_id'])
            ->where('opt_target_id', $validated['opt_target_id'])
            ->where('variety', $validated['variety'])
            ->exists();

        if ($alreadyExists) {
            throw ValidationException::withMessages(['period' => 'Laporan periode tersebut sudah ada.']);
        }

        return OptAttackReport::query()->create([
            'reported_by' => $request->user()->id,
            'year' => $validated['year'],
            'month' => $validated['month'],
            'period' => $validated['period'],
            'kabupaten_id' => $regions['kabupaten']->id,
            'kecamatan_id' => $regions['kecamatan']->id,
            'desa_id' => $regions['desa']->id,
            'commodity_id' => $commodity->id,
            'variety' => $validated['variety'],
            'plant_age' => $validated['plant_age'] ?? null,
            'planting_area' => $validated['planting_area'],
            'area_unit' => $validated['area_unit'],
            'opt_target_id' => $optTarget->id,
            'prior_light_area' => $priorAreas[0],
            'prior_medium_area' => $priorAreas[1],
            'prior_heavy_area' => $priorAreas[2],
            'prior_puso_area' => $priorAreas[3],
            'remaining_light_area' => $validated['remaining_light_area'],
            'remaining_medium_area' => $validated['remaining_medium_area'],
            'remaining_heavy_area' => $validated['remaining_heavy_area'],
            'remaining_puso_area' => $validated['remaining_puso_area'],
            'controlled_area' => $validated['controlled_area'],
            'harvested_area' => $validated['harvested_area'],
            'added_light_area' => $validated['added_light_area'],
            'added_medium_area' => $validated['added_medium_area'],
            'added_heavy_area' => $validated['added_heavy_area'],
            'added_puso_area' => $validated['added_puso_area'],
            'current_light_area' => $this->addAreas($validated['remaining_light_area'], $validated['added_light_area']),
            'current_medium_area' => $this->addAreas($validated['remaining_medium_area'], $validated['added_medium_area']),
            'current_heavy_area' => $this->addAreas($validated['remaining_heavy_area'], $validated['added_heavy_area']),
            'current_puso_area' => $this->addAreas($validated['remaining_puso_area'], $validated['added_puso_area']),
            'control_synthetic_area' => $validated['control_synthetic_area'],
            'control_biological_area' => $validated['control_biological_area'],
            'control_other_area' => $validated['control_other_area'],
            'control_eradication_area' => $validated['control_eradication_area'],
            'coordinates' => $validated['coordinates'],
            'photo_paths' => [],
            'verification_status' => OptAttackReport::VERIFICATION_PENDING,
            'validated_at' => null,
        ]);
    }

    public function create(Request $request): Response
    {
        $commodities = Commodity::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'group_name']);

        $optTargets = OptTarget::query()
            ->active()
            ->with('commodityLinks:id')
            ->orderBy('name')
            ->get(['id', 'name', 'type'])
            ->map(fn (OptTarget $target) => [
                'id' => $target->id,
                'name' => $target->name,
                'type' => $target->type,
                'commodity_ids' => $target->commodityLinks->pluck('id')->all(),
            ]);

        $regions = Region::query()
            ->active()
            ->orderByRaw(Region::levelOrderSql())
            ->orderBy('name')
            ->get(['id', 'parent_id', 'level', 'name']);

        return Inertia::render('opt-report-recap/create', [
            'commodities' => $commodities,
            'optTargets' => $optTargets,
            'regions' => $regions,
            'masterLinks' => MasterLinks::for([
                'regions',
                'commodities',
                'opt-targets',
            ]),
            'canManageMaster' => $request->user()->isAdmin(),
        ]);
    }

    public function previousState(Request $request): JsonResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
            'month' => ['required', 'integer', 'between:1,12'],
            'period' => ['required', 'in:I,II'],
            'desa_id' => ['required', 'integer', 'exists:regions,id'],
            'commodity_id' => ['required', 'integer', 'exists:commodities,id'],
            'opt_target_id' => ['required', 'integer', 'exists:opt_targets,id'],
            'variety' => ['nullable', 'string', 'max:160'],
        ]);

        $desa = Region::query()
            ->active()
            ->where('level', Region::LEVEL_DESA)
            ->with('parent.parent')
            ->findOrFail($data['desa_id']);
        $kecamatan = $desa->parent;
        $kabupaten = $kecamatan?->parent;

        abort_unless(
            $kecamatan
                && $kecamatan->level === Region::LEVEL_KECAMATAN
                && $kabupaten
                && $kabupaten->level === Region::LEVEL_KABUPATEN,
            422,
            'Hierarki wilayah laporan tidak valid.',
        );
        $this->assertUserCanReportInRegion($request, $kabupaten, $kecamatan, $desa);

        $commodity = Commodity::query()->active()->findOrFail($data['commodity_id']);
        $target = OptTarget::query()->active()->findOrFail($data['opt_target_id']);
        abort_unless($commodity->optTargets()->whereKey($target->id)->exists(), 422, 'OPT tidak terhubung dengan komoditas.');

        $report = $this->findPreviousReport($data);
        $state = [
            'exists' => (bool) $report,
            'area_unit' => $report?->area_unit,
        ];

        foreach (self::SEVERITIES as $severity) {
            $state[$severity] = $report
                ? (float) $report->{"current_{$severity}_area"}
                : 0;
        }

        return response()->json($state);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
            'month' => ['required', 'integer', 'between:1,12'],
            'period' => ['required', 'in:I,II'],
            'kabupaten_id' => ['required', 'integer', 'exists:regions,id'],
            'kecamatan_id' => ['required', 'integer', 'exists:regions,id'],
            'desa_id' => ['required', 'integer', 'exists:regions,id'],
            'commodity_id' => ['required', 'integer', 'exists:commodities,id'],
            'variety' => ['nullable', 'string', 'max:160'],
            'plant_age' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'planting_area' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'area_unit' => ['required', 'in:Ha,m²'],
            'opt_target_id' => ['required', 'integer', 'exists:opt_targets,id'],
            'remaining_light_area' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'remaining_medium_area' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'remaining_heavy_area' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'remaining_puso_area' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'controlled_area' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'harvested_area' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'added_light_area' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'added_medium_area' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'added_heavy_area' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'added_puso_area' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'control_synthetic_area' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'control_biological_area' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'control_other_area' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'control_eradication_area' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'coordinates' => ['nullable', 'string', 'max:100'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'max:10240'],
        ]);

        $data['variety'] = trim($data['variety'] ?? '');
        $regions = $this->validateSelectedMasterData($request, $data);
        $commodity = Commodity::query()->active()->find($data['commodity_id']);
        $optTarget = OptTarget::query()->active()->find($data['opt_target_id']);

        if (! $commodity) {
            throw ValidationException::withMessages(['commodity_id' => 'Komoditas tidak aktif atau tidak ditemukan.']);
        }

        if (! $optTarget || ! $commodity->optTargets()->whereKey($data['opt_target_id'])->exists()) {
            throw ValidationException::withMessages(['opt_target_id' => 'OPT harus aktif dan terhubung dengan komoditas yang dipilih.']);
        }

        $previousQuery = $this->previousReportQuery($data);
        $previous = $previousQuery->lockForUpdate()->first();
        $previousAreas = [];

        foreach (self::SEVERITIES as $severity) {
            $previousAreas[$severity] = $previous
                ? (string) $previous->{"current_{$severity}_area"}
                : '0.00';
        }

        $expectedCents = array_sum(array_map(
            fn (string $area) => $this->cents((float) $area),
            $previousAreas,
        ));

        if ($expectedCents > 0) {
            if ($data['area_unit'] !== $previous?->area_unit) {
                throw ValidationException::withMessages([
                    'area_unit' => 'Satuan luas harus sama dengan laporan periode sebelumnya agar verifikasi dapat dilakukan.',
                ]);
            }

            $reportedRemainderCents = array_sum(array_map(
                fn (string $area) => $this->cents((float) $data[$area]),
                [
                    'remaining_light_area',
                    'remaining_medium_area',
                    'remaining_heavy_area',
                    'remaining_puso_area',
                    'controlled_area',
                    'harvested_area',
                ],
            ));

            if ($expectedCents !== $reportedRemainderCents) {
                throw ValidationException::withMessages([
                    'remaining_light_area' => sprintf(
                        'Verifikasi luas sisa gagal. Keadaan akhir periode sebelumnya %s Ha, sedangkan luas sisa + puso + terkendali + panen yang dilaporkan %s Ha. Selisih %s Ha.',
                        $this->formatCents($expectedCents),
                        $this->formatCents($reportedRemainderCents),
                        $this->formatCents(abs($expectedCents - $reportedRemainderCents)),
                    ),
                ]);
            }
        }

        if ($this->hasLaterReport($data)) {
            throw ValidationException::withMessages([
                'period' => 'Laporan periode yang lebih baru sudah diterima. Periode lama tidak dapat ditambahkan karena akan memutus riwayat keadaan.',
            ]);
        }

        $duplicate = OptAttackReport::query()
            ->where('year', $data['year'])
            ->where('month', $data['month'])
            ->where('period', $data['period'])
            ->where('desa_id', $data['desa_id'])
            ->where('commodity_id', $data['commodity_id'])
            ->where('opt_target_id', $data['opt_target_id'])
            ->where('variety', $data['variety'])
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'period' => 'Laporan untuk objek pengamatan ini sudah diterima pada periode yang dipilih.',
            ]);
        }

        $attributes = [
            'reported_by' => $request->user()->id,
            'year' => $data['year'],
            'month' => $data['month'],
            'period' => $data['period'],
            'kabupaten_id' => $regions['kabupaten']->id,
            'kecamatan_id' => $regions['kecamatan']->id,
            'desa_id' => $regions['desa']->id,
            'commodity_id' => $commodity->id,
            'variety' => $data['variety'],
            'plant_age' => $data['plant_age'] ?? null,
            'planting_area' => $data['planting_area'],
            'area_unit' => $data['area_unit'],
            'opt_target_id' => $optTarget->id,
            'prior_light_area' => $previousAreas['light'],
            'prior_medium_area' => $previousAreas['medium'],
            'prior_heavy_area' => $previousAreas['heavy'],
            'prior_puso_area' => $previousAreas['puso'],
            'remaining_light_area' => $data['remaining_light_area'],
            'remaining_medium_area' => $data['remaining_medium_area'],
            'remaining_heavy_area' => $data['remaining_heavy_area'],
            'remaining_puso_area' => $data['remaining_puso_area'],
            'controlled_area' => $data['controlled_area'],
            'harvested_area' => $data['harvested_area'],
            'added_light_area' => $data['added_light_area'],
            'added_medium_area' => $data['added_medium_area'],
            'added_heavy_area' => $data['added_heavy_area'],
            'added_puso_area' => $data['added_puso_area'],
            'current_light_area' => $this->addAreas($data['remaining_light_area'], $data['added_light_area']),
            'current_medium_area' => $this->addAreas($data['remaining_medium_area'], $data['added_medium_area']),
            'current_heavy_area' => $this->addAreas($data['remaining_heavy_area'], $data['added_heavy_area']),
            'current_puso_area' => $this->addAreas($data['remaining_puso_area'], $data['added_puso_area']),
            'control_synthetic_area' => $data['control_synthetic_area'],
            'control_biological_area' => $data['control_biological_area'],
            'control_other_area' => $data['control_other_area'],
            'control_eradication_area' => $data['control_eradication_area'],
            'coordinates' => $data['coordinates'] ?? null,
            'verification_status' => OptAttackReport::VERIFICATION_PENDING,
            'validated_at' => null,
        ];

        $photoPaths = [];
        $previousId = $previous?->id;

        try {
            $report = DB::transaction(function () use ($request, $data, $previousId, $attributes, &$photoPaths) {
                $currentPrevious = $this->previousReportQuery($data)->lockForUpdate()->first();

                if ($currentPrevious?->id !== $previousId) {
                    throw ValidationException::withMessages([
                        'period' => 'Keadaan periode sebelumnya berubah saat laporan diproses. Muat ulang data sebelum mengajukan kembali.',
                    ]);
                }

                if ($this->hasLaterReport($data)) {
                    throw ValidationException::withMessages([
                        'period' => 'Laporan periode yang lebih baru sudah diterima. Periode lama tidak dapat ditambahkan karena akan memutus riwayat keadaan.',
                    ]);
                }

                $alreadyExists = OptAttackReport::query()
                    ->where('year', $data['year'])
                    ->where('month', $data['month'])
                    ->where('period', $data['period'])
                    ->where('desa_id', $data['desa_id'])
                    ->where('commodity_id', $data['commodity_id'])
                    ->where('opt_target_id', $data['opt_target_id'])
                    ->where('variety', $data['variety'])
                    ->exists();

                if ($alreadyExists) {
                    throw ValidationException::withMessages([
                        'period' => 'Laporan untuk objek pengamatan ini sudah diterima pada periode yang dipilih.',
                    ]);
                }

                foreach ($request->file('photos', []) as $photo) {
                    $photoPaths[] = SecureUpload::store($photo, 'opt-reports');
                }

                $attributes['photo_paths'] = $photoPaths;

                return OptAttackReport::query()->create($attributes);
            });
        } catch (\Throwable $exception) {
            foreach ($photoPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            if ($exception instanceof QueryException
                && (str_contains($exception->getMessage(), 'opt_reports_period_object_unique')
                    || str_contains($exception->getMessage(), 'opt_attack_reports.year'))) {
                throw ValidationException::withMessages([
                    'period' => 'Laporan untuk objek pengamatan ini sudah diterima pada periode yang dipilih.',
                ]);
            }

            throw $exception;
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Laporan OPT berhasil disimpan dan menunggu pemeriksaan.',
        ]);

        return to_route('opt-report-recap.index', ['year' => $report->year]);
    }

    /**
     * @param array<string, mixed> $data
     * @return array{kabupaten: Region, kecamatan: Region, desa: Region}
     */
    private function validateSelectedMasterData(Request $request, array $data): array
    {
        $kabupaten = Region::query()->active()->where('level', Region::LEVEL_KABUPATEN)->find($data['kabupaten_id']);
        $kecamatan = Region::query()->active()->where('level', Region::LEVEL_KECAMATAN)->find($data['kecamatan_id']);
        $desa = Region::query()->active()->where('level', Region::LEVEL_DESA)->find($data['desa_id']);

        if (! $kabupaten || ! $kecamatan || ! $desa
            || $kecamatan->parent_id !== $kabupaten->id
            || $desa->parent_id !== $kecamatan->id) {
            throw ValidationException::withMessages([
                'desa_id' => 'Wilayah desa, kecamatan, dan kabupaten tidak sesuai dengan hierarki master wilayah.',
            ]);
        }

        $this->assertUserCanReportInRegion($request, $kabupaten, $kecamatan, $desa);

        return compact('kabupaten', 'kecamatan', 'desa');
    }

    private function assertUserCanReportInRegion(
        Request $request,
        Region $kabupaten,
        Region $kecamatan,
        Region $desa,
    ): void {
        if ($request->user()->isAdmin()) {
            return;
        }

        foreach ([
            'kabupaten_id' => [$kabupaten, $request->user()->kabupaten],
            'kecamatan_id' => [$kecamatan, $request->user()->kecamatan],
            'desa_id' => [$desa, $request->user()->desa],
        ] as $field => [$region, $assignedName]) {
            if ($assignedName && ! $this->sameRegionName($region->name, $assignedName)) {
                throw ValidationException::withMessages([
                    $field => 'Wilayah yang dipilih tidak sesuai dengan penugasan akun Anda.',
                ]);
            }
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function hasLaterReport(array $data): bool
    {
        return OptAttackReport::query()
            ->where('desa_id', $data['desa_id'])
            ->where('commodity_id', $data['commodity_id'])
            ->where('opt_target_id', $data['opt_target_id'])
            ->where('variety', trim($data['variety'] ?? ''))
            ->where(function (Builder $query) use ($data) {
                $query->where('year', '>', $data['year'])
                    ->orWhere(function (Builder $query) use ($data) {
                        $query->where('year', $data['year'])
                            ->where('month', '>', $data['month']);
                    })
                    ->when($data['period'] === 'I', function (Builder $query) use ($data) {
                        $query->orWhere(function (Builder $query) use ($data) {
                            $query->where('year', $data['year'])
                                ->where('month', $data['month'])
                                ->where('period', 'II');
                        });
                    });
            })
            ->exists();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function findPreviousReport(array $data): ?OptAttackReport
    {
        return $this->previousReportQuery($data)->first();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function previousReportQuery(array $data): Builder
    {
        return OptAttackReport::query()
            ->where('desa_id', $data['desa_id'])
            ->where('commodity_id', $data['commodity_id'])
            ->where('opt_target_id', $data['opt_target_id'])
            ->where('variety', trim($data['variety'] ?? ''))
            ->where(function (Builder $query) use ($data) {
                $query->where('year', '<', $data['year'])
                    ->orWhere(function (Builder $query) use ($data) {
                        $query->where('year', $data['year'])
                            ->where('month', '<', $data['month']);
                    })
                    ->when($data['period'] === 'II', function (Builder $query) use ($data) {
                        $query->orWhere(function (Builder $query) use ($data) {
                            $query->where('year', $data['year'])
                                ->where('month', $data['month'])
                                ->where('period', 'I');
                        });
                    });
            })
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->orderByRaw("CASE period WHEN 'II' THEN 2 ELSE 1 END DESC")
            ->orderByDesc('id');
    }

    private function sameRegionName(string $regionName, string $assignedName): bool
    {
        $normalize = fn (string $name) => mb_strtolower(trim((string) preg_replace('/^(kabupaten|kota)\s+/i', '', $name)));

        return $normalize($regionName) === $normalize($assignedName);
    }

    private function cents(float $area): int
    {
        return (int) round($area * 100);
    }

    private function addAreas(string $left, string $right): string
    {
        return number_format(($this->cents((float) $left) + $this->cents((float) $right)) / 100, 2, '.', '');
    }

    private function formatCents(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '.');
    }

    private function monthNumber(string $month): int
    {
        $month = trim($month);

        if (ctype_digit($month)) {
            return (int) $month;
        }

        $number = array_search(mb_strtolower($month), array_map('mb_strtolower', self::MONTHS), true);

        return $number === false ? 0 : (int) $number;
    }

    private function findRegionByName(string $name, string $level): ?Region
    {
        if (trim($name) === '') {
            return null;
        }

        return Region::query()
            ->active()
            ->where('level', $level)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($name))])
            ->first();
    }

    /**
     * Historical reports refer to master rows by id. If a relation is no
     * longer resolvable, keep the id visible instead of crashing the page or
     * silently showing an invented name.
     */
    private function masterLabel(?Model $master, mixed $id, string $prefix): string
    {
        return $master?->name ?: $prefix.' #'.$id;
    }

    /**
     * @return array<int, mixed>
     */
    private function exportRow(OptAttackReport $report): array
    {
        return [
            $report->year,
            self::MONTHS[$report->month],
            $report->period,
            $this->masterLabel($report->kabupaten, $report->kabupaten_id, 'Wilayah'),
            $this->masterLabel($report->kecamatan, $report->kecamatan_id, 'Wilayah'),
            $this->masterLabel($report->desa, $report->desa_id, 'Wilayah'),
            $this->masterLabel($report->commodity, $report->commodity_id, 'Komoditas'),
            $report->variety,
            $report->plant_age,
            $report->planting_area,
            $report->area_unit,
            $this->masterLabel($report->optTarget, $report->opt_target_id, 'OPT'),
            $report->remaining_light_area,
            $report->remaining_medium_area,
            $report->remaining_heavy_area,
            $report->remaining_puso_area,
            $report->controlled_area,
            $report->harvested_area,
            $report->added_light_area,
            $report->added_medium_area,
            $report->added_heavy_area,
            $report->added_puso_area,
            $report->control_synthetic_area,
            $report->control_biological_area,
            $report->control_other_area,
            $report->control_eradication_area,
            $report->coordinates,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatReport(OptAttackReport $report, User $user): array
    {
        $remaining = [
            (float) $report->remaining_light_area,
            (float) $report->remaining_medium_area,
            (float) $report->remaining_heavy_area,
            (float) $report->remaining_puso_area,
        ];
        $added = [
            (float) $report->added_light_area,
            (float) $report->added_medium_area,
            (float) $report->added_heavy_area,
            (float) $report->added_puso_area,
        ];
        $current = [
            (float) $report->current_light_area,
            (float) $report->current_medium_area,
            (float) $report->current_heavy_area,
            (float) $report->current_puso_area,
        ];
        $controls = [
            (float) $report->control_synthetic_area,
            (float) $report->control_biological_area,
            (float) $report->control_other_area,
            (float) $report->control_eradication_area,
        ];
        $auth = app(\App\Support\Authorization\AuthorizationService::class);
        $canVerify = $auth->can($user, 'reports.opt.verify');
        $scope = app(\App\Support\Authorization\ScopeService::class);
        $inScope = $scope->canAccessRegionIds($user, $report->kabupaten_id, $report->kecamatan_id, $report->desa_id);

        return [
            'id' => $report->id,
            'verificationStatus' => $report->verification_status,
            'verifiedBy' => $report->verifier?->name,
            'canVerify' => $canVerify
                && $inScope
                && (int) $report->reported_by !== (int) $user->id
                && $report->verification_status === OptAttackReport::VERIFICATION_PENDING,
            'activityCount' => $report->activity_documentations_count,
            'year' => $report->year,
            'month' => self::MONTHS[$report->month],
            'period' => $report->period,
            'kabupatenId' => $report->kabupaten_id,
            'kecamatanId' => $report->kecamatan_id,
            'desaId' => $report->desa_id,
            'kabupaten' => $this->masterLabel($report->kabupaten, $report->kabupaten_id, 'Wilayah'),
            'kecamatan' => $this->masterLabel($report->kecamatan, $report->kecamatan_id, 'Wilayah'),
            'desa' => $this->masterLabel($report->desa, $report->desa_id, 'Wilayah'),
            'commodity' => $this->masterLabel($report->commodity, $report->commodity_id, 'Komoditas'),
            'variety' => $report->variety,
            'plantAge' => $report->plant_age,
            'plantingArea' => (float) $report->planting_area,
            'areaUnit' => $report->area_unit,
            'opt' => $this->masterLabel($report->optTarget, $report->opt_target_id, 'OPT'),
            'previous' => [
                ...$remaining,
                array_sum($remaining),
                (float) $report->controlled_area,
                (float) $report->harvested_area,
            ],
            'added' => [...$added, array_sum($added)],
            'current' => [...$current, array_sum($current)],
            'control' => $controls,
            'photos' => count($report->photo_paths ?? []),
            'coordinates' => $report->coordinates ?: '-',
        ];
    }
}
