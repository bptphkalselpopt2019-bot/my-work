<?php

namespace App\Http\Controllers;

use App\Models\ActiveIngredient;
use App\Models\BastDocument;
use App\Models\BastUpload;
use App\Models\BrigadeAssetEvent;
use App\Models\BrigadeAssetLoan;
use App\Models\Commodity;
use App\Models\Distribution;
use App\Models\DpiReport;
use App\Models\IsoEquipment;
use App\Models\IsoPersonnel;
use App\Models\IsoTestRequest;
use App\Models\OptAttackReport;
use App\Models\OptTarget;
use App\Models\Pesticide;
use App\Models\PesticideBatch;
use App\Models\PesticideCategory;
use App\Models\PesticideRequest;
use App\Models\Procurement;
use App\Models\Region;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\StockLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isPetugas()) {
            return redirect()->route($this->petugasLandingRoute($user));
        }

        $year = now()->year;
        $isoPending = IsoTestRequest::where('status', IsoTestRequest::STATUS_PENDING_REVIEW)->count();
        $brigadePending = PesticideRequest::whereIn('status', [
            PesticideRequest::STATUS_SUBMITTED,
            PesticideRequest::STATUS_VERIFYING,
        ])->count();
        $reportingYear = OptAttackReport::whereYear('created_at', $year)->count()
            + DpiReport::whereYear('created_at', $year)->count();

        $masterData = [
            'commodities' => Commodity::count(),
            'opt_targets' => OptTarget::count(),
            'pesticides' => Pesticide::count(),
            'categories' => PesticideCategory::count(),
            'ingredients' => ActiveIngredient::count(),
            'regions' => Region::count(),
        ];

        return Inertia::render('dashboard', [
            'overview' => [
                'accounts' => [
                    'total' => User::count(),
                    'active' => User::where('is_active', true)->count(),
                    'admins' => User::where('role', User::ROLE_ADMIN)->count(),
                ],
                'iso' => [
                    'requests' => IsoTestRequest::count(),
                    'open_requests' => IsoTestRequest::open()->count(),
                    'pending_review' => $isoPending,
                    'equipment' => IsoEquipment::count(),
                    'personnel' => IsoPersonnel::count(),
                ],
                'brigade' => [
                    'requests' => PesticideRequest::whereNotIn('status', [
                        PesticideRequest::STATUS_DRAFT,
                        PesticideRequest::STATUS_CANCELLED,
                    ])->count(),
                    'pending_requests' => $brigadePending,
                    'available_batches' => PesticideBatch::query()
                        ->withLedgerQuantity()
                        ->whereDate('expiry_date', '>=', now()->toDateString())
                        ->whereRaw('COALESCE(('.StockLedger::batchBalanceSubquery()->toSql().'), 0) > 0')
                        ->count(),
                    'procurements_year' => Procurement::whereYear('date', $year)
                        ->whereIn('status', ['partially_received', 'received'])
                        ->count(),
                    'pending_bast' => BastDocument::whereIn('status', [
                        BastDocument::STATUS_PENDING_UPLOAD,
                        BastDocument::STATUS_UPLOADED,
                    ])->count(),
                ],
                'reporting' => [
                    'opt_reports' => OptAttackReport::count(),
                    'dpi_reports' => DpiReport::count(),
                    'reports_year' => $reportingYear,
                ],
                'master' => [
                    ...$masterData,
                    'total' => array_sum($masterData),
                ],
            ],
            'year' => $year,
        ]);
    }

    public function brigade(Request $request)
    {
        if ($request->user()->isPetugas() && ! $request->user()->canAccessModule('brigade')) {
            abort(403);
        }

        $year = now()->year;
        $yearStart = sprintf('%d-01-01', $year);
        $yearEnd = sprintf('%d-01-01', $year + 1);
        $totalStock = StockLedger::totalBalance();

        // 9.10B.1: satu query GROUP BY per grafik, dengan filter rentang tanggal
        // agar tidak memanggil strftime() pada kolom yang difilter.
        $procurementMonthlyRows = Procurement::query()
            ->whereIn('status', ['partially_received', 'received'])
            ->where('date', '>=', $yearStart)
            ->where('date', '<', $yearEnd)
            ->selectRaw("strftime('%m', date) as month, SUM(total_value) as total")
            ->groupByRaw("strftime('%m', date)")
            ->get()
            ->keyBy('month')
            ->map(fn ($row) => (float) $row->total);

        $monthlyProcurement = collect(range(1, 12))
            ->map(fn (int $month) => $procurementMonthlyRows->get(sprintf('%02d', $month), 0.0));

        $outgoingMonthlyRows = StockTransaction::query()
            ->where('type', StockTransaction::TYPE_OUT)
            ->where('date', '>=', $yearStart)
            ->where('date', '<', $yearEnd)
            ->selectRaw("strftime('%m', date) as month, SUM(total_quantity) as total")
            ->groupByRaw("strftime('%m', date)")
            ->get()
            ->keyBy('month')
            ->map(fn ($row) => (float) $row->total);

        $monthlyOutgoing = collect(range(1, 12))
            ->map(fn (int $month) => $outgoingMonthlyRows->get(sprintf('%02d', $month), 0.0));

        $stockByCategory = PesticideCategory::query()
            ->leftJoin('pesticides', 'pesticides.category_id', '=', 'pesticide_categories.id')
            ->leftJoin('pesticide_batches', function ($join) {
                $join->on('pesticide_batches.pesticide_id', '=', 'pesticides.id')
                    ->whereDate('pesticide_batches.expiry_date', '>=', now()->toDateString());
            })
            ->leftJoin('stock_transaction_details as std', 'std.batch_id', '=', 'pesticide_batches.id')
            ->groupBy('pesticide_categories.id', 'pesticide_categories.name')
            ->orderBy('pesticide_categories.name')
            ->get([
                'pesticide_categories.name',
                DB::raw("COALESCE(SUM(CASE WHEN std.direction = 'in' THEN std.quantity WHEN std.direction = 'out' THEN -std.quantity ELSE 0 END), 0) as total"),
            ]);

        // 9.10B.1: satu query GROUP BY status dipakai grafik dan statistik.
        $requestStatusCounts = PesticideRequest::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total);

        $requestStatus = collect(PesticideRequest::STATUSES)->map(function (string $label, string $status) use ($requestStatusCounts) {
            return [
                'status' => $label,
                'total' => $requestStatusCounts->get($status, 0),
            ];
        })->values();

        $distributionByKecamatan = DB::table('distributions')
            ->join('pesticide_requests', 'pesticide_requests.id', '=', 'distributions.pesticide_request_id')
            ->join('users', 'users.id', '=', 'pesticide_requests.user_id')
            ->selectRaw("COALESCE(NULLIF(users.kecamatan, ''), 'Tidak diketahui') as kecamatan, SUM(distributions.total_quantity) as total")
            ->groupByRaw("COALESCE(NULLIF(users.kecamatan, ''), 'Tidak diketahui')")
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $stats = [
            'categories' => PesticideCategory::count(),
            'pesticides' => Pesticide::count(),
            'stock' => $totalStock,
            'stock_value' => (float) DB::table('stock_transaction_details as std')
                ->join('pesticide_batches as pb', 'pb.id', '=', 'std.batch_id')
                ->whereDate('pb.expiry_date', '>=', now()->toDateString())
                ->selectRaw("COALESCE(SUM(CASE WHEN std.direction = 'in' THEN std.quantity WHEN std.direction = 'out' THEN -std.quantity ELSE 0 END * COALESCE(pb.price, 0)), 0) as total")
                ->value('total'),
            'procurement_year_count' => Procurement::whereIn('status', ['partially_received', 'received'])
                ->where('date', '>=', $yearStart)->where('date', '<', $yearEnd)->count(),
            'procurement_year_value' => (float) Procurement::whereIn('status', ['partially_received', 'received'])
                ->where('date', '>=', $yearStart)->where('date', '<', $yearEnd)->sum('total_value'),
            'requests_total' => $requestStatusCounts->reject(function ($total, $status) {
                return $status === null || $status === ''
                    || in_array($status, [PesticideRequest::STATUS_DRAFT, PesticideRequest::STATUS_CANCELLED], true);
            })->sum(),
            'requests_pending' => collect([PesticideRequest::STATUS_SUBMITTED, PesticideRequest::STATUS_VERIFYING])
                ->sum(fn (string $status) => $requestStatusCounts->get($status, 0)),
            'requests_approved' => collect([PesticideRequest::STATUS_APPROVED, PesticideRequest::STATUS_PREPARING])
                ->sum(fn (string $status) => $requestStatusCounts->get($status, 0)),
            'requests_rejected' => $requestStatusCounts->get(PesticideRequest::STATUS_REJECTED, 0),
            'bast_pending_upload' => BastDocument::where('status', BastDocument::STATUS_PENDING_UPLOAD)->count(),
            'bast_pending_verify' => BastDocument::where('status', BastDocument::STATUS_UPLOADED)->count(),
            'low_stock' => StockLedger::lowStockProductCount(),
        ];

        return Inertia::render('bridage/dashboard', [
            'stats' => $stats,
            'alerts' => $this->operationalAlerts($request->user()),
            'charts' => [
                'stockByCategory' => $stockByCategory,
                'procurementMonthly' => $monthlyProcurement,
                'outgoingMonthly' => $monthlyOutgoing,
                'requestStatus' => $requestStatus,
                'distributionByKecamatan' => $distributionByKecamatan,
            ],
            'recent' => [
                'procurements' => Procurement::with('creator')->latest('date')->latest('id')->limit(5)->get(),
                'requests' => PesticideRequest::with('user', 'details')->latest('date')->latest('id')->limit(5)->get(),
                'approvals' => PesticideRequest::with('user', 'approver')->whereNotNull('approved_at')->latest('approved_at')->limit(5)->get(),
                'distributions' => Distribution::with('request.user')->latest('date')->latest('id')->limit(5)->get(),
                'bastUploads' => BastUpload::with('bast', 'uploader')->latest()->limit(5)->get(),
            ],
        ]);
    }

    /**
     * E-01: halaman muka petugas harus mengikuti modul yang benar-benar
     * dimiliki. Rute requests.index hanya tersedia untuk brigade/reporting,
     * sehingga petugas ISO sebelumnya selalu berujung halaman 403.
     */
    private function petugasLandingRoute(User $user): string
    {
        if ($user->canAccessModule('brigade')) {
            return 'requests.index';
        }

        $hasIsoPosition = IsoPersonnel::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->exists();

        if ($user->canAccessModule('iso') && $hasIsoPosition) {
            return 'iso-17025.test-requests.index';
        }

        if ($user->canAccessModule('reporting')) {
            return 'opt-report-recap.index';
        }

        abort(403, 'Akun Anda belum memiliki modul yang dapat dibuka. Hubungi administrator.');
    }

    private function operationalAlerts(User $user): array
    {
        $alerts = collect();
        $stockBalance = StockLedger::pesticideBalanceSubquery();
        $lowStock = Pesticide::query()
            ->withLedgerStock('current_stock')
            ->where('is_active', true)
            ->where('min_stock', '>', 0)
            ->whereRaw('COALESCE(('.$stockBalance->toSql().'), 0) <= pesticides.min_stock', $stockBalance->getBindings())
            ->orderBy('trade_name')
            ->limit(10)
            ->get();

        foreach ($lowStock as $pesticide) {
            $balance = (float) $pesticide->current_stock;
            $alerts->push([
                'category' => 'Stok menipis',
                'title' => 'Stok '.$pesticide->trade_name.' menipis',
                'message' => number_format($balance, 2, ',', '.').' '.$pesticide->unit
                    .' tersisa dari batas minimum '.number_format((float) $pesticide->min_stock, 2, ',', '.').' '.$pesticide->unit.'.',
                'type' => $balance <= 0 ? 'error' : 'warning',
                'sort_date' => today()->toDateString(),
                'href' => route('stock.card', $pesticide->id),
            ]);
        }

        $batchBalance = StockLedger::batchBalanceSubquery();
        $expiringBatches = PesticideBatch::query()
            ->with('pesticide:id,trade_name')
            ->withLedgerQuantity()
            ->whereDate('expiry_date', '<=', today()->addDays(90))
            ->whereRaw('COALESCE(('.$batchBalance->toSql().'), 0) > 0', $batchBalance->getBindings())
            ->orderBy('expiry_date')
            ->limit(10)
            ->get();

        foreach ($expiringBatches as $batch) {
            $expired = $batch->expiry_date?->isBefore(today());
            $alerts->push([
                'category' => $expired ? 'Stok kedaluwarsa' : 'Mendekati kedaluwarsa',
                'title' => ($batch->pesticide?->trade_name ?? 'Produk tidak diketahui').' · '.$batch->batch_number,
                'message' => 'Sisa '.$batch->ledgerQuantity().' '.$batch->unit
                    .' · tanggal kedaluwarsa '.$batch->expiry_date?->format('d-m-Y').'.',
                'type' => $expired ? 'error' : 'warning',
                'sort_date' => $batch->expiry_date?->toDateString() ?? today()->toDateString(),
                'href' => route('stock.card', $batch->pesticide_id),
            ]);
        }

        if ($user->isAdmin()) {
            PesticideRequest::query()
                ->whereIn('status', [
                    PesticideRequest::STATUS_SUBMITTED,
                    PesticideRequest::STATUS_VERIFYING,
                    PesticideRequest::STATUS_APPROVED,
                    PesticideRequest::STATUS_PREPARING,
                    PesticideRequest::STATUS_PROCESSING,
                ])
                ->where('updated_at', '<=', now()->subDays(7))
                ->with('user:id,name')
                ->orderBy('updated_at')
                ->limit(10)
                ->get()
                ->each(function (PesticideRequest $request) use ($alerts) {
                    $days = now()->diffInDays($request->updated_at);
                    $alerts->push([
                        'category' => 'Permohonan tertunda',
                        'title' => 'Permohonan '.$request->number.' belum diproses',
                        'message' => $request->statusLabel().' · '.$days.' hari tanpa pembaruan.',
                        'type' => 'warning',
                        'sort_date' => $request->updated_at?->toDateString() ?? today()->toDateString(),
                        'href' => route('requests.show', $request),
                    ]);
                });
        }

        BrigadeAssetLoan::query()
            ->whereIn('status', ['dipinjam', 'sebagian_dikembalikan'])
            ->whereNotNull('due_on')
            ->whereDate('due_on', '<', today())
            ->when(! $user->isAdmin(), fn ($query) => $query->where('created_by', $user->id))
            ->with('asset:id,name')
            ->orderBy('due_on')
            ->limit(10)
            ->get()
            ->each(function (BrigadeAssetLoan $loan) use ($alerts) {
                $alerts->push([
                    'category' => 'Peminjaman terlambat',
                    'title' => 'Pengembalian '.$loan->asset?->name.' terlambat',
                    'message' => $loan->borrower_name.' · tenggat '.$loan->due_on?->format('d-m-Y').'.',
                    'type' => 'error',
                    'sort_date' => $loan->due_on?->toDateString() ?? today()->toDateString(),
                    'href' => route('brigade.assets.show', $loan->brigade_asset_id),
                ]);
            });

        if ($user->isAdmin()) {
            BrigadeAssetEvent::query()
                ->where('event_type', 'pemeliharaan')
                ->where('status', 'selesai')
                ->whereNotNull('next_due_on')
                ->whereDate('next_due_on', '<=', today()->addDays(14))
                ->whereNotExists(function ($query) {
                    $query->selectRaw('1')
                        ->from('brigade_asset_events as newer')
                        ->whereColumn('newer.brigade_asset_id', 'brigade_asset_events.brigade_asset_id')
                        ->where('newer.event_type', 'pemeliharaan')
                        ->where('newer.status', 'selesai')
                        ->where(function ($builder) {
                            $builder->whereColumn('newer.performed_on', '>', 'brigade_asset_events.performed_on')
                                ->orWhere(function ($sameDay) {
                                    $sameDay->whereColumn('newer.performed_on', 'brigade_asset_events.performed_on')
                                        ->whereColumn('newer.id', '>', 'brigade_asset_events.id');
                                });
                        });
                })
                ->with('asset:id,name')
                ->orderBy('next_due_on')
                ->limit(10)
                ->get()
                ->each(function (BrigadeAssetEvent $event) use ($alerts) {
                    $overdue = $event->next_due_on?->isBefore(today());
                    $alerts->push([
                        'category' => $overdue ? 'Pemeliharaan terlambat' : 'Jadwal pemeliharaan',
                        'title' => 'Pemeliharaan '.$event->asset?->name,
                        'message' => 'Jadwal '.($overdue ? 'terlewat sejak ' : 'jatuh pada ')
                            .$event->next_due_on?->format('d-m-Y').'.',
                        'type' => $overdue ? 'error' : 'warning',
                        'sort_date' => $event->next_due_on?->toDateString() ?? today()->toDateString(),
                        'href' => route('brigade.assets.show', $event->brigade_asset_id),
                    ]);
                });
        }

        return $alerts
            ->sort(fn (array $first, array $second) => [
                $first['type'] === 'error' ? 0 : 1,
                $first['sort_date'],
            ] <=> [
                $second['type'] === 'error' ? 0 : 1,
                $second['sort_date'],
            ])
            ->take(30)
            ->map(fn (array $alert) => collect($alert)->except('sort_date')->all())
            ->values()
            ->all();
    }
}
