<?php

use App\Models\AppNotification;
use App\Models\BrigadeAsset;
use App\Models\BrigadeAssetEvent;
use App\Models\BrigadeAssetLoan;
use App\Models\BrigadeAssetUnit;
use App\Models\Pesticide;
use App\Models\PesticideBatch;
use App\Models\PesticideCategory;
use App\Models\PesticideRequest;
use App\Models\StockTransaction;
use App\Models\StockTransactionDetail;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function brigadeAlertsUser(string $role = User::ROLE_PETUGAS): User
{
    return User::factory()->create([
        'role' => $role,
        'is_active' => true,
        'email_verified_at' => now(),
        'access_modules' => ['brigade'],
    ]);
}

function brigadeAlertAsset(): BrigadeAsset
{
    return BrigadeAsset::query()->create([
        'inventory_code' => 'ALERT-ASSET-001',
        'name' => 'Pompa Operasional',
        'asset_type' => 'Pompa',
        'quantity' => 2,
        'condition' => 'baik',
        'location' => 'Gudang Brigade',
        'usage_status' => 'tersedia',
    ]);
}

function brigadeAlertRequest(User $requester, string $status = PesticideRequest::STATUS_SUBMITTED): PesticideRequest
{
    $request = PesticideRequest::query()->create([
        'number' => 'REQ-ALERT-001',
        'user_id' => $requester->id,
        'date' => today()->subDays(8),
        'status' => $status,
        'submitted_at' => now()->subDays(8),
    ]);
    $request->forceFill([
        'created_at' => now()->subDays(8),
        'updated_at' => now()->subDays(8),
    ])->saveQuietly();

    return $request;
}

function brigadeAlertLoan(BrigadeAsset $asset, User $borrower): BrigadeAssetLoan
{
    return BrigadeAssetLoan::query()->create([
        'brigade_asset_id' => $asset->id,
        'borrower_name' => $borrower->name,
        'purpose' => 'Kegiatan lapangan',
        'quantity' => 1,
        'returned_quantity' => 0,
        'borrowed_on' => today()->subDays(5),
        'due_on' => today()->subDays(2),
        'status' => 'dipinjam',
        'created_by' => $borrower->id,
    ]);
}

function brigadeAlertMaintenance(BrigadeAsset $asset, string $nextDueOn): BrigadeAssetEvent
{
    return BrigadeAssetEvent::query()->create([
        'brigade_asset_id' => $asset->id,
        'event_type' => 'pemeliharaan',
        'quantity' => 1,
        'performed_on' => today()->subDays(30),
        'completed_on' => today()->subDays(30),
        'next_due_on' => $nextDueOn,
        'status' => 'selesai',
        'notes' => 'Servis berkala',
    ]);
}

test('brigade deadline reminders notify actionable users and repeat no sooner than seven days', function () {
    $admin = brigadeAlertsUser(User::ROLE_ADMIN);
    $officer = brigadeAlertsUser();
    $request = brigadeAlertRequest($officer);
    $asset = brigadeAlertAsset();
    $loan = brigadeAlertLoan($asset, $officer);
    $maintenance = brigadeAlertMaintenance($asset, today()->subDay()->toDateString());

    $this->artisan('brigade:notify-deadlines')->assertSuccessful();
    $this->artisan('brigade:notify-deadlines')->assertSuccessful();

    expect(AppNotification::query()->count())->toBe(3)
        ->and(AppNotification::query()->where('user_id', $admin->id)->count())->toBe(2)
        ->and(AppNotification::query()->where('user_id', $officer->id)->count())->toBe(1);

    $this->assertDatabaseHas('app_notifications', [
        'user_id' => $admin->id,
        'title' => 'Permohonan terlalu lama diproses',
        'link' => route('requests.show', $request),
    ]);
    $this->assertDatabaseHas('app_notifications', [
        'user_id' => $officer->id,
        'title' => 'Peminjaman alat terlambat',
        'link' => route('brigade.assets.show', $asset),
    ]);
    $this->assertDatabaseHas('app_notifications', [
        'user_id' => $admin->id,
        'title' => 'Pemeliharaan aset terlambat',
    ]);

    $this->travel(8)->days();
    $this->artisan('brigade:notify-deadlines')->assertSuccessful();

    expect(AppNotification::query()->count())->toBe(6);

    $this->assertDatabaseHas('pesticide_requests', [
        'id' => $request->id,
        'last_processing_notification_at' => now()->toDateTimeString(),
    ]);
    $this->assertDatabaseHas('brigade_asset_loans', [
        'id' => $loan->id,
        'last_overdue_notification_at' => now()->toDateTimeString(),
    ]);
    $this->assertDatabaseHas('brigade_asset_events', [
        'id' => $maintenance->id,
        'last_maintenance_notification_at' => now()->toDateTimeString(),
    ]);
});

test('only the latest completed maintenance schedule is reminded', function () {
    brigadeAlertsUser(User::ROLE_ADMIN);
    $asset = brigadeAlertAsset();
    brigadeAlertMaintenance($asset, today()->subDay()->toDateString());
    brigadeAlertMaintenance($asset, today()->addDays(30)->toDateString())
        ->update(['performed_on' => today()->subDay()->toDateString()]);

    $this->artisan('brigade:notify-deadlines')->assertSuccessful();

    expect(AppNotification::query()->count())->toBe(0);
});

