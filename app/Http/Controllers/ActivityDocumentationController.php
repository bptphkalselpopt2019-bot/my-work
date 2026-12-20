<?php

namespace App\Http\Controllers;

use App\Models\ActivityDocumentation;
use App\Models\ActivityMonitoring;
use App\Models\Commodity;
use App\Models\Distribution;
use App\Models\DpiReport;
use App\Models\OptAttackReport;
use App\Models\OptTarget;
use App\Models\Pesticide;
use App\Models\Region;
use App\Services\StockLedger;
use App\Services\StockService;
use App\Support\AuditLogger;
use App\Support\MasterData\MasterIntegration;
use App\Support\PrivateFile;
use App\Support\RegionHierarchy;
use App\Support\SecureUpload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ActivityDocumentationController extends Controller
{
    private const ACTIVITY_TYPES = [
        'Gerakan Pengendalian',
        'Gerakan Penanganan',
        'Monitoring / Survei',
        'Sosialisasi / Penyuluhan',
        'Lainnya',
    ];

    private const METHODS = [
        'Mekanis',
        'Kultur teknis',
        'Agens hayati',
        'Pestisida',
        'Mitigasi dampak iklim',
        'Lainnya',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'category' => ['nullable', 'in:opt,dpi,opt-dpi'],
            'region_id' => ['nullable', 'integer', 'exists:regions,id'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);
        $region = isset($filters['region_id'])
            ? Region::query()->active()->whereIn('level', [
                Region::LEVEL_KABUPATEN,
                Region::LEVEL_KECAMATAN,
                Region::LEVEL_DESA,
            ])->findOrFail($filters['region_id'])
            : null;
        $requestedDistributionId = $request->validate([
            'distribution_id' => ['nullable', 'integer', 'exists:distributions,id'],
        ])['distribution_id'] ?? null;

        $records = ActivityDocumentation::query()
            ->with([
                'commodity:id,name',
                'optTarget:id,name,type',
                'kabupaten:id,name',
                'kecamatan:id,name',
                'desa:id,name',
                'distribution:id,number',
                'optReport:id,year,month,period',
                'dpiReport:id,hazard_type,year,month,period',
                'stockTransaction.details.pesticide:id,trade_name,inventory_type,unit',
                'stockTransaction.details.batch:id,batch_number',
                'monitorings.monitorer:id,name',
            ])
            ->when(! $request->user()->isAdmin(), fn (Builder $query) => $query->where('created_by', $request->user()->id))
            ->when($filters['year'] ?? null, fn (Builder $query, $year) => $query->whereYear('activity_date', $year))
            ->when($filters['category'] ?? null, fn (Builder $query, $category) => $query->where('incident_category', $category))
            ->when($region, fn (Builder $query) => $this->applyRegionFilter($query, $region))
            ->when($filters['search'] ?? null, function (Builder $query, $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('activity_name', 'like', "%{$search}%")
                        ->orWhere('incident_name', 'like', "%{$search}%")
                        ->orWhereHas('kabupaten', fn (Builder $region) => $region->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('kecamatan', fn (Builder $region) => $region->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('desa', fn (Builder $region) => $region->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('commodity', fn (Builder $commodity) => $commodity->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (ActivityDocumentation $record) => [
                'id' => $record->id,
                'activityDate' => $record->activity_date->format('Y-m-d'),
                'activityType' => $record->activity_type,
                'activityName' => $record->activity_name,
                'category' => $record->incident_category,
                'incidentName' => $record->incident_name,
                'commodity' => $record->commodity?->name,
                'optTarget' => $record->optTarget?->name,
                'location' => collect([$record->desa?->name, $record->kecamatan->name, $record->kabupaten->name])->filter()->implode(', '),
                'participants' => $record->participants,
                'affectedArea' => $record->affected_area,
                'handledArea' => $record->handled_area,
                'methods' => $record->methods ?? [],
                'stockTransaction' => $record->stockTransaction
                    ? [
                        'number' => $record->stockTransaction->number,
                        'date' => $record->stockTransaction->date->format('Y-m-d'),
                        'items' => $record->stockTransaction->details->map(fn ($detail) => [
                            'pesticideId' => $detail->pesticide_id,
                            'name' => $detail->pesticide?->trade_name,
                            'inventoryType' => $detail->pesticide?->inventory_type,
                            'batch' => $detail->batch?->batch_number ?? $detail->batch_number,
                            'quantity' => $detail->quantity,
                            'unit' => $detail->unit,
                        ])->values(),
                    ]
                    : null,
                'distribution' => $record->distribution
                    ? ['id' => $record->distribution->id, 'number' => $record->distribution->number]
                    : null,
                'optReport' => $record->optReport
                    ? [
                        'year' => $record->optReport->year,
                        'month' => $record->optReport->month,
                        'period' => $record->optReport->period,
                    ]
                    : null,
                'dpiReport' => $record->dpiReport
                    ? [
                        'year' => $record->dpiReport->year,
                        'month' => $record->dpiReport->month,
                        'period' => $record->dpiReport->period,
                        'hazardType' => $record->dpiReport->hazard_type,
                    ]
                    : null,
                'attachments' => collect($record->attachments ?? [])
                    ->map(function (array $attachment) {
                        return [
                            'name' => $attachment['name'],
                            'url' => PrivateFile::url($attachment['path'], true),
                        ];
                    })
                    ->values(),
                'monitorings' => $record->monitorings->map(fn (ActivityMonitoring $monitoring) => [
                    'id' => $monitoring->id,
                    'date' => $monitoring->monitoring_date->format('Y-m-d'),
                    'result' => $monitoring->result,
                    'followUpRequired' => $monitoring->follow_up_required,
                    'followUp' => $monitoring->follow_up,
                    'monitorer' => $monitoring->monitorer?->name,
                    'attachments' => collect($monitoring->attachments ?? [])
                        ->map(fn (array $attachment) => [
                            'name' => $attachment['name'],
                            'url' => PrivateFile::url($attachment['path'], true),
                        ])
                        ->values(),
                ])->values(),
                'canAddMonitoring' => $request->user()->isAdmin()
                    || (int) $record->created_by === (int) $request->user()->id,
                'status' => $record->status,
            ]);

        $regions = Region::query()
            ->active()
            ->whereIn('level', [Region::LEVEL_KABUPATEN, Region::LEVEL_KECAMATAN, Region::LEVEL_DESA])
            ->orderByRaw("CASE level WHEN 'kabupaten' THEN 1 WHEN 'kecamatan' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get(['id', 'parent_id', 'level', 'name']);
        if (! $request->user()->isAdmin()) {
            $regions = $regions->filter(function (Region $region) use ($request) {
                $assignedName = match ($region->level) {
                    Region::LEVEL_KABUPATEN => $request->user()->kabupaten,
                    Region::LEVEL_KECAMATAN => $request->user()->kecamatan,
                    Region::LEVEL_DESA => $request->user()->desa,
                    default => null,
                };

                return ! $assignedName || $this->sameRegionName($region->name, $assignedName);
            })->values();
        }

        $distributionOptions = Distribution::query()
            ->with(['request:id,user_id,number,commodity_id', 'request.commodity:id,name'])
            ->when(! $request->user()->isAdmin(), fn (Builder $query) => $query->whereHas(
                'request',
                fn (Builder $requestQuery) => $requestQuery->where('user_id', $request->user()->id),
            ))
            ->orderByDesc('date')
            ->limit(200)
            ->get()
            ->map(fn (Distribution $distribution) => [
                'id' => $distribution->id,
                'label' => $distribution->number.' · '.$distribution->date->format('d/m/Y').' · '.(
                    $distribution->request?->commodity
                        ? $distribution->request->commodity->name
                        : 'Komoditas tidak tersedia'
                ),
                'commodityId' => $distribution->request?->commodity_id,
            ]);
        $selectedDistributionId = $distributionOptions->contains(
            fn (array $distribution) => (int) $distribution['id'] === (int) $requestedDistributionId,
        ) ? (int) $requestedDistributionId : null;

        $stockItems = $request->user()->isAdmin() || $request->user()->canAccessModule('brigade')
            ? Pesticide::query()->active()->orderBy('trade_name')->get(['id', 'code', 'trade_name', 'inventory_type', 'unit'])
            : collect();
        $availableStock = StockLedger::availablePesticideBalances($stockItems->pluck('id')->all());

        return Inertia::render('activity-documentation/index', [
            'records' => $records,
            'filters' => [
                'year' => $filters['year'] ?? '',
                'category' => $filters['category'] ?? '',
                'region_id' => (string) ($filters['region_id'] ?? ''),
                'search' => $filters['search'] ?? '',
            ],
            'regions' => $regions,
            'commodities' => Commodity::query()->active()->orderBy('name')->get(['id', 'name']),
            'optTargets' => OptTarget::query()->active()->orderBy('name')->get(['id', 'name', 'type']),
            'stockItems' => $stockItems->map(fn (Pesticide $item) => [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->trade_name,
                'type' => $item->inventory_type,
                'typeLabel' => $item->inventoryTypeLabel(),
                'unit' => $item->unit,
                'available' => max(0, $availableStock->get($item->id, 0.0)),
            ]),
            'distributions' => $distributionOptions,
            'selectedDistributionId' => $selectedDistributionId,
            'optReports' => OptAttackReport::query()
                ->with(['desa:id,name', 'commodity:id,name', 'optTarget:id,name'])
                ->when(
                    ! $request->user()->isAdmin() && ! $request->user()->canVerifyReports(),
                    fn (Builder $query) => $query->where('reported_by', $request->user()->id),
                )
                ->orderByDesc('year')->orderByDesc('month')->orderByDesc('id')
                ->limit(200)
                ->get()
                ->map(fn (OptAttackReport $report) => [
                    'id' => $report->id,
                    'label' => "{$report->year}-{$report->month} Periode {$report->period} · {$report->desa->name} · {$report->commodity->name} · {$report->optTarget->name}",
                    'commodityId' => $report->commodity_id,
                    'desaId' => $report->desa_id,
                ]),
            'dpiReports' => DpiReport::query()
                ->with(['desa:id,name', 'commodity:id,name'])
                ->when(
                    ! $request->user()->isAdmin() && ! $request->user()->canVerifyReports(),
                    fn (Builder $query) => $query->where('reported_by', $request->user()->id),
                )
                ->orderByDesc('year')->orderByDesc('month')->orderByDesc('id')
                ->limit(200)
                ->get()
                ->map(fn (DpiReport $report) => [
                    'id' => $report->id,
                    'label' => "{$report->year}-{$report->month} Periode {$report->period} · {$report->desa->name} · {$report->commodity->name} · ".ucfirst($report->hazard_type),
                    'commodityId' => $report->commodity_id,
                    'desaId' => $report->desa_id,
                ]),
            ...MasterIntegration::props($request, [
                'regions',
                'commodities',
                'opt-targets',
                'pesticides',
                'users',
                'work-units',
            ]),
        ]);
    }

    public function store(Request $request, StockService $stockService): RedirectResponse
    {
        $data = $request->validate([
            'activity_type' => ['required', 'string', 'in:'.implode(',', self::ACTIVITY_TYPES)],
            'activity_date' => ['required', 'date', 'before_or_equal:today'],
            'activity_name' => ['required', 'string', 'max:180'],
            'incident_category' => ['required', 'in:opt,dpi,opt-dpi'],
            'incident_name' => ['nullable', 'string', 'max:160'],
            'commodity_id' => ['nullable', 'integer', 'exists:commodities,id'],
            'opt_target_id' => ['nullable', 'integer', 'exists:opt_targets,id'],
            'officer' => ['nullable', 'string', 'max:150'],
            'participants' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'kabupaten_id' => ['required', 'integer', 'exists:regions,id'],
            'kecamatan_id' => ['required', 'integer', 'exists:regions,id'],
            'desa_id' => ['nullable', 'integer', 'exists:regions,id'],
            'farmer_group' => ['nullable', 'string', 'max:150'],
            'affected_area' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'handled_area' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'lte:affected_area', 'max:9999999999.99'],
            'location_detail' => ['nullable', 'string', 'max:255'],
            'methods' => ['nullable', 'array', 'max:6'],
            'methods.*' => ['string', 'in:'.implode(',', self::METHODS)],
            'activity_description' => ['nullable', 'string', 'max:5000'],
            'follow_up' => ['nullable', 'string', 'max:3000'],
            'distribution_id' => ['nullable', 'integer', 'exists:distributions,id'],
            'opt_report_id' => ['nullable', 'integer', 'exists:opt_attack_reports,id'],
            'dpi_report_id' => ['nullable', 'integer', 'exists:dpi_reports,id'],
            'materials' => ['nullable', 'array', 'max:30'],
            'materials.*.pesticide_id' => ['required', 'integer', 'distinct', 'exists:pesticides,id'],
            'materials.*.quantity' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ]);

        $regions = $this->validateRegions($request, $data);
        $data['commodity_id'] = $this->validateLinkedRecords($request, $data, $regions);
        $this->validateActivityMaterials($request, $data);
        $attachmentPaths = [];

        try {
            DB::transaction(function () use ($request, $data, $regions, $stockService, &$attachmentPaths) {
                foreach ($request->file('attachments', []) as $file) {
                    $path = SecureUpload::store($file, 'activity-documentations');
                    if ($path === false) {
                        throw new \RuntimeException('Gagal menyimpan lampiran dokumentasi kegiatan.');
                    }

                    $attachmentPaths[] = [
                        'path' => $path,
                        'name' => $file->getClientOriginalName(),
                    ];
                }

                $record = ActivityDocumentation::query()->create([
                    'created_by' => $request->user()->id,
                    'activity_type' => $data['activity_type'],
                    'activity_date' => $data['activity_date'],
                    'activity_name' => trim($data['activity_name']),
                    'incident_category' => $data['incident_category'],
                    'incident_name' => $data['incident_name'] ?? null,
                    'commodity_id' => $data['commodity_id'] ?? null,
                    'opt_target_id' => $data['opt_target_id'] ?? null,
                    'officer' => $data['officer'] ?? $request->user()->name,
                    'participants' => $data['participants'] ?? null,
                    'kabupaten_id' => $regions['kabupaten']->id,
                    'kecamatan_id' => $regions['kecamatan']->id,
                    'desa_id' => $regions['desa']?->id,
                    'farmer_group' => $data['farmer_group'] ?? null,
                    'affected_area' => $data['affected_area'] ?? null,
                    'handled_area' => $data['handled_area'] ?? null,
                    'location_detail' => $data['location_detail'] ?? null,
                    'methods' => array_values(array_unique($data['methods'] ?? [])),
                    'activity_description' => $data['activity_description'] ?? null,
                    'follow_up' => $data['follow_up'] ?? null,
                    'distribution_id' => $data['distribution_id'] ?? null,
                    'opt_report_id' => $data['opt_report_id'] ?? null,
                    'dpi_report_id' => $data['dpi_report_id'] ?? null,
                    'attachments' => $attachmentPaths,
                ]);

                $stockTransaction = $stockService->issueForActivity(
                    $record,
                    $data['materials'] ?? [],
                    $request->user(),
                );

                AuditLogger::log(
                    'activity_documentation.created',
                    'Mencatat dokumentasi kegiatan '.$record->activity_name,
                    $record,
                    [],
                    [
                        'activity_date' => $record->activity_date->toDateString(),
                        'incident_category' => $record->incident_category,
                        'distribution_id' => $record->distribution_id,
                        'stock_transaction_id' => $stockTransaction?->id,
                        'opt_target_id' => $record->opt_target_id,
                        'opt_report_id' => $record->opt_report_id,
                        'dpi_report_id' => $record->dpi_report_id,
                    ],
                );
            });
        } catch (\Throwable $exception) {
            foreach ($attachmentPaths as $path) {
                Storage::disk('local')->delete($path['path']);
            }

            throw $exception;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dokumentasi kegiatan berhasil disimpan.']);

        return to_route('activity-documentation.index');
    }

    public function storeMonitoring(Request $request, ActivityDocumentation $activityDocumentation): RedirectResponse
    {
        abort_unless(
            $request->user()->isAdmin()
                || (int) $activityDocumentation->created_by === (int) $request->user()->id,
            403,
        );

        $data = $request->validate([
            'monitoring_date' => ['required', 'date', 'before_or_equal:today'],
            'result' => ['required', 'string', 'max:5000'],
            'follow_up_required' => ['required', 'boolean'],
            'follow_up' => ['nullable', 'string', 'max:3000', 'required_if:follow_up_required,1'],
            'attachments' => ['required', 'array', 'min:1', 'max:10'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ]);

        if ($activityDocumentation->activity_date->gt($data['monitoring_date'])) {
            throw ValidationException::withMessages([
                'monitoring_date' => 'Tanggal pemantauan tidak boleh sebelum tanggal kegiatan.',
            ]);
        }

        $attachmentPaths = [];

        try {
            foreach ($request->file('attachments', []) as $file) {
                $path = SecureUpload::store($file, 'activity-monitorings');
                if ($path === false) {
                    throw new \RuntimeException('Gagal menyimpan bukti pemantauan kegiatan.');
                }

                $attachmentPaths[] = [
                    'path' => $path,
                    'name' => $file->getClientOriginalName(),
                ];
            }

            $monitoring = DB::transaction(fn () => $activityDocumentation->monitorings()->create([
                'monitored_by' => $request->user()->id,
                'monitoring_date' => $data['monitoring_date'],
                'result' => trim($data['result']),
                'follow_up_required' => (bool) $data['follow_up_required'],
                'follow_up' => isset($data['follow_up']) ? trim($data['follow_up']) : null,
                'attachments' => $attachmentPaths,
            ]));
        } catch (\Throwable $exception) {
            foreach ($attachmentPaths as $attachment) {
                Storage::disk('local')->delete($attachment['path']);
            }

            throw $exception;
        }

        AuditLogger::log(
            'activity.monitoring_recorded',
            'Mencatat pemantauan pascatindakan untuk '.$activityDocumentation->activity_name,
            $monitoring,
            [],
            [
                'activity_documentation_id' => $activityDocumentation->id,
                'monitoring_date' => $monitoring->monitoring_date->toDateString(),
                'follow_up_required' => $monitoring->follow_up_required,
            ],
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Hasil pemantauan kegiatan berhasil dicatat.']);

        return back();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{kabupaten: Region, kecamatan: Region, desa: Region|null}
     */
    private function validateRegions(Request $request, array $data): array
    {
        $regions = RegionHierarchy::resolve($data);
        $kabupaten = $regions['kabupaten'];
        $kecamatan = $regions['kecamatan'];
        $desa = $regions['desa'];

        if (! $request->user()->isAdmin()) {
            foreach ([
                [$kabupaten, $request->user()->kabupaten, 'kabupaten_id'],
                [$kecamatan, $request->user()->kecamatan, 'kecamatan_id'],
                [$desa, $request->user()->desa, 'desa_id'],
            ] as [$region, $assigned, $field]) {
                if ($region && $assigned && ! $this->sameRegionName($region->name, $assigned)) {
                    throw ValidationException::withMessages([$field => 'Wilayah kegiatan tidak sesuai penugasan akun Anda.']);
                }
            }
        }

        return $regions;
    }

    private function applyRegionFilter(Builder $query, Region $region): Builder
    {
        return match ($region->level) {
            Region::LEVEL_KABUPATEN => $query->where('kabupaten_id', $region->id),
            Region::LEVEL_KECAMATAN => $query->where('kecamatan_id', $region->id),
            Region::LEVEL_DESA => $query->where('desa_id', $region->id),
            default => $query,
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{kabupaten: Region, kecamatan: Region, desa: Region|null}  $regions
     */
    private function validateLinkedRecords(Request $request, array $data, array $regions): ?int
    {
        $linkedCommodityId = isset($data['commodity_id']) ? (int) $data['commodity_id'] : null;

        if (! empty($data['opt_target_id'])) {
            $target = OptTarget::query()->active()->findOrFail($data['opt_target_id']);
            if (
                ! in_array($data['incident_category'], ['opt', 'opt-dpi'], true)
                || ($linkedCommodityId && ! $target->commodityLinks()->whereKey($linkedCommodityId)->exists())
            ) {
                throw ValidationException::withMessages([
                    'opt_target_id' => 'OPT harus sesuai kategori kegiatan dan komoditas yang dipilih.',
                ]);
            }
        }

        if (! empty($data['distribution_id'])) {
            $distribution = Distribution::query()->with('request')->whereKey($data['distribution_id'])->firstOrFail();
            if (
                ! $request->user()->isAdmin()
                && (int) $distribution->request?->user_id !== (int) $request->user()->id
            ) {
                throw ValidationException::withMessages(['distribution_id' => 'Pengeluaran tersebut tidak dapat diakses akun Anda.']);
            }
            if ($distribution->request?->commodity_id) {
                $distributionCommodityId = (int) $distribution->request->commodity_id;
                if ($linkedCommodityId && $linkedCommodityId !== $distributionCommodityId) {
                    throw ValidationException::withMessages(['distribution_id' => 'Komoditas kegiatan tidak sesuai dengan pengeluaran yang dipilih.']);
                }
                $linkedCommodityId = $distributionCommodityId;
            }
        }

        foreach ([
            ['opt_report_id', OptAttackReport::class, 'opt'],
            ['dpi_report_id', DpiReport::class, 'dpi'],
        ] as [$field, $model, $category]) {
            if (empty($data[$field])) {
                continue;
            }
            $report = $model::query()->whereKey($data[$field])->firstOrFail();
            if (
                ! $request->user()->isAdmin()
                && (int) $report->reported_by !== (int) $request->user()->id
            ) {
                throw ValidationException::withMessages([$field => 'Laporan yang dipilih tidak dapat diakses akun Anda.']);
            }
            if (
                ! in_array($data['incident_category'], [$category, 'opt-dpi'], true)
                || ($linkedCommodityId && $linkedCommodityId !== (int) $report->commodity_id)
                || (int) $regions['kabupaten']->id !== (int) $report->kabupaten_id
                || (int) $regions['kecamatan']->id !== (int) $report->kecamatan_id
                || ($regions['desa'] && (int) $regions['desa']->id !== (int) $report->desa_id)
            ) {
                throw ValidationException::withMessages([$field => 'Laporan harus sesuai kategori, komoditas, dan desa kegiatan.']);
            }
            $linkedCommodityId ??= (int) $report->commodity_id;
        }

        if (isset($data['opt_report_id']) && isset($data['dpi_report_id'])) {
            $opt = OptAttackReport::query()->whereKey($data['opt_report_id'])->firstOrFail();
            $dpi = DpiReport::query()->whereKey($data['dpi_report_id'])->firstOrFail();
            if ($opt->desa_id !== $dpi->desa_id || $opt->commodity_id !== $dpi->commodity_id) {
                throw ValidationException::withMessages(['dpi_report_id' => 'Laporan OPT dan DPI harus mencatat desa dan komoditas yang sama.']);
            }
        }

        return $linkedCommodityId;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validateActivityMaterials(Request $request, array $data): void
    {
        if (empty($data['materials'])) {
            return;
        }

        if (! $request->user()->isAdmin() && ! $request->user()->canAccessModule('brigade')) {
            throw ValidationException::withMessages([
                'materials' => 'Akses modul Brigade diperlukan untuk mengeluarkan stok bahan kegiatan.',
            ]);
        }

        $availableIds = Pesticide::query()
            ->active()
            ->whereIn('id', collect($data['materials'])->pluck('pesticide_id'))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($data['materials'] as $index => $material) {
            if (! in_array((int) $material['pesticide_id'], $availableIds, true)) {
                throw ValidationException::withMessages([
                    "materials.{$index}.pesticide_id" => 'Pilih barang stok yang aktif.',
                ]);
            }
        }
    }

    private function sameRegionName(string $regionName, string $assignedName): bool
    {
        $normalize = fn (string $name) => mb_strtolower(trim((string) preg_replace('/^(kabupaten|kota)\s+/i', '', $name)));

        return $normalize($regionName) === $normalize($assignedName);
    }
}
