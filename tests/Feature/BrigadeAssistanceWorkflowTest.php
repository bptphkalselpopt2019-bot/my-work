<?php

use App\Models\BastDocument;
use App\Models\Commodity;
use App\Models\Distribution;
use App\Models\MeasurementUnit;
use App\Models\OptTarget;
use App\Models\Pesticide;
use App\Models\PesticideBatch;
use App\Models\PesticideCategory;
use App\Models\PesticideRequest;
use App\Models\PestisidaOpt;
use App\Models\Region;
use App\Models\StockTransaction;
use App\Models\StockTransactionDetail;
use App\Models\User;
use App\Services\StockLedger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function brigadeWorkflowFixture(): array
{
    $suffix = Str::random(8);
    $category = PesticideCategory::query()->create([
        'code' => 'BWF-'.$suffix,
        'name' => 'Brigade Workflow '.$suffix,
        'is_active' => true,
    ]);
    $commodity = Commodity::query()->create(['code' => 'BWF-'.$suffix, 'name' => 'Komoditas '.$suffix]);
    $optTarget = OptTarget::query()->create([
        'name' => 'OPT '.$suffix,
        'type' => 'hama',
        'is_active' => true,
    ]);
    $pesticide = Pesticide::query()->create([
        'code' => 'BWF-'.$suffix,
        'trade_name' => 'Pestisida '.$suffix,
        'active_ingredient' => 'Bahan aktif',
        'category_id' => $category->id,
        'unit' => 'Liter',
        'min_stock' => 0,
        'is_active' => true,
    ]);
    $pesticide->commodities()->attach($commodity->id);
    $pesticide->optTargets()->attach($optTarget->id);

    // Eligibility is read from the canonical recommendation table.
    PestisidaOpt::create([
        'pesticide_id' => $pesticide->id,
        'commodity_id' => $commodity->id,
        'opt_target_id' => $optTarget->id,
        'verification_status' => PestisidaOpt::VERIFICATION_STATUSES[1],
    ]);

    return compact('commodity', 'optTarget', 'pesticide');
}

function brigadeWorkflowRegions(): void
{
    $province = Region::firstOrCreate([
        'level' => Region::LEVEL_PROVINSI,
        'name' => 'Kalimantan Selatan',
    ], ['is_active' => true]);
    $regency = Region::firstOrCreate([
        'level' => Region::LEVEL_KABUPATEN,
        'name' => 'Tanah Laut',
    ], ['parent_id' => $province->id, 'is_active' => true]);
    $district = Region::firstOrCreate([
        'level' => Region::LEVEL_KECAMATAN,
        'name' => 'Pelaihari',
    ], ['parent_id' => $regency->id, 'is_active' => true]);
    Region::firstOrCreate([
        'level' => Region::LEVEL_DESA,
        'name' => 'Angsau',
    ], ['parent_id' => $district->id, 'is_active' => true]);
}

function brigadeWorkflowPayload(array $fixture): array
{
    brigadeWorkflowRegions();

    return [
        'date' => now()->toDateString(),
        'farmer_group' => 'Kelompok Tani Sejahtera',
        'kabupaten' => 'Tanah Laut',
        'kecamatan' => 'Pelaihari',
        'desa' => 'Angsau',
        'impact_type' => 'opt',
        'commodity_id' => $fixture['commodity']->id,
        'opt_target_id' => $fixture['optTarget']->id,
        'attack_area' => 3.5,
        'control_area' => 2,
        'reason' => 'Serangan meningkat dan perlu pengendalian segera.',
        'items' => [[
            'pesticide_id' => $fixture['pesticide']->id,
            'quantity_requested' => 5,
            'unit' => 'Liter',
        ]],
    ];
}

