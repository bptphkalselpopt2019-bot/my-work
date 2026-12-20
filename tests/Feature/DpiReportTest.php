<?php

use App\Models\Commodity;
use App\Models\DpiReport;
use App\Models\Region;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

function dpiReportContext(): array
{
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $province = Region::query()->create(['level' => Region::LEVEL_PROVINSI, 'name' => 'Provinsi DPI', 'is_active' => true]);
    $kabupaten = Region::query()->create(['parent_id' => $province->id, 'level' => Region::LEVEL_KABUPATEN, 'name' => 'Kabupaten DPI', 'is_active' => true]);
    $kecamatan = Region::query()->create(['parent_id' => $kabupaten->id, 'level' => Region::LEVEL_KECAMATAN, 'name' => 'Kecamatan DPI', 'is_active' => true]);
    $desa = Region::query()->create(['parent_id' => $kecamatan->id, 'level' => Region::LEVEL_DESA, 'name' => 'Desa DPI', 'is_active' => true]);
    $commodity = Commodity::query()->create(['name' => 'Padi DPI', 'group_name' => 'Pangan', 'is_active' => true]);

    return compact('admin', 'kabupaten', 'kecamatan', 'desa', 'commodity');
}

function dpiReportPayload(array $context, array $overrides = []): array
{
    return array_replace([
        'hazard_type' => 'banjir',
        'year' => 2026,
        'month' => 11,
        'period' => 'I',
        'kabupaten_id' => $context['kabupaten']->id,
        'kecamatan_id' => $context['kecamatan']->id,
        'desa_id' => $context['desa']->id,
        'commodity_id' => $context['commodity']->id,
        'variety' => 'Ciherang',
        'plant_age' => 40,
        'planting_area' => 10,
        'area_unit' => 'Ha',
        'remaining_state' => ['terkena' => 0, 'puso' => 0, 'surut' => 0],
        'added_state' => ['terkena' => 2, 'puso' => 0.5],
        'mitigation_methods' => ['Perbaikan drainase'],
        'mitigation_notes' => 'Pembersihan saluran',
        'coordinates' => '-3.32, 114.59',
    ], $overrides);
}

