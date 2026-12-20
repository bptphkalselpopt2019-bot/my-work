<?php

use App\Models\AuditLog;
use App\Models\MeasurementUnit;
use App\Models\Pesticide;
use App\Models\PesticideCategory;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Support\Facades\DB;

function unitMasterAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

/** @return array<string, string> */
function unitMasterRoute(string $resource, ?int $record = null): array
{
    return $record === null
        ? ['resource' => $resource]
        : ['resource' => $resource, 'record' => $record];
}

test('migration seeds measurement units from legacy strings without rewriting history', function () {
    $category = PesticideCategory::create(['code' => 'INS', 'name' => 'Insektisida', 'is_active' => true]);
    $pesticide = Pesticide::create([
        'code' => 'PST-L',
        'trade_name' => 'Produk Lama',
        'active_ingredient' => 'Deltamethrin',
        'category_id' => $category->id,
        'inventory_type' => 'pestisida',
        'unit' => 'Liter',
        'min_stock' => 0,
        'is_active' => true,
    ]);

    $migration = require database_path('migrations/2026_11_25_000000_create_work_and_measurement_unit_masters.php');
    $migration->down();
    $migration->up();

    expect(MeasurementUnit::where('name', 'Liter')->exists())->toBeTrue()
        ->and(MeasurementUnit::where('name', 'Liter')->firstOrFail()->dimension)->toBe(MeasurementUnit::DIMENSION_VOLUME)
        ->and(Pesticide::findOrFail($pesticide->id)->unit)->toBe('Liter');
});

test('admin can manage work units with hierarchy safeguards and audit trail', function () {
    $admin = unitMasterAdmin();

    $parentResponse = $this->actingAs($admin)->postJson(
        route('master-data.api.store', unitMasterRoute('work-units')),
        [
            'code' => ' DINAS ',
            'name' => 'Dinas Pertanian',
            'short_name' => 'Dinas',
            'is_active' => true,
        ],
    );
    $parentResponse->assertCreated()->assertJsonPath('workUnit.code', 'DINAS');

    $parent = WorkUnit::where('code', 'DINAS')->firstOrFail();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'master_data.work_unit.created',
        'user_id' => $admin->id,
        'model_type' => WorkUnit::class,
        'model_id' => $parent->id,
    ]);

    $childResponse = $this->actingAs($admin)->postJson(
        route('master-data.api.store', unitMasterRoute('work-units')),
        [
            'code' => 'BIDANG-TPH',
            'name' => 'Bidang Tanaman Pangan',
            'parent_id' => $parent->id,
            'is_active' => true,
        ],
    );
    $childResponse->assertCreated()->assertJsonPath('workUnit.parent_id', $parent->id);

    $child = WorkUnit::where('code', 'BIDANG-TPH')->firstOrFail();

    // Remove the audit-target blockers so this case specifically exercises
    // the hierarchy and deactivation guards.
    AuditLog::query()
        ->where('model_type', WorkUnit::class)
        ->whereIn('model_id', [$parent->id, $child->id])
        ->delete();

    $this->actingAs($admin)->postJson(
        route('master-data.api.store', unitMasterRoute('work-units')),
        ['code' => 'DINAS', 'name' => 'Duplikat Unit'],
    )->assertUnprocessable()->assertJsonValidationErrors('code');

    $this->actingAs($admin)->putJson(
        route('master-data.api.update', unitMasterRoute('work-units', $parent->id)),
        [
            'code' => 'DINAS',
            'name' => 'Dinas Pertanian',
            'parent_id' => $child->id,
            'is_active' => true,
        ],
    )->assertUnprocessable()->assertJsonValidationErrors('parent_id');

    $this->actingAs($admin)->deleteJson(
        route('master-data.api.destroy', unitMasterRoute('work-units', $parent->id)),
    )->assertStatus(409)->assertJsonPath('dependencies.0', 'unit kerja turunan');

    expect(WorkUnit::find($parent->id))->not->toBeNull();

    $this->actingAs($admin)->patchJson(
        route('master-data.api.status', unitMasterRoute('work-units', $child->id)),
        ['is_active' => false],
    )->assertOk()->assertJsonPath('workUnit.is_active', false);

    // The status update wrote a fresh audit target; clear it before the
    // successful-delete assertion.
    AuditLog::query()
        ->where('model_type', WorkUnit::class)
        ->where('model_id', $child->id)
        ->delete();

    $this->actingAs($admin)->deleteJson(
        route('master-data.api.destroy', unitMasterRoute('work-units', $child->id)),
    )->assertOk();

    expect(WorkUnit::find($child->id))->toBeNull();
});

