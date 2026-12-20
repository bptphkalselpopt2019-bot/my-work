<?php

use App\Models\Commodity;
use App\Models\OptTarget;
use App\Models\Pesticide;
use App\Models\PesticideCategory;
use App\Models\PestisidaOpt;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Illuminate\Support\Facades\Storage;

test('commodity images are served with private cache headers', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $commodity = Commodity::query()->create([
        'code' => 'PADI',
        'name' => 'Padi',
        'group_name' => 'Pangan',
        'is_active' => true,
        'image_path' => 'commodities/padi.jpg',
    ]);

    Storage::fake('local');
    Storage::disk('local')->put($commodity->image_path, 'image-content');

    $this->actingAs($admin)
        ->get(route('commodities.photo', $commodity))
        ->assertOk()
        ->assertHeader('Cache-Control', 'immutable, max-age=86400, private');
});

test('admin can view commodity details with linked pests pesticides and control references', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $commodity = Commodity::query()->create([
        'code' => 'PADI',
        'name' => 'Padi',
        'scientific_name' => 'Oryza sativa',
        'group_name' => 'Pangan',
        'population_per_ha' => 25000,
        'description' => 'Komoditas pangan utama.',
        'is_active' => true,
    ]);
    $optTarget = OptTarget::query()->create([
        'name' => 'Wereng Batang Cokelat',
        'type' => 'Hama',
        'is_active' => true,
    ]);
    $category = PesticideCategory::query()->create([
        'code' => 'INS',
        'name' => 'Insektisida',
        'is_active' => true,
    ]);
    $pesticide = Pesticide::query()->create([
        'code' => 'INSEK-001',
        'trade_name' => 'Produk Insektisida',
        'active_ingredient' => 'Bahan aktif uji',
        'category_id' => $category->id,
        'unit' => 'Liter',
        'min_stock' => 0,
        'is_active' => true,
    ]);

    $commodity->optTargets()->attach($optTarget);
    $commodity->pesticides()->attach($pesticide);
    PestisidaOpt::query()->create([
        'commodity_id' => $commodity->id,
        'opt_target_id' => $optTarget->id,
        'pesticide_id' => $pesticide->id,
        'dose' => '1',
        'dose_unit' => 'L/ha',
        'application_method' => 'Penyemprotan',
        'verification_status' => 'terverifikasi',
    ]);

    $this->actingAs($admin)
        ->get(route('commodities.show', $commodity))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('master/commodities/show')
            ->where('commodity.name', 'Padi')
            ->where('stats.optTargets', 1)
            ->where('stats.pesticides', 1)
            ->where('stats.usageReferences', 1)
            ->where('stats.verifiedReferences', 1)
            ->where('optTargets.0.name', 'Wereng Batang Cokelat')
            ->where('pesticides.0.trade_name', 'Produk Insektisida')
            ->where('relations.0.dose', '1'));
});
