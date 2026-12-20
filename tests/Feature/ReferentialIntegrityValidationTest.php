<?php

use App\Http\Controllers\Settings\ProfileController;
use App\Models\AuditLog;
use App\Models\MeasurementUnit;
use App\Models\Pesticide;
use App\Models\PesticideCategory;
use App\Models\Region;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\MasterData\MasterResource;
use App\Support\RegionHierarchy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

function ri9e4Admin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

test('canonical unit aliases resolve and the M2 master migration is idempotent', function () {
    foreach ([
        ['L', 'Liter', 'L', MeasurementUnit::DIMENSION_VOLUME],
        ['KG', 'Kilogram', 'kg', MeasurementUnit::DIMENSION_MASSA],
        ['ML', 'Mililiter', 'mL', MeasurementUnit::DIMENSION_VOLUME],
        ['G', 'Gram', 'g', MeasurementUnit::DIMENSION_MASSA],
    ] as [$code, $name, $symbol, $dimension]) {
        MeasurementUnit::query()->create([
            'code' => $code,
            'name' => $name,
            'symbol' => $symbol,
            'dimension' => $dimension,
            'is_active' => true,
        ]);
    }

    expect(MeasurementUnit::resolve('Liter')?->code)->toBe('L')
        ->and(MeasurementUnit::resolve('L')?->code)->toBe('L')
        ->and(MeasurementUnit::resolve('Kg')?->code)->toBe('KG')
        ->and(MeasurementUnit::resolve('m²')?->code)->toBe('M2')
        ->and(MeasurementUnit::resolve('m2')?->code)->toBe('M2')
        ->and(MeasurementUnit::resolve('m^2')?->code)->toBe('M2')
        ->and(MeasurementUnit::resolve('Meter persegi')?->code)->toBe('M2')
        ->and(MeasurementUnit::resolve('satuan tidak dikenal'))->toBeNull();

    $migration = require database_path('migrations/2026_11_25_000002_add_m2_measurement_unit.php');
    $migration->up();
    $migration->up();

    expect(MeasurementUnit::query()->where('code', 'M2')->count())->toBe(1)
        ->and(MeasurementUnit::query()->whereRaw('LOWER(name) = ?', ['meter persegi'])->count())->toBe(1)
        ->and(MeasurementUnit::query()->whereRaw('LOWER(symbol) = ?', ['m²'])->count())->toBe(1)
        ->and(MeasurementUnit::query()->where('code', 'M2')->firstOrFail()->is_active)->toBeTrue();
});

test('unit deletion is blocked by canonical names and symbols in raw historical text', function () {
    $unit = MeasurementUnit::query()->create([
        'code' => 'XYZ9E4',
        'name' => 'Satuan Uji 9E4',
        'symbol' => 'uji9e4',
        'dimension' => MeasurementUnit::DIMENSION_LAINNYA,
        'is_active' => true,
    ]);
    $category = PesticideCategory::query()->create([
        'code' => 'RI-'.$unit->id,
        'name' => 'Kategori RI '.$unit->id,
        'is_active' => true,
    ]);
    Pesticide::query()->create([
        'code' => 'RI-RAW-'.$unit->id,
        'trade_name' => 'Produk Raw 9E4',
        'active_ingredient' => 'Bahan aktif',
        'category_id' => $category->id,
        'inventory_type' => 'bahan_lain',
        'unit' => 'uji9e4',
        'min_stock' => 0,
        'is_active' => true,
    ]);

    expect(MasterResource::blockers($unit))->toContain('satuan pada produk pestisida');
    expect(MeasurementUnit::query()->find($unit->id))->not->toBeNull();
});

