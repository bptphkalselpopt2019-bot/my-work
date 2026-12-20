<?php

use App\Models\IsoAuditAssignmentLetter;
use App\Models\IsoAuditPlanItem;
use App\Models\IsoInternalAudit;
use App\Models\IsoInternalAuditChecklistItem;
use App\Models\IsoInternalAuditProgram;
use App\Models\IsoNonconformity;
use App\Models\IsoPersonnel;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function workflowUser(string $name, string $position): array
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
        'employee_number' => 'NIP-'.str_pad((string) personnelSequence(), 4, '0', STR_PAD_LEFT),
        'is_active' => true,
    ]);

    return [$user, $personnel];
}

function personnelSequence(): int
{
    static $sequence = 0;

    return ++$sequence;
}

function workflowProgram(): IsoInternalAuditProgram
{
    return IsoInternalAuditProgram::query()->create([
        'number' => '02/IA/'.now()->year,
        'name' => 'Program Audit Manual',
        'year' => now()->year,
        'audit_type' => 'Audit Internal',
        'objectives' => 'Menilai kesesuaian sistem manajemen laboratorium.',
        'scope' => 'Manajemen mutu dan pengujian',
        'criteria' => 'SNI ISO/IEC 17025:2017',
        'frequency' => '1 kali per tahun',
        'planned_on' => today()->addDays(2),
        'method' => 'Wawancara, observasi, dan penelusuran dokumen.',
        'status' => 'aktif',
    ]);
}

function workflowAudit(IsoInternalAuditProgram $program, IsoPersonnel $auditor): IsoInternalAudit
{
    $audit = IsoInternalAudit::query()->create([
        'iso_internal_audit_program_id' => $program->id,
        'scheduled_on' => today()->addDays(3),
        'auditor_personnel_id' => $auditor->id,
        'scope' => 'Manajemen mutu dan pengujian',
        'audit_type' => $program->audit_type,
        'criteria' => $program->criteria,
        'standard' => 'SNI ISO/IEC 17025:2017',
        'status' => 'terjadwal',
    ]);
    $audit->update(['audit_code' => sprintf('IA-%d-%04d', $audit->scheduled_on->year, $audit->id)]);

    return $audit;
}

