<?php

use App\Models\AuditLog;
use App\Models\PesticideCategory;
use App\Models\User;

function historyAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

test('per-record history is scoped to the record, filterable, and paginated server-side', function () {
    $admin = historyAdmin();
    $other = historyAdmin();
    $category = PesticideCategory::create(['code' => 'INS', 'name' => 'Insektisida', 'is_active' => true]);
    $otherCategory = PesticideCategory::create(['code' => 'FUN', 'name' => 'Fungisida', 'is_active' => true]);

    for ($i = 1; $i <= 12; $i++) {
        AuditLog::create([
            'user_id' => $i === 1 ? $other->id : $admin->id,
            'action' => $i <= 6 ? 'master_data.pesticide_category.updated' : 'master_data.pesticide_category.status_updated',
            'description' => 'Perubahan ke-'.$i,
            'model_type' => PesticideCategory::class,
            'model_id' => $category->id,
            'old_values' => ['name' => 'Lama'],
            'new_values' => ['name' => 'Baru'],
            'created_at' => now()->subDays(12 - $i),
        ]);
    }

    AuditLog::create([
        'user_id' => $admin->id,
        'action' => 'master_data.pesticide_category.updated',
        'description' => 'Record lain',
        'model_type' => PesticideCategory::class,
        'model_id' => $otherCategory->id,
    ]);

    $this->actingAs($admin)
        ->getJson(route('master-data.api.history', [
            'resource' => 'pesticide-categories',
            'record' => $category->id,
        ]).'?per_page=5&page=2')
        ->assertOk()
        ->assertJsonPath('total', 12)
        ->assertJsonPath('per_page', 5)
        ->assertJsonPath('current_page', 2)
        ->assertJsonPath('last_page', 3)
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('data.0.description', 'Perubahan ke-7')
        ->assertJsonPath('data.0.actor', $admin->name)
        ->assertJsonPath('data.0.old_values.name', 'Lama');

    $this->actingAs($admin)
        ->getJson(route('master-data.api.history', [
            'resource' => 'pesticide-categories',
            'record' => $category->id,
        ]).'?action=master_data.pesticide_category.updated&user_id='.$admin->id)
        ->assertOk()
        ->assertJsonPath('total', 5)
        ->assertJsonPath('filters.action', 'master_data.pesticide_category.updated')
        ->assertJsonPath('filters.user_id', $admin->id);

    $this->actingAs($admin)
        ->getJson(route('master-data.api.history', [
            'resource' => 'pesticide-categories',
            'record' => $category->id,
        ]).'?from='.now()->subDays(2)->toDateString().'&to='.now()->toDateString())
        ->assertOk()
        ->assertJsonPath('total', 3);

    $this->actingAs($admin)
        ->getJson(route('master-data.api.history', [
            'resource' => 'pesticide-categories',
            'record' => $category->id,
        ]).'?per_page=999')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');
});

test('history writes performed through the API are visible on the same record', function () {
    $admin = historyAdmin();

    $created = $this->actingAs($admin)->postJson(
        route('master-data.api.store', ['resource' => 'active-ingredients']),
        ['name' => 'Deltamethrin', 'chemical_group' => 'Piretroid', 'is_active' => true],
    )->assertCreated();

    $record = (int) $created->json('ingredient.id');

    $this->actingAs($admin)->patchJson(
        route('master-data.api.status', ['resource' => 'active-ingredients', 'record' => $record]),
        ['is_active' => false],
    )->assertOk();

    $this->actingAs($admin)
        ->getJson(route('master-data.api.history', [
            'resource' => 'active-ingredients',
            'record' => $record,
        ]))
        ->assertOk()
        ->assertJsonPath('total', 2)
        ->assertJsonPath('data.0.action', 'master_data.active_ingredient.status_updated')
        ->assertJsonPath('data.1.action', 'master_data.active_ingredient.created');
});

test('global activity log accepts record-level filters for compatibility links', function () {
    $this->withoutVite();
    $admin = historyAdmin();
    $category = PesticideCategory::create(['code' => 'INS', 'name' => 'Insektisida', 'is_active' => true]);

    AuditLog::create([
        'user_id' => $admin->id,
        'action' => 'master_data.pesticide_category.created',
        'description' => 'Dibuat',
        'model_type' => PesticideCategory::class,
        'model_id' => $category->id,
    ]);
    AuditLog::create([
        'user_id' => $admin->id,
        'action' => 'master_data.region.created',
        'description' => 'Wilayah',
        'model_type' => \App\Models\Region::class,
        'model_id' => 99,
    ]);

    $this->actingAs($admin)
        ->get(route('audit.index', [
            'model_type' => PesticideCategory::class,
            'model_id' => $category->id,
            'action' => 'master_data.',
            'user_id' => $admin->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
            ->component('audit/index')
            ->where('logs.total', 1)
            ->where('logs.data.0.description', 'Dibuat')
            ->where('filters.model_type', PesticideCategory::class)
            ->where('filters.model_id', $category->id));
});

test('per-record history remains admin only', function () {
    $admin = historyAdmin();
    $category = PesticideCategory::create(['code' => 'INS', 'name' => 'Insektisida', 'is_active' => true]);

    AuditLog::create([
        'user_id' => $admin->id,
        'action' => 'master_data.pesticide_category.created',
        'description' => 'Dibuat',
        'model_type' => PesticideCategory::class,
        'model_id' => $category->id,
    ]);

    $petugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['master_data'],
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($petugas)
        ->getJson(route('master-data.api.history', [
            'resource' => 'pesticide-categories',
            'record' => $category->id,
        ]))
        ->assertForbidden();
});
