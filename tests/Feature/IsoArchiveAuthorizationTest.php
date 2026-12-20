<?php

use App\Models\IsoPersonnel;
use App\Models\IsoRecordArchive;
use App\Models\IsoSample;
use App\Models\IsoTestMethod;
use App\Models\IsoTestRecord;
use App\Models\IsoTestRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

/**
 * @return array{0: User, 1: IsoPersonnel}
 */
function isoD4Actor(string $name, string $position): array
{
    $user = User::factory()->create([
        'name' => $name,
        'role' => User::ROLE_PETUGAS,
        'is_active' => true,
        'email_verified_at' => now(),
        'access_modules' => ['iso'],
    ]);
    $personnel = IsoPersonnel::query()->create([
        'user_id' => $user->id,
        'name' => $name,
        'employee_number' => 'D4-'.uniqid(),
        'position' => $position,
        'is_active' => true,
    ]);

    return [$user, $personnel];
}

/**
 * @return array{0: IsoTestRequest, 1: IsoTestRecord, 2: IsoRecordArchive}
 */
function isoD4Archive(User $owner, IsoPersonnel $ownerPersonnel, IsoPersonnel $analyst, string $recordType = IsoRecordArchive::TYPE_LHU): array
{
    $suffix = uniqid();
    $request = IsoTestRequest::query()->create([
        'request_number' => 'D4-'.$suffix,
        'customer_name' => 'Pelanggan D4',
        'received_on' => today(),
        'test_method' => 'Metode D4',
        'status' => IsoTestRequest::STATUS_LHU_ISSUED,
        'created_by' => $owner->id,
        'lhu_prepared_by_personnel_id' => $ownerPersonnel->id,
    ]);
    $sample = IsoSample::query()->create([
        'iso_test_request_id' => $request->id,
        'sample_code' => 'SMP-D4-'.$suffix,
        'sample_name' => 'Sampel D4',
    ]);
    $method = IsoTestMethod::query()->create([
        'code' => 'MET-D4-'.$suffix,
        'name' => 'Metode D4',
        'revision' => '01',
        'is_active' => true,
    ]);
    $record = IsoTestRecord::query()->create([
        'iso_sample_id' => $sample->id,
        'iso_test_method_id' => $method->id,
        'analyst_personnel_id' => $analyst->id,
        'status' => IsoTestRecord::STATUS_APPROVED,
    ]);
    $archive = IsoRecordArchive::query()->create([
        'iso_test_request_id' => $request->id,
        'iso_test_record_id' => $record->id,
        'record_type' => $recordType,
        'file_path' => 'iso-17025/arsip/d4-'.$suffix.'.pdf',
        'original_name' => 'arsip.pdf',
        'version' => 1,
        'uploaded_by' => $owner->id,
    ]);
    Storage::disk('local')->put($archive->file_path, 'arsip');

    return [$request, $record, $archive];
}

test('an unrelated coordinator cannot download or preview another request archive', function () {
    [$owner, $ownerPersonnel] = isoD4Actor('Koordinator Arsip Pemilik', 'koordinator_administrasi');
    [$outsider] = isoD4Actor('Koordinator Arsip Lain', 'koordinator_administrasi');
    [, $ownerAnalystPersonnel] = isoD4Actor('Analis Pemilik Arsip', 'analis');
    [, , $archive] = isoD4Archive($owner, $ownerPersonnel, $ownerAnalystPersonnel);

    $this->actingAs($outsider);
    $this->get(route('iso-17025.record-archives.download', $archive))->assertForbidden();
    $this->get(route('iso-17025.record-archives.preview', $archive))->assertForbidden();

    $this->actingAs($owner);
    $this->get(route('iso-17025.record-archives.download', $archive))->assertOk();
    $this->get(route('iso-17025.record-archives.preview', $archive))->assertOk();
});

test('an analyst can only open worksheets they are assigned to', function () {
    [$owner, $ownerPersonnel] = isoD4Actor('Admin Arsip Worksheet', 'koordinator_administrasi');
    [$analyst, $analystPersonnel] = isoD4Actor('Analis Worksheet', 'analis');
    [, , $ownedArchive] = isoD4Archive($owner, $ownerPersonnel, $analystPersonnel, IsoRecordArchive::TYPE_WORKSHEET);
    [, , $foreignArchive] = isoD4Archive($owner, $ownerPersonnel, IsoPersonnel::query()->create([
        'name' => 'Analis Lain',
        'employee_number' => 'D4-'.uniqid(),
        'position' => 'analis',
        'is_active' => true,
    ]), IsoRecordArchive::TYPE_WORKSHEET);

    $this->actingAs($analyst);
    $this->get(route('iso-17025.record-archives.download', $ownedArchive))->assertOk();
    $this->get(route('iso-17025.record-archives.download', $foreignArchive))->assertForbidden();
});

