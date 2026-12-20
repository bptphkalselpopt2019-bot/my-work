<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function resourcePageAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

test('halaman resource master data tersedia untuk admin dan memuat prop resource', function () {
    $this->withoutVite();

    $this->actingAs(resourcePageAdmin())
        ->get(route('master-data.resources.index', 'regions'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('master-data/resources/index')
            ->where('resource', 'regions')
            ->where('resourceLabel', 'Wilayah')
            ->where('auditHref', route('audit.index', [
                'search' => 'master_data.',
                'model_type' => \App\Models\Region::class,
            ])));
});

test('stale master_data grant tetap tidak membuka halaman resource master data untuk petugas', function () {
    $petugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['master_data'],
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    expect($petugas->canAccessModule('master_data'))->toBeFalse()
        ->and($petugas->access_modules)->toBe([]);

    $this->actingAs($petugas)
        ->get(route('master-data.resources.index', 'pesticide-categories'))
        ->assertForbidden();
});

test('resource di luar API 9.8B tidak memiliki halaman', function () {
    $this->withoutVite();

    $this->actingAs(resourcePageAdmin())
        ->get('/master-data/unit-kerja')
        ->assertNotFound();
});
