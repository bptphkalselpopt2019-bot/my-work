<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Commodity;
use App\Models\IsoEquipment;
use App\Models\IsoLhuAmendment;
use App\Models\IsoPersonnel;
use App\Models\IsoReagent;
use App\Models\IsoRecordArchive;
use App\Models\IsoSample;
use App\Models\IsoTestMethod;
use App\Models\IsoTestParameter;
use App\Models\IsoTestRecord;
use App\Models\IsoTestRequest;
use App\Models\IsoTestRequestEvent;
use App\Models\Region;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

function isoWorkflowPetugas(array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'role' => User::ROLE_PETUGAS,
        'is_active' => true,
        'email_verified_at' => now(),
        'access_modules' => ['iso'],
    ], $attributes));
}

function isoWorkflowPersonnel(User $user, string $position, string $name): IsoPersonnel
{
    return IsoPersonnel::query()->create([
        'user_id' => $user->id,
        'name' => $name,
        'position' => $position,
        'is_active' => true,
    ]);
}

function isoWorkflowAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

function isoWorkflowParameter(string $code, ?IsoPersonnel $analyst = null): IsoTestParameter
{
    return IsoTestParameter::query()->create([
        'code' => $code,
        'name' => 'Parameter '.$code,
        'unit' => 'CFU/g',
        'method' => 'Metode '.$code,
        'instruction_number' => 'IK-'.$code,
        'work_form' => 'FORM-'.$code.'.pdf',
        'default_analyst_personnel_id' => $analyst?->id,
        'is_active' => true,
    ]);
}

test('iso personnel roles match the approved job titles', function () {
    expect(array_values(IsoPersonnel::POSITIONS))->toBe([
        'Kepala Balai',
        'Penanggung Jawab Teknis',
        'Penanggung Jawab Administrasi',
        'Penanggung Jawab Mutu',
        'Deputi Penanggung Jawab Administrasi',
        'Deputi Penanggung Jawab Mutu',
        'Kepala Laboratorium',
        'Koordinator Teknis',
        'Koordinator Mutu',
        'Koordinator Administrasi',
        'Analis',
        'Quality Control',
        'Infodok',
        'Pelayanan Konsumen',
        'Pelaksana Sarpras dan Logistik',
        'Tata Usaha dan Pengembangan SDM',
    ]);
});

test('linked iso personnel can open the test request register', function () {
    $user = isoWorkflowPetugas();
    isoWorkflowPersonnel($user, 'pelayanan_konsumen', 'Pelayanan Konsumen');

    $this->actingAs($user)
        ->get(route('iso-17025.test-requests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/test-requests/index')
            ->where('canCreate', true));
});

test('only the assigned position can perform a test request stage', function () {
    $user = isoWorkflowPetugas();
    isoWorkflowPersonnel($user, 'analis', 'Analis');

    $this->actingAs($user)
        ->post(route('iso-17025.test-requests.store'), [])
        ->assertForbidden();
});

