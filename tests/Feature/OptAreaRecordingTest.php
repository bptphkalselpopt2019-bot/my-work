<?php

use App\Models\AuditLog;
use App\Models\Commodity;
use App\Models\OptAreaRecord;
use App\Models\OptTarget;
use App\Models\Region;
use App\Models\User;
use App\Support\Spreadsheet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{admin: User, provinsi: Region, kabupaten: Region, kecamatan: Region, desa: Region, commodity: Commodity, target: OptTarget}
 */
function optAreaContext(): array
{
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $provinsi = Region::query()->create([
        'level' => Region::LEVEL_PROVINSI,
        'name' => 'Provinsi OPT Area',
        'code' => '32',
        'is_active' => true,
    ]);
    $kabupaten = Region::query()->create([
        'parent_id' => $provinsi->id,
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Kabupaten OPT Area',
        'code' => '3271',
        'is_active' => true,
    ]);
    $kecamatan = Region::query()->create([
        'parent_id' => $kabupaten->id,
        'level' => Region::LEVEL_KECAMATAN,
        'name' => 'Kecamatan OPT Area',
        'is_active' => true,
    ]);
    $desa = Region::query()->create([
        'parent_id' => $kecamatan->id,
        'level' => Region::LEVEL_DESA,
        'name' => 'Desa OPT Area',
        'is_active' => true,
    ]);
    $commodity = Commodity::query()->create([
        'name' => 'Padi OPT Area',
        'group_name' => 'Pangan',
        'is_active' => true,
    ]);
    $target = OptTarget::query()->create([
        'name' => 'Wereng OPT Area',
        'type' => 'Hama',
        'is_active' => true,
    ]);
    $commodity->optTargets()->attach($target);

    return compact('admin', 'provinsi', 'kabupaten', 'kecamatan', 'desa', 'commodity', 'target');
}

/**
 * @param  array<string, mixed>  $context
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function optAreaPayload(array $context, array $overrides = []): array
{
    $payload = array_replace([
        'provinsi_id' => $context['provinsi']->id,
        'kabupaten_id' => $context['kabupaten']->id,
        'kecamatan_id' => $context['kecamatan']->id,
        'desa_id' => $context['desa']->id,
        'year' => 2026,
        'month' => 11,
        'period' => 'I',
        'category' => 'Pangan',
        'commodity_id' => $context['commodity']->id,
        'area_unit' => 'Ha',
        'opt_target_id' => $context['target']->id,
        'lss_light' => 2.5,
        'lss_medium' => '1.25',
        'lss_heavy' => '',
        'lss_puso' => '',
        'controlled_area' => 1,
        'harvested_area' => '',
        'lts_light' => 0.5,
        'lts_medium' => '',
        'lts_heavy' => '',
        'lts_puso' => '',
        'lp_eradication' => 0.25,
        'lp_chemical' => '',
        'lp_other' => '',
        'lp_biological' => '',
        'lks_light' => 1,
        'lks_medium' => '',
        'lks_heavy' => '',
        'lks_puso' => '',
    ], $overrides);

    foreach (OptAreaRecord::NUMERIC_FIELDS as $field) {
        if (array_key_exists($field, $payload) && ($payload[$field] === '' || $payload[$field] === null)) {
            $payload[$field] = null;
        }
    }

    return $payload;
}

/**
 * @param  array<string, mixed>  $context
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function optAreaRowValues(array $context, array $overrides = []): array
{
    return array_replace([
        'Provinsi' => $context['provinsi']->name,
        'Kab/Kota' => $context['kabupaten']->name,
        'Kode Kabupaten' => $context['kabupaten']->code,
        'Kecamatan' => $context['kecamatan']->name,
        'Desa' => $context['desa']->name,
        'Bulan' => 'November',
        'Tahun' => 2026,
        'Periode' => 'I',
        'Kategori' => 'Pangan',
        'Komoditas' => $context['commodity']->name,
        'Satuan' => 'Ha',
        'Jenis OPT' => $context['target']->name,
    ], $overrides);
}

/**
 * @param  array<string, mixed>  $context
 * @param  array<int, array<string, mixed>>  $rows
 */