function brigadeWorkflowStock(array $fixture, User $user, float $quantity = 10): PesticideBatch
{
    $suffix = Str::random(8);
    $batch = PesticideBatch::query()->create([
        'pesticide_id' => $fixture['pesticide']->id,
        'batch_number' => 'BWF-BATCH-'.$suffix,
        'expiry_date' => now()->addMonths(3)->toDateString(),
        'quantity' => $quantity,
        'reserved_quantity' => 0,
        'unit' => 'Liter',
    ]);
    $stockIn = StockTransaction::query()->create([
        'number' => 'BWF-STOCK-IN-'.$suffix,
        'type' => 'in',
        'date' => now()->toDateString(),
        'total_quantity' => $quantity,
        'user_id' => $user->id,
    ]);
    StockTransactionDetail::query()->create([
        'stock_transaction_id' => $stockIn->id,
        'pesticide_id' => $fixture['pesticide']->id,
        'batch_id' => $batch->id,
        'batch_number' => $batch->batch_number,
        'quantity' => $quantity,
        'unit' => 'Liter',
        'direction' => 'in',
    ]);

    return $batch;
}

test('assistance request follows verification preparation handover and signed BAST completion', function () {
    Storage::fake('local');
    $fixture = brigadeWorkflowFixture();
    $requester = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade'],
        'name' => 'Petugas Pemohon',
        'is_active' => true,
    ]);
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
    ]);
    $batch = PesticideBatch::query()->create([
        'pesticide_id' => $fixture['pesticide']->id,
        'batch_number' => 'BWF-BATCH',
        'expiry_date' => now()->addMonths(3)->toDateString(),
        'quantity' => 10,
        'reserved_quantity' => 0,
        'unit' => 'Liter',
    ]);
    $stockIn = StockTransaction::query()->create([
        'number' => 'BWF-STOCK-IN',
        'type' => 'in',
        'date' => now()->toDateString(),
        'total_quantity' => 10,
        'user_id' => $admin->id,
    ]);
    StockTransactionDetail::query()->create([
        'stock_transaction_id' => $stockIn->id,
        'pesticide_id' => $fixture['pesticide']->id,
        'batch_id' => $batch->id,
        'batch_number' => $batch->batch_number,
        'quantity' => 10,
        'unit' => 'Liter',
        'direction' => 'in',
    ]);

    $this->actingAs($requester)
        ->post(route('requests.store'), brigadeWorkflowPayload($fixture) + ['action' => 'submit'])
        ->assertRedirect();

    $pesticideRequest = PesticideRequest::query()->with('details')->firstOrFail();
    expect($pesticideRequest->status)->toBe(PesticideRequest::STATUS_SUBMITTED)
        ->and($pesticideRequest->farmer_group)->toBe('Kelompok Tani Sejahtera')
        ->and($pesticideRequest->desa)->toBe('Angsau')
        ->and(StockLedger::batchBalance($batch->id))->toBe(10.0);

    $this->actingAs($admin)
        ->post(route('verification.approve', $pesticideRequest), [
            'items' => [['id' => $pesticideRequest->details[0]->id, 'quantity_approved' => 4]],
        ])
        ->assertSessionHasNoErrors();
    expect($pesticideRequest->fresh()->status)->toBe(PesticideRequest::STATUS_SUBMITTED);

    $this->post(route('verification.begin', $pesticideRequest))->assertRedirect();
    expect($pesticideRequest->fresh()->status)->toBe(PesticideRequest::STATUS_VERIFYING);

    $this->post(route('verification.approve', $pesticideRequest), [
        'items' => [['id' => $pesticideRequest->details[0]->id, 'quantity_approved' => 6]],
    ])->assertSessionHasErrors('items.0.quantity_approved');
    expect($pesticideRequest->fresh()->status)->toBe(PesticideRequest::STATUS_VERIFYING);

    $this->post(route('verification.approve', $pesticideRequest), [
        'items' => [['id' => $pesticideRequest->details[0]->id, 'quantity_approved' => 4]],
    ])->assertSessionHasErrors('items.0.approval_reason');

    $this->post(route('verification.approve', $pesticideRequest), [
        'items' => [[
            'id' => $pesticideRequest->details[0]->id,
            'quantity_approved' => 4,
            'approval_reason' => 'Penyesuaian berdasarkan stok tersedia.',
        ]],
    ])->assertRedirect();
    expect($pesticideRequest->fresh()->status)->toBe(PesticideRequest::STATUS_APPROVED)
        ->and($pesticideRequest->details()->firstOrFail()->approval_reason)->toBe('Penyesuaian berdasarkan stok tersedia.')
        ->and(StockLedger::batchBalance($batch->id))->toBe(10.0);

    $handoverData = [
        'date' => now()->toDateString(),
        'issued_by' => 'Administrator Brigade',
        'received_by' => 'Petugas Pemohon',
        'location' => 'Angsau, Pelaihari, Tanah Laut',
    ];
    $this->post(route('distributions.store', $pesticideRequest), $handoverData)
        ->assertSessionHasErrors('request');
    expect(StockTransaction::query()->where('type', 'out')->exists())->toBeFalse();

    $this->post(route('verification.prepare', $pesticideRequest))->assertRedirect();
    expect($pesticideRequest->fresh()->status)->toBe(PesticideRequest::STATUS_PREPARING)
        ->and(StockLedger::batchBalance($batch->id))->toBe(10.0);

    $this->post(route('distributions.store', $pesticideRequest), [
        'date' => now()->toDateString(),
    ])->assertSessionHasErrors(['issued_by', 'received_by', 'location']);
    expect(StockTransaction::query()->where('type', 'out')->exists())->toBeFalse();

    $this->actingAs($admin)
        ->post(route('distributions.store', $pesticideRequest), $handoverData)
        ->assertRedirect();
    $pesticideRequest->refresh();
    $bast = BastDocument::query()->where('pesticide_request_id', $pesticideRequest->id)->firstOrFail();
    $distribution = Distribution::query()
        ->with('stockTransaction.details')
        ->where('pesticide_request_id', $pesticideRequest->id)
        ->firstOrFail();
    $stockTransaction = $distribution->stockTransaction;
    expect($pesticideRequest->status)->toBe(PesticideRequest::STATUS_PROCESSING)
        ->and($bast->status)->toBe(BastDocument::STATUS_PENDING_UPLOAD)
        ->and($distribution->location)->toBe('Angsau, Pelaihari, Tanah Laut')
        ->and(StockLedger::batchBalance($batch->id))->toBe(6.0)
        ->and(StockTransaction::query()->where('type', 'out')->count())->toBe(1);
    expect($stockTransaction)->not->toBeNull()
        ->and($stockTransaction->reference_type)->toBe(Distribution::class)
        ->and($stockTransaction->reference_id)->toBe($distribution->id)
        ->and($stockTransaction->details)->toHaveCount(1)
        ->and($distribution->details()->firstOrFail()->pesticide_request_detail_id)->toBe($pesticideRequest->details[0]->id)
        ->and($stockTransaction->details[0]->distribution_detail_id)->toBe($distribution->details[0]->id)
        ->and($bast->address)->toBe('Angsau, Pelaihari, Tanah Laut')
        ->and(DB::table('audit_logs')->where('action', 'distribution.issued')->exists())->toBeTrue();

    $this->actingAs($admin)
        ->get(route('distributions.show', $distribution))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('bridage/distributions/show')
            ->where('distribution.location', 'Angsau, Pelaihari, Tanah Laut')
            ->where('distribution.stock_transaction.number', $stockTransaction->number)
            ->where('distribution.stock_transaction.details.0.batch_number', 'BWF-BATCH')
            ->where('distribution.details.0.request_detail.id', $pesticideRequest->details[0]->id)
            ->where(
                'distribution.details.0.stock_transaction_details.0.id',
                $stockTransaction->details[0]->id,
            )
            ->has('history', 1)
            ->where('history.0.action', 'distribution.issued'));

    $this->actingAs($requester)
        ->get(route('requests.show', $pesticideRequest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('bridage/requests/show')
            ->where('request.details.0.quantity_distributed', fn ($value) => (float) $value === 4.0)
            ->where('request.details.0.approval_reason', 'Penyesuaian berdasarkan stok tersedia.')
            ->has('history'));

    $this->actingAs($admin)
        ->post(route('bast.verify', $bast))
        ->assertStatus(409);
    expect($pesticideRequest->fresh()->status)->toBe(PesticideRequest::STATUS_PROCESSING);

    $this->actingAs($requester)
        ->post(route('bast.upload', $bast), [
            'file' => UploadedFile::fake()->create('bast.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect();
    expect($pesticideRequest->fresh()->status)->toBe(PesticideRequest::STATUS_PROCESSING);

    $this->actingAs($admin)
        ->post(route('bast.verify', $bast))
        ->assertRedirect();
    expect($pesticideRequest->fresh()->status)->toBe(PesticideRequest::STATUS_COMPLETED)
        ->and($bast->fresh()->status)->toBe(BastDocument::STATUS_VERIFIED)
        ->and(StockLedger::batchBalance($batch->id))->toBe(6.0);
});

test('DPI assistance requires a supported hazard classification', function () {
    $fixture = brigadeWorkflowFixture();
    $requester = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade'],
        'is_active' => true,
    ]);
    brigadeWorkflowStock($fixture, $requester);
    $payload = brigadeWorkflowPayload($fixture);
    $payload['impact_type'] = 'dpi';
    unset($payload['opt_target_id']);

    $this->actingAs($requester)
        ->post(route('requests.store'), $payload + ['action' => 'submit'])
        ->assertSessionHasErrors('dpi_hazard_type');

    $payload['dpi_hazard_type'] = 'banjir';
    $this->post(route('requests.store'), $payload + ['action' => 'submit'])
        ->assertRedirect();

    $savedRequest = PesticideRequest::query()->firstOrFail();
    expect($savedRequest->impact_type)->toBe('dpi')
        ->and($savedRequest->dpi_hazard_type)->toBe('banjir')
        ->and($savedRequest->opt_target_id)->toBeNull();
});

