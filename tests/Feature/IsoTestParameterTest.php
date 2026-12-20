<?php

use App\Models\IsoPersonnel;
use App\Models\IsoTestParameter;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function parameterTestAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

function parameterTestAnalyst(): IsoPersonnel
{
    return IsoPersonnel::query()->create([
        'name' => 'Analis Parameter Uji',
        'position' => 'analis',
        'is_active' => true,
    ]);
}

function parameterTestRecord(string $code = 'PARAM-01'): IsoTestParameter
{
    return IsoTestParameter::query()->create([
        'code' => $code,
        'name' => 'Parameter '.$code,
        'unit' => 'CFU/g',
        'method' => 'Metode '.$code,
        'instruction_number' => 'IK-'.$code,
        'is_active' => true,
    ]);
}

test('halaman parameter pengujian hanya menampilkan daftar parameter', function () {
    $this->withoutVite();

    $parameter = parameterTestRecord();

    $this->actingAs(parameterTestAdmin())
        ->get(route('iso-17025.test-parameters.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/test-parameters/index')
            ->where('parameters.data.0.code', $parameter->code)
            ->where('parameters.data.0.name', $parameter->name)
            ->missing('analysts'));
});

test('form tambah parameter tersedia pada halaman create terpisah', function () {
    $this->withoutVite();

    $analyst = parameterTestAnalyst();

    $this->actingAs(parameterTestAdmin())
        ->get(route('iso-17025.test-parameters.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/test-parameters/create')
            ->where('analysts.0.id', $analyst->id)
            ->where('analysts.0.name', $analyst->name));
});

test('parameter baru disimpan tanpa menyimpan berkas sebagai kolom dan kembali ke daftar', function () {
    $this->withoutVite();
    Storage::fake('local');

    $analyst = parameterTestAnalyst();

    $this->actingAs(parameterTestAdmin())
        ->post(route('iso-17025.test-parameters.store'), [
            'code' => 'PARAM-BARU',
            'name' => 'Parameter Baru',
            'unit' => 'CFU/g',
            'method' => 'SNI 01',
            'instruction_number' => 'IK/LAB/01',
            'work_form' => 'Formulir Kerja 01',
            'work_form_file' => UploadedFile::fake()->create('formulir.pdf', 20, 'application/pdf'),
            'default_analyst_personnel_id' => $analyst->id,
            'is_active' => '1',
        ])
        ->assertRedirect(route('iso-17025.test-parameters.index'));

    $parameter = IsoTestParameter::query()->where('code', 'PARAM-BARU')->firstOrFail();
    expect($parameter->name)->toBe('Parameter Baru')
        ->and($parameter->work_form_path)->not->toBeNull()
        ->and($parameter->default_analyst_personnel_id)->toBe($analyst->id)
        ->and(Storage::disk('local')->exists($parameter->work_form_path))->toBeTrue();
});

test('halaman edit menampilkan nilai parameter dan pembaruan kembali ke daftar', function () {
    $this->withoutVite();

    $parameter = parameterTestRecord('PARAM-EDIT');
    $analyst = parameterTestAnalyst();

    $this->actingAs(parameterTestAdmin())
        ->get(route('iso-17025.test-parameters.edit', $parameter))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/test-parameters/edit')
            ->where('parameter.id', $parameter->id)
            ->where('parameter.code', 'PARAM-EDIT')
            ->where('parameter.unit', 'CFU/g'));

    $this->actingAs(parameterTestAdmin())
        ->put(route('iso-17025.test-parameters.update', $parameter), [
            'code' => 'PARAM-EDIT',
            'name' => 'Parameter Edit',
            'unit' => 'mg/kg',
            'default_analyst_personnel_id' => $analyst->id,
            'is_active' => '0',
        ])
        ->assertRedirect(route('iso-17025.test-parameters.index'));

    expect($parameter->refresh()->name)->toBe('Parameter Edit')
        ->and($parameter->unit)->toBe('mg/kg')
        ->and($parameter->is_active)->toBeFalse()
        ->and($parameter->default_analyst_personnel_id)->toBe($analyst->id);
});

test('halaman create dan edit parameter hanya untuk koordinator teknis', function () {
    $this->withoutVite();

    $parameter = parameterTestRecord();
    $petugas = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'is_active' => true,
        'email_verified_at' => now(),
        'access_modules' => ['iso'],
    ]);

    $this->actingAs($petugas)
        ->get(route('iso-17025.test-parameters.create'))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->get(route('iso-17025.test-parameters.edit', $parameter))
        ->assertForbidden();
});