function optAreaCsv(array $context, array $rows): UploadedFile
{
    $headerLine = implode(',', OptAreaRecord::HEADERS);
    $lines = [$headerLine];

    foreach ($rows as $row) {
        $values = optAreaRowValues($context, $row);

        $lines[] = implode(',', array_map(
            fn ($value) => '"'.str_replace('"', '""', (string) $value).'"',
            array_values($values),
        ));
    }

    return UploadedFile::fake()->createWithContent('pendataan-opt.csv', implode("\n", $lines));
}

function optAreaBiffRecord(int $id, string $data): string
{
    return pack('v', $id).pack('v', strlen($data)).$data;
}

function optAreaBiffLabel(int $row, int $column, string $text): string
{
    $bytes = mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8');

    return optAreaBiffRecord(0x0204, pack('v3', $row, $column, 0).pack('v', strlen($bytes)).chr(0).$bytes);
}

function optAreaBiffNumber(int $row, int $column, float $value): string
{
    return optAreaBiffRecord(0x0203, pack('v3', $row, $column, 0).pack('E', $value));
}

/**
 * @param  array<string, mixed>  $context
 * @param  array<string, mixed>  $overrides
 */
function optAreaWorkbook(array $context, array $overrides = []): string
{
    $workbook = optAreaBiffRecord(0x0809, pack('v4', 0x0600, 0x0005, 0x0DBB, 0x07CC));
    $values = optAreaRowValues($context, $overrides);

    foreach (OptAreaRecord::HEADERS as $column => $header) {
        $workbook .= optAreaBiffLabel(0, $column, $header);
    }

    foreach (array_values($values) as $column => $value) {
        if ($column >= 12 && is_numeric($value)) {
            $workbook .= optAreaBiffNumber(1, $column, (float) $value);
        } else {
            $workbook .= optAreaBiffLabel(1, $column, (string) $value);
        }
    }

    return $workbook.optAreaBiffRecord(0x000A, '');
}

function optAreaDirectoryEntry(string $name, int $type, int $startSector, int $streamSize): string
{
    $entry = str_repeat("\0", 128);
    $nameBytes = mb_convert_encoding($name."\0", 'UTF-16LE', 'UTF-8');
    $entry = substr_replace($entry, $nameBytes, 0, strlen($nameBytes));
    $entry = substr_replace($entry, pack('v', strlen($nameBytes)), 64, 2);
    $entry = substr_replace($entry, chr($type), 66, 1);
    $entry = substr_replace($entry, chr(1), 67, 1);

    foreach ([68, 72, 76] as $offset) {
        $entry = substr_replace($entry, pack('V', 0xFFFFFFFF), $offset, 4);
    }

    $entry = substr_replace($entry, pack('V', $startSector), 116, 4);
    $entry = substr_replace($entry, pack('V', $streamSize & 0xFFFFFFFF), 120, 4);
    $entry = substr_replace($entry, pack('V', intdiv($streamSize, 4294967296)), 124, 4);

    return $entry;
}

/**
 * @param  array<string, mixed>  $context
 * @param  array<string, mixed>  $overrides
 */
