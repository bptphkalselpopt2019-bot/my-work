<?php

use App\Models\IsoPersonnel;
use App\Models\User;
use App\Support\MasterData\MasterLinks;
use Inertia\Testing\AssertableInertia as Assert;

function laboratoryIntegrationAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

test('parameter pengujian menautkan master personil, unit kerja, dan satuan', function () {
    $this->withoutVite();

    $this->actingAs(laboratoryIntegrationAdmin())
        ->get(route('iso-17025.test-parameters.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/test-parameters/index')
            ->where('canManageMaster', true)
            ->where('masterLinks.0.key', 'users')
            ->where('masterLinks.1.key', 'work-units')
            ->where('masterLinks.2.key', 'measurement-units')
            ->where('masterLinks.2.auditHref', MasterLinks::auditHref('measurement-units')));
});

test('form parameter pengujian memuat tautan master yang sama', function () {
    $this->withoutVite();

    $this->actingAs(laboratoryIntegrationAdmin())
        ->get(route('iso-17025.test-parameters.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/test-parameters/create')
            ->where('canManageMaster', true)
            ->where('masterLinks.0.key', 'users'));
});

test('permohonan pengujian menautkan master yang dipakai pendaftaran sampel', function () {
    $this->withoutVite();

    foreach ([route('iso-17025.test-requests.index'), route('iso-17025.test-requests.create')] as $url) {
        $this->actingAs(laboratoryIntegrationAdmin())
            ->get($url)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canManageMaster', true)
                ->where('masterLinks.0.key', 'regions')
                ->where('masterLinks.1.key', 'commodities')
                ->where('masterLinks.2.key', 'users')
                ->where('masterLinks.3.key', 'measurement-units'));
    }
});

test('petugas laboratorium melihat tautan tanpa hak kelola master', function () {
    $this->withoutVite();

    $petugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['iso'],
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    IsoPersonnel::query()->create([
        'user_id' => $petugas->id,
        'name' => 'Koordinator Teknis Uji',
        'position' => 'koordinator_teknis',
        'is_active' => true,
    ]);

    $this->actingAs($petugas)
        ->get(route('iso-17025.test-parameters.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canManageMaster', false)
            ->where('masterLinks.2.key', 'measurement-units'));
});
