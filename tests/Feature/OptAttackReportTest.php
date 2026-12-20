<?php

use App\Models\Commodity;
use App\Models\OptAttackReport;
use App\Models\OptTarget;
use App\Models\Region;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Illuminate\Http\UploadedFile;

function optReportContext(): array
{
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $province = Region::query()->create([
        'level' => Region::LEVEL_PROVINSI,
        'name' => 'Provinsi Laporan',
        'is_active' => true,
    ]);
    $kabupaten = Region::query()->create([
        'parent_id' => $province->id,
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Kabupaten Laporan',
        'is_active' => true,
    ]);
    $kecamatan = Region::query()->create([
        'parent_id' => $kabupaten->id,
        'level' => Region::LEVEL_KECAMATAN,
        'name' => 'Kecamatan Laporan',
        'is_active' => true,
    ]);
    $desa = Region::query()->create([
        'parent_id' => $kecamatan->id,
        'level' => Region::LEVEL_DESA,
        'name' => 'Desa Laporan',
        'is_active' => true,
    ]);
    $commodity = Commodity::query()->create([
        'name' => 'Padi Laporan',
        'group_name' => 'Pangan',
        'is_active' => true,
    ]);
    $target = OptTarget::query()->create([
        'name' => 'Wereng Laporan',
        'type' => 'Hama',
        'is_active' => true,
    ]);
    $commodity->optTargets()->attach($target);

    return compact('admin', 'kabupaten', 'kecamatan', 'desa', 'commodity', 'target');
}

function optReportPayload(array $context, array $overrides = []): array
{
    return array_replace([
        'year' => 2026,
        'month' => 11,
        'period' => 'II',
        'kabupaten_id' => $context['kabupaten']->id,
        'kecamatan_id' => $context['kecamatan']->id,
        'desa_id' => $context['desa']->id,
        'commodity_id' => $context['commodity']->id,
        'variety' => 'Ciherang',
        'plant_age' => 45,
        'planting_area' => 10,
        'area_unit' => 'Ha',
        'opt_target_id' => $context['target']->id,
        'remaining_light_area' => 1,
        'remaining_medium_area' => 2,
        'remaining_heavy_area' => 0.5,
        'remaining_puso_area' => 1,
        'controlled_area' => 0.25,
        'harvested_area' => 0.25,
        'added_light_area' => 0.2,
        'added_medium_area' => 0.1,
        'added_heavy_area' => 0,
        'added_puso_area' => 0,
        'control_synthetic_area' => 0.3,
        'control_biological_area' => 0.1,
        'control_other_area' => 0,
        'control_eradication_area' => 0,
        'coordinates' => '-3.32, 114.59',
    ], $overrides);
}

function previousOptReport(array $context, array $overrides = []): OptAttackReport
{
    return OptAttackReport::query()->create(array_replace([
        'reported_by' => $context['admin']->id,
        'year' => 2026,
        'month' => 11,
        'period' => 'I',
        'kabupaten_id' => $context['kabupaten']->id,
        'kecamatan_id' => $context['kecamatan']->id,
        'desa_id' => $context['desa']->id,
        'commodity_id' => $context['commodity']->id,
        'variety' => 'Ciherang',
        'plant_age' => 30,
        'planting_area' => 10,
        'area_unit' => 'Ha',
        'opt_target_id' => $context['target']->id,
        'current_light_area' => 1.5,
        'current_medium_area' => 2,
        'current_heavy_area' => 0.5,
        'current_puso_area' => 1,
        'validated_at' => now(),
        'verification_status' => OptAttackReport::VERIFICATION_VERIFIED,
    ], $overrides));
}

test('previous period state is loaded for the same reporting object', function () {
    $context = optReportContext();
    previousOptReport($context);

    $this->actingAs($context['admin'])
        ->getJson(route('opt-report-recap.previous-state', [
            'year' => 2026,
            'month' => 11,
            'period' => 'II',
            'desa_id' => $context['desa']->id,
            'commodity_id' => $context['commodity']->id,
            'opt_target_id' => $context['target']->id,
            'variety' => 'Ciherang',
        ]))
        ->assertOk()
        ->assertJson([
            'exists' => true,
            'light' => 1.5,
            'medium' => 2,
            'heavy' => 0.5,
            'puso' => 1,
        ]);
});