test('the audit program stores the full manual planning form and is inherited by the audit', function () {
    [$manager, $managerPersonnel] = workflowUser('Manajer Mutu Program', 'koordinator_mutu');
    [$auditor, $auditorPersonnel] = workflowUser('Lead Auditor Program', 'analis');

    $this->actingAs($manager)
        ->post(route('iso-17025.internal-audits.programs.store'), [
            'number' => '01/IA/'.now()->year,
            'name' => 'Program Audit Manual',
            'year' => now()->year,
            'audit_type' => 'Audit Internal',
            'objectives' => 'Menilai kesesuaian sistem manajemen laboratorium.',
            'scope' => 'Seluruh proses sistem manajemen laboratorium.',
            'criteria' => 'SNI ISO/IEC 17025:2017',
            'frequency' => '1 kali per tahun',
            'planned_on' => today()->addDays(2)->format('Y-m-d'),
            'method' => 'Wawancara dan penelusuran dokumen.',
            'lead_auditor_personnel_id' => $auditorPersonnel->id,
            'audit_team' => 'Tim Audit Internal',
            'responsibility' => 'Koordinator Mutu',
            'planning_requirements' => 'Dokumen mutu tersedia.',
            'reporting' => 'Laporan diserahkan maksimal 7 hari kerja.',
        ])
        ->assertRedirect();

    $program = IsoInternalAuditProgram::query()->firstOrFail();
    expect($program->number)->toBe('01/IA/'.now()->year)
        ->and($program->scope)->toBe('Seluruh proses sistem manajemen laboratorium.')
        ->and($program->audit_type)->toBe('Audit Internal')
        ->and($program->criteria)->toBe('SNI ISO/IEC 17025:2017')
        ->and($program->lead_auditor_personnel_id)->toBe($auditorPersonnel->id)
        ->and($program->reporting)->toBe('Laporan diserahkan maksimal 7 hari kerja.');

    $this->actingAs($manager)
        ->post(route('iso-17025.internal-audits.store'), [
            'iso_internal_audit_program_id' => $program->id,
            'scheduled_on' => today()->addDays(3)->format('Y-m-d'),
            'date_to' => today()->addDays(5)->format('Y-m-d'),
            'auditor_personnel_id' => $auditorPersonnel->id,
            'scope' => 'Seluruh proses laboratorium',
        ])
        ->assertRedirect();

    $audit = IsoInternalAudit::query()->firstOrFail();
    expect($audit->audit_type)->toBe('Audit Internal')
        ->and($audit->criteria)->toBe('SNI ISO/IEC 17025:2017')
        ->and($audit->standard)->toBe('SNI ISO/IEC 17025:2017')
        ->and($audit->date_to->toDateString())->toBe(today()->addDays(5)->toDateString());

    $this->actingAs($manager)
        ->get(route('iso-17025.internal-audits.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('programs.0.number', '01/IA/'.now()->year)
            ->where('programs.0.criteria', 'SNI ISO/IEC 17025:2017')
            ->where('auditors.0.employee_number', $auditorPersonnel->employee_number));
});

test('assignment letters and audit plans are managed by the right roles and can be printed', function () {
    [$manager] = workflowUser('Manajer Surat Tugas', 'koordinator_mutu');
    [$auditor, $auditorPersonnel] = workflowUser('Auditor Jadwal', 'penanggung_jawab_mutu');
    [$otherAuditor, $otherPersonnel] = workflowUser('Auditor Lain', 'analis');
    $program = workflowProgram();
    $audit = workflowAudit($program, $auditorPersonnel);

    $this->actingAs($manager)
        ->get(route('iso-17025.internal-audits.assignment', $audit))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/internal-audits/assignment')
            ->where('audit.audit_code', $audit->audit_code));

    $this->actingAs($manager)
        ->post(route('iso-17025.internal-audits.assignment.store', $audit), [
            'letter_number' => 'ST-AUD-001',
            'issued_on' => today()->format('Y-m-d'),
            'notes' => 'Tugas dilaksanakan sesuai jadwal.',
            'items' => [
                [
                    'iso_personnel_id' => $auditorPersonnel->id,
                    'name' => $auditorPersonnel->name,
                    'employee_number' => $auditorPersonnel->employee_number,
                    'position' => 'Ketua Tim Audit',
                    'team' => 'Tim Audit Internal',
                    'is_lead' => true,
                ],
                [
                    'iso_personnel_id' => $otherPersonnel->id,
                    'name' => $otherPersonnel->name,
                    'employee_number' => $otherPersonnel->employee_number,
                    'position' => 'Anggota',
                    'team' => 'Tim Audit Internal',
                    'is_lead' => false,
                ],
            ],
        ])
        ->assertRedirect();

    $letter = IsoAuditAssignmentLetter::query()->firstOrFail();
    expect($letter->items()->count())->toBe(2)
        ->and($letter->items()->where('is_lead', true)->first()->name)->toBe($auditorPersonnel->name);

    $this->actingAs($manager)
        ->get(route('iso-17025.internal-audits.assignment.print', $audit))
        ->assertOk()
        ->assertSee('SURAT TUGAS AUDIT INTERNAL');

    $this->actingAs($auditor)
        ->get(route('iso-17025.internal-audits.plan', $audit))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/internal-audits/plan')
            ->where('audit.audit_code', $audit->audit_code));

    $this->actingAs($auditor)
        ->post(route('iso-17025.internal-audits.plan.items.store', $audit), [
            'day_date' => today()->addDays(3)->format('Y-m-d'),
            'time_start' => '08:00',
            'time_end' => '10:30',
            'area' => 'Laboratorium Kimia',
            'activity' => 'Pemeriksaan klausul 7.2',
            'auditee_pic' => 'Kepala Laboratorium',
            'auditor' => $auditor->name,
            'auditor_origin_function' => 'Penanggung Jawab Mutu',
        ])
        ->assertRedirect();

    $planItem = IsoAuditPlanItem::query()->firstOrFail();
    expect($planItem->area)->toBe('Laboratorium Kimia');

    $this->actingAs($auditor)
        ->patch(route('iso-17025.internal-audits.plan.items.update', [$audit, $planItem]), [
            'day_date' => today()->addDays(4)->format('Y-m-d'),
            'area' => 'Laboratorium Mikrobiologi',
            'activity' => 'Pemeriksaan klausul 7.5',
        ])
        ->assertRedirect();
    expect($planItem->refresh()->area)->toBe('Laboratorium Mikrobiologi');

    $this->actingAs($auditor)
        ->get(route('iso-17025.internal-audits.plan.print', $audit))
        ->assertOk()
        ->assertSee('JADWAL PELAKSANAAN AUDIT INTERNAL');

    $this->actingAs($auditor)
        ->delete(route('iso-17025.internal-audits.plan.items.destroy', [$audit, $planItem]))
        ->assertRedirect();
    expect(IsoAuditPlanItem::query()->count())->toBe(0);

    $this->actingAs($otherAuditor)
        ->get(route('iso-17025.internal-audits.assignment', $audit))
        ->assertForbidden();
    $this->actingAs($otherAuditor)
        ->get(route('iso-17025.internal-audits.plan', $audit))
        ->assertForbidden();
});

