<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('administrators can visit the dashboard', function () {
    $user = User::factory()->create([
        'role' => User::ROLE_ADMIN,
    ]);
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('users with brigade access can visit the brigade dashboard', function () {
    $user = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade'],
        'is_active' => true,
    ]);
    $this->actingAs($user);

    $response = $this->get(route('dashboard.brigade'));
    $response->assertOk();
});

test('users without brigade access cannot visit the brigade dashboard', function () {
    $user = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['reporting'],
        'is_active' => true,
    ]);
    $this->actingAs($user);

    $response = $this->get(route('dashboard.brigade'));
    $response->assertForbidden();
});