test('admin retains archive access and a missing file stays a 404', function () {
    [$owner, $ownerPersonnel] = isoD4Actor('Pemilik Arsip Admin', 'koordinator_administrasi');
    [, $analystPersonnel] = isoD4Actor('Analis Arsip Admin', 'analis');
    [, , $archive] = isoD4Archive($owner, $ownerPersonnel, $analystPersonnel);

    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $this->actingAs($admin)
        ->get(route('iso-17025.record-archives.download', $archive))
        ->assertOk();

    Storage::disk('local')->delete($archive->file_path);
    $this->actingAs($owner)
        ->get(route('iso-17025.record-archives.download', $archive))
        ->assertNotFound();
});

test('an unrelated analyst cannot upload a worksheet to another request', function () {
    [$requestOwner, $requestOwnerPersonnel] = isoD4Actor('Pemilik Permohonan Worksheet', 'koordinator_administrasi');
    [$assignedAnalyst, $assignedAnalystPersonnel] = isoD4Actor('Analis Penanggung Worksheet', 'analis');
    [$outsiderAnalyst] = isoD4Actor('Analis Asing Worksheet', 'analis');
    [, $record, $archive] = isoD4Archive(
        $requestOwner,
        $requestOwnerPersonnel,
        $assignedAnalystPersonnel,
        IsoRecordArchive::TYPE_WORKSHEET,
    );

    $url = route('iso-17025.test-records.archives.store', $record);

    $this->actingAs($outsiderAnalyst)
        ->post($url, [
            'pdf_file' => UploadedFile::fake()->create('worksheet-asing.pdf', 20, 'application/pdf'),
        ])
        ->assertForbidden();

    expect($record->archives()->where('record_type', IsoRecordArchive::TYPE_WORKSHEET)->count())->toBe(1)
        ->and($archive->refresh()->version)->toBe(1);

    $this->actingAs($assignedAnalyst)
        ->post($url, [
            'pdf_file' => UploadedFile::fake()->create('worksheet-pemilik.pdf', 20, 'application/pdf'),
        ])
        ->assertRedirect();

    expect(IsoRecordArchive::query()->where('iso_test_record_id', $record->id)->max('version'))->toBe(2);

    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $this->actingAs($admin)
        ->post($url, [
            'pdf_file' => UploadedFile::fake()->create('worksheet-admin.pdf', 20, 'application/pdf'),
        ])
        ->assertRedirect();

    expect(IsoRecordArchive::query()->where('iso_test_record_id', $record->id)->max('version'))->toBe(3);
});

test('an unrelated coordinator cannot upload a document to another request', function () {
    [$owner, $ownerPersonnel] = isoD4Actor('Pemilik Dokumen Arsip', 'koordinator_administrasi');
    [$outsider] = isoD4Actor('Koordinator Dokumen Asing', 'koordinator_administrasi');
    [, $analystPersonnel] = isoD4Actor('Analis Dokumen Arsip', 'analis');
    [$request] = isoD4Archive($owner, $ownerPersonnel, $analystPersonnel);

    $url = route('iso-17025.test-requests.archives.store', [$request, IsoRecordArchive::TYPE_LHU]);

    $this->actingAs($outsider)
        ->post($url, [
            'pdf_file' => UploadedFile::fake()->create('lhu-asing.pdf', 20, 'application/pdf'),
        ])
        ->assertForbidden();

    expect($request->archives()->where('record_type', IsoRecordArchive::TYPE_LHU)->count())->toBe(1);

    $this->actingAs($owner)
        ->post($url, [
            'pdf_file' => UploadedFile::fake()->create('lhu-pemilik.pdf', 20, 'application/pdf'),
        ])
        ->assertRedirect();

    expect($request->archives()->where('record_type', IsoRecordArchive::TYPE_LHU)->count())->toBe(2)
        ->and(IsoRecordArchive::query()->where('iso_test_request_id', $request->id)
            ->where('record_type', IsoRecordArchive::TYPE_LHU)
            ->latest('id')->firstOrFail()->uploaded_by)->toBe($owner->id);

    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $this->actingAs($admin)
        ->post($url, [
            'pdf_file' => UploadedFile::fake()->create('lhu-admin.pdf', 20, 'application/pdf'),
        ])
        ->assertRedirect();

    expect($request->archives()->where('record_type', IsoRecordArchive::TYPE_LHU)->count())->toBe(3)
        ->and(IsoRecordArchive::query()->where('iso_test_request_id', $request->id)
            ->where('record_type', IsoRecordArchive::TYPE_LHU)
            ->latest('id')->firstOrFail()->uploaded_by)->toBe($admin->id);
});
