<?php

namespace App\Console\Commands;

use App\Models\Pesticide;
use App\Models\PesticideBatch;
use App\Services\StockLedger;
use App\Support\Notify;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NotifyStockThresholds extends Command
{
    protected $signature = 'stock:notify-thresholds';

    protected $description = 'Kirim pengingat stok minimum dan batch yang mendekati kedaluwarsa';

    public function handle(): int
    {
        $reminded = 0;
        $stockBalance = StockLedger::pesticideBalanceSubquery();

        Pesticide::query()
            ->where('is_active', true)
            ->where('min_stock', '>', 0)
            ->whereRaw("COALESCE((".$stockBalance->toSql()."), 0) <= pesticides.min_stock", $stockBalance->getBindings())
            ->where(fn ($query) => $query
                ->whereNull('last_stock_notification_at')
                ->orWhere('last_stock_notification_at', '<=', now()->subDays(7)))
            ->orderBy('trade_name')
            ->each(function (Pesticide $pesticide) use (&$reminded) {
                DB::transaction(function () use ($pesticide, &$reminded) {
                    $locked = Pesticide::query()->lockForUpdate()->findOrFail($pesticide->id);

                    if ($locked->min_stock <= 0
                        || $locked->last_stock_notification_at?->gt(now()->subDays(7))) {
                        return;
                    }

                    $balance = StockLedger::pesticideBalance($locked->id);
                    if ($balance > (float) $locked->min_stock) {
                        return;
                    }

                    $status = $balance <= 0 ? 'habis' : 'menipis';
                    Notify::admins(
                        'Stok pestisida '.$status,
                        $locked->trade_name.' memiliki stok '.$this->quantity($balance).' '.$locked->unit
                            .' dari batas minimum '.$this->quantity((float) $locked->min_stock).' '.$locked->unit.'.',
                        $balance <= 0 ? 'error' : 'warning',
                        route('stock.index'),
                    );
                    $locked->update(['last_stock_notification_at' => now()]);
                    $reminded++;
                });
            });

        $batchBalance = StockLedger::batchBalanceSubquery()->toSql();

        PesticideBatch::query()
            ->whereDate('expiry_date', '<=', today()->addDays(90))
            ->whereRaw("COALESCE(($batchBalance), 0) > 0")
            ->where(fn ($query) => $query
                ->whereNull('last_expiry_notification_at')
                ->orWhere('last_expiry_notification_at', '<=', now()->subDays(7)))
            ->orderBy('expiry_date')
            ->each(function (PesticideBatch $batch) use (&$reminded) {
                DB::transaction(function () use ($batch, &$reminded) {
                    $locked = PesticideBatch::query()->with('pesticide')->lockForUpdate()->findOrFail($batch->id);

                    if ($locked->last_expiry_notification_at?->gt(now()->subDays(7))
                        || $locked->expiry_date?->isAfter(today()->addDays(90))) {
                        return;
                    }

                    $balance = StockLedger::batchBalance($locked->id);
                    if ($balance <= 0) {
                        return;
                    }

                    $expired = $locked->expiry_date?->isBefore(today());
                    Notify::admins(
                        $expired ? 'Stok batch kedaluwarsa' : 'Batch mendekati kedaluwarsa',
                        ($locked->pesticide?->trade_name ?? 'Produk tidak diketahui')
                            .' batch '.$locked->batch_number.' memiliki stok '.$this->quantity($balance).' '.$locked->unit
                            .' dan kedaluwarsa pada '.$locked->expiry_date?->format('d-m-Y').'.',
                        $expired ? 'error' : 'warning',
                        route('stock.card', $locked->pesticide_id),
                    );
                    $locked->update(['last_expiry_notification_at' => now()]);
                    $reminded++;
                });
            });

        $this->info("Pengingat stok dikirim: {$reminded}.");

        return self::SUCCESS;
    }

    private function quantity(float $value): string
    {
        return number_format($value, 2, ',', '.');
    }
}