test('report is rejected when remainder and outcomes do not reconcile with previous condition', function () {
    $context = optReportContext();
    previousOptReport($context);

    $this->actingAs($context['admin'])
        ->from(route('opt-report-recap.create'))
        ->post(route('opt-report-recap.store'), optReportPayload($context, [
            'remaining_medium_area' => 1.99,
        ]))
        ->assertRedirect(route('opt-report-recap.create'))
        ->assertSessionHasErrors('remaining_light_area');

    expect(OptAttackReport::query()->count())->toBe(1);
});

test('new attack with zero previous condition is accepted without remainder verification', function () {
    $context = optReportContext();
    previousOptReport($context, [
        'current_light_area' => 0,
        'current_medium_area' => 0,
        'current_heavy_area' => 0,
        'current_puso_area' => 0,
    ]);

    $this->actingAs($context['admin'])
        ->post(route('opt-report-recap.store'), optReportPayload($context, [
            'remaining_light_area' => 0,
            'remaining_medium_area' => 0,
            'remaining_heavy_area' => 0,
            'remaining_puso_area' => 0,
            'controlled_area' => 0,
            'harvested_area' => 0,
            'added_light_area' => 0.5,
        ]))
        ->assertRedirect(route('opt-report-recap.index', ['year' => 2026]));

    $report = OptAttackReport::query()
        ->where('period', 'II')
        ->firstOrFail();

    expect((float) $report->prior_light_area)->toBe(0.0)
        ->and((float) $report->added_light_area)->toBe(0.5)
        ->and((float) $report->current_light_area)->toBe(0.5);
});

test('consistent report is accepted and current condition is calculated per severity', function () {
    $context = optReportContext();
    previousOptReport($context);

    $this->actingAs($context['admin'])
        ->post(route('opt-report-recap.store'), optReportPayload($context))
        ->assertRedirect(route('opt-report-recap.index', ['year' => 2026]));

    $report = OptAttackReport::query()
        ->where('period', 'II')
        ->firstOrFail();

    expect($report->verification_status)->toBe(OptAttackReport::VERIFICATION_PENDING)
        ->and((float) $report->prior_light_area)->toBe(1.5)
        ->and((float) $report->current_light_area)->toBe(1.2)
        ->and((float) $report->current_medium_area)->toBe(2.1)
        ->and((float) $report->current_heavy_area)->toBe(0.5)
        ->and((float) $report->current_puso_area)->toBe(1.0);

    $this->actingAs($context['admin'])
        ->get(route('opt-report-recap.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('opt-report-recap/index')
            ->has('reports.data', 2)
            ->where('reports.data.0.period', 'II')
            ->where('reports.data.0.current.0', 1.2)
            ->where('reports.data.0.kabupaten', 'Kabupaten Laporan'));
});

test('only an assigned independent report verifier can verify an OPT report', function () {
    $context = optReportContext();

    $this->actingAs($context['admin'])
        ->post(route('opt-report-recap.store'), optReportPayload($context));
    $report = OptAttackReport::query()->firstOrFail();

    $petugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'is_active' => true,
        'access_modules' => ['reporting'],
        'can_verify_reports' => true,
    ]);
    $unauthorized = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'is_active' => true,
        'access_modules' => ['reporting'],
        'can_verify_reports' => false,
    ]);

    $this->actingAs($unauthorized)
        ->patch(route('opt-report-recap.verify', $report))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->get(route('opt-report-recap.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('reports.data', 1));

    $this->actingAs($petugas)
        ->patch(route('opt-report-recap.verify', $report))
        ->assertRedirect();

    $report->refresh();
    expect($report->verification_status)->toBe(OptAttackReport::VERIFICATION_VERIFIED)
        ->and($report->verified_by)->toBe($petugas->id)
        ->and($report->validated_at)->not->toBeNull();
});

test('report authors cannot verify their own OPT reports', function () {
    $context = optReportContext();
    $this->actingAs($context['admin'])
        ->post(route('opt-report-recap.store'), optReportPayload($context));
    $report = OptAttackReport::query()->firstOrFail();

    $this->actingAs($context['admin'])
        ->patch(route('opt-report-recap.verify', $report))
        ->assertForbidden();

    expect($report->fresh()->verification_status)->toBe(OptAttackReport::VERIFICATION_PENDING);
});

