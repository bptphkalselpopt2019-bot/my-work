<?php

use App\Models\BastDocument;
use App\Models\BrigadeAsset;
use App\Models\Distribution;
use App\Models\Permission;
use App\Models\PesticideRequest;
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
 * @return array<string, Region>
 */
function authzOpsRegions(): array
{
    $provinsi = Region::query()->create([
        'level' => Region::LEVEL_PROVINSI,
        'name' => 'Authz Ops Province',
        'is_active' => true,
    ]);
    $inKabupaten = Region::query()->create([
        'parent_id' => $provinsi->id,
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Authz Ops In Regency',
        'is_active' => true,
    ]);
    $inKecamatan = Region::query()->create([
        'parent_id' => $inKabupaten->id,
        'level' => Region::LEVEL_KECAMATAN,
        'name' => 'Authz Ops In District',
        'is_active' => true,
    ]);
    $inDesa = Region::query()->create([
        'parent_id' => $inKecamatan->id,
        'level' => Region::LEVEL_DESA,
        'name' => 'Authz Ops In Village',
        'is_active' => true,
    ]);
    $outKabupaten = Region::query()->create([
        'parent_id' => $provinsi->id,
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Authz Ops Out Regency',
        'is_active' => true,
    ]);
    $outKecamatan = Region::query()->create([
        'parent_id' => $outKabupaten->id,
        'level' => Region::LEVEL_KECAMATAN,
        'name' => 'Authz Ops Out District',
        'is_active' => true,
    ]);
    $outDesa = Region::query()->create([
        'parent_id' => $outKecamatan->id,
        'level' => Region::LEVEL_DESA,
        'name' => 'Authz Ops Out Village',
        'is_active' => true,
    ]);

    return compact(
        'inKabupaten',
        'inKecamatan',
        'inDesa',
        'outKabupaten',
        'outKecamatan',
        'outDesa',
    );
}

function authzOpsEnableStrictAuthorization(): void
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
function authzOpsGrantPermissions(User $user, array $permissionSlugs): void
{
    $role = Role::query()->create([
        'name' => 'Authz Ops Role '.Str::random(6),
        'slug' => 'authz_ops_'.Str::lower(Str::random(8)),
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

function authzOpsAssignRegionScope(User $user, Region $region): void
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

function authzOpsRequest(User $owner, bool $inScope): PesticideRequest
{
    return PesticideRequest::query()->create([
        'number' => 'AUTHZ-OPS-'.Str::upper(Str::random(8)),
        'user_id' => $owner->id,
        'date' => now()->toDateString(),
        'farmer_group' => 'Kelompok Authz',
        'kabupaten' => $inScope ? 'Authz Ops In Regency' : 'Authz Ops Out Regency',
        'kecamatan' => $inScope ? 'Authz Ops In District' : 'Authz Ops Out District',
        'desa' => $inScope ? 'Authz Ops In Village' : 'Authz Ops Out Village',
        'impact_type' => 'dpi',
        'attack_area' => 1,
        'reason' => 'Uji scope operasional',
        'status' => PesticideRequest::STATUS_APPROVED,
    ]);
}

function authzOpsDistribution(PesticideRequest $request): Distribution
{
    return Distribution::query()->create([
        'number' => 'AUTHZ-DIST-'.Str::upper(Str::random(8)),
        'pesticide_request_id' => $request->id,
        'date' => now()->toDateString(),
        'status' => 'issued',
        'total_quantity' => 1,
    ]);
}

function authzOpsBast(PesticideRequest $request, Distribution $distribution): BastDocument
{
    return BastDocument::query()->create([
        'number' => 'AUTHZ-BAST-'.Str::upper(Str::random(8)),
        'distribution_id' => $distribution->id,
        'pesticide_request_id' => $request->id,
        'date' => now()->toDateString(),
        'status' => BastDocument::STATUS_PENDING_UPLOAD,
    ]);
}

/**
 * @param array<string, Region> $regions
 */
function authzOpsAsset(array $regions, bool $inScope, string $code): BrigadeAsset
{
    return BrigadeAsset::query()->create([
        'inventory_code' => $code,
        'name' => 'Aset Authz '.$code,
        'asset_type' => 'Alat',
        'quantity' => 1,
        'damaged_quantity' => 0,
        'condition' => 'baik',
        'kabupaten_id' => ($inScope ? $regions['inKabupaten'] : $regions['outKabupaten'])->id,
        'kecamatan_id' => ($inScope ? $regions['inKecamatan'] : $regions['outKecamatan'])->id,
        'desa_id' => ($inScope ? $regions['inDesa'] : $regions['outDesa'])->id,
        'location' => 'Gudang Authz',
        'usage_status' => 'tersedia',
    ]);
}

it('blocks cross-scope BAST and distribution access when sbac is enforced', function () {
    $this->seed(AuthorizationSeeder::class);
    authzOpsEnableStrictAuthorization();
    $regions = authzOpsRegions();
    $owner = User::factory()->create(['role' => User::ROLE_PETUGAS, 'is_active' => true]);
    $officer = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade'],
        'is_active' => true,
    ]);
    authzOpsGrantPermissions($officer, [
        'bast.document.view',
        'distributions.record.view',
        'requests.pesticide_request.view_scope',
    ]);
    authzOpsAssignRegionScope($officer, $regions['inKecamatan']);

    $inRequest = authzOpsRequest($owner, true);
    $outRequest = authzOpsRequest($owner, false);
    $inDistribution = authzOpsDistribution($inRequest);
    $outDistribution = authzOpsDistribution($outRequest);
    $inBast = authzOpsBast($inRequest, $inDistribution);
    $outBast = authzOpsBast($outRequest, $outDistribution);

    expect($officer->can('view', $inBast))->toBeTrue()
        ->and($officer->can('view', $outBast))->toBeFalse()
        ->and($officer->can('view', $inDistribution))->toBeTrue()
        ->and($officer->can('view', $outDistribution))->toBeFalse();

    $this->actingAs($officer)
        ->get(route('bast.show', $outBast))
        ->assertForbidden();

    $this->actingAs($officer)
        ->get(route('bast.show', $inBast))
        ->assertOk();

    $this->actingAs($officer)
        ->get(route('distributions.show', $outDistribution))
        ->assertForbidden();

    $this->actingAs($officer)
        ->get(route('distributions.show', $inDistribution))
        ->assertOk();
});

it('blocks cross-scope brigade asset access when sbac is enforced', function () {
    $this->seed(AuthorizationSeeder::class);
    authzOpsEnableStrictAuthorization();
    $regions = authzOpsRegions();
    $officer = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade'],
        'is_active' => true,
    ]);
    authzOpsGrantPermissions($officer, [
        'assets.brigade.view_scope',
    ]);
    authzOpsAssignRegionScope($officer, $regions['inKecamatan']);

    $inAsset = authzOpsAsset($regions, true, 'AUTHZ-AST-IN');
    $outAsset = authzOpsAsset($regions, false, 'AUTHZ-AST-OUT');

    $this->actingAs($officer)
        ->get(route('brigade.assets.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('assets.data', 1)
            ->where('assets.data.0.inventory_code', $inAsset->inventory_code));

    $this->actingAs($officer)
        ->get(route('brigade.assets.show', $outAsset))
        ->assertForbidden();

    $this->actingAs($officer)
        ->get(route('brigade.assets.show', $inAsset))
        ->assertOk();
});