test('admin can manage measurement units and delete is blocked while legacy rows still use the unit', function () {
    $admin = unitMasterAdmin();

    $this->actingAs($admin)->postJson(
        route('master-data.api.store', unitMasterRoute('measurement-units')),
        ['code' => 'KG', 'name' => 'Kilogram', 'symbol' => 'kg', 'dimension' => 'massa', 'is_active' => true],
    )->assertCreated()->assertJsonPath('measurementUnit.dimension', 'massa');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'master_data.measurement_unit.created',
        'user_id' => $admin->id,
        'model_type' => MeasurementUnit::class,
    ]);

    $this->actingAs($admin)->postJson(
        route('master-data.api.store', unitMasterRoute('measurement-units')),
        ['code' => 'KG', 'name' => 'Kilogram Lain', 'dimension' => 'massa'],
    )->assertUnprocessable()->assertJsonValidationErrors('code');

    $this->actingAs($admin)->postJson(
        route('master-data.api.store', unitMasterRoute('measurement-units')),
        ['code' => 'INVALID', 'name' => 'Satuan Salah', 'dimension' => 'tidak_ada'],
    )->assertUnprocessable()->assertJsonValidationErrors('dimension');

    $unit = MeasurementUnit::where('code', 'KG')->firstOrFail();

    AuditLog::query()
        ->where('model_type', MeasurementUnit::class)
        ->where('model_id', $unit->id)
        ->delete();

    $this->actingAs($admin)
        ->getJson(route('master-data.api.index', unitMasterRoute('measurement-units')).'?search=Kilogram')
        ->assertOk()
        ->assertJsonCount(1, 'measurementUnits');

    $category = PesticideCategory::create(['code' => 'INS', 'name' => 'Insektisida', 'is_active' => true]);
    Pesticide::create([
        'code' => 'PST-KG',
        'trade_name' => 'Produk Kg',
        'active_ingredient' => 'Deltamethrin',
        'category_id' => $category->id,
        'inventory_type' => 'pestisida',
        'unit' => 'KG',
        'min_stock' => 0,
        'is_active' => true,
    ]);

    $this->actingAs($admin)->deleteJson(
        route('master-data.api.destroy', unitMasterRoute('measurement-units', $unit->id)),
    )->assertStatus(409)->assertJsonPath('dependencies.0', 'satuan pada produk pestisida');

    expect(MeasurementUnit::find($unit->id))->not->toBeNull();

    $unused = MeasurementUnit::create([
        'code' => 'UNUSED',
        'name' => 'Satuan Uji',
        'dimension' => MeasurementUnit::DIMENSION_LAINNYA,
        'is_active' => true,
    ]);

    $this->actingAs($admin)->deleteJson(
        route('master-data.api.destroy', unitMasterRoute('measurement-units', $unused->id)),
    )->assertOk();

    expect(MeasurementUnit::find($unused->id))->toBeNull();
});

test('migrated measurement unit reference blocks deletion even when raw unit text differs from canonical code', function () {
    $admin = unitMasterAdmin();

    $unit = MeasurementUnit::create([
        'code' => 'L',
        'name' => 'Liter',
        'symbol' => 'L',
        'dimension' => MeasurementUnit::DIMENSION_VOLUME,
        'is_active' => true,
    ]);

    $category = PesticideCategory::create(['code' => 'INS', 'name' => 'Insektisida', 'is_active' => true]);
    $pesticide = Pesticide::create([
        'code' => 'PST-LITER',
        'trade_name' => 'Produk Liter',
        'active_ingredient' => 'Deltamethrin',
        'category_id' => $category->id,
        'inventory_type' => 'pestisida',
        'unit' => 'Liter',
        'min_stock' => 0,
        'is_active' => true,
    ]);

    DB::table('pesticides')->where('id', $pesticide->id)->update(['measurement_unit_id' => $unit->id]);

    $this->actingAs($admin)->deleteJson(
        route('master-data.api.destroy', unitMasterRoute('measurement-units', $unit->id)),
    )->assertStatus(409)->assertJsonPath('dependencies.0', 'satuan pada produk pestisida');

    expect(MeasurementUnit::find($unit->id))->not->toBeNull();
});

test('new unit masters are admin only and appear on the master dashboard', function () {
    $this->withoutVite();

    $admin = unitMasterAdmin();

    foreach (['work-units', 'measurement-units'] as $resource) {
        $this->actingAs($admin)
            ->get(route('master-data.resources.index', ['resource' => $resource]))
            ->assertOk();
    }

    $this->actingAs($admin)
        ->get(route('master-database.index'))
        ->assertOk()
        ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->component('master/index')
            ->where('masterStats.resources.7.key', 'work-units')
            ->where('masterStats.resources.8.key', 'measurement-units'));

    $petugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['master_data'],
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    foreach (['work-units', 'measurement-units'] as $resource) {
        $this->actingAs($petugas)
            ->getJson(route('master-data.api.index', unitMasterRoute($resource)))
            ->assertForbidden();
    }
});
