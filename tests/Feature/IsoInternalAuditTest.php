<?php

use App\Models\IsoInternalAudit;
use App\Models\IsoInternalAuditChecklistItem;
use App\Models\IsoInternalAuditFinding;
use App\Models\IsoInternalAuditProgram;
use App\Models\IsoNonconformity;
use App\Models\IsoPersonnel;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function auditTestUser(string $name, string $position): array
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
        'position' => $position,
        'is_active' => true,
    ]);

    return [$user, $personnel];
}

function auditTestAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

function createAuditProgram(): IsoInternalAuditProgram
{
    return IsoInternalAuditProgram::query()->create([
        'name' => 'Program Audit Laboratorium',
        'year' => now()->year,
        'objectives' => 'Memastikan kesesuaian penerapan sistem manajemen.',
        'status' => 'aktif',
    ]);
}

function createScheduledAudit(IsoInternalAuditProgram $program, IsoPersonnel $auditor): IsoInternalAudit
{
    $audit = IsoInternalAudit::query()->create([
        'iso_internal_audit_program_id' => $program->id,
        'scheduled_on' => today()->addDays(3),
        'auditor_personnel_id' => $auditor->id,
        'scope' => 'Penerimaan dan pengujian sampel',
        'status' => 'terjadwal',
    ]);
    $audit->update(['audit_code' => sprintf('IA-%d-%04d', $audit->scheduled_on->year, $audit->id)]);

    return $audit;
}

