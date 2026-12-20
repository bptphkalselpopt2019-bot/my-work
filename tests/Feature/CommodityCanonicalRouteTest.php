<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('halaman komoditas hanya tersedia di rute kanonik master data', function () {
    $this->withoutVite();

    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get('/master-data/commodities')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('master/commodities/index'));

    foreach (['/komoditas', '/komoditas/tambah'] as $legacyPath) {
        $this->actingAs($admin)
            ->get($legacyPath)
            ->assertNotFound();
    }
});