test('preparation is blocked when approved assistance exceeds available stock', function () {
    $fixture = brigadeWorkflowFixture();
    $requester = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade'],
        'is_active' => true,
    ]);
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
    ]);
    $batch = brigadeWorkflowStock($fixture, $admin);

    $this->actingAs($requester)
        ->post(route('requests.store'), brigadeWorkflowPayload($fixture) + ['action' => 'submit'])
        ->assertSessionHasNoErrors();
    $pesticideRequest = PesticideRequest::query()->with('details')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('verification.begin', $pesticideRequest))
        ->assertRedirect();
    $this->post(route('verification.approve', $pesticideRequest), [
        'items' => [[
            'id' => $pesticideRequest->details[0]->id,
            'quantity_approved' => 4,
            'approval_reason' => 'Jumlah disesuaikan.',
        ]],
    ])->assertSessionHasNoErrors();

    // Simulate stock being reserved elsewhere after approval; preparation must
    // re-check availability instead of relying on the approval-time snapshot.
    $batch->update(['reserved_quantity' => 10]);

    $this->post(route('verification.prepare', $pesticideRequest))
        ->assertSessionHasErrors('stock');

    expect($pesticideRequest->fresh()->status)->toBe(PesticideRequest::STATUS_APPROVED)
        ->and(StockTransaction::query()->where('type', 'out')->exists())->toBeFalse();
});

