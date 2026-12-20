<?php

use App\Models\AuditLog;
use App\Models\Region;
use App\Models\Role;
use App\Models\User;
use App\Models\UserScope;
use App\Models\WorkUnit;
use App\Support\Authorization\RoleCatalog;
use Database\Seeders\AuthorizationSeeder;
use Inertia\Testing\AssertableInertia as Assert;

function step4Admin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

function step4Petugas(): User
{
    return User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade', 'reporting'],
        'can_verify_reports' => false,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

/**
 * @return array<string, mixed>
 */
function step4UpdatePayload(User $user, array $overrides = []): array
{
    return array_merge([
        'name' => $user->name,
        'email' => $user->email,
        'password' => '',
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade', 'reporting'],
        'is_active' => true,
        'can_verify_reports' => false,
    ], $overrides);
}

function step4Kabupaten(): Region
{
    return Region::query()->create([
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Step4 Test Regency',
        'is_active' => true,
    ]);
}

function step4WorkUnit(): WorkUnit
{
    return WorkUnit::query()->create([
        'name' => 'Step4 Test Unit',
        'code' => 'S4-UNIT',
        'is_active' => true,
    ]);
}

test('user edit page exposes additive authorization options', function () {
    $this->withoutVite();
    $this->seed(AuthorizationSeeder::class);
    $admin = step4Admin();
    $petugas = step4Petugas();
    $region = step4Kabupaten();
    $workUnit = step4WorkUnit();
    $verifierRole = Role::query()->where('slug', RoleCatalog::VERIFIKATOR)->firstOrFail();

    $petugas->rbacRoles()->attach($verifierRole->id, [
        'assigned_by' => $admin->id,
        'assigned_at' => now(),
        'is_primary' => false,
        'notes' => 'Assigned from user management UI (additive)',
    ]);
    UserScope::query()->create([
        'user_id' => $petugas->id,
        'scope_type' => 'kabupaten',
        'region_id' => $region->id,
        'include_descendants' => true,
        'is_primary' => false,
        'is_active' => true,
    ]);
    $petugas->workUnits()->attach($workUnit->id, [
        'assignment_type' => 'additional',
        'is_active' => true,
        'assigned_by' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get(route('users.edit', $petugas))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('master/users/edit')
            ->where('rbac.ready', true)
            ->has('rbac.roles', 9)
            ->has('rbac.assigned_role_ids', 1)
            ->has('rbac.legacy_role_ids', 2)
            ->has('rbac.scopes', 1)
            ->has('rbac.work_units', 1)
            ->has('rbac.regions', 1));
});

test('role scope and work unit assignments are persisted with audit events while legacy access remains authoritative', function () {
    $this->seed(AuthorizationSeeder::class);
    $admin = step4Admin();
    $petugas = step4Petugas();
    $region = step4Kabupaten();
    $workUnit = step4WorkUnit();
    $verifierRole = Role::query()->where('slug', RoleCatalog::VERIFIKATOR)->firstOrFail();
    $petugasRole = Role::query()->where('slug', User::ROLE_PETUGAS)->firstOrFail();
    $brigadeRole = Role::query()->where('slug', RoleCatalog::PETUGAS_BRIGADE)->firstOrFail();

    expect(config('authorization.rbac_enforce'))->toBeFalse()
        ->and(config('authorization.sbac_enforce'))->toBeFalse();

    $this->actingAs($admin)
        ->from(route('users.edit', $petugas))
        ->put(route('users.update', $petugas), step4UpdatePayload($petugas, [
            'rbac_role_ids' => [$verifierRole->id],
            'rbac_scope' => [
                'scope_type' => 'kabupaten',
                'region_id' => $region->id,
                'include_descendants' => true,
            ],
            'rbac_work_unit_ids' => [$workUnit->id],
        ]))
        ->assertRedirect(route('users.index'));

    $roleIds = $petugas->rbacRoles()->pluck('roles.id')->map(fn ($id) => (int) $id)->sort()->values()->all();
    $expectedRoleIds = collect([$petugasRole->id, $brigadeRole->id, $verifierRole->id])
        ->map(fn ($id) => (int) $id)
        ->sort()
        ->values()
        ->all();

    expect($roleIds)->toBe($expectedRoleIds)
        ->and($petugas->fresh()->role)->toBe(User::ROLE_PETUGAS)
        ->and($petugas->fresh()->access_modules)->toBe(['brigade', 'reporting'])
        ->and($petugas->fresh()->can_verify_reports)->toBeFalse()
        ->and($petugas->workUnits()->pluck('work_units.id')->all())->toBe([$workUnit->id]);

    $scope = UserScope::query()->where('user_id', $petugas->id)->firstOrFail();
    expect($scope->scope_type)->toBe('kabupaten')
        ->and($scope->region_id)->toBe($region->id)
        ->and($scope->include_descendants)->toBeTrue()
        ->and($scope->work_unit_id)->toBeNull();

    $events = AuditLog::query()
        ->whereIn('event', [
            'user.updated',
            'authorization.role.synced',
            'authorization.role.assigned',
            'authorization.scope.assigned',
            'authorization.work_unit.assigned',
        ])
        ->pluck('event')
        ->all();

    foreach ([
        'user.updated',
        'authorization.role.synced',
        'authorization.role.assigned',
        'authorization.scope.assigned',
        'authorization.work_unit.assigned',
    ] as $event) {
        expect($events)->toContain($event);
    }

    $roleLog = AuditLog::query()->where('event', 'authorization.role.assigned')->firstOrFail();
    expect($roleLog->target_type)->toBe(User::class)
        ->and($roleLog->new_values['manual_role_ids'])->toBe([(int) $verifierRole->id]);

    $scopeLog = AuditLog::query()->where('event', 'authorization.scope.assigned')->firstOrFail();
    expect($scopeLog->new_values['scope_type'])->toBe('kabupaten')
        ->and($scopeLog->new_values['region_id'])->toBe($region->id);

    $workUnitLog = AuditLog::query()->where('event', 'authorization.work_unit.assigned')->firstOrFail();
    expect($workUnitLog->new_values['work_unit_ids'])->toBe([$workUnit->id]);

    $this->actingAs($admin)
        ->put(route('users.update', $petugas), step4UpdatePayload($petugas, [
            'rbac_role_ids' => [],
        ]))
        ->assertRedirect(route('users.index'));

    $roleIdsAfterRemoval = $petugas->rbacRoles()->pluck('roles.id')->map(fn ($id) => (int) $id)->sort()->values()->all();
    expect($roleIdsAfterRemoval)->not->toContain((int) $verifierRole->id)
        ->and($roleIdsAfterRemoval)->toContain((int) $petugasRole->id)
        ->and($roleIdsAfterRemoval)->toContain((int) $brigadeRole->id);
});

test('invalid explicit authorization assignments are rejected without changing access', function () {
    $this->seed(AuthorizationSeeder::class);
    $admin = step4Admin();
    $petugas = step4Petugas();
    $region = step4Kabupaten();
    $workUnit = step4WorkUnit();

    $baselineUser = $petugas->fresh();
    $baselineScopes = UserScope::query()->where('user_id', $petugas->id)->count();
    $baselineAssignments = $petugas->workUnits()->count();

    $this->actingAs($admin)
        ->from(route('users.edit', $petugas))
        ->put(route('users.update', $petugas), step4UpdatePayload($petugas, [
            'rbac_role_ids' => [999999],
            'rbac_scope' => [
                'scope_type' => 'provinsi',
                'region_id' => $region->id,
            ],
            'rbac_work_unit_ids' => [$workUnit->id],
        ]))
        ->assertRedirect(route('users.edit', $petugas))
        ->assertSessionHasErrors([
            'rbac_role_ids.0',
            'rbac_scope.region_id',
        ]);

    expect($petugas->fresh()->role)->toBe($baselineUser->role)
        ->and($petugas->fresh()->access_modules)->toBe($baselineUser->access_modules)
        ->and(UserScope::query()->where('user_id', $petugas->id)->count())->toBe($baselineScopes)
        ->and($petugas->workUnits()->count())->toBe($baselineAssignments);
});

test('work unit scope requires an active work unit and national scope ignores region input', function () {
    $this->seed(AuthorizationSeeder::class);
    $admin = step4Admin();
    $petugas = step4Petugas();
    $region = step4Kabupaten();

    $this->actingAs($admin)
        ->from(route('users.edit', $petugas))
        ->put(route('users.update', $petugas), step4UpdatePayload($petugas, [
            'rbac_scope' => [
                'scope_type' => 'work_unit',
                'work_unit_id' => '',
            ],
        ]))
        ->assertRedirect(route('users.edit', $petugas))
        ->assertSessionHasErrors('rbac_scope.work_unit_id');

    expect(UserScope::query()->where('user_id', $petugas->id)->exists())->toBeFalse();

    $this->actingAs($admin)
        ->put(route('users.update', $petugas), step4UpdatePayload($petugas, [
            'rbac_scope' => [
                'scope_type' => 'national',
                'region_id' => $region->id,
            ],
        ]))
        ->assertRedirect(route('users.index'));

    $scope = UserScope::query()->where('user_id', $petugas->id)->firstOrFail();
    expect($scope->scope_type)->toBe('national')
        ->and($scope->region_id)->toBeNull()
        ->and($scope->work_unit_id)->toBeNull();
});
