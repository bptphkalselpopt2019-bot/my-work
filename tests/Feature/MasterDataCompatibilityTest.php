<?php

use App\Models\Commodity;
use App\Models\MeasurementUnit;
use App\Models\OptAttackReport;
use App\Models\OptTarget;
use App\Models\Pesticide;
use App\Models\PesticideCategory;
use App\Models\Region;
use App\Models\StockTransaction;
use App\Models\StockTransactionDetail;
use App\Models\User;
use App\Models\WorkUnit;
use Inertia\Testing\AssertableInertia as Assert;

function compatibilityAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

test('list master memakai pagination dan filter server-side', function () {
    $admin = compatibilityAdmin();
    foreach (range(1, 12) as $index) {
        PesticideCategory::query()->create([
            'code' => 'CAT'.$index,
            'name' => 'Kategori '.$index,
            'is_active' => $index <= 5,
        ]);
    }

    $this->actingAs($admin)
        ->getJson(route('master-data.api.index', ['resource' => 'pesticide-categories'])
            .'?status=nonaktif&per_page=5&page=2')
        ->assertOk()
        ->assertJsonPath('pagination.current_page', 2)
        ->assertJsonPath('pagination.last_page', 2)
        ->assertJsonPath('pagination.per_page', 5)
        ->assertJsonPath('pagination.total', 7)
        ->assertJsonCount(2, 'categories')
        ->assertJsonPath('filters.status', 'nonaktif');

    $this->actingAs($admin)
        ->getJson(route('master-data.api.index', ['resource' => 'pesticide-categories'])
            .'?search=kategori+3&per_page=5')
        ->assertOk()
        ->assertJsonPath('pagination.total', 1)
        ->assertJsonPath('categories.0.code', 'CAT3');
});

