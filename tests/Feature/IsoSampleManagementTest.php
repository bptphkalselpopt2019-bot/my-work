<?php

use App\Models\AuditLog;
use App\Models\Commodity;
use App\Models\IsoPersonnel;
use App\Models\IsoReagent;
use App\Models\IsoSample;
use App\Models\IsoTestMethod;
use App\Models\IsoTestParameter;
use App\Models\IsoTestRecord;
use App\Models\IsoTestRequest;
use App\Models\Region;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

function isoSampleTestContext(): array
{
    $user = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'is_active' => true,
        'email_verified_at' => now(),
        'access_modules' => ['iso'],
    ]);
    $receiver = IsoPersonnel::query()->create([
        'user_id' => $user->id,
        'name' => 'Petugas Penerima Sampel',
        'position' => 'pelayanan_konsumen',
        'is_active' => true,
    ]);
    $province = Region::query()->create([
        'level' => Region::LEVEL_PROVINSI,
        'name' => 'Provinsi Sampel',
        'is_active' => true,
    ]);
    $kabupaten = Region::query()->create([
        'parent_id' => $province->id,
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Kabupaten Sampel',
        'is_active' => true,
    ]);
    $commodity = Commodity::query()->create([
        'name' => 'Komoditas Sampel',
        'group_name' => 'Pangan',
        'is_active' => true,
    ]);
    $method = IsoTestMethod::query()->create([
        'code' => 'MET-ISO-01',
        'name' => 'Metode Uji Sampel',
        'revision' => '01',
        'is_active' => true,
    ]);
    $reagent = IsoReagent::query()->create([
        'code' => 'REA-ISO-01',
        'name' => 'Reagen Uji Sampel',
        'specification' => 'PA',
        'is_active' => true,
    ]);
    $parameter = IsoTestParameter::query()->create([
        'code' => 'PAR-ISO-01',
        'name' => 'Parameter Uji Sampel',
        'method' => $method->name,
        'is_active' => true,
    ]);

    return compact('user', 'receiver', 'province', 'kabupaten', 'commodity', 'method', 'reagent', 'parameter');
}

function createIsoSampleRecord(array $context, string $status = IsoTestRequest::STATUS_PENDING_REVIEW): IsoSample
{
    $request = IsoTestRequest::query()->create([
        'request_number' => 'PU/'.now()->format('Y/m').'/'.fake()->unique()->numerify('####'),
        'customer_name' => 'Pemohon Sampel',
        'customer_contact' => '08123456789',
        'customer_address' => 'Alamat Pemohon',
        'received_on' => '2026-11-12',
        'received_by_personnel_id' => $context['receiver']->id,
        'test_method' => 'Metode pengujian',
        'status' => $status,
        'created_by' => $context['user']->id,
    ]);
    $sample = $request->samples()->create([
        'sample_code' => 'SMP/'.now()->format('Y/m').'/'.fake()->unique()->numerify('####'),
        'sample_name' => 'Sampel Cabai',
        'sample_type' => 'Tanaman',
        'sample_condition' => 'Baik',
        'sample_count' => 1,
        'commodity_id' => $context['commodity']->id,
        'sampling_region_id' => $context['kabupaten']->id,
        'sampling_location_detail' => 'Lahan Utara',
    ]);
    $request->events()->create([
        'stage' => 'permohonan',
        'action' => 'Sampel diterima',
        'description' => 'Sampel masuk ke laboratorium.',
        'user_id' => $context['user']->id,
        'personnel_id' => $context['receiver']->id,
    ]);

    return $sample;
}

