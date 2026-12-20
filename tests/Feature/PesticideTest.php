<?php

use App\Models\Commodity;
use App\Models\OptTarget;
use App\Models\Pesticide;
use App\Models\PesticideCategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function pesticideAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

function pesticideCategory(): PesticideCategory
{
    return PesticideCategory::create([
        'code' => 'BIO',
        'name' => 'Pestisida Alami',
        'is_active' => true,
    ]);
}

test('admin can create pesticide with multiple active ingredients and targets', function () {
    $admin = pesticideAdmin();
    $category = pesticideCategory();
    $commodity = Commodity::create(['name' => 'Cabai']);
    $target = OptTarget::create([
        'name' => 'Ulat Grayak',
        'type' => 'Hama',
        'is_active' => true,
    ]);

    $response = $this->actingAs($admin)->post(route('pesticides.store'), [
        'code' => 'PST-TEST',
        'trade_name' => 'Bio Uji',
        'inventory_type' => 'pestisida',
        'active_ingredients' => [
            ['name' => 'Trichoderma harzianum', 'concentration' => '1 x 10^8 CFU/g'],
            ['name' => 'Bacillus subtilis', 'concentration' => '1 x 10^9 CFU/g'],
        ],
        'category_id' => $category->id,
        'unit' => 'Kg',
        'min_stock' => 5,
        'is_active' => true,
        'commodity_ids' => [$commodity->id],
        'opt_target_ids' => [$target->id],
    ]);

    $response->assertRedirect(route('pesticides.index'));

    $pesticide = Pesticide::where('code', 'PST-TEST')->firstOrFail();

    expect($pesticide->active_ingredient)->toBe('Trichoderma harzianum + Bacillus subtilis')
        ->and($pesticide->concentration)->toBe('1 x 10^8 CFU/g + 1 x 10^9 CFU/g')
        ->and($pesticide->activeIngredients)->toHaveCount(2)
        ->and($pesticide->commodities->pluck('id')->all())->toBe([$commodity->id])
        ->and($pesticide->optTargets->pluck('id')->all())->toBe([$target->id]);
});

test('admin can update pesticide composition and targets', function () {
    $admin = pesticideAdmin();
    $category = pesticideCategory();
    $commodityA = Commodity::create(['name' => 'Padi']);
    $commodityB = Commodity::create(['name' => 'Tomat']);
    $targetA = OptTarget::create(['name' => 'Blast', 'type' => 'Penyakit', 'is_active' => true]);
    $targetB = OptTarget::create(['name' => 'Antraknosa', 'type' => 'Penyakit', 'is_active' => true]);

    $pesticide = Pesticide::create([
        'code' => 'PST-UJI',
        'trade_name' => 'Produk Uji',
        'active_ingredient' => 'Azoksistrobin',
        'concentration' => '200 g/l',
        'category_id' => $category->id,
        'unit' => 'Liter',
        'min_stock' => 1,
        'is_active' => true,
    ]);
    $pesticide->syncIngredients([
        ['name' => 'Azoksistrobin', 'concentration' => '200 g/l'],
    ]);
    $pesticide->commodities()->sync([$commodityA->id]);
    $pesticide->optTargets()->sync([$targetA->id]);

    $response = $this->actingAs($admin)->put(route('pesticides.update', $pesticide), [
        'code' => 'PST-UJI',
        'trade_name' => 'Produk Uji Revisi',
        'inventory_type' => 'pestisida',
        'active_ingredients' => [
            ['name' => 'Azoksistrobin', 'concentration' => '200 g/l'],
            ['name' => 'Difenokonazol', 'concentration' => '125 g/l'],
        ],
        'category_id' => $category->id,
        'unit' => 'Liter',
        'min_stock' => 1,
        'is_active' => true,
        'commodity_ids' => [$commodityB->id],
        'opt_target_ids' => [$targetA->id, $targetB->id],
    ]);

    $response->assertRedirect(route('pesticides.index'));

    $pesticide->refresh()->load(['activeIngredients', 'commodities', 'optTargets']);

    expect($pesticide->trade_name)->toBe('Produk Uji Revisi')
        ->and($pesticide->active_ingredient)->toBe('Azoksistrobin + Difenokonazol')
        ->and($pesticide->activeIngredients)->toHaveCount(2)
        ->and($pesticide->commodities->pluck('id')->all())->toBe([$commodityB->id])
        ->and($pesticide->optTargets->pluck('id')->all())->toBe([$targetA->id, $targetB->id]);
});

