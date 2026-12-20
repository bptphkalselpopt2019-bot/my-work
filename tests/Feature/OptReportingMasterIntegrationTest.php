<?php

use App\Models\User;
use App\Support\MasterData\MasterLinks;
use Inertia\Testing\AssertableInertia as Assert;

function optIntegrationAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

test('pelaporan OPT exposes master data links from the shared registry', function () {
    $this->withoutVite();

    $this->actingAs(optIntegrationAdmin())
        ->get(route('opt-report-recap.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('opt-report-recap/create')
            ->where('canManageMaster', true)
            ->where('masterLinks.0.key', 'regions')
            ->where('masterLinks.1.key', 'commodities')
            ->where('masterLinks.2.key', 'opt-targets')
            ->where(
                'masterLinks.1.href',
                route('master-data.resources.index', ['resource' => 'commodities']),
            )
            ->where('masterLinks.1.auditHref', MasterLinks::auditHref('commodities')));
});

test('pendataan OPT exposes master links on list and form pages', function () {
    $this->withoutVite();

    $admin = optIntegrationAdmin();

    foreach ([route('opt-area-recap.index'), route('opt-area-recap.create')] as $url) {
        $this->actingAs($admin)
            ->get($url)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canManageMaster', true)
                ->where('masterLinks.0.key', 'regions')
                ->where('masterLinks.3.key', 'measurement-units'));
    }
});

test('petugas sees reporting forms without master management permission', function () {
    $this->withoutVite();

    $petugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['reporting'],
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($petugas)
        ->get(route('opt-report-recap.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canManageMaster', false)
            ->where('masterLinks.0.key', 'regions'));
});
