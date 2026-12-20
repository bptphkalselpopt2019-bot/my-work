<?php

use App\Models\ActiveIngredient;
use App\Models\AuditLog;
use App\Models\Pesticide;
use App\Models\PesticideCategory;
use App\Models\Region;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

function masterDataAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

function masterDataPetugas(): User
{
    return User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'is_active' => true,
        'email_verified_at' => now(),
        'access_modules' => ['master_data'],
    ]);
}

/** @return array<string, string> */
function masterApiRoute(string $name, string $resource, ?int $record = null): array
{
    return $record === null
        ? ['resource' => $resource]
        : ['resource' => $resource, 'record' => $record];
}

test('migration adds unique indexes to commodity and opt target codes', function () {
    expect(Schema::hasIndex('commodities', 'commodities_code_unique', 'unique'))->toBeTrue()
        ->and(Schema::hasIndex('opt_targets', 'opt_targets_code_unique', 'unique'))->toBeTrue();
});

test('master code unique indexes can be rolled back and reapplied safely', function () {
    $migration = require database_path('migrations/2026_11_24_000000_add_unique_indexes_to_master_codes.php');

    $migration->down();
    expect(Schema::hasIndex('commodities', 'commodities_code_unique', 'unique'))->toBeFalse()
        ->and(Schema::hasIndex('opt_targets', 'opt_targets_code_unique', 'unique'))->toBeFalse();

    $migration->up();
    expect(Schema::hasIndex('commodities', 'commodities_code_unique', 'unique'))->toBeTrue()
        ->and(Schema::hasIndex('opt_targets', 'opt_targets_code_unique', 'unique'))->toBeTrue();
});

test('admin can list and filter master resources through the JSON API', function () {
    $admin = masterDataAdmin();
    PesticideCategory::create(['code' => 'INS', 'name' => 'Insektisida', 'is_active' => true]);
    PesticideCategory::create(['code' => 'FUN', 'name' => 'Fungisida', 'is_active' => false]);
    ActiveIngredient::create(['name' => 'Deltamethrin', 'chemical_group' => 'Piretroid', 'is_active' => true]);
    $province = Region::create(['level' => Region::LEVEL_PROVINSI, 'code' => '63', 'name' => 'Kalimantan Selatan', 'is_active' => true]);
    Region::create(['level' => Region::LEVEL_KABUPATEN, 'code' => '6303', 'name' => 'Kabupaten Banjar', 'parent_id' => $province->id, 'is_active' => true]);

    $this->actingAs($admin)
        ->getJson(route('master-data.api.index', masterApiRoute('index', 'pesticide-categories')))
        ->assertOk()
        ->assertJsonPath('categories.0.code', 'FUN')
        ->assertJsonPath('filters.status', null);

    $this->actingAs($admin)
        ->getJson(route('master-data.api.index', masterApiRoute('index', 'pesticide-categories')).'?status=aktif')
        ->assertOk()
        ->assertJsonCount(1, 'categories')
        ->assertJsonPath('categories.0.code', 'INS');

    $this->actingAs($admin)
        ->getJson(route('master-data.api.index', masterApiRoute('index', 'active-ingredients')).'?search=delta')
        ->assertOk()
        ->assertJsonCount(1, 'ingredients');

    $this->actingAs($admin)
        ->getJson(route('master-data.api.index', masterApiRoute('index', 'regions')).'?level=kabupaten')
        ->assertOk()
        ->assertJsonCount(1, 'regions');
});

test('admin can create and update a category with validated unique code and audit trail', function () {
    $admin = masterDataAdmin();

    $created = $this->actingAs($admin)->postJson(
        route('master-data.api.store', masterApiRoute('store', 'pesticide-categories')),
        ['code' => ' aca ', 'name' => 'Akarisida', 'description' => 'Uji', 'is_active' => true],
    );
    $created->assertCreated()->assertJsonPath('category.code', 'ACA');

    $category = PesticideCategory::where('code', 'ACA')->firstOrFail();
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'master_data.pesticide_category.created',
        'user_id' => $admin->id,
        'model_type' => PesticideCategory::class,
        'model_id' => $category->id,
    ]);

    $this->actingAs($admin)->postJson(
        route('master-data.api.store', masterApiRoute('store', 'pesticide-categories')),
        ['code' => 'ACA', 'name' => 'Duplikat'],
    )->assertUnprocessable()->assertJsonValidationErrors('code');

    expect(PesticideCategory::where('code', 'ACA')->count())->toBe(1);

    $this->actingAs($admin)->putJson(
        route('master-data.api.update', masterApiRoute('update', 'pesticide-categories', $category->id)),
        ['code' => 'ACA', 'name' => 'Akarisida Terverifikasi', 'is_active' => true],
    )->assertOk()->assertJsonPath('category.name', 'Akarisida Terverifikasi');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'master_data.pesticide_category.updated',
        'user_id' => $admin->id,
        'model_id' => $category->id,
    ]);
});

test('status update keeps inactive master rows and records the actor', function () {
    $admin = masterDataAdmin();
    $ingredient = ActiveIngredient::create(['name' => 'Karbofuran', 'is_active' => true]);

    $this->actingAs($admin)->patchJson(
        route('master-data.api.status', masterApiRoute('status', 'active-ingredients', $ingredient->id)),
        ['is_active' => false],
    )->assertOk()->assertJsonPath('ingredient.is_active', false);

    expect(ActiveIngredient::findOrFail($ingredient->id)->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->getJson(route('master-data.api.index', masterApiRoute('index', 'active-ingredients')).'?status=nonaktif')
        ->assertOk()
        ->assertJsonCount(1, 'ingredients');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'master_data.active_ingredient.status_updated',
        'user_id' => $admin->id,
        'model_id' => $ingredient->id,
    ]);
});

