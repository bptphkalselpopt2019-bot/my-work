<?php

namespace App\Http\Controllers;

use App\Models\Pesticide;
use App\Models\Procurement;
use App\Models\ProcurementReceipt;
use App\Models\StockTransaction;
use App\Services\StockService;
use App\Support\AuditLogger;
use App\Support\DocumentNumber;
use App\Support\SecureUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProcurementController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'from', 'to']);

        $procurements = Procurement::query()
            ->with('creator')
            ->withCount('details')
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('number', 'like', "%{$search}%")
                        ->orWhere('supplier', 'like', "%{$search}%")
                        ->orWhere('document_number', 'like', "%{$search}%")
                        ->orWhere('requirement', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('date', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('date', '<=', $date))
            ->latest('date')->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('bridage/procurements/index', [
            'procurements' => $procurements,
            'filters' => $filters,
            'canManage' => $request->user()->isAdmin(),
            'stats' => [
                'total' => Procurement::count(),
                'received' => Procurement::where('status', 'received')->count(),
                'partially_received' => Procurement::where('status', 'partially_received')->count(),
                'pending' => Procurement::where('status', 'pending_verification')->count(),
                'proposed' => Procurement::where('status', 'proposed')->count(),
                'in_process' => Procurement::whereIn('status', ['approved', 'ordered'])->count(),
                'draft' => Procurement::where('status', 'draft')->count(),
                'value' => (float) Procurement::sum('budget_amount'),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()->isAdmin(), 403, 'Hanya admin yang dapat membuat usulan pengadaan.');

        return Inertia::render('bridage/procurements/form', [
            'procurement' => null,
            'pesticides' => Pesticide::active()->with('category:id,name')->orderBy('trade_name')->get(['id', 'trade_name', 'code', 'unit', 'active_ingredient', 'category_id']),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Hanya admin yang dapat membuat usulan pengadaan.');

        $data = $this->validated($request);

        $procurement = DB::transaction(function () use ($data, $request) {
            $total = collect($data['items'])->sum(function (array $item) {
                $subtotal = (float) ($item['unit_price'] ?? 0) * (float) $item['quantity'];

                return $subtotal;
            });

            $procurement = Procurement::create([
                'number' => DocumentNumber::make('PGD', new Procurement),
                'date' => $data['date'],
                'source' => $data['source'] ?? null,
                'requirement' => $data['requirement'] ?? null,
                'receipt_origin' => 'procurement',
                'supplier' => $data['supplier'] ?? null,
                'document_number' => $data['document_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'draft',
                'total_value' => 0,
                'budget_amount' => $data['budget_amount'] ?? $total,
                'created_by' => $request->user()->id,
            ]);

            foreach ($data['items'] as $item) {
                $procurement->details()->create([
                    'pesticide_id' => $item['pesticide_id'],
                    'batch_number' => null,
                    'storage_location' => null,
                    'production_date' => null,
                    'expiry_date' => null,
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'],
                    'unit_price' => $item['unit_price'] ?? 0,
                    'subtotal' => (float) ($item['unit_price'] ?? 0) * (float) $item['quantity'],
                ]);
            }

            if ($request->hasFile('document')) {
                $procurement->update([
                    'document_path' => SecureUpload::store($request->file('document'), 'procurements'),
                ]);
            }

            return $procurement;
        });

        if ($data['action'] === 'submit') {
            $procurement->update(['status' => 'proposed']);
            AuditLogger::log('procurement.proposed', 'Mengajukan usulan pengadaan '.$procurement->number, $procurement);
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Usulan pengadaan diajukan. Stok belum bertambah.']);
        } else {
            AuditLogger::log('procurement.created', 'Membuat rencana pengadaan '.$procurement->number, $procurement);
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Rencana pengadaan tersimpan sebagai draft. Stok belum bertambah.']);
        }

        return to_route('procurements.show', $procurement);
    }

    public function show(Request $request, Procurement $procurement): Response
    {
        $procurement->load([
            'details.pesticide',
            'details.batch',
            'details.receiptDetails.receipt',
            'creator',
            'verifier',
            'receipts.details.pesticide',
            'receipts.details.procurementDetail',
            'receipts.creator',
            'receipts.verifier',
        ]);

        return Inertia::render('bridage/procurements/show', [
            'procurement' => $procurement,
            'canManage' => $request->user()->isAdmin(),
            'transactions' => StockTransaction::with('details')
                ->where(function ($query) use ($procurement) {
                    $query->where(function ($query) use ($procurement) {
                        $query->where('reference_type', Procurement::class)
                            ->where('reference_id', $procurement->id);
                    })->orWhere(function ($query) use ($procurement) {
                        $query->where('reference_type', ProcurementReceipt::class)
                            ->whereIn('reference_id', $procurement->receipts()->select('id'));
                    });
                })
                ->get(),
        ]);
    }

    public function approve(Request $request, Procurement $procurement)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $this->transition($procurement, 'proposed', 'approved', 'procurement.approved', 'Menyetujui usulan pengadaan ');

        return back();
    }

    public function order(Request $request, Procurement $procurement)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $this->transition($procurement, 'approved', 'ordered', 'procurement.ordered', 'Memproses pengadaan ');

        return back();
    }

    public function createReceipt(Request $request, Procurement $procurement): Response
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_unless(in_array($procurement->status, ['ordered', 'partially_received'], true), 409, 'Penerimaan hanya dapat dicatat untuk pengadaan yang sedang berjalan.');
        abort_if($procurement->receipts()->where('status', ProcurementReceipt::STATUS_PENDING_VERIFICATION)->exists(), 409, 'Selesaikan verifikasi penerimaan sebelumnya terlebih dahulu.');

        $procurement->load('details.pesticide');
        $received = DB::table('procurement_receipt_details as prd')
            ->join('procurement_receipts as pr', 'pr.id', '=', 'prd.procurement_receipt_id')
            ->where('pr.procurement_id', $procurement->id)
            ->where('pr.status', ProcurementReceipt::STATUS_RECEIVED)
            ->selectRaw('prd.procurement_detail_id, SUM(prd.quantity) as quantity')
            ->groupBy('prd.procurement_detail_id')
            ->pluck('quantity', 'procurement_detail_id');

        $lines = $procurement->details->map(fn ($line) => [
            'id' => $line->id,
            'pesticide_id' => $line->pesticide_id,
            'product' => $line->pesticide?->trade_name,
            'code' => $line->pesticide?->code,
            'quantity' => (float) $line->quantity,
            'received_quantity' => (float) ($received[$line->id] ?? 0),
            'remaining_quantity' => max(0, (float) $line->quantity - (float) ($received[$line->id] ?? 0)),
            'unit' => $line->unit,
            'unit_price' => (float) $line->unit_price,
        ])->filter(fn (array $line) => $line['remaining_quantity'] > 0)->values();

        return Inertia::render('bridage/procurements/receipt-form', [
            'procurement' => $procurement->only(['id', 'number', 'supplier']),
            'lines' => $lines,
        ]);
    }

    public function storeReceipt(Request $request, Procurement $procurement)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate([
            'received_on' => ['required', 'date'],
            'delivery_document_number' => ['nullable', 'string', 'max:100'],
            'received_by' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.procurement_detail_id' => ['required', 'integer', 'distinct', 'exists:procurement_details,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.batch_number' => ['required', 'string', 'max:80'],
            'items.*.storage_location' => ['nullable', 'string', 'max:150'],
            'items.*.production_date' => ['nullable', 'date'],
            'items.*.expiry_date' => ['required', 'date', 'after:received_on'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $receipt = DB::transaction(function () use ($data, $request, $procurement) {
            $locked = Procurement::query()->lockForUpdate()->findOrFail($procurement->id);
            if (! in_array($locked->status, ['ordered', 'partially_received'], true)
                || $locked->receipts()->where('status', ProcurementReceipt::STATUS_PENDING_VERIFICATION)->exists()) {
                throw ValidationException::withMessages([
                    'procurement' => 'Pengadaan tidak dapat menerima barang saat ini. Periksa status dan verifikasi penerimaan sebelumnya.',
                ]);
            }

            $receipt = $locked->receipts()->create([
                'number' => DocumentNumber::make('TRM', new ProcurementReceipt),
                'received_on' => $data['received_on'],
                'delivery_document_number' => $data['delivery_document_number'] ?? null,
                'received_by' => $data['received_by'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => ProcurementReceipt::STATUS_PENDING_VERIFICATION,
                'created_by' => $request->user()->id,
                'document_path' => $request->hasFile('document')
                    ? SecureUpload::store($request->file('document'), 'procurement-receipts')
                    : null,
            ]);

            $received = DB::table('procurement_receipt_details as prd')
                ->join('procurement_receipts as pr', 'pr.id', '=', 'prd.procurement_receipt_id')
                ->where('pr.procurement_id', $locked->id)
                ->where('pr.status', ProcurementReceipt::STATUS_RECEIVED)
                ->selectRaw('prd.procurement_detail_id, SUM(prd.quantity) as quantity')
                ->groupBy('prd.procurement_detail_id')
                ->pluck('quantity', 'procurement_detail_id');
            $lines = $locked->details()
                ->with('pesticide')
                ->whereIn('id', collect($data['items'])->pluck('procurement_detail_id'))
                ->get()
                ->keyBy('id');

            foreach ($data['items'] as $item) {
                $line = $lines->get((int) $item['procurement_detail_id']);
                if (! $line || $line->procurement_id !== $locked->id) {
                    throw ValidationException::withMessages([
                        'items' => 'Rincian penerimaan tidak sesuai dengan usulan pengadaan ini.',
                    ]);
                }

                $remaining = (float) $line->quantity - (float) ($received[$line->id] ?? 0);
                if ((float) $item['quantity'] > $remaining) {
                    throw ValidationException::withMessages([
                        'items' => "Jumlah penerimaan {$line->pesticide?->trade_name} melebihi sisa volume pesanan.",
                    ]);
                }

                $unitPrice = (float) ($item['unit_price'] ?? $line->unit_price);
                $receipt->details()->create([
                    'procurement_detail_id' => $line->id,
                    'pesticide_id' => $line->pesticide_id,
                    'batch_number' => $item['batch_number'],
                    'storage_location' => $item['storage_location'] ?? null,
                    'production_date' => $item['production_date'] ?? null,
                    'expiry_date' => $item['expiry_date'],
                    'quantity' => $item['quantity'],
                    'unit' => $line->unit,
                    'unit_price' => $unitPrice,
                    'subtotal' => $unitPrice * (float) $item['quantity'],
                ]);
            }

            $locked->update(['status' => 'pending_verification']);
            AuditLogger::log('procurement.receipt_submitted', 'Mengajukan penerimaan '.$receipt->number.' untuk verifikasi.', $receipt);

            return $receipt;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Penerimaan diajukan untuk verifikasi; stok belum berubah.']);

        return to_route('procurements.show', $procurement);
    }

    public function verifyReceipt(Request $request, ProcurementReceipt $receipt, StockService $stockService)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $stockService->verifyReceipt($receipt, $request->user());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Penerimaan diverifikasi dan transaksi stok dicatat.']);

        return back();
    }

    public function receive(Request $request, Procurement $procurement, StockService $stockService)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Hanya admin yang dapat memverifikasi penerimaan barang.');

        $stockService->receive($procurement, $request->user());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Penerimaan barang dikonfirmasi. Stok dan kartu stok telah diperbarui.']);

        return back();
    }

    public function cancel(Request $request, Procurement $procurement)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Hanya admin yang dapat membatalkan penerimaan barang.');

        if (! in_array($procurement->status, ['draft', 'proposed', 'approved'], true)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Pengadaan yang sudah diproses atau menerima barang tidak dapat dibatalkan.']);

            return back();
        }

        $procurement->update(['status' => 'cancelled']);
        AuditLogger::log('procurement.cancelled', 'Membatalkan pengadaan '.$procurement->number, $procurement);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengadaan berhasil dibatalkan.']);

        return back();
    }

    public function document(Procurement $procurement)
    {
        abort_unless($procurement->document_path && Storage::disk('local')->exists($procurement->document_path), 404);

        return response()->download(
            Storage::disk('local')->path($procurement->document_path),
            basename($procurement->document_path)
        );
    }

    public function receiptDocument(ProcurementReceipt $receipt)
    {
        abort_unless($receipt->document_path && Storage::disk('local')->exists($receipt->document_path), 404);

        return Storage::disk('local')->response($receipt->document_path);
    }

    public function print(Procurement $procurement)
    {
        $procurement->load('details.pesticide', 'details.batch', 'creator', 'verifier');

        return response()->view('print.procurement', ['procurement' => $procurement]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'date' => ['required', 'date'],
            'requirement' => ['nullable', 'string', 'max:2000'],
            'source' => ['nullable', 'string', 'max:100'],
            'supplier' => ['nullable', 'string', 'max:150'],
            'document_number' => ['nullable', 'string', 'max:100'],
            'budget_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.pesticide_id' => [
                'required',
                Rule::exists('pesticides', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit' => ['required', 'string', 'max:30'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'action' => ['required', 'in:draft,submit'],
        ]);
    }

    private function transition(Procurement $procurement, string $from, string $to, string $action, string $description): void
    {
        DB::transaction(function () use ($procurement, $from, $to, $action, $description) {
            $locked = Procurement::query()->lockForUpdate()->findOrFail($procurement->id);
            if ($locked->status !== $from) {
                throw ValidationException::withMessages([
                    'status' => 'Status pengadaan sudah berubah atau tahapan ini tidak dapat dilakukan.',
                ]);
            }

            $locked->update(['status' => $to]);
            AuditLogger::log($action, $description.$locked->number, $locked, ['status' => $from], ['status' => $to]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Status pengadaan diperbarui: '.Procurement::findOrFail($procurement->id)->status_label.'.']);
    }
}