function optAreaBinaryXls(array $context, array $overrides = []): UploadedFile
{
    $workbook = optAreaWorkbook($context, $overrides);
    $miniCount = (int) ceil(strlen($workbook) / 64);
    $miniStream = str_pad($workbook, $miniCount * 64, "\0");
    $streamSectorCount = (int) ceil(strlen($miniStream) / 512);

    $header = str_repeat("\0", 512);
    $header = substr_replace($header, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1", 0, 8);
    $header = substr_replace($header, pack('v', 0x003E), 24, 2);
    $header = substr_replace($header, pack('v', 0x0003), 26, 2);
    $header = substr_replace($header, pack('v', 0xFFFE), 28, 2);
    $header = substr_replace($header, pack('v', 9), 30, 2);
    $header = substr_replace($header, pack('v', 6), 32, 2);
    $header = substr_replace($header, pack('V', 1), 44, 4);
    $header = substr_replace($header, pack('V', 1), 48, 4);
    $header = substr_replace($header, pack('V', 4096), 56, 4);
    $header = substr_replace($header, pack('V', 2), 60, 4);
    $header = substr_replace($header, pack('V', 1), 64, 4);
    $header = substr_replace($header, pack('V', 0xFFFFFFFE), 68, 4);
    $header = substr_replace($header, pack('V', 0), 72, 4);
    $header = substr_replace($header, pack('V', 0), 76, 4);

    for ($index = 1; $index < 109; $index++) {
        $header = substr_replace($header, pack('V', 0xFFFFFFFF), 76 + ($index * 4), 4);
    }

    $fat = str_repeat(pack('V', 0xFFFFFFFF), 128);
    $fat = substr_replace($fat, pack('V', 0xFFFFFFFD), 0, 4);
    $fat = substr_replace($fat, pack('V', 0xFFFFFFFE), 4, 4);
    $fat = substr_replace($fat, pack('V', 0xFFFFFFFE), 8, 4);

    for ($sector = 0; $sector < $streamSectorCount; $sector++) {
        $next = $sector + 1 < $streamSectorCount ? 3 + $sector + 1 : 0xFFFFFFFE;
        $fat = substr_replace($fat, pack('V', $next), (3 + $sector) * 4, 4);
    }

    $miniFat = str_repeat(pack('V', 0xFFFFFFFF), 128);

    for ($sector = 0; $sector < $miniCount; $sector++) {
        $next = $sector + 1 < $miniCount ? $sector + 1 : 0xFFFFFFFE;
        $miniFat = substr_replace($miniFat, pack('V', $next), $sector * 4, 4);
    }

    $directory = optAreaDirectoryEntry('Root Entry', 5, 3, strlen($miniStream))
        .optAreaDirectoryEntry('Workbook', 2, 0, strlen($workbook))
        .str_repeat("\0", 256);

    $contents = $header.$fat.$directory.$miniFat;

    for ($sector = 0; $sector < $streamSectorCount; $sector++) {
        $contents .= str_pad(
            substr($miniStream, $sector * 512, 512),
            512,
            "\0",
        );
    }

    return UploadedFile::fake()->createWithContent('pendataan-opt.xls', $contents);
}

/**
 * @param  array<string, mixed>  $context
 * @param  array<int, array<string, mixed>>  $rows
 */
function optAreaHtmlXls(array $context, array $rows): UploadedFile
{
    $cells = static fn (array $row): string => implode('', array_map(
        fn ($value) => '<td>'.htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8').'</td>',
        $row,
    ));
    $html = '<html><body><table>';
    $html .= '<tr>'.$cells(OptAreaRecord::HEADERS).'</tr>';

    foreach ($rows as $row) {
        $html .= '<tr>'.$cells(array_values(optAreaRowValues($context, $row))).'</tr>';
    }

    $html .= '</table></body></html>';

    return UploadedFile::fake()->createWithContent('pendataan-opt.xls', $html);
}

test('manual entry stores district code, decimals, and audit trail', function () {
    $context = optAreaContext();

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.store'), optAreaPayload($context))
        ->assertRedirect();

    $record = OptAreaRecord::query()->firstOrFail();

    expect($record->kode_kabupaten)->toBe('3271')
        ->and((float) $record->lss_light)->toBe(2.5)
        ->and($record->lss_heavy)->toBeNull()
        ->and($record->created_by)->toBe($context['admin']->id)
        ->and($record->updated_by)->toBe($context['admin']->id);

    $totals = $record->totals();
    expect($totals['luas_serangan'])->toBe(3.75)
        ->and($totals['luas_pengendalian'])->toBe(0.25)
        ->and($totals['luas_kerusakan'])->toBe(0.0);

    expect(AuditLog::query()->where('action', 'opt_area.created')->count())->toBe(1);
});

test('manual entry rejects negative and invalid numeric values', function () {
    $context = optAreaContext();

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.store'), optAreaPayload($context, [
            'lss_light' => -1,
        ]))
        ->assertSessionHasErrors('lss_light');

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.store'), optAreaPayload($context, [
            'lts_medium' => 'abc',
        ]))
        ->assertSessionHasErrors('lts_medium');

    expect(OptAreaRecord::query()->count())->toBe(0);
});

test('manual entry rejects duplicate reporting combination', function () {
    $context = optAreaContext();
    $payload = optAreaPayload($context);

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.store'), $payload)
        ->assertRedirect();

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.store'), $payload)
        ->assertSessionHasErrors('duplicate');

    expect(OptAreaRecord::query()->count())->toBe(1);
});