test('delete is blocked when a master is still used by a transaction master', function () {
    $admin = masterDataAdmin();
    $category = PesticideCategory::create(['code' => 'INS', 'name' => 'Insektisida', 'is_active' => true]);
    Pesticide::create([
        'code' => 'PST-1',
        'trade_name' => 'Produk Uji',
        'inventory_type' => 'pestisida',
        'active_ingredient' => 'Deltamethrin',
        'category_id' => $category->id,
        'unit' => 'Liter',
        'min_stock' => 0,
        'is_active' => true,
    ]);

    $this->actingAs($admin)->deleteJson(
        route('master-data.api.destroy', masterApiRoute('destroy', 'pesticide-categories', $category->id)),
    )->assertStatus(409)->assertJsonPath('dependencies.0', 'produk pestisida');

    expect(PesticideCategory::find($category->id))->not->toBeNull();
});

test('unused master can be deleted safely with a complete audit record', function () {
    $admin = masterDataAdmin();
    $ingredient = ActiveIngredient::create(['name' => 'Azadirachtin', 'is_active' => true]);

    $this->actingAs($admin)->deleteJson(
        route('master-data.api.destroy', masterApiRoute('destroy', 'active-ingredients', $ingredient->id)),
    )->assertOk();

    expect(ActiveIngredient::find($ingredient->id))->toBeNull();

    // Delete logs deliberately carry no polymorphic target: the row no longer
    // exists, so linking to it would create a dangling reference.
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'master_data.active_ingredient.deleted',
        'user_id' => $admin->id,
        'model_type' => null,
        'model_id' => null,
    ]);

    $deletedLog = AuditLog::query()->where('action', 'master_data.active_ingredient.deleted')->firstOrFail();
    expect($deletedLog->old_values)->toHaveKey('name', 'Azadirachtin');
});

test('region hierarchy is validated and a parent cannot be deleted while it has children', function () {
    $admin = masterDataAdmin();

    $this->actingAs($admin)->postJson(
        route('master-data.api.store', masterApiRoute('store', 'regions')),
        ['level' => Region::LEVEL_KABUPATEN, 'code' => '6303', 'name' => 'Kabupaten Banjar', 'parent_id' => 999],
    )->assertUnprocessable()->assertJsonValidationErrors('parent_id');

    $this->actingAs($admin)->postJson(
        route('master-data.api.store', masterApiRoute('store', 'regions')),
        ['level' => Region::LEVEL_PROVINSI, 'code' => '63', 'name' => 'Kalimantan Selatan', 'is_active' => true],
    )->assertCreated();

    $province = Region::where('code', '63')->firstOrFail();

    $this->actingAs($admin)->postJson(
        route('master-data.api.store', masterApiRoute('store', 'regions')),
        ['level' => Region::LEVEL_KABUPATEN, 'code' => '6303', 'name' => 'Kabupaten Banjar', 'parent_id' => $province->id, 'is_active' => true],
    )->assertCreated();

    $regency = Region::where('code', '6303')->firstOrFail();

    // These rows were created through the API, so they also carry an
    // audit-target blocker. Remove those logs to isolate the hierarchy guard.
    AuditLog::query()
        ->where('model_type', Region::class)
        ->whereIn('model_id', [$province->id, $regency->id])
        ->delete();

    $this->actingAs($admin)->deleteJson(
        route('master-data.api.destroy', masterApiRoute('destroy', 'regions', $province->id)),
    )->assertStatus(409)->assertJsonPath('dependencies.0', 'wilayah turunan');

    expect(Region::find($province->id))->not->toBeNull();

    $this->actingAs($admin)->putJson(
        route('master-data.api.update', masterApiRoute('update', 'regions', $province->id)),
        ['level' => Region::LEVEL_PROVINSI, 'code' => '63', 'name' => 'Kalimantan Selatan', 'parent_id' => $regency->id, 'is_active' => true],
    )->assertOk();

    $this->actingAs($admin)->deleteJson(
        route('master-data.api.destroy', masterApiRoute('destroy', 'regions', $regency->id)),
    )->assertOk();

    expect(Region::find($regency->id))->toBeNull();
});

test('two admin accounts produce different audit actors through the API', function () {
    $first = masterDataAdmin();
    $second = masterDataAdmin();

    foreach ([[$first, 'HER'], [$second, 'FUN']] as [$admin, $code]) {
        $this->actingAs($admin)->postJson(
            route('master-data.api.store', masterApiRoute('store', 'pesticide-categories')),
            ['code' => $code, 'name' => 'Kategori '.$code, 'is_active' => true],
        )->assertCreated();
    }

    $actors = AuditLog::query()
        ->where('action', 'master_data.pesticide_category.created')
        ->pluck('user_id')
        ->unique()
        ->sort()
        ->values()
        ->all();

    $expected = [$first->id, $second->id];
    sort($expected);

    expect($actors)->toBe($expected);
});

test('petugas with master_data module cannot use the master JSON API', function () {
    $petugas = masterDataPetugas();

    $this->actingAs($petugas)
        ->getJson(route('master-data.api.index', masterApiRoute('index', 'pesticide-categories')))
        ->assertForbidden();

    $this->actingAs($petugas)->postJson(
        route('master-data.api.store', masterApiRoute('store', 'pesticide-categories')),
        ['code' => 'INS', 'name' => 'Insektisida'],
    )->assertForbidden();
});
