<?php

use App\Models\IsoInternalAudit;
use App\Models\IsoInternalAuditProgram;
use App\Models\IsoLhuAmendment;
use App\Models\IsoNonconformity;
use App\Models\IsoPersonnel;
use App\Models\IsoTestParameter;
use App\Models\IsoTestRequest;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

/**
 * @return array{0: User, 1: IsoPersonnel}
 */
function isoAuthActor(string $name, string $position): array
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
        'employee_number' => 'AUTH-'.uniqid(),
        'position' => $position,
        'is_active' => true,
    ]);

    return [$user, $personnel];
}

function isoAuthProgram(): IsoInternalAuditProgram
{
    return IsoInternalAuditProgram::query()->create([
        'name' => 'Program Audit '.uniqid(),
        'year' => now()->year,
        'objectives' => 'Menilai kesesuaian sistem manajemen laboratorium.',
        'status' => 'aktif',
    ]);
}

test('another audit account cannot download or print someone else\'s audit records', function () {
    [$auditor, $auditorPersonnel] = isoAuthActor('Auditor Pemilik', 'analis');
    [$outsider] = isoAuthActor('Auditor Akun Lain', 'analis');

    $audit = IsoInternalAudit::query()->create([
        'iso_internal_audit_program_id' => isoAuthProgram()->id,
        'scheduled_on' => today()->addDay(),
        'auditor_personnel_id' => $auditorPersonnel->id,
        'scope' => 'Pemeriksaan sistem manajemen',
        'status' => 'selesai',
        'created_by' => $auditor->id,
        'report_path' => 'iso-17025/audit-reports/laporan.pdf',
        'report_original_name' => 'laporan.pdf',
    ]);
    $item = $audit->checklistItems()->create([
        'requirement' => 'Metode uji divalidasi.',
        'evidence_path' => 'iso-17025/audit-evidence/bukti.pdf',
        'evidence_original_name' => 'bukti.pdf',
        'completed_by' => $auditor->id,
    ]);
    Storage::disk('local')->put($audit->report_path, 'laporan');
    Storage::disk('local')->put($item->evidence_path, 'bukti');

    $this->actingAs($outsider);
    $this->get(route('iso-17025.internal-audits.report', $audit))->assertForbidden();
    $this->get(route('iso-17025.internal-audits.checklist-evidence', $item))->assertForbidden();
    $this->get(route('iso-17025.internal-audits.assignment.print', $audit))->assertForbidden();
    $this->get(route('iso-17025.internal-audits.plan.print', $audit))->assertForbidden();
    $this->get(route('iso-17025.internal-audits.checklist.print', $audit))->assertForbidden();
    $this->get(route('iso-17025.internal-audits.report.print', $audit))->assertForbidden();

    $this->actingAs($auditor);
    $this->get(route('iso-17025.internal-audits.report', $audit))->assertOk();
    $this->get(route('iso-17025.internal-audits.checklist-evidence', $item))->assertOk();
});

test('an unrelated position is denied an audit file even when assigned as auditor', function () {
    [$auditor, $auditorPersonnel] = isoAuthActor('Auditor Jabatan Tidak Terkait', 'pelayanan_konsumen');

    $audit = IsoInternalAudit::query()->create([
        'iso_internal_audit_program_id' => isoAuthProgram()->id,
        'scheduled_on' => today()->addDay(),
        'auditor_personnel_id' => $auditorPersonnel->id,
        'scope' => 'Pemeriksaan sistem manajemen',
        'status' => 'terjadwal',
        'created_by' => $auditor->id,
        'report_path' => 'iso-17025/audit-reports/laporan-jabatan.pdf',
    ]);
    Storage::disk('local')->put($audit->report_path, 'laporan');

    $this->actingAs($auditor)
        ->get(route('iso-17025.internal-audits.report', $audit))
        ->assertForbidden();
});

