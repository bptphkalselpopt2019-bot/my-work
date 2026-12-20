<?php

use App\Models\Commodity;
use App\Models\IsoPersonnel;
use App\Models\IsoTestParameter;
use App\Models\OptAreaRecord;
use App\Models\OptTarget;
use App\Models\Pesticide;
use App\Models\PesticideCategory;
use App\Models\Procurement;
use App\Models\Region;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function e5fAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

/** @return array<string, mixed> */
function e5fAreaContext(): array
{
    $provinsi = Region::query()->create([
        'level' => Region::LEVEL_PROVINSI,
        'name' => 'E5F Provinsi '.Str::random(5),
        'code' => 'E5F'.Str::random(3),
        'is_active' => true,
    ]);
    $kabupaten = Region::query()->create([
        'parent_id' => $provinsi->id,
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'E5F Kabupaten '.Str::random(5),
        'code' => 'E5FK'.Str::random(3),
        'is_active' => true,
    ]);
    $kecamatan = Region::query()->create([
        'parent_id' => $kabupaten->id,
        'level' => Region::LEVEL_KECAMATAN,
        'name' => 'E5F Kecamatan '.Str::random(5),
        'is_active' => true,
    ]);
    $desa = Region::query()->create([
        'parent_id' => $kecamatan->id,
        'level' => Region::LEVEL_DESA,
        'name' => 'E5F Desa '.Str::random(5),
        'is_active' => true,
    ]);
    $commodity = Commodity::query()->create([
        'code' => 'E5FC'.Str::random(5),
        'name' => 'E5F Komoditas '.Str::random(5),
        'group_name' => 'Pangan',
        'is_active' => true,
    ]);
    $target = OptTarget::query()->create([
        'name' => 'E5F OPT '.Str::random(5),
        'type' => 'Hama',
        'is_active' => true,
    ]);
    $commodity->optTargets()->attach($target);

    return compact('provinsi', 'kabupaten', 'kecamatan', 'desa', 'commodity', 'target');
}

/** @param array<string, mixed> $context */
function e5fAreaPayload(array $context, array $overrides = []): array
{
    $payload = array_replace(array_fill_keys(OptAreaRecord::NUMERIC_FIELDS, null), [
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
    ], $overrides);

    foreach (OptAreaRecord::NUMERIC_FIELDS as $field) {
        if ($payload[$field] === '') {
            $payload[$field] = null;
        }
    }

    return $payload;
}

