<?php

use App\Models\AuditLog;
use App\Models\Commodity;
use App\Models\Pesticide;
use App\Models\PesticideBatch;
use App\Models\PesticideCategory;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function parityAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

/** @return array<string, string> */
function parityRoute(string $resource, ?int $record = null): array
{
    return $record === null
        ? ['resource' => $resource]
        : ['resource' => $resource, 'record' => $record];
}

test('admin can list and filter every parity resource through the shared JSON API', function () {
    $admin = parityAdmin();

    $category = PesticideCategory::create(['code' => 'INS', 'name' => 'Insektisida', 'is_active' => true]);
    Pesticide::create([
        'code' => 'PST-1',
        'trade_name' => 'Produk Uji',
        'active_ingredient' => 'Deltamethrin',
        'category_id' => $category->id,
        'inventory_type' => 'pestisida',
        'unit' => 'Liter',
        'min_stock' => 0,
        'is_active' => true,
    ]);
    Commodity::create(['code' => 'PADI', 'name' => 'Padi', 'group_name' => 'Pangan', 'is_active' => true]);
    Commodity::create(['code' => 'CABE', 'name' => 'Cabai', 'group_name' => 'Hortikultura', 'is_active' => true]);
    \App\Models\OptTarget::create(['code' => 'WRP', 'name' => 'Wereng', 'type' => 'Hama', 'is_active' => true]);
    \App\Models\OptTarget::create(['code' => 'BLS', 'name' => 'Blas', 'type' => 'Penyakit', 'is_active' => true]);
    User::factory()->create([
        'name' => 'Petugas Lapang',
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['reporting'],
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->getJson(route('master-data.api.index', parityRoute('commodities')).'?group_name=Pangan')
        ->assertOk()
        ->assertJsonCount(1, 'commodities')
        ->assertJsonPath('commodities.0.code', 'PADI');

    $this->actingAs($admin)
        ->getJson(route('master-data.api.index', parityRoute('opt-targets')).'?type=Hama')
        ->assertOk()
        ->assertJsonCount(1, 'targets')
        ->assertJsonPath('targets.0.name', 'Wereng');

    $this->actingAs($admin)
        ->getJson(route('master-data.api.index', parityRoute('users')).'?role=petugas')
        ->assertOk()
        ->assertJsonCount(1, 'users')
        ->assertJsonPath('users.0.name', 'Petugas Lapang');

    $this->actingAs($admin)
        ->getJson(route('master-data.api.index', parityRoute('pesticides')).'?search=PST-1')
        ->assertOk()
        ->assertJsonCount(1, 'pesticides')
        ->assertJsonPath('pesticides.0.trade_name', 'Produk Uji');
});

test('user master mirrors legacy validation, hashing, access modules, and audit', function () {
    $admin = parityAdmin();

    $created = $this->actingAs($admin)->postJson(
        route('master-data.api.store', parityRoute('users')),
        [
            'name' => 'Petugas Uji',
            'email' => 'uji@example.test',
            'password' => 'rahasia123',
            'role' => User::ROLE_PETUGAS,
            'access_modules' => ['reporting', 'brigade'],
            'can_verify_reports' => true,
            'is_active' => true,
        ],
    );
    $created->assertCreated()->assertJsonPath('user.role', User::ROLE_PETUGAS);

    $user = User::where('email', 'uji@example.test')->firstOrFail();
    expect(Hash::check('rahasia123', $user->password))->toBeTrue()
        ->and($user->can_verify_reports)->toBeTrue()
        ->and($user->access_modules)->toBe(['reporting', 'brigade'])
        ->and($user->email_verified_at)->not->toBeNull();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'master_data.user.created',
        'user_id' => $admin->id,
        'model_type' => User::class,
        'model_id' => $user->id,
    ]);

    $this->actingAs($admin)->postJson(
        route('master-data.api.store', parityRoute('users')),
        [
            'name' => 'Duplikat',
            'email' => 'uji@example.test',
            'password' => 'rahasia123',
            'role' => User::ROLE_PETUGAS,
            'access_modules' => ['reporting'],
        ],
    )->assertUnprocessable()->assertJsonValidationErrors('email');

    $this->actingAs($admin)->postJson(
        route('master-data.api.store', parityRoute('users')),
        [
            'name' => 'Pemeriksa Tanpa Akses',
            'email' => 'invalid@example.test',
            'password' => 'rahasia123',
            'role' => User::ROLE_PETUGAS,
            'access_modules' => ['brigade'],
            'can_verify_reports' => true,
        ],
    )->assertUnprocessable()->assertJsonValidationErrors('can_verify_reports');

    $this->actingAs($admin)->putJson(
        route('master-data.api.update', parityRoute('users', $user->id)),
        [
            'name' => 'Petugas Uji',
            'email' => 'uji@example.test',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ],
    )->assertOk()->assertJsonPath('user.access_modules', null);

    expect(User::findOrFail($user->id)->access_modules)->toBeNull();

    $this->actingAs($admin)->patchJson(
        route('master-data.api.status', parityRoute('users', $admin->id)),
        ['is_active' => false],
    )->assertStatus(409)->assertJsonPath('message', 'Akun sendiri tidak dapat dinonaktifkan.');
});