test('another NCR owner cannot download or print someone else\'s evidence', function () {
    [$manager] = isoAuthActor('Koordinator Mutu NCR', 'koordinator_mutu');
    [$pic, $picPersonnel] = isoAuthActor('PIC NCR', 'analis');
    [$outsider, $outsiderPersonnel] = isoAuthActor('PIC NCR Akun Lain', 'analis');

    $ncr = IsoNonconformity::query()->create([
        'number' => 'NC-AUTH-0001',
        'title' => 'Rekaman tidak lengkap',
        'problem_description' => 'Bukti koreksi belum tersedia.',
        'responsible_personnel_id' => $picPersonnel->id,
        'due_on' => today()->addDays(5),
        'status' => 'terbuka',
        'created_by' => $manager->id,
        'action_evidence_path' => 'iso-17025/nonconformity-evidence/tindakan.pdf',
        'correction_evidence_path' => 'iso-17025/nonconformity-evidence/koreksi.pdf',
        'corrective_evidence_path' => 'iso-17025/nonconformity-evidence/korektif.pdf',
    ]);
    foreach ([
        $ncr->action_evidence_path,
        $ncr->correction_evidence_path,
        $ncr->corrective_evidence_path,
    ] as $path) {
        Storage::disk('local')->put($path, 'bukti');
    }

    // A different account with the same position but no relation to this NCR.
    expect($outsiderPersonnel->id)->not->toBe($picPersonnel->id);
    $this->actingAs($outsider);
    $this->get(route('iso-17025.nonconformities.evidence', $ncr))->assertForbidden();
    $this->get(route('iso-17025.nonconformities.correction-evidence', $ncr))->assertForbidden();
    $this->get(route('iso-17025.nonconformities.corrective-evidence', $ncr))->assertForbidden();
    $this->get(route('iso-17025.nonconformities.print', $ncr))->assertForbidden();

    $this->actingAs($manager);
    $this->get(route('iso-17025.nonconformities.evidence', $ncr))->assertOk();
    $this->actingAs($pic);
    $this->get(route('iso-17025.nonconformities.corrective-evidence', $ncr))->assertOk();

    // Being named as PIC is not enough when the position is unrelated.
    [$servicePic, $servicePicPersonnel] = isoAuthActor('PIC Jabatan Tidak Terkait', 'pelayanan_konsumen');
    $otherNcr = IsoNonconformity::query()->create([
        'title' => 'NCR jabatan tidak terkait',
        'problem_description' => 'PIC bukan jabatan teknis/mutu.',
        'responsible_personnel_id' => $servicePicPersonnel->id,
        'due_on' => today()->addDays(5),
        'status' => 'terbuka',
        'action_evidence_path' => 'iso-17025/nonconformity-evidence/tindakan-service.pdf',
    ]);
    Storage::disk('local')->put($otherNcr->action_evidence_path, 'bukti');

    $this->actingAs($servicePic)
        ->get(route('iso-17025.nonconformities.evidence', $otherNcr))
        ->assertForbidden();
});

