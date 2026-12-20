<?php

use App\Models\Pesticide;
use App\Models\PesticideBatch;
use App\Models\PesticideCategory;
use App\Models\StockTransaction;
use App\Models\StockTransactionDetail;
use App\Models\User;
use App\Services\StockLedger;

function batchBalanceTestPesticide(PesticideCategory $category, string $code): Pesticide
{
    return Pesticide::query()->create([
        'code' => $code,
        'trade_name' => 'Pestisida '.$code,
        'active_ingredient' => 'Bahan aktif',
        'category_id' => $category->id,
        'unit' => 'Liter',
        'is_active' => true,
    ]);
}

function batchBalanceTestBatch(Pesticide $pesticide, string $number, string $expiry, float $reserved = 0): PesticideBatch
{
    return PesticideBatch::query()->create([
        'pesticide_id' => $pesticide->id,
        'batch_number' => $number,
        'expiry_date' => $expiry,
        'quantity' => 0,
        'reserved_quantity' => $reserved,
        'unit' => 'Liter',
    ]);
}

function batchBalanceTestMovement(User $user, PesticideBatch $batch, string $number, float $quantity, string $date): void
{
    $transaction = StockTransaction::query()->create([
        'number' => $number,
        'type' => 'in',
        'date' => $date,
        'total_quantity' => $quantity,
        'user_id' => $user->id,
    ]);

    StockTransactionDetail::query()->create([
        'stock_transaction_id' => $transaction->id,
        'pesticide_id' => $batch->pesticide_id,
        'batch_id' => $batch->id,
        'batch_number' => $batch->batch_number,
        'quantity' => $quantity,
        'unit' => $batch->unit,
        'direction' => 'in',
    ]);
}

test('available pesticide balances batch matches per-pesticide available stock', function () {
    $this->travelTo(now()->setDate(2026, 11, 13)->startOfDay());
    $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $category = PesticideCategory::query()->create([
        'code' => 'BAL',
        'name' => 'Uji Saldo Tersedia',
        'is_active' => true,
    ]);

    $first = batchBalanceTestPesticide($category, 'BAL-1');
    $second = batchBalanceTestPesticide($category, 'BAL-2');
    $withoutBatch = batchBalanceTestPesticide($category, 'BAL-3');

    $firstBatch = batchBalanceTestBatch($first, 'AVAIL-A', '2026-12-01', 10);
    $secondBatch = batchBalanceTestBatch($second, 'AVAIL-B', '2026-12-15', 1);
    $expiredBatch = batchBalanceTestBatch($second, 'AVAIL-EXPIRED', '2026-11-12');

    batchBalanceTestMovement($user, $firstBatch, 'AVAIL-IN-1', 5, '2026-11-01');
    batchBalanceTestMovement($user, $secondBatch, 'AVAIL-IN-2', 10, '2026-11-02');
    batchBalanceTestMovement($user, $expiredBatch, 'AVAIL-IN-3', 50, '2026-11-03');

    $ids = [$first->id, $second->id, $withoutBatch->id];
    $balances = StockLedger::availablePesticideBalances($ids);

    expect($balances->get($first->id))->toBe($first->fresh()->availableStock())
        ->and($balances->get($second->id))->toBe($second->fresh()->availableStock())
        ->and($balances->get($withoutBatch->id, 0.0))->toBe(0.0)
        ->and(StockLedger::availablePesticideBalances([])->all())->toBe([]);
});
