<?php

use App\Models\Pesticide;
use App\Models\PesticideBatch;
use App\Models\PesticideCategory;
use App\Models\Procurement;
use App\Models\ProcurementReceipt;
use App\Models\StockTransaction;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $category = PesticideCategory::query()->create([
        'code' => 'RCV',
        'name' => 'Penerimaan',
        'is_active' => true,
    ]);

    $this->pesticide = Pesticide::query()->create([
        'code' => 'RCV-001',
        'trade_name' => 'Pestisida Penerimaan',
        'active_ingredient' => 'Bahan aktif',
        'category_id' => $category->id,
        'unit' => 'Liter',
        'min_stock' => 1,
        'is_active' => true,
    ]);
});

function procurementPlanPayload(Pesticide $pesticide, array $overrides = []): array
{
    return array_replace_recursive([
        'date' => now()->toDateString(),
        'requirement' => 'Kebutuhan operasional brigade',
        'source' => 'APBD',
        'supplier' => 'Penyedia Uji',
        'document_number' => 'BA-001',
        'budget_amount' => 500000,
        'items' => [[
            'pesticide_id' => $pesticide->id,
            'quantity' => 12,
            'unit' => 'Liter',
            'unit_price' => 25000,
        ]],
        'action' => 'submit',
    ], $overrides);
}

function procurementReceiptPayload(int $detailId, array $overrides = []): array
{
    return array_replace_recursive([
        'received_on' => now()->toDateString(),
        'delivery_document_number' => 'SJ-001',
        'received_by' => 'Petugas Penerima',
        'items' => [[
            'procurement_detail_id' => $detailId,
            'quantity' => 12,
            'batch_number' => 'BATCH-001',
            'storage_location' => 'Gudang A / Rak 2',
            'production_date' => null,
            'expiry_date' => now()->addYear()->toDateString(),
            'unit_price' => 25000,
        ]],
    ], $overrides);
}

test('a submitted procurement does not affect stock until a verified receipt is posted', function () {
    $this->actingAs($this->admin)
        ->post(route('procurements.store'), procurementPlanPayload($this->pesticide))
        ->assertRedirect();

    $procurement = Procurement::query()->with('details')->firstOrFail();
    expect($procurement->status)->toBe('proposed')
        ->and($procurement->details)->toHaveCount(1)
        ->and($procurement->details[0]->batch_number)->toBeNull()
        ->and(PesticideBatch::query()->count())->toBe(0)
        ->and(StockTransaction::query()->count())->toBe(0);

    $this->actingAs($this->admin)
        ->post(route('procurements.approve', $procurement))
        ->assertRedirect();
    $this->actingAs($this->admin)
        ->post(route('procurements.order', $procurement))
        ->assertRedirect();
    $this->actingAs($this->admin)
        ->post(route('procurements.receipts.store', $procurement), procurementReceiptPayload($procurement->details[0]->id))
        ->assertRedirect();

    $receipt = ProcurementReceipt::query()->firstOrFail();
    expect($procurement->fresh()->status)->toBe('pending_verification')
        ->and($receipt->status)->toBe(ProcurementReceipt::STATUS_PENDING_VERIFICATION)
        ->and(PesticideBatch::query()->count())->toBe(0)
        ->and(StockTransaction::query()->count())->toBe(0);

    $this->actingAs($this->admin)
        ->post(route('procurements.receipts.verify', $receipt))
        ->assertRedirect();

    expect($procurement->fresh()->status)->toBe('received')
        ->and((float) PesticideBatch::query()->sole()->quantity)->toBe(12.0)
        ->and(PesticideBatch::query()->sole()->storage_location)->toBe('Gudang A / Rak 2')
        ->and(StockTransaction::query()->where('reference_id', $receipt->id)->count())->toBe(1)
        ->and((float) StockTransaction::query()->sole()->total_quantity)->toBe(12.0);

    $this->actingAs($this->admin)
        ->post(route('procurements.receipts.verify', $receipt))
        ->assertSessionHasErrors('receipt');

    expect((float) PesticideBatch::query()->sole()->quantity)->toBe(12.0)
        ->and(StockTransaction::query()->count())->toBe(1);
});

test('partial receipts are allowed but cannot exceed the remaining planned quantity', function () {
    $this->actingAs($this->admin)
        ->post(route('procurements.store'), procurementPlanPayload($this->pesticide))
        ->assertRedirect();
    $procurement = Procurement::query()->with('details')->firstOrFail();
    $this->actingAs($this->admin)
        ->post(route('procurements.approve', $procurement))
        ->assertRedirect();
    $this->actingAs($this->admin)
        ->post(route('procurements.order', $procurement))
        ->assertRedirect();

    $this->actingAs($this->admin)
        ->post(route('procurements.receipts.store', $procurement), procurementReceiptPayload($procurement->details[0]->id, [
            'items' => [[
                'quantity' => 13,
            ]],
        ]))
        ->assertSessionHasErrors('items');

    expect(ProcurementReceipt::query()->count())->toBe(0)
        ->and(PesticideBatch::query()->count())->toBe(0);

    $this->actingAs($this->admin)
        ->post(route('procurements.receipts.store', $procurement), procurementReceiptPayload($procurement->details[0]->id, [
            'items' => [[
                'quantity' => 4,
            ]],
        ]))
        ->assertRedirect();
    $firstReceipt = ProcurementReceipt::query()->firstOrFail();

    $this->actingAs($this->admin)
        ->post(route('procurements.receipts.verify', $firstReceipt))
        ->assertRedirect();

    expect($procurement->fresh()->status)->toBe('partially_received')
        ->and((float) PesticideBatch::query()->sole()->quantity)->toBe(4.0);

    $this->actingAs($this->admin)
        ->post(route('procurements.receipts.store', $procurement), procurementReceiptPayload($procurement->details[0]->id, [
            'items' => [[
                'quantity' => 9,
                'batch_number' => 'BATCH-002',
            ]],
        ]))
        ->assertSessionHasErrors('items');

    $this->actingAs($this->admin)
        ->post(route('procurements.receipts.store', $procurement), procurementReceiptPayload($procurement->details[0]->id, [
            'items' => [[
                'quantity' => 8,
            ]],
        ]))
        ->assertRedirect();
    $secondReceipt = ProcurementReceipt::query()->latest('id')->firstOrFail();

    $this->actingAs($this->admin)
        ->post(route('procurements.receipts.verify', $secondReceipt))
        ->assertRedirect();

    expect($procurement->fresh()->status)->toBe('received')
        ->and((float) PesticideBatch::query()->sum('quantity'))->toBe(12.0)
        ->and(StockTransaction::query()->count())->toBe(2);
});

test('direct receipt actions are rejected and non-admin users cannot record or verify receipts', function () {
    $this->actingAs($this->admin)
        ->post(route('procurements.store'), procurementPlanPayload($this->pesticide, [
            'action' => 'receive',
        ]))
        ->assertSessionHasErrors('action');

    expect(Procurement::query()->count())->toBe(0)
        ->and(PesticideBatch::query()->count())->toBe(0);

    $this->actingAs($this->admin)
        ->post(route('procurements.store'), procurementPlanPayload($this->pesticide))
        ->assertRedirect();
    $procurement = Procurement::query()->with('details')->firstOrFail();

    $petugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade'],
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($petugas)
        ->get(route('procurements.show', $procurement))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->post(route('procurements.receipts.store', $procurement), procurementReceiptPayload($procurement->details[0]->id))
        ->assertForbidden();

    expect(PesticideBatch::query()->count())->toBe(0)
        ->and(StockTransaction::query()->count())->toBe(0);
});