test('test method and reagent catalogs are maintained by technical coordinators', function () {
    $this->withoutVite();

    $consumerUser = isoWorkflowPetugas();
    isoWorkflowPersonnel($consumerUser, 'pelayanan_konsumen', 'Petugas Konsumen');

    $this->actingAs($consumerUser)
        ->get(route('iso-17025.test-catalog.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/test-catalog/index')
            ->where('canManage', false));
    $this->actingAs($consumerUser)
        ->post(route('iso-17025.test-catalog.methods.store'), [
            'code' => 'MET-TERLARANG',
            'name' => 'Metode Tidak Berwenang',
        ])
        ->assertForbidden();

    $coordinatorUser = isoWorkflowPetugas();
    isoWorkflowPersonnel($coordinatorUser, 'koordinator_teknis', 'Koordinator Katalog');
    $this->actingAs($coordinatorUser)
        ->post(route('iso-17025.test-catalog.methods.store'), [
            'code' => 'MET-KATALOG-01',
            'name' => 'Metode Katalog',
            'revision' => '01',
            'description' => 'Metode laboratorium terverifikasi.',
        ])
        ->assertRedirect();
    $this->actingAs($coordinatorUser)
        ->post(route('iso-17025.test-catalog.reagents.store'), [
            'code' => 'REA-KATALOG-01',
            'name' => 'Reagen Katalog',
            'specification' => 'Grade analisis',
            'manufacturer' => 'Produsen Uji',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('iso_test_methods', ['code' => 'MET-KATALOG-01', 'is_active' => true]);
    $this->assertDatabaseHas('iso_reagents', ['code' => 'REA-KATALOG-01', 'is_active' => true]);
    $this->assertDatabaseHas('audit_logs', ['action' => 'iso_test_method.created']);
    $this->assertDatabaseHas('audit_logs', ['action' => 'iso_reagent.created']);
});

test('test request receipt is recorded against the signed-in sample receiver', function () {
    $user = isoWorkflowPetugas();
    $receiver = isoWorkflowPersonnel($user, 'pelayanan_konsumen', 'Pelayanan Konsumen');
    $otherUser = isoWorkflowPetugas();
    $otherReceiver = isoWorkflowPersonnel($otherUser, 'pelayanan_konsumen', 'Petugas Konsumen Lain');
    $method = IsoTestMethod::query()->create([
        'code' => 'MET-REQ-01',
        'name' => 'Metode Pengujian Laboratorium',
        'is_active' => true,
    ]);
    $parameter = IsoTestParameter::query()->create([
        'code' => 'PAR-REQ-01',
        'name' => 'Parameter Penerimaan',
        'method' => $method->name,
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->post(route('iso-17025.test-requests.store'), [
            'customer_name' => 'Pelanggan Uji',
            'samples' => [[
                'sample_name' => 'Trichoderma sp.',
                'sample_type' => 'Agens Hayati',
                'sample_count' => 1,
                'parameter_ids' => [$parameter->id],
            ]],
            'received_on' => '2026-11-12',
            'received_by_personnel_id' => $otherReceiver->id,
        ])
        ->assertRedirect();

    $testRequest = IsoTestRequest::query()->firstOrFail();
    $sample = $testRequest->samples()->firstOrFail();

    expect($testRequest->received_by_personnel_id)->toBe($receiver->id)
        ->and($testRequest->target_completion_on->format('Y-m-d'))->toBe('2026-11-27')
        ->and($sample->parameters()->pluck('iso_test_parameters.id')->all())->toBe([$parameter->id]);
    expect(IsoTestRecord::query()->count())->toBe(1)
        ->and(IsoTestRecord::query()->firstOrFail()->iso_test_method_id)->toBe($method->id)
        ->and(IsoTestRecord::query()->firstOrFail()->reagents()->count())->toBe(0);
});

test('sample test records are entered, technically verified, approved, and retained in history', function () {
    $consumerUser = isoWorkflowPetugas();
    $receiver = isoWorkflowPersonnel($consumerUser, 'pelayanan_konsumen', 'Petugas Penerima');
    $method = IsoTestMethod::query()->create([
        'code' => 'MET-REC-01',
        'name' => 'Metode Rekaman',
        'revision' => '02',
        'is_active' => true,
    ]);
    $reagent = IsoReagent::query()->create([
        'code' => 'REA-REC-01',
        'name' => 'Reagen Rekaman',
        'is_active' => true,
    ]);
    $parameter = IsoTestParameter::query()->create([
        'code' => 'PAR-REC-01',
        'name' => 'Parameter Rekaman',
        'method' => $method->name,
        'is_active' => true,
    ]);
    $request = $this->actingAs($consumerUser)
        ->post(route('iso-17025.test-requests.store'), [
            'customer_name' => 'Pemohon Rekaman',
            'received_on' => '2026-11-12',
            'received_by_personnel_id' => $receiver->id,
            'samples' => [[
                'sample_name' => 'Sampel untuk rekaman',
                'sample_type' => 'Tanaman',
                'sample_count' => 1,
                'parameter_ids' => [$parameter->id],
            ]],
        ])
        ->assertRedirect();
    $testRequest = IsoTestRequest::query()->firstOrFail();
    $record = IsoTestRecord::query()->firstOrFail();

    $coordinatorUser = isoWorkflowPetugas();
    $coordinator = isoWorkflowPersonnel($coordinatorUser, 'koordinator_teknis', 'Koordinator Teknis Rekaman');
    $approverUser = isoWorkflowPetugas();
    $approver = isoWorkflowPersonnel($approverUser, 'koordinator_teknis', 'Koordinator Persetujuan Rekaman');
    $this->actingAs($coordinatorUser)
        ->patch(route('iso-17025.test-catalog.methods.update', $method), [
            'code' => $method->code,
            'name' => 'Nama Metode yang Diubah',
            'revision' => $method->revision,
            'description' => 'Deskripsi baru',
            'is_active' => true,
        ])
        ->assertSessionHasErrors('name');

    $this->actingAs($coordinatorUser)
        ->post(route('iso-17025.test-requests.review', $testRequest), [
            'decision' => 'terima',
            'reviewer_personnel_id' => $coordinator->id,
        ])
        ->assertRedirect();

    $analystUser = isoWorkflowPetugas();
    $analyst = isoWorkflowPersonnel($analystUser, 'analis', 'Analis Rekaman');
    $this->actingAs($analystUser)
        ->post(route('iso-17025.test-requests.start-test', $testRequest), [
            'analyst_personnel_id' => $analyst->id,
            'test_started_on' => '2026-11-13',
        ])
        ->assertRedirect();
    $this->actingAs($analystUser)
        ->post(route('iso-17025.test-requests.complete-test', $testRequest), [
            'test_completed_on' => '2026-11-13',
            'test_result' => 'Hasil tanpa verifikasi',
        ])
        ->assertRedirect();
    expect($testRequest->refresh()->status)->toBe(IsoTestRequest::STATUS_TESTING);

    $equipment = IsoEquipment::query()->create([
        'code' => 'EQ-REC-01',
        'name' => 'Peralatan Rekaman',
        'status' => 'aktif',
        'suitability_status' => 'tidak_layak',
        'next_calibration_on' => '2027-01-01',
    ]);
    $resultPayload = [
            'analyst_personnel_id' => $analyst->id,
            'tested_on' => '2026-11-13',
            'technical_notes' => 'Catatan teknis uji.',
            'results' => [[
                'parameter_name' => 'Viabilitas',
                'result_value' => '95',
                'unit' => '%',
                'calculation' => 'jumlah hidup / total x 100',
            ]],
            'equipment_ids' => [$equipment->id],
            'equipment_notes' => [$equipment->id => 'Digunakan sesuai prosedur.'],
            'reagents' => [[
                'reagent_id' => $reagent->id,
                'used' => true,
                'lot_number' => 'LOT-2026-01',
                'quantity_used' => '2.5',
                'unit' => 'mL',
                'notes' => 'Lot masih berlaku.',
            ]],
        ];
    $otherAnalystUser = isoWorkflowPetugas();
    isoWorkflowPersonnel($otherAnalystUser, 'analis', 'Analis Lain');
    $this->actingAs($otherAnalystUser)
        ->patch(route('iso-17025.test-records.update', $record), $resultPayload)
        ->assertForbidden();

    $this->actingAs($analystUser)
        ->patch(route('iso-17025.test-records.update', $record), $resultPayload)
        ->assertSessionHasErrors('equipment_ids');
    $equipment->update(['suitability_status' => 'layak']);

    $this->actingAs($analystUser)
        ->patch(route('iso-17025.test-records.update', $record), $resultPayload)
        ->assertRedirect();

    $record->refresh();
    expect($record->status)->toBe(IsoTestRecord::STATUS_RECORDED)
        ->and($record->results()->firstOrFail()->result_value)->toBe('95')
        ->and($record->equipment()->count())->toBe(1)
        ->and($record->reagents()->firstOrFail()->lot_number)->toBe('LOT-2026-01');

    $this->actingAs($coordinatorUser)
        ->post(route('iso-17025.test-records.verify', $record), [
            'decision' => 'perbaikan',
            'personnel_id' => $coordinator->id,
            'notes' => 'Periksa kembali pembulatan hasil.',
        ])
        ->assertRedirect();
    expect($record->refresh()->status)->toBe(IsoTestRecord::STATUS_REVISION);

    $resultPayload['results'][0]['result_value'] = '96';
    $this->actingAs($analystUser)
        ->patch(route('iso-17025.test-records.update', $record), $resultPayload)
        ->assertRedirect();
    $this->actingAs($coordinatorUser)
        ->post(route('iso-17025.test-records.verify', $record), [
            'decision' => 'verifikasi',
            'personnel_id' => $coordinator->id,
            'notes' => 'Hasil dan jejak alat sesuai.',
        ])
        ->assertRedirect();
    $this->actingAs($approverUser)
        ->post(route('iso-17025.test-records.approve', $record), [
            'personnel_id' => $approver->id,
            'notes' => 'Disetujui.',
        ])
        ->assertRedirect();

    $record->refresh();
    $testRequest->refresh();
    expect($record->status)->toBe(IsoTestRecord::STATUS_APPROVED)
        ->and($record->verified_by_personnel_id)->toBe($coordinator->id)
        ->and($record->approved_by_personnel_id)->toBe($approver->id)
        ->and($testRequest->status)->toBe(IsoTestRequest::STATUS_TESTED)
        ->and($testRequest->test_result)->toContain('Viabilitas 96 %');
    expect($record->events()->count())->toBeGreaterThanOrEqual(4);
});

test('shared inertia props do not query ISO personnel before its migration runs', function () {
    Schema::shouldReceive('hasTable')
        ->once()
        ->with('iso_personnel')
        ->andReturnFalse();

    $request = Request::create('/dashboard');
    $request->setUserResolver(fn () => isoWorkflowPetugas());

    expect((new HandleInertiaRequests)->share($request)['auth']['iso_position'])
        ->toBeNull();
});

test('issued test request can be printed as an LHU', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $analyst = IsoPersonnel::query()->create([
        'name' => 'Analis Uji',
        'position' => 'analis',
        'is_active' => true,
    ]);

    $request = IsoTestRequest::query()->create([
        'request_number' => 'PU-2026-001',
        'customer_name' => 'Pelanggan Uji',
        'received_on' => '2026-11-12',
        'test_method' => 'Metode laboratorium',
        'test_result' => 'Hasil pengujian tercatat.',
        'status' => IsoTestRequest::STATUS_LHU_ISSUED,
        'lhu_number' => 'LHU-2026-001',
        'lhu_issued_on' => '2026-11-12',
        'lhu_conclusion' => 'Kesimpulan pengujian tercatat.',
        'analyst_personnel_id' => $analyst->id,
    ]);
    IsoSample::query()->create([
        'iso_test_request_id' => $request->id,
        'sample_code' => 'SMP/2026/XI/0001',
        'sample_name' => 'Trichoderma sp.',
        'sample_type' => 'Agens Hayati',
        'sample_count' => 1,
    ]);

    $this->actingAs($admin)
        ->get(route('iso-17025.test-requests.lhu.print', $request))
        ->assertOk()
        ->assertSee('LAPORAN HASIL UJI')
        ->assertSee('Hasil pengujian tercatat.')
        ->assertSee('Kesimpulan pengujian tercatat.');
});

function isoReviewRequest(string $number, string $status, string $receivedOn, ?IsoPersonnel $receiver = null, ?IsoPersonnel $reviewer = null): IsoTestRequest
{
    return IsoTestRequest::query()->create([
        'request_number' => $number,
        'customer_name' => 'Pelanggan '.$number,
        'received_on' => $receivedOn,
        'test_method' => 'Metode Pengujian Uji',
        'status' => $status,
        'received_by_personnel_id' => $receiver?->id,
        'reviewer_personnel_id' => $reviewer?->id,
        'reviewed_at' => $reviewer ? now() : null,
    ]);
}

test('kaji ulang pengujian has a dedicated queue for technical coordinators', function () {
    $this->withoutVite();

    $coordinatorUser = isoWorkflowPetugas();
    $coordinator = isoWorkflowPersonnel($coordinatorUser, 'koordinator_teknis', 'Koordinator Antrean');
    $receiver = isoWorkflowPersonnel(isoWorkflowPetugas(), 'pelayanan_konsumen', 'Penerima Antrean');

    $pending = isoReviewRequest('PU-QUEUE-01', IsoTestRequest::STATUS_PENDING_REVIEW, '2026-11-13', $receiver);
    $approved = isoReviewRequest('PU-QUEUE-02', IsoTestRequest::STATUS_REVIEWED, '2026-11-12', $receiver, $coordinator);
    $rejected = isoReviewRequest('PU-QUEUE-03', IsoTestRequest::STATUS_REJECTED, '2026-11-11', $receiver, $coordinator);
    $issued = isoReviewRequest('PU-QUEUE-04', IsoTestRequest::STATUS_LHU_ISSUED, '2026-11-10', $receiver, $coordinator);

    $this->actingAs($coordinatorUser)
        ->get(route('iso-17025.test-requests.review-queue'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/test-requests/review')
            ->where('actorPosition', 'koordinator_teknis')
            ->where('actorPersonnelId', $coordinator->id)
            ->where('stats.pending', 1)
            ->where('stats.approved', 2)
            ->where('stats.rejected', 1)
            ->where('requests.total', 3)
            ->where('requests.data.0.id', $pending->id)
            ->where('requests.data.1.id', $approved->id)
            ->where('requests.data.2.id', $rejected->id)
            ->where('reviewers.0.id', $coordinator->id));

    expect($issued->refresh()->status)->toBe(IsoTestRequest::STATUS_LHU_ISSUED);
});

test('only technical coordinators and admins can open the review queue', function () {
    $this->withoutVite();

    $analystUser = isoWorkflowPetugas();
    isoWorkflowPersonnel($analystUser, 'analis', 'Analis Antrean');

    $this->actingAs($analystUser)
        ->get(route('iso-17025.test-requests.review-queue'))
        ->assertForbidden();

    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('iso-17025.test-requests.review-queue'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/test-requests/review')
            ->where('actorPosition', 'admin'));
});

test('kaji ulang can be submitted from the dedicated queue page', function () {
    $coordinatorUser = isoWorkflowPetugas();
    $coordinator = isoWorkflowPersonnel($coordinatorUser, 'koordinator_teknis', 'Koordinator Peninjau');
    $request = isoReviewRequest('PU-QUEUE-05', IsoTestRequest::STATUS_PENDING_REVIEW, '2026-11-14');

    $this->actingAs($coordinatorUser)
        ->from(route('iso-17025.test-requests.review-queue'))
        ->post(route('iso-17025.test-requests.review', $request), [
            'decision' => 'terima',
            'reviewer_personnel_id' => $coordinator->id,
            'review_notes' => 'Metode dan sampel sesuai permohonan.',
        ])
        ->assertRedirect(route('iso-17025.test-requests.review-queue'));

    expect($request->refresh()->status)->toBe(IsoTestRequest::STATUS_REVIEWED)
        ->and($request->reviewer_personnel_id)->toBe($coordinator->id)
        ->and($request->review_notes)->toBe('Metode dan sampel sesuai permohonan.');
});

function isoVerificationFixture(
    string $status,
    ?IsoPersonnel $analyst = null,
    ?IsoPersonnel $verifier = null,
    ?IsoPersonnel $approver = null,
): IsoTestRecord {
    $method = IsoTestMethod::query()->create([
        'code' => 'MET-VER-'.uniqid(),
        'name' => 'Metode Verifikasi Uji',
        'revision' => '01',
        'is_active' => true,
    ]);
    $request = IsoTestRequest::query()->create([
        'request_number' => 'PU-VER-'.uniqid(),
        'customer_name' => 'Pelanggan Verifikasi Uji',
        'received_on' => '2026-11-12',
        'test_method' => $method->name,
        'status' => IsoTestRequest::STATUS_TESTING,
    ]);
    $sample = $request->samples()->create([
        'sample_code' => 'SMP-VER-'.uniqid(),
        'sample_name' => 'Sampel Verifikasi',
        'sample_type' => 'Agens Hayati',
        'sample_count' => 1,
    ]);
    $record = $sample->testRecords()->create([
        'iso_test_method_id' => $method->id,
        'analyst_personnel_id' => $analyst?->id,
        'tested_on' => '2026-11-13',
        'status' => $status,
        'verified_by_personnel_id' => $verifier?->id,
        'verified_at' => $verifier ? now() : null,
        'verification_notes' => $verifier ? 'Sudah ditinjau.' : null,
        'approved_by_personnel_id' => $approver?->id,
        'approved_at' => $approver ? now() : null,
    ]);
    $record->results()->create([
        'parameter_name' => 'Viabilitas',
        'result_value' => '92',
        'unit' => '%',
        'calculation' => 'Perhitungan viabilitas',
        'sort_order' => 0,
    ]);

    return $record;
}

test('verifikasi hasil uji memiliki antrean khusus koordinator teknis', function () {
    $this->withoutVite();

    $coordinatorUser = isoWorkflowPetugas();
    $coordinator = isoWorkflowPersonnel($coordinatorUser, 'koordinator_teknis', 'Koordinator Verifikasi');
    $approver = isoWorkflowPersonnel(isoWorkflowPetugas(), 'koordinator_teknis', 'Koordinator Persetujuan Antrean');
    $analyst = isoWorkflowPersonnel(isoWorkflowPetugas(), 'analis', 'Analis Verifikasi');

    $pending = isoVerificationFixture(IsoTestRecord::STATUS_RECORDED, $analyst);
    $forApproval = isoVerificationFixture(IsoTestRecord::STATUS_VERIFIED, $analyst, $coordinator);
    $approved = isoVerificationFixture(IsoTestRecord::STATUS_APPROVED, $analyst, $coordinator, $approver);
    $revision = isoVerificationFixture(IsoTestRecord::STATUS_REVISION, $analyst);

    $this->actingAs($coordinatorUser)
        ->get(route('iso-17025.test-records.verification'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/test-records/verification')
            ->where('actorPosition', 'koordinator_teknis')
            ->where('actorPersonnelId', $coordinator->id)
            ->where('stats.pending', 1)
            ->where('stats.approval', 1)
            ->where('stats.approved', 1)
            ->where('stats.revision', 1)
            ->where('records.total', 4)
            ->where('records.data.0.id', $pending->id)
            ->where('records.data.0.results.0.result_value', '92')
            ->where('records.data.1.id', $forApproval->id)
            ->where('records.data.2.id', $revision->id)
            ->where('records.data.3.id', $approved->id));

    expect($pending->refresh()->status)->toBe(IsoTestRecord::STATUS_RECORDED);
});

test('hanya koordinator teknis dan admin yang dapat membuka antrean verifikasi', function () {
    $this->withoutVite();

    $analystUser = isoWorkflowPetugas();
    isoWorkflowPersonnel($analystUser, 'analis', 'Analis Antrean Verifikasi');
    $this->actingAs($analystUser)
        ->get(route('iso-17025.test-records.verification'))
        ->assertForbidden();

    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('iso-17025.test-records.verification'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/test-records/verification')
            ->where('actorPosition', 'admin')
            ->where('actorPersonnelId', null));
});

test('verifikasi dan persetujuan dapat dikirim dari menu verifikasi', function () {
    $coordinatorUser = isoWorkflowPetugas();
    $coordinator = isoWorkflowPersonnel($coordinatorUser, 'koordinator_teknis', 'Koordinator Pengambil Keputusan');
    $approverUser = isoWorkflowPetugas();
    $approver = isoWorkflowPersonnel($approverUser, 'koordinator_teknis', 'Koordinator Persetujuan Menu Verifikasi');
    $record = isoVerificationFixture(IsoTestRecord::STATUS_RECORDED);

    $this->actingAs($coordinatorUser)
        ->from(route('iso-17025.test-records.verification'))
        ->post(route('iso-17025.test-records.verify', $record), [
            'decision' => 'verifikasi',
            'personnel_id' => $coordinator->id,
            'notes' => 'Hasil sesuai metode dan keterlacakan peralatan.',
        ])
        ->assertRedirect(route('iso-17025.test-records.verification'));

    expect($record->refresh()->status)->toBe(IsoTestRecord::STATUS_VERIFIED)
        ->and($record->verified_by_personnel_id)->toBe($coordinator->id);

    $this->actingAs($approverUser)
        ->from(route('iso-17025.test-records.verification'))
        ->post(route('iso-17025.test-records.approve', $record), [
            'personnel_id' => $approver->id,
            'notes' => 'Disetujui untuk diterbitkan LHU.',
        ])
        ->assertRedirect(route('iso-17025.test-records.verification'));

    expect($record->refresh()->status)->toBe(IsoTestRecord::STATUS_APPROVED)
        ->and($record->approved_by_personnel_id)->toBe($approver->id);
});

test('analis tidak dapat memverifikasi rekaman pengujiannya sendiri', function () {
    $analystCoordinatorUser = isoWorkflowPetugas();
    $analyst = isoWorkflowPersonnel($analystCoordinatorUser, 'analis', 'Analis Verifikator Diri Sendiri');
    $coordinator = isoWorkflowPersonnel($analystCoordinatorUser, 'koordinator_teknis', 'Koordinator Analis');
    $record = isoVerificationFixture(IsoTestRecord::STATUS_RECORDED, $analyst);

    $this->actingAs($analystCoordinatorUser)
        ->from(route('iso-17025.test-records.verification'))
        ->post(route('iso-17025.test-records.verify', $record), [
            'decision' => 'verifikasi',
            'personnel_id' => $coordinator->id,
            'notes' => 'Analis mencoba memverifikasi hasilnya sendiri.',
        ])
        ->assertForbidden();

    expect($record->refresh()->status)->toBe(IsoTestRecord::STATUS_RECORDED)
        ->and($record->verified_by_personnel_id)->toBeNull();

    $admin = isoWorkflowAdmin();
    $adminAnalyst = isoWorkflowPersonnel($admin, 'analis', 'Analis Admin');
    $adminCoordinator = isoWorkflowPersonnel($admin, 'koordinator_teknis', 'Koordinator Admin');
    $adminRecord = isoVerificationFixture(IsoTestRecord::STATUS_RECORDED, $adminAnalyst);

    $this->actingAs($admin)
        ->post(route('iso-17025.test-records.verify', $adminRecord), [
            'decision' => 'verifikasi',
            'personnel_id' => $adminCoordinator->id,
            'notes' => 'Admin tidak boleh memverifikasi rekaman analisnya sendiri.',
        ])
        ->assertForbidden();

    expect($adminRecord->refresh()->status)->toBe(IsoTestRecord::STATUS_RECORDED)
        ->and($adminRecord->verified_by_personnel_id)->toBeNull();

    $otherCoordinatorUser = isoWorkflowPetugas();
    $otherCoordinator = isoWorkflowPersonnel($otherCoordinatorUser, 'koordinator_teknis', 'Koordinator Independen Verifikasi');

    $this->actingAs($otherCoordinatorUser)
        ->post(route('iso-17025.test-records.verify', $record), [
            'decision' => 'verifikasi',
            'personnel_id' => $otherCoordinator->id,
            'notes' => 'Verifikasi oleh koordinator lain.',
        ])
        ->assertRedirect();

    expect($record->refresh()->status)->toBe(IsoTestRecord::STATUS_VERIFIED)
        ->and($record->verified_by_personnel_id)->toBe($otherCoordinator->id);
});

test('verifikator tidak dapat menyetujui rekaman pengujiannya sendiri', function () {
    $verifierApproverUser = isoWorkflowPetugas();
    $verifier = isoWorkflowPersonnel($verifierApproverUser, 'koordinator_teknis', 'Verifikator Persetujuan Diri Sendiri');
    $record = isoVerificationFixture(IsoTestRecord::STATUS_VERIFIED, null, $verifier);

    $this->actingAs($verifierApproverUser)
        ->from(route('iso-17025.test-records.verification'))
        ->post(route('iso-17025.test-records.approve', $record), [
            'personnel_id' => $verifier->id,
            'notes' => 'Verifikator mencoba menyetujui hasilnya sendiri.',
        ])
        ->assertForbidden();

    expect($record->refresh()->status)->toBe(IsoTestRecord::STATUS_VERIFIED)
        ->and($record->approved_by_personnel_id)->toBeNull();

    $admin = isoWorkflowAdmin();
    $adminVerifier = isoWorkflowPersonnel($admin, 'koordinator_teknis', 'Verifikator Admin');
    $adminCoordinator = isoWorkflowPersonnel($admin, 'koordinator_teknis', 'Koordinator Lain Admin');
    $adminRecord = isoVerificationFixture(IsoTestRecord::STATUS_VERIFIED, null, $adminVerifier);

    $this->actingAs($admin)
        ->post(route('iso-17025.test-records.approve', $adminRecord), [
            'personnel_id' => $adminCoordinator->id,
            'notes' => 'Admin tidak boleh menyetujui rekaman yang diverifikasinya sendiri.',
        ])
        ->assertForbidden();

    expect($adminRecord->refresh()->status)->toBe(IsoTestRecord::STATUS_VERIFIED)
        ->and($adminRecord->approved_by_personnel_id)->toBeNull();

    $otherCoordinatorUser = isoWorkflowPetugas();
    $otherCoordinator = isoWorkflowPersonnel($otherCoordinatorUser, 'koordinator_teknis', 'Koordinator Persetujuan Independen');

    $this->actingAs($otherCoordinatorUser)
        ->post(route('iso-17025.test-records.approve', $record), [
            'personnel_id' => $otherCoordinator->id,
            'notes' => 'Persetujuan oleh koordinator lain.',
        ])
        ->assertRedirect();

    expect($record->refresh()->status)->toBe(IsoTestRecord::STATUS_APPROVED)
        ->and($record->approved_by_personnel_id)->toBe($otherCoordinator->id);
});

test('pelayanan konsumen memantau alur dan tetap dapat menyerahkan LHU', function () {
    $this->withoutVite();

    $receiverUser = isoWorkflowPetugas();
    $receiver = isoWorkflowPersonnel($receiverUser, 'pelayanan_konsumen', 'Penerima Sampel Tetap');
    $request = isoReviewRequest('PU-READONLY-01', IsoTestRequest::STATUS_PENDING_REVIEW, '2026-11-16', $receiver);

    $this->actingAs($receiverUser)
        ->get(route('iso-17025.test-requests.show', $request))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/test-requests/show')
            ->where('isReadOnly', true)
            ->where('testRequest.can_review', false)
            ->where('testRequest.can_start_test', false)
            ->where('testRequest.can_issue_lhu', false)
            ->where('testRequest.can_handover', false)
            ->where('testRequest.print_labels_url', route('iso-17025.test-requests.labels.print', $request)));

    $request->update([
        'status' => IsoTestRequest::STATUS_LHU_ISSUED,
        'lhu_number' => 'LHU-READONLY-01',
        'lhu_issued_on' => '2026-11-20',
    ]);

    $this->actingAs($receiverUser)
        ->post(route('iso-17025.test-requests.handover', $request), [
            'handover_on' => '2026-11-21',
            'handover_recipient' => 'Pelanggan Uji',
            'handover_method' => 'elektronik',
            'handover_by_personnel_id' => $receiver->id,
            'handover_notes' => 'Dikirim melalui email pelanggan.',
        ])
        ->assertRedirect();

    expect($request->refresh()->status)->toBe(IsoTestRequest::STATUS_HANDED_OVER)
        ->and($request->handover_method)->toBe('elektronik')
        ->and($request->handover_recipient)->toBe('Pelanggan Uji');
});

test('label sampel dapat dicetak sebelum kaji ulang', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $request = isoReviewRequest('PU-LABEL-01', IsoTestRequest::STATUS_PENDING_REVIEW, '2026-11-16');
    $request->samples()->create([
        'sample_code' => 'SMP-LABEL-01',
        'sample_name' => 'Trichoderma label uji',
        'sample_type' => 'Agens Hayati',
        'sample_count' => 2,
    ]);

    $this->actingAs($admin)
        ->get(route('iso-17025.test-requests.labels.print', $request))
        ->assertOk()
        ->assertSee('LABEL SAMPEL UJI')
        ->assertSee('PU-LABEL-01')
        ->assertSee('SMP-LABEL-01');

    $request->update(['status' => IsoTestRequest::STATUS_REVIEWED]);

    $this->actingAs($admin)
        ->get(route('iso-17025.test-requests.labels.print', $request))
        ->assertNotFound();
});

test('formulir permohonan dapat dicetak untuk ditandatangani pelanggan', function () {
    $this->withoutVite();

    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $reviewer = isoWorkflowPersonnel(isoWorkflowPetugas(), 'koordinator_teknis', 'Koordinator Formulir');
    $request = isoReviewRequest('PU-FORM-01', IsoTestRequest::STATUS_REVIEWED, '2026-11-16', null, $reviewer);
    $request->samples()->create([
        'sample_code' => 'SMP-FORM-01',
        'sample_name' => 'Trichoderma formulir',
        'sample_count' => 1,
    ]);

    $this->actingAs($admin)
        ->get(route('iso-17025.test-requests.request-form.print', $request))
        ->assertOk()
        ->assertSee('FORMULIR PERMOHONAN PENGUJIAN')
        ->assertSee('PU-FORM-01')
        ->assertSee('SMP-FORM-01')
        ->assertSee('Pernyataan Pelanggan')
        ->assertSee('Tanda tangan')
        ->assertSee('Disetujui pada');
});

test('formulir yang disetujui dicetak bersama label sampel dalam satu sesi', function () {
    $this->withoutVite();

    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $reviewer = isoWorkflowPersonnel(isoWorkflowPetugas(), 'koordinator_teknis', 'Koordinator Formulir Label');
    $pending = isoReviewRequest('PU-FORM-LABEL-01', IsoTestRequest::STATUS_PENDING_REVIEW, '2026-11-16');
    $pending->samples()->create([
        'sample_code' => 'SMP-FORM-LABEL-01',
        'sample_name' => 'Trichoderma formulir label',
        'sample_count' => 1,
    ]);
    $approved = isoReviewRequest('PU-FORM-LABEL-02', IsoTestRequest::STATUS_REVIEWED, '2026-11-17', null, $reviewer);
    $approved->samples()->create([
        'sample_code' => 'SMP-FORM-LABEL-02',
        'sample_name' => 'Trichoderma disetujui',
        'sample_count' => 1,
    ]);

    $this->actingAs($admin)
        ->get(route('iso-17025.test-requests.request-form-labels.print', $pending))
        ->assertOk()
        ->assertSee('FORMULIR PERMOHONAN PENGUJIAN')
        ->assertSee('LABEL SAMPEL UJI')
        ->assertSee('SMP-FORM-LABEL-01');

    $this->get(route('iso-17025.test-requests.request-form-labels.print', $approved))
        ->assertOk()
        ->assertSee('FORMULIR PERMOHONAN PENGUJIAN')
        ->assertSee('LABEL SAMPEL UJI')
        ->assertSee('SMP-FORM-LABEL-02')
        ->assertSee('Disetujui pada');

    foreach ([IsoTestRequest::STATUS_DRAFT, IsoTestRequest::STATUS_AWAITING_SIGNATURE] as $status) {
        $early = isoReviewRequest('PU-FORM-LABEL-EARLY-'.$status, $status, '2026-11-16');
        $early->samples()->create([
            'sample_code' => 'SMP-FORM-LABEL-EARLY-'.$status,
            'sample_name' => 'Trichoderma formulir awal',
            'sample_count' => 1,
        ]);

        $this->actingAs($admin)
            ->get(route('iso-17025.test-requests.request-form-labels.print', $early))
            ->assertOk()
            ->assertSee('FORMULIR PERMOHONAN PENGUJIAN')
            ->assertSee('LABEL SAMPEL UJI');
    }

    $approved->update(['status' => IsoTestRequest::STATUS_TESTING]);

    $this->get(route('iso-17025.test-requests.request-form-labels.print', $approved))
        ->assertNotFound();
});

function isoLhuPrintRequestForTest(string $status = IsoTestRequest::STATUS_LHU_ISSUED, ?User $preparedByUser = null): IsoTestRequest
{
    $analyst = IsoPersonnel::query()->create([
        'name' => 'Analis Cetak LHU',
        'position' => 'analis',
        'is_active' => true,
    ]);
    $coordinator = IsoPersonnel::query()->create([
        'user_id' => $preparedByUser?->id,
        'name' => 'Koordinator Administrasi Cetak',
        'position' => 'koordinator_administrasi',
        'is_active' => true,
    ]);
    $receiver = IsoPersonnel::query()->create([
        'name' => 'Pelayanan Konsumen Cetak',
        'position' => 'pelayanan_konsumen',
        'is_active' => true,
    ]);

    $request = IsoTestRequest::query()->create([
        'request_number' => 'PU-2026-CETAK-01',
        'customer_name' => 'Pelanggan Cetak',
        'received_on' => '2026-11-12',
        'test_method' => 'Metode uji cetak',
        'test_result' => 'Hasil uji cetak.',
        'status' => $status,
        'lhu_number' => 'LHU-2026-CETAK-01',
        'lhu_issued_on' => '2026-11-18',
        'lhu_conclusion' => 'Kesimpulan uji cetak.',
        'analyst_personnel_id' => $analyst->id,
        'lhu_prepared_by_personnel_id' => $coordinator->id,
        'handover_on' => $status === IsoTestRequest::STATUS_HANDED_OVER ? '2026-11-20' : null,
        'handover_recipient' => $status === IsoTestRequest::STATUS_HANDED_OVER ? 'Penerima Cetak' : null,
        'handover_by_personnel_id' => $status === IsoTestRequest::STATUS_HANDED_OVER ? $receiver->id : null,
    ]);
    $request->samples()->create([
        'sample_code' => 'SMP-CETAK-01',
        'sample_name' => 'Trichoderma cetak',
        'sample_type' => 'Agens Hayati',
        'sample_count' => 1,
    ]);

    return $request;
}

test('menu cetak lhu hanya dapat diakses koordinator administrasi', function () {
    $this->withoutVite();

    isoLhuPrintRequestForTest();

    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $this->actingAs($admin)
        ->get(route('iso-17025.test-requests.lhu-print-queue'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/test-requests/lhu-print')
            ->where('requests.total', 1));

    $consumer = isoWorkflowPetugas();
    isoWorkflowPersonnel($consumer, 'pelayanan_konsumen', 'Pelayanan Konsumen Cetak');
    $this->actingAs($consumer)
        ->get(route('iso-17025.test-requests.lhu-print-queue'))
        ->assertForbidden();

    $analyst = isoWorkflowPetugas();
    isoWorkflowPersonnel($analyst, 'analis', 'Analis Cetak Akses');
    $this->actingAs($analyst)
        ->get(route('iso-17025.test-requests.lhu-print-queue'))
        ->assertForbidden();

    $coordinator = isoWorkflowPetugas();
    isoWorkflowPersonnel($coordinator, 'koordinator_administrasi', 'Koordinator Administrasi Akses');
    $this->actingAs($coordinator)
        ->get(route('iso-17025.test-requests.lhu-print-queue'))
        ->assertOk();
});

test('koordinator administrasi dapat mencetak lhu beserta tanda terima', function () {
    $user = isoWorkflowPetugas();
    $request = isoLhuPrintRequestForTest(IsoTestRequest::STATUS_LHU_ISSUED, $user);

    $this->actingAs($user);

    $this->get(route('iso-17025.test-requests.lhu.print', $request))
        ->assertOk()
        ->assertSee('LAPORAN HASIL UJI')
        ->assertSee('Hasil uji cetak.');

    $this->get(route('iso-17025.test-requests.lhu.receipt.print', $request))
        ->assertOk()
        ->assertSee('TANDA TERIMA LAPORAN HASIL UJI')
        ->assertSee('Pelanggan Cetak')
        ->assertSee('LHU-2026-CETAK-01')
        ->assertSee('SMP-CETAK-01');

    $this->get(route('iso-17025.test-requests.lhu.combined.print', $request))
        ->assertOk()
        ->assertSee('LAPORAN HASIL UJI')
        ->assertSee('TANDA TERIMA LAPORAN HASIL UJI');
});

test('tanda terima menampilkan data penyerahan dan hanya tersedia setelah lhu terbit', function () {
    $user = isoWorkflowPetugas();
    $request = isoLhuPrintRequestForTest(IsoTestRequest::STATUS_HANDED_OVER, $user);

    $this->actingAs($user)
        ->get(route('iso-17025.test-requests.lhu.receipt.print', $request))
        ->assertOk()
        ->assertSee('20-11-2026')
        ->assertSee('Penerima Cetak')
        ->assertSee('Pelayanan Konsumen Cetak');

    $request->update(['status' => IsoTestRequest::STATUS_TESTED]);

    $this->get(route('iso-17025.test-requests.lhu.receipt.print', $request))
        ->assertNotFound();
    $this->get(route('iso-17025.test-requests.lhu.combined.print', $request))
        ->assertNotFound();
});

test('petugas lain tidak dapat mencetak lhu atau tanda terima', function () {
    $user = isoWorkflowPetugas();
    isoWorkflowPersonnel($user, 'pelayanan_konsumen', 'Pelayanan Konsumen Terlarang');
    $request = isoLhuPrintRequestForTest();

    $this->actingAs($user);

    $this->get(route('iso-17025.test-requests.lhu.print', $request))
        ->assertForbidden();
    $this->get(route('iso-17025.test-requests.lhu.receipt.print', $request))
        ->assertForbidden();
    $this->get(route('iso-17025.test-requests.lhu.combined.print', $request))
        ->assertForbidden();
});

function isoArchiveTestRecord(IsoTestRequest $request, ?IsoPersonnel $analyst = null): IsoTestRecord
{
    $method = IsoTestMethod::query()->create([
        'code' => 'METODE-ARSIP-01',
        'name' => 'Metode Pengujian Arsip',
    ]);

    return $request->samples()->first()->testRecords()->create([
        'iso_test_method_id' => $method->id,
        'analyst_personnel_id' => $analyst?->id,
        'status' => IsoTestRecord::STATUS_RECORDED,
    ]);
}

test('analis dapat mengarsipkan lembar kerja sebagai pdf dengan versi', function () {
    Storage::fake('local');

    $analyst = isoWorkflowPetugas();
    $analystPersonnel = isoWorkflowPersonnel($analyst, 'analis', 'Analis Arsip');
    $request = isoLhuPrintRequestForTest(IsoTestRequest::STATUS_TESTING);
    $record = isoArchiveTestRecord($request, $analystPersonnel);

    $this->actingAs($analyst)
        ->post(route('iso-17025.test-records.archives.store', $record), [
            'pdf_file' => UploadedFile::fake()->create('lembar-kerja.pdf', 50, 'application/pdf'),
            'notes' => 'Lembar kerja telah ditandatangani.',
        ])
        ->assertRedirect();

    $archive = IsoRecordArchive::first();
    expect($archive->record_type)->toBe(IsoRecordArchive::TYPE_WORKSHEET)
        ->and($archive->version)->toBe(1)
        ->and($archive->sha256)->not->toBeNull()
        ->and(Storage::disk('local')->exists($archive->file_path))->toBeTrue();

    $this->post(route('iso-17025.test-records.archives.store', $record), [
        'pdf_file' => UploadedFile::fake()->create('lembar-kerja-revisi.pdf', 50, 'application/pdf'),
    ])->assertRedirect();

    expect(IsoRecordArchive::where('record_type', IsoRecordArchive::TYPE_WORKSHEET)->max('version'))->toBe(2);

    $this->post(route('iso-17025.test-records.archives.store', $record), [
        'pdf_file' => UploadedFile::fake()->create('bukan-pdf.txt', 10, 'text/plain'),
    ])->assertSessionHasErrors('pdf_file');
});

test('verifikator dapat meninjau dan mengunduh lembar kerja dari antrean verifikasi', function () {
    $this->withoutVite();
    Storage::fake('local');

    $analyst = isoWorkflowPetugas();
    $analystPersonnel = isoWorkflowPersonnel($analyst, 'analis', 'Analis Lembar Kerja Verifikasi');
    $coordinator = isoWorkflowPersonnel(
        isoWorkflowPetugas(),
        'koordinator_teknis',
        'Koordinator Tinjau Lembar Kerja',
    );
    $request = isoReviewRequest('PU-VERIFY-WORKSHEET', IsoTestRequest::STATUS_TESTING, '2026-11-22');
    $request->samples()->create([
        'sample_code' => 'SMP-VERIFY-WORKSHEET',
        'sample_name' => 'Sampel Tinjau Lembar Kerja',
        'sample_count' => 1,
    ]);
    $record = isoArchiveTestRecord($request, $analystPersonnel);

    $this->actingAs($analyst)
        ->post(route('iso-17025.test-records.archives.store', $record), [
            'pdf_file' => UploadedFile::fake()->create('lembar-kerja-tinjau.pdf', 50, 'application/pdf'),
            'notes' => 'Perhitungan dilampirkan.',
        ])
        ->assertRedirect();

    $archive = IsoRecordArchive::firstOrFail();

    $this->actingAs($coordinator->user)
        ->get(route('iso-17025.test-records.verification'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('records.data.0.worksheets.0.id', $archive->id)
            ->where('records.data.0.worksheets.0.version', 1)
            ->where('records.data.0.worksheets.0.notes', 'Perhitungan dilampirkan.')
            ->where('records.data.0.worksheets.0.preview_url', route('iso-17025.record-archives.preview', $archive))
            ->where('records.data.0.worksheets.0.download_url', route('iso-17025.record-archives.download', $archive)));

    $preview = $this->actingAs($coordinator->user)
        ->get(route('iso-17025.record-archives.preview', $archive))
        ->assertOk();

    expect($preview->headers->get('Content-Disposition'))->toContain('inline');

    $this->get(route('iso-17025.record-archives.download', $archive))->assertOk();
});

test('koordinator administrasi mengarsipkan lhu dan tanda terima lalu melihat rekapnya', function () {
    $this->withoutVite();
    Storage::fake('local');

    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $coordinator = isoWorkflowPetugas();
    $coordinatorPersonnel = isoWorkflowPersonnel($coordinator, 'koordinator_administrasi', 'Koordinator Arsip Dokumen');

    $request = isoLhuPrintRequestForTest(IsoTestRequest::STATUS_HANDED_OVER);
    $request->update(['lhu_prepared_by_personnel_id' => $coordinatorPersonnel->id]);
    $record = isoArchiveTestRecord($request);

    $this->actingAs($admin)
        ->post(route('iso-17025.test-records.archives.store', $record), [
            'pdf_file' => UploadedFile::fake()->create('lembar-kerja.pdf', 50, 'application/pdf'),
        ])
        ->assertRedirect();

    $this->actingAs($coordinator)
        ->post(route('iso-17025.test-requests.archives.store', [$request, 'lhu']), [
            'pdf_file' => UploadedFile::fake()->create('lhu.pdf', 60, 'application/pdf'),
        ])
        ->assertRedirect();

    $this->post(route('iso-17025.test-requests.archives.store', [$request, 'tanda_terima']), [
        'pdf_file' => UploadedFile::fake()->create('tanda-terima.pdf', 60, 'application/pdf'),
    ])->assertRedirect();

    $this->get(route('iso-17025.record-archives.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/record-archives/index')
            ->where('stats.complete', 1)
            ->where('requests.data.0.uploaded_records', 1)
            ->where('requests.data.0.total_records', 1)
            ->where('requests.data.0.has_lhu', true)
            ->where('requests.data.0.has_receipt', true)
            ->where('requests.data.0.is_complete', true));

    $this->get(route('iso-17025.record-archives.download', IsoRecordArchive::where('record_type', IsoRecordArchive::TYPE_RECEIPT)->firstOrFail()))
        ->assertOk();
});

test('arsip pengujian hanya dapat diakses dan diisi oleh koordinator administrasi', function () {
    $this->withoutVite();

    $consumer = isoWorkflowPetugas();
    isoWorkflowPersonnel($consumer, 'pelayanan_konsumen', 'Pelayanan Arsip');
    $request = isoLhuPrintRequestForTest();
    $record = isoArchiveTestRecord($request);

    $this->actingAs($consumer)
        ->get(route('iso-17025.record-archives.index'))
        ->assertForbidden();
    $this->post(route('iso-17025.test-requests.archives.store', [$request, 'lhu']), [
        'pdf_file' => UploadedFile::fake()->create('lhu.pdf', 50, 'application/pdf'),
    ])->assertForbidden();
    $this->post(route('iso-17025.test-records.archives.store', $record), [
        'pdf_file' => UploadedFile::fake()->create('lembar-kerja.pdf', 50, 'application/pdf'),
    ])->assertForbidden();
});

test('penerimaan menyimpan parameter aktif dan mode draft atau ajukan', function () {
    $this->withoutVite();

    $admin = isoWorkflowAdmin();
    $receiver = isoWorkflowPersonnel(isoWorkflowPetugas(), 'pelayanan_konsumen', 'Penerima Parameter');
    $commodity = Commodity::query()->create([
        'name' => 'Komoditas Parameter',
        'group_name' => 'Pangan',
        'is_active' => true,
    ]);
    $region = Region::query()->create([
        'level' => Region::LEVEL_DESA,
        'name' => 'Desa Parameter',
        'is_active' => true,
    ]);
    $method = IsoTestMethod::query()->create([
        'code' => 'MET-PARAM-01',
        'name' => 'Metode Parameter',
        'is_active' => true,
    ]);
    $parameter = isoWorkflowParameter('PAR-DRAFT');

    $payload = [
        'customer_name' => 'Pelanggan Parameter',
        'samples' => [[
            'sample_name' => 'Sampel Parameter',
            'sample_type' => 'Agens Hayati',
            'sample_count' => 1,
            'parameter_ids' => [$parameter->id],
        ]],
        'received_on' => '2026-11-20',
        'received_by_personnel_id' => $receiver->id,
        'mode' => 'draft',
    ];

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.store'), $payload)
        ->assertRedirect();

    $draft = IsoTestRequest::query()->latest('id')->firstOrFail();
    expect($draft->status)->toBe(IsoTestRequest::STATUS_DRAFT)
        ->and($draft->parameters()->pluck('iso_test_parameters.id')->all())->toBe([$parameter->id])
        ->and($draft->target_completion_on->format('Y-m-d'))->toBe('2026-12-05')
        ->and($draft->samples()->firstOrFail()->sample_code)->toStartWith('SMP/');

    $this->actingAs($admin)
        ->get(route('iso-17025.test-requests.show', $draft))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('testRequest.parameters.0.code', 'PAR-DRAFT')
            ->where('testRequest.can_submit', true)
            ->where('testRequest.can_upload_signed_form', false));

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.store'), array_merge($payload, [
            'mode' => 'ajukan',
            'customer_name' => 'Pelanggan Ajukan',
        ]))
        ->assertRedirect();

    $submitted = IsoTestRequest::query()->latest('id')->firstOrFail();
    expect($submitted->status)->toBe(IsoTestRequest::STATUS_AWAITING_SIGNATURE);
});

test('daftar permohonan menyediakan aksi formulir label dan unggah PDF sesuai tahap', function () {
    $this->withoutVite();
    Storage::fake('local');

    $admin = isoWorkflowAdmin();
    $receiverUser = isoWorkflowPetugas();
    $receiver = isoWorkflowPersonnel($receiverUser, 'pelayanan_konsumen', 'Penerima Aksi Daftar');
    $coordinatorUser = isoWorkflowPetugas();
    isoWorkflowPersonnel($coordinatorUser, 'koordinator_teknis', 'Koordinator Aksi Daftar');
    $parameter = isoWorkflowParameter('PAR-AKSI-DAFTAR');

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.store'), [
            'customer_name' => 'Pelanggan Aksi Daftar',
            'samples' => [[
                'sample_name' => 'Sampel Aksi Daftar',
                'sample_type' => 'Agens Hayati',
                'sample_count' => 1,
                'parameter_ids' => [$parameter->id],
            ]],
            'received_on' => '2026-11-21',
            'received_by_personnel_id' => $receiver->id,
            'mode' => 'draft',
        ])
        ->assertRedirect();

    $draft = IsoTestRequest::query()->latest('id')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('iso-17025.test-requests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/test-requests/index')
            ->where('requests.data.0.id', $draft->id)
            ->where('requests.data.0.can_manage_form', true)
            ->where('requests.data.0.can_upload_signed_form', false)
            ->where('requests.data.0.print_request_form_url', route('iso-17025.test-requests.request-form.print', $draft))
            ->where('requests.data.0.print_request_form_with_labels_url', route('iso-17025.test-requests.request-form-labels.print', $draft))
            ->where('requests.data.0.upload_signed_form_url', route('iso-17025.test-requests.signed-form.store', $draft)));

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.submit', $draft))
        ->assertRedirect();
    expect($draft->refresh()->status)->toBe(IsoTestRequest::STATUS_AWAITING_SIGNATURE);

    $this->actingAs($receiverUser)
        ->get(route('iso-17025.test-requests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canCreate', true)
            ->where('requests.data.0.can_upload_signed_form', true));

    $this->actingAs($coordinatorUser)
        ->get(route('iso-17025.test-requests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('requests.data.0.can_upload_signed_form', false));

    $this->actingAs($receiverUser)
        ->post(route('iso-17025.test-requests.signed-form.store', $draft), [
            'signed_form_file' => UploadedFile::fake()->create('formulir-daftar.pdf', 20, 'application/pdf'),
            'notes' => 'Formulir diunggah dari daftar permohonan.',
        ])
        ->assertRedirect();

    expect($draft->refresh()->status)->toBe(IsoTestRequest::STATUS_PENDING_REVIEW)
        ->and($draft->signed_form_path)->not->toBeNull()
        ->and($draft->archives()->where('record_type', IsoRecordArchive::TYPE_SIGNED_FORM)->count())->toBe(1);
});

