<?php

use App\Models\Commodity;
use App\Models\DpiReport;
use App\Models\OptAreaRecord;
use App\Models\OptAttackReport;
use App\Models\OptTarget;
use App\Models\Permission;
use App\Models\Region;
use App\Models\Role;
use App\Models\User;
use App\Models\UserScope;
use App\Support\Authorization\AuthorizationService;
use App\Support\Authorization\ScopeService;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

afterEach(function () {
    config()->set([
        'authorization.rbac_enabled' => false,
        'authorization.rbac_enforce' => false,
        'authorization.sbac_enabled' => false,
        'authorization.sbac_enforce' => false,
        'authorization.legacy_fallback' => true,
    ]);
    app()->forgetInstance(AuthorizationService::class);
    app()->forgetInstance(ScopeService::class);
});

/**
 * @return array<string, mixed>
 */
function authzReportingFixture(): array
{
    $provinsi = Region::query()->create([
        'level' => Region::LEVEL_PROVINSI,
        'name' => 'Authz Reporting Province',
        'is_active' => true,
    ]);
    $kabupaten = Region::query()->create([
        'parent_id' => $provinsi->id,
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Authz In Regency',
        'is_active' => true,
    ]);
    $kecamatan = Region::query()->create([
        'parent_id' => $kabupaten->id,
        'level' => Region::LEVEL_KECAMATAN,
        'name' => 'Authz In District',
        'is_active' => true,
    ]);
    $desa = Region::query()->create([
        'parent_id' => $kecamatan->id,
        'level' => Region::LEVEL_DESA,
        'name' => 'Authz In Village',
        'is_active' => true,
    ]);

    $outKabupaten = Region::query()->create([
        'parent_id' => $provinsi->id,
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Authz Out Regency',
        'is_active' => true,
    ]);
    $outKecamatan = Region::query()->create([
        'parent_id' => $outKabupaten->id,
        'level' => Region::LEVEL_KECAMATAN,
        'name' => 'Authz Out District',
        'is_active' => true,
    ]);
    $outDesa = Region::query()->create([
        'parent_id' => $outKecamatan->id,
        'level' => Region::LEVEL_DESA,
        'name' => 'Authz Out Village',
        'is_active' => true,
    ]);

    $commodity = Commodity::query()->create([
        'name' => 'Authz Commodity',
        'group_name' => 'Pangan',
        'is_active' => true,
    ]);
    $target = OptTarget::query()->create([
        'name' => 'Authz OPT',
        'type' => 'Hama',
        'is_active' => true,
    ]);
    $commodity->optTargets()->attach($target);

    return compact(
        'provinsi',
        'kabupaten',
        'kecamatan',
        'desa',
        'outKabupaten',
        'outKecamatan',
        'outDesa',
        'commodity',
        'target',
    );
}

function authzEnableStrictAuthorization(): void
{
    config()->set('authorization.rbac_enabled', true);
    config()->set('authorization.rbac_enforce', true);
    config()->set('authorization.sbac_enabled', true);
    config()->set('authorization.sbac_enforce', true);
    config()->set('authorization.legacy_fallback', false);

    app()->forgetInstance(AuthorizationService::class);
    app()->forgetInstance(ScopeService::class);
}

/**
 * @param array<int, string> $permissionSlugs
 */
function authzGrantPermissions(User $user, array $permissionSlugs): void
{
    $role = Role::query()->create([
        'name' => 'Authz Reporting Role '.Str::random(6),
        'slug' => 'authz_reporting_'.Str::lower(Str::random(8)),
        'guard_name' => 'web',
        'is_system' => false,
        'is_active' => true,
        'sort_order' => 999,
    ]);
    $role->permissions()->sync(
        Permission::query()->whereIn('slug', $permissionSlugs)->pluck('id')->all(),
    );
    $user->rbacRoles()->attach($role->id, [
        'is_primary' => true,
        'assigned_at' => now(),
    ]);
}

function authzAssignRegionScope(User $user, Region $region): void
{
    UserScope::query()->create([
        'user_id' => $user->id,
        'scope_type' => 'kecamatan',
        'region_id' => $region->id,
        'include_descendants' => true,
        'is_active' => true,
        'is_primary' => true,
    ]);
}

/**
 * @param array<string, mixed>  $fixture
 * @param array<string, mixed>  $overrides
 */