test('pesticide index can be filtered by opt target and commodity', function () {
    $admin = pesticideAdmin();
    $category = pesticideCategory();
    $commodity = Commodity::create(['name' => 'Cabai']);
    $target = OptTarget::create(['name' => 'Trips', 'type' => 'Hama', 'is_active' => true]);

    $matching = Pesticide::create([
        'code' => 'PST-MATCH',
        'trade_name' => 'Sesuai OPT',
        'active_ingredient' => 'Deltamethrin',
        'category_id' => $category->id,
        'unit' => 'Liter',
        'min_stock' => 1,
        'is_active' => true,
    ]);
    $matching->syncIngredients([['name' => 'Deltamethrin', 'concentration' => '25 g/l']]);
    $matching->commodities()->sync([$commodity->id]);
    $matching->optTargets()->sync([$target->id]);

    $other = Pesticide::create([
        'code' => 'PST-OTHER',
        'trade_name' => 'Tidak Sesuai',
        'active_ingredient' => 'Glifosat',
        'category_id' => $category->id,
        'unit' => 'Liter',
        'min_stock' => 1,
        'is_active' => true,
    ]);
    $other->syncIngredients([['name' => 'Glifosat', 'concentration' => '486 g/l']]);

    $response = $this->actingAs($admin)->get(route('pesticides.index', [
        'opt_target_id' => $target->id,
        'commodity_id' => $commodity->id,
    ]));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('master/pesticides/index')
        ->has('pesticides.data', 1)
        ->where('pesticides.data.0.code', 'PST-MATCH'));
});

test('admin can save commodity and opt relations with dose', function () {
    $admin = pesticideAdmin();
    $category = pesticideCategory();
    $commodity = Commodity::create(['name' => 'Cabai', 'group_name' => 'Hortikultura']);
    $target = OptTarget::create(['name' => 'Ulat Grayak', 'type' => 'Hama', 'is_active' => true]);
    $target->commodityLinks()->sync([$commodity->id]);

    $response = $this->actingAs($admin)->post(route('pesticides.store'), [
        'code' => 'PST-REL',
        'trade_name' => 'Produk Relasi',
        'inventory_type' => 'pestisida',
        'active_ingredients' => [['name' => 'Deltamethrin', 'concentration' => '25 g/l']],
        'category_id' => $category->id,
        'unit' => 'Liter',
        'is_active' => true,
        'registration_status' => 'aktif',
        'opt_relations' => [
            [
                'commodity_id' => $commodity->id,
                'opt_target_id' => $target->id,
                'dose' => '1',
                'dose_unit' => 'ml/l',
                'application_method' => 'Semprot daun',
                'verification_status' => 'terverifikasi',
            ],
        ],
    ]);

    $response->assertRedirect(route('pesticides.index'));

    $pesticide = Pesticide::where('code', 'PST-REL')->firstOrFail();
    $relation = $pesticide->optRelations()->first();

    expect($relation)->not->toBeNull()
        ->and($relation->dose_unit)->toBe('ml/l')
        ->and($relation->verification_status)->toBe('terverifikasi')
        ->and($pesticide->commodities->pluck('id')->all())->toBe([$commodity->id])
        ->and($pesticide->optTargets->pluck('id')->all())->toBe([$target->id]);
});

test('pesticide rejects opt target not registered for the commodity', function () {
    $admin = pesticideAdmin();
    $category = pesticideCategory();
    $commodity = Commodity::create(['name' => 'Padi', 'group_name' => 'Pangan']);
    $target = OptTarget::create(['name' => 'Blast', 'type' => 'Penyakit', 'is_active' => true]);

    $response = $this->actingAs($admin)->from(route('pesticides.index'))->post(route('pesticides.store'), [
        'code' => 'PST-BAD',
        'trade_name' => 'Relasi Salah',
        'inventory_type' => 'pestisida',
        'active_ingredients' => [['name' => 'Glifosat']],
        'category_id' => $category->id,
        'unit' => 'Liter',
        'is_active' => true,
        'registration_status' => 'belum_diverifikasi',
        'opt_relations' => [
            [
                'commodity_id' => $commodity->id,
                'opt_target_id' => $target->id,
                'verification_status' => 'belum_diverifikasi',
            ],
        ],
    ]);

    $response->assertSessionHasErrors(['opt_relations.0.opt_target_id']);
    expect(Pesticide::where('code', 'PST-BAD')->exists())->toBeFalse();
});

test('request form exposes pesticide targets for opt and commodity filtering', function () {
    $petugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $category = pesticideCategory();
    $commodity = Commodity::create(['name' => 'Cabai']);
    $target = OptTarget::create(['name' => 'Ulat Grayak', 'type' => 'Hama', 'is_active' => true]);

    $pesticide = Pesticide::create([
        'code' => 'PST-FILTER',
        'trade_name' => 'Produk Saringan',
        'active_ingredient' => 'Deltamethrin',
        'category_id' => $category->id,
        'unit' => 'Liter',
        'min_stock' => 1,
        'is_active' => true,
    ]);
    $pesticide->syncIngredients([['name' => 'Deltamethrin', 'concentration' => '25 g/l']]);
    $pesticide->commodities()->sync([$commodity->id]);
    $pesticide->optTargets()->sync([$target->id]);

    $response = $this->actingAs($petugas)->get(route('requests.create'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('bridage/requests/form')
        ->has('pesticides', 1)
        ->where('pesticides.0.code', 'PST-FILTER')
        ->where('pesticides.0.opt_targets.0.id', $target->id)
        ->where('pesticides.0.commodities.0.id', $commodity->id));
});
