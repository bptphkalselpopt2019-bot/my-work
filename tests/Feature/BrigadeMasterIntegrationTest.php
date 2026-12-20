<?php

use App\Models\User;
use App\Support\MasterData\MasterLinks;
use Inertia\Testing\AssertableInertia as Assert;

function brigadeIntegrationAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

test('rekap brigade menautkan master data yang dipakai laporan', function () {
    $this->withoutVite();

    $this->actingAs(brigadeIntegrationAdmin())
        ->get(route('brigade.reports.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('bridage/reports/summary')
            ->where('canManageMaster', true)
            ->where('masterLinks.0.key', 'regions')
            ->where('masterLinks.1.key', 'pesticides')
            ->where('masterLinks.2.key', 'commodities')
            ->where('masterLinks.3.key', 'measurement-units')
            ->where('masterLinks.1.auditHref', MasterLinks::auditHref('pesticides')));
});

test('inventaris brigade menautkan master wilayah, unit kerja, dan satuan', function () {
    $this->withoutVite();

    $this->actingAs(brigadeIntegrationAdmin())
        ->get(route('brigade.assets.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('bridage/assets/index')
            ->where('canManageMaster', true)
            ->where('masterLinks.0.key', 'regions')
            ->where('masterLinks.1.key', 'work-units')
            ->where('masterLinks.2.key', 'measurement-units'));
});

test('petugas brigade tetap memakai halaman tanpa hak kelola master', function () {
    $this->withoutVite();

    $petugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade'],
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($petugas)
        ->get(route('brigade.assets.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canManageMaster', false)
            ->where('masterLinks.0.key', 'regions'));
});