test('alur ISO lengkap dari draft hingga penutupan dengan pengesahan kepala laboratorium', function () {
    $this->withoutVite();
    Storage::fake('local');

    $admin = isoWorkflowAdmin();
    $receiver = isoWorkflowPersonnel(isoWorkflowPetugas(), 'pelayanan_konsumen', 'Penerima Alur Penuh');
    $coordinator = isoWorkflowPersonnel(isoWorkflowPetugas(), 'koordinator_teknis', 'Koordinator Alur Penuh');
    $analyst = isoWorkflowPersonnel(isoWorkflowPetugas(), 'analis', 'Analis Alur Penuh');
    $adminCoordinator = isoWorkflowPersonnel(isoWorkflowPetugas(), 'koordinator_administrasi', 'Admin Lab Alur Penuh');
    $labHead = isoWorkflowPersonnel(isoWorkflowPetugas(), 'kepala_laboratorium', 'Kepala Lab Alur Penuh');
    $parameter = isoWorkflowParameter('PAR-FLOW', $analyst);

    $request = isoReviewRequest('PU-FLOW-01', IsoTestRequest::STATUS_DRAFT, '2026-11-20', $receiver);
    $request->parameters()->attach($parameter);
    $base = route('iso-17025.test-requests.show', $request);

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.submit', $request), ['notes' => 'Draft disetujui pelanggan.'])
        ->assertRedirect();
    expect($request->refresh()->status)->toBe(IsoTestRequest::STATUS_AWAITING_SIGNATURE);

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.signed-form.store', $request), [
            'signed_form_file' => UploadedFile::fake()->create('formulir-tanda-tangan.pdf', 20, 'application/pdf'),
        ])
        ->assertRedirect();
    expect($request->refresh()->status)->toBe(IsoTestRequest::STATUS_PENDING_REVIEW)
        ->and($request->signed_form_path)->not->toBeNull()
        ->and($request->archives()->where('record_type', IsoRecordArchive::TYPE_SIGNED_FORM)->count())->toBe(1);

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.review', $request), [
            'decision' => 'disetujui',
            'reviewer_personnel_id' => $coordinator->id,
            'review_notes' => 'Metode dan peralatan tersedia.',
        ])
        ->assertRedirect();
    expect($request->refresh()->status)->toBe(IsoTestRequest::STATUS_REVIEWED)
        ->and($request->review_decision)->toBe('disetujui')
        ->and($request->decision_history)->toHaveCount(1);

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.parameters.assign', $request), [
            'assignments' => [[
                'parameter_id' => $parameter->id,
                'analyst_personnel_id' => $analyst->id,
                'target_completion_on' => '2026-11-30',
            ]],
        ])
        ->assertRedirect();
    expect((int) $request->parameters()->firstOrFail()->pivot->analyst_personnel_id)->toBe($analyst->id);

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.start-test', $request), [
            'analyst_personnel_id' => $analyst->id,
            'test_started_on' => '2026-11-22',
        ])
        ->assertRedirect();
    expect($request->refresh()->status)->toBe(IsoTestRequest::STATUS_TESTING);

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.complete-test', $request), [
            'test_completed_on' => '2026-11-23',
            'test_result' => 'Hasal uji memenuhi spesifikasi.',
        ])
        ->assertRedirect();
    expect($request->refresh()->status)->toBe(IsoTestRequest::STATUS_TESTED);

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.lhu.prepare', $request), [
            'lhu_number' => 'LHU-FLOW-01',
            'lhu_conclusion' => 'Sampel memenuhi persyaratan mutu.',
            'lhu_prepared_by_personnel_id' => $adminCoordinator->id,
        ])
        ->assertRedirect();
    expect($request->refresh()->status)->toBe(IsoTestRequest::STATUS_AWAITING_LHU);

    $this->actingAs($admin)
        ->get(route('iso-17025.test-requests.lhu.draft.print', $request))
        ->assertOk()
        ->assertSee('DRAFT — BELUM DISAHKAN OLEH KEPALA LABORATORIUM');

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.lhu.submit-approval', $request), [
            'notes' => 'Draft siap disetujui.',
        ])
        ->assertRedirect();
    expect($request->refresh()->status)->toBe(IsoTestRequest::STATUS_LHU_PENDING_APPROVAL);

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.lhu.approve', $request), [
            'approved_by_personnel_id' => $labHead->id,
            'lhu_file' => UploadedFile::fake()->create('lhu-final.pdf', 20, 'application/pdf'),
            'lhu_approval_notes' => 'Disetujui untuk diterbitkan.',
        ])
        ->assertRedirect();
    expect($request->refresh()->status)->toBe(IsoTestRequest::STATUS_LHU_ISSUED)
        ->and($request->lhu_approved_by_personnel_id)->toBe($labHead->id)
        ->and($request->lhu_approved_at)->not->toBeNull()
        ->and($request->archives()->where('record_type', IsoRecordArchive::TYPE_LHU)->count())->toBe(1);

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.handover', $request), [
            'handover_on' => '2026-11-24',
            'handover_recipient' => 'Pelanggan Alur Penuh',
            'handover_method' => 'elektronik',
            'handover_by_personnel_id' => $receiver->id,
            'handover_receipt_file' => UploadedFile::fake()->create('bukti-kirim.pdf', 20, 'application/pdf'),
        ])
        ->assertRedirect();
    expect($request->refresh()->status)->toBe(IsoTestRequest::STATUS_HANDED_OVER)
        ->and($request->handover_method)->toBe('elektronik')
        ->and($request->archives()->where('record_type', IsoRecordArchive::TYPE_HANDOVER_PROOF)->count())->toBe(1);

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.complete', $request), [])
        ->assertRedirect();
    expect($request->refresh()->status)->toBe(IsoTestRequest::STATUS_COMPLETED)
        ->and($request->completed_at)->not->toBeNull();

    $this->actingAs($admin)
        ->get($base)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('testRequest.status', IsoTestRequest::STATUS_COMPLETED)
            ->where('testRequest.parameters.0.analyst_name', 'Analis Alur Penuh')
            ->where('testRequest.lhu_approved_by_name', 'Kepala Lab Alur Penuh')
            ->where('testRequest.can_complete', false));
});