test('one test request registers multiple samples with independent generated codes', function () {
    $context = isoSampleTestContext();
    $payload = [
        'customer_name' => 'Pemohon Multi Sampel',
        'customer_contact' => '08123456789',
        'customer_address' => 'Alamat Pemohon',
        'received_on' => '2026-11-12',
        'target_completion_on' => '2026-11-20',
        'received_by_personnel_id' => $context['receiver']->id,
        'samples' => [
            [
                'sample_name' => 'Sampel Cabai A',
                'sample_type' => 'Tanaman',
                'sample_condition' => 'Baik',
                'sample_count' => 2,
                'commodity_id' => $context['commodity']->id,
                'sampling_region_id' => $context['kabupaten']->id,
                'sampling_location_detail' => 'Lahan Utara',
                'parameter_ids' => [$context['parameter']->id],
            ],
            [
                'sample_name' => 'Sampel Cabai B',
                'sample_type' => 'Tanaman',
                'sample_condition' => 'Perlu pendinginan',
                'sample_count' => 1,
                'commodity_id' => $context['commodity']->id,
                'sampling_region_id' => $context['kabupaten']->id,
                'sampling_location_detail' => 'Lahan Selatan',
                'parameter_ids' => [$context['parameter']->id],
            ],
        ],
    ];

    $this->actingAs($context['user'])
        ->post(route('iso-17025.test-requests.store'), $payload)
        ->assertRedirect();

    $request = IsoTestRequest::query()->firstOrFail();
    $samples = $request->samples()->orderBy('id')->get();

    expect($samples)->toHaveCount(2)
        ->and($samples->pluck('sample_code')->unique())->toHaveCount(2)
        ->and($samples->pluck('sample_code')->every(fn (string $code) => str_starts_with($code, 'SMP/')))->toBeTrue()
        ->and($request->customer_name)->toBe('Pemohon Multi Sampel')
        ->and($request->received_by_personnel_id)->toBe($context['receiver']->id);
    expect(IsoTestRecord::query()->whereIn('iso_sample_id', $samples->pluck('id'))->count())->toBe(2)
        ->and($samples->every(fn (IsoSample $sample) => $sample->parameters()->pluck('iso_test_parameters.id')->all() === [$context['parameter']->id]))->toBeTrue()
        ->and($request->target_completion_on->format('Y-m-d'))->toBe('2026-11-27');

    $this->assertDatabaseHas('iso_test_request_events', [
        'iso_test_request_id' => $request->id,
        'action' => 'Permohonan diterima',
    ]);
});

