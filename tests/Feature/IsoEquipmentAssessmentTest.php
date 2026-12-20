<?php

use App\Models\IsoEquipment;
use App\Models\IsoEquipmentAssessment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function equipmentAssessmentAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

function equipmentAssessmentFixture(array $attributes = []): IsoEquipment
{
    return IsoEquipment::query()->create(array_merge([
        'code' => 'EQ-ASSESS-01',
        'name' => 'Neraca Analitik',
        'status' => 'aktif',
        'suitability_status' => 'belum_dievaluasi',
    ], $attributes));
}

function equipmentAssessmentPayload(array $overrides = []): array
{
    return array_merge([
        'type' => 'kalibrasi',
        'performed_on' => '2026-11-12',
        'provider' => 'Laboratorium Kalibrasi Terakreditasi',
        'certificate_number' => 'CERT-2026-001',
        'result' => 'Penyimpangan massa 0,001 g.',
        'acceptance_criteria' => 'Penyimpangan maksimum 0,005 g.',
        'evaluation' => 'layak',
        'evaluation_notes' => 'Hasil berada di dalam batas penerimaan.',
        'next_due_on' => '2027-11-12',
    ], $overrides);
}

test('equipment suitability is updated only with a recorded evaluation', function () {
    $admin = equipmentAssessmentAdmin();
    $equipment = equipmentAssessmentFixture();
    $payload = equipmentAssessmentPayload();
    unset($payload['evaluation']);

    $this->actingAs($admin)
        ->post(route('iso-17025.equipment-assessments.store', $equipment), $payload)
        ->assertSessionHasErrors('evaluation');

    expect($equipment->fresh()->suitability_status)->toBe('belum_dievaluasi')
        ->and(IsoEquipmentAssessment::query()->count())->toBe(0);
});

test('evaluated calibration updates equipment suitability and schedule and retains its certificate', function () {
    Storage::fake('local');
    $admin = equipmentAssessmentAdmin();
    $equipment = equipmentAssessmentFixture();

    $this->actingAs($admin)
        ->post(route('iso-17025.equipment-assessments.store', $equipment), equipmentAssessmentPayload([
            'certificate' => UploadedFile::fake()->create('sertifikat-kalibrasi.pdf', 100, 'application/pdf'),
        ]))
        ->assertRedirect();

    $assessment = IsoEquipmentAssessment::query()->firstOrFail();
    $equipment->refresh();
    expect($equipment->suitability_status)->toBe('layak')
        ->and($equipment->last_calibrated_on?->format('Y-m-d'))->toBe('2026-11-12')
        ->and($equipment->next_calibration_on?->format('Y-m-d'))->toBe('2027-11-12')
        ->and($assessment->evaluation)->toBe('layak')
        ->and($assessment->evaluated_by)->toBe($admin->id);
    Storage::disk('local')->assertExists($assessment->certificate_path);

    $this->actingAs($admin)
        ->get(route('iso-17025.equipment-assessments.certificate', $assessment))
        ->assertOk();
});

test('failed interim check marks the equipment not suitable and records its next reminder', function () {
    $admin = equipmentAssessmentAdmin();
    $equipment = equipmentAssessmentFixture(['code' => 'EQ-ASSESS-02']);

    $this->actingAs($admin)
        ->post(route('iso-17025.equipment-assessments.store', $equipment), equipmentAssessmentPayload([
            'type' => 'pengecekan_antara',
            'provider' => null,
            'certificate_number' => null,
            'evaluation' => 'tidak_layak',
            'evaluation_notes' => 'Penyimpangan melewati batas.',
            'next_due_on' => '2026-12-12',
        ]))
        ->assertRedirect();

    $equipment->refresh();
    expect($equipment->suitability_status)->toBe('tidak_layak')
        ->and($equipment->last_interim_check_on?->format('Y-m-d'))->toBe('2026-11-12')
        ->and($equipment->next_interim_check_on?->format('Y-m-d'))->toBe('2026-12-12');
});

test('calibration schedule page highlights due checks and filters by suitability', function () {
    $this->withoutVite();
    $admin = equipmentAssessmentAdmin();
    equipmentAssessmentFixture([
        'code' => 'EQ-ASSESS-03',
        'next_calibration_on' => today()->addDays(10),
        'next_interim_check_on' => today()->addDays(20),
    ]);

    $this->actingAs($admin)
        ->get(route('iso-17025.equipment-assessments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/equipment-calibrations/index')
            ->where('equipment.data.0.calibration_due', true)
            ->where('equipment.data.0.interim_check_due', true)
            ->where('stats.calibration_due', 1)
            ->where('stats.interim_check_due', 1));
});
