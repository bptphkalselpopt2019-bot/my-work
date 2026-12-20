<?php

namespace App\Http\Controllers;

use App\Models\Pesticide;
use App\Models\PesticideBatch;
use App\Models\PesticideRequest;
use App\Models\StockRequest;
use App\Support\AuditLogger;
use App\Support\DocumentNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StockRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'priority']);

        $requests = StockRequest::query()
            ->with('pesticide.category', 'creator')
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('number', 'like', "%{$search}%")
                        ->orWhereHas('pesticide', fn ($q) => $q->where('trade_name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['priority'] ?? null, fn ($query, $priority) => $query->where('priority', $priority))
            ->latest('date')->latest('id')
            ->paginate(10)
            ->withQueryString();

        $recommendations = Pesticide::pesticide()
            ->with('category:id,name')
            ->withLedgerStock()
            ->get()
            ->map(function (Pesticide $pesticide) {
                $out = (float) DB::table('stock_transaction_details')
                    ->join('stock_transactions', 'stock_transactions.id', '=', 'stock_transaction_details.stock_transaction_id')
                    ->where('stock_transaction_details.pesticide_id', $pesticide->id)
                    ->where('stock_transaction_details.direction', 'out')
                    ->whereDate('stock_transactions.date', '>=', now()->subMonths(3)->toDateString())
                    ->sum('stock_transaction_details.quantity');

                $unmet = (float) DB::table('pesticide_request_details')
                    ->join('pesticide_requests', 'pesticide_requests.id', '=', 'pesticide_request_details.pesticide_request_id')
                    ->where('pesticide_request_details.pesticide_id', $pesticide->id)
                    ->whereIn('pesticide_requests.status', [
                        PesticideRequest::STATUS_APPROVED,
                        PesticideRequest::STATUS_PREPARING,
                    ])
                    ->sum('pesticide_request_details.quantity_approved');

                $stock = (float) ($pesticide->stock_sum ?? 0);
                $monthly = $out / 3;
                $suggested = max(0, round(($monthly * 2) + $unmet + (float) $pesticide->min_stock - $stock, 2));

                return [
                    'pesticide_id' => $pesticide->id,
                    'trade_name' => $pesticide->trade_name,
                    'category' => $pesticide->category?->name,
                    'unit' => $pesticide->unit,
                    'stock' => $stock,
                    'min_stock' => (float) $pesticide->min_stock,
                    'monthly_usage' => round($monthly, 2),
                    'unmet' => $unmet,
                    'suggested' => $suggested,
                    'priority' => $suggested >= $pesticide->min_stock * 2 && $suggested > 0 ? 'tinggi' : ($suggested > 0 ? 'sedang' : 'rendah'),
                ];
            })
            ->sortByDesc('suggested')
            ->values();

        return Inertia::render('bridage/stock-requests/index', [
            'requests' => $requests,
            'filters' => $filters,
            'statuses' => StockRequest::STATUSES,
            'pesticides' => Pesticide::active()->pesticide()->orderBy('trade_name')->get(['id', 'trade_name', 'unit']),
            'recommendations' => $recommendations,
            'stats' => [
                'total' => StockRequest::count(),
                'draft' => StockRequest::where('status', 'draft')->count(),
                'process' => StockRequest::whereIn('status', ['diajukan', 'dalam_proses'])->count(),
                'done' => StockRequest::whereIn('status', ['disetujui', 'terpenuhi', 'terpenuhi_sebagian'])->count(),
            ],
        ]);
    }

    public function show(StockRequest $stockRequest): Response
    {
        $stockRequest->load('pesticide.category', 'creator');

        return Inertia::render('bridage/stock-requests/show', [
            'stockRequest' => $stockRequest,
            'stock' => $stockRequest->pesticide->totalStock(),
        ]);
    }

    public function print(StockRequest $stockRequest)
    {
        $stockRequest->load('pesticide.category', 'creator');

        return response()->view('print.stock-request', ['stockRequest' => $stockRequest]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $pesticide = Pesticide::findOrFail($data['pesticide_id']);

        $stockRequest = StockRequest::create([
            ...$data,
            'number' => DocumentNumber::make('PSB', new StockRequest),
            'available_stock' => $pesticide->totalStock(),
            'status' => $request->input('status', 'draft'),
            'created_by' => $request->user()->id,
        ]);

        AuditLogger::log('stock_request.created', 'Membuat permohonan stok '.$stockRequest->number, $stockRequest);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Permohonan stok pestisida berhasil dibuat.']);

        return to_route('stock-requests.show', $stockRequest);
    }

    public function update(Request $request, StockRequest $stockRequest)
    {
        if (! in_array($stockRequest->status, ['draft', 'ditolak'], true)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Hanya permohonan stok berstatus draft atau ditolak yang dapat diubah.']);

            return back();
        }

        $data = $this->validated($request);
        $pesticide = Pesticide::findOrFail($data['pesticide_id']);

        $stockRequest->update([
            ...$data,
            'available_stock' => $pesticide->totalStock(),
            'status' => $request->input('status', $stockRequest->status),
        ]);

        AuditLogger::log('stock_request.updated', 'Memperbarui permohonan stok '.$stockRequest->number, $stockRequest);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Permohonan stok berhasil diperbarui.']);

        return back();
    }

    public function status(Request $request, StockRequest $stockRequest)
    {
        $data = $request->validate([
            'status' => ['required', 'in:draft,diajukan,dalam_proses,disetujui,ditolak,terpenuhi_sebagian,terpenuhi'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $stockRequest->update([
            'status' => $data['status'],
            'notes' => $data['notes'] ?? $stockRequest->notes,
        ]);

        AuditLogger::log('stock_request.status', 'Mengubah status permohonan stok '.$stockRequest->number.' menjadi '.$data['status'], $stockRequest);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Status permohonan stok berhasil diperbarui.']);

        return back();
    }

    public function destroy(StockRequest $stockRequest)
    {
        if ($stockRequest->status !== 'draft') {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Hanya permohonan stok berstatus draft yang dapat dihapus.']);

            return back();
        }

        $stockRequest->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Permohonan stok berhasil dihapus.']);

        return back();
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'date' => ['required', 'date'],
            'pesticide_id' => ['required', 'exists:pesticides,id'],
            'previous_usage' => ['nullable', 'numeric', 'min:0'],
            'unmet_requests' => ['nullable', 'numeric', 'min:0'],
            'needed_quantity' => ['required', 'numeric', 'min:0'],
            'proposed_quantity' => ['required', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string'],
            'priority' => ['required', 'in:rendah,sedang,tinggi'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
