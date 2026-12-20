<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StockLedger
{
    public static function batchBalanceSubquery(): Builder
    {
        return DB::table('stock_transaction_details')
            ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'in' THEN quantity WHEN direction = 'out' THEN -quantity ELSE 0 END), 0)")
            ->whereColumn('stock_transaction_details.batch_id', 'pesticide_batches.id');
    }

    public static function pesticideBalanceSubquery(bool $includeExpired = false): Builder
    {
        return DB::table('stock_transaction_details as std')
            ->join('pesticide_batches as pb', 'pb.id', '=', 'std.batch_id')
            ->selectRaw("COALESCE(SUM(CASE WHEN std.direction = 'in' THEN std.quantity WHEN std.direction = 'out' THEN -std.quantity ELSE 0 END), 0)")
            ->whereColumn('pb.pesticide_id', 'pesticides.id')
            ->when(! $includeExpired, fn (Builder $query) => $query->whereDate('pb.expiry_date', '>=', now()->toDateString()));
    }

    public static function batchBalance(int $batchId): float
    {
        return (float) DB::table('stock_transaction_details')
            ->where('batch_id', $batchId)
            ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'in' THEN quantity WHEN direction = 'out' THEN -quantity ELSE 0 END), 0) as balance")
            ->value('balance');
    }

    public static function pesticideBalance(int $pesticideId, bool $includeExpired = false): float
    {
        return (float) DB::table('stock_transaction_details as std')
            ->join('pesticide_batches as pb', 'pb.id', '=', 'std.batch_id')
            ->where('pb.pesticide_id', $pesticideId)
            ->when(! $includeExpired, fn (Builder $query) => $query->whereDate('pb.expiry_date', '>=', now()->toDateString()))
            ->selectRaw("COALESCE(SUM(CASE WHEN std.direction = 'in' THEN std.quantity WHEN std.direction = 'out' THEN -std.quantity ELSE 0 END), 0) as balance")
            ->value('balance');
    }

    public static function availablePesticideBalance(int $pesticideId): float
    {
        $balances = DB::table('stock_transaction_details')
            ->selectRaw("batch_id, SUM(CASE WHEN direction = 'in' THEN quantity WHEN direction = 'out' THEN -quantity ELSE 0 END) as balance")
            ->groupBy('batch_id');

        return (float) DB::table('pesticide_batches as pb')
            ->leftJoinSub($balances, 'ledger', 'ledger.batch_id', '=', 'pb.id')
            ->where('pb.pesticide_id', $pesticideId)
            ->whereDate('pb.expiry_date', '>=', now()->toDateString())
            ->selectRaw('COALESCE(SUM(CASE WHEN COALESCE(ledger.balance, 0) > pb.reserved_quantity THEN ledger.balance - pb.reserved_quantity ELSE 0 END), 0) as balance')
            ->value('balance');
    }

    /**
     * @param  array<int, int>  $pesticideIds
     * @return Collection<int, float>
     */
    public static function availablePesticideBalances(array $pesticideIds): Collection
    {
        if ($pesticideIds === []) {
            return collect();
        }

        $balances = DB::table('stock_transaction_details')
            ->selectRaw("batch_id, SUM(CASE WHEN direction = 'in' THEN quantity WHEN direction = 'out' THEN -quantity ELSE 0 END) as balance")
            ->groupBy('batch_id');

        return DB::table('pesticide_batches as pb')
            ->leftJoinSub($balances, 'ledger', 'ledger.batch_id', '=', 'pb.id')
            ->whereIn('pb.pesticide_id', $pesticideIds)
            ->whereDate('pb.expiry_date', '>=', now()->toDateString())
            ->selectRaw('pb.pesticide_id, COALESCE(SUM(CASE WHEN COALESCE(ledger.balance, 0) > pb.reserved_quantity THEN ledger.balance - pb.reserved_quantity ELSE 0 END), 0) as balance')
            ->groupBy('pb.pesticide_id')
            ->pluck('balance', 'pb.pesticide_id')
            ->map(fn ($balance) => (float) $balance);
    }

    public static function batchBalances(array $batchIds): Collection
    {
        if ($batchIds === []) {
            return collect();
        }

        return DB::table('stock_transaction_details')
            ->whereIn('batch_id', $batchIds)
            ->selectRaw("batch_id, COALESCE(SUM(CASE WHEN direction = 'in' THEN quantity WHEN direction = 'out' THEN -quantity ELSE 0 END), 0) as balance")
            ->groupBy('batch_id')
            ->pluck('balance', 'batch_id')
            ->map(fn ($balance) => (float) $balance);
    }

    public static function pesticideBalances(array $pesticideIds, bool $includeExpired = false): Collection
    {
        if ($pesticideIds === []) {
            return collect();
        }

        return DB::table('stock_transaction_details as std')
            ->join('pesticide_batches as pb', 'pb.id', '=', 'std.batch_id')
            ->whereIn('pb.pesticide_id', $pesticideIds)
            ->when(! $includeExpired, fn (Builder $query) => $query->whereDate('pb.expiry_date', '>=', now()->toDateString()))
            ->selectRaw("pb.pesticide_id, COALESCE(SUM(CASE WHEN std.direction = 'in' THEN std.quantity WHEN std.direction = 'out' THEN -std.quantity ELSE 0 END), 0) as balance")
            ->groupBy('pb.pesticide_id')
            ->pluck('balance', 'pb.pesticide_id')
            ->map(fn ($balance) => (float) $balance);
    }

    public static function totalBalance(?bool $expired = false): float
    {
        return (float) DB::table('stock_transaction_details as std')
            ->join('pesticide_batches as pb', 'pb.id', '=', 'std.batch_id')
            ->when($expired === false, fn (Builder $query) => $query->whereDate('pb.expiry_date', '>=', now()->toDateString()))
            ->when($expired === true, fn (Builder $query) => $query->whereDate('pb.expiry_date', '<', now()->toDateString()))
            ->selectRaw("COALESCE(SUM(CASE WHEN std.direction = 'in' THEN std.quantity WHEN std.direction = 'out' THEN -std.quantity ELSE 0 END), 0) as balance")
            ->value('balance');
    }

    public static function lowStockProductCount(): int
    {
        $balance = self::pesticideBalanceSubquery();
        $sql = $balance->toSql();

        return DB::table('pesticides')
            ->where('min_stock', '>', 0)
            ->whereRaw("COALESCE(($sql), 0) > 0", $balance->getBindings())
            ->whereRaw("COALESCE(($sql), 0) <= pesticides.min_stock", $balance->getBindings())
            ->count();
    }
}