test('kaji ulang dapat mengembalikan permohonan dan menolaknya dengan riwayat keputusan', function () {
    $this->withoutVite();
    Storage::fake('local');

    $admin = isoWorkflowAdmin();
    $coordinator = isoWorkflowPersonnel(isoWorkflowPetugas(), 'koordinator_teknis', 'Koordinator Keputusan');

    $returned = isoReviewRequest('PU-DECISION-01', IsoTestRequest::STATUS_PENDING_REVIEW, '2026-11-20');
    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.review', $returned), [
            'decision' => 'dikembalikan',
            'reviewer_personnel_id' => $coordinator->id,
            'review_notes' => 'Identitas pelanggan belum lengkap.',
        ])
        ->assertRedirect();

    expect($returned->refresh()->status)->toBe(IsoTestRequest::STATUS_NEEDS_REQUEST_REVISION)
        ->and($returned->review_decision)->toBe('dikembalikan')
        ->and($returned->decision_history)->toHaveCount(1);

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.submit', $returned), ['notes' => 'Data pelanggan diperbaiki.'])
        ->assertRedirect();
    expect($returned->refresh()->status)->toBe(IsoTestRequest::STATUS_AWAITING_SIGNATURE);

    $cannot = isoReviewRequest('PU-DECISION-02', IsoTestRequest::STATUS_PENDING_REVIEW, '2026-11-20');
    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.review', $cannot), [
            'decision' => 'tidak_dapat_dilaksanakan',
            'reviewer_personnel_id' => $coordinator->id,
            'review_notes' => 'Metode tidak tersedia.',
        ])
        ->assertRedirect();
    expect($cannot->refresh()->status)->toBe(IsoTestRequest::STATUS_CANNOT_PERFORM);

    $event = IsoTestRequestEvent::query()
        ->where('iso_test_request_id', $returned->id)
        ->where('stage', 'kaji_ulang')
        ->firstOrFail();
    expect($event->decision)->toBe('dikembalikan')
        ->and($event->old_values['status'])->toBe(IsoTestRequest::STATUS_PENDING_REVIEW)
        ->and($event->new_values['status'])->toBe(IsoTestRequest::STATUS_NEEDS_REQUEST_REVISION);
});

