<?php

namespace App\Http\Controllers;

use App\Models\ActivityDocumentation;
use App\Models\BrigadeAsset;
use App\Models\BrigadeAssetLoan;
use App\Models\Distribution;
use App\Models\Pesticide;
use App\Models\PesticideRequest;
use App\Models\Region;
use App\Models\StockTransaction;
use App\Support\MasterData\MasterIntegration;
use App\Support\Spreadsheet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BrigadeReportController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('bridage/reports/summary', [
            ...$this->reportData($request),
            ...MasterIntegration::props($request, [
                'regions',
                'pesticides',
                'commodities',
                'measurement-units',
            ]),
        ]);
    }

    public function export(Request $request)
    {
        $data = $this->reportData($request);
        $rows = [
            ['Ringkasan', 'Nilai'],
            ...collect($data['summary'])->map(fn ($value, $label) => [$label, $value])->values()->all(),
        ];

        $headersBySection = [
            'Stok Saat Ini' => ['code' => 'Kode', 'product' => 'Barang', 'type' => 'Jenis', 'batch' => 'Batch', 'quantity' => 'Sisa', 'unit' => 'Satuan', 'location' => 'Lokasi'],
            'Transaksi Stok' => ['number' => 'Nomor', 'date' => 'Tanggal', 'type' => 'Jenis', 'items' => 'Barang dan Batch', 'quantity' => 'Jumlah', 'notes' => 'Catatan'],
            'Tren Stok Masuk/Keluar' => ['period' => 'Bulan', 'unit' => 'Satuan', 'incoming_quantity' => 'Masuk', 'outgoing_quantity' => 'Keluar'],
            'Permohonan' => ['number' => 'Nomor', 'date' => 'Tanggal', 'applicant' => 'Pemohon', 'region' => 'Wilayah', 'commodity' => 'Komoditas', 'opt_dpi' => 'OPT/DPI', 'status' => 'Status'],
            'Distribusi Bantuan' => ['number' => 'Nomor', 'date' => 'Tanggal', 'recipient' => 'Penerima', 'location' => 'Lokasi', 'quantity' => 'Jumlah', 'officer' => 'Petugas', 'status' => 'Status'],
            'Distribusi per Wilayah/Periode' => ['period' => 'Bulan', 'region' => 'Wilayah', 'unit' => 'Satuan', 'quantity' => 'Jumlah'],
            'Inventaris Aset' => ['code' => 'Kode', 'name' => 'Aset', 'type' => 'Jenis', 'quantity' => 'Jumlah', 'damaged' => 'Rusak', 'available' => 'Tersedia', 'condition' => 'Kondisi', 'location' => 'Lokasi', 'status' => 'Status'],
            'Peminjaman Aset' => ['asset' => 'Aset', 'borrower' => 'Peminjam', 'purpose' => 'Tujuan', 'quantity' => 'Jumlah', 'returned' => 'Kembali', 'borrowed_on' => 'Tanggal Pinjam', 'due_on' => 'Tenggat', 'status' => 'Status'],
            'Kegiatan Pengendalian OPT/DPI' => ['date' => 'Tanggal', 'activity' => 'Kegiatan', 'opt_dpi' => 'OPT/DPI', 'commodity' => 'Komoditas', 'region' => 'Wilayah', 'affected_area' => 'Luas Sasaran', 'handled_area' => 'Luas Pengendalian', 'methods' => 'Metode', 'materials' => 'Bahan'],
            'Tren Luas Sasaran dan Tertangani' => ['period' => 'Bulan', 'affected_area' => 'Luas Sasaran (ha)', 'handled_area' => 'Luas Tertangani (ha)'],
        ];
        foreach ($headersBySection as $section => $columns) {
            $rows[] = [];
            $rows[] = [$section];
            $rows[] = array_values($columns);

            foreach ($data['sections'][$section] as $item) {
                $rows[] = array_map(fn ($key) => $item[$key] ?? '', array_keys($columns));
            }
        }

        return Spreadsheet::download(
            'rekap-brigade-'.now()->format('Ymd-His').'.xlsx',
            ['Rekapitulasi Brigade'],
            $rows,
        );
    }

    public function print(Request $request)
    {
        return response()->view('print.brigade-reports', $this->reportData($request));
    }

    /**
     * @return array<string, mixed>
     */
    private function reportData(Request $request): array
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'region_id' => ['nullable', 'integer', 'exists:regions,id'],
            'inventory_type' => ['nullable', Rule::in(array_keys(Pesticide::INVENTORY_TYPES))],
            'search' => ['nullable', 'string', 'max:120'],
            'activity_type' => ['nullable', Rule::in([
                'Gerakan Pengendalian',
                'Gerakan Penanganan',
                'Monitoring / Survei',
                'Sosialisasi / Penyuluhan',
                'Lainnya',
            ])],
        ]);
        $filters['from'] = $filters['from'] ?? now()->startOfYear()->toDateString();
        $filters['to'] = $filters['to'] ?? today()->toDateString();
        $region = isset($filters['region_id'])
            ? Region::query()->active()->whereIn('level', [
                Region::LEVEL_KABUPATEN,
                Region::LEVEL_KECAMATAN,
                Region::LEVEL_DESA,
            ])->findOrFail($filters['region_id'])
            : null;
        $inventoryType = $filters['inventory_type'] ?? null;

        $stockBalances = Pesticide::query()
            ->withLedgerStock()
            ->when($inventoryType, fn (Builder $query) => $query->where('inventory_type', $inventoryType))
            ->when($filters['search'] ?? null, fn (Builder $query, $search) => $query->where(
                fn (Builder $query) => $query->where('trade_name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%"),
            ))
            ->whereHas('batches')
            ->with(['batches' => fn ($query) => $query->withLedgerQuantity()->orderBy('expiry_date')])
            ->orderBy('trade_name')
            ->get()
            ->flatMap(fn (Pesticide $product) => $product->batches->map(fn ($batch) => [
                'code' => $product->code,
                'product' => $product->trade_name,
                'type' => $product->inventoryTypeLabel(),
                'batch' => $batch->batch_number,
                'quantity' => number_format($batch->ledgerQuantity(), 2, ',', '.'),
                'unit' => $batch->unit,
                'location' => $batch->storage_location ?: '-',
            ]))
            ->values();

        $transactionsQuery = StockTransaction::query()
            ->with(['details.pesticide:id,trade_name,inventory_type,unit', 'details.batch:id,batch_number'])
            ->whereDate('date', '>=', $filters['from'])
            ->whereDate('date', '<=', $filters['to'])
            ->whereIn('type', [StockTransaction::TYPE_IN, StockTransaction::TYPE_OUT])
            ->when($inventoryType, fn (Builder $query) => $query->whereHas(
                'details.pesticide',
                fn (Builder $product) => $product->where('inventory_type', $inventoryType),
            ))
            ->when($region, function (Builder $query) use ($region) {
                $query->where(function (Builder $query) use ($region) {
                    $query->whereHasMorph(
                        'reference',
                        [ActivityDocumentation::class],
                        fn (Builder $activity) => $this->applyActivityRegion($activity, $region),
                    )->orWhereHasMorph(
                        'reference',
                        [Distribution::class],
                        fn (Builder $distribution) => $this->applyUserRegion($distribution, $region, 'request.user'),
                    );
                });
            })
            ->orderByDesc('date')
            ->orderByDesc('id');
        $transactionsQuery = $transactionsQuery->get();
        $incomingTransactions = $transactionsQuery->where('type', StockTransaction::TYPE_IN)->count();
        $outgoingTransactions = $transactionsQuery->where('type', StockTransaction::TYPE_OUT)->count();
        $stockTrend = $transactionsQuery
            ->flatMap(fn (StockTransaction $transaction) => $transaction->details
                ->filter(fn ($detail) => ! $inventoryType || $detail->pesticide?->inventory_type === $inventoryType)
                ->filter(fn ($detail) => in_array($detail->direction, ['in', 'out'], true))
                ->map(fn ($detail) => [
                    'period' => $transaction->date->format('Y-m'),
                    'unit' => $detail->unit,
                    'direction' => $detail->direction,
                    'quantity' => (float) $detail->quantity,
                ]))
            ->groupBy(fn (array $movement) => $movement['period']."\0".$movement['unit'])
            ->map(fn ($movements) => [
                'period' => $movements->first()['period'],
                'unit' => $movements->first()['unit'],
                'incoming_quantity' => round($movements->where('direction', 'in')->sum('quantity'), 2),
                'outgoing_quantity' => round($movements->where('direction', 'out')->sum('quantity'), 2),
            ])
            ->sortBy(fn (array $movement) => $movement['period'].' '.$movement['unit'])
            ->values();
        $transactions = $transactionsQuery->map(function (StockTransaction $transaction) use ($inventoryType) {
            $details = $transaction->details
                ->filter(fn ($detail) => ! $inventoryType || $detail->pesticide?->inventory_type === $inventoryType);

            return [
                'number' => $transaction->number,
                'date' => $transaction->date->format('d-m-Y'),
                'type' => $transaction->typeLabel(),
                'items' => $details
                    ->map(fn ($detail) => ($detail->pesticide?->trade_name ?? 'Barang tidak tersedia')
                        .' · batch '.($detail->batch?->batch_number ?? $detail->batch_number ?? '-'))
                    ->implode('; '),
                'quantity' => number_format((float) $details->sum('quantity'), 2, ',', '.'),
                'notes' => $transaction->notes ?: '-',
            ];
        });

        $requestsQuery = PesticideRequest::query()
            ->with(['user:id,name,kabupaten,kecamatan,desa', 'commodity:id,name', 'optTarget:id,name'])
            ->whereDate('date', '>=', $filters['from'])
            ->whereDate('date', '<=', $filters['to'])
            ->when($region, fn (Builder $query) => $this->applyUserRegion($query, $region, 'user'))
            ->when($inventoryType, fn (Builder $query) => $query->whereHas(
                'details.pesticide',
                fn (Builder $product) => $product->where('inventory_type', $inventoryType),
            ))
            ->when($filters['search'] ?? null, fn (Builder $query, $search) => $query->where(
                fn (Builder $query) => $query->where('number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%")),
            ))
            ->orderByDesc('date')->orderByDesc('id');
        $requestRecords = $requestsQuery->with('distribution.details.pesticide:id,inventory_type')->get();
        $eligibleRequests = $requestRecords->reject(fn (PesticideRequest $item) => in_array($item->status, [
            PesticideRequest::STATUS_DRAFT,
            PesticideRequest::STATUS_REJECTED,
            PesticideRequest::STATUS_CANCELLED,
        ], true));
        $fulfilledRequests = $eligibleRequests->filter(fn (PesticideRequest $item) => (
            $item->status === PesticideRequest::STATUS_COMPLETED
            && $item->distribution
            && $item->distribution->date->lte($filters['to'])
            && $item->distribution->details->contains(
                fn ($detail) => ! $inventoryType || $detail->pesticide?->inventory_type === $inventoryType,
            )
        ))->count();
        $requestFulfillmentRate = $eligibleRequests->isNotEmpty()
            ? round($fulfilledRequests / $eligibleRequests->count() * 100, 1)
            : 0;
        $requests = $requestRecords->map(fn (PesticideRequest $item) => [
            'number' => $item->number,
            'date' => $item->date->format('d-m-Y'),
            'applicant' => $item->user?->name ?? '-',
            'region' => collect([$item->user?->desa, $item->user?->kecamatan, $item->user?->kabupaten])->filter()->implode(', ') ?: '-',
            'commodity' => $item->commodity?->name ?? '-',
            'opt_dpi' => $item->optTarget?->name ?? '-',
            'status' => $item->statusLabel(),
        ]);

        $distributionsQuery = Distribution::query()
            ->with(['request.user:id,name,kabupaten,kecamatan,desa', 'details.pesticide:id,trade_name,inventory_type'])
            ->whereDate('date', '>=', $filters['from'])
            ->whereDate('date', '<=', $filters['to'])
            ->when($region, fn (Builder $query) => $this->applyUserRegion($query, $region, 'request.user'))
            ->when($inventoryType, fn (Builder $query) => $query->whereHas(
                'details.pesticide',
                fn (Builder $product) => $product->where('inventory_type', $inventoryType),
            ))
            ->when($filters['search'] ?? null, fn (Builder $query, $search) => $query->where(
                fn (Builder $query) => $query->where('number', 'like', "%{$search}%")
                    ->orWhereHas('request.user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%")),
            ))
            ->orderByDesc('date')->orderByDesc('id');
        $distributionRecords = $distributionsQuery->get();
        $distributions = $distributionRecords->map(function (Distribution $item) use ($inventoryType) {
            $details = $item->details
                ->filter(fn ($detail) => ! $inventoryType || $detail->pesticide?->inventory_type === $inventoryType);

            return [
                'number' => $item->number,
                'date' => $item->date->format('d-m-Y'),
                'recipient' => $item->request?->user?->name ?? '-',
                'location' => $item->location ?: collect([
                    $item->request?->user?->desa,
                    $item->request?->user?->kecamatan,
                    $item->request?->user?->kabupaten,
                ])->filter()->implode(', '),
                'quantity' => number_format((float) $details->sum('quantity'), 2, ',', '.'),
                'officer' => $item->issued_by ?: '-',
                'status' => $item->status,
            ];
        });
        $regionalDistributions = $distributionRecords
            ->flatMap(function (Distribution $item) use ($inventoryType) {
                $user = $item->request?->user;
                $regionName = collect([$user?->kabupaten, $user?->kecamatan, $user?->desa])
                    ->filter()
                    ->implode(' / ') ?: ($item->location ?: 'Wilayah tidak dicatat');

                return $item->details
                    ->filter(fn ($detail) => ! $inventoryType || $detail->pesticide?->inventory_type === $inventoryType)
                    ->map(fn ($detail) => [
                        'period' => $item->date->format('Y-m'),
                        'region' => $regionName,
                        'unit' => $detail->unit,
                        'quantity' => (float) $detail->quantity,
                    ]);
            })
            ->groupBy(fn (array $distribution) => implode("\0", [
                $distribution['period'],
                $distribution['region'],
                $distribution['unit'],
            ]))
            ->map(fn ($items) => [
                'period' => $items->first()['period'],
                'region' => $items->first()['region'],
                'unit' => $items->first()['unit'],
                'quantity' => round($items->sum('quantity'), 2),
            ])
            ->sortBy(fn (array $distribution) => $distribution['period'].' '.$distribution['region'].' '.$distribution['unit'])
            ->values();

        $assetsQuery = BrigadeAsset::query()
            ->with(['kabupaten:id,name', 'kecamatan:id,name', 'desa:id,name'])
            ->when($region, fn (Builder $query) => $this->applyAssetRegion($query, $region))
            ->when($filters['search'] ?? null, fn (Builder $query, $search) => $query->where(
                fn (Builder $query) => $query->where('inventory_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('asset_type', 'like', "%{$search}%"),
            ))
            ->orderBy('name');
        $assets = $assetsQuery->get()->map(fn (BrigadeAsset $asset) => [
            'code' => $asset->inventory_code,
            'name' => $asset->name,
            'type' => $asset->asset_type,
            'quantity' => $asset->quantity,
            'damaged' => $asset->damaged_quantity,
            'available' => $asset->availableQuantity(),
            'condition' => BrigadeAsset::CONDITIONS[$asset->condition] ?? $asset->condition,
            'region' => collect([$asset->desa?->name, $asset->kecamatan?->name, $asset->kabupaten?->name])
                ->filter()
                ->implode(', '),
            'location' => $asset->location,
            'status' => BrigadeAsset::USAGE_STATUSES[$asset->usage_status] ?? $asset->usage_status,
        ]);

        $loansQuery = BrigadeAssetLoan::query()
            ->with([
                'asset:id,name,inventory_code,location,kabupaten_id,kecamatan_id,desa_id',
                'asset.kabupaten:id,name',
                'asset.kecamatan:id,name',
                'asset.desa:id,name',
            ])
            ->whereDate('borrowed_on', '>=', $filters['from'])
            ->whereDate('borrowed_on', '<=', $filters['to'])
            ->when($region, fn (Builder $query) => $query->whereHas(
                'asset',
                fn (Builder $asset) => $this->applyAssetRegion($asset, $region),
            ))
            ->when($filters['search'] ?? null, fn (Builder $query, $search) => $query->where(
                fn (Builder $query) => $query->where('borrower_name', 'like', "%{$search}%")
                    ->orWhereHas('asset', fn (Builder $asset) => $asset->where('name', 'like', "%{$search}%")),
            ))
            ->orderByDesc('borrowed_on')->orderByDesc('id');
        $loans = $loansQuery->get()->map(fn (BrigadeAssetLoan $loan) => [
            'asset' => $loan->asset?->name ?? '-',
            'region' => collect([
                $loan->asset?->desa?->name,
                $loan->asset?->kecamatan?->name,
                $loan->asset?->kabupaten?->name,
            ])->filter()->implode(', '),
            'borrower' => $loan->borrower_name,
            'purpose' => $loan->purpose,
            'quantity' => $loan->quantity,
            'returned' => $loan->returned_quantity,
            'borrowed_on' => $loan->borrowed_on->format('d-m-Y'),
            'due_on' => $loan->due_on?->format('d-m-Y') ?? '-',
            'status' => $loan->status,
        ]);

        $activitiesQuery = ActivityDocumentation::query()
            ->with([
                'commodity:id,name',
                'optTarget:id,name',
                'kabupaten:id,name',
                'kecamatan:id,name',
                'desa:id,name',
                'stockTransaction.details.pesticide:id,trade_name,inventory_type',
            ])
            ->whereDate('activity_date', '>=', $filters['from'])
            ->whereDate('activity_date', '<=', $filters['to'])
            ->when($region, fn (Builder $query) => $this->applyActivityRegion($query, $region))
            ->when($filters['activity_type'] ?? null, fn (Builder $query, $type) => $query->where('activity_type', $type))
            ->when($filters['search'] ?? null, fn (Builder $query, $search) => $query->where(
                fn (Builder $query) => $query->where('activity_name', 'like', "%{$search}%")
                    ->orWhere('incident_name', 'like', "%{$search}%"),
            ))
            ->when($inventoryType, fn (Builder $query) => $query->whereHas(
                'stockTransaction.details.pesticide',
                fn (Builder $product) => $product->where('inventory_type', $inventoryType),
            ))
            ->orderByDesc('activity_date')->orderByDesc('id');
        $activityRecords = $activitiesQuery->get();
        $activityTrend = $activityRecords
            ->groupBy(fn (ActivityDocumentation $activity) => $activity->activity_date->format('Y-m'))
            ->map(fn ($items, string $period) => [
                'period' => $period,
                'affected_area' => round((float) $items->sum('affected_area'), 2),
                'handled_area' => round((float) $items->sum('handled_area'), 2),
            ])
            ->sortKeys()
            ->values();
        $activities = $activityRecords->map(fn (ActivityDocumentation $activity) => [
            'date' => $activity->activity_date->format('d-m-Y'),
            'activity' => $activity->activity_name,
            'opt_dpi' => $activity->optTarget?->name ?? $activity->incident_name ?? '-',
            'commodity' => $activity->commodity?->name ?? '-',
            'region' => collect([$activity->desa?->name, $activity->kecamatan?->name, $activity->kabupaten?->name])->filter()->implode(', '),
            'affected_area' => $activity->affected_area,
            'handled_area' => $activity->handled_area,
            'methods' => implode(', ', $activity->methods ?? []),
            'materials' => $activity->stockTransaction?->details
                ->filter(fn ($detail) => ! $inventoryType || $detail->pesticide?->inventory_type === $inventoryType)
                ->map(fn ($detail) => ($detail->pesticide?->trade_name ?? 'Barang')
                    .' '.number_format((float) $detail->quantity, 2, ',', '.').' '.$detail->unit)
                ->implode('; ') ?? '-',
        ]);
        $affectedArea = (float) $activities->sum('affected_area');
        $handledArea = (float) $activities->sum('handled_area');

        $sections = [
            'Stok Saat Ini' => $stockBalances,
            'Transaksi Stok' => $transactions,
            'Tren Stok Masuk/Keluar' => $stockTrend,
            'Permohonan' => $requests,
            'Distribusi Bantuan' => $distributions,
            'Distribusi per Wilayah/Periode' => $regionalDistributions,
            'Inventaris Aset' => $assets,
            'Peminjaman Aset' => $loans,
            'Kegiatan Pengendalian OPT/DPI' => $activities,
            'Tren Luas Sasaran dan Tertangani' => $activityTrend,
        ];
        $summary = [
            'Jumlah barang dalam katalog' => Pesticide::query()
                ->when($inventoryType, fn (Builder $query) => $query->where('inventory_type', $inventoryType))
                ->count(),
            'Batch aktif tercatat' => $stockBalances->count(),
            'Transaksi stok pada periode' => $transactions->count(),
            'Penerimaan stok pada periode' => $incomingTransactions,
            'Pengeluaran stok pada periode' => $outgoingTransactions,
            'Permohonan pada periode' => $requests->count(),
            'Permohonan memenuhi syarat' => $eligibleRequests->count(),
            'Permohonan terpenuhi (%)' => $requestFulfillmentRate,
            'Distribusi bantuan pada periode' => $distributions->count(),
            'Aset terinventaris' => $assets->count(),
            'Unit aset rusak' => $assets->sum('damaged'),
            'Unit aset tersedia' => $assets->sum('available'),
            'Peminjaman pada periode' => $loans->count(),
            'Kegiatan pada periode' => $activities->count(),
            'Luas sasaran kegiatan (ha)' => round($affectedArea, 2),
            'Luas tertangani (ha)' => round($handledArea, 2),
            'Realisasi luas tertangani (%)' => $affectedArea > 0
                ? round($handledArea / $affectedArea * 100, 1)
                : 0,
        ];

        return [
            'filters' => [
                ...$filters,
                'region_id' => (string) ($filters['region_id'] ?? ''),
                'inventory_type' => $inventoryType ?? '',
                'activity_type' => $filters['activity_type'] ?? '',
                'search' => (string) ($filters['search'] ?? ''),
            ],
            'regions' => Region::query()->active()->whereIn('level', [
                Region::LEVEL_KABUPATEN,
                Region::LEVEL_KECAMATAN,
                Region::LEVEL_DESA,
            ])->orderBy('name')->get(['id', 'level', 'name']),
            'inventoryTypes' => Pesticide::INVENTORY_TYPES,
            'activityTypes' => [
                'Gerakan Pengendalian',
                'Gerakan Penanganan',
                'Monitoring / Survei',
                'Sosialisasi / Penyuluhan',
                'Lainnya',
            ],
            'summary' => $summary,
            'sections' => $sections,
        ];
    }

    private function applyActivityRegion(Builder $query, Region $region): Builder
    {
        return match ($region->level) {
            Region::LEVEL_KABUPATEN => $query->where('kabupaten_id', $region->id),
            Region::LEVEL_KECAMATAN => $query->where('kecamatan_id', $region->id),
            Region::LEVEL_DESA => $query->where('desa_id', $region->id),
            default => $query,
        };
    }

    private function applyAssetRegion(Builder $query, Region $region): Builder
    {
        return match ($region->level) {
            Region::LEVEL_KABUPATEN => $query->where('kabupaten_id', $region->id),
            Region::LEVEL_KECAMATAN => $query->where('kecamatan_id', $region->id),
            Region::LEVEL_DESA => $query->where('desa_id', $region->id),
            default => $query,
        };
    }

    private function applyUserRegion(Builder $query, Region $region, string $relation = ''): Builder
    {
        $column = match ($region->level) {
            Region::LEVEL_KABUPATEN => 'kabupaten',
            Region::LEVEL_KECAMATAN => 'kecamatan',
            Region::LEVEL_DESA => 'desa',
            default => null,
        };

        if (! $column) {
            return $query;
        }

        $relation = $relation !== '' ? $relation : 'user';

        return $query->whereHas($relation, fn (Builder $user) => $user->where(
            $column,
            'like',
            '%'.$region->name.'%',
        ));
    }
}
