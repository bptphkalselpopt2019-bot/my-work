<?php

namespace App\Http\Controllers;

use App\Models\Pesticide;
use App\Models\PesticideBatch;
use App\Models\PesticideCategory;
use App\Models\StockTransactionDetail;
use App\Services\StockLedger;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StockController extends Controller
{
    public function updateLocation(Request $request, PesticideBatch $batch)
    {
        $data = $request->validate([
            'storage_location' => ['nullable', 'string', 'max:150'],
        ]);
        $oldLocation = $batch->storage_location;
        $newLocation = trim((string) ($data['storage_location'] ?? ''));
        $newLocation = $newLocation !== '' ? $newLocation : null;

        if ($oldLocation === $newLocation) {
            Inertia::flash('toast', ['type' => 'info', 'message' => 'Lokasi batch tidak berubah.']);

            return back();
        }

        DB::transaction(function () use ($batch, $oldLocation, $newLocation) {
            $batch->update(['storage_location' => $newLocation]);
            AuditLogger::log(
                'stock.location_updated',
                'Memperbarui lokasi penyimpanan batch '.$batch->batch_number,
                $batch,
                ['storage_location' => $oldLocation],
                ['storage_location' => $newLocation],
            );
        });
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Lokasi penyimpanan batch diperbarui.']);

        return back();
    }

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'category_id', 'expiry', 'status', 'batch']);
        $batchBalance = 'COALESCE(('.StockLedger::batchBalanceSubquery()->toSql().'), 0)';
        $productBalance = StockLedger::pesticideBalanceSubquery();

        $batches = PesticideBatch::query()
            ->withLedgerQuantity()
            ->with(['pesticide' => fn ($query) => $query->withLedgerStock()->with('category')])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->whereHas('pesticide', function ($query) use ($search) {
                    $query->where('trade_name', 'like', "%{$search}%")
                        ->orWhere('active_ingredient', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($filters['category_id'] ?? null, fn ($query, $id) => $query->whereHas('pesticide', fn ($q) => $q->where('category_id', $id)))
            ->when($filters['batch'] ?? null, fn ($query, $batch) => $query->where('batch_number', 'like', "%{$batch}%"))
            ->when($filters['expiry'] ?? null, function ($query, $expiry) {
                if ($expiry === 'kedaluwarsa') {
                    $query->whereDate('expiry_date', '<', now()->toDateString());
                } elseif ($expiry === '90') {
                    $query->whereDate('expiry_date', '>=', now()->toDateString())
                        ->whereDate('expiry_date', '<=', now()->addDays(90)->toDateString());
                } elseif ($expiry === '180') {
                    $query->whereDate('expiry_date', '>=', now()->toDateString())
                        ->whereDate('expiry_date', '<=', now()->addDays(180)->toDateString());
                }
            })
            ->when(($filters['status'] ?? '') === 'habis', fn ($query) => $query->whereRaw("{$batchBalance} <= 0"))
            ->when(($filters['status'] ?? '') === 'menipis', function ($query) use ($productBalance) {
                $query->whereRaw('COALESCE(('.StockLedger::batchBalanceSubquery()->toSql().'), 0) > 0')
                    ->whereHas('pesticide', fn ($q) => $q
                        ->where('min_stock', '>', 0)
                        ->whereRaw(
                            'COALESCE(('.$productBalance->toSql().'), 0) <= pesticides.min_stock',
                            $productBalance->getBindings(),
                        ));
            })
            ->orderBy('expiry_date')
            ->paginate(15)
            ->withQueryString();

        $batches->getCollection()->each(fn (PesticideBatch $batch) => $batch->setAttribute('quantity', $batch->ledgerQuantity()));
        $totalStock = StockLedger::totalBalance();
        $expiredStock = StockLedger::totalBalance(true);

        return Inertia::render('bridage/stock/index', [
            'batches' => $batches,
            'categories' => PesticideCategory::orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
            'stats' => [
                'total' => $totalStock,
                'expired' => $expiredStock,
                'batches' => PesticideBatch::count(),
                'low' => StockLedger::lowStockProductCount(),
                'empty' => PesticideBatch::query()->whereRaw("{$batchBalance} <= 0")->count(),
            ],
        ]);
    }

    public function card(Request $request, Pesticide $pesticide): Response
    {
        $pesticide->load('category');
        $pesticide->setAttribute('stock_sum', $pesticide->totalStock());
        $batches = $pesticide->batches()->withLedgerQuantity()->orderBy('expiry_date')->get();
        $batches->each(fn (PesticideBatch $batch) => $batch->setAttribute('quantity', $batch->ledgerQuantity()));
        $pesticide->setRelation('batches', $batches);

        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $today = now()->toDateString();
        $movements = StockTransactionDetail::query()
            ->with(['transaction.user', 'batch'])
            ->join('stock_transactions', 'stock_transactions.id', '=', 'stock_transaction_details.stock_transaction_id')
            ->where('stock_transaction_details.pesticide_id', $pesticide->id)
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('stock_transactions.date', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('stock_transactions.date', '<=', $date))
            ->select('stock_transaction_details.*')
            ->orderByDesc('stock_transactions.date')
            ->orderByDesc('stock_transaction_details.id')
            ->paginate(25);

        $movementTotals = StockTransactionDetail::query()
            ->where('pesticide_id', $pesticide->id)
            ->selectRaw('direction, SUM(quantity) as total')
            ->groupBy('direction')
            ->pluck('total', 'direction');

        $pageMovements = $movements->getCollection();

        if ($pageMovements->isNotEmpty()) {
            $chronological = $pageMovements->reverse()->values();
            $firstMovement = $chronological->first();
            $firstDate = $firstMovement->transaction->date->toDateString();
            $balance = (float) StockTransactionDetail::query()
                ->join('stock_transactions', 'stock_transactions.id', '=', 'stock_transaction_details.stock_transaction_id')
                ->where('stock_transaction_details.pesticide_id', $pesticide->id)
                ->where(function ($query) use ($firstDate, $firstMovement) {
                    $query->whereDate('stock_transactions.date', '<', $firstDate)
                        ->orWhere(function ($query) use ($firstDate, $firstMovement) {
                            $query->whereDate('stock_transactions.date', '=', $firstDate)
                                ->where('stock_transaction_details.id', '<', $firstMovement->id);
                        });
                })
                ->selectRaw("COALESCE(SUM(CASE WHEN stock_transaction_details.direction = 'in' THEN stock_transaction_details.quantity WHEN stock_transaction_details.direction = 'out' THEN -stock_transaction_details.quantity ELSE 0 END), 0) as balance")
                ->value('balance');

            $chronological->each(function (StockTransactionDetail $movement) use (&$balance) {
                $balance += $movement->direction === 'in' ? (float) $movement->quantity : -(float) $movement->quantity;
                $movement->setAttribute('balance_after', $balance);
            });
        }

        $activeBatches = $pesticide->batches->filter(
            fn (PesticideBatch $batch) => $batch->expiry_date?->toDateString() >= $today
                && $batch->ledgerQuantity() > 0,
        );

        return Inertia::render('bridage/stock/card', [
            'pesticide' => $pesticide,
            'batches' => $pesticide->batches->sortBy('expiry_date')->values(),
            'movements' => $movements,
            'filters' => $filters,
            'stats' => [
                'available' => (float) $activeBatches->sum(fn (PesticideBatch $batch) => $batch->available()),
                'active_batches' => $activeBatches->count(),
                'expired_batches' => $pesticide->batches->filter(
                    fn (PesticideBatch $batch) => $batch->expiry_date?->toDateString() < $today
                        && $batch->ledgerQuantity() > 0,
                )->count(),
                'expiring_soon' => $activeBatches->filter(
                    fn (PesticideBatch $batch) => $batch->expiry_date->toDateString() <= now()->addDays(90)->toDateString(),
                )->count(),
                'total_in' => (float) ($movementTotals['in'] ?? 0),
                'total_out' => (float) ($movementTotals['out'] ?? 0),
            ],
        ]);
    }
}