test('pengesahan lhu hanya dapat dilakukan oleh kepala laboratorium pada tahap pengesahan', function () {
    $this->withoutVite();
    Storage::fake('local');

    $admin = isoWorkflowAdmin();
    $coordinator = isoWorkflowPersonnel(isoWorkflowPetugas(), 'koordinator_teknis', 'Koordinator Pengesahan');
    $labHead = isoWorkflowPersonnel(isoWorkflowPetugas(), 'kepala_laboratorium', 'Kepala Pengesahan');

    $request = isoReviewRequest('PU-APPROVAL-01', IsoTestRequest::STATUS_LHU_PENDING_APPROVAL, '2026-11-20');
    $request->update(['lhu_number' => 'LHU-APPROVAL-01']);

    $coordinatorUser = $coordinator->user;
    $this->actingAs($coordinatorUser)
        ->post(route('iso-17025.test-requests.lhu.approve', $request), [
            'approved_by_personnel_id' => $coordinator->id,
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.lhu.approve', $request), [
            'approved_by_personnel_id' => $labHead->id,
            'lhu_approval_notes' => 'Disetujui.',
        ])
        ->assertRedirect();
    expect($request->refresh()->status)->toBe(IsoTestRequest::STATUS_LHU_ISSUED)
        ->and($request->lhu_approved_by_personnel_id)->toBe($labHead->id)
        ->and($request->events()->where('decision', 'approve_lhu')->count())->toBe(1)
        ->and(\Illuminate\Support\Facades\DB::table('audit_logs')
            ->where('action', 'iso_test_request.lhu_approved')
            ->where('model_id', $request->id)
            ->count())->toBe(1);
});

