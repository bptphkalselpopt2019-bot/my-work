<?php

use App\Models\User;
use App\Support\MasterData\MasterLinks;
use Inertia\Testing\AssertableInertia as Assert;

function documentationIntegrationAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

test('dokumentasi kegiatan dan galeri bukti menautkan seluruh master pendukung', function () {
    $this->withoutVite();

    $this->actingAs(documentationIntegrationAdmin())
        ->get(route('activity-documentation.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('activity-documentation/index')
            ->where('canManageMaster', true)
            ->where('masterLinks.0.key', 'regions')
            ->where('masterLinks.1.key', 'commodities')
            ->where('masterLinks.2.key', 'opt-targets')
            ->where('masterLinks.3.key', 'pesticides')
            ->where('masterLinks.4.key', 'users')
            ->where('masterLinks.5.key', 'work-units')
            ->where('masterLinks.3.auditHref', MasterLinks::auditHref('pesticides')));
});

test('petugas dokumentasi melihat tautan master tanpa hak kelola', function () {
    $this->withoutVite();

    $petugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade'],
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($petugas)
        ->get(route('activity-documentation.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canManageMaster', false)
            ->where('masterLinks.0.key', 'regions'));
});
