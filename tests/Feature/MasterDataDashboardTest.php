<?php

use App\Models\AuditLog;
use App\Models\Commodity;
use App\Models\PesticideCategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('dashboard master data menampilkan statistik aktif nonaktif kategori data baru dan aktivitas dari backend', function () {
    $this->withoutVite();

    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    PesticideCategory::create(['code' => 'INS', 'name' => 'Insektisida', 'is_active' => true]);
    PesticideCategory::create(['code' => 'FUN', 'name' => 'Fungisida', 'is_active' => false]);
    Commodity::create(['code' => 'PAD', 'name' => 'Padi', 'is_active' => true]);

    AuditLog::create([
        'user_id' => $admin->id,
        'action' => 'master_data.pesticide_category.created',
        'description' => 'Menambahkan golongan pestisida Insektisida',
        'model_type' => PesticideCategory::class,
        'model_id' => 1,
    ]);

    $this->actingAs($admin)
        ->get(route('master-database.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('master/index')
            // Includes the canonical M2 measurement unit added by 9.8E.4.
            ->where('masterStats.summary.total', 5)
            ->where('masterStats.summary.active', 4)
            ->where('masterStats.summary.inactive', 1)
            ->where('masterStats.summary.categories', 2)
            ->where('masterStats.summary.new', 5)
            ->where('masterStats.resources.0.key', 'commodities')
            ->where('masterStats.resources.0.total', 1)
            ->where('masterStats.recentActivity.0.actor', $admin->name)
            ->where('masterStats.recentActivity.0.action', 'master_data.pesticide_category.created'));
});

test('dashboard master data tetap dapat dibuka tanpa aktivitas audit', function () {
    $this->withoutVite();

    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('master-database.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('master/index')
            ->where('masterStats.summary.total', 2)
            ->where('masterStats.recentActivity', []));
});