test('checklist supports nested clauses, considerations, and printable evidence', function () {
    [$manager] = workflowUser('Manajer Checklist', 'koordinator_mutu');
    [$auditor, $auditorPersonnel] = workflowUser('Auditor Checklist Bertingkat', 'analis');
    $program = workflowProgram();
    $audit = workflowAudit($program, $auditorPersonnel);

    $group = $audit->checklistItems()->create([
        'kind' => 'group',
        'clause' => '4. Ketentuan Umum',
        'requirement' => 'Ketentuan umum laboratorium',
        'sort_order' => 1,
    ]);
    $clause = $audit->checklistItems()->create([
        'kind' => 'clause',
        'parent_id' => $group->id,
        'clause' => '4.1 Ketidakberpihakan',
        'requirement' => 'Laboratorium harus tidak berpihak.',
        'sort_order' => 2,
    ]);
    $this->actingAs($manager)
        ->post(route('iso-17025.internal-audits.checklist.items.store', $audit), [
            'parent_id' => $clause->id,
            'kind' => 'item',
            'clause' => '4.1.2',
            'requirement' => 'Apakah tinjauan manajemen dilakukan secara berkala?',
            'considerations' => "Tinjauan Manajemen\nKode etik / Code of conduct\nFormulir pernyataan kerahasiaan",
        ])
        ->assertRedirect();

    $item = IsoInternalAuditChecklistItem::query()->where('clause', '4.1.2')->firstOrFail();
    expect($item->parent_id)->toBe($clause->id)
        ->and($item->considerations)->toContain('Kode etik');

    $this->actingAs($manager)
        ->get(route('iso-17025.internal-audits.checklist.manage', ['audit' => $audit->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('checklistItems.2.parent_id', $clause->id)
            ->where('checklistItems.2.considerations', $item->considerations)
            ->where('checkResults.tidak_berlaku', 'N.A.'));

    $this->actingAs($auditor)
        ->get(route('iso-17025.internal-audits.checklist.print', $audit))
        ->assertOk()
        ->assertSee('DAFTAR PERIKSA AUDIT INTERNAL')
        ->assertSee('4.1.2');

    $letter = $audit->assignmentLetter()->create([
        'letter_number' => 'ST-AUD-LAPORAN',
        'issued_on' => today(),
        'issued_by' => $manager->id,
    ]);
    $letter->items()->create([
        'iso_personnel_id' => $auditorPersonnel->id,
        'name' => 'Anggota Tim Audit Laporan',
        'employee_number' => 'NIP-LAPORAN',
        'position' => 'Auditor',
        'team' => 'Tim Audit Internal',
        'is_lead' => true,
        'sort_order' => 1,
    ]);

    $audit->update([
        'lab_name' => 'Laboratorium Pengujian BPT',
        'standard' => 'SNI ISO/IEC 17025:2017',
        'date_to' => today()->addDays(4),
        'audit_type' => 'Audit Internal',
        'audit_objectives' => ['kesesuaian_sm', 'efektivitas_sm'],
        'observation_count' => 1,
        'observation_notes' => 'Observasi tindak lanjut.',
        'nc_category1_due_on' => today()->addDays(14),
        'nc_category2_due_on' => today()->addDays(30),
        'auditee_representative' => 'Wakil Laboratorium',
    ]);

    $this->actingAs($auditor)
        ->get(route('iso-17025.internal-audits.report.print', $audit))
        ->assertOk()
        ->assertSee('LAPORAN HASIL AUDIT INTERNAL')
        ->assertSee('Laboratorium Pengujian BPT')
        ->assertSee('Kinerja & Identifikasi Peluang')
        ->assertSee('Anggota Tim Audit Laporan')
        ->assertSee('Rencana penyelesaian NC Kategori 1');
});

test('the NCR form records extended identification, evidence, verification, and closure', function () {
    Storage::fake('local');
    [$manager, $managerPersonnel] = workflowUser('Verifikator NCR', 'koordinator_mutu');
    [$pic, $picPersonnel] = workflowUser('PIC NCR Lengkap', 'analis');

    $this->actingAs($manager)
        ->post(route('iso-17025.nonconformities.store'), [
            'title' => 'Rekaman kalibrasi tidak lengkap',
            'problem_description' => 'Rekaman kalibrasi peralatan tidak menunjukkan hasil penyesuaian.',
            'ncr_date' => today()->format('Y-m-d'),
            'auditor_observer_name' => 'Auditor Observer',
            'auditor_function' => 'Koordinator Mutu',
            'auditi_pic_name' => 'PIC Laboratorium',
            'auditi_function' => 'Kepala Laboratorium',
            'source_of_finding' => 'Audit Internal IA-2026-0001',
            'criteria_violated' => 'SNI ISO/IEC 17025:2017 klausul 6.4.6',
            'category' => 'kategori_1',
            'clause' => '6.4.6',
            'document_item' => 'Form Kalibrasi',
            'responsible_personnel_id' => $picPersonnel->id,
            'due_on' => today()->addDays(10)->format('Y-m-d'),
            'correction_evidence' => UploadedFile::fake()->create('koreksi.pdf', 100, 'application/pdf'),
            'corrective_evidence' => UploadedFile::fake()->create('tindakan.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect();

    $item = IsoNonconformity::query()->firstOrFail();
    expect($item->category)->toBe('kategori_1')
        ->and($item->clause)->toBe('6.4.6')
        ->and($item->correction_evidence_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists($item->correction_evidence_path))->toBeTrue()
        ->and($item->corrective_evidence_path)->not->toBeNull();

    $this->actingAs($pic)
        ->patch(route('iso-17025.nonconformities.actions', $item), [
            'correction' => 'Melengkapi rekaman kalibrasi.',
            'root_cause' => 'Tidak ada daftar periksa kalibrasi.',
            'corrective_action' => 'Menerapkan daftar periksa kalibrasi bulanan.',
            'root_cause_investigated_by' => 'PIC Laboratorium',
            'correction_by' => 'Teknisi',
            'corrective_action_by' => 'Kepala Laboratorium',
        ])
        ->assertRedirect();
    expect($item->refresh()->corrective_action_by)->toBe('Kepala Laboratorium');

    $this->actingAs($pic)
        ->post(route('iso-17025.nonconformities.submit', $item), [
            'correction' => 'Melengkapi rekaman kalibrasi.',
            'root_cause' => 'Tidak ada daftar periksa kalibrasi.',
            'corrective_action' => 'Menerapkan daftar periksa kalibrasi bulanan.',
        ])
        ->assertRedirect();

    $this->actingAs($manager)
        ->post(route('iso-17025.nonconformities.verify', $item), [
            'verification_result' => 'diterima',
            'verification_notes' => 'Bukti koreksi dan tindakan memadai.',
            'conclusion' => 'Temuan dapat ditutup setelah evaluasi efektivitas.',
        ])
        ->assertRedirect();
    expect($item->refresh()->conclusion)->toBe('Temuan dapat ditutup setelah evaluasi efektivitas.');

    $this->actingAs($manager)
        ->post(route('iso-17025.nonconformities.effectiveness', $item), [
            'effectiveness_result' => 'efektif',
            'effectiveness_notes' => 'Tidak ditemukan pengulangan pada audit berikutnya.',
            'update_risk_register' => true,
        ])
        ->assertRedirect();

    expect($item->refresh()->status)->toBe('ditutup')
        ->and($item->update_risk_register)->toBeTrue();

    $this->actingAs($manager)
        ->get(route('iso-17025.nonconformities.print', $item))
        ->assertOk()
        ->assertSee('FORMULIR KETIDAKSESUAIAN (NCR)')
        ->assertSee('Mutakhirkan Register Risiko');
    $this->actingAs($manager)
        ->get(route('iso-17025.nonconformities.correction-evidence', $item))
        ->assertOk();
    $this->actingAs($manager)
        ->get(route('iso-17025.nonconformities.corrective-evidence', $item))
        ->assertOk();
});