test('OPT period verification must follow the reporting sequence', function () {
    $context = optReportContext();
    $this->actingAs($context['admin'])
        ->post(route('opt-report-recap.store'), optReportPayload($context, [
            'period' => 'I',
        ]));
    $first = OptAttackReport::query()->firstOrFail();

    $this->actingAs($context['admin'])
        ->post(route('opt-report-recap.store'), optReportPayload($context, [
            'period' => 'II',
            'remaining_light_area' => 0.8,
        ]));
    $second = OptAttackReport::query()->where('period', 'II')->firstOrFail();
    $verifier = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'is_active' => true,
        'access_modules' => ['reporting'],
        'can_verify_reports' => true,
    ]);

    $blockedVerification = $this->actingAs($verifier)
        ->from(route('opt-report-recap.index'))
        ->patch(route('opt-report-recap.verify', $second))
        ->assertRedirect(route('opt-report-recap.index'));
    expect($second->fresh()->verification_status)->toBe(OptAttackReport::VERIFICATION_PENDING);
    $blockedVerification->assertSessionHasErrors('verification');

    $this->actingAs($verifier)
        ->patch(route('opt-report-recap.verify', $first))
        ->assertRedirect();
    $this->actingAs($verifier)
        ->patch(route('opt-report-recap.verify', $second))
        ->assertRedirect();

    expect($first->fresh()->verification_status)->toBe(OptAttackReport::VERIFICATION_VERIFIED)
        ->and($second->fresh()->verification_status)->toBe(OptAttackReport::VERIFICATION_VERIFIED);
});

test('recap pagination accepts at most 200 rows per page', function () {
    $context = optReportContext();

    foreach (range(1, 201) as $index) {
        previousOptReport($context, ['variety' => "Varietas {$index}"]);
    }

    $this->actingAs($context['admin'])
        ->get(route('opt-report-recap.index', ['per_page' => 200]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('reports.per_page', 200)
            ->where('reports.total', 201)
            ->has('reports.data', 200));

    $this->actingAs($context['admin'])
        ->get(route('opt-report-recap.index', ['per_page' => 201]))
        ->assertSessionHasErrors('per_page');
});

test('OPT recap template and export download spreadsheets', function () {
    $context = optReportContext();
    previousOptReport($context);

    $this->actingAs($context['admin'])
        ->get(route('opt-report-recap.template'))
        ->assertDownload('templat-impor-rekapitulasi-opt.xlsx');

    $this->actingAs($context['admin'])
        ->get(route('opt-report-recap.export'))
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('OPT report rows can be imported from the downloadable spreadsheet format', function () {
    $context = optReportContext();
    $headers = [
        'Tahun', 'Bulan', 'Periode', 'Kabupaten', 'Kecamatan', 'Desa',
        'Komoditi', 'Varietas', 'Umur Tanaman (Hari)', 'Luas Tanam',
        'Satuan Luas', 'Jenis OPT', 'Sisa Ringan', 'Sisa Sedang', 'Sisa Berat',
        'Sisa Puso', 'Terkendali', 'Panen', 'Tambah Ringan', 'Tambah Sedang',
        'Tambah Berat', 'Tambah Puso', 'Pengendalian Pestisida Sintetik',
        'Pengendalian Agens Hayati', 'Pengendalian Cara Lain',
        'Pengendalian Eradikasi', 'Koordinat',
    ];
    $values = [
        2026, 'November', 'I', 'Kabupaten Laporan', 'Kecamatan Laporan',
        'Desa Laporan', 'Padi Laporan', 'Ciherang', 30, 8, 'Ha',
        'Wereng Laporan', 0, 0, 0, 0, 0, 0, 0.6, 0, 0, 0,
        0, 0, 0, 0, '-3.32',
    ];
    $csv = implode(',', $headers)."\n".implode(',', $values);
    $file = UploadedFile::fake()->createWithContent('laporan-opt.csv', $csv);

    $this->actingAs($context['admin'])
        ->post(route('opt-report-recap.import'), ['file' => $file])
        ->assertRedirect(route('opt-report-recap.index'));

    $report = OptAttackReport::query()->firstOrFail();
    expect($report->year)->toBe(2026)
        ->and($report->period)->toBe('I')
        ->and((float) $report->current_light_area)->toBe(0.6);
});
