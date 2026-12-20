<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\DpiReport;
use App\Models\Region;
use App\Models\User;
use App\Support\SecureUpload;
use App\Support\Spreadsheet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DpiReportController extends Controller
{
    private const HAZARDS = [
        'banjir' => 'Banjir',
        'kekeringan' => 'Kekeringan',
        'kebakaran' => 'Kebakaran',
    ];

    private const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    private const DROUGHT_AREAS = ['ringan', 'sedang', 'berat', 'puso'];

    private const SIMPLE_AREAS = ['terkena', 'puso'];

    private const MITIGATION_METHODS = [
        'banjir' => ['Pompanisasi', 'Perbaikan drainase', 'Pembuatan tanggul', 'Pengalihan aliran', 'Lainnya'],
        'kekeringan' => ['Pompanisasi', 'Distribusi air', 'Sumur bor', 'Embung/penampungan air', 'Perbaikan irigasi', 'Lainnya'],
        'kebakaran' => ['Pemadaman', 'Pembuatan sekat bakar', 'Pendinginan area', 'Pengamanan/evakuasi', 'Lainnya'],
    ];

    private const EXPORT_HEADERS = [
        'Jenis Bencana', 'ID Kejadian', 'Tahun', 'Bulan', 'Periode',
        'Kabupaten', 'Kecamatan', 'Desa', 'Komoditi', 'Varietas',
        'Umur Tanaman (Hari)', 'Luas Tanam', 'Satuan Luas',
        'Sisa Ringan', 'Sisa Sedang', 'Sisa Berat', 'Sisa Puso',
        'Sisa Terkendali', 'Sisa Panen', 'Sisa Terkena', 'Sisa Puso Bencana', 'Surut',
        'Tambah Ringan', 'Tambah Sedang', 'Tambah Berat', 'Tambah Puso',
        'Tambah Terkena', 'Tambah Puso Bencana',
        'Keadaan Ringan', 'Keadaan Sedang', 'Keadaan Berat', 'Keadaan Puso',
        'Keadaan Terkena', 'Keadaan Puso Bencana',
        'Upaya Penanggulangan', 'Catatan Penanggulangan', 'Koordinat',
    ];

    public function index(Request $request, string $hazardType): Response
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
        $filters['hazard_type'] = $hazardType;
        $perPage = (int) ($filters['per_page'] ?? 25);
        $reports = $this->filteredReportsQuery($request, $filters)
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (DpiReport $report) => $this->formatReport($report, $request->user()));

        $auth = app(\App\Support\Authorization\AuthorizationService::class);
        $user = $request->user();

        return Inertia::render('dpi-report-recap/index', [
            'reports' => $reports,
            'canVerifyReports' => $auth->can($user, 'reports.dpi.verify'),
            'hazardType' => $hazardType,
            'hazardLabel' => self::HAZARDS[$hazardType],
            'filters' => [
                'year' => $filters['year'] ?? '',
                'month' => $filters['month'] ?? '',
                'period' => $filters['period'] ?? '',
                'kabupaten_id' => $filters['kabupaten_id'] ?? '',
                'kecamatan_id' => $filters['kecamatan_id'] ?? '',
                'search' => $filters['search'] ?? '',
                'per_page' => $perPage,
            ],
            'years' => DpiReport::query()
                ->visibleTo($user, $auth->can($user, 'reports.dpi.view_all'), $auth->can($user, 'reports.dpi.view_scope'))
                ->where('hazard_type', $hazardType)
                ->distinct()->orderByDesc('year')->pluck('year'),
            'regions' => Region::query()->active()
                ->whereIn('level', [Region::LEVEL_KABUPATEN, Region::LEVEL_KECAMATAN])
                ->orderBy('name')->get(['id', 'parent_id', 'level', 'name']),
        ]);
    }

    public function create(Request $request, string $hazardType): Response
    {
        $latestByEvent = DpiReport::query()
            ->with(['desa:id,name', 'commodity:id,name'])
            ->when(
                ! $request->user()->isAdmin() && ! $request->user()->canVerifyReports(),
                fn (Builder $query) => $query->where('reported_by', $request->user()->id),
            )
            ->where('hazard_type', $hazardType)
            ->orderByDesc('year')->orderByDesc('month')
            ->orderByRaw("CASE period WHEN 'II' THEN 2 ELSE 1 END DESC")
            ->orderByDesc('id')
            ->get()
            ->unique('event_code')
            ->filter(fn (DpiReport $report) => $this->stateTotal($hazardType, $report->current_state) > 0)
            ->map(fn (DpiReport $report) => [
                'event_code' => $report->event_code,
                'label' => $report->event_code
                    .' · '.$this->masterLabel($report->desa, $report->desa_id, 'Wilayah')
                    .' · '.$this->masterLabel($report->commodity, $report->commodity_id, 'Komoditas'),
                'kabupaten_id' => $report->kabupaten_id,
                'kecamatan_id' => $report->kecamatan_id,
                'desa_id' => $report->desa_id,
                'commodity_id' => $report->commodity_id,
                'variety' => $report->variety,
                'plant_age' => $report->plant_age,
                'planting_area' => (float) $report->planting_area,
                'area_unit' => $report->area_unit,
            ])->values();

        return Inertia::render('dpi-report-recap/create', [
            'hazardType' => $hazardType,
            'hazardLabel' => self::HAZARDS[$hazardType],
            'mitigationOptions' => self::MITIGATION_METHODS[$hazardType],
            'activeEvents' => $latestByEvent,
            'commodities' => Commodity::query()->active()->orderBy('name')->get(['id', 'name', 'group_name']),
            'regions' => Region::query()->active()->orderByRaw(Region::levelOrderSql())->orderBy('name')
                ->get(['id', 'parent_id', 'level', 'name']),
        ]);
    }

    public function previousState(Request $request): JsonResponse
    {
        $data = $request->validate([
            'hazard_type' => ['required', 'in:banjir,kekeringan,kebakaran'],
            'event_code' => ['nullable', 'uuid'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'month' => ['required', 'integer', 'between:1,12'],
            'period' => ['required', 'in:I,II'],
        ]);
        $report = empty($data['event_code']) ? null : $this->previousReport($data, $data['event_code'], false, $request);

        return response()->json([
            'exists' => (bool) $report,
            'event_code' => $report?->event_code,
            'area_unit' => $report?->area_unit,
            'state' => $report?->current_state ?? $this->emptyCurrentState($data['hazard_type']),
        ]);
    }

    public function store(Request $request, string $hazardType): RedirectResponse
    {
        $hazard = $request->input('hazard_type');
        if (! array_key_exists($hazard, self::HAZARDS) || $hazard !== $hazardType) {
            throw ValidationException::withMessages(['hazard_type' => 'Jenis bencana tidak valid.']);
        }

        $stateFields = $hazard === 'kekeringan'
            ? [
                'remaining_state.ringan', 'remaining_state.sedang', 'remaining_state.berat',
                'remaining_state.puso', 'remaining_state.terkendali', 'remaining_state.panen',
                'added_state.ringan', 'added_state.sedang', 'added_state.berat', 'added_state.puso',
            ]
            : [
                'remaining_state.terkena', 'remaining_state.puso', 'remaining_state.surut',
                'added_state.terkena', 'added_state.puso',
            ];
        $rules = [
            'hazard_type' => ['required', 'in:banjir,kekeringan,kebakaran'],
            'event_code' => ['nullable', 'uuid'],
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
            'mitigation_methods' => ['nullable', 'array', 'max:10'],
            'mitigation_methods.*' => ['string', 'in:'.implode(',', self::MITIGATION_METHODS[$hazard])],
            'mitigation_notes' => ['nullable', 'string', 'max:2000'],
            'coordinates' => ['nullable', 'string', 'max:100'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'max:10240'],
        ];
        foreach ($stateFields as $field) {
            $rules[$field] = ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'];
        }
        $data = $request->validate($rules);
        $data['variety'] = trim($data['variety'] ?? '');
        $regions = $this->validateSelectedRegions($request, $data);
        $commodity = Commodity::query()->active()->find($data['commodity_id']);
        if (! $commodity) {
            throw ValidationException::withMessages(['commodity_id' => 'Komoditas tidak aktif atau tidak ditemukan.']);
        }

        $eventCode = $data['event_code'] ?? (string) Str::uuid();
        $this->assertEventIdentity($request, $data, $eventCode);
        $previous = $this->previousReport($data, $eventCode, false, $request);
        $previousState = $previous?->current_state ?? $this->emptyCurrentState($hazard);
        $this->verifyPreviousState($hazard, $data, $previous, $previousState);
        $this->assertNoLaterReport($data, $eventCode, $request);
        $this->assertNoDuplicateReport($data, $eventCode);

        $remaining = $data['remaining_state'];
        $added = $data['added_state'];
        if ($hazard === 'kekeringan') {
            $current = [];
            foreach (self::DROUGHT_AREAS as $key) {
                $current[$key] = $this->addAreas($remaining[$key], $added[$key]);
            }
        } else {
            $current = [
                'terkena' => $this->addAreas($remaining['terkena'], $added['terkena']),
                'puso' => $this->addAreas($remaining['puso'], $added['puso']),
            ];
        }

        $photoPaths = [];
        try {
            $report = DB::transaction(function () use ($request, $data, $regions, $commodity, $eventCode, $previous, $previousState, $remaining, $added, $current, &$photoPaths) {
                $lockedPrevious = $this->previousReport($data, $eventCode, true, $request);
                if ($lockedPrevious?->id !== $previous?->id) {
                    throw ValidationException::withMessages([
                        'period' => 'Keadaan periode sebelumnya berubah. Muat ulang data sebelum mengajukan kembali.',
                    ]);
                }
                $this->assertNoLaterReport($data, $eventCode, $request);
                $this->assertNoDuplicateReport($data, $eventCode);
                foreach ($request->file('photos', []) as $photo) {
                    $photoPaths[] = SecureUpload::store($photo, 'dpi-reports');
                }

                return DpiReport::query()->create([
                    'reported_by' => $request->user()->id,
                    'hazard_type' => $data['hazard_type'],
                    'event_code' => $eventCode,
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
                    'previous_state' => $previousState,
                    'remaining_state' => $remaining,
                    'added_state' => $added,
                    'current_state' => $current,
                    'mitigation_methods' => $data['mitigation_methods'] ?? [],
                    'mitigation_notes' => $data['mitigation_notes'] ?? null,
                    'photo_paths' => $photoPaths,
                    'coordinates' => $data['coordinates'] ?? null,
                    'verification_status' => DpiReport::VERIFICATION_PENDING,
                    'validated_at' => null,
                ]);
            });
        } catch (\Throwable $exception) {
            foreach ($photoPaths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Laporan '.self::HAZARDS[$hazard].' berhasil disimpan dan menunggu pemeriksaan.',
        ]);

        return to_route('dpi-report-recap.index', ['hazardType' => $hazard, 'year' => $report->year]);
    }

    public function export(Request $request, string $hazardType)
    {
        $filters = $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'period' => ['nullable', 'in:I,II'],
            'kabupaten_id' => ['nullable', 'integer', 'exists:regions,id'],
            'kecamatan_id' => ['nullable', 'integer', 'exists:regions,id'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);
        $filters['hazard_type'] = $hazardType;
        $rows = $this->filteredReportsQuery($request, $filters)->get()
            ->map(fn (DpiReport $report) => $this->exportRow($report))->all();

        return Spreadsheet::download('rekapitulasi-'.$hazardType.'-'.now()->format('Ymd-His').'.xlsx', self::EXPORT_HEADERS, $rows);
    }

    public function template(string $hazardType)
    {
        return Spreadsheet::download('templat-impor-rekapitulasi-'.$hazardType.'.xlsx', self::EXPORT_HEADERS, []);
    }

    public function import(Request $request, string $hazardType): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240']]);
        $rows = Spreadsheet::read($request->file('file'));
        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'Berkas tidak berisi data laporan.']);
        }
        if (count($rows) > 5000) {
            throw ValidationException::withMessages(['file' => 'Impor dibatasi maksimal 5.000 baris per berkas.']);
        }
        $missingHeaders = array_values(array_diff(self::EXPORT_HEADERS, array_keys($rows[0])));
        if ($missingHeaders !== []) {
            throw ValidationException::withMessages(['file' => 'Kolom berkas tidak sesuai templat. Kolom yang belum ada: '.implode(', ', $missingHeaders).'.']);
        }

        $rows = collect($rows)->sortBy(fn (array $row) => sprintf(
            '%04d-%02d-%d',
            (int) ($row['Tahun'] ?? 0),
            is_numeric($row['Bulan'] ?? '') ? (int) $row['Bulan'] : array_search(
                mb_strtolower(trim($row['Bulan'] ?? '')),
                array_map('mb_strtolower', self::MONTHS),
                true,
            ),
            strtoupper(trim($row['Periode'] ?? '')) === 'II' ? 2 : 1,
        ))->values();
        $imported = 0;
        DB::transaction(function () use ($request, $rows, $hazardType, &$imported) {
            foreach ($rows as $index => $row) {
                try {
                    $payload = $this->importPayload($row);
                    if ($payload['hazard_type'] !== $hazardType) {
                        throw ValidationException::withMessages([
                            'file' => 'Jenis bencana pada baris tidak sesuai dengan halaman '.$hazardType.'.',
                        ]);
                    }
                    $rowRequest = Request::create('/', 'POST', $payload);
                    $rowRequest->setUserResolver($request->getUserResolver());
                    $this->store($rowRequest, $hazardType);
                    $imported++;
                } catch (ValidationException $exception) {
                    $message = collect($exception->errors())->flatten()->first() ?? 'Baris tidak valid.';
                    throw ValidationException::withMessages(['file' => 'Baris '.($index + 2).': '.$message]);
                }
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$imported} laporan DPI berhasil diimpor dan menunggu pemeriksaan."]);

        return to_route('dpi-report-recap.index', ['hazardType' => $hazardType]);
    }

    private function filteredReportsQuery(Request $request, array $filters): Builder
    {
        $user = $request->user();
        $auth = app(\App\Support\Authorization\AuthorizationService::class);
        $canViewAll = $auth->can($user, 'reports.dpi.view_all');
        $canViewScope = $auth->can($user, 'reports.dpi.view_scope');
        $canVerify = $auth->can($user, 'reports.dpi.verify');

        $query = DpiReport::query()
            ->with(['verifier:id,name', 'kabupaten:id,name', 'kecamatan:id,name', 'desa:id,name', 'commodity:id,name'])
            ->withCount('activityDocumentations')
            ->visibleTo($user, $canViewAll, $canViewScope);

        // Legacy verifier behavior when SBAC is not enforced.
        if (! $canViewAll && ! ($auth->rbacEnabled() && $auth->rbacEnforce()) && $canVerify) {
            $query = DpiReport::query()
                ->with(['verifier:id,name', 'kabupaten:id,name', 'kecamatan:id,name', 'desa:id,name', 'commodity:id,name'])
                ->withCount('activityDocumentations');
        }

        return $query
            ->when($filters['hazard_type'] ?? null, fn (Builder $query, $type) => $query->where('hazard_type', $type))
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
                        ->orWhere('variety', 'like', "%{$search}%")
                        ->orWhere('event_code', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('year')->orderByDesc('month')
            ->orderByRaw("CASE period WHEN 'II' THEN 2 ELSE 1 END DESC")
            ->orderByDesc('id');
    }

    private function validateSelectedRegions(Request $request, array $data): array
    {
        $kabupaten = Region::query()->active()->where('level', Region::LEVEL_KABUPATEN)->find($data['kabupaten_id']);
        $kecamatan = Region::query()->active()->where('level', Region::LEVEL_KECAMATAN)->find($data['kecamatan_id']);
        $desa = Region::query()->active()->where('level', Region::LEVEL_DESA)->find($data['desa_id']);
        if (! $kabupaten || ! $kecamatan || ! $desa
            || $kecamatan->parent_id !== $kabupaten->id
            || $desa->parent_id !== $kecamatan->id) {
            throw ValidationException::withMessages(['desa_id' => 'Hierarki wilayah tidak sesuai dengan master wilayah.']);
        }
        if (! $request->user()->isAdmin()) {
            foreach ([
                [$kabupaten, $request->user()->kabupaten, 'kabupaten_id'],
                [$kecamatan, $request->user()->kecamatan, 'kecamatan_id'],
                [$desa, $request->user()->desa, 'desa_id'],
            ] as [$region, $assignedName, $field]) {
                if ($assignedName && ! $this->sameRegionName($region->name, $assignedName)) {
                    throw ValidationException::withMessages([$field => 'Wilayah tidak sesuai penugasan akun Anda.']);
                }
            }
        }

        return compact('kabupaten', 'kecamatan', 'desa');
    }

    private function assertEventIdentity(Request $request, array $data, string $eventCode): void
    {
        $existing = DpiReport::query()->where('event_code', $eventCode)->first();
        if ($existing && ! $request->user()->isAdmin() && $existing->reported_by !== $request->user()->id) {
            throw ValidationException::withMessages(['event_code' => 'ID kejadian tidak dapat diakses oleh akun Anda.']);
        }
        if ($existing && (
            $existing->hazard_type !== $data['hazard_type']
            || $existing->desa_id !== (int) $data['desa_id']
            || $existing->commodity_id !== (int) $data['commodity_id']
            || $existing->variety !== trim($data['variety'] ?? '')
        )) {
            throw ValidationException::withMessages([
                'event_code' => 'Identitas kejadian hanya dapat digunakan untuk bencana, wilayah, komoditas, dan varietas yang sama.',
            ]);
        }
    }

    private function verifyPreviousState(string $hazard, array $data, ?DpiReport $previous, array $previousState): void
    {
        if (! $previous || $this->stateTotal($hazard, $previousState) <= 0) {
            return;
        }
        if ($previous->area_unit !== $data['area_unit']) {
            throw ValidationException::withMessages(['area_unit' => 'Satuan luas harus sama dengan laporan kejadian sebelumnya.']);
        }

        if ($hazard === 'kekeringan') {
            $prior = array_sum(array_map(fn ($key) => $this->cents((float) ($previousState[$key] ?? 0)), self::DROUGHT_AREAS));
            $reported = array_sum(array_map(
                fn ($key) => $this->cents((float) ($data['remaining_state'][$key] ?? 0)),
                [...self::DROUGHT_AREAS, 'terkendali', 'panen'],
            ));
        } else {
            $prior = array_sum(array_map(fn ($key) => $this->cents((float) ($previousState[$key] ?? 0)), self::SIMPLE_AREAS));
            $reported = array_sum(array_map(
                fn ($key) => $this->cents((float) ($data['remaining_state'][$key] ?? 0)),
                ['terkena', 'puso', 'surut'],
            ));
        }

        if ($prior !== $reported) {
            throw ValidationException::withMessages([
                'remaining_state' => sprintf(
                    'Verifikasi sisa gagal. Total keadaan periode sebelumnya %s Ha, sedangkan sisa dan kondisi selesai yang dilaporkan %s Ha.',
                    $this->formatCents($prior),
                    $this->formatCents($reported),
                ),
            ]);
        }
    }

    private function previousReport(array $data, string $eventCode, bool $lock = false, ?Request $request = null): ?DpiReport
    {
        return DpiReport::query()->where('event_code', $eventCode)
            ->when($request && ! $request->user()->isAdmin(), fn (Builder $query) => $query->where('reported_by', $request->user()->id))
            ->where(function (Builder $query) use ($data) {
                $query->where('year', '<', $data['year'])
                    ->orWhere(fn (Builder $query) => $query->where('year', $data['year'])->where('month', '<', $data['month']))
                    ->when($data['period'] === 'II', fn (Builder $query) => $query->orWhere(
                        fn (Builder $query) => $query->where('year', $data['year'])->where('month', $data['month'])->where('period', 'I'),
                    ));
            })
            ->orderByDesc('year')->orderByDesc('month')
            ->orderByRaw("CASE period WHEN 'II' THEN 2 ELSE 1 END DESC")
            ->when($lock, fn (Builder $query) => $query->lockForUpdate())
            ->first();
    }

    private function assertNoLaterReport(array $data, string $eventCode, Request $request): void
    {
        $later = DpiReport::query()->where('event_code', $eventCode)
            ->when(! $request->user()->isAdmin(), fn (Builder $query) => $query->where('reported_by', $request->user()->id))
            ->where(function (Builder $query) use ($data) {
                $query->where('year', '>', $data['year'])
                    ->orWhere(fn (Builder $query) => $query->where('year', $data['year'])->where('month', '>', $data['month']))
                    ->orWhere(fn (Builder $query) => $query->where('year', $data['year'])->where('month', $data['month'])->where('period', 'II')->where('period', '>', $data['period']));
            })->exists();
        if ($later) {
            throw ValidationException::withMessages(['period' => 'Laporan kejadian pada periode lebih baru sudah ada; urutan riwayat tidak dapat dilompati.']);
        }
    }

    private function emptyCurrentState(string $hazard): array
    {
        $keys = $hazard === 'kekeringan' ? self::DROUGHT_AREAS : self::SIMPLE_AREAS;

        return array_fill_keys($keys, '0.00');
    }

    private function stateTotal(string $hazard, array $state): int
    {
        $keys = $hazard === 'kekeringan' ? self::DROUGHT_AREAS : self::SIMPLE_AREAS;

        return array_sum(array_map(fn ($key) => $this->cents((float) ($state[$key] ?? 0)), $keys));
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

    private function formatReport(DpiReport $report, User $user): array
    {
        $auth = app(\App\Support\Authorization\AuthorizationService::class);
        $canVerify = $auth->can($user, 'reports.dpi.verify');
        $scope = app(\App\Support\Authorization\ScopeService::class);
        $inScope = $scope->canAccessRegionIds($user, $report->kabupaten_id, $report->kecamatan_id, $report->desa_id);

        return [
            'id' => $report->id,
            'verificationStatus' => $report->verification_status,
            'verifiedBy' => $report->verifier?->name,
            'canVerify' => $canVerify
                && $inScope
                && (int) $report->reported_by !== (int) $user->id
                && $report->verification_status === DpiReport::VERIFICATION_PENDING,
            'activityCount' => $report->activity_documentations_count,
            'hazardType' => $report->hazard_type,
            'hazardLabel' => self::HAZARDS[$report->hazard_type],
            'eventCode' => $report->event_code,
            'year' => $report->year,
            'month' => self::MONTHS[$report->month],
            'period' => $report->period,
            'kabupaten' => $this->masterLabel($report->kabupaten, $report->kabupaten_id, 'Wilayah'),
            'kecamatan' => $this->masterLabel($report->kecamatan, $report->kecamatan_id, 'Wilayah'),
            'desa' => $this->masterLabel($report->desa, $report->desa_id, 'Wilayah'),
            'commodity' => $this->masterLabel($report->commodity, $report->commodity_id, 'Komoditas'),
            'variety' => $report->variety,
            'plantAge' => $report->plant_age,
            'plantingArea' => (float) $report->planting_area,
            'areaUnit' => $report->area_unit,
            'previous' => $report->previous_state,
            'remaining' => $report->remaining_state,
            'added' => $report->added_state,
            'current' => $report->current_state,
            'mitigationMethods' => $report->mitigation_methods ?? [],
            'mitigationNotes' => $report->mitigation_notes,
            'photos' => count($report->photo_paths ?? []),
            'coordinates' => $report->coordinates ?? '-',
        ];
    }

    private function exportRow(DpiReport $report): array
    {
        $remaining = $report->remaining_state;
        $added = $report->added_state;
        $current = $report->current_state;
        $drought = $report->hazard_type === 'kekeringan';

        return [
            self::HAZARDS[$report->hazard_type], $report->event_code, $report->year,
            self::MONTHS[$report->month], $report->period,
            $this->masterLabel($report->kabupaten, $report->kabupaten_id, 'Wilayah'),
            $this->masterLabel($report->kecamatan, $report->kecamatan_id, 'Wilayah'),
            $this->masterLabel($report->desa, $report->desa_id, 'Wilayah'),
            $this->masterLabel($report->commodity, $report->commodity_id, 'Komoditas'),
            $report->variety, $report->plant_age, $report->planting_area, $report->area_unit,
            $drought ? ($remaining['ringan'] ?? 0) : 0,
            $drought ? ($remaining['sedang'] ?? 0) : 0,
            $drought ? ($remaining['berat'] ?? 0) : 0,
            $drought ? ($remaining['puso'] ?? 0) : 0,
            $remaining['terkendali'] ?? 0, $remaining['panen'] ?? 0,
            $drought ? 0 : ($remaining['terkena'] ?? 0),
            $drought ? 0 : ($remaining['puso'] ?? 0), $remaining['surut'] ?? 0,
            $drought ? ($added['ringan'] ?? 0) : 0,
            $drought ? ($added['sedang'] ?? 0) : 0,
            $drought ? ($added['berat'] ?? 0) : 0,
            $drought ? ($added['puso'] ?? 0) : 0,
            $drought ? 0 : ($added['terkena'] ?? 0),
            $drought ? 0 : ($added['puso'] ?? 0),
            $drought ? ($current['ringan'] ?? 0) : 0,
            $drought ? ($current['sedang'] ?? 0) : 0,
            $drought ? ($current['berat'] ?? 0) : 0,
            $drought ? ($current['puso'] ?? 0) : 0,
            $drought ? 0 : ($current['terkena'] ?? 0),
            $drought ? 0 : ($current['puso'] ?? 0),
            implode('; ', $report->mitigation_methods ?? []), $report->mitigation_notes, $report->coordinates,
        ];
    }

    /**
     * @param  array<string, string>  $row
     * @return array<string, mixed>
     */
    private function importPayload(array $row): array
    {
        $hazard = array_search(trim($row['Jenis Bencana']), self::HAZARDS, true);
        $month = is_numeric($row['Bulan']) ? (int) $row['Bulan'] : array_search(
            mb_strtolower(trim($row['Bulan'])),
            array_map('mb_strtolower', self::MONTHS),
            true,
        );
        $region = fn (string $name, string $level) => Region::query()->active()->where('level', $level)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($name))])->first();
        $kabupaten = $region($row['Kabupaten'], Region::LEVEL_KABUPATEN);
        $kecamatan = $region($row['Kecamatan'], Region::LEVEL_KECAMATAN);
        $desa = $region($row['Desa'], Region::LEVEL_DESA);
        $commodity = Commodity::query()->active()->where('name', trim($row['Komoditi']))->first();
        if (! $hazard || ! $kabupaten || ! $kecamatan || ! $desa || ! $commodity) {
            throw ValidationException::withMessages(['file' => 'Jenis bencana atau master wilayah/komoditas tidak ditemukan.']);
        }

        $drought = $hazard === 'kekeringan';
        $number = fn (string $column) => trim($row[$column] ?? '') === '' ? 0 : trim($row[$column]);
        $remaining = $drought
            ? [
                'ringan' => $number('Sisa Ringan'), 'sedang' => $number('Sisa Sedang'),
                'berat' => $number('Sisa Berat'), 'puso' => $number('Sisa Puso'),
                'terkendali' => $number('Sisa Terkendali'), 'panen' => $number('Sisa Panen'),
            ]
            : ['terkena' => $number('Sisa Terkena'), 'puso' => $number('Sisa Puso Bencana'), 'surut' => $number('Surut')];
        $added = $drought
            ? [
                'ringan' => $number('Tambah Ringan'), 'sedang' => $number('Tambah Sedang'),
                'berat' => $number('Tambah Berat'), 'puso' => $number('Tambah Puso'),
            ]
            : ['terkena' => $number('Tambah Terkena'), 'puso' => $number('Tambah Puso Bencana')];

        return [
            'hazard_type' => $hazard,
            'event_code' => trim($row['ID Kejadian'] ?? '') ?: null,
            'year' => trim($row['Tahun']), 'month' => $month, 'period' => strtoupper(trim($row['Periode'])),
            'kabupaten_id' => $kabupaten->id, 'kecamatan_id' => $kecamatan->id, 'desa_id' => $desa->id,
            'commodity_id' => $commodity->id, 'variety' => trim($row['Varietas'] ?? ''),
            'plant_age' => trim($row['Umur Tanaman (Hari)'] ?? '') ?: null,
            'planting_area' => trim($row['Luas Tanam']), 'area_unit' => trim($row['Satuan Luas']),
            'remaining_state' => $remaining, 'added_state' => $added,
            'mitigation_methods' => array_values(array_filter(array_map('trim', explode(';', $row['Upaya Penanggulangan'] ?? '')))),
            'mitigation_notes' => trim($row['Catatan Penanggulangan'] ?? ''),
            'coordinates' => trim($row['Koordinat'] ?? ''),
        ];
    }

    private function assertNoDuplicateReport(array $data, string $eventCode): void
    {
        $exists = DpiReport::query()
            ->where('year', $data['year'])
            ->where('month', $data['month'])
            ->where('period', $data['period'])
            ->where('event_code', $eventCode)
            ->exists();
        if ($exists) {
            throw ValidationException::withMessages(['period' => 'Laporan untuk ID kejadian tersebut sudah ada pada periode ini.']);
        }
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

    private function addAreas(string|float|int $left, string|float|int $right): string
    {
        return number_format(($this->cents((float) $left) + $this->cents((float) $right)) / 100, 2, '.', '');
    }

    private function formatCents(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '.');
    }
}