test('endpoint legacy issue-lhu dinonaktifkan dan tidak dapat menjadi jalur bypass', function () {
    $this->withoutVite();
    Storage::fake('local');

    $admin = isoWorkflowAdmin();
    $request = isoReviewRequest('PU-LEGACY-01', IsoTestRequest::STATUS_AWAITING_LHU, '2026-11-20');
    $request->update(['lhu_number' => 'LHU-LEGACY-01']);
    $legacyUrl = '/iso-17025/permohonan-pengujian/'.$request->id.'/lhu';

    expect(\Illuminate\Support\Facades\Route::has('iso-17025.test-requests.issue-lhu'))->toBeFalse();

    $this->actingAs($admin)
        ->post($legacyUrl, [
            'lhu_number' => 'LHU-BYPASS',
            'lhu_issued_on' => '2026-11-25',
            'lhu_conclusion' => 'Percobaan bypass.',
        ])
        ->assertNotFound();

    expect($request->refresh()->status)->toBe(IsoTestRequest::STATUS_AWAITING_LHU)
        ->and($request->lhu_number)->toBe('LHU-LEGACY-01')
        ->and($request->lhu_approved_by_personnel_id)->toBeNull()
        ->and($request->lhu_approved_at)->toBeNull()
        ->and($request->events()->where('action', 'LHU diterbitkan')->count())->toBe(0)
        ->and(\Illuminate\Support\Facades\DB::table('audit_logs')->where('action', 'iso_test_request.lhu_issued')->count())->toBe(0);
});

