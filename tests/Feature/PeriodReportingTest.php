<?php

use App\Models\Commodity;
use App\Models\DpiReport;
use App\Models\OptAttackReport;
use App\Models\OptTarget;
use App\Models\Region;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

test('period overview aggregates stored OPT and DPI reports with verification status', function () {
    $user = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $province = Region::query()->create(['level' => Region::LEVEL_PROVINSI, 'name' => 'Provinsi Periode', 'is_active' => true]);
    $kabupaten = Region::query()->create(['parent_id' => $province->id, 'level' => Region::LEVEL_KABUPATEN, 'name' => 'Kabupaten Periode', 'is_active' => true]);
    $kecamatan = Region::query()->create(['parent_id' => $kabupaten->id, 'level' => Region::LEVEL_KECAMATAN, 'name' => 'Kecamatan Periode', 'is_active' => true]);
    $desa = Region::query()->create(['parent_id' => $kecamatan->id, 'level' => Region::LEVEL_DESA, 'name' => 'Desa Periode', 'is_active' => true]);
    $commodity = Commodity::query()->create(['name' => 'Padi Periode', 'group_name' => 'Pangan', 'is_active' => true]);
    $target = OptTarget::query()->create(['name' => 'Wereng Periode', 'type' => 'Hama', 'is_active' => true]);
    $commodity->optTargets()->attach($target);

    OptAttackReport::query()->create([
        'reported_by' => $user->id,
        'year' => 2026,
        'month' => 11,
        'period' => 'I',
        'kabupaten_id' => $kabupaten->id,
        'kecamatan_id' => $kecamatan->id,
        'desa_id' => $desa->id,
        'commodity_id' => $commodity->id,
        'opt_target_id' => $target->id,
        'planting_area' => 2,
        'verification_status' => OptAttackReport::VERIFICATION_PENDING,
        'validated_at' => null,
    ]);
    DpiReport::query()->create([
        'reported_by' => $user->id,
        'hazard_type' => 'banjir',
        'event_code' => (string) Str::uuid(),
        'year' => 2026,
        'month' => 11,
        'period' => 'I',
        'kabupaten_id' => $kabupaten->id,
        'kecamatan_id' => $kecamatan->id,
        'desa_id' => $desa->id,
        'commodity_id' => $commodity->id,
        'planting_area' => 2,
        'previous_state' => [],
        'remaining_state' => [],
        'added_state' => [],
        'current_state' => [],
        'verification_status' => DpiReport::VERIFICATION_PENDING,
        'validated_at' => null,
    ]);

    $this->actingAs($user)
        ->get(route('period-reporting.index', ['year' => 2026, 'month' => 11, 'period' => 'I']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('period-reporting/index')
            ->has('periods.data', 1)
            ->where('periods.data.0.optTotal', 1)
            ->where('periods.data.0.dpiTotal', 1)
            ->where('periods.data.0.pendingTotal', 2)
            ->where('periods.data.0.monthLabel', 'November'));
});
