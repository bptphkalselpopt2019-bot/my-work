<?php

use App\Models\ActivityDocumentation;
use App\Models\ActivityMonitoring;
use App\Models\Commodity;
use App\Models\Distribution;
use App\Models\OptAttackReport;
use App\Models\OptTarget;
use App\Models\PesticideRequest;
use App\Models\Region;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function activityDocumentationContext(): array
{
    $user = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $province = Region::query()->create([
        'level' => Region::LEVEL_PROVINSI,
        'name' => 'Provinsi Kegiatan',
        'is_active' => true,
    ]);
    $kabupaten = Region::query()->create([
        'parent_id' => $province->id,
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Kabupaten Kegiatan',
        'is_active' => true,
    ]);
    $kecamatan = Region::query()->create([
        'parent_id' => $kabupaten->id,
        'level' => Region::LEVEL_KECAMATAN,
        'name' => 'Kecamatan Kegiatan',
        'is_active' => true,
    ]);
    $desa = Region::query()->create([
        'parent_id' => $kecamatan->id,
        'level' => Region::LEVEL_DESA,
        'name' => 'Desa Kegiatan',
        'is_active' => true,
    ]);
    $commodity = Commodity::query()->create([
        'name' => 'Padi Kegiatan',
        'group_name' => 'Pangan',
        'is_active' => true,
    ]);

    return compact('user', 'kabupaten', 'kecamatan', 'desa', 'commodity');
}