test('duplicate check endpoint reports existing record', function () {
    $context = optAreaContext();
    $existing = OptAreaRecord::query()->create(optAreaPayload($context));

    $payload = optAreaPayload($context);
    $this->actingAs($context['admin'])
        ->postJson(route('opt-area-recap.duplicate-check'), $payload)
        ->assertOk()
        ->assertJsonPath('duplicate', true)
        ->assertJsonPath('record.id', $existing->id);
});

test('upload preview marks rows and persists only valid data', function () {
    $context = optAreaContext();
    $file = optAreaCsv($context, [
        ['LSS Ringan' => '1,5'],
        ['LSS Ringan' => '-2'],
        ['LSS Ringan' => '2'],
    ]);

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.preview'), ['file' => $file])
        ->assertRedirect(route('opt-area-recap.index'));

    $this->actingAs($context['admin'])
        ->get(route('opt-area-recap.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('opt-area-recap/index')
            ->where('importPreview.summary.total', 3)
            ->where('importPreview.summary.valid', 1)
            ->where('importPreview.summary.error', 1)
            ->where('importPreview.summary.duplicate', 1)
            ->where('importPreview.rows.0.status', 'valid')
            ->where('importPreview.rows.1.status', 'error')
            ->where('importPreview.rows.2.status', 'duplicate'));

    $token = session('opt_area_import.token');
    expect($token)->not->toBeNull();

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.import'), [
            'token' => $token,
            'duplicate_strategy' => 'skip',
        ])
        ->assertRedirect(route('opt-area-recap.index'));

    expect(OptAreaRecord::query()->count())->toBe(1)
        ->and((float) OptAreaRecord::query()->firstOrFail()->lss_light)->toBe(1.5);
});

test('error report can be downloaded from the active preview', function () {
    $context = optAreaContext();
    $file = optAreaCsv($context, [['LSS Ringan' => 'invalid']]);

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.preview'), ['file' => $file]);

    $token = session('opt_area_import.token');

    $this->actingAs($context['admin'])
        ->get(route('opt-area-recap.error-report', ['token' => $token]))
        ->assertOk()
        ->assertDownload('laporan-kesalahan-pendataan-opt.xlsx');
});

test('import update strategy refreshes an existing duplicate row', function () {
    $context = optAreaContext();
    $existing = OptAreaRecord::query()->create(optAreaPayload($context, [
        'lss_light' => 1,
    ]));
    $file = optAreaCsv($context, [['LSS Ringan' => '9']]);

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.preview'), ['file' => $file]);

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.import'), [
            'token' => session('opt_area_import.token'),
            'duplicate_strategy' => 'update',
        ])
        ->assertRedirect();

    expect(OptAreaRecord::query()->count())->toBe(1)
        ->and((float) $existing->fresh()->lss_light)->toBe(9.0)
        ->and(AuditLog::query()->where('action', 'opt_area.updated')->count())->toBe(1);
});