test('submitting without available stock does not persist a partial request', function () {
    $fixture = brigadeWorkflowFixture();
    $requester = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade'],
        'is_active' => true,
    ]);

    $this->actingAs($requester)
        ->post(route('requests.store'), brigadeWorkflowPayload($fixture) + ['action' => 'submit'])
        ->assertSessionHasErrors('items.0.quantity_requested');

    expect(PesticideRequest::query()->exists())->toBeFalse();
});

test('assistance cannot request a pesticide unrelated to its selected master data', function () {
    $fixture = brigadeWorkflowFixture();
    $unrelatedPesticide = Pesticide::query()->create([
        'code' => 'UNRELATED-'.Str::random(8),
        'trade_name' => 'Pestisida Tidak Terkait',
        'active_ingredient' => 'Bahan aktif',
        'category_id' => $fixture['pesticide']->category_id,
        'unit' => 'Liter',
        'min_stock' => 0,
        'is_active' => true,
    ]);
    $requester = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade'],
        'is_active' => true,
    ]);
    $payload = brigadeWorkflowPayload($fixture);
    $payload['items'][0]['pesticide_id'] = $unrelatedPesticide->id;

    $this->actingAs($requester)
        ->post(route('requests.store'), $payload + ['action' => 'submit'])
        ->assertSessionHasErrors('items.0.pesticide_id');

    expect(PesticideRequest::query()->exists())->toBeFalse();
});