test('pengesahan lhu hanya menerima kepala laboratorium aktif pada tahap pengesahan', function () {
    $this->withoutVite();
    Storage::fake('local');

    $admin = isoWorkflowAdmin();
    $labHead = isoWorkflowPersonnel(isoWorkflowPetugas(), 'kepala_laboratorium', 'Kepala Aktif');
    $inactiveHead = isoWorkflowPersonnel(isoWorkflowPetugas(), 'kepala_laboratorium', 'Kepala Nonaktif');
    $inactiveHead->update(['is_active' => false]);

    $pending = isoReviewRequest('PU-APPROVAL-02', IsoTestRequest::STATUS_LHU_PENDING_APPROVAL, '2026-11-20');
    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.lhu.approve', $pending), [
            'approved_by_personnel_id' => $inactiveHead->id,
        ])
        ->assertSessionHasErrors('approved_by_personnel_id');

    expect($pending->refresh()->status)->toBe(IsoTestRequest::STATUS_LHU_PENDING_APPROVAL)
        ->and($pending->lhu_approved_by_personnel_id)->toBeNull();

    $tested = isoReviewRequest('PU-APPROVAL-03', IsoTestRequest::STATUS_TESTED, '2026-11-20');
    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.lhu.approve', $tested), [
            'approved_by_personnel_id' => $labHead->id,
        ])
        ->assertRedirect();

    expect($tested->refresh()->status)->toBe(IsoTestRequest::STATUS_TESTED)
        ->and($tested->lhu_approved_by_personnel_id)->toBeNull()
        ->and($tested->lhu_approved_at)->toBeNull();
});