test('activity documentation is persisted with stock and OPT report links', function () {
    Storage::fake('public');
    $context = activityDocumentationContext();
    $target = OptTarget::query()->create([
        'name' => 'Wereng Kegiatan',
        'type' => 'Hama',
        'is_active' => true,
    ]);
    $context['commodity']->optTargets()->attach($target);

    $report = OptAttackReport::query()->create([
        'reported_by' => $context['user']->id,
        'year' => now()->year,
        'month' => now()->month,
        'period' => 'I',
        'kabupaten_id' => $context['kabupaten']->id,
        'kecamatan_id' => $context['kecamatan']->id,
        'desa_id' => $context['desa']->id,
        'commodity_id' => $context['commodity']->id,
        'opt_target_id' => $target->id,
        'planting_area' => 2,
        'validated_at' => null,
        'verification_status' => OptAttackReport::VERIFICATION_PENDING,
    ]);
    $request = PesticideRequest::query()->create([
        'number' => 'REQ-KEGIATAN-1',
        'user_id' => $context['user']->id,
        'date' => now()->toDateString(),
        'commodity_id' => $context['commodity']->id,
        'status' => PesticideRequest::STATUS_COMPLETED,
    ]);
    $distribution = Distribution::query()->create([
        'number' => 'DIST-KEGIATAN-1',
        'pesticide_request_id' => $request->id,
        'date' => now()->toDateString(),
        'status' => 'issued',
        'created_by' => $context['user']->id,
    ]);

    $this->actingAs($context['user'])
        ->post(route('activity-documentation.store'), [
            'activity_type' => 'Gerakan Pengendalian',
            'activity_date' => now()->toDateString(),
            'activity_name' => 'Pengendalian wereng',
            'incident_category' => 'opt',
            'incident_name' => 'Wereng',
            'commodity_id' => $context['commodity']->id,
            'participants' => 12,
            'kabupaten_id' => $context['kabupaten']->id,
            'kecamatan_id' => $context['kecamatan']->id,
            'desa_id' => $context['desa']->id,
            'affected_area' => 1.5,
            'handled_area' => 1.25,
            'methods' => ['Pestisida'],
            'distribution_id' => $distribution->id,
            'opt_report_id' => $report->id,
            'attachments' => [UploadedFile::fake()->image('foto-kegiatan.jpg')],
        ])
        ->assertRedirect(route('activity-documentation.index'));

    $activity = ActivityDocumentation::query()->firstOrFail();
    expect($activity->distribution_id)->toBe($distribution->id)
        ->and($activity->opt_report_id)->toBe($report->id)
        ->and($activity->methods)->toBe(['Pestisida']);

    $monitoringPayload = [
        'monitoring_date' => now()->toDateString(),
        'result' => 'Populasi wereng menurun setelah pengendalian.',
        'follow_up_required' => '1',
        'attachments' => [UploadedFile::fake()->image('hasil-pantau.jpg')],
    ];
    $this->actingAs($context['user'])
        ->post(route('activity-documentation.monitorings.store', $activity), $monitoringPayload)
        ->assertSessionHasErrors('follow_up');
    expect(ActivityMonitoring::query()->count())->toBe(0);

    $this->post(route('activity-documentation.monitorings.store', $activity), $monitoringPayload + [
        'follow_up' => 'Lakukan pemantauan ulang pekan depan.',
    ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();
    expect($activity->monitorings()->count())->toBe(1)
        ->and($activity->monitorings()->firstOrFail()->follow_up_required)->toBeTrue();

    $otherVillage = Region::query()->create([
        'parent_id' => $context['kecamatan']->id,
        'level' => Region::LEVEL_DESA,
        'name' => 'Desa Lain',
        'is_active' => true,
    ]);
    ActivityDocumentation::query()->create([
        'created_by' => $context['user']->id,
        'activity_type' => 'Monitoring / Survei',
        'activity_date' => now()->toDateString(),
        'activity_name' => 'Survei wilayah lain',
        'incident_category' => 'opt',
        'kabupaten_id' => $context['kabupaten']->id,
        'kecamatan_id' => $context['kecamatan']->id,
        'desa_id' => $otherVillage->id,
    ]);

    $this->actingAs($context['user'])
        ->get(route('activity-documentation.index', [
            'distribution_id' => $distribution->id,
            'region_id' => $context['desa']->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('activity-documentation/index')
            ->has('records.data', 1)
            ->where('records.data.0.activityName', 'Pengendalian wereng')
            ->where('records.data.0.monitorings.0.result', 'Populasi wereng menurun setelah pengendalian.')
            ->where('records.data.0.monitorings.0.followUp', 'Lakukan pemantauan ulang pekan depan.')
            ->where('records.data.0.canAddMonitoring', true)
            ->where('records.data.0.distribution.number', 'DIST-KEGIATAN-1')
            ->where('selectedDistributionId', $distribution->id)
            ->where('records.data.0.optReport.year', now()->year));

    $this->actingAs($context['user'])
        ->get(route('distributions.show', $distribution))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('bridage/distributions/show')
            ->where('activityDocumentations.0.activity_name', 'Pengendalian wereng')
            ->where('activityDocumentations.0.attachments.0.name', 'foto-kegiatan.jpg'));
});

test('activity documentation rejects mismatched handled area and region hierarchy', function () {
    $context = activityDocumentationContext();

    $this->actingAs($context['user'])
        ->from(route('activity-documentation.index'))
        ->post(route('activity-documentation.store'), [
            'activity_type' => 'Monitoring / Survei',
            'activity_date' => now()->toDateString(),
            'activity_name' => 'Survei lapangan',
            'incident_category' => 'dpi',
            'kabupaten_id' => $context['kabupaten']->id,
            'kecamatan_id' => $context['kecamatan']->id,
            'desa_id' => $context['kabupaten']->id,
            'affected_area' => 1,
            'handled_area' => 1,
        ])
        ->assertRedirect(route('activity-documentation.index'))
        ->assertSessionHasErrors('desa_id');

    expect(ActivityDocumentation::query()->count())->toBe(0);
});

test('activity monitoring requires evidence and is restricted to its creator or an administrator', function () {
    $context = activityDocumentationContext();
    $activity = ActivityDocumentation::query()->create([
        'created_by' => $context['user']->id,
        'activity_type' => 'Gerakan Pengendalian',
        'activity_date' => today()->subDay()->toDateString(),
        'activity_name' => 'Pengendalian uji',
        'incident_category' => 'opt',
        'kabupaten_id' => $context['kabupaten']->id,
        'kecamatan_id' => $context['kecamatan']->id,
        'desa_id' => $context['desa']->id,
    ]);
    $monitoringData = [
        'monitoring_date' => today()->toDateString(),
        'result' => 'Serangan berkurang.',
        'follow_up_required' => '0',
    ];
    $otherUser = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['reporting'],
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($otherUser)
        ->post(route('activity-documentation.monitorings.store', $activity), $monitoringData)
        ->assertForbidden();

    $this->actingAs($context['user'])
        ->post(route('activity-documentation.monitorings.store', $activity), $monitoringData)
        ->assertSessionHasErrors('attachments');
});