test('quality coordinator manages the audit program, checklist, findings, and report', function () {
    Storage::fake('local');
    [$manager] = auditTestUser('Koordinator Mutu', 'koordinator_mutu');
    [$auditor, $auditorPersonnel] = auditTestUser('Auditor Laboratorium', 'analis');
    [$pic, $picPersonnel] = auditTestUser('PIC Laboratorium', 'analis');

    $this->actingAs($manager)
        ->post(route('iso-17025.internal-audits.programs.store'), [
            'number' => '01/IA/'.now()->year,
            'name' => 'Program Audit Laboratorium',
            'year' => now()->year,
            'objectives' => 'Memastikan efektivitas sistem manajemen.',
        ])
        ->assertRedirect();

    $program = IsoInternalAuditProgram::query()->firstOrFail();
    $this->actingAs($manager)
        ->post(route('iso-17025.internal-audits.store'), [
            'iso_internal_audit_program_id' => $program->id,
            'scheduled_on' => today()->addDays(3)->format('Y-m-d'),
            'auditor_personnel_id' => $auditorPersonnel->id,
            'scope' => 'Penerimaan dan pengujian sampel',
        ])
        ->assertRedirect();

    $audit = IsoInternalAudit::query()->firstOrFail();
    expect($audit->audit_code)->toBe(sprintf('IA-%d-%04d', $audit->scheduled_on->year, $audit->id));
    $this->assertDatabaseHas('app_notifications', [
        'user_id' => $auditor->id,
        'title' => 'Jadwal audit internal',
    ]);

    $this->actingAs($auditor)
        ->post(route('iso-17025.internal-audits.start', $audit))
        ->assertRedirect();
    $this->actingAs($auditor)
        ->post(route('iso-17025.internal-audits.checklist.store', $audit), [
            'clause' => '7.2.1',
            'requirement' => 'Metode pengujian divalidasi sebelum digunakan.',
        ])
        ->assertRedirect();
    $checklist = IsoInternalAuditChecklistItem::query()->firstOrFail();

    $this->actingAs($auditor)
        ->patch(route('iso-17025.internal-audits.checklist.update', [$audit, $checklist]), [
            'status' => 'tidak_sesuai',
            'notes' => 'Bukti validasi belum tersedia.',
            'evidence' => 'Daftar metode aktif diperiksa.',
            'evidence_file' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect();
    $this->actingAs($auditor)
        ->post(route('iso-17025.internal-audits.findings.store', $audit), [
            'iso_internal_audit_checklist_item_id' => $checklist->id,
            'classification' => 'minor',
            'clause' => '7.2.1',
            'title' => 'Bukti validasi tidak tersedia',
            'description' => 'Rekaman validasi metode tidak ditemukan.',
            'evidence' => 'Pemeriksaan daftar dan berkas metode.',
        ])
        ->assertRedirect();
    $finding = IsoInternalAuditFinding::query()->firstOrFail();

    $this->actingAs($manager)
        ->post(route('iso-17025.nonconformities.store'), [
            'iso_internal_audit_finding_id' => $finding->id,
            'title' => $finding->title,
            'problem_description' => $finding->description,
            'responsible_personnel_id' => $picPersonnel->id,
            'due_on' => today()->addDays(10)->format('Y-m-d'),
        ])
        ->assertRedirect();
    $nonconformity = IsoNonconformity::query()->firstOrFail();
    expect($nonconformity->finding->is($finding))->toBeTrue();

    $this->actingAs($auditor)
        ->post(route('iso-17025.internal-audits.complete', $audit), [
            'report_number' => 'LHA-'.now()->year.'-001',
            'report_summary' => 'Pemeriksaan menemukan satu ketidaksesuaian minor.',
            'report_conclusion' => 'Sistem perlu ditindaklanjuti sesuai rekomendasi.',
            'lab_name' => 'Laboratorium Pengujian BPT',
            'standard' => 'SNI ISO/IEC 17025:2017',
            'date_to' => today()->addDays(4)->format('Y-m-d'),
            'audit_type' => 'Audit Internal',
            'audit_objectives' => ['kesesuaian_sm', 'efektivitas_sm'],
            'observation_count' => 2,
            'observation_notes' => 'Perlu penyesuaian pengelolaan rekaman.',
            'nc_category1_due_on' => today()->addDays(14)->format('Y-m-d'),
            'nc_category2_due_on' => today()->addDays(30)->format('Y-m-d'),
            'auditee_representative' => 'Wakil Laboratorium',
            'auditor_paraf' => 'Auditor',
            'auditee_paraf' => 'Auditi',
            'report_signed_on' => today()->format('Y-m-d'),
            'report_file' => UploadedFile::fake()->create('laporan.pdf', 150, 'application/pdf'),
        ])
        ->assertRedirect();

    expect($audit->refresh()->status)->toBe('selesai')
        ->and($audit->report_number)->toBe('LHA-'.now()->year.'-001')
        ->and($audit->lab_name)->toBe('Laboratorium Pengujian BPT')
        ->and($audit->audit_objectives)->toBe(['kesesuaian_sm', 'efektivitas_sm'])
        ->and($audit->observation_count)->toBe(2)
        ->and($audit->date_to->toDateString())->toBe(today()->addDays(4)->toDateString())
        ->and(Storage::disk('local')->allFiles('iso-17025/audit-evidence'))->not->toBeEmpty()
        ->and(Storage::disk('local')->allFiles('iso-17025/audit-reports'))->not->toBeEmpty();
});

test('nonconformity requires separate verification and effectiveness before closure', function () {
    [$manager] = auditTestUser('Penanggung Jawab Mutu', 'penanggung_jawab_mutu');
    [$pic, $picPersonnel] = auditTestUser('PIC Tindakan', 'analis');
    $this->actingAs($manager)
        ->post(route('iso-17025.nonconformities.store'), [
            'title' => 'Rekaman tindakan belum lengkap',
            'problem_description' => 'Dokumentasi tindakan belum menunjukkan penyebab masalah.',
            'responsible_personnel_id' => $picPersonnel->id,
            'due_on' => today()->addDays(8)->format('Y-m-d'),
        ])
        ->assertRedirect();
    $item = IsoNonconformity::query()->firstOrFail();

    $this->actingAs($pic)
        ->patch(route('iso-17025.nonconformities.actions', $item), [
            'correction' => 'Melengkapi rekaman yang hilang.',
            'root_cause' => 'Proses review dokumen belum memiliki daftar periksa.',
            'corrective_action' => 'Menerapkan daftar periksa dan pelatihan ulang.',
            'action_evidence' => UploadedFile::fake()->create('tindakan.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect();
    $this->actingAs($pic)
        ->post(route('iso-17025.nonconformities.submit', $item), [
            'correction' => 'Melengkapi rekaman yang hilang.',
            'root_cause' => 'Proses review dokumen belum memiliki daftar periksa.',
            'corrective_action' => 'Menerapkan daftar periksa dan pelatihan ulang.',
        ])
        ->assertRedirect();

    expect($item->refresh()->status)->toBe('menunggu_verifikasi');
    $this->actingAs($pic)
        ->post(route('iso-17025.nonconformities.verify', $item), [
            'verification_result' => 'diterima',
            'verification_notes' => 'Bukti tindakan memadai.',
        ])
        ->assertForbidden();

    $this->actingAs($manager)
        ->post(route('iso-17025.nonconformities.verify', $item), [
            'verification_result' => 'diterima',
            'verification_notes' => 'Bukti tindakan memadai.',
        ])
        ->assertRedirect();
    expect($item->refresh()->status)->toBe('menunggu_efektivitas');

    $this->actingAs($manager)
        ->post(route('iso-17025.nonconformities.effectiveness', $item), [
            'effectiveness_result' => 'tidak_efektif',
            'effectiveness_notes' => 'Masalah yang sama ditemukan kembali.',
        ])
        ->assertRedirect();
    expect($item->refresh()->status)->toBe('dalam_tindakan');

    $this->actingAs($pic)
        ->post(route('iso-17025.nonconformities.submit', $item), [
            'correction' => 'Memperbarui rekaman ulang.',
            'root_cause' => 'Perlu pengawasan berkala.',
            'corrective_action' => 'Menambahkan verifikasi bulanan.',
        ])
        ->assertRedirect();
    expect($item->refresh()->status)->toBe('menunggu_verifikasi')
        ->and($item->verification_result)->toBeNull()
        ->and($item->effectiveness_result)->toBeNull()
        ->and($item->events()->count())->toBe(6);

    $this->actingAs($manager)
        ->post(route('iso-17025.nonconformities.verify', $item), [
            'verification_result' => 'diterima',
            'verification_notes' => 'Revisi memadai.',
        ])
        ->assertRedirect();
    $this->actingAs($manager)
        ->post(route('iso-17025.nonconformities.effectiveness', $item), [
            'effectiveness_result' => 'efektif',
            'effectiveness_notes' => 'Tidak berulang selama periode evaluasi.',
        ])
        ->assertRedirect();
    expect($item->refresh()->status)->toBe('ditutup')
        ->and($item->closed_at)->not->toBeNull()
        ->and($item->events()->count())->toBe(8);
});

test('deadline notifications are sent once per reminder period', function () {
    [$pic, $picPersonnel] = auditTestUser('PIC Tenggat', 'analis');
    IsoNonconformity::query()->create([
        'number' => 'NC-'.now()->year.'-0001',
        'title' => 'Tenggat mendekat',
        'problem_description' => 'Tindakan perlu diselesaikan.',
        'responsible_personnel_id' => $picPersonnel->id,
        'due_on' => today()->addDays(2),
        'status' => 'dalam_tindakan',
    ]);

    $this->artisan('iso:notify-deadlines')->assertSuccessful();
    $this->artisan('iso:notify-deadlines')->assertSuccessful();

    $this->assertDatabaseCount('app_notifications', 1);
    $this->assertDatabaseHas('app_notifications', [
        'user_id' => $pic->id,
        'title' => 'Tenggat ketidaksesuaian mendekat',
    ]);
});

test('deadline notifications fall back to administrators when a PIC has no active account', function () {
    $admin = auditTestAdmin();
    $person = IsoPersonnel::query()->create([
        'name' => 'PIC Tanpa Akun',
        'position' => 'analis',
        'is_active' => true,
    ]);
    IsoNonconformity::query()->create([
        'number' => 'NC-'.now()->year.'-0003',
        'title' => 'PIC tanpa akun',
        'problem_description' => 'Pengingat harus tetap terlihat oleh pengelola.',
        'responsible_personnel_id' => $person->id,
        'due_on' => today()->addDays(2),
        'status' => 'terbuka',
    ]);

    $this->artisan('iso:notify-deadlines')->assertSuccessful();

    $this->assertDatabaseHas('app_notifications', [
        'user_id' => $admin->id,
        'title' => 'Tenggat ketidaksesuaian mendekat',
    ]);
});

test('only quality managers can create audit programs and manual nonconformities', function () {
    [$analyst] = auditTestUser('Analis', 'analis');
    $this->actingAs($analyst)
        ->post(route('iso-17025.internal-audits.programs.store'), [
            'name' => 'Program Tidak Sah',
            'year' => now()->year,
        ])
        ->assertForbidden();

    $this->actingAs($analyst)
        ->post(route('iso-17025.nonconformities.store'), [
            'title' => 'Masalah',
            'problem_description' => 'Masalah ditemukan.',
            'responsible_personnel_id' => 1,
            'due_on' => today()->addDays(2)->format('Y-m-d'),
        ])
        ->assertForbidden();
});

test('a quality manager assigned as the PIC cannot verify their own action', function () {
    [$manager, $managerPersonnel] = auditTestUser('Koordinator Mutu PIC', 'koordinator_mutu');
    $item = IsoNonconformity::query()->create([
        'number' => 'NC-'.now()->year.'-0002',
        'title' => 'Tindakan menunggu verifikasi',
        'problem_description' => 'Uji pemisahan tugas verifikator dan PIC.',
        'correction' => 'Sudah diperbaiki.',
        'root_cause' => 'Akar penyebab dicatat.',
        'corrective_action' => 'Tindakan korektif diterapkan.',
        'responsible_personnel_id' => $managerPersonnel->id,
        'due_on' => today()->addDays(5),
        'status' => 'menunggu_verifikasi',
    ]);

    $this->actingAs($manager)
        ->post(route('iso-17025.nonconformities.verify', $item), [
            'verification_result' => 'diterima',
            'verification_notes' => 'Tidak boleh memverifikasi tindakan sendiri.',
        ])
        ->assertSessionHasErrors('verification_result');
});

test('checklist page lists own items and supports add edit delete', function () {
    [$manager] = auditTestUser('Koordinator Checklist', 'koordinator_mutu');
    [$auditor, $auditorPersonnel] = auditTestUser('Auditor Checklist', 'analis');
    $program = createAuditProgram();
    $audit = createScheduledAudit($program, $auditorPersonnel);
    $audit->checklistItems()->create([
        'clause' => '4.1',
        'requirement' => 'Imparsialitas laboratorium diperiksa.',
    ]);

    $this->actingAs($manager)
        ->get(route('iso-17025.internal-audits.checklist.manage', ['audit' => $audit->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/internal-audits/checklist')
            ->where('selectedAudit.id', $audit->id)
            ->where('checklistItems.0.requirement', 'Imparsialitas laboratorium diperiksa.'));

    $this->actingAs($manager)
        ->post(route('iso-17025.internal-audits.checklist.items.store', $audit), [
            'clause' => '7.2.1',
            'requirement' => 'Metode pengujian divalidasi sebelum dipakai.',
        ])
        ->assertRedirect();

    expect($audit->checklistItems()->count())->toBe(2);
    $created = $audit->checklistItems()->latest('id')->firstOrFail();

    $this->actingAs($manager)
        ->patch(route('iso-17025.internal-audits.checklist.items.update', [$audit, $created]), [
            'clause' => '7.2.2',
            'requirement' => 'Metode nonstandar divalidasi dan didokumentasikan.',
        ])
        ->assertRedirect();

    expect($created->refresh()->clause)->toBe('7.2.2')
        ->and($created->requirement)->toBe('Metode nonstandar divalidasi dan didokumentasikan.');

    $this->actingAs($manager)
        ->delete(route('iso-17025.internal-audits.checklist.items.destroy', [$audit, $created]))
        ->assertRedirect();

    expect($audit->checklistItems()->count())->toBe(1)
        ->and(IsoInternalAuditChecklistItem::query()->find($created->id))->toBeNull();
});

test('an auditor cannot manage the checklist of an audit assigned to someone else', function () {
    [$auditor] = auditTestUser('Auditor Sendiri', 'analis');
    [$otherAuditor, $otherPersonnel] = auditTestUser('Auditor Lain', 'analis');
    $program = createAuditProgram();
    $audit = createScheduledAudit($program, $otherPersonnel);
    $item = $audit->checklistItems()->create([
        'clause' => '4.1',
        'requirement' => 'Imparsialitas laboratorium diperiksa.',
    ]);

    $this->actingAs($auditor)
        ->post(route('iso-17025.internal-audits.checklist.items.store', $audit), [
            'requirement' => 'Butir tidak sah.',
        ])
        ->assertForbidden();

    $this->actingAs($auditor)
        ->patch(route('iso-17025.internal-audits.checklist.items.update', [$audit, $item]), [
            'requirement' => 'Butir tidak sah.',
        ])
        ->assertForbidden();

    $this->actingAs($auditor)
        ->delete(route('iso-17025.internal-audits.checklist.items.destroy', [$audit, $item]))
        ->assertForbidden();

    expect($audit->checklistItems()->count())->toBe(1);
});