test('list supports search, sorting, and recap keeps units separate', function () {
    $context = optAreaContext();
    OptAreaRecord::query()->create(optAreaPayload($context));
    OptAreaRecord::query()->create(optAreaPayload($context, [
        'month' => 12,
        'area_unit' => 'm²',
        'lss_light' => 4,
    ]));

    $this->actingAs($context['admin'])
        ->get(route('opt-area-recap.index', [
            'search' => 'Wereng OPT Area',
            'sort' => 'lss_light',
            'direction' => 'desc',
        ]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('opt-area-recap/index')
            ->where('records.total', 2)
            ->where('filters.sort', 'lss_light'));

    $this->actingAs($context['admin'])
        ->get(route('opt-area-recap.index', ['sort' => 'invalid']))
        ->assertSessionHasErrors('sort');

    $this->actingAs($context['admin'])
        ->get(route('opt-area-recap.recap', ['group_by' => 'month']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('opt-area-recap/recap')
            ->where('groupBy', 'month')
            ->where('totalsByUnit', fn ($totals) => count($totals) === 2));
});

test('template download exposes all thirty columns', function () {
    $context = optAreaContext();

    $this->actingAs($context['admin'])
        ->get(route('opt-area-recap.template'))
        ->assertOk()
        ->assertDownload('templat-pendataan-luas-opt.xlsx');

    expect(OptAreaRecord::HEADERS)->toHaveCount(30);
});

test('binary xls upload is parsed and persisted', function () {
    $context = optAreaContext();
    $file = optAreaBinaryXls($context, ['LSS Ringan' => '1,5']);

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.preview'), ['file' => $file])
        ->assertRedirect(route('opt-area-recap.index'));

    $this->actingAs($context['admin'])
        ->get(route('opt-area-recap.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('importPreview.summary.total', 1)
            ->where('importPreview.summary.valid', 1)
            ->where('importPreview.rows.0.status', 'valid'));

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.import'), [
            'token' => session('opt_area_import.token'),
            'duplicate_strategy' => 'skip',
        ])
        ->assertRedirect(route('opt-area-recap.index'));

    expect(OptAreaRecord::query()->count())->toBe(1)
        ->and((float) OptAreaRecord::query()->firstOrFail()->lss_light)->toBe(1.5);
});

test('html and xlsx files renamed to xls are accepted', function () {
    $context = optAreaContext();
    $htmlFile = optAreaHtmlXls($context, [['LSS Ringan' => '2']]);

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.preview'), ['file' => $htmlFile])
        ->assertRedirect(route('opt-area-recap.index'));

    expect(session('opt_area_import.preview.summary.valid'))->toBe(1);

    $response = Spreadsheet::download(
        'renamed.xlsx',
        OptAreaRecord::HEADERS,
        [array_values(optAreaRowValues($context, ['LSS Ringan' => '3']))],
    );
    ob_start();
    $response->sendContent();
    $xlsxContents = (string) ob_get_clean();
    $xlsxFile = UploadedFile::fake()->createWithContent('pendataan-opt.xls', $xlsxContents);

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.preview'), ['file' => $xlsxFile])
        ->assertRedirect(route('opt-area-recap.index'));

    expect(session('opt_area_import.preview.summary.valid'))->toBe(1);
});

test('petugas can create data but cannot modify records owned by others', function () {
    $context = optAreaContext();
    $petugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'is_active' => true,
        'email_verified_at' => now(),
        'access_modules' => ['reporting'],
        'can_verify_reports' => false,
    ]);
    $verifier = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'is_active' => true,
        'email_verified_at' => now(),
        'access_modules' => ['reporting'],
        'can_verify_reports' => true,
    ]);
    $foreign = OptAreaRecord::query()->create(optAreaPayload($context, [
        'month' => 12,
    ]));

    $this->actingAs($petugas)
        ->post(route('opt-area-recap.store'), optAreaPayload($context))
        ->assertRedirect();

    expect(OptAreaRecord::query()->count())->toBe(2);

    $this->actingAs($petugas)
        ->get(route('opt-area-recap.edit', $foreign))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->put(route('opt-area-recap.update', $foreign), optAreaPayload($context, [
            'month' => 12,
            'lss_light' => 9,
        ]))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->delete(route('opt-area-recap.destroy', $foreign))
        ->assertForbidden();

    $this->actingAs($verifier)
        ->put(route('opt-area-recap.update', $foreign), optAreaPayload($context, [
            'month' => 12,
            'lss_light' => 9,
        ]))
        ->assertRedirect();

    expect((float) $foreign->fresh()->lss_light)->toBe(9.0);
});

test('creator can view, edit, update, and delete own record', function () {
    $context = optAreaContext();
    $petugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'is_active' => true,
        'email_verified_at' => now(),
        'access_modules' => ['reporting'],
        'can_verify_reports' => false,
    ]);

    $this->actingAs($petugas)
        ->post(route('opt-area-recap.store'), optAreaPayload($context))
        ->assertRedirect();

    $own = OptAreaRecord::query()->firstOrFail();

    $this->actingAs($petugas)
        ->get(route('opt-area-recap.show', $own))
        ->assertInertia(fn (Assert $page) => $page
            ->component('opt-area-recap/show')
            ->where('record.id', $own->id)
            ->where('canManage', true));

    $this->actingAs($petugas)
        ->get(route('opt-area-recap.edit', $own))
        ->assertInertia(fn (Assert $page) => $page
            ->component('opt-area-recap/create')
            ->where('record.id', $own->id));

    $this->actingAs($petugas)
        ->put(route('opt-area-recap.update', $own), optAreaPayload($context, [
            'lss_light' => 7,
        ]))
        ->assertRedirect();

    expect((float) $own->fresh()->lss_light)->toBe(7.0);

    $this->actingAs($petugas)
        ->delete(route('opt-area-recap.destroy', $own))
        ->assertRedirect();

    expect(OptAreaRecord::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'opt_area.deleted')->count())->toBe(1);
});

