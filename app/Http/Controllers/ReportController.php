<?php

namespace App\Http\Controllers;

use App\Models\BastDocument;
use App\Models\Distribution;
use App\Models\OptTarget;
use App\Models\PesticideBatch;
use App\Models\PesticideCategory;
use App\Models\PesticideRequest;
use App\Models\Procurement;
use App\Models\User;
use App\Support\CsvExport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public const TYPES = [
        'stock' => 'Laporan Stok Pestisida',
        'procurement' => 'Laporan Pengadaan Pestisida',
        'incoming' => 'Laporan Barang Masuk',
        'outgoing' => 'Laporan Barang Keluar',
        'requests' => 'Laporan Permohonan Petugas',
        'assistance' => 'Laporan Bantuan Pestisida',
        'bast' => 'Laporan BAST',
        'usage_category' => 'Laporan Penggunaan per Golongan',
        'usage_opt' => 'Laporan Penggunaan per OPT Sasaran',
        'distribution_region' => 'Laporan Distribusi per Wilayah',
    ];

    public function index(Request $request): Response
    {
        $type = $request->query('type', 'stock');
        $type = array_key_exists($type, self::TYPES) ? $type : 'stock';
        $filters = $request->only(['from', 'to', 'search', 'category_id', 'opt_target_id', 'kabupaten', 'kecamatan', 'status', 'user_id']);

        $report = $this->build($type, $filters);

        return Inertia::render('bridage/reports/index', [
            'types' => self::TYPES,
            'type' => $type,
            'title' => self::TYPES[$type],
            'columns' => $report['columns'],
            'rows' => $report['rows'],
            'summary' => $report['summary'],
            'filters' => $filters,
            'categories' => PesticideCategory::orderBy('name')->get(['id', 'name']),
            'optTargets' => OptTarget::orderBy('name')->get(['id', 'name']),
            'petugas' => User::where('role', User::ROLE_PETUGAS)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function export(Request $request)
    {
        $type = $request->query('type', 'stock');
        $type = array_key_exists($type, self::TYPES) ? $type : 'stock';
        $report = $this->build($type, $request->only(['from', 'to', 'search', 'category_id', 'opt_target_id', 'kabupaten', 'kecamatan', 'status', 'user_id']));

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map(
                fn ($label) => CsvExport::sanitizeCell($label),
                array_column($report['columns'], 'label'),
            ));

            foreach ($report['rows'] as $row) {
                fputcsv($out, array_map(
                    fn ($column) => CsvExport::sanitizeCell($row[$column['key']] ?? ''),
                    $report['columns'],
                ));
            }

            fclose($out);
        }, 'laporan-'.$type.'-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function print(Request $request)
    {
        $type = $request->query('type', 'stock');
        $type = array_key_exists($type, self::TYPES) ? $type : 'stock';
        $report = $this->build($type, $request->only(['from', 'to', 'search', 'category_id', 'opt_target_id', 'kabupaten', 'kecamatan', 'status', 'user_id']));

        return response()->view('print.report', [
            'title' => self::TYPES[$type],
            'columns' => $report['columns'],
            'rows' => $report['rows'],
            'summary' => $report['summary'],
            'filters' => $request->only(['from', 'to']),
        ]);
    }

    private function build(string $type, array $filters): array
    {
        return match ($type) {
            'procurement' => $this->procurement($filters),
            'incoming' => $this->stockFlow('in', $filters),
            'outgoing' => $this->stockFlow('out', $filters),
            'requests' => $this->requests($filters),
            'assistance' => $this->assistance($filters),
            'bast' => $this->bast($filters),
            'usage_category' => $this->usageByCategory($filters),
            'usage_opt' => $this->usageByOpt($filters),
            'distribution_region' => $this->distributionRegion($filters),
            default => $this->stock($filters),
        };
    }

    private function stock(array $filters): array
    {
        $rows = PesticideBatch::query()
            ->withLedgerQuantity()
            ->with(['pesticide' => fn ($query) => $query->withLedgerStock()->with('category')])
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->whereHas('pesticide', fn ($p) => $p->where('trade_name', 'like', "%{$search}%")))
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->whereHas('pesticide', fn ($p) => $p->where('category_id', $id)))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('expiry_date', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('expiry_date', '<=', $date))
            ->orderBy('expiry_date')
            ->get()
            ->map(fn (PesticideBatch $b) => [
                'code' => $b->pesticide?->code,
                'product' => $b->pesticide?->trade_name,
                'category' => $b->pesticide?->category?->name,
                'batch' => $b->batch_number,
                'expiry' => $b->expiry_date?->format('d-m-Y'),
                'quantity' => number_format($b->ledgerQuantity(), 2, ',', '.'),
                'unit' => $b->unit,
                'status' => $b->status(),
            ]);

        return [
            'columns' => [
                ['key' => 'code', 'label' => 'Kode'],
                ['key' => 'product', 'label' => 'Produk'],
                ['key' => 'category', 'label' => 'Golongan'],
                ['key' => 'batch', 'label' => 'Batch'],
                ['key' => 'expiry', 'label' => 'Kedaluwarsa'],
                ['key' => 'quantity', 'label' => 'Stok'],
                ['key' => 'unit', 'label' => 'Satuan'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
            'summary' => ['Total baris' => $rows->count()],
        ];
    }

    private function procurement(array $filters): array
    {
        $rows = Procurement::query()
            ->withCount('details')
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('date', '<=', $d))
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where('number', 'like', "%{$s}%")->orWhere('supplier', 'like', "%{$s}%"))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest('date')->get()
            ->map(fn ($p) => [
                'number' => $p->number,
                'date' => $p->date?->format('d-m-Y'),
                'supplier' => $p->supplier ?: '-',
                'items' => $p->details_count,
                'value' => 'Rp '.number_format((float) $p->total_value, 0, ',', '.'),
                'status' => ucfirst($p->status),
            ]);

        return [
            'columns' => [
                ['key' => 'number', 'label' => 'Nomor'],
                ['key' => 'date', 'label' => 'Tanggal'],
                ['key' => 'supplier', 'label' => 'Penyedia'],
                ['key' => 'items', 'label' => 'Jumlah Item'],
                ['key' => 'value', 'label' => 'Nilai'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
            'summary' => ['Total transaksi' => $rows->count()],
        ];
    }

    private function stockFlow(string $direction, array $filters): array
    {
        $rows = DB::table('stock_transaction_details')
            ->join('stock_transactions', 'stock_transactions.id', '=', 'stock_transaction_details.stock_transaction_id')
            ->join('pesticides', 'pesticides.id', '=', 'stock_transaction_details.pesticide_id')
            ->leftJoin('pesticide_categories', 'pesticide_categories.id', '=', 'pesticides.category_id')
            ->where('stock_transaction_details.direction', $direction)
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('stock_transactions.date', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('stock_transactions.date', '<=', $d))
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where('pesticides.trade_name', 'like', "%{$s}%"))
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('pesticides.category_id', $id))
            ->orderByDesc('stock_transactions.date')
            ->get([
                'stock_transactions.number', 'stock_transactions.date', 'pesticides.trade_name',
                'pesticide_categories.name as category', 'stock_transaction_details.batch_number',
                'stock_transaction_details.quantity', 'stock_transaction_details.unit',
                'stock_transactions.notes',
            ])
            ->map(fn ($row) => [
                'number' => $row->number,
                'date' => Carbon::parse($row->date)->format('d-m-Y'),
                'product' => $row->trade_name,
                'category' => $row->category,
                'batch' => $row->batch_number,
                'quantity' => number_format((float) $row->quantity, 2, ',', '.'),
                'unit' => $row->unit,
                'notes' => $row->notes,
            ]);

        return [
            'columns' => [
                ['key' => 'number', 'label' => 'Nomor'],
                ['key' => 'date', 'label' => 'Tanggal'],
                ['key' => 'product', 'label' => 'Produk'],
                ['key' => 'category', 'label' => 'Golongan'],
                ['key' => 'batch', 'label' => 'Batch'],
                ['key' => 'quantity', 'label' => 'Jumlah'],
                ['key' => 'unit', 'label' => 'Satuan'],
                ['key' => 'notes', 'label' => 'Keterangan'],
            ],
            'rows' => $rows,
            'summary' => ['Total baris' => $rows->count()],
        ];
    }

    private function requests(array $filters): array
    {
        $rows = PesticideRequest::query()
            ->with('user', 'commodity', 'optTarget')
            ->withCount('details')
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('date', '<=', $d))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['user_id'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filters['kabupaten'] ?? null, fn ($q, $k) => $q->whereHas('user', fn ($u) => $u->where('kabupaten', 'like', "%{$k}%")))
            ->when($filters['kecamatan'] ?? null, fn ($q, $k) => $q->whereHas('user', fn ($u) => $u->where('kecamatan', 'like', "%{$k}%")))
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where('number', 'like', "%{$s}%"))
            ->latest('date')->get()
            ->map(fn (PesticideRequest $r) => [
                'number' => $r->number,
                'date' => $r->date?->format('d-m-Y'),
                'petugas' => $r->user?->name,
                'kabupaten' => $r->user?->kabupaten,
                'kecamatan' => $r->user?->kecamatan,
                'commodity' => $r->commodity?->name,
                'opt' => $r->optTarget?->name,
                'items' => $r->details_count,
                'status' => $r->statusLabel(),
            ]);

        return [
            'columns' => [
                ['key' => 'number', 'label' => 'Nomor'],
                ['key' => 'date', 'label' => 'Tanggal'],
                ['key' => 'petugas', 'label' => 'Petugas'],
                ['key' => 'kabupaten', 'label' => 'Kabupaten'],
                ['key' => 'kecamatan', 'label' => 'Kecamatan'],
                ['key' => 'commodity', 'label' => 'Komoditas'],
                ['key' => 'opt', 'label' => 'OPT'],
                ['key' => 'items', 'label' => 'Item'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
            'summary' => ['Total permohonan' => $rows->count()],
        ];
    }

    private function assistance(array $filters): array
    {
        $rows = Distribution::query()
            ->with('request.user')
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('date', '<=', $d))
            ->when($filters['user_id'] ?? null, fn ($q, $id) => $q->whereHas('request', fn ($r) => $r->where('user_id', $id)))
            ->latest('date')->get()
            ->map(fn ($d) => [
                'number' => $d->number,
                'date' => $d->date?->format('d-m-Y'),
                'request' => $d->request?->number,
                'petugas' => $d->request?->user?->name,
                'quantity' => number_format((float) $d->total_quantity, 2, ',', '.'),
                'status' => $d->request?->statusLabel(),
            ]);

        return [
            'columns' => [
                ['key' => 'number', 'label' => 'Nomor Pengeluaran'],
                ['key' => 'date', 'label' => 'Tanggal'],
                ['key' => 'request', 'label' => 'Permohonan'],
                ['key' => 'petugas', 'label' => 'Petugas'],
                ['key' => 'quantity', 'label' => 'Jumlah'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $rows,
            'summary' => ['Total bantuan' => $rows->count()],
        ];
    }

    private function bast(array $filters): array
    {
        $rows = BastDocument::query()
            ->with('request.user', 'verifier')
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('date', '<=', $d))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where('number', 'like', "%{$s}%"))
            ->latest('date')->get()
            ->map(fn (BastDocument $b) => [
                'number' => $b->number,
                'date' => $b->date?->format('d-m-Y'),
                'request' => $b->request?->number,
                'petugas' => $b->request?->user?->name,
                'status' => $b->statusLabel(),
                'verifier' => $b->verifier?->name ?? '-',
            ]);

        return [
            'columns' => [
                ['key' => 'number', 'label' => 'Nomor BAST'],
                ['key' => 'date', 'label' => 'Tanggal'],
                ['key' => 'request', 'label' => 'Permohonan'],
                ['key' => 'petugas', 'label' => 'Petugas'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'verifier', 'label' => 'Diverifikasi Oleh'],
            ],
            'rows' => $rows,
            'summary' => ['Total BAST' => $rows->count()],
        ];
    }

    private function usageByCategory(array $filters): array
    {
        $rows = DB::table('stock_transaction_details')
            ->join('stock_transactions', 'stock_transactions.id', '=', 'stock_transaction_details.stock_transaction_id')
            ->join('pesticides', 'pesticides.id', '=', 'stock_transaction_details.pesticide_id')
            ->join('pesticide_categories', 'pesticide_categories.id', '=', 'pesticides.category_id')
            ->where('stock_transaction_details.direction', 'out')
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('stock_transactions.date', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('stock_transactions.date', '<=', $d))
            ->groupBy('pesticide_categories.name')
            ->orderByDesc('total')
            ->get([
                'pesticide_categories.name as category',
                DB::raw('SUM(stock_transaction_details.quantity) as total'),
            ])
            ->map(fn ($r) => [
                'category' => $r->category,
                'total' => number_format((float) $r->total, 2, ',', '.'),
            ]);

        return [
            'columns' => [
                ['key' => 'category', 'label' => 'Golongan'],
                ['key' => 'total', 'label' => 'Total Keluar'],
            ],
            'rows' => $rows,
            'summary' => ['Total golongan' => $rows->count()],
        ];
    }

    private function usageByOpt(array $filters): array
    {
        $rows = DB::table('pesticide_request_details')
            ->join('pesticide_requests', 'pesticide_requests.id', '=', 'pesticide_request_details.pesticide_request_id')
            ->join('opt_targets', 'opt_targets.id', '=', 'pesticide_requests.opt_target_id')
            ->whereIn('pesticide_requests.status', [
                PesticideRequest::STATUS_APPROVED,
                PesticideRequest::STATUS_PREPARING,
                PesticideRequest::STATUS_PROCESSING,
                PesticideRequest::STATUS_COMPLETED,
            ])
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('pesticide_requests.date', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('pesticide_requests.date', '<=', $d))
            ->when($filters['opt_target_id'] ?? null, fn ($q, $id) => $q->where('opt_targets.id', $id))
            ->groupBy('opt_targets.name', 'opt_targets.type')
            ->orderByDesc('total')
            ->get([
                'opt_targets.name', 'opt_targets.type',
                DB::raw('SUM(pesticide_request_details.quantity_approved) as total'),
                DB::raw('COUNT(DISTINCT pesticide_requests.id) as requests'),
            ])
            ->map(fn ($r) => [
                'opt' => $r->name,
                'type' => $r->type,
                'requests' => $r->requests,
                'total' => number_format((float) $r->total, 2, ',', '.'),
            ]);

        return [
            'columns' => [
                ['key' => 'opt', 'label' => 'OPT Sasaran'],
                ['key' => 'type', 'label' => 'Jenis'],
                ['key' => 'requests', 'label' => 'Jumlah Permohonan'],
                ['key' => 'total', 'label' => 'Jumlah Disetujui'],
            ],
            'rows' => $rows,
            'summary' => ['Total OPT' => $rows->count()],
        ];
    }

    private function distributionRegion(array $filters): array
    {
        $rows = DB::table('distributions')
            ->join('pesticide_requests', 'pesticide_requests.id', '=', 'distributions.pesticide_request_id')
            ->join('users', 'users.id', '=', 'pesticide_requests.user_id')
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('distributions.date', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('distributions.date', '<=', $d))
            ->when($filters['kabupaten'] ?? null, fn ($q, $k) => $q->where('users.kabupaten', 'like', "%{$k}%"))
            ->when($filters['kecamatan'] ?? null, fn ($q, $k) => $q->where('users.kecamatan', 'like', "%{$k}%"))
            ->groupBy('users.kabupaten', 'users.kecamatan')
            ->orderByDesc('total')
            ->get([
                DB::raw("COALESCE(users.kabupaten, '-') as kabupaten"),
                DB::raw("COALESCE(users.kecamatan, '-') as kecamatan"),
                DB::raw('SUM(distributions.total_quantity) as total'),
            ])
            ->map(fn ($r) => [
                'kabupaten' => $r->kabupaten,
                'kecamatan' => $r->kecamatan,
                'total' => number_format((float) $r->total, 2, ',', '.'),
            ]);

        return [
            'columns' => [
                ['key' => 'kabupaten', 'label' => 'Kabupaten'],
                ['key' => 'kecamatan', 'label' => 'Kecamatan'],
                ['key' => 'total', 'label' => 'Total Distribusi'],
            ],
            'rows' => $rows,
            'summary' => ['Total wilayah' => $rows->count()],
        ];
    }
}