test('satuan yang masih dipakai tidak bisa dihapus walau produk sudah nonaktif', function () {
    $admin = compatibilityAdmin();
    $unit = MeasurementUnit::query()->create([
        'code' => 'LTR',
        'name' => 'Liter Historis',
        'symbol' => 'L',
        'dimension' => MeasurementUnit::DIMENSION_VOLUME,
        'is_active' => true,
    ]);
    $category = PesticideCategory::query()->create([
        'code' => 'INS',
        'name' => 'Insektisida',
        'is_active' => true,
    ]);
    $pesticide = Pesticide::query()->create([
        'code' => 'PST-HIST',
        'trade_name' => 'Produk Historis',
        'category_id' => $category->id,
        'inventory_type' => 'pestisida',
        'active_ingredient' => 'Bahan aktif',
        'unit' => $unit->code,
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->deleteJson(route('master-data.api.destroy', [
            'resource' => 'measurement-units',
            'record' => $unit->id,
        ]))
        ->assertConflict()
        ->assertJsonPath('dependencies.0', 'satuan pada produk pestisida');

    $this->actingAs($admin)
        ->patchJson(route('master-data.api.status', [
            'resource' => 'pesticides',
            'record' => $pesticide->id,
        ]), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('pesticide.is_active', false);

    $this->actingAs($admin)
        ->deleteJson(route('master-data.api.destroy', [
            'resource' => 'measurement-units',
            'record' => $unit->id,
        ]))
        ->assertConflict();

    $this->assertDatabaseHas('pesticides', [
        'id' => $pesticide->id,
        'unit' => 'LTR',
        'is_active' => false,
    ]);

    $this->actingAs($admin)
        ->getJson(route('master-data.api.history', [
            'resource' => 'pesticides',
            'record' => $pesticide->id,
        ]))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.action', 'master_data.pesticide.status_updated');
});

test('referensi nonaktif tidak ditawarkan pada form tetapi laporan historis tetap terbaca', function () {
    $this->withoutVite();
    $admin = compatibilityAdmin();
    $province = Region::query()->create([
        'level' => Region::LEVEL_PROVINSI,
        'name' => 'Provinsi Kompatibilitas',
        'is_active' => true,
    ]);
    $kabupaten = Region::query()->create([
        'parent_id' => $province->id,
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Kabupaten Kompatibilitas',
        'is_active' => true,
    ]);
    $kecamatan = Region::query()->create([
        'parent_id' => $kabupaten->id,
        'level' => Region::LEVEL_KECAMATAN,
        'name' => 'Kecamatan Kompatibilitas',
        'is_active' => true,
    ]);
    $desa = Region::query()->create([
        'parent_id' => $kecamatan->id,
        'level' => Region::LEVEL_DESA,
        'name' => 'Desa Kompatibilitas',
        'is_active' => true,
    ]);
    $commodity = Commodity::query()->create([
        'name' => 'Komoditas Historis',
        'group_name' => 'Pangan',
        'is_active' => true,
    ]);
    $target = OptTarget::query()->create([
        'name' => 'OPT Historis',
        'type' => 'Hama',
        'is_active' => true,
    ]);
    $commodity->optTargets()->attach($target);
    $report = OptAttackReport::query()->create([
        'reported_by' => $admin->id,
        'year' => 2026,
        'month' => 11,
        'period' => 'II',
        'kabupaten_id' => $kabupaten->id,
        'kecamatan_id' => $kecamatan->id,
        'desa_id' => $desa->id,
        'commodity_id' => $commodity->id,
        'variety' => 'Ciherang',
        'plant_age' => 45,
        'planting_area' => 10,
        'area_unit' => 'Ha',
        'opt_target_id' => $target->id,
        'current_light_area' => 1,
        'current_medium_area' => 0,
        'current_heavy_area' => 0,
        'current_puso_area' => 0,
    ]);

    foreach ([['commodities', $commodity], ['opt-targets', $target]] as [$resource, $model]) {
        $this->actingAs($admin)
            ->patchJson(route('master-data.api.status', [
                'resource' => $resource,
                'record' => $model->id,
            ]), ['is_active' => false])
            ->assertOk();
    }

    $this->actingAs($admin)
        ->get(route('opt-report-recap.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('commodities', [])
            ->where('optTargets', []));

    $this->actingAs($admin)
        ->get(route('opt-report-recap.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('reports.data.0.id', $report->id)
            ->where('reports.data.0.commodity', 'Komoditas Historis'));
});

test('riwayat transaksi stok lama tetap menjadi blocker master pestisida', function () {
    $admin = compatibilityAdmin();
    $unit = MeasurementUnit::query()->create([
        'code' => 'TRX',
        'name' => 'Liter Transaksi',
        'symbol' => 'L',
        'dimension' => MeasurementUnit::DIMENSION_VOLUME,
        'is_active' => true,
    ]);
    $category = PesticideCategory::query()->create([
        'code' => 'TRXCAT',
        'name' => 'Kategori Transaksi',
        'is_active' => true,
    ]);
    $pesticide = Pesticide::query()->create([
        'code' => 'PST-TRX',
        'trade_name' => 'Produk Transaksi',
        'category_id' => $category->id,
        'inventory_type' => 'pestisida',
        'active_ingredient' => 'Bahan aktif',
        'unit' => $unit->code,
        'is_active' => true,
    ]);
    $transaction = StockTransaction::query()->create([
        'number' => 'TRX-HIST-1',
        'type' => StockTransaction::TYPE_IN,
        'date' => '2026-11-20',
        'total_quantity' => 2,
        'user_id' => $admin->id,
    ]);
    $detail = StockTransactionDetail::query()->create([
        'stock_transaction_id' => $transaction->id,
        'pesticide_id' => $pesticide->id,
        'batch_id' => null,
        'batch_number' => null,
        'quantity' => 2,
        'unit' => $unit->code,
        'direction' => StockTransaction::TYPE_IN,
    ]);

    $this->actingAs($admin)
        ->deleteJson(route('master-data.api.destroy', [
            'resource' => 'pesticides',
            'record' => $pesticide->id,
        ]))
        ->assertConflict()
        ->assertJsonPath('dependencies.0', 'riwayat transaksi stok');

    $this->actingAs($admin)
        ->patchJson(route('master-data.api.status', [
            'resource' => 'pesticides',
            'record' => $pesticide->id,
        ]), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('pesticide.is_active', false);

    $this->assertDatabaseHas('stock_transaction_details', [
        'id' => $detail->id,
        'pesticide_id' => $pesticide->id,
    ]);

    $this->actingAs($admin)
        ->getJson(route('master-data.api.history', [
            'resource' => 'pesticides',
            'record' => $pesticide->id,
        ]))
        ->assertOk()
        ->assertJsonPath('total', 1);
});

test('kode duplikat ditolak pada master unit', function () {
    $admin = compatibilityAdmin();
    WorkUnit::query()->create([
        'code' => 'DINSAT',
        'name' => 'Dinas Pertanian',
        'is_active' => true,
    ]);
    MeasurementUnit::query()->create([
        'code' => 'KG',
        'name' => 'Kilogram',
        'symbol' => 'kg',
        'dimension' => MeasurementUnit::DIMENSION_MASSA,
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->postJson(route('master-data.api.store', ['resource' => 'work-units']), [
            'code' => 'dinsat',
            'name' => 'Unit Duplikat',
            'is_active' => true,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('code');

    $this->actingAs($admin)
        ->postJson(route('master-data.api.store', ['resource' => 'measurement-units']), [
            'code' => 'kg',
            'name' => 'Satuan Duplikat',
            'dimension' => MeasurementUnit::DIMENSION_MASSA,
            'is_active' => true,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('code');
});

test('halaman master legacy tetap dapat dibuka berdampingan dengan API', function () {
    $this->withoutVite();
    $admin = compatibilityAdmin();

    foreach ([
        'pesticides.index',
        'categories.index',
        'commodities.index',
        'opt-targets.index',
        'active-ingredients.index',
        'regions.index',
        'users.index',
    ] as $route) {
        $this->actingAs($admin)
            ->get(route($route))
            ->assertOk();
    }
});