test('sample register filters and displays linked request details and history', function () {
    $context = isoSampleTestContext();
    $sample = createIsoSampleRecord($context);

    $this->actingAs($context['user'])
        ->get(route('iso-17025.samples.index', [
            'search' => $sample->sample_code,
            'status' => IsoTestRequest::STATUS_PENDING_REVIEW,
            'commodity_id' => $context['commodity']->id,
            'from' => '2026-11-01',
            'to' => '2026-11-30',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/samples/index')
            ->where('samples.total', 1)
            ->where('samples.data.0.sample_code', $sample->sample_code)
            ->where('samples.data.0.customer_name', 'Pemohon Sampel'));

    $this->actingAs($context['user'])
        ->get(route('iso-17025.samples.show', $sample))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/samples/show')
            ->where('sample.sample_code', $sample->sample_code)
            ->where('testRequest.customer_name', 'Pemohon Sampel')
            ->where('testRequest.status', IsoTestRequest::STATUS_PENDING_REVIEW)
            ->where('events.0.action', 'Sampel diterima'));
});

test('sample and shared request data can be edited before review and create an audit event', function () {
    $context = isoSampleTestContext();
    $sample = createIsoSampleRecord($context);
    $newCommodity = Commodity::query()->create([
        'name' => 'Komoditas Sampel Baru',
        'group_name' => 'Pangan',
        'is_active' => true,
    ]);

    $this->actingAs($context['user'])
        ->patch(route('iso-17025.samples.update', $sample), [
            'customer_name' => 'Pemohon Diperbarui',
            'customer_contact' => '08987654321',
            'customer_address' => 'Alamat Baru',
            'received_on' => '2026-11-13',
            'target_completion_on' => '2026-11-21',
            'received_by_personnel_id' => $context['receiver']->id,
            'test_method' => 'Metode pengujian baru',
            'test_parameters' => 'Parameter A',
            'notes' => 'Catatan baru',
            'sample_name' => 'Sampel Cabai Diperbarui',
            'sample_type' => 'Daun',
            'sample_condition' => 'Terkemas baik',
            'sample_count' => 3,
            'commodity_id' => $newCommodity->id,
            'sampling_region_id' => $context['kabupaten']->id,
            'sampling_location_detail' => 'Lahan Barat',
        ])
        ->assertRedirect(route('iso-17025.samples.show', $sample));

    $sample->refresh();
    $sample->testRequest->refresh();
    expect($sample->sample_name)->toBe('Sampel Cabai Diperbarui')
        ->and($sample->commodity_id)->toBe($newCommodity->id)
        ->and($sample->testRequest->customer_name)->toBe('Pemohon Diperbarui')
        ->and($sample->testRequest->received_on->format('Y-m-d'))->toBe('2026-11-13');

    $this->assertDatabaseHas('iso_test_request_events', [
        'iso_test_request_id' => $sample->iso_test_request_id,
        'action' => 'Data sampel diperbarui',
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'iso_sample.updated',
        'model_id' => $sample->id,
    ]);
    expect(AuditLog::query()->where('action', 'iso_test_request.updated')->exists())->toBeTrue();

    $sample->testRequest->update(['status' => IsoTestRequest::STATUS_REVIEWED]);
    $this->actingAs($context['user'])
        ->patch(route('iso-17025.samples.update', $sample), [])
        ->assertForbidden();
});

test('sample registration rejects inactive master data', function () {
    $context = isoSampleTestContext();
    $inactiveCommodity = Commodity::query()->create([
        'name' => 'Komoditas Nonaktif Sampel',
        'group_name' => 'Pangan',
        'is_active' => false,
    ]);
    $inactiveRegion = Region::query()->create([
        'parent_id' => $context['kabupaten']->id,
        'level' => Region::LEVEL_KECAMATAN,
        'name' => 'Kecamatan Nonaktif Sampel',
        'is_active' => false,
    ]);
    $inactiveParameter = IsoTestParameter::query()->create([
        'code' => 'PAR-NONAKTIF',
        'name' => 'Parameter Nonaktif',
        'is_active' => false,
    ]);

    $this->actingAs($context['user'])
        ->from(route('iso-17025.test-requests.create'))
        ->post(route('iso-17025.test-requests.store'), [
            'customer_name' => 'Pemohon Uji',
            'received_on' => '2026-11-12',
            'test_method' => 'Metode uji',
            'received_by_personnel_id' => $context['receiver']->id,
            'samples' => [[
                'sample_name' => 'Sampel Uji',
                'sample_type' => 'Tanaman',
                'sample_count' => 1,
                'commodity_id' => $inactiveCommodity->id,
                'sampling_region_id' => $inactiveRegion->id,
                'parameter_ids' => [$inactiveParameter->id],
            ]],
        ])
        ->assertSessionHasErrors([
            'samples.0.commodity_id',
            'samples.0.sampling_region_id',
            'samples.0.parameter_ids.0',
        ]);
});

test('sample migration backfills existing request data before removing legacy sample columns', function () {
    $migration = require database_path('migrations/2026_11_14_000004_create_iso_samples_table.php');
    $migration->down();

    $requestId = DB::table('iso_test_requests')->insertGetId([
        'request_number' => 'PU/2026/XI/9876',
        'customer_name' => 'Pemohon Lama',
        'sample_name' => 'Sampel Legacy',
        'sample_type' => 'Agens Hayati',
        'sample_condition' => 'Baik',
        'sample_count' => 4,
        'received_on' => '2026-11-12',
        'test_method' => 'Metode lama',
        'status' => IsoTestRequest::STATUS_PENDING_REVIEW,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $migration->up();

    $sample = IsoSample::query()->where('iso_test_request_id', $requestId)->firstOrFail();
    expect($sample->sample_code)->toBe('SMP/2026/XI/0001')
        ->and($sample->sample_name)->toBe('Sampel Legacy')
        ->and($sample->sample_type)->toBe('Agens Hayati')
        ->and($sample->sample_condition)->toBe('Baik')
        ->and($sample->sample_count)->toBe(4)
        ->and(Schema::hasColumn('iso_test_requests', 'sample_name'))->toBeFalse();
});

test('sample migration rollback refuses to discard additional samples', function () {
    $context = isoSampleTestContext();
    $sample = createIsoSampleRecord($context);
    $sample->testRequest->samples()->create([
        'sample_code' => 'SMP/'.now()->format('Y/m').'/9999',
        'sample_name' => 'Sampel Kedua',
        'sample_type' => 'Tanaman',
        'sample_count' => 1,
    ]);

    $migration = require database_path('migrations/2026_11_14_000004_create_iso_samples_table.php');

    expect(fn () => $migration->down())
        ->toThrow(RuntimeException::class, 'legacy schema cannot represent them without data loss');

    expect(Schema::hasTable('iso_samples'))->toBeTrue()
        ->and(IsoSample::query()->where('iso_test_request_id', $sample->iso_test_request_id)->count())->toBe(2)
        ->and(Schema::hasColumn('iso_test_requests', 'sample_name'))->toBeFalse();
});