test('preview preloads master data instead of querying once per row', function () {
    $context = optAreaContext();
    $rows = [];

    for ($index = 0; $index < 60; $index++) {
        $rows[] = [
            'Bulan' => ($index % 12) + 1,
            'Tahun' => 2026 + intdiv($index, 12),
        ];
    }

    DB::enableQueryLog();
    DB::flushQueryLog();

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.preview'), ['file' => optAreaCsv($context, $rows)])
        ->assertRedirect(route('opt-area-recap.index'));

    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect(session('opt_area_import.preview.summary.valid'))->toBe(60)
        ->and(session('opt_area_import.preview.summary.error'))->toBe(0)
        ->and($queryCount)->toBeLessThan(30);
});

test('preview accepts commodity and opt target that are not linked in master', function () {
    $context = optAreaContext();
    $otherCommodity = Commodity::query()->create([
        'name' => 'Jagung OPT Area',
        'group_name' => 'Pangan',
        'is_active' => true,
    ]);

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.preview'), [
            'file' => optAreaCsv($context, [['Komoditas' => $otherCommodity->name]]),
        ])
        ->assertRedirect(route('opt-area-recap.index'));

    expect(session('opt_area_import.preview.summary.error'))->toBe(0)
        ->and(session('opt_area_import.preview.summary.valid'))->toBe(1)
        ->and(session('opt_area_import.preview.rows.0.status'))->toBe('valid');
});

test('import accepts unknown master values and creates them when persisting', function () {
    $context = optAreaContext();
    $file = optAreaCsv($context, [[
        'Kecamatan' => 'Kecamatan Baru OPT',
        'Desa' => 'Desa Baru OPT',
        'Komoditas' => 'Komoditas Baru OPT',
        'Kategori' => 'Hortikultura',
        'Jenis OPT' => 'OPT Baru',
        'LSS Ringan' => '3',
    ]]);

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.preview'), ['file' => $file])
        ->assertRedirect(route('opt-area-recap.index'));

    expect(session('opt_area_import.preview.summary.error'))->toBe(0)
        ->and(session('opt_area_import.preview.summary.valid'))->toBe(1);

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.import'), [
            'token' => session('opt_area_import.token'),
            'duplicate_strategy' => 'skip',
        ])
        ->assertRedirect(route('opt-area-recap.index'));

    $record = OptAreaRecord::query()->firstOrFail();

    expect($record->kecamatan->name)->toBe('Kecamatan Baru OPT')
        ->and($record->desa->name)->toBe('Desa Baru OPT')
        ->and($record->commodity->name)->toBe('Komoditas Baru OPT')
        ->and($record->commodity->group_name)->toBe('Hortikultura')
        ->and($record->optTarget->name)->toBe('OPT Baru')
        ->and((float) $record->lss_light)->toBe(3.0);
});