test('pengadaan menolak pestisida nonaktif meski dipaksa lewat POST', function () {
    $this->withoutVite();
    $admin = e5fAdmin();
    $category = PesticideCategory::query()->create([
        'code' => 'E5F-'.Str::random(5),
        'name' => 'E5F Kategori '.Str::random(5),
        'is_active' => true,
    ]);
    $pesticide = Pesticide::query()->create([
        'code' => 'E5FP'.Str::random(6),
        'trade_name' => 'E5F Pestisida Nonaktif',
        'active_ingredient' => 'Bahan aktif',
        'category_id' => $category->id,
        'inventory_type' => 'bahan_lain',
        'unit' => 'L',
        'min_stock' => 0,
        'is_active' => false,
    ]);

    $this->actingAs($admin)
        ->get(route('procurements.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('bridage/procurements/form')
            ->where('pesticides', []));

    $this->actingAs($admin)
        ->post(route('procurements.store'), [
            'date' => now()->toDateString(),
            'requirement' => 'Kebutuhan uji',
            'source' => 'APBD',
            'supplier' => 'Penyedia uji',
            'document_number' => 'E5F-'.Str::random(5),
            'budget_amount' => 1000,
            'action' => 'draft',
            'items' => [[
                'pesticide_id' => $pesticide->id,
                'quantity' => 1,
                'unit' => 'L',
                'unit_price' => 100,
            ]],
        ])
        ->assertSessionHasErrors('items.0.pesticide_id');

    expect(Procurement::query()->count())->toBe(0);
});

test('parameter uji menolak analis nonaktif meski dipaksa lewat POST', function () {
    $this->withoutVite();
    $admin = e5fAdmin();
    $analyst = IsoPersonnel::query()->create([
        'name' => 'E5F Analis Nonaktif',
        'position' => 'analis',
        'is_active' => false,
    ]);

    $this->actingAs($admin)
        ->get(route('iso-17025.test-parameters.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/test-parameters/create')
            ->where('analysts', []));

    $this->actingAs($admin)
        ->post(route('iso-17025.test-parameters.store'), [
            'code' => 'E5F-PARAM-'.Str::random(5),
            'name' => 'Parameter E5F',
            'unit' => 'CFU/g',
            'method' => 'SNI',
            'instruction_number' => 'IK/E5F',
            'default_analyst_personnel_id' => $analyst->id,
            'is_active' => '1',
        ])
        ->assertSessionHasErrors('default_analyst_personnel_id');

    expect(IsoTestParameter::query()->count())->toBe(0);
});

test('parameter lama dengan analis yang sudah nonaktif tetap bisa diperbarui', function () {
    $this->withoutVite();
    $admin = e5fAdmin();
    $analyst = IsoPersonnel::query()->create([
        'name' => 'E5F Analis Historis',
        'position' => 'analis',
        'is_active' => true,
    ]);
    $parameter = IsoTestParameter::query()->create([
        'code' => 'E5F-PARAM-'.Str::random(5),
        'name' => 'Parameter historis',
        'unit' => 'CFU/g',
        'default_analyst_personnel_id' => $analyst->id,
        'is_active' => true,
    ]);
    $analyst->update(['is_active' => false]);

    $this->actingAs($admin)
        ->put(route('iso-17025.test-parameters.update', $parameter), [
            'code' => $parameter->code,
            'name' => 'Parameter historis diperbarui',
            'unit' => 'CFU/g',
            'default_analyst_personnel_id' => $analyst->id,
            'is_active' => '1',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('iso-17025.test-parameters.index'));

    expect($parameter->fresh()->name)->toBe('Parameter historis diperbarui');
    expect((int) $parameter->fresh()->default_analyst_personnel_id)->toBe($analyst->id);
});

test('pendataan OPT lama tetap bisa diedit saat komoditas dan OPT sudah nonaktif', function () {
    $this->withoutVite();
    $admin = e5fAdmin();
    $context = e5fAreaContext();

    $this->actingAs($admin)
        ->post(route('opt-area-recap.store'), e5fAreaPayload($context))
        ->assertRedirect();

    $record = OptAreaRecord::query()->sole();
    $context['commodity']->update(['is_active' => false]);
    $context['target']->update(['is_active' => false]);

    $this->actingAs($admin)
        ->put(route('opt-area-recap.update', $record), e5fAreaPayload($context, ['lss_light' => 7.5]))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $record->refresh();
    expect((int) $record->commodity_id)->toBe($context['commodity']->id)
        ->and((int) $record->opt_target_id)->toBe($context['target']->id)
        ->and((string) $record->lss_light)->toBe('7.50');
});

test('edit pendataan OPT tidak boleh memakai master nonaktif yang bukan referensi asal', function () {
    $this->withoutVite();
    $admin = e5fAdmin();
    $context = e5fAreaContext();
    $foreign = Commodity::query()->create([
        'code' => 'E5FX'.Str::random(5),
        'name' => 'E5F Komoditas Asing',
        'group_name' => 'Pangan',
        'is_active' => false,
    ]);

    $this->actingAs($admin)
        ->post(route('opt-area-recap.store'), e5fAreaPayload($context))
        ->assertRedirect();

    $record = OptAreaRecord::query()->sole();

    $this->actingAs($admin)
        ->put(route('opt-area-recap.update', $record), e5fAreaPayload($context, ['commodity_id' => $foreign->id]))
        ->assertSessionHasErrors('commodity_id');

    expect((int) $record->fresh()->commodity_id)->toBe($context['commodity']->id);
});

test('impor pendataan OPT menolak master nonaktif alih-alih mengaktifkannya ulang', function () {
    $admin = e5fAdmin();
    $commodityName = 'E5F Komoditas Impor '.Str::random(5);
    $targetName = 'E5F OPT Impor '.Str::random(5);
    $commodity = Commodity::query()->create([
        'code' => 'E5FI'.Str::random(5),
        'name' => $commodityName,
        'group_name' => 'Pangan',
        'is_active' => false,
    ]);
    $target = OptTarget::query()->create([
        'name' => $targetName,
        'type' => 'Hama',
        'is_active' => false,
    ]);

    $row = array_fill_keys(OptAreaRecord::HEADERS, '');
    $row['Provinsi'] = 'E5F Impor Provinsi';
    $row['Kab/Kota'] = 'E5F Impor Kabupaten';
    $row['Kode Kabupaten'] = 'E5FI';
    $row['Kecamatan'] = 'E5F Impor Kecamatan';
    $row['Desa'] = 'E5F Impor Desa';
    $row['Bulan'] = 'November';
    $row['Tahun'] = '2026';
    $row['Periode'] = 'I';
    $row['Kategori'] = 'Pangan';
    $row['Komoditas'] = $commodityName;
    $row['Satuan'] = 'Ha';
    $row['Jenis OPT'] = $targetName;
    $row['LSS Ringan'] = '1';

    $lines = [implode(',', OptAreaRecord::HEADERS)];
    $lines[] = implode(',', array_map(
        fn ($value) => '"'.str_replace('"', '""', (string) $value).'"',
        array_values($row),
    ));
    $file = UploadedFile::fake()->createWithContent('e5f-import.csv', implode("\n", $lines));

    $this->actingAs($admin)
        ->post(route('opt-area-recap.preview'), ['file' => $file])
        ->assertRedirect(route('opt-area-recap.index'));

    expect((int) (session('opt_area_import.preview.summary.valid') ?? 0))->toBe(0)
        ->and((int) (session('opt_area_import.preview.summary.error') ?? 0))->toBe(1);

    $this->actingAs($admin)
        ->post(route('opt-area-recap.import'), [
            'token' => session('opt_area_import.token'),
            'duplicate_strategy' => 'skip',
        ])
        ->assertRedirect(route('opt-area-recap.index'));

    expect((bool) $commodity->fresh()->is_active)->toBeFalse()
        ->and((bool) $target->fresh()->is_active)->toBeFalse()
        ->and(OptAreaRecord::query()->count())->toBe(0);
});