function authzOptReport(array $fixture, User $owner, array $overrides = []): OptAttackReport
{
    return OptAttackReport::query()->create(array_replace([
        'reported_by' => $owner->id,
        'year' => 2026,
        'month' => 11,
        'period' => 'II',
        'kabupaten_id' => $fixture['kabupaten']->id,
        'kecamatan_id' => $fixture['kecamatan']->id,
        'desa_id' => $fixture['desa']->id,
        'commodity_id' => $fixture['commodity']->id,
        'variety' => 'Ciherang',
        'plant_age' => 45,
        'planting_area' => 10,
        'area_unit' => 'Ha',
        'opt_target_id' => $fixture['target']->id,
        'remaining_light_area' => 1,
        'remaining_medium_area' => 2,
        'remaining_heavy_area' => 0.5,
        'remaining_puso_area' => 1,
        'current_light_area' => 1,
        'current_medium_area' => 2,
        'current_heavy_area' => 0.5,
        'current_puso_area' => 1,
        'controlled_area' => 0.25,
        'harvested_area' => 0.25,
        'added_light_area' => 0.2,
        'added_medium_area' => 0.1,
        'added_heavy_area' => 0,
        'added_puso_area' => 0,
        'control_synthetic_area' => 0.3,
        'control_biological_area' => 0.1,
        'control_other_area' => 0,
        'control_eradication_area' => 0,
        'coordinates' => '-3.32, 114.59',
        'verification_status' => OptAttackReport::VERIFICATION_PENDING,
    ], $overrides));
}

/**
 * @param array<string, mixed>  $fixture
 * @param array<string, mixed>  $overrides
 */
function authzDpiReport(array $fixture, User $owner, array $overrides = []): DpiReport
{
    return DpiReport::query()->create(array_replace([
        'reported_by' => $owner->id,
        'event_code' => 'EVT-'.Str::random(8),
        'hazard_type' => 'banjir',
        'year' => 2026,
        'month' => 11,
        'period' => 'II',
        'kabupaten_id' => $fixture['kabupaten']->id,
        'kecamatan_id' => $fixture['kecamatan']->id,
        'desa_id' => $fixture['desa']->id,
        'commodity_id' => $fixture['commodity']->id,
        'variety' => 'Ciherang',
        'plant_age' => 40,
        'planting_area' => 10,
        'area_unit' => 'Ha',
        'previous_state' => ['terkena' => 0, 'puso' => 0, 'surut' => 0],
        'remaining_state' => ['terkena' => 0, 'puso' => 0, 'surut' => 0],
        'added_state' => ['terkena' => 2, 'puso' => 0.5],
        'current_state' => ['terkena' => 2, 'puso' => 0.5],
        'mitigation_methods' => ['Perbaikan drainase'],
        'mitigation_notes' => 'Pembersihan saluran',
        'coordinates' => '-3.32, 114.59',
        'verification_status' => DpiReport::VERIFICATION_PENDING,
    ], $overrides));
}

/**
 * @param array<string, mixed>  $fixture
 * @param array<string, mixed>  $overrides
 */
function authzOptAreaPayload(array $fixture, array $overrides = []): array
{
    return array_replace([
        'provinsi_id' => $fixture['provinsi']->id,
        'kabupaten_id' => $fixture['kabupaten']->id,
        'kecamatan_id' => $fixture['kecamatan']->id,
        'desa_id' => $fixture['desa']->id,
        'year' => 2026,
        'month' => 11,
        'period' => 'I',
        'category' => 'Pangan',
        'commodity_id' => $fixture['commodity']->id,
        'area_unit' => 'Ha',
        'opt_target_id' => $fixture['target']->id,
        'lss_light' => 2.5,
        'lss_medium' => 1.25,
        'controlled_area' => 1,
        'lts_light' => 0.5,
        'lp_eradication' => 0.25,
        'lks_light' => 1,
    ], $overrides);
}

it('scopes OPT reports and blocks cross-scope verification when sbac is enforced', function () {
    $this->seed(AuthorizationSeeder::class);
    authzEnableStrictAuthorization();
    $fixture = authzReportingFixture();
    $owner = User::factory()->create(['role' => User::ROLE_PETUGAS, 'is_active' => true]);
    $verifier = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['reporting'],
        'is_active' => true,
    ]);
    authzGrantPermissions($verifier, [
        'reports.opt.view_scope',
        'reports.opt.verify',
    ]);
    authzAssignRegionScope($verifier, $fixture['kecamatan']);

    $inScope = authzOptReport($fixture, $owner);
    $outScope = authzOptReport($fixture, $owner, [
        'kabupaten_id' => $fixture['outKabupaten']->id,
        'kecamatan_id' => $fixture['outKecamatan']->id,
        'desa_id' => $fixture['outDesa']->id,
    ]);

    expect(OptAttackReport::query()->visibleTo($verifier, false, true)->pluck('id')->all())
        ->toContain($inScope->id)
        ->not->toContain($outScope->id);

    $this->actingAs($verifier)
        ->get(route('opt-report-recap.index', ['per_page' => 200]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('reports.data', 1)
            ->where('reports.data.0.id', $inScope->id));

    $this->actingAs($verifier)
        ->patch(route('opt-report-recap.verify', $outScope))
        ->assertForbidden();

    $this->actingAs($verifier)
        ->patch(route('opt-report-recap.verify', $inScope))
        ->assertRedirect();

    expect($inScope->fresh()->verification_status)->toBe(OptAttackReport::VERIFICATION_VERIFIED)
        ->and($outScope->fresh()->verification_status)->toBe(OptAttackReport::VERIFICATION_PENDING);
});