test('DPI recap presents hazard filters and supports pagination and spreadsheet downloads', function () {
    $context = dpiReportContext();

    $this->actingAs($context['admin'])
        ->get(route('dpi-report-recap.index', ['hazardType' => 'banjir', 'per_page' => 200]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dpi-report-recap/index')
            ->where('reports.per_page', 200)
            ->where('hazardType', 'banjir')
            ->where('hazardLabel', 'Banjir'));

    $this->actingAs($context['admin'])
        ->get(route('dpi-report-recap.template', ['hazardType' => 'banjir']))
        ->assertDownload('templat-impor-rekapitulasi-banjir.xlsx');

    $this->actingAs($context['admin'])
        ->get(route('dpi-report-recap.index', ['hazardType' => 'kekeringan']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('hazardType', 'kekeringan')
            ->where('hazardLabel', 'Kekeringan'));

    $this->actingAs($context['admin'])
        ->get(route('dpi-report-recap.home'))
        ->assertRedirect(route('dpi-report-recap.index', ['hazardType' => 'banjir']));
});

test('flood report calculates active area and verifies previous affected, puso, and receded area', function () {
    $context = dpiReportContext();

    $this->actingAs($context['admin'])
        ->post(route('dpi-report-recap.store', ['hazardType' => 'banjir']), dpiReportPayload($context))
        ->assertRedirect(route('dpi-report-recap.index', ['hazardType' => 'banjir', 'year' => 2026]));

    $first = DpiReport::query()->firstOrFail();
    expect($first->current_state)->toMatchArray(['terkena' => '2.00', 'puso' => '0.50']);

    $next = dpiReportPayload($context, [
        'period' => 'II',
        'event_code' => $first->event_code,
        'remaining_state' => ['terkena' => 1, 'puso' => 0.5, 'surut' => 1],
        'added_state' => ['terkena' => 0.25, 'puso' => 0],
    ]);

    $this->actingAs($context['admin'])
        ->from(route('dpi-report-recap.create', ['hazardType' => 'banjir']))
        ->post(route('dpi-report-recap.store', ['hazardType' => 'banjir']), array_replace($next, [
            'remaining_state' => ['terkena' => 0.99, 'puso' => 0.5, 'surut' => 1],
        ]))
        ->assertRedirect(route('dpi-report-recap.create', ['hazardType' => 'banjir']))
        ->assertSessionHasErrors('remaining_state');

    $this->actingAs($context['admin'])
        ->post(route('dpi-report-recap.store', ['hazardType' => 'banjir']), $next)
        ->assertRedirect(route('dpi-report-recap.index', ['hazardType' => 'banjir', 'year' => 2026]));

    $second = DpiReport::query()->where('period', 'II')->firstOrFail();
    expect($second->previous_state)->toMatchArray(['terkena' => '2.00', 'puso' => '0.50'])
        ->and($second->current_state)->toMatchArray(['terkena' => '1.25', 'puso' => '0.50'])
        ->and($second->mitigation_methods)->toBe(['Perbaikan drainase']);
});

test('drought uses OPT severity reconciliation and computes condition from remainder plus additions', function () {
    $context = dpiReportContext();
    $payload = dpiReportPayload($context, [
        'hazard_type' => 'kekeringan',
        'remaining_state' => ['ringan' => 0, 'sedang' => 0, 'berat' => 0, 'puso' => 0, 'terkendali' => 0, 'panen' => 0],
        'added_state' => ['ringan' => 1.5, 'sedang' => 0.5, 'berat' => 0, 'puso' => 0],
        'mitigation_methods' => ['Pompanisasi', 'Distribusi air'],
    ]);

    $this->actingAs($context['admin'])
        ->post(route('dpi-report-recap.store', ['hazardType' => 'kekeringan']), $payload)
        ->assertRedirect(route('dpi-report-recap.index', ['hazardType' => 'kekeringan', 'year' => 2026]));

    $first = DpiReport::query()->firstOrFail();
    $this->actingAs($context['admin'])
        ->getJson(route('dpi-report-recap.previous-state', [
            'hazard_type' => 'kekeringan',
            'event_code' => $first->event_code,
            'year' => 2026,
            'month' => 11,
            'period' => 'II',
        ]))
        ->assertOk()
        ->assertJsonPath('state.ringan', '1.50');

    $this->actingAs($context['admin'])
        ->post(route('dpi-report-recap.store', ['hazardType' => 'kekeringan']), dpiReportPayload($context, [
            'hazard_type' => 'kekeringan',
            'period' => 'II',
            'event_code' => $first->event_code,
            'remaining_state' => ['ringan' => 1, 'sedang' => 0.5, 'berat' => 0, 'puso' => 0, 'terkendali' => 0.25, 'panen' => 0.25],
            'added_state' => ['ringan' => 0, 'sedang' => 0, 'berat' => 0.2, 'puso' => 0],
            'mitigation_methods' => ['Perbaikan irigasi'],
        ]))
        ->assertRedirect(route('dpi-report-recap.index', ['hazardType' => 'kekeringan', 'year' => 2026]));

    $second = DpiReport::query()->where('period', 'II')->firstOrFail();
    expect($second->current_state)->toMatchArray(['ringan' => '1.00', 'sedang' => '0.50', 'berat' => '0.20', 'puso' => '0.00']);
});

test('fire reports use flood-style areas with fire-specific mitigation choices', function () {
    $context = dpiReportContext();

    $this->actingAs($context['admin'])
        ->get(route('dpi-report-recap.create', ['hazardType' => 'kebakaran']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dpi-report-recap/create')
            ->where('hazardType', 'kebakaran')
            ->where('mitigationOptions.0', 'Pemadaman'));

    $this->actingAs($context['admin'])
        ->post(route('dpi-report-recap.store', ['hazardType' => 'kebakaran']), dpiReportPayload($context, [
            'hazard_type' => 'kebakaran',
            'added_state' => ['terkena' => 0.75, 'puso' => 0.25],
            'mitigation_methods' => ['Pemadaman', 'Pembuatan sekat bakar'],
        ]))
        ->assertRedirect(route('dpi-report-recap.index', ['hazardType' => 'kebakaran', 'year' => 2026]));

    $report = DpiReport::query()->firstOrFail();
    expect($report->current_state)->toMatchArray(['terkena' => '0.75', 'puso' => '0.25'])
        ->and($report->mitigation_methods)->toBe(['Pemadaman', 'Pembuatan sekat bakar']);
});

test('assigned independent verifier can verify DPI reports and is recorded', function () {
    $context = dpiReportContext();
    $this->actingAs($context['admin'])
        ->post(
            route('dpi-report-recap.store', ['hazardType' => 'banjir']),
            dpiReportPayload($context),
        );
    $report = DpiReport::query()->firstOrFail();
    $verifier = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'is_active' => true,
        'access_modules' => ['reporting'],
        'can_verify_reports' => true,
    ]);

    $this->actingAs($verifier)
        ->patch(route('dpi-report-recap.verify', $report))
        ->assertRedirect();

    expect($report->fresh()->verification_status)->toBe(DpiReport::VERIFICATION_VERIFIED)
        ->and($report->fresh()->verified_by)->toBe($verifier->id);
});

test('DPI spreadsheet imports validate and store hazard-specific data', function () {
    $context = dpiReportContext();
    $headers = [
        'Jenis Bencana', 'ID Kejadian', 'Tahun', 'Bulan', 'Periode', 'Kabupaten',
        'Kecamatan', 'Desa', 'Komoditi', 'Varietas', 'Umur Tanaman (Hari)',
        'Luas Tanam', 'Satuan Luas', 'Sisa Ringan', 'Sisa Sedang', 'Sisa Berat',
        'Sisa Puso', 'Sisa Terkendali', 'Sisa Panen', 'Sisa Terkena',
        'Sisa Puso Bencana', 'Surut', 'Tambah Ringan', 'Tambah Sedang',
        'Tambah Berat', 'Tambah Puso', 'Tambah Terkena', 'Tambah Puso Bencana',
        'Keadaan Ringan', 'Keadaan Sedang', 'Keadaan Berat', 'Keadaan Puso',
        'Keadaan Terkena', 'Keadaan Puso Bencana', 'Upaya Penanggulangan',
        'Catatan Penanggulangan', 'Koordinat',
    ];
    $values = [
        'Banjir', '', '2026', 'November', 'I', 'Kabupaten DPI', 'Kecamatan DPI',
        'Desa DPI', 'Padi DPI', 'Ciherang', '40', '10', 'Ha',
        '0', '0', '0', '0', '0', '0', '0', '0', '0',
        '0', '0', '0', '0', '0.5', '0.25',
        '0', '0', '0', '0', '0', '0',
        'Perbaikan drainase', 'Pembersihan saluran', '',
    ];
    $csv = implode(',', $headers)."\n".implode(',', $values);
    $file = UploadedFile::fake()->createWithContent('laporan-dpi.csv', $csv);

    $this->actingAs($context['admin'])
        ->post(route('dpi-report-recap.import', ['hazardType' => 'banjir']), ['file' => $file])
        ->assertRedirect(route('dpi-report-recap.index', ['hazardType' => 'banjir']));

    $report = DpiReport::query()->firstOrFail();
    expect($report->hazard_type)->toBe('banjir')
        ->and($report->current_state)->toMatchArray(['terkena' => '0.50', 'puso' => '0.25'])
        ->and($report->mitigation_methods)->toBe(['Perbaikan drainase']);
});
