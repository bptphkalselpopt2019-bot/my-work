<?php

use App\Models\PesticideRequest;
use App\Models\Region;
use App\Models\User;
use App\Models\UserScope;
use App\Support\Authorization\AuthorizationService;
use App\Support\Authorization\RoleCatalog;
use Database\Seeders\AuthorizationSeeder;

afterEach(function () {
    config()->set([
        'authorization.rbac_enabled' => false,
        'authorization.rbac_enforce' => false,
        'authorization.sbac_enabled' => false,
        'authorization.sbac_enforce' => false,
        'authorization.legacy_fallback' => true,
    ]);
    app()->forgetInstance(AuthorizationService::class);
});

it('pesticide request policy remains legacy-compatible when rbac is not enforced', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
    $brigade = User::factory()->create(['role' => User::ROLE_PETUGAS, 'access_modules' => ['brigade'], 'is_active' => true]);
    $reporting = User::factory()->create(['role' => User::ROLE_PETUGAS, 'access_modules' => ['reporting'], 'can_verify_reports' => true, 'is_active' => true]);
    $other = User::factory()->create(['role' => User::ROLE_PETUGAS, 'access_modules' => ['iso'], 'is_active' => true]);

    $request = PesticideRequest::query()->create([
        'user_id' => $brigade->id,
        'number' => 'REQ-AUTHZ-1',
        'date' => now()->toDateString(),
        'farmer_group' => 'Kelompok A',
        'kabupaten' => 'Kabupaten A',
        'kecamatan' => 'Kecamatan A',
        'desa' => 'Desa A',
        'impact_type' => 'dpi',
        'attack_area' => 1,
        'reason' => 'Uji policy',
        'status' => 'draft',
    ]);

    expect($admin->can('viewAny', PesticideRequest::class))->toBeTrue()
        ->and($brigade->can('view', $request))->toBeTrue()
        ->and($reporting->can('viewAny', PesticideRequest::class))->toBeTrue()
        ->and($other->can('view', $request))->toBeFalse();
});

it('permission middleware is no-op when rbac is not enforced', function () {
    config()->set('authorization.rbac_enabled', false);
    config()->set('authorization.rbac_enforce', false);

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);

    $this->actingAs($admin)
        ->get(route('verification.index'))
        ->assertOk();
});

it('authorization service maps verification and request permissions via legacy fallback', function () {
    $auth = app(AuthorizationService::class);
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
    $verifier = User::factory()->create(['role' => User::ROLE_PETUGAS, 'access_modules' => ['reporting'], 'can_verify_reports' => true, 'is_active' => true]);
    $brigade = User::factory()->create(['role' => User::ROLE_PETUGAS, 'access_modules' => ['brigade'], 'is_active' => true]);
    $iso = User::factory()->create(['role' => User::ROLE_PETUGAS, 'access_modules' => ['iso'], 'is_active' => true]);

    expect($auth->can($verifier, 'verification.workflow.approve'))->toBeTrue()
        ->and($auth->can($brigade, 'verification.workflow.approve'))->toBeFalse()
        ->and($auth->can($brigade, 'requests.pesticide_request.create'))->toBeTrue()
        ->and($auth->can($iso, 'requests.pesticide_request.create'))->toBeFalse()
        ->and($auth->can($admin, 'requests.pesticide_request.view_all'))->toBeTrue();
});

