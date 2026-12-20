<?php

use App\Models\AppNotification;
use App\Models\Pesticide;
use App\Models\PesticideBatch;
use App\Models\PesticideCategory;
use App\Models\PesticideRequest;
use App\Models\StockTransaction;
use App\Models\StockTransactionDetail;
use App\Models\User;
use App\Services\StockLedger;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

function stockLedgerPesticide(float $minStock = 0): Pesticide
{
    $category = PesticideCategory::query()->create([
        'code' => 'SLT',
        'name' => 'Uji Stok',
        'is_active' => true,
    ]);

    return Pesticide::query()->create([
        'code' => 'SLT-001',
        'trade_name' => 'Pestisida Uji Ledger',
        'active_ingredient' => 'Bahan aktif',
        'category_id' => $category->id,
        'unit' => 'Liter',
        'min_stock' => $minStock,
        'is_active' => true,
    ]);
}

function stockLedgerBatch(Pesticide $pesticide, string $number, string $expiry, float $cachedQuantity, float $reserved = 0): PesticideBatch
{
    return PesticideBatch::query()->create([
        'pesticide_id' => $pesticide->id,
        'batch_number' => $number,
        'expiry_date' => $expiry,
        'quantity' => $cachedQuantity,
        'reserved_quantity' => $reserved,
        'unit' => 'Liter',
    ]);
}

function recordStockMovement(User $user, PesticideBatch $batch, string $number, string $direction, float $quantity, string $date): void
{
    $transaction = StockTransaction::query()->create([
        'number' => $number,
        'type' => $direction,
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
        'direction' => $direction,
    ]);
}

test('ledger movements are the source for batch and available stock balances', function () {
    $this->travelTo(now()->setDate(2026, 11, 13)->startOfDay());
    $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $pesticide = stockLedgerPesticide();
    $first = stockLedgerBatch($pesticide, 'FIRST', '2026-12-01', 80, 10);
    $second = stockLedgerBatch($pesticide, 'SECOND', '2026-12-15', 0);

    recordStockMovement($user, $first, 'LEDGER-IN-1', 'in', 5, '2026-11-01');
    recordStockMovement($user, $second, 'LEDGER-IN-2', 'in', 10, '2026-11-02');

    expect($first->fresh()->ledgerQuantity())->toBe(5.0)
        ->and($pesticide->fresh()->totalStock())->toBe(15.0)
        ->and($pesticide->fresh()->availableStock())->toBe(10.0)
        ->and(StockLedger::batchBalance($first->id))->toBe(5.0);
});

test('prepared issue allocates only unexpired ledger stock using FEFO and reservations', function () {
    $this->travelTo(now()->setDate(2026, 11, 13)->startOfDay());
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
    $requester = User::factory()->create(['role' => User::ROLE_PETUGAS]);
    $pesticide = stockLedgerPesticide();
    $first = stockLedgerBatch($pesticide, 'EARLIEST', '2026-11-20', 99, 2);
    $second = stockLedgerBatch($pesticide, 'LATER', '2026-12-20', 0);
    $expired = stockLedgerBatch($pesticide, 'EXPIRED', '2026-11-12', 50);

    recordStockMovement($admin, $first, 'ISSUE-IN-1', 'in', 4, '2026-11-01');
    recordStockMovement($admin, $second, 'ISSUE-IN-2', 'in', 10, '2026-11-02');
    recordStockMovement($admin, $expired, 'ISSUE-IN-3', 'in', 50, '2026-11-03');

    $pesticideRequest = PesticideRequest::query()->create([
        'number' => 'REQ-LEDGER-1',
        'user_id' => $requester->id,
        'date' => '2026-11-13',
        'status' => PesticideRequest::STATUS_PREPARING,
    ]);
    $pesticideRequest->details()->create([
        'pesticide_id' => $pesticide->id,
        'quantity_requested' => 5,
        'quantity_approved' => 5,
        'unit' => 'Liter',
    ]);

    $distribution = app(StockService::class)->issue($pesticideRequest, [], $admin);
    $details = $distribution->details()->orderBy('id')->get();

    expect($details)->toHaveCount(2)
        ->and($details[0]->batch_number)->toBe('EARLIEST')
        ->and((float) $details[0]->quantity)->toBe(2.0)
        ->and($details[1]->batch_number)->toBe('LATER')
        ->and((float) $details[1]->quantity)->toBe(3.0)
        ->and(StockLedger::batchBalance($first->id))->toBe(2.0)
        ->and(StockLedger::batchBalance($second->id))->toBe(7.0)
        ->and((float) $first->fresh()->quantity)->toBe(2.0)
        ->and((float) $second->fresh()->quantity)->toBe(7.0)
        ->and(StockLedger::batchBalance($expired->id))->toBe(50.0);
});

test('stock page shows transaction balances and permits audited location updates', function () {
    $user = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $pesticide = stockLedgerPesticide(10);
    $batch = stockLedgerBatch($pesticide, 'DISPLAY', '2027-01-01', 0);
    recordStockMovement($user, $batch, 'DISPLAY-IN', 'in', 7, now()->toDateString());

    $this->actingAs($user)
        ->get(route('stock.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('bridage/stock/index')
            ->where('batches.data.0.quantity', '7.00')
            ->where('stats.total', 7)
            ->where('stats.low', 1));

    $this->get(route('stock.index', ['status' => 'menipis']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('batches.total', 1));

    $this->patch(route('stock.batch.location', $batch), ['storage_location' => 'Gudang A / Rak 2'])
        ->assertRedirect();

    expect($batch->fresh()->storage_location)->toBe('Gudang A / Rak 2')
        ->and(DB::table('audit_logs')->where('action', 'stock.location_updated')->exists())->toBeTrue();
});

test('scheduled stock reminders notify admins once per reminder interval', function () {
    $this->travelTo(now()->setDate(2026, 11, 13)->startOfDay());
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
    $pesticide = stockLedgerPesticide(10);
    $batch = stockLedgerBatch($pesticide, 'NEAR-EXPIRY', '2026-12-01', 0);
    recordStockMovement($admin, $batch, 'NOTIFY-IN', 'in', 5, '2026-11-01');

    $this->artisan('stock:notify-thresholds')->assertExitCode(0);

    expect(AppNotification::where('user_id', $admin->id)->count())->toBe(2);

    $this->artisan('stock:notify-thresholds')->assertExitCode(0);

    expect(AppNotification::where('user_id', $admin->id)->count())->toBe(2);
});