test('lhu historis tanpa bukti pengesahan tetap dipertahankan dan ditandai', function () {
    $this->withoutVite();
    Storage::fake('local');

    $admin = isoWorkflowAdmin();
    $legacy = isoReviewRequest('PU-HIST-01', IsoTestRequest::STATUS_LHU_ISSUED, '2026-11-20');
    $legacy->update([
        'lhu_number' => 'LHU-HIST-01',
        'lhu_issued_on' => '2026-10-01',
    ]);

    $this->actingAs($admin)
        ->get(route('iso-17025.test-requests.show', $legacy))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('testRequest.status', IsoTestRequest::STATUS_LHU_ISSUED)
            ->where('testRequest.lhu_issued_on', '2026-10-01')
            ->where('testRequest.lhu_approved_by_name', null)
            ->where('testRequest.can_issue_lhu', false));

    expect($legacy->refresh()->status)->toBe(IsoTestRequest::STATUS_LHU_ISSUED)
        ->and($legacy->lhu_approved_by_personnel_id)->toBeNull();
});

test('amandemen lhu menerbitkan versi baru dan mempertahankan versi lama', function () {
    $this->withoutVite();
    Storage::fake('local');

    $admin = isoWorkflowAdmin();
    $request = isoReviewRequest('PU-AMEND-01', IsoTestRequest::STATUS_LHU_ISSUED, '2026-11-20');
    $request->update([
        'lhu_number' => 'LHU-AMEND-01',
        'lhu_issued_on' => '2026-11-22',
        'lhu_conclusion' => 'Kesimpulan awal.',
    ]);

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.lhu.amend', $request), [
            'reason' => ' Pembetulan angka hasil uji.',
            'lhu_file' => UploadedFile::fake()->create('lhu-amandemen.pdf', 20, 'application/pdf'),
        ])
        ->assertRedirect();

    expect($request->refresh()->lhu_number)->toBe('LHU-AMEND-01-A1')
        ->and($request->lhu_revision)->toBe(2)
        ->and($request->lhu_amendment_reason)->toBe('Pembetulan angka hasil uji.')
        ->and(IsoLhuAmendment::query()->where('iso_test_request_id', $request->id)->count())->toBe(1)
        ->and($request->archives()->where('record_type', IsoRecordArchive::TYPE_LHU)->count())->toBe(1);

    $this->actingAs($admin)
        ->get(route('iso-17025.test-requests.lhu.print', $request))
        ->assertOk()
        ->assertSee('Revisi/Amandemen ke-2');
});

test('penerimaan sampel memakai kode unik otomatis, parameter per sampel, dan target 15 hari', function () {
    $this->withoutVite();

    $admin = isoWorkflowAdmin();
    $receiver = isoWorkflowPersonnel(isoWorkflowPetugas(), 'pelayanan_konsumen', 'Penerima Form Baru');
    $first = isoWorkflowParameter('PAR-FORM-1');
    $second = isoWorkflowParameter('PAR-FORM-2');

    $this->actingAs($admin)
        ->get(route('iso-17025.test-requests.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/test-requests/create')
            ->where('parameters.0.code', 'PAR-FORM-1')
            ->missing('testMethods')
            ->missing('reagents'));

    $this->actingAs($admin)
        ->post(route('iso-17025.test-requests.store'), [
            'customer_name' => 'Pelanggan Form Baru',
            'received_on' => '2026-11-22',
            'received_by_personnel_id' => $receiver->id,
            'samples' => [
                [
                    'sample_name' => 'Sampel Pertama',
                    'sample_type' => 'Agens Hayati',
                    'sample_count' => 1,
                    'parameter_ids' => [$first->id],
                ],
                [
                    'sample_name' => 'Sampel Kedua',
                    'sample_type' => 'Agens Hayati',
                    'sample_count' => 2,
                    'parameter_ids' => [$second->id],
                ],
            ],
        ])
        ->assertRedirect();

    $testRequest = IsoTestRequest::query()->latest('id')->firstOrFail();
    $samples = $testRequest->samples()->orderBy('id')->get();

    expect($samples->pluck('sample_code')->unique())->toHaveCount(2)
        ->and($samples->every(fn (IsoSample $sample) => str_starts_with($sample->sample_code, 'SMP/')))->toBeTrue()
        ->and($samples->every(fn (IsoSample $sample) => $sample->commodity_id === null && $sample->sampling_region_id === null))->toBeTrue()
        ->and($testRequest->target_completion_on->format('Y-m-d'))->toBe('2026-12-07')
        ->and($samples[0]->parameters()->pluck('iso_test_parameters.id')->all())->toBe([$first->id])
        ->and($samples[1]->parameters()->pluck('iso_test_parameters.id')->all())->toBe([$second->id]);

    $this->actingAs($admin)
        ->get(route('iso-17025.test-requests.show', $testRequest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('testRequest.samples.0.parameters.0.code', 'PAR-FORM-1')
            ->where('testRequest.samples.1.parameters.0.code', 'PAR-FORM-2')
            ->where('testRequest.parameters.0.sample_code', $samples[0]->sample_code));
});

test('draft permohonan dapat diubah termasuk menambah sampel sebelum diajukan', function () {
    $this->withoutVite();

    $admin = isoWorkflowAdmin();
    $receiver = isoWorkflowPersonnel(isoWorkflowPetugas(), 'pelayanan_konsumen', 'Penerima Edit Draft');
    $first = isoWorkflowParameter('PAR-EDIT-1');
    $second = isoWorkflowParameter('PAR-EDIT-2');

    $draft = isoReviewRequest('PU-EDIT-DRAFT-01', IsoTestRequest::STATUS_DRAFT, '2026-11-20', $receiver);
    $existing = $draft->samples()->create([
        'sample_code' => 'SMP-EDIT-DRAFT-01',
        'sample_name' => 'Sampel Awal',
        'sample_type' => 'Agens Hayati',
        'sample_count' => 1,
    ]);
    $draft->parameters()->attach($first, ['iso_sample_id' => $existing->id]);

    $this->actingAs($admin)
        ->get(route('iso-17025.test-requests.edit', $draft))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/test-requests/create')
            ->where('testRequest.samples.0.id', $existing->id)
            ->where('testRequest.samples.0.parameter_ids.0', (string) $first->id));

    $this->actingAs($admin)
        ->put(route('iso-17025.test-requests.update', $draft), [
            'customer_name' => 'Pelanggan Edit',
            'received_on' => '2026-11-20',
            'received_by_personnel_id' => $receiver->id,
            'samples' => [
                [
                    'id' => $existing->id,
                    'sample_name' => 'Sampel Awal Diubah',
                    'sample_type' => 'Agens Hayati',
                    'sample_count' => 2,
                    'parameter_ids' => [$first->id],
                ],
                [
                    'sample_name' => 'Sampel Tambahan',
                    'sample_type' => 'Tanaman',
                    'sample_count' => 1,
                    'parameter_ids' => [$second->id],
                ],
            ],
        ])
        ->assertRedirect(route('iso-17025.test-requests.show', $draft));

    $draft->refresh();
    $samples = $draft->samples()->orderBy('id')->get();

    expect($draft->status)->toBe(IsoTestRequest::STATUS_DRAFT)
        ->and($draft->customer_name)->toBe('Pelanggan Edit')
        ->and($draft->target_completion_on->format('Y-m-d'))->toBe('2026-12-05')
        ->and($samples)->toHaveCount(2)
        ->and($samples[0]->sample_name)->toBe('Sampel Awal Diubah')
        ->and($samples[1]->sample_code)->toStartWith('SMP/')
        ->and($samples[0]->parameters()->pluck('iso_test_parameters.id')->all())->toBe([$first->id])
        ->and($samples[1]->parameters()->pluck('iso_test_parameters.id')->all())->toBe([$second->id])
        ->and(IsoTestRecord::query()->whereIn('iso_sample_id', $samples->pluck('id'))->count())->toBe(2);
});

test('permohonan yang sudah diajukan tidak dapat diedit', function () {
    $this->withoutVite();

    $admin = isoWorkflowAdmin();
    $receiver = isoWorkflowPersonnel(isoWorkflowPetugas(), 'pelayanan_konsumen', 'Penerima Terkirim');
    $parameter = isoWorkflowParameter('PAR-EDIT-LOCK');
    $submitted = isoReviewRequest('PU-EDIT-LOCK-01', IsoTestRequest::STATUS_AWAITING_SIGNATURE, '2026-11-20', $receiver);
    $sample = $submitted->samples()->create([
        'sample_code' => 'SMP-EDIT-LOCK-01',
        'sample_name' => 'Sampel Terkunci',
        'sample_type' => 'Agens Hayati',
        'sample_count' => 1,
    ]);
    $submitted->parameters()->attach($parameter, ['iso_sample_id' => $sample->id]);
    $returned = isoReviewRequest('PU-EDIT-RETURN-01', IsoTestRequest::STATUS_NEEDS_REQUEST_REVISION, '2026-11-20', $receiver);

    $this->actingAs($admin)
        ->get(route('iso-17025.test-requests.edit', $submitted))
        ->assertNotFound();
    $this->actingAs($admin)
        ->get(route('iso-17025.test-requests.edit', $returned))
        ->assertOk();

    $this->actingAs($admin)
        ->put(route('iso-17025.test-requests.update', $submitted), [
            'customer_name' => 'Pelanggan Diubah',
            'received_on' => '2026-11-20',
            'received_by_personnel_id' => $receiver->id,
            'samples' => [[
                'id' => $sample->id,
                'sample_name' => 'Sampel Diubah',
                'sample_type' => 'Agens Hayati',
                'sample_count' => 3,
                'parameter_ids' => [$parameter->id],
            ]],
        ])
        ->assertRedirect();

    expect($submitted->refresh()->status)->toBe(IsoTestRequest::STATUS_AWAITING_SIGNATURE)
        ->and($submitted->customer_name)->toBe('Pelanggan PU-EDIT-LOCK-01')
        ->and($submitted->samples()->firstOrFail()->sample_count)->toBe(1);
});