it('scopes DPI reports and blocks cross-scope verification when sbac is enforced', function () {
    $this->seed(AuthorizationSeeder::class);
    authzEnableStrictAuthorization();
    $fixture = authzReportingFixture();
    $owner = User::factory()->create(['role' => User::ROLE_PETUGAS, 'is_active' => true]);
    $verifier = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['reporting'],
        'is_active' => true,
    ]);
    authzGrantPermissions($verifier, [
        'reports.dpi.view_scope',
        'reports.dpi.verify',
    ]);
    authzAssignRegionScope($verifier, $fixture['kecamatan']);

    $inScope = authzDpiReport($fixture, $owner);
    $outScope = authzDpiReport($fixture, $owner, [
        'kabupaten_id' => $fixture['outKabupaten']->id,
        'kecamatan_id' => $fixture['outKecamatan']->id,
        'desa_id' => $fixture['outDesa']->id,
    ]);

    expect(DpiReport::query()->visibleTo($verifier, false, true)->pluck('id')->all())
        ->toContain($inScope->id)
        ->not->toContain($outScope->id);

    $this->actingAs($verifier)
        ->get(route('dpi-report-recap.index', ['hazardType' => 'banjir', 'per_page' => 200]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('reports.data', 1)
            ->where('reports.data.0.id', $inScope->id));

    $this->actingAs($verifier)
        ->patch(route('dpi-report-recap.verify', $outScope))
        ->assertForbidden();

    $this->actingAs($verifier)
        ->patch(route('dpi-report-recap.verify', $inScope))
        ->assertRedirect();

    expect($inScope->fresh()->verification_status)->toBe(DpiReport::VERIFICATION_VERIFIED)
        ->and($outScope->fresh()->verification_status)->toBe(DpiReport::VERIFICATION_PENDING);
});

it('blocks cross-scope OPT area edits when sbac is enforced', function () {
    $this->seed(AuthorizationSeeder::class);
    authzEnableStrictAuthorization();
    $fixture = authzReportingFixture();
    $owner = User::factory()->create(['role' => User::ROLE_PETUGAS, 'is_active' => true]);
    $editor = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['reporting'],
        'is_active' => true,
    ]);
    authzGrantPermissions($editor, [
        'reports.area.view_scope',
        'reports.area.update',
    ]);
    authzAssignRegionScope($editor, $fixture['kecamatan']);

    $inScope = OptAreaRecord::query()->create(array_replace(
        authzOptAreaPayload($fixture),
        ['created_by' => $owner->id, 'updated_by' => $owner->id],
    ));
    $outScope = OptAreaRecord::query()->create(array_replace(
        authzOptAreaPayload($fixture, [
            'kabupaten_id' => $fixture['outKabupaten']->id,
            'kecamatan_id' => $fixture['outKecamatan']->id,
            'desa_id' => $fixture['outDesa']->id,
        ]),
        ['created_by' => $owner->id, 'updated_by' => $owner->id],
    ));

    expect(OptAreaRecord::query()->visibleTo($editor, false, true)->pluck('id')->all())
        ->toContain($inScope->id)
        ->not->toContain($outScope->id);

    $this->actingAs($editor)
        ->get(route('opt-area-recap.edit', $outScope))
        ->assertForbidden();

    $this->actingAs($editor)
        ->put(route('opt-area-recap.update', $outScope), authzOptAreaPayload($fixture))
        ->assertForbidden();

    $this->actingAs($editor)
        ->get(route('opt-area-recap.edit', $inScope))
        ->assertOk();

    $this->actingAs($editor)
        ->put(route('opt-area-recap.update', $inScope), authzOptAreaPayload($fixture, ['lss_light' => 3.5]))
        ->assertRedirect();

    expect((float) $inScope->fresh()->lss_light)->toBe(3.5)
        ->and((float) $outScope->fresh()->lss_light)->toBe(2.5);
});