test('imported masters receive canonical unique codes without merging legacy rows', function () {
    $context = optAreaContext();
    $file = optAreaCsv($context, [
        [
            'Kecamatan' => 'Kecamatan Kode Unik',
            'Desa' => 'Desa Kode Unik',
            'Komoditas' => 'Komoditas Kode Unik',
            'Kategori' => 'Hortikultura',
            'Jenis OPT' => 'OPT Kode Unik',
            'LSS Ringan' => '1',
        ],
        [
            'Kecamatan' => 'Kecamatan Kode Unik',
            'Desa' => 'Desa Kode Unik',
            'Komoditas' => 'Komoditas Kedua Unik',
            'Kategori' => 'Hortikultura',
            'Jenis OPT' => 'OPT Kedua Unik',
            'LSS Ringan' => '2',
        ],
    ]);

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.preview'), ['file' => $file])
        ->assertRedirect(route('opt-area-recap.index'));

    expect(session('opt_area_import.preview.summary.valid'))->toBe(2);

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.import'), [
            'token' => session('opt_area_import.token'),
            'duplicate_strategy' => 'skip',
        ])
        ->assertRedirect(route('opt-area-recap.index'));

    $commodities = Commodity::query()
        ->whereIn('name', ['Komoditas Kode Unik', 'Komoditas Kedua Unik'])
        ->get();
    $targets = OptTarget::query()
        ->whereIn('name', ['OPT Kode Unik', 'OPT Kedua Unik'])
        ->get();

    expect($commodities)->toHaveCount(2)
        ->and($targets)->toHaveCount(2)
        ->and($commodities->pluck('code')->filter()->count())->toBe(2)
        ->and($commodities->pluck('code')->unique()->count())->toBe(2)
        ->and($targets->pluck('code')->filter()->count())->toBe(2)
        ->and($targets->pluck('code')->unique()->count())->toBe(2)
        ->and($commodities->every(fn ($item): bool => $item->group_name === 'Hortikultura' && $item->is_active))->toBeTrue()
        ->and($targets->every(fn ($item): bool => in_array($item->type, OptTarget::TYPES, true) && $item->is_active))->toBeTrue();
});

test('duplicate detection uses virtual master ids for repeated unknown values', function () {
    $context = optAreaContext();
    $overrides = [
        'Kecamatan' => 'Kecamatan Duplikat OPT',
        'Desa' => 'Desa Duplikat OPT',
        'Komoditas' => 'Komoditas Duplikat OPT',
        'Jenis OPT' => 'OPT Duplikat',
    ];
    $file = optAreaCsv($context, [
        [...$overrides, 'LSS Ringan' => '1'],
        [...$overrides, 'LSS Ringan' => '2'],
    ]);

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.preview'), ['file' => $file])
        ->assertRedirect(route('opt-area-recap.index'));

    expect(session('opt_area_import.preview.summary.total'))->toBe(2)
        ->and(session('opt_area_import.preview.summary.valid'))->toBe(1)
        ->and(session('opt_area_import.preview.summary.duplicate'))->toBe(1)
        ->and(session('opt_area_import.preview.rows.1.status'))->toBe('duplicate');
});

test('import accepts a hierarchy that is entirely absent from master', function () {
    $context = optAreaContext();
    $file = optAreaCsv($context, [[
        'Provinsi' => 'Provinsi Baru OPT',
        'Kab/Kota' => 'Kabupaten Baru OPT',
        'Kode Kabupaten' => '9999',
        'Kecamatan' => 'Kecamatan Hierarki Baru OPT',
        'Desa' => 'Desa Hierarki Baru OPT',
        'Komoditas' => 'Komoditas Hierarki Baru OPT',
        'Jenis OPT' => 'OPT Hierarki Baru',
        'LSS Ringan' => '4',
    ]]);

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.preview'), ['file' => $file])
        ->assertRedirect(route('opt-area-recap.index'));

    expect(session('opt_area_import.preview.summary.error'))->toBe(0)
        ->and(session('opt_area_import.preview.summary.valid'))->toBe(1);

    $this->actingAs($context['admin'])
        ->post(route('opt-area-recap.import'), [
            'token' => session('opt_area_import.token'),
            'duplicate_strategy' => 'skip',
        ])
        ->assertRedirect(route('opt-area-recap.index'));

    $record = OptAreaRecord::query()->firstOrFail();

    expect($record->provinsi->name)->toBe('Provinsi Baru OPT')
        ->and($record->kabupaten->name)->toBe('Kabupaten Baru OPT')
        ->and($record->kode_kabupaten)->toBe('9999')
        ->and($record->kecamatan->name)->toBe('Kecamatan Hierarki Baru OPT')
        ->and($record->desa->name)->toBe('Desa Hierarki Baru OPT')
        ->and($record->kecamatan->parent_id)->toBe($record->kabupaten->id)
        ->and($record->desa->parent_id)->toBe($record->kecamatan->id);
});
