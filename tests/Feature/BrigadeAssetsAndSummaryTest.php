<?php

use App\Models\BrigadeAsset;
use App\Models\BrigadeAssetEvent;
use App\Models\BrigadeAssetLoan;
use App\Models\BrigadeAssetUnit;
use App\Models\ActivityDocumentation;
use App\Models\Commodity;
use App\Models\Distribution;
use App\Models\DistributionDetail;
use App\Models\Pesticide;
use App\Models\PesticideBatch;
use App\Models\PesticideCategory;
use App\Models\PesticideRequest;
use App\Models\StockTransaction;
use App\Models\StockTransactionDetail;
use App\Models\User;
use App\Models\Region;
use App\Services\StockLedger;
use Inertia\Testing\AssertableInertia as Assert;

test('pesticide inventory type label defaults safely for legacy null values', function () {
    expect((new Pesticide(['inventory_type' => null]))->inventoryTypeLabel())
        ->toBe('Pestisida')
        ->and((new Pesticide(['inventory_type' => 'aph']))->inventoryTypeLabel())
        ->toBe('Agens Pengendali Hayati');
});

test('brigade asset can be recorded borrowed and returned with damaged units tracked', function () {
    $province = Region::query()->create([
        'level' => Region::LEVEL_PROVINSI,
        'name' => 'Provinsi Aset',
        'is_active' => true,
    ]);
    $kabupaten = Region::query()->create([
        'parent_id' => $province->id,
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Kabupaten Aset',
        'is_active' => true,
    ]);
    $kecamatan = Region::query()->create([
        'parent_id' => $kabupaten->id,
        'level' => Region::LEVEL_KECAMATAN,
        'name' => 'Kecamatan Aset',
        'is_active' => true,
    ]);
    $desa = Region::query()->create([
        'parent_id' => $kecamatan->id,
        'level' => Region::LEVEL_DESA,
        'name' => 'Desa Aset',
        'is_active' => true,
    ]);
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $officer = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade'],
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($admin)
        ->post(route('brigade.assets.store'), [
            'inventory_code' => 'AST-TEST-001',
            'name' => 'Pompa Uji',
            'asset_type' => 'Pompa',
            'specifications' => 'Pompa lapangan',
            'quantity' => 3,
            'condition' => 'baik',
            'kabupaten_id' => $kabupaten->id,
            'kecamatan_id' => $kecamatan->id,
            'desa_id' => $desa->id,
            'location' => 'Gudang Brigade',
            'usage_status' => 'tersedia',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $asset = BrigadeAsset::query()->where('inventory_code', 'AST-TEST-001')->firstOrFail();
    expect($asset->kabupaten_id)->toBe($kabupaten->id)
        ->and($asset->kecamatan_id)->toBe($kecamatan->id)
        ->and($asset->desa_id)->toBe($desa->id);

    $this->actingAs($admin)
        ->post(route('brigade.assets.store'), [
            'inventory_code' => 'AST-INVALID-001',
            'name' => 'Aset wilayah tidak valid',
            'asset_type' => 'Pompa',
            'quantity' => 1,
            'condition' => 'baik',
            'kabupaten_id' => $kabupaten->id,
            'kecamatan_id' => $kecamatan->id,
            'desa_id' => $kabupaten->id,
            'location' => 'Gudang Brigade',
            'usage_status' => 'tersedia',
        ])
        ->assertSessionHasErrors('desa_id');

    BrigadeAsset::query()->create([
        'inventory_code' => 'AST-TEST-002',
        'name' => 'Pompa Wilayah Lain',
        'asset_type' => 'Pompa',
        'quantity' => 1,
        'condition' => 'baik',
        'kabupaten_id' => $kabupaten->id,
        'kecamatan_id' => $kecamatan->id,
        'location' => 'Gudang lain',
        'usage_status' => 'tersedia',
    ]);

    $this->actingAs($admin)
        ->get(route('brigade.assets.index', ['region_id' => $desa->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('assets.data', 1)
            ->where('assets.data.0.inventory_code', 'AST-TEST-001')
            ->where('assets.data.0.region', 'Desa Aset, Kecamatan Aset, Kabupaten Aset'));

    $this->actingAs($officer)
        ->post(route('brigade.assets.borrow', $asset), [
            'borrower_name' => 'Petugas Uji',
            'purpose' => 'Pengendalian lapangan',
            'location' => 'Desa Uji',
            'quantity' => 2,
            'borrowed_on' => today()->toDateString(),
            'due_on' => today()->addDays(3)->toDateString(),
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $loan = BrigadeAssetLoan::query()->firstOrFail();
    expect($asset->fresh()->availableQuantity())->toBe(1);

    $this->actingAs($officer)
        ->post(route('brigade.assets.return', $loan), [
            'quantity' => 2,
            'returned_on' => today()->toDateString(),
            'condition' => 'perlu_perbaikan',
            'damaged_quantity' => 1,
            'notes' => 'Satu unit perlu diperiksa.',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($loan->fresh()->status)->toBe('dikembalikan')
        ->and($asset->fresh()->damaged_quantity)->toBe(1)
        ->and($asset->fresh()->availableQuantity())->toBe(2)
        ->and(BrigadeAssetEvent::query()->where('event_type', 'kerusakan')->exists())->toBeTrue();
});

test('maintenance cannot include borrowed units or more damaged units than recorded', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $asset = BrigadeAsset::query()->create([
        'inventory_code' => 'AST-MAINT-001',
        'name' => 'Alat Pemeliharaan',
        'asset_type' => 'Alat',
        'quantity' => 3,
        'damaged_quantity' => 0,
        'condition' => 'baik',
        'location' => 'Gudang Brigade',
        'usage_status' => 'tersedia',
    ]);

    $this->actingAs($admin)
        ->post(route('brigade.assets.borrow', $asset), [
            'borrower_name' => 'Petugas Uji',
            'purpose' => 'Kegiatan lapangan',
            'quantity' => 2,
            'borrowed_on' => today()->toDateString(),
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $maintenanceData = [
        'quantity' => 2,
        'performed_on' => today()->toDateString(),
        'repairs_damage' => false,
        'notes' => 'Servis berkala.',
    ];

    $this->post(route('brigade.assets.maintenance.start', $asset), $maintenanceData)
        ->assertUnprocessable();

    $asset->update(['damaged_quantity' => 1]);
    $maintenanceData['repairs_damage'] = true;

    $this->post(route('brigade.assets.maintenance.start', $asset), $maintenanceData)
        ->assertUnprocessable();

    expect($asset->events()->where('event_type', 'pemeliharaan')->count())->toBe(0);
});

test('tracked brigade asset units retain QR identity through loan damage and maintenance', function () {
    $province = Region::query()->create([
        'level' => Region::LEVEL_PROVINSI,
        'name' => 'Provinsi Unit',
        'is_active' => true,
    ]);
    $kabupaten = Region::query()->create([
        'parent_id' => $province->id,
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Kabupaten Unit',
        'is_active' => true,
    ]);
    $kecamatan = Region::query()->create([
        'parent_id' => $kabupaten->id,
        'level' => Region::LEVEL_KECAMATAN,
        'name' => 'Kecamatan Unit',
        'is_active' => true,
    ]);
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($admin)
        ->post(route('brigade.assets.store'), [
            'inventory_code' => 'AST-UNIT-001',
            'name' => 'Pompa Terlacak',
            'asset_type' => 'Pompa',
            'quantity' => 2,
            'condition' => 'baik',
            'kabupaten_id' => $kabupaten->id,
            'kecamatan_id' => $kecamatan->id,
            'location' => 'Gudang Brigade',
            'usage_status' => 'tersedia',
            'tracks_units' => true,
            'maintenance_interval_months' => 3,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $asset = BrigadeAsset::query()->where('inventory_code', 'AST-UNIT-001')->firstOrFail();
    $units = $asset->units()->orderBy('id')->get();
    $unit = $units->firstOrFail();

    expect($units)->toHaveCount(2)
        ->and($unit->unit_code)->toBe('AST-UNIT-001-U0001');

    $this->get(route('brigade.assets.show', [
        'asset' => $asset,
        'unit_id' => $unit->id,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
        ->where('focusUnitId', (string) $unit->id)
            ->where('asset.units.0.qr_url', route('brigade.assets.show', [
                'asset' => $asset,
                'unit_id' => $unit->id,
            ])));

    $this->post(route('brigade.assets.borrow', $asset), [
        'borrower_name' => 'Petugas Unit',
        'purpose' => 'Uji pelacakan',
        'quantity' => 1,
        'unit_id' => $unit->id,
        'borrowed_on' => today()->toDateString(),
    ])->assertRedirect()->assertSessionHasNoErrors();

    $loan = BrigadeAssetLoan::query()->firstOrFail();
    expect($unit->fresh()->status)->toBe('dipinjam')
        ->and($loan->brigade_asset_unit_id)->toBe($unit->id);

    $this->post(route('brigade.assets.return', $loan), [
        'quantity' => 1,
        'returned_on' => today()->toDateString(),
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->post(route('brigade.assets.damage', $asset), [
        'quantity' => 1,
        'unit_id' => $unit->id,
        'performed_on' => today()->toDateString(),
        'repairs_damage' => true,
        'condition' => 'perlu_perbaikan',
        'notes' => 'Perlu diperbaiki.',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->post(route('brigade.assets.maintenance.start', $asset), [
        'quantity' => 1,
        'unit_id' => $unit->id,
        'performed_on' => today()->toDateString(),
        'repairs_damage' => true,
        'notes' => 'Perbaikan unit.',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $event = $asset->events()->where('event_type', 'pemeliharaan')->firstOrFail();
    $this->post(route('brigade.assets.maintenance.complete', $event), [
        'completed_on' => today()->toDateString(),
        'condition' => 'baik',
        'service_provider' => 'Bengkel Brigade',
        'cost' => 125000,
        'notes' => 'Perbaikan selesai.',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($unit->fresh()->status)->toBe('tersedia')
        ->and($asset->fresh()->damaged_quantity)->toBe(0)
        ->and($event->fresh()->service_provider)->toBe('Bengkel Brigade')
        ->and((float) $event->fresh()->cost)->toBe(125000.0)
        ->and($event->fresh()->next_due_on->toDateString())
        ->toBe(today()->addMonthsNoOverflow(3)->toDateString());
});

test('brigade asset routes require brigade module access and administrative asset management', function () {
    $officer = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['reporting'],
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($officer)
        ->get(route('brigade.assets.index'))
        ->assertForbidden();
});

test('brigade summary displays actual ledger balances and provides Excel export', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
        'kabupaten' => 'Kabupaten Uji',
        'kecamatan' => 'Kecamatan Uji',
        'desa' => 'Desa Uji',
    ]);
    $category = PesticideCategory::query()->create([
        'code' => 'BRT',
        'name' => 'Kategori Brigade',
        'is_active' => true,
    ]);
    $product = Pesticide::query()->create([
        'code' => 'BRT-001',
        'trade_name' => 'Bahan Brigade',
        'inventory_type' => 'aph',
        'active_ingredient' => 'APH',
        'category_id' => $category->id,
        'unit' => 'Liter',
        'is_active' => true,
    ]);
    $batch = PesticideBatch::query()->create([
        'pesticide_id' => $product->id,
        'batch_number' => 'BRT-BATCH-1',
        'expiry_date' => today()->addYear()->toDateString(),
        'quantity' => 500,
        'unit' => 'Liter',
        'storage_location' => 'Gudang Brigade',
    ]);
    $transaction = StockTransaction::query()->create([
        'number' => 'BRT-IN-001',
        'type' => StockTransaction::TYPE_IN,
        'date' => today()->toDateString(),
        'total_quantity' => 12,
        'user_id' => $admin->id,
    ]);
    StockTransactionDetail::query()->create([
        'stock_transaction_id' => $transaction->id,
        'pesticide_id' => $product->id,
        'batch_id' => $batch->id,
        'batch_number' => $batch->batch_number,
        'quantity' => 12,
        'unit' => 'Liter',
        'direction' => 'in',
    ]);
    $fulfilledRequest = PesticideRequest::query()->create([
        'number' => 'BRT-REQ-DONE',
        'user_id' => $admin->id,
        'date' => today()->toDateString(),
        'status' => PesticideRequest::STATUS_COMPLETED,
    ]);
    PesticideRequest::query()->create([
        'number' => 'BRT-REQ-PENDING',
        'user_id' => $admin->id,
        'date' => today()->toDateString(),
        'status' => PesticideRequest::STATUS_PROCESSING,
    ]);
    PesticideRequest::query()->create([
        'number' => 'BRT-REQ-DRAFT',
        'user_id' => $admin->id,
        'date' => today()->toDateString(),
        'status' => PesticideRequest::STATUS_DRAFT,
    ]);
    $futureFulfillmentRequest = PesticideRequest::query()->create([
        'number' => 'BRT-REQ-FUTURE',
        'user_id' => $admin->id,
        'date' => today()->toDateString(),
        'status' => PesticideRequest::STATUS_COMPLETED,
    ]);
    $distribution = Distribution::query()->create([
        'number' => 'BRT-DIST-001',
        'pesticide_request_id' => $fulfilledRequest->id,
        'date' => today()->toDateString(),
        'total_quantity' => 4,
        'created_by' => $admin->id,
    ]);
    DistributionDetail::query()->create([
        'distribution_id' => $distribution->id,
        'pesticide_id' => $product->id,
        'quantity' => 4,
        'unit' => 'Liter',
    ]);
    $futureDistribution = Distribution::query()->create([
        'number' => 'BRT-DIST-FUTURE',
        'pesticide_request_id' => $futureFulfillmentRequest->id,
        'date' => today()->addDay()->toDateString(),
        'total_quantity' => 3,
        'created_by' => $admin->id,
    ]);
    DistributionDetail::query()->create([
        'distribution_id' => $futureDistribution->id,
        'pesticide_id' => $product->id,
        'quantity' => 3,
        'unit' => 'Liter',
    ]);
    foreach ([
        $fulfilledRequest,
        PesticideRequest::query()->where('number', 'BRT-REQ-PENDING')->firstOrFail(),
        $futureFulfillmentRequest,
    ] as $request) {
        $request->details()->create([
            'pesticide_id' => $product->id,
            'quantity_requested' => 5,
            'quantity_approved' => 5,
            'unit' => 'Liter',
        ]);
    }

    $this->actingAs($admin)
        ->get(route('brigade.reports.index', [
            'inventory_type' => 'aph',
            'from' => today()->toDateString(),
            'to' => today()->toDateString(),
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('bridage/reports/summary')
            ->where('sections.Stok Saat Ini.0.quantity', '12,00')
            ->where('sections', fn ($sections) => $sections->get('Transaksi Stok')[0]['number'] === 'BRT-IN-001')
            ->where('summary.Transaksi stok pada periode', 1)
            ->where('summary.Penerimaan stok pada periode', 1)
            ->where('summary.Permohonan memenuhi syarat', 3)
            ->where('summary.Permohonan terpenuhi (%)', 33.3)
            ->where('summary.Realisasi luas tertangani (%)', 0)
            ->where('sections.Distribusi per Wilayah/Periode.0.region', 'Kabupaten Uji / Kecamatan Uji / Desa Uji')
            ->where('sections.Distribusi per Wilayah/Periode.0.quantity', 4));

    $this->get(route('brigade.reports.export', ['inventory_type' => 'aph']))
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $this->get(route('brigade.reports.print', [
        'inventory_type' => 'aph',
        'from' => today()->toDateString(),
        'to' => today()->toDateString(),
    ]))
        ->assertOk()
        ->assertSee('BRT-IN-001')
        ->assertSee('Permohonan terpenuhi (%)')
        ->assertSee('Distribusi per Wilayah/Periode')
        ->assertSee('Kabupaten Uji / Kecamatan Uji / Desa Uji');
});

test('control activity records FEFO stock issue in the stock ledger', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $province = Region::query()->create([
        'level' => Region::LEVEL_PROVINSI,
        'name' => 'Provinsi Uji Brigade',
        'is_active' => true,
    ]);
    $kabupaten = Region::query()->create([
        'parent_id' => $province->id,
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Kabupaten Uji Brigade',
        'is_active' => true,
    ]);
    $kecamatan = Region::query()->create([
        'parent_id' => $kabupaten->id,
        'level' => Region::LEVEL_KECAMATAN,
        'name' => 'Kecamatan Uji Brigade',
        'is_active' => true,
    ]);
    $commodity = Commodity::query()->create([
        'name' => 'Padi Uji Brigade',
        'group_name' => 'Pangan',
        'is_active' => true,
    ]);
    $category = PesticideCategory::query()->create([
        'code' => 'ACT',
        'name' => 'Bahan Kegiatan',
        'is_active' => true,
    ]);
    $product = Pesticide::query()->create([
        'code' => 'ACT-001',
        'trade_name' => 'APH Kegiatan',
        'inventory_type' => 'aph',
        'active_ingredient' => 'Agens hayati',
        'category_id' => $category->id,
        'unit' => 'Liter',
        'is_active' => true,
    ]);
    $firstBatch = PesticideBatch::query()->create([
        'pesticide_id' => $product->id,
        'batch_number' => 'ACT-FEFO-1',
        'expiry_date' => today()->addMonth()->toDateString(),
        'quantity' => 0,
        'unit' => 'Liter',
    ]);
    $secondBatch = PesticideBatch::query()->create([
        'pesticide_id' => $product->id,
        'batch_number' => 'ACT-FEFO-2',
        'expiry_date' => today()->addMonths(2)->toDateString(),
        'quantity' => 0,
        'unit' => 'Liter',
    ]);
    foreach ([[$firstBatch, 2, 'ACT-IN-1'], [$secondBatch, 5, 'ACT-IN-2']] as [$batch, $quantity, $number]) {
        $in = StockTransaction::query()->create([
            'number' => $number,
            'type' => StockTransaction::TYPE_IN,
            'date' => today()->toDateString(),
            'total_quantity' => $quantity,
            'user_id' => $admin->id,
        ]);
        StockTransactionDetail::query()->create([
            'stock_transaction_id' => $in->id,
            'pesticide_id' => $product->id,
            'batch_id' => $batch->id,
            'batch_number' => $batch->batch_number,
            'quantity' => $quantity,
            'unit' => 'Liter',
            'direction' => 'in',
        ]);
    }

    $this->actingAs($admin)
        ->post(route('activity-documentation.store'), [
            'activity_type' => 'Gerakan Pengendalian',
            'activity_date' => today()->toDateString(),
            'activity_name' => 'Pengendalian OPT Uji',
            'incident_category' => 'opt',
            'commodity_id' => $commodity->id,
            'kabupaten_id' => $kabupaten->id,
            'kecamatan_id' => $kecamatan->id,
            'affected_area' => 2,
            'handled_area' => 2,
            'materials' => [['pesticide_id' => $product->id, 'quantity' => 3]],
        ])
        ->assertRedirect(route('activity-documentation.index'))
        ->assertSessionHasNoErrors();

    $activity = ActivityDocumentation::query()->firstOrFail();
    $stockOut = $activity->stockTransaction()->with('details')->firstOrFail();
    expect($stockOut->type)->toBe(StockTransaction::TYPE_OUT)
        ->and($stockOut->details)->toHaveCount(2)
        ->and($stockOut->details[0]->batch_number)->toBe('ACT-FEFO-1')
        ->and((float) $stockOut->details[0]->quantity)->toBe(2.0)
        ->and(StockLedger::batchBalance($firstBatch->id))->toBe(0.0)
        ->and(StockLedger::batchBalance($secondBatch->id))->toBe(4.0);

    $this->get(route('brigade.reports.index', [
        'from' => today()->toDateString(),
        'to' => today()->toDateString(),
        'activity_type' => 'Gerakan Pengendalian',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('sections.Kegiatan Pengendalian OPT/DPI.0.activity', 'Pengendalian OPT Uji')
            ->where('sections.Transaksi Stok.0.type', 'Barang Keluar')
            ->where('sections.Tren Stok Masuk/Keluar.0.incoming_quantity', 7)
            ->where('sections.Tren Stok Masuk/Keluar.0.outgoing_quantity', 3)
            ->where('summary.Luas sasaran kegiatan (ha)', 2)
            ->where('summary.Luas tertangani (ha)', 2)
            ->where('summary.Realisasi luas tertangani (%)', 100)
            ->where('sections.Tren Luas Sasaran dan Tertangani.0.affected_area', 2)
            ->where('sections.Tren Luas Sasaran dan Tertangani.0.handled_area', 2));
});