test('maintenance reminders keep schedules separate for each tracked asset unit', function () {
    $admin = brigadeAlertsUser(User::ROLE_ADMIN);
    $asset = brigadeAlertAsset();
    $asset->update(['tracks_units' => true]);
    $units = collect(['ALERT-ASSET-001-U0001', 'ALERT-ASSET-001-U0002'])
        ->map(fn (string $code) => BrigadeAssetUnit::query()->create([
            'brigade_asset_id' => $asset->id,
            'unit_code' => $code,
            'status' => 'tersedia',
        ]));
    brigadeAlertMaintenance($asset, today()->addDays(3)->toDateString())
        ->update(['brigade_asset_unit_id' => $units[0]->id]);
    brigadeAlertMaintenance($asset, today()->addDays(30)->toDateString())
        ->update(['brigade_asset_unit_id' => $units[1]->id]);

    $this->artisan('brigade:notify-deadlines')->assertSuccessful();

    $this->assertDatabaseHas('app_notifications', [
        'user_id' => $admin->id,
        'title' => 'Jadwal pemeliharaan aset mendekat',
        'link' => route('brigade.assets.show', [
            'asset' => $asset,
            'unit_id' => $units[0]->id,
        ]),
    ]);
    expect(AppNotification::query()->count())->toBe(1);
});

test('maintenance due dates can be recorded and notify administrators when approaching', function () {
    $admin = brigadeAlertsUser(User::ROLE_ADMIN);
    $asset = brigadeAlertAsset();

    $this->actingAs($admin)
        ->post(route('brigade.assets.maintenance.start', $asset), [
            'quantity' => 1,
            'performed_on' => today()->toDateString(),
            'next_due_on' => today()->addDays(3)->toDateString(),
            'repairs_damage' => false,
            'notes' => 'Servis berkala.',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $event = BrigadeAssetEvent::query()->firstOrFail();
    $this->actingAs($admin)
        ->post(route('brigade.assets.maintenance.complete', $event), [
            'completed_on' => today()->toDateString(),
            'condition' => 'baik',
            'notes' => 'Servis selesai.',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->artisan('brigade:notify-deadlines')->assertSuccessful();

    $this->assertDatabaseHas('app_notifications', [
        'user_id' => $admin->id,
        'title' => 'Jadwal pemeliharaan aset mendekat',
        'link' => route('brigade.assets.show', $asset),
    ]);
});

test('brigade dashboard provides targeted operational follow-up links', function () {
    brigadeAlertsUser(User::ROLE_ADMIN);
    $officer = brigadeAlertsUser();
    brigadeAlertRequest($officer);
    $asset = brigadeAlertAsset();
    brigadeAlertLoan($asset, $officer);
    brigadeAlertMaintenance($asset, today()->subDay()->toDateString());

    $this->actingAs(User::query()->where('role', User::ROLE_ADMIN)->firstOrFail())
        ->get(route('dashboard.brigade'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('bridage/dashboard')
            ->has('alerts', 3)
            ->where('alerts.0.category', 'Peminjaman terlambat')
            ->where('alerts.1.category', 'Pemeliharaan terlambat')
            ->where('alerts.2.category', 'Permohonan tertunda'));
});

test('expired stock with a positive ledger balance is notified as urgent', function () {
    $admin = brigadeAlertsUser(User::ROLE_ADMIN);
    $category = PesticideCategory::query()->create([
        'code' => 'ALR',
        'name' => 'Peringatan Brigade',
        'is_active' => true,
    ]);
    $pesticide = Pesticide::query()->create([
        'code' => 'ALR-001',
        'trade_name' => 'Pestisida Kedaluwarsa',
        'active_ingredient' => 'Bahan aktif',
        'category_id' => $category->id,
        'unit' => 'Liter',
        'min_stock' => 0,
        'is_active' => true,
    ]);
    $batch = PesticideBatch::query()->create([
        'pesticide_id' => $pesticide->id,
        'batch_number' => 'EXPIRED-ALERT',
        'expiry_date' => today()->subDay(),
        'quantity' => 0,
        'unit' => 'Liter',
    ]);
    $transaction = StockTransaction::query()->create([
        'number' => 'EXPIRED-ALERT-IN',
        'type' => 'in',
        'date' => today()->subDays(30),
        'total_quantity' => 4,
        'user_id' => $admin->id,
    ]);
    StockTransactionDetail::query()->create([
        'stock_transaction_id' => $transaction->id,
        'pesticide_id' => $pesticide->id,
        'batch_id' => $batch->id,
        'batch_number' => $batch->batch_number,
        'quantity' => 4,
        'unit' => $batch->unit,
        'direction' => 'in',
    ]);

    $this->artisan('stock:notify-thresholds')->assertSuccessful();

    $this->assertDatabaseHas('app_notifications', [
        'user_id' => $admin->id,
        'title' => 'Stok batch kedaluwarsa',
        'type' => 'error',
    ]);
});