test('audit metadata resolves canonical targets safely and degrades legacy invalid targets', function () {
    $admin = ri9e4Admin();
    $category = PesticideCategory::query()->create([
        'code' => 'RI-AUDIT',
        'name' => 'Kategori Target Audit',
        'is_active' => true,
    ]);

    AuditLog::query()->create([
        'user_id' => $admin->id,
        'action' => 'ri9e4.valid',
        'description' => 'Log kanonik.',
        'model_type' => PesticideCategory::class,
        'model_id' => $category->id,
    ]);
    $legacy = AuditLog::query()->create([
        'user_id' => $admin->id,
        'action' => 'ri9e4.invalid',
        'description' => 'Log legacy.',
        'model_type' => PesticideCategory::class,
        'model_id' => $category->id,
    ]);

    DB::table('audit_logs')->where('id', $legacy->id)->update([
        'model_type' => 'App\Models\Ri9E4MissingModel',
    ]);

    $this->actingAs($admin)
        ->get(route('audit.index', ['action' => 'ri9e4.valid']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('logs.data.0.target_exists', true)
            ->where('logs.data.0.target_label', $category->name));

    $this->actingAs($admin)
        ->get(route('audit.index', ['action' => 'ri9e4.invalid']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('logs.data.0.target_exists', false)
            ->where('logs.data.0.target_label', 'Target tidak tersedia/arsip'));

    expect(AuditLog::isAllowedModelType('App\Models\Ri9E4MissingModel'))->toBeFalse()
        ->and(fn () => AuditLogger::log('ri9e4.guard', 'Model non-kanonik', new class extends Model {}
        ))->toThrow(InvalidArgumentException::class);

    $deleted = PesticideCategory::query()->create([
        'code' => 'RI-HAPUS',
        'name' => 'Kategori Dihapus',
        'is_active' => true,
    ]);
    $deleted->delete();
    AuditLogger::log('ri9e4.deleted', 'Model sudah dihapus', $deleted);

    $log = AuditLog::query()->latest('id')->firstOrFail();

    expect($log->model_type)->toBeNull()
        ->and($log->model_id)->toBeNull();
});

test('user deletion is blocked by audit history and never creates a dangling user target', function () {
    $admin = ri9e4Admin();
    $target = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade'],
        'is_active' => true,
    ]);

    AuditLog::query()->create([
        'user_id' => $target->id,
        'action' => 'ri9e4.actor',
        'description' => 'Riwayat aktor.',
    ]);

    $this->actingAs($admin)
        ->delete(route('users.destroy', $target))
        ->assertRedirect();

    expect(User::query()->find($target->id))->not->toBeNull();

    DB::table('audit_logs')->where('user_id', $target->id)->delete();

    $this->actingAs($admin)
        ->delete(route('users.destroy', $target))
        ->assertRedirect();

    expect(User::query()->find($target->id))->toBeNull()
        ->and(AuditLog::query()
            ->where('model_type', User::class)
            ->where('model_id', $target->id)
            ->exists())->toBeFalse()
        ->and(AuditLog::query()
            ->where('action', 'user.deleted')
            ->where('description', 'Menghapus akun '.$target->name)
            ->exists())->toBeTrue();
});

