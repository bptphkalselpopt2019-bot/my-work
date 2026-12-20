<?php

use App\Models\User;
use App\Support\MasterData\MasterLinks;
use Inertia\Testing\AssertableInertia as Assert;

function iso17025IntegrationAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

test('personil ISO menautkan master pegawai dan unit kerja', function () {
    $this->withoutVite();

    $this->actingAs(iso17025IntegrationAdmin())
        ->get(route('iso-17025.personnel.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/personnel/index')
            ->where('canManageMaster', true)
            ->where('masterLinks.0.key', 'users')
            ->where('masterLinks.1.key', 'work-units')
            ->where('masterLinks.0.auditHref', MasterLinks::auditHref('users')));
});

test('peralatan ISO menautkan master satuan pengukuran', function () {
    $this->withoutVite();

    $this->actingAs(iso17025IntegrationAdmin())
        ->get(route('iso-17025.equipment.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/equipment/index')
            ->where('canManageMaster', true)
            ->where('masterLinks.0.key', 'users')
            ->where('masterLinks.1.key', 'work-units')
            ->where('masterLinks.2.key', 'measurement-units'));
});

test('audit internal ISO menautkan master pegawai dan unit kerja', function () {
    $this->withoutVite();

    $this->actingAs(iso17025IntegrationAdmin())
        ->get(route('iso-17025.internal-audits.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/internal-audits/index')
            ->where('canManageMaster', true)
            ->where('masterLinks.0.key', 'users')
            ->where('masterLinks.1.key', 'work-units'));
});
