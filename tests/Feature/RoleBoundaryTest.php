<?php

use App\Models\User;

function roleBoundaryPetugas(array $modules): User
{
    return User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => $modules,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

test('petugas tidak bisa membuka rute role:admin meski modulnya cocok', function () {
    $petugas = roleBoundaryPetugas([
        'iso',
        'master_data',
        'brigade',
        'reporting',
    ]);

    foreach ([
        route('regions.index'),
        route('master-database.index'),
        route('stock.index'),
        route('verification.index'),
        route('audit.index'),
        route('reports.index'),
    ] as $url) {
        $this->actingAs($petugas)
            ->get($url)
            ->assertForbidden();
    }
});

test('super admin tetap bisa membuka rute role:admin', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('master-database.index'))
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('regions.index'))
        ->assertOk();
});