it('pesticide request scope fails closed for unmapped text location when sbac is enforced', function () {
    $this->seed(AuthorizationSeeder::class);
    config()->set('authorization.rbac_enabled', true);
    config()->set('authorization.rbac_enforce', true);
    config()->set('authorization.sbac_enabled', true);
    config()->set('authorization.sbac_enforce', true);
    config()->set('authorization.legacy_fallback', false);

    $kab = Region::query()->create(['level' => Region::LEVEL_KABUPATEN, 'name' => 'Kabupaten Scope', 'is_active' => true]);
    $kec = Region::query()->create(['level' => Region::LEVEL_KECAMATAN, 'name' => 'Kecamatan Scope', 'parent_id' => $kab->id, 'is_active' => true]);

    $scopeUser = User::factory()->create(['role' => User::ROLE_PETUGAS, 'is_active' => true]);
    $role = \App\Models\Role::query()->where('slug', RoleCatalog::POPT)->firstOrFail();
    $scopeUser->rbacRoles()->attach($role->id, ['is_primary' => true, 'assigned_at' => now()]);

    UserScope::query()->create([
        'user_id' => $scopeUser->id,
        'scope_type' => 'kecamatan',
        'region_id' => $kec->id,
        'is_active' => true,
    ]);

    $owner = User::factory()->create(['role' => User::ROLE_PETUGAS, 'is_active' => true]);
    $request = PesticideRequest::query()->create([
        'user_id' => $owner->id,
        'number' => 'REQ-AUTHZ-2',
        'date' => now()->toDateString(),
        'farmer_group' => 'Kelompok B',
        'kabupaten' => 'Tidak Ada Di Master',
        'kecamatan' => 'Tidak Ada',
        'desa' => 'Tidak Ada',
        'impact_type' => 'dpi',
        'attack_area' => 1,
        'reason' => 'Uji scope',
        'status' => 'diajukan',
    ]);

    expect(PesticideRequest::query()->visibleTo($scopeUser, false, true)->pluck('id')->all())->toBe([])
        ->and($scopeUser->can('view', $request))->toBeFalse();
});

it('pesticide request scope allows mapped text location when sbac is enforced', function () {
    $this->seed(AuthorizationSeeder::class);
    config()->set('authorization.rbac_enabled', true);
    config()->set('authorization.rbac_enforce', true);
    config()->set('authorization.sbac_enabled', true);
    config()->set('authorization.sbac_enforce', true);
    config()->set('authorization.legacy_fallback', false);

    $kab = Region::query()->create(['level' => Region::LEVEL_KABUPATEN, 'name' => 'Kabupaten Mapped', 'is_active' => true]);
    $kec = Region::query()->create(['level' => Region::LEVEL_KECAMATAN, 'name' => 'Kecamatan Mapped', 'parent_id' => $kab->id, 'is_active' => true]);
    $desa = Region::query()->create(['level' => Region::LEVEL_DESA, 'name' => 'Desa Mapped', 'parent_id' => $kec->id, 'is_active' => true]);

    $scopeUser = User::factory()->create(['role' => User::ROLE_PETUGAS, 'is_active' => true]);
    $role = \App\Models\Role::query()->create([
        'name' => 'Scoped Request Viewer', 'slug' => 'scoped_request_viewer', 'guard_name' => 'web',
        'is_system' => false, 'is_active' => true, 'sort_order' => 999,
    ]);
    $perm = \App\Models\Permission::query()->where('slug', 'requests.pesticide_request.view_scope')->firstOrFail();
    $role->permissions()->sync([$perm->id]);
    $scopeUser->rbacRoles()->attach($role->id, ['is_primary' => true, 'assigned_at' => now()]);
    UserScope::query()->create(['user_id' => $scopeUser->id, 'scope_type' => 'kecamatan', 'region_id' => $kec->id, 'is_active' => true]);

    $owner = User::factory()->create(['role' => User::ROLE_PETUGAS, 'is_active' => true]);
    $inScope = PesticideRequest::query()->create([
        'user_id' => $owner->id, 'number' => 'REQ-AUTHZ-3', 'date' => now()->toDateString(),
        'farmer_group' => 'Kelompok C', 'kabupaten' => 'Kabupaten Mapped', 'kecamatan' => 'Kecamatan Mapped', 'desa' => 'Desa Mapped',
        'impact_type' => 'dpi', 'attack_area' => 1, 'reason' => 'In scope', 'status' => 'diajukan',
    ]);
    $outScope = PesticideRequest::query()->create([
        'user_id' => $owner->id, 'number' => 'REQ-AUTHZ-4', 'date' => now()->toDateString(),
        'farmer_group' => 'Kelompok D', 'kabupaten' => 'Kabupaten Lain', 'kecamatan' => 'Kecamatan Lain', 'desa' => 'Desa Lain',
        'impact_type' => 'dpi', 'attack_area' => 1, 'reason' => 'Out scope', 'status' => 'diajukan',
    ]);

    expect(PesticideRequest::query()->visibleTo($scopeUser, false, true)->pluck('id')->all())
        ->toContain($inScope->id)
        ->not->toContain($outScope->id)
        ->and($scopeUser->can('view', $inScope))->toBeTrue()
        ->and($scopeUser->can('view', $outScope))->toBeFalse();
});
