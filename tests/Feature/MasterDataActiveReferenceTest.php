<?php

use App\Models\Commodity;
use App\Models\MeasurementUnit;
use App\Models\OptTarget;
use App\Models\Pesticide;
use App\Models\PesticideCategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function nineEightFourAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

test('new request form and validation reject inactive commodity and opt target', function () {
    $admin = nineEightFourAdmin();
    $activeCommodity = Commodity::create(['code' => 'ACT', 'name' => 'Komoditas Aktif', 'is_active' => true]);
    $inactiveCommodity = Commodity::create(['code' => 'INA', 'name' => 'Komoditas Nonaktif', 'is_active' => false]);
    $activeTarget = OptTarget::create(['code' => 'OACT', 'name' => 'OPT Aktif', 'type' => 'Hama', 'is_active' => true]);
    $inactiveTarget = OptTarget::create(['code' => 'OINA', 'name' => 'OPT Nonaktif', 'type' => 'Hama', 'is_active' => false]);

    $this->actingAs($admin)
        ->get(route('requests.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('commodities', fn ($commodities) => count($commodities) === 1 && $commodities[0]['id'] === $activeCommodity->id)
            ->where('optTargets', fn ($targets) => count($targets) === 1 && $targets[0]['id'] === $activeTarget->id));

    $payload = [
        'date' => now()->toDateString(),
        'farmer_group' => 'Kelompok Uji',
        'kabupaten' => 'Kabupaten Uji',
        'kecamatan' => 'Kecamatan Uji',
        'desa' => 'Desa Uji',
        'impact_type' => 'opt',
        'commodity_id' => $inactiveCommodity->id,
        'opt_target_id' => $activeTarget->id,
        'attack_area' => 1,
        'reason' => 'Uji referensi nonaktif.',
        'items' => [['pesticide_id' => 1, 'quantity_requested' => 1, 'unit' => 'Liter']],
    ];

    $this->actingAs($admin)
        ->post(route('requests.store'), $payload)
        ->assertSessionHasErrors('commodity_id');

    $payload['commodity_id'] = $activeCommodity->id;
    $payload['opt_target_id'] = $inactiveTarget->id;

    $this->actingAs($admin)
        ->post(route('requests.store'), $payload)
        ->assertSessionHasErrors('opt_target_id');
});

test('legacy pesticide form excludes inactive category and opt target', function () {
    $admin = nineEightFourAdmin();
    $activeCategory = PesticideCategory::create(['code' => 'CACT', 'name' => 'Golongan Aktif', 'is_active' => true]);
    $inactiveCategory = PesticideCategory::create(['code' => 'CINA', 'name' => 'Golongan Nonaktif', 'is_active' => false]);
    $activeTarget = OptTarget::create(['code' => 'TACT', 'name' => 'OPT Aktif', 'type' => 'Hama', 'is_active' => true]);
    OptTarget::create(['code' => 'TINA', 'name' => 'OPT Nonaktif', 'type' => 'Hama', 'is_active' => false]);

    $this->actingAs($admin)
        ->get(route('pesticides.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('categories', fn ($categories) => count($categories) === 1 && $categories[0]['id'] === $activeCategory->id)
            ->where('optTargets', fn ($targets) => count($targets) === 1 && $targets[0]['id'] === $activeTarget->id));

    $this->actingAs($admin)
        ->post(route('pesticides.store'), [
            'code' => 'PST-9E4-ACTIVE',
            'trade_name' => 'Uji Referensi',
            'inventory_type' => 'pestisida',
            'active_ingredients' => [['name' => 'Bahan Uji', 'concentration' => '1%']],
            'category_id' => $inactiveCategory->id,
            'unit' => 'Liter',
        ])
        ->assertSessionHasErrors('category_id');
});

test('editing a draft keeps its inactive master reference selectable', function () {
    $admin = nineEightFourAdmin();
    $inactiveCommodity = Commodity::create(['code' => 'OLDC', 'name' => 'Komoditas Lama', 'is_active' => false]);
    $request = \App\Models\PesticideRequest::create([
        'user_id' => $admin->id,
        'number' => 'REQ-9E4-1',
        'date' => now()->toDateString(),
        'farmer_group' => 'Kelompok Lama',
        'kabupaten' => 'Kabupaten Lama',
        'kecamatan' => 'Kecamatan Lama',
        'desa' => 'Desa Lama',
        'impact_type' => 'dpi',
        'commodity_id' => $inactiveCommodity->id,
        'attack_area' => 1,
        'reason' => 'Draft historis.',
        'status' => 'draft',
    ]);

    $this->actingAs($admin)
        ->get(route('requests.edit', $request))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('commodities', fn ($commodities) => collect($commodities)->contains(fn ($item) => $item['id'] === $inactiveCommodity->id)));
});

test('deactivating and reactivating a master keeps one row', function () {
    $admin = nineEightFourAdmin();
    PesticideCategory::create(['code' => 'REACT', 'name' => 'Golongan Reaktivasi', 'is_active' => true]);
    $record = PesticideCategory::where('code', 'REACT')->firstOrFail();

    foreach ([false, true] as $isActive) {
        $this->actingAs($admin)->patchJson(
            route('master-data.api.status', ['resource' => 'pesticide-categories', 'record' => $record->id]),
            ['is_active' => $isActive],
        )->assertOk();
    }

    expect(PesticideCategory::where('code', 'REACT')->count())->toBe(1)
        ->and(PesticideCategory::find($record->id)->is_active)->toBeTrue();
});

test('active-only master option query excludes inactive measurement units', function () {
    $admin = nineEightFourAdmin();
    MeasurementUnit::create(['code' => 'A9E4', 'name' => 'Satuan Aktif 9E4', 'dimension' => MeasurementUnit::DIMENSION_LAINNYA, 'is_active' => true]);
    MeasurementUnit::create(['code' => 'I9E4', 'name' => 'Satuan Nonaktif 9E4', 'dimension' => MeasurementUnit::DIMENSION_LAINNYA, 'is_active' => false]);

    $this->actingAs($admin)
        ->getJson(route('master-data.api.index', ['resource' => 'measurement-units']).'?status=aktif')
        ->assertOk()
        ->assertJsonMissing(['code' => 'I9E4'])
        ->assertJsonPath('filters.status', 'aktif');
});
