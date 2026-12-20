<?php

use App\Models\IsoPersonnel;
use App\Models\IsoQualityControlPlan;
use App\Models\IsoQualityControlRecord;
use App\Models\IsoSample;
use App\Models\IsoTestMethod;
use App\Models\IsoTestRecord;
use App\Models\IsoTestRecordResult;
use App\Models\IsoTestRequest;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function qualityControlAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

function qualityControlMethod(string $code = 'QC-MET-01'): IsoTestMethod
{
    return IsoTestMethod::query()->create([
        'code' => $code,
        'name' => 'Metode Kadar Air',
        'revision' => '02',
        'is_active' => true,
    ]);
}

function qualityControlPlan(IsoTestMethod $method, array $attributes = []): IsoQualityControlPlan
{
    return IsoQualityControlPlan::query()->create(array_merge([
        'iso_test_method_id' => $method->id,
        'parameter_name' => 'Kadar Air',
        'scope' => 'Benih tanaman pangan',
        'control_type' => 'pemeriksaan_internal',
        'frequency' => 'Setiap batch',
        'acceptance_criteria' => 'Selisih dari nilai acuan maksimal 2%.',
        'is_active' => true,
    ], $attributes));
}

test('quality control records are scoped to method and parameter and preserve evaluation history', function () {
    $this->withoutVite();
    $admin = qualityControlAdmin();
    $method = qualityControlMethod();
    $analyst = IsoPersonnel::query()->create([
        'name' => 'Analis QC',
        'position' => 'analis',
        'is_active' => true,
    ]);
    $plan = qualityControlPlan($method);

    $this->actingAs($admin)
        ->post(route('iso-17025.quality-control.records.store'), [
            'iso_quality_control_plan_id' => $plan->id,
            'performed_on' => '2026-11-12',
            'analyst_personnel_id' => $analyst->id,
            'result_value' => '10.1',
            'reference_value' => '10.0',
            'unit' => '%',
            'analysis' => 'Selisih 1% dan masih dalam batas penerimaan.',
            'conformity_status' => 'sesuai',
        ])
        ->assertRedirect();

    $record = IsoQualityControlRecord::query()->firstOrFail();
    expect($record->control_type)->toBe('pemeriksaan_internal')
        ->and($record->parameter_name)->toBe('Kadar Air')
        ->and($record->acceptance_criteria)->toBe($plan->acceptance_criteria)
        ->and($record->follow_up)->toBeNull();

    $this->actingAs($admin)
        ->get(route('iso-17025.quality-control.show', $record))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('iso-17025/quality-control/show')
            ->where('record.method.code', $method->code)
            ->where('record.conformity_status', 'sesuai'));

    $this->actingAs($admin)
        ->patch(route('iso-17025.quality-control.records.reevaluate', $record), [
            'analysis' => 'Hasil ditinjau ulang dan tidak memenuhi batas.',
            'conformity_status' => 'tidak_sesuai',
        ])
        ->assertSessionHasErrors('follow_up');

    $this->actingAs($admin)
        ->patch(route('iso-17025.quality-control.records.reevaluate', $record), [
            'analysis' => 'Hasil ditinjau ulang dan tidak memenuhi batas.',
            'conformity_status' => 'tidak_sesuai',
            'follow_up' => 'Tahan hasil batch dan lakukan investigasi akar penyebab.',
        ])
        ->assertRedirect();

    expect($record->refresh()->conformity_status)->toBe('tidak_sesuai')
        ->and($record->follow_up)->toContain('investigasi')
        ->and($record->events()->count())->toBe(2);
});

test('retest control copies its baseline from the linked method and parameter result', function () {
    $admin = qualityControlAdmin();
    $method = qualityControlMethod('QC-MET-02');
    $analyst = IsoPersonnel::query()->create([
        'name' => 'Analis Pengujian Ulang',
        'position' => 'analis',
        'is_active' => true,
    ]);
    $plan = qualityControlPlan($method, [
        'control_type' => 'pengujian_ulang',
        'parameter_name' => 'Kadar Air',
    ]);
    $request = IsoTestRequest::query()->create([
        'request_number' => 'REQ-QC-0001',
        'customer_name' => 'Pemohon QC',
        'received_on' => '2026-11-10',
        'test_method' => $method->name,
        'status' => IsoTestRequest::STATUS_TESTED,
    ]);
    $sample = IsoSample::query()->create([
        'iso_test_request_id' => $request->id,
        'sample_code' => 'SMP/QC/0001',
        'sample_name' => 'Sampel QC',
    ]);
    $sourceRecord = IsoTestRecord::query()->create([
        'iso_sample_id' => $sample->id,
        'iso_test_method_id' => $method->id,
        'analyst_personnel_id' => $analyst->id,
        'tested_on' => '2026-11-11',
        'status' => IsoTestRecord::STATUS_APPROVED,
    ]);
    IsoTestRecordResult::query()->create([
        'iso_test_record_id' => $sourceRecord->id,
        'parameter_name' => 'Kadar Air',
        'result_value' => '10.0',
        'unit' => '%',
    ]);

    $this->actingAs($admin)
        ->post(route('iso-17025.quality-control.records.store'), [
            'iso_quality_control_plan_id' => $plan->id,
            'iso_test_record_id' => $sourceRecord->id,
            'performed_on' => '2026-11-12',
            'analyst_personnel_id' => $analyst->id,
            'result_value' => '10.2',
            'unit' => '%',
            'analysis' => 'Selisih 2% masih memenuhi kriteria.',
            'conformity_status' => 'sesuai',
        ])
        ->assertRedirect();

    $record = IsoQualityControlRecord::query()->firstOrFail();
    expect($record->iso_test_record_id)->toBe($sourceRecord->id)
        ->and($record->comparison_value)->toBe('10.0')
        ->and($record->result_value)->toBe('10.2');
});

test('quality control plans require a technical coordinator and avoid duplicate scopes', function () {
    $method = qualityControlMethod('QC-MET-03');
    $planPayload = [
        'iso_test_method_id' => $method->id,
        'parameter_name' => 'Kadar Air',
        'scope' => 'Benih tanaman pangan',
        'control_type' => 'pemeriksaan_internal',
        'frequency' => 'Setiap batch',
        'acceptance_criteria' => 'Selisih maksimum 2%.',
    ];
    $analystUser = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'is_active' => true,
        'email_verified_at' => now(),
        'access_modules' => ['iso'],
    ]);
    IsoPersonnel::query()->create([
        'user_id' => $analystUser->id,
        'name' => $analystUser->name,
        'position' => 'analis',
        'is_active' => true,
    ]);

    $this->actingAs($analystUser)
        ->post(route('iso-17025.quality-control.plans.store'), $planPayload)
        ->assertForbidden();

    $this->actingAs(qualityControlAdmin())
        ->post(route('iso-17025.quality-control.plans.store'), $planPayload)
        ->assertRedirect();

    $this->actingAs(qualityControlAdmin())
        ->post(route('iso-17025.quality-control.plans.store'), $planPayload)
        ->assertSessionHasErrors('parameter_name');

    expect(IsoQualityControlPlan::query()->count())->toBe(1);
});