test('request item unit must match the selected pesticide canonical unit', function () {
    $liter = MeasurementUnit::query()->create([
        'code' => 'L',
        'name' => 'Liter',
        'symbol' => 'L',
        'dimension' => MeasurementUnit::DIMENSION_VOLUME,
        'is_active' => true,
    ]);
    MeasurementUnit::query()->create([
        'code' => 'KG',
        'name' => 'Kilogram',
        'symbol' => 'kg',
        'dimension' => MeasurementUnit::DIMENSION_MASSA,
        'is_active' => true,
    ]);
    $fixture = brigadeWorkflowFixture();
    $requester = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade'],
        'is_active' => true,
    ]);
    brigadeWorkflowStock($fixture, $requester);
    $payload = brigadeWorkflowPayload($fixture);
    $payload['items'][0]['unit'] = 'Kg';

    $this->actingAs($requester)
        ->post(route('requests.store'), $payload + ['action' => 'submit'])
        ->assertSessionHasErrors('items.0.unit');

    expect(PesticideRequest::query()->exists())->toBeFalse();

    $payload['items'][0]['unit'] = 'Liter';

    $this->actingAs($requester)
        ->post(route('requests.store'), $payload + ['action' => 'submit'])
        ->assertRedirect();

    $detail = PesticideRequest::query()->firstOrFail()->details()->firstOrFail();

    expect($detail->unit)->toBe('L')
        ->and((int) $detail->measurement_unit_id)->toBe((int) $liter->id);
});

test('Brigade users can only browse distributions belonging to their requests', function () {
    $requester = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade'],
        'is_active' => true,
    ]);
    $otherRequester = User::factory()->create([
        'role' => User::ROLE_PETUGAS,
        'access_modules' => ['brigade'],
        'is_active' => true,
    ]);
    $request = PesticideRequest::query()->create([
        'number' => 'OWNER-REQUEST',
        'user_id' => $requester->id,
        'date' => now()->toDateString(),
        'status' => PesticideRequest::STATUS_PROCESSING,
    ]);
    $otherRequest = PesticideRequest::query()->create([
        'number' => 'OTHER-REQUEST',
        'user_id' => $otherRequester->id,
        'date' => now()->toDateString(),
        'status' => PesticideRequest::STATUS_PROCESSING,
    ]);
    $ownedDistribution = Distribution::query()->create([
        'number' => 'OWNER-DIST',
        'pesticide_request_id' => $request->id,
        'date' => now()->toDateString(),
        'created_by' => $requester->id,
    ]);
    $otherDistribution = Distribution::query()->create([
        'number' => 'OTHER-DIST',
        'pesticide_request_id' => $otherRequest->id,
        'date' => now()->toDateString(),
        'created_by' => $otherRequester->id,
    ]);

    $this->actingAs($requester)
        ->get(route('distributions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('bridage/distributions/index')
            ->where('distributions.total', 1)
            ->where('distributions.data.0.number', 'OWNER-DIST')
            ->where('stats.total', 1));

    $this->get(route('distributions.show', $otherDistribution))->assertForbidden();
    $this->get(route('distributions.show', $ownedDistribution))->assertOk();
});