test('all pesticide foreign keys use RESTRICT and blocking details are enforced', function () {
    $relationships = [];

    foreach (DB::select("SELECT name FROM sqlite_master WHERE type = 'table'") as $table) {
        $tableName = (string) $table->name;

        foreach (DB::select('PRAGMA foreign_key_list("'.$tableName.'")') as $foreignKey) {
            if ($foreignKey->table === 'pesticides') {
                $relationships[$tableName] = (string) $foreignKey->on_delete;
            }
        }
    }

    $restrictTables = collect($relationships)
        ->filter(fn (string $action): bool => $action === 'RESTRICT')
        ->keys()
        ->all();
    $cascadeTables = collect($relationships)
        ->filter(fn (string $action): bool => $action === 'CASCADE')
        ->keys()
        ->all();

    expect(count($relationships))->toBeGreaterThanOrEqual(7)
        ->and(array_values(array_intersect([
            'distribution_details',
            'pesticide_request_details',
            'procurement_details',
            'procurement_receipt_details',
            'stock_requests',
            'stock_transaction_details',
        ], $restrictTables)))->toHaveCount(6)
        ->and(array_diff($cascadeTables, [
            'commodity_pesticide',
            'opt_target_pesticide',
            'pesticide_active_ingredients',
            'pesticide_batches',
            'pestisida_bahan_aktif',
            'pestisida_opt',
        ]))->toBe([]);

    $admin = ri9e4Admin();
    $category = PesticideCategory::query()->create([
        'code' => 'RI-FK-'.Str::random(5),
        'name' => 'Kategori FK '.Str::random(5),
        'is_active' => true,
    ]);
    $pesticide = Pesticide::query()->create([
        'code' => 'RI-FK-'.Str::random(8),
        'trade_name' => 'Pestisida FK',
        'active_ingredient' => 'Bahan aktif',
        'category_id' => $category->id,
        'inventory_type' => 'bahan_lain',
        'unit' => 'L',
        'min_stock' => 0,
        'is_active' => true,
    ]);

    $requestId = DB::table('pesticide_requests')->insertGetId([
        'number' => 'RI-FK-'.Str::random(8),
        'user_id' => $admin->id,
        'date' => now()->toDateString(),
        'status' => 'draft',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('pesticide_request_details')->insert([
        'pesticide_request_id' => $requestId,
        'pesticide_id' => $pesticide->id,
        'quantity_requested' => 1,
        'quantity_approved' => 0,
        'unit' => 'L',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(MasterResource::blockers($pesticide))->toContain('riwayat permohonan')
        ->and(fn () => DB::table('pesticides')->where('id', $pesticide->id)->delete())
        ->toThrow(QueryException::class)
        ->and(Pesticide::query()->find($pesticide->id))->not->toBeNull();
});

test('raw region names are validated and canonicalized without rewriting history', function () {
    $province = Region::query()->create([
        'level' => Region::LEVEL_PROVINSI,
        'name' => 'Provinsi RI 9E4',
        'code' => 'RI9',
        'is_active' => true,
    ]);
    $regency = Region::query()->create([
        'parent_id' => $province->id,
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Kabupaten RI 9E4',
        'is_active' => true,
    ]);
    $district = Region::query()->create([
        'parent_id' => $regency->id,
        'level' => Region::LEVEL_KECAMATAN,
        'name' => 'Kecamatan RI 9E4',
        'is_active' => true,
    ]);
    Region::query()->create([
        'parent_id' => $district->id,
        'level' => Region::LEVEL_DESA,
        'name' => 'Desa RI 9E4',
        'is_active' => true,
    ]);

    $normalized = RegionHierarchy::normalizeNames([
        'kabupaten' => '  kabupaten ri 9e4 ',
        'kecamatan' => 'KECAMATAN RI 9E4',
        'desa' => 'desa ri 9e4',
    ]);

    expect($normalized['kabupaten'])->toBe($regency->name)
        ->and($normalized['kecamatan'])->toBe($district->name)
        ->and($normalized['desa'])->toBe('Desa RI 9E4');

    expect(fn () => RegionHierarchy::normalizeNames([
        'kabupaten' => $regency->name,
        'kecamatan' => 'Kecamatan Asing',
    ]))->toThrow(ValidationException::class);
});

test('profile deletion guards and delete log retain no polymorphic target', function () {
    $this->withoutVite();

    $user = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade'],
        'is_active' => true,
        'email_verified_at' => now(),
        'password' => bcrypt('password'),
    ]);

    AuditLog::query()->create([
        'user_id' => $user->id,
        'action' => 'ri9e4.profile.actor',
        'description' => 'Riwayat profil.',
    ]);

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect();

    expect(User::query()->find($user->id))->not->toBeNull()
        ->and(method_exists(ProfileController::class, 'destroy'))->toBeTrue();

    DB::table('audit_logs')->where('user_id', $user->id)->delete();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect();

    expect(User::query()->find($user->id))->toBeNull()
        ->and(AuditLog::query()
            ->where('action', 'user.deleted')
            ->where('description', 'Menghapus akun '.$user->name)
            ->exists())->toBeTrue();
});
