<?php

use App\Models\Commodity;
use App\Models\OptTarget;
use App\Models\Region;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('OPT report form receives active linked master data', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $province = Region::query()->create([
        'level' => Region::LEVEL_PROVINSI,
        'name' => 'Provinsi Uji',
        'is_active' => true,
    ]);
    $regency = Region::query()->create([
        'parent_id' => $province->id,
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Kabupaten Uji',
        'is_active' => true,
    ]);
    $district = Region::query()->create([
        'parent_id' => $regency->id,
        'level' => Region::LEVEL_KECAMATAN,
        'name' => 'Kecamatan Uji',
        'is_active' => true,
    ]);
    $village = Region::query()->create([
        'parent_id' => $district->id,
        'level' => Region::LEVEL_DESA,
        'name' => 'Desa Uji',
        'is_active' => true,
    ]);
    $commodity = Commodity::query()->create([
        'name' => 'Komoditas Uji',
        'group_name' => 'Pangan',
        'is_active' => true,
    ]);
    $inactiveCommodity = Commodity::query()->create([
        'name' => 'Komoditas Nonaktif',
        'group_name' => 'Pangan',
        'is_active' => false,
    ]);
    $target = OptTarget::query()->create([
        'name' => 'OPT Uji',
        'type' => 'Hama',
        'is_active' => true,
    ]);
    $inactiveTarget = OptTarget::query()->create([
        'name' => 'OPT Nonaktif',
        'type' => 'Hama',
        'is_active' => false,
    ]);
    $commodity->optTargets()->attach($target);
    $commodity->optTargets()->attach($inactiveTarget);

    $this->actingAs($admin)
        ->get(route('opt-report-recap.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('opt-report-recap/create')
            ->has('commodities', 1)
            ->where('commodities.0.id', $commodity->id)
            ->has('optTargets', 1)
            ->where('optTargets.0.id', $target->id)
            ->where('optTargets.0.commodity_ids.0', $commodity->id)
            ->has('regions', 4)
            ->where('regions.3.id', $village->id));
});