test('commodity and opt target masters keep unique codes, enum values, and relations', function () {
    $admin = parityAdmin();

    $commodity = $this->actingAs($admin)->postJson(
        route('master-data.api.store', parityRoute('commodities')),
        [
            'code' => ' padi ',
            'name' => 'Padi',
            'group_name' => 'Pangan',
            'population_per_ha' => 100,
            'is_active' => true,
        ],
    );
    $commodity->assertCreated()->assertJsonPath('commodity.code', 'PADI');

    $this->actingAs($admin)->postJson(
        route('master-data.api.store', parityRoute('commodities')),
        ['code' => 'PADI', 'name' => 'Padi Lain', 'group_name' => 'Pangan'],
    )->assertUnprocessable()->assertJsonValidationErrors('code');

    $this->actingAs($admin)->postJson(
        route('master-data.api.store', parityRoute('commodities')),
        ['code' => 'XXX', 'name' => 'Unknown', 'group_name' => 'Pangan X'],
    )->assertUnprocessable()->assertJsonValidationErrors('group_name');

    $target = $this->actingAs($admin)->postJson(
        route('master-data.api.store', parityRoute('opt-targets')),
        [
            'code' => 'wrp',
            'name' => 'Wereng',
            'type' => 'Hama',
            'commodity_ids' => [Commodity::where('code', 'PADI')->firstOrFail()->id],
            'is_active' => true,
        ],
    );
    $target->assertCreated()->assertJsonPath('target.code', 'WRP');

    $targetModel = \App\Models\OptTarget::where('code', 'WRP')->firstOrFail();
    expect($targetModel->commodityLinks()->count())->toBe(1)
        ->and($targetModel->commodities)->toBe('Padi');

    $this->actingAs($admin)->putJson(
        route('master-data.api.update', parityRoute('opt-targets', $targetModel->id)),
        [
            'code' => 'WRP',
            'name' => 'Wereng',
            'type' => 'Hama',
            'commodity_ids' => [],
            'is_active' => true,
        ],
    )->assertOk();

    expect($targetModel->refresh()->commodityLinks()->count())->toBe(0);

    $this->actingAs($admin)->postJson(
        route('master-data.api.store', parityRoute('opt-targets')),
        ['name' => 'Hama', 'type' => 'Hama', 'commodity_ids' => [99999]],
    )->assertUnprocessable()->assertJsonValidationErrors('commodity_ids.0');
});

test('pesticide master mirrors legacy required fields and blocks deletion of used products', function () {
    $admin = parityAdmin();
    $category = PesticideCategory::create(['code' => 'INS', 'name' => 'Insektisida', 'is_active' => true]);

    $this->actingAs($admin)->postJson(
        route('master-data.api.store', parityRoute('pesticides')),
        [
            'code' => 'PST-1',
            'trade_name' => 'Produk Uji',
            'category_id' => $category->id,
            'inventory_type' => 'pestisida',
            'unit' => 'Liter',
        ],
    )->assertUnprocessable()->assertJsonValidationErrors('active_ingredient');

    $created = $this->actingAs($admin)->postJson(
        route('master-data.api.store', parityRoute('pesticides')),
        [
            'code' => 'PST-1',
            'trade_name' => 'Produk Uji',
            'active_ingredient' => 'Deltamethrin',
            'concentration' => '25 g/L',
            'category_id' => $category->id,
            'inventory_type' => 'pestisida',
            'unit' => 'Liter',
            'is_active' => true,
        ],
    );
    $created->assertCreated()->assertJsonPath('pesticide.registration_status', 'belum_diverifikasi');

    $pesticide = Pesticide::where('code', 'PST-1')->firstOrFail();

    $nonPesticide = $this->actingAs($admin)->postJson(
        route('master-data.api.store', parityRoute('pesticides')),
        [
            'code' => 'APH-1',
            'trade_name' => 'Agens Hayati',
            'category_id' => $category->id,
            'inventory_type' => 'aph',
            'unit' => 'Liter',
        ],
    );
    $nonPesticide->assertCreated()->assertJsonPath('pesticide.active_ingredient', '');

    PesticideBatch::create([
        'pesticide_id' => $pesticide->id,
        'batch_number' => 'BATCH-1',
        'expiry_date' => now()->addYear()->toDateString(),
        'quantity' => 10,
        'unit' => 'Liter',
    ]);

    // The API-created rows also carry audit-target blockers; remove them so
    // this case isolates the batch and non-usage guards.
    AuditLog::query()
        ->where('model_type', Pesticide::class)
        ->whereIn('model_id', [$pesticide->id, $nonPesticide->json('pesticide.id')])
        ->delete();

    $this->actingAs($admin)->deleteJson(
        route('master-data.api.destroy', parityRoute('pesticides', $pesticide->id)),
    )->assertStatus(409)->assertJsonPath('dependencies.0', 'batch stok');

    expect(Pesticide::find($pesticide->id))->not->toBeNull();

    $this->actingAs($admin)->deleteJson(
        route('master-data.api.destroy', parityRoute('pesticides', $nonPesticide->json('pesticide.id'))),
    )->assertOk();
});

test('parity resources remain admin only and record distinct audit actors', function () {
    $petugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['master_data'],
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    foreach (['users', 'commodities', 'opt-targets', 'pesticides'] as $resource) {
        $this->actingAs($petugas)
            ->getJson(route('master-data.api.index', parityRoute($resource)))
            ->assertForbidden();
    }

    $first = parityAdmin();
    $second = parityAdmin();

    foreach ([[$first, 'PADI'], [$second, 'CABE']] as [$admin, $code]) {
        $this->actingAs($admin)->postJson(
            route('master-data.api.store', parityRoute('commodities')),
            ['code' => $code, 'name' => ucfirst(strtolower($code)), 'group_name' => 'Pangan', 'is_active' => true],
        )->assertCreated();
    }

    $actors = AuditLog::query()
        ->where('action', 'master_data.commodity.created')
        ->pluck('user_id')
        ->unique()
        ->sort()
        ->values()
        ->all();
    $expected = collect([$first->id, $second->id])->sort()->values()->all();

    expect($actors)->toBe($expected);
});