test('another customer service account cannot print or download someone else\'s test request files', function () {
    [$receiver, $receiverPersonnel] = isoAuthActor('Penerima Sampel', 'pelayanan_konsumen');
    [$outsider, $outsiderPersonnel] = isoAuthActor('Penerima Sampel Akun Lain', 'pelayanan_konsumen');
    [$preparer, $preparerPersonnel] = isoAuthActor('Penyiap LHU', 'koordinator_administrasi');
    [$reviewer, $reviewerPersonnel] = isoAuthActor('Kaji Ulang', 'koordinator_teknis');

    $request = IsoTestRequest::query()->create([
        'request_number' => 'PU-AUTH-0001',
        'customer_name' => 'Pelanggan Uji',
        'received_on' => today()->subDay(),
        'test_method' => 'Metode uji',
        'status' => IsoTestRequest::STATUS_LHU_ISSUED,
        'created_by' => $receiver->id,
        'received_by_personnel_id' => $receiverPersonnel->id,
        'reviewer_personnel_id' => $reviewerPersonnel->id,
        'lhu_prepared_by_personnel_id' => $preparerPersonnel->id,
        'lhu_approved_by_personnel_id' => $reviewerPersonnel->id,
        'signed_form_by_personnel_id' => $receiverPersonnel->id,
        'lhu_file_path' => 'iso-17025/lhu/lhu.pdf',
        'signed_form_path' => 'iso-17025/formulir-bertanda-tangan/formulir.pdf',
    ]);
    $request->samples()->create([
        'sample_code' => 'SMP-AUTH-0001',
        'sample_name' => 'Sampel uji',
        'sample_type' => 'Agens Hayati',
        'sample_count' => 1,
    ]);
    $amendment = $request->lhuAmendments()->create([
        'amendment_number' => 1,
        'lhu_number' => 'LHU-AUTH-0001',
        'reason' => 'Perbaikan data.',
        'file_path' => 'iso-17025/lhu/amandemen.pdf',
        'original_name' => 'amandemen.pdf',
        'created_by' => $preparer->id,
    ]);
    Storage::disk('local')->put($request->lhu_file_path, 'lhu');
    Storage::disk('local')->put($request->signed_form_path, 'formulir');
    Storage::disk('local')->put($amendment->file_path, 'amandemen');

    expect($outsiderPersonnel->id)->not->toBe($receiverPersonnel->id);
    $this->actingAs($outsider);
    $this->get(route('iso-17025.test-requests.labels.print', $request))->assertForbidden();
    $this->get(route('iso-17025.test-requests.request-form.print', $request))->assertForbidden();
    $this->get(route('iso-17025.test-requests.request-form-labels.print', $request))->assertForbidden();
    $this->get(route('iso-17025.test-requests.lhu.print', $request))->assertForbidden();
    $this->get(route('iso-17025.test-requests.lhu.draft.print', $request))->assertForbidden();
    $this->get(route('iso-17025.test-requests.lhu.receipt.print', $request))->assertForbidden();
    $this->get(route('iso-17025.test-requests.lhu.combined.print', $request))->assertForbidden();
    $this->get(route('iso-17025.test-requests.lhu.download', $request))->assertForbidden();
    $this->get(route('iso-17025.test-requests.signed-form.download', $request))->assertForbidden();
    $this->get(route('iso-17025.test-requests.lhu.amendment.download', [$request, $amendment]))->assertForbidden();

    // Related actors still reach their own documents.
    $this->actingAs($preparer);
    $this->get(route('iso-17025.test-requests.lhu.download', $request))->assertOk();
    $this->get(route('iso-17025.test-requests.lhu.amendment.download', [$request, $amendment]))->assertOk();
    $this->actingAs($reviewer);
    $this->get(route('iso-17025.test-requests.request-form.print', $request))->assertOk();
    $this->actingAs($receiver);
    $this->get(route('iso-17025.test-requests.signed-form.download', $request))->assertOk();

    // A related position is not sufficient for the LHU context.
    $this->actingAs($receiver)
        ->get(route('iso-17025.test-requests.lhu.download', $request))
        ->assertForbidden();
});

test('an unrelated analyst cannot download a work form and traversal paths are rejected', function () {
    [$analyst, $analystPersonnel] = isoAuthActor('Analis Parameter', 'analis');
    [$outsider, $outsiderPersonnel] = isoAuthActor('Analis Parameter Lain', 'analis');

    $parameter = IsoTestParameter::query()->create([
        'code' => 'PAR-AUTH-01',
        'name' => 'Parameter Otorisasi',
        'work_form_path' => 'iso-17025/formulir-kerja/formulir.pdf',
        'work_form_original_name' => 'formulir.pdf',
        'default_analyst_personnel_id' => $analystPersonnel->id,
        'is_active' => true,
    ]);
    Storage::disk('local')->put($parameter->work_form_path, 'formulir');

    expect($outsiderPersonnel->id)->not->toBe($analystPersonnel->id);
    $this->actingAs($outsider)
        ->get(route('iso-17025.test-parameters.work-form', $parameter))
        ->assertForbidden();

    $this->actingAs($analyst)
        ->get(route('iso-17025.test-parameters.work-form', $parameter))
        ->assertOk();

    $parameter->update(['work_form_path' => '../rahasia.pdf']);
    $this->actingAs($analyst)
        ->get(route('iso-17025.test-parameters.work-form', $parameter))
        ->assertNotFound();
});
