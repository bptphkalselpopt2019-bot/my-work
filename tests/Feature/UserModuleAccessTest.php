<?php

use App\Models\IsoPersonnel;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function moduleAccessAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

function moduleAccessPetugas(array $modules): User
{
    return User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => $modules,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

test('super admin can access every assignable module without explicit grants', function () {
    $admin = moduleAccessAdmin();

    foreach (array_keys(User::ACCESS_MODULES) as $module) {
        expect($admin->canAccessModule($module))->toBeTrue();
    }

    expect(array_keys(User::ACCESS_MODULES))->not->toContain('master_data')
        ->and($admin->canAccessModule('master_data'))->toBeFalse()
        ->and($admin->access_modules)->toBeNull();
});

test('petugas can open assigned module groups but never admin-only routes', function () {
    $user = moduleAccessPetugas(['iso']);
    IsoPersonnel::query()->create([
        'user_id' => $user->id,
        'name' => $user->name,
        'position' => 'analis',
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->get(route('regions.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('iso-17025.test-requests.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('stock.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('requests.index'))
        ->assertForbidden();
});

test('petugas dengan akses ISO saja diarahkan ke permohonan pengujian', function () {
    $user = moduleAccessPetugas(['iso']);
    IsoPersonnel::query()->create([
        'user_id' => $user->id,
        'name' => $user->name,
        'position' => 'pelayanan_konsumen',
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('iso-17025.test-requests.index'));

    $this->actingAs($user)
        ->get(route('iso-17025.test-requests.index'))
        ->assertOk();
});

test('petugas dengan akses brigade tetap diarahkan ke permohonan brigade', function () {
    $user = moduleAccessPetugas(['brigade']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('requests.index'));
});

test('petugas dengan akses reporting diarahkan ke rekapitulasi OPT', function () {
    $user = moduleAccessPetugas(['reporting']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('opt-report-recap.index'));
});

test('petugas ISO tanpa jabatan aktif tidak diarahkan ke halaman ISO', function () {
    $user = moduleAccessPetugas(['iso']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertForbidden();
});

test('account registration stores multiple selectable module grants', function () {
    $admin = moduleAccessAdmin();

    $this->actingAs($admin)
        ->post(route('users.store'), [
            'name' => 'Petugas Lintas Grup',
            'email' => 'lintas-grup@example.test',
            'password' => 'password123',
            'role' => 'petugas',
            'access_modules' => ['iso', 'reporting'],
            'is_active' => true,
        ])
        ->assertRedirect();

    expect(User::query()->where('email', 'lintas-grup@example.test')->firstOrFail()->access_modules)
        ->toBe(['iso', 'reporting']);
});

test('account registration rejects master_data as an assignable module grant', function () {
    $admin = moduleAccessAdmin();

    $this->actingAs($admin)
        ->from(route('users.create'))
        ->post(route('users.store'), [
            'name' => 'Petugas Master Data',
            'email' => 'master-grant@example.test',
            'password' => 'password123',
            'role' => 'petugas',
            'access_modules' => ['master_data'],
            'is_active' => true,
        ])
        ->assertRedirect(route('users.create'))
        ->assertSessionHasErrors('access_modules.0');

    expect(User::query()->where('email', 'master-grant@example.test')->exists())->toBeFalse();
});

test('editing a petugas account updates its selected module grants', function () {
    $admin = moduleAccessAdmin();
    $user = moduleAccessPetugas(['brigade']);

    $this->actingAs($admin)
        ->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'password' => '',
            'role' => User::ROLE_PETUGAS,
            'access_modules' => ['iso', 'reporting'],
            'is_active' => true,
        ])
        ->assertRedirect();

    expect($user->fresh()->access_modules)
        ->toBe(['iso', 'reporting']);
});

test('editing a petugas account rejects master_data as an assignable module grant', function () {
    $admin = moduleAccessAdmin();
    $user = moduleAccessPetugas(['brigade']);

    $this->actingAs($admin)
        ->from(route('users.edit', $user))
        ->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'password' => '',
            'role' => User::ROLE_PETUGAS,
            'access_modules' => ['brigade', 'master_data'],
            'is_active' => true,
        ])
        ->assertRedirect(route('users.edit', $user))
        ->assertSessionHasErrors('access_modules.1');

    expect($user->fresh()->access_modules)->toBe(['brigade']);
});

test('super admins can assign report verification only to reporting users', function () {
    $admin = moduleAccessAdmin();

    $this->actingAs($admin)
        ->from(route('users.create'))
        ->post(route('users.store'), [
            'name' => 'Pemeriksa Pelaporan',
            'email' => 'pemeriksa@example.test',
            'password' => 'password123',
            'role' => User::ROLE_PETUGAS,
            'access_modules' => ['reporting'],
            'can_verify_reports' => true,
            'is_active' => true,
        ])
        ->assertRedirect(route('users.index'));

    $verifier = User::query()->where('email', 'pemeriksa@example.test')->firstOrFail();
    expect($verifier->can_verify_reports)->toBeTrue()
        ->and($verifier->canVerifyReports())->toBeTrue();

    $this->actingAs($admin)
        ->from(route('users.create'))
        ->post(route('users.store'), [
            'name' => 'Akun Tanpa Pelaporan',
            'email' => 'tanpa-pelaporan@example.test',
            'password' => 'password123',
            'role' => User::ROLE_PETUGAS,
            'access_modules' => ['brigade'],
            'can_verify_reports' => true,
            'is_active' => true,
        ])
        ->assertRedirect(route('users.create'))
        ->assertSessionHasErrors('can_verify_reports');

    expect(User::query()->where('email', 'tanpa-pelaporan@example.test')->exists())->toBeFalse();
});

test('user registration and editing are available as standalone pages without master_data option', function () {
    $admin = moduleAccessAdmin();
    $petugas = moduleAccessPetugas(['iso']);

    $this->actingAs($admin)
        ->get(route('users.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('master/users/create')
            ->where('accessModules.iso', User::ACCESS_MODULES['iso'])
            ->missing('accessModules.master_data'));

    $this->actingAs($admin)
        ->get(route('users.edit', $petugas))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('master/users/edit')
            ->where('user.id', $petugas->id)
            ->where('user.access_modules', ['iso'])
            ->missing('accessModules.master_data'));
});

test('stale master_data grant is hidden from shared module props', function () {
    $user = moduleAccessPetugas(['brigade', 'master_data']);

    expect($user->canAccessModule('master_data'))->toBeFalse()
        ->and($user->access_modules)->toBe(['brigade']);

    $this->actingAs($user)
        ->get(route('requests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.modules', ['brigade']));
});

test('iso personnel management links super admins to the linked account access form', function () {
    $admin = moduleAccessAdmin();
    $petugas = moduleAccessPetugas(['iso']);
    $personnel = IsoPersonnel::query()->create([
        'user_id' => $petugas->id,
        'name' => $petugas->name,
        'position' => 'analis',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('iso-17025.personnel.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canManageAccounts', true)
            ->where('personnel.data.0.user_id', $petugas->id));

    $this->actingAs($admin)
        ->get(route('iso-17025.personnel.show', $personnel))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canManageAccounts', true)
            ->where('personnel.user_id', $petugas->id));
});

test('iso personnel setup uses an existing account as the single personnel identity', function () {
    $admin = moduleAccessAdmin();
    $account = moduleAccessPetugas(['iso']);
    $account->update([
        'name' => 'Personil Terdaftar',
        'nip' => '1987001',
        'phone' => '08123456789',
    ]);

    $this->actingAs($admin)
        ->post(route('iso-17025.personnel.store'), [
            'user_id' => $account->id,
            'position' => 'analis',
            'responsibilities' => 'Pengujian laboratorium',
        ])
        ->assertRedirect();

    $personnel = IsoPersonnel::query()->firstOrFail();
    expect($personnel->user_id)->toBe($account->id)
        ->and($personnel->name)->toBe($account->name)
        ->and($personnel->employee_number)->toBe($account->nip)
        ->and($personnel->email)->toBe($account->email);

    $this->actingAs($admin)
        ->patch(route('iso-17025.personnel.update', $personnel), [
            'user_id' => $account->id,
            'position' => 'analis',
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('iso-17025.personnel.store'), [
            'user_id' => $account->id,
            'position' => 'quality_control',
        ])
        ->assertSessionHasErrors('user_id');

    $duplicateAccount = moduleAccessPetugas(['iso']);
    $duplicateAccount->update(['nip' => $account->nip]);

    $this->actingAs($admin)
        ->post(route('iso-17025.personnel.store'), [
            'user_id' => $duplicateAccount->id,
            'position' => 'koordinator_teknis',
        ])
        ->assertSessionHasErrors('user_id');

    expect(IsoPersonnel::query()->count())->toBe(1);
});
