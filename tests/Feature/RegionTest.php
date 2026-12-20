<?php

use App\Models\Region;
use App\Models\User;
use Illuminate\Http\UploadedFile;

function regionAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

function regionProvince(): Region
{
    return Region::create([
        'parent_id' => null,
        'level' => Region::LEVEL_PROVINSI,
        'code' => '63',
        'name' => 'Kalimantan Selatan',
        'is_active' => true,
    ]);
}

test('admin can create hierarchical regions', function () {
    $admin = regionAdmin();
    $province = regionProvince();

    $this->actingAs($admin)->post(route('regions.store'), [
        'level' => Region::LEVEL_KABUPATEN,
        'code' => '6301',
        'name' => 'Kabupaten Tanah Laut',
        'parent_id' => $province->id,
        'is_active' => true,
    ])->assertRedirect();

    $regency = Region::where('name', 'Kabupaten Tanah Laut')->firstOrFail();

    expect($regency->parent_id)->toBe($province->id)
        ->and($regency->level)->toBe(Region::LEVEL_KABUPATEN)
        ->and($regency->level_label)->toBe('Kabupaten/Kota');

    $this->actingAs($admin)->post(route('regions.store'), [
        'level' => Region::LEVEL_KECAMATAN,
        'name' => 'Kecamatan Pelaihari',
        'parent_id' => $regency->id,
        'is_active' => true,
    ])->assertRedirect();

    $district = Region::where('name', 'Kecamatan Pelaihari')->firstOrFail();

    expect($district->parent_id)->toBe($regency->id);

    $this->actingAs($admin)->post(route('regions.store'), [
        'level' => Region::LEVEL_DESA,
        'name' => 'Desa Sungai Riam',
        'parent_id' => $district->id,
        'is_active' => true,
    ])->assertRedirect();

    expect(Region::where('name', 'Desa Sungai Riam')->first()?->parent_id)->toBe($district->id);
});

test('region parent must match the level above it', function () {
    $admin = regionAdmin();
    $province = regionProvince();

    $this->actingAs($admin)->from(route('regions.index'))->post(route('regions.store'), [
        'level' => Region::LEVEL_KECAMATAN,
        'name' => 'Kecamatan Salah Induk',
        'parent_id' => $province->id,
        'is_active' => true,
    ])->assertSessionHasErrors(['parent_id']);

    expect(Region::where('name', 'Kecamatan Salah Induk')->exists())->toBeFalse();
});

test('region names are unique within the same parent', function () {
    $admin = regionAdmin();
    $province = regionProvince();

    Region::create([
        'parent_id' => $province->id,
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Kabupaten Banjar',
        'is_active' => true,
    ]);

    $this->actingAs($admin)->from(route('regions.index'))->post(route('regions.store'), [
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Kabupaten Banjar',
        'parent_id' => $province->id,
        'is_active' => true,
    ])->assertSessionHasErrors(['name']);
});

test('region with children cannot be deleted', function () {
    $admin = regionAdmin();
    $province = regionProvince();

    Region::create([
        'parent_id' => $province->id,
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Kabupaten Tapin',
        'is_active' => true,
    ]);

    $this->actingAs($admin)->delete(route('regions.destroy', $province));

    expect(Region::whereKey($province->id)->exists())->toBeTrue();
});

test('regions can be imported in any row order', function () {
    $admin = regionAdmin();

    $file = UploadedFile::fake()->createWithContent('wilayah.csv', implode("\n", [
        'Tingkat,Kode,Nama,Induk,Status',
        'Kabupaten/Kota,6301,Kabupaten Tanah Laut,Kalimantan Selatan,Aktif',
        'Provinsi,63,Kalimantan Selatan,,Aktif',
        'Kecamatan,6301010,Kecamatan Pelaihari,Kabupaten Tanah Laut,Aktif',
        'Desa,6301010001,Desa Sungai Riam,Kecamatan Pelaihari,Aktif',
    ]));

    $this->actingAs($admin)->post(route('regions.import'), [
        'file' => $file,
    ])->assertRedirect();

    $province = Region::where('level', Region::LEVEL_PROVINSI)->firstOrFail();
    $regency = Region::where('name', 'Kabupaten Tanah Laut')->firstOrFail();
    $district = Region::where('name', 'Kecamatan Pelaihari')->firstOrFail();
    $village = Region::where('name', 'Desa Sungai Riam')->firstOrFail();

    expect($province->parent_id)->toBeNull()
        ->and($regency->parent_id)->toBe($province->id)
        ->and($district->parent_id)->toBe($regency->id)
        ->and($village->parent_id)->toBe($district->id);
});

test('petugas cannot manage regions', function () {
    $petugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($petugas)->get(route('regions.index'))->assertForbidden();
});
