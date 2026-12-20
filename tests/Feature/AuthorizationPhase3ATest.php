<?php

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserScope;
use App\Models\WorkUnit;
use App\Support\Authorization\LegacyAccessMapper;
use App\Support\Authorization\RoleCatalog;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Support\Facades\Schema;

it('creates additive rbac/sbac tables and extends audit logs', function () {
    expect(Schema::hasTable('roles'))->toBeTrue()
        ->and(Schema::hasTable('permissions'))->toBeTrue()
        ->and(Schema::hasTable('role_user'))->toBeTrue()
        ->and(Schema::hasTable('permission_role'))->toBeTrue()
        ->and(Schema::hasTable('user_scopes'))->toBeTrue()
        ->and(Schema::hasTable('user_work_units'))->toBeTrue()
        ->and(Schema::hasColumns('roles', ['label', 'is_system', 'is_active', 'sort_order', 'guard_name']))->toBeTrue()
        ->and(Schema::hasColumns('audit_logs', ['event', 'actor_role_snapshot', 'actor_scope_snapshot', 'target_type', 'target_id', 'metadata', 'severity']))->toBeTrue();
});

it('seeds authorization catalog idempotently', function () {
    $this->seed(AuthorizationSeeder::class);
    $countRoles = Role::count();
    $countPerms = Permission::count();

    $this->seed(AuthorizationSeeder::class);

    expect(Role::count())->toBe($countRoles)
        ->and(Permission::count())->toBe($countPerms)
        ->and(Role::where('slug', RoleCatalog::SUPER_ADMIN)->exists())->toBeTrue()
        ->and(Permission::where('slug', 'users.account.view')->exists())->toBeTrue();
});

it('maps legacy admin and petugas conservatively', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $petugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade', 'reporting'],
        'can_verify_reports' => true,
    ]);
    $plainPetugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['reporting'],
        'can_verify_reports' => false,
    ]);

    expect(LegacyAccessMapper::roleSlugsFor($admin))->toEqual([RoleCatalog::SUPER_ADMIN])
        ->and(LegacyAccessMapper::roleSlugsFor($petugas))->toContain(RoleCatalog::PETUGAS_BRIGADE, RoleCatalog::VERIFIKATOR)
        ->and(LegacyAccessMapper::roleSlugsFor($petugas))->not->toContain(RoleCatalog::POPT, RoleCatalog::PENYULUH)
        ->and(LegacyAccessMapper::roleSlugsFor($plainPetugas))->toEqual([User::ROLE_PETUGAS]);
});

it('backfills legacy access as dry-run then apply idempotently', function () {
    $this->seed(AuthorizationSeeder::class);
    $user = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade'],
        'can_verify_reports' => false,
    ]);

    $this->artisan('authz:backfill-user-access')->assertExitCode(0);
    expect(DB::table('role_user')->where('user_id', $user->id)->count())->toBe(0);

    $this->artisan('authz:backfill-user-access --apply')->assertExitCode(0);
    $first = DB::table('role_user')->where('user_id', $user->id)->count();

    $this->artisan('authz:backfill-user-access --apply')->assertExitCode(0);
    $second = DB::table('role_user')->where('user_id', $user->id)->count();

    expect($first)->toBeGreaterThan(0)->and($second)->toBe($first);
});

it('stores extended authorization audit fields', function () {
    $user = User::factory()->create();
    $log = AuditLog::query()->create([
        'user_id' => $user->id,
        'action' => 'authorization.test',
        'event' => 'authorization.role.assigned',
        'description' => 'test',
        'actor_role_snapshot' => ['super_admin'],
        'actor_scope_snapshot' => [['type' => 'national']],
        'target_type' => 'App\\Models\\User',
        'target_id' => $user->id,
        'metadata' => ['reason' => 'test'],
        'severity' => 'security',
    ]);

    expect($log->fresh()->event)->toBe('authorization.role.assigned')
        ->and($log->fresh()->metadata['reason'])->toBe('test');
});

it('can create user scope and work unit assignment models', function () {
    $user = User::factory()->create();
    $workUnit = WorkUnit::query()->create(['code' => 'WU01', 'name' => 'Unit Uji', 'is_active' => true]);

    $scope = UserScope::query()->create([
        'user_id' => $user->id,
        'scope_type' => 'national',
        'region_id' => null,
        'is_active' => true,
    ]);

    $user->workUnits()->attach($workUnit->id, ['assignment_type' => 'primary', 'is_active' => true]);

    expect($scope->user_id)->toBe($user->id)
        ->and($user->scopes()->count())->toBe(1)
        ->and($user->workUnits()->count())->toBe(1);
});
