<?php

use App\Models\Pesticide;
use App\Models\PesticideBatch;
use App\Models\PesticideCategory;
use App\Models\StockTransaction;
use App\Models\StockTransactionDetail;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('stock card totals all history while filtering the paginated movement list', function () {
    $this->travelTo(now()->setDate(2026, 11, 13)->startOfDay());
    $user = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $category = PesticideCategory::query()->create([
        'code' => 'STK',
        'name' => 'Stok',
        'is_active' => true,
    ]);
    $pesticide = Pesticide::query()->create([
        'code' => 'STK-001',
        'trade_name' => 'Pestisida Uji',
        'active_ingredient' => 'Bahan aktif',
        'category_id' => $category->id,
        'unit' => 'Liter',
        'min_stock' => 1,
        'is_active' => true,
    ]);

    $todayBatch = PesticideBatch::query()->create([
        'pesticide_id' => $pesticide->id,
        'batch_number' => 'TODAY',
        'expiry_date' => '2026-11-13',
        'quantity' => 2,
        'reserved_quantity' => 1,
        'unit' => 'Liter',
    ]);
    $expiredBatch = PesticideBatch::query()->create([
        'pesticide_id' => $pesticide->id,
        'batch_number' => 'EXPIRED',
        'expiry_date' => '2026-11-12',
        'quantity' => 3,
        'unit' => 'Liter',
    ]);
    $soonBatch = PesticideBatch::query()->create([
        'pesticide_id' => $pesticide->id,
        'batch_number' => 'SOON',
        'expiry_date' => '2026-12-13',
        'quantity' => 5,
        'reserved_quantity' => 1,
        'unit' => 'Liter',
    ]);

    foreach ([
        ['number' => 'TRX-IN', 'type' => 'in', 'date' => '2026-11-01', 'quantity' => 10, 'batch' => $todayBatch],
        ['number' => 'TRX-OUT', 'type' => 'out', 'date' => '2026-11-10', 'quantity' => 4, 'batch' => $todayBatch],
        ['number' => 'TRX-EXPIRED', 'type' => 'in', 'date' => '2026-11-01', 'quantity' => 3, 'batch' => $expiredBatch],
        ['number' => 'TRX-SOON', 'type' => 'in', 'date' => '2026-11-01', 'quantity' => 5, 'batch' => $soonBatch],
    ] as $item) {
        $transaction = StockTransaction::query()->create([
            'number' => $item['number'],
            'type' => $item['type'],
            'date' => $item['date'],
            'total_quantity' => $item['quantity'],
            'user_id' => $user->id,
        ]);
        StockTransactionDetail::query()->create([
            'stock_transaction_id' => $transaction->id,
            'pesticide_id' => $pesticide->id,
            'batch_id' => $item['batch']->id,
            'batch_number' => $item['batch']->batch_number,
            'quantity' => $item['quantity'],
            'unit' => 'Liter',
            'direction' => $item['type'],
        ]);
    }

    $this->actingAs($user)
        ->get(route('stock.card', [
            'pesticide' => $pesticide->id,
            'from' => '2026-11-05',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('bridage/stock/card')
            ->where('stats.available', 9)
            ->where('stats.active_batches', 2)
            ->where('stats.expired_batches', 1)
            ->where('stats.expiring_soon', 2)
            ->where('stats.total_in', 18)
            ->where('stats.total_out', 4)
            ->where('movements.total', 1)
            ->where('movements.data.0.direction', 'out'));
});
