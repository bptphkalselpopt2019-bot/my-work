<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\AuditLog;
use App\Models\BastHistory;
use App\Models\Distribution;
use App\Models\MeasurementUnit;
use App\Models\OptTarget;
use App\Models\Pesticide;
use App\Models\PesticideRequest;
use App\Models\User;
use App\Services\StockLedger;
use App\Support\AuditLogger;
use App\Support\DocumentNumber;
use App\Support\Notify;
use App\Support\RegionHierarchy;
use App\Support\SecureUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PesticideRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->only(['search', 'status']);
        $auth = app(\App\Support\Authorization\AuthorizationService::class);
        $canViewAll = $auth->can($user, 'requests.pesticide_request.view_all');
        $canViewScope = $auth->can($user, 'requests.pesticide_request.view_scope');

        $base = PesticideRequest::query()->visibleTo($user, $canViewAll, $canViewScope);

        $requests = (clone $base)
            ->with('user', 'commodity', 'optTarget', 'details')
            ->withCount('details')
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('number', 'like', "%{$search}%")
                        ->orWhere('farmer_group', 'like', "%{$search}%")
                        ->orWhere('kabupaten', 'like', "%{$search}%")
                        ->orWhere('kecamatan', 'like', "%{$search}%")
                        ->orWhere('desa', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('date')->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('bridage/requests/index', [
            'requests' => $requests,
            'filters' => $filters,
            'statuses' => PesticideRequest::STATUSES,
            'stats' => [
                'total' => (clone $base)->count(),
                'draft' => (clone $base)->where('status', PesticideRequest::STATUS_DRAFT)->count(),
                'pending' => (clone $base)->whereIn('status', [PesticideRequest::STATUS_SUBMITTED, PesticideRequest::STATUS_VERIFYING, PesticideRequest::STATUS_REVISION])->count(),
                'approved' => (clone $base)->whereIn('status', [PesticideRequest::STATUS_APPROVED, PesticideRequest::STATUS_PREPARING, PesticideRequest::STATUS_PROCESSING, PesticideRequest::STATUS_COMPLETED])->count(),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();

        $pesticides = Pesticide::active()->pesticide()
            ->with([
                'category:id,name',
                'optTargets:id,name',
                'commodities:id,name',
                'optRelations:id,pesticide_id,commodity_id,opt_target_id',
            ])
            ->select(['pesticides.id', 'trade_name', 'code', 'active_ingredient', 'unit', 'category_id'])
            ->orderBy('trade_name')
            ->get();
        $availableStocks = StockLedger::availablePesticideBalances($pesticides->pluck('id')->all());
        $pesticides->each(fn (Pesticide $pesticide) => $pesticide->setAttribute(
            'available_stock',
            (float) ($availableStocks[$pesticide->id] ?? 0),
        ));

        return Inertia::render('bridage/requests/form', [
            'request' => null,
            'pesticides' => $pesticides,
            'commodities' => Commodity::active()->orderBy('name')->get(['id', 'name']),
            'optTargets' => OptTarget::active()->orderBy('type')->orderBy('name')->get(['id', 'name', 'type']),
            'profile' => $user->only(['name', 'nip', 'phone', 'kabupaten', 'kecamatan', 'desa', 'kelompok_tani']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $user = $request->user();

        $pesticideRequest = DB::transaction(function () use ($data, $request, $user) {
            // Keep stock validation in the same transaction as persistence so a
            // rejected submission never leaves a partial/draft request behind.
            if ($request->input('action') === 'submit') {
                $this->assertStockAvailable($data['items']);
            }

            $pesticideRequest = PesticideRequest::create([
                'number' => DocumentNumber::make('PRM', new PesticideRequest),
                'user_id' => $user->id,
                'farmer_group' => $data['farmer_group'],
                'kabupaten' => $data['kabupaten'],
                'kecamatan' => $data['kecamatan'],
                'desa' => $data['desa'],
                'date' => $data['date'],
                'impact_type' => $data['impact_type'],
                'commodity_id' => $data['commodity_id'] ?? null,
                'opt_target_id' => $data['impact_type'] === 'opt' ? $data['opt_target_id'] : null,
                'dpi_hazard_type' => $data['impact_type'] === 'dpi' ? $data['dpi_hazard_type'] : null,
                'attack_area' => $data['attack_area'] ?? null,
                'control_area' => $data['control_area'] ?? null,
                'reason' => $data['reason'] ?? null,
                'method' => $data['method'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => PesticideRequest::STATUS_DRAFT,
                'document_path' => $request->hasFile('document') ? SecureUpload::store($request->file('document'), 'requests') : null,
                'photo_path' => $request->hasFile('photo') ? SecureUpload::store($request->file('photo'), 'requests') : null,
            ]);

            $this->syncDetails($pesticideRequest, $data['items']);

            return $pesticideRequest;
        });

        AuditLogger::log('request.created', 'Membuat permohonan '.$pesticideRequest->number, $pesticideRequest);

        if ($request->input('action') === 'submit') {
            $this->submitRequest($pesticideRequest);
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Permohonan berhasil diajukan dan menunggu verifikasi admin.']);
        } else {
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Draft permohonan berhasil disimpan.']);
        }

        return to_route('requests.show', $pesticideRequest);
    }

    public function show(Request $request, PesticideRequest $pesticideRequest): Response
    {
        $this->authorize('view', $pesticideRequest);

        $pesticideRequest->load([
            'user', 'approver', 'commodity', 'optTarget',
            'details' => fn ($query) => $query
                ->withSum('distributionDetails as quantity_distributed', 'quantity')
                ->with(['pesticide' => fn ($pesticide) => $pesticide
                    ->with('category')
                    ->withLedgerStock()]),
            'distribution.details.pesticide',
            'distribution.bast.uploads',
            'distribution.bast.histories.user',
        ]);
        $history = AuditLog::query()
            ->with('user:id,name')
            ->where(function ($query) use ($pesticideRequest) {
                $query->where(function ($requestHistory) use ($pesticideRequest) {
                    $requestHistory->where('model_type', PesticideRequest::class)
                        ->where('model_id', $pesticideRequest->id);
                });
                if ($pesticideRequest->distribution) {
                    $query->orWhere(function ($distributionHistory) use ($pesticideRequest) {
                        $distributionHistory->where('model_type', Distribution::class)
                            ->where('model_id', $pesticideRequest->distribution->id);
                    });
                }
            })
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'description' => $log->description,
                'created_at' => $log->created_at?->toISOString(),
                'user' => $log->user?->name,
            ])
            ->values();
        $bastHistory = $pesticideRequest->distribution?->bast?->histories
            ->map(fn (BastHistory $entry) => [
                'id' => 'bast-'.$entry->id,
                'action' => 'bast.status',
                'description' => $entry->notes ?: 'Status BAST: '.$entry->status,
                'created_at' => $entry->created_at?->toISOString(),
                'user' => $entry->user?->name,
            ]) ?? collect();
        $history = $history
            ->concat($bastHistory)
            ->sortBy('created_at')
            ->values();

        return Inertia::render('bridage/requests/show', [
            'request' => $pesticideRequest,
            'canEdit' => $request->user()->can('update', $pesticideRequest),
            'canCancel' => $request->user()->can('delete', $pesticideRequest),
            'history' => $history,
        ]);
    }

    public function edit(Request $request, PesticideRequest $pesticideRequest): Response
    {
        $this->authorize('update', $pesticideRequest);
        $user = $request->user();

        $commodities = Commodity::active()->orderBy('name')->get(['id', 'name']);
        if ($pesticideRequest->commodity_id && ! $commodities->contains('id', $pesticideRequest->commodity_id)) {
            $legacyCommodity = Commodity::find($pesticideRequest->commodity_id, ['id', 'name']);
            if ($legacyCommodity) {
                $legacyCommodity->name .= ' (nonaktif)';
                $commodities->push($legacyCommodity);
            }
        }

        $optTargets = OptTarget::active()->orderBy('type')->orderBy('name')->get(['id', 'name', 'type']);
        if ($pesticideRequest->opt_target_id && ! $optTargets->contains('id', $pesticideRequest->opt_target_id)) {
            $legacyOptTarget = OptTarget::find($pesticideRequest->opt_target_id, ['id', 'name', 'type']);
            if ($legacyOptTarget) {
                $legacyOptTarget->name .= ' (nonaktif)';
                $optTargets->push($legacyOptTarget);
            }
        }

        $pesticides = Pesticide::active()->pesticide()
            ->with([
                'category:id,name',
                'optTargets:id,name',
                'commodities:id,name',
                'optRelations:id,pesticide_id,commodity_id,opt_target_id',
            ])
            ->select(['pesticides.id', 'trade_name', 'code', 'active_ingredient', 'unit', 'category_id'])
            ->orderBy('trade_name')
            ->get();
        $availableStocks = StockLedger::availablePesticideBalances($pesticides->pluck('id')->all());
        $pesticides->each(fn (Pesticide $pesticide) => $pesticide->setAttribute(
            'available_stock',
            (float) ($availableStocks[$pesticide->id] ?? 0),
        ));

        return Inertia::render('bridage/requests/form', [
            'request' => $pesticideRequest->load('details'),
            'pesticides' => $pesticides,
            'commodities' => $commodities,
            'optTargets' => $optTargets,
            'profile' => $user->only(['name', 'nip', 'phone', 'kabupaten', 'kecamatan', 'desa', 'kelompok_tani']),
        ]);
    }

    public function update(Request $request, PesticideRequest $pesticideRequest)
    {
        $this->authorize('update', $pesticideRequest);
        $data = $this->validated($request, $pesticideRequest);

        DB::transaction(function () use ($data, $request, $pesticideRequest) {
            if ($request->input('action') === 'submit') {
                $this->assertStockAvailable($data['items']);
            }

            $pesticideRequest->update([
                'farmer_group' => $data['farmer_group'],
                'kabupaten' => $data['kabupaten'],
                'kecamatan' => $data['kecamatan'],
                'desa' => $data['desa'],
                'date' => $data['date'],
                'impact_type' => $data['impact_type'],
                'commodity_id' => $data['commodity_id'] ?? null,
                'opt_target_id' => $data['impact_type'] === 'opt' ? $data['opt_target_id'] : null,
                'dpi_hazard_type' => $data['impact_type'] === 'dpi' ? $data['dpi_hazard_type'] : null,
                'attack_area' => $data['attack_area'] ?? null,
                'control_area' => $data['control_area'] ?? null,
                'reason' => $data['reason'] ?? null,
                'method' => $data['method'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($request->hasFile('document')) {
                $pesticideRequest->update(['document_path' => SecureUpload::store($request->file('document'), 'requests')]);
            }

            if ($request->hasFile('photo')) {
                $pesticideRequest->update(['photo_path' => SecureUpload::store($request->file('photo'), 'requests')]);
            }

            $this->syncDetails($pesticideRequest, $data['items']);
        });

        AuditLogger::log('request.updated', 'Memperbarui permohonan '.$pesticideRequest->number, $pesticideRequest);

        if ($request->input('action') === 'submit') {
            $this->submitRequest($pesticideRequest);
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Perubahan permohonan disimpan dan diajukan kembali.']);
        } else {
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Perubahan draft permohonan berhasil disimpan.']);
        }

        return to_route('requests.show', $pesticideRequest);
    }

    public function submit(PesticideRequest $pesticideRequest)
    {
        $this->authorize('update', $pesticideRequest);

        $pesticideRequest->loadMissing('details.pesticide');
        if ($pesticideRequest->details->isEmpty()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Permohonan harus memiliki minimal satu item pestisida.']);

            return back();
        }

        $this->assertStockAvailable(
            $pesticideRequest->details->map(fn ($detail) => [
                'pesticide_id' => $detail->pesticide_id,
                'quantity_requested' => $detail->quantity_requested,
            ])->all(),
        );

        $this->submitRequest($pesticideRequest);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Permohonan berhasil diajukan.']);

        return back();
    }

    public function cancel(PesticideRequest $pesticideRequest)
    {
        $this->authorize('delete', $pesticideRequest);

        $pesticideRequest->update(['status' => PesticideRequest::STATUS_CANCELLED]);
        AuditLogger::log('request.cancelled', 'Membatalkan permohonan '.$pesticideRequest->number, $pesticideRequest);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Permohonan berhasil dibatalkan.']);

        return back();
    }

    public function document(PesticideRequest $pesticideRequest, string $type)
    {
        $this->authorize('view', $pesticideRequest);

        $path = $type === 'photo' ? $pesticideRequest->photo_path : $pesticideRequest->document_path;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    private function submitRequest(PesticideRequest $pesticideRequest): void
    {
        $pesticideRequest->update([
            'status' => PesticideRequest::STATUS_SUBMITTED,
            'submitted_at' => now(),
            'admin_notes' => null,
        ]);

        AuditLogger::log('request.submitted', 'Mengajukan permohonan '.$pesticideRequest->number, $pesticideRequest);

        Notify::admins(
            'Permohonan bantuan Brigade baru',
            $pesticideRequest->user->name.' mengajukan permohonan '.$pesticideRequest->number.'.',
            'info',
            '/verifikasi/'.$pesticideRequest->id,
        );
    }

    private function syncDetails(PesticideRequest $pesticideRequest, array $items): void
    {
        $pesticideRequest->details()->delete();

        foreach ($items as $item) {
            $pesticideRequest->details()->create([
                'pesticide_id' => $item['pesticide_id'],
                'quantity_requested' => $item['quantity_requested'],
                'quantity_approved' => 0,
                'unit' => $item['unit'],
                'notes' => $item['notes'] ?? null,
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function assertStockAvailable(array $items): void
    {
        $requestedByPesticide = [];
        foreach ($items as $index => $item) {
            $pesticideId = (int) ($item['pesticide_id'] ?? 0);
            $quantity = (float) ($item['quantity_requested'] ?? 0);
            if ($pesticideId <= 0 || $quantity <= 0) {
                continue;
            }

            if (! array_key_exists($pesticideId, $requestedByPesticide)) {
                $requestedByPesticide[$pesticideId] = ['quantity' => 0.0, 'index' => $index];
            }
            $requestedByPesticide[$pesticideId]['quantity'] += $quantity;
        }

        $pesticideIds = array_keys($requestedByPesticide);
        if ($pesticideIds === []) {
            return;
        }

        $availableByPesticide = StockLedger::availablePesticideBalances($pesticideIds);
        $pesticides = Pesticide::query()
            ->whereIn('id', $pesticideIds)
            ->get(['id', 'trade_name', 'unit'])
            ->keyBy('id');

        foreach ($requestedByPesticide as $pesticideId => $payload) {
            $requested = (float) $payload['quantity'];
            $available = (float) ($availableByPesticide[$pesticideId] ?? 0);
            if ($requested <= $available) {
                continue;
            }

            $pesticide = $pesticides->get($pesticideId);
            $name = $pesticide?->trade_name ?? 'Pestisida';
            $unit = $pesticide?->unit ? ' '.$pesticide->unit : '';
            $index = (int) $payload['index'];

            throw ValidationException::withMessages([
                "items.{$index}.quantity_requested" => "Jumlah stok tidak cukup untuk {$name}. Stok tersedia ".number_format($available, 2, ',', '.')."{$unit}, diminta ".number_format($requested, 2, ',', '.')."{$unit}.",
            ]);
        }
    }

    private function validated(Request $request, ?PesticideRequest $pesticideRequest = null): array
    {
        $commodityRule = Rule::exists('commodities', 'id')->where(function ($query) use ($pesticideRequest): void {
            $query->where('is_active', true);
            if ($pesticideRequest) {
                $query->orWhere('id', $pesticideRequest->commodity_id);
            }
        });
        $optTargetRule = Rule::exists('opt_targets', 'id')->where(function ($query) use ($pesticideRequest): void {
            $query->where('is_active', true);
            if ($pesticideRequest) {
                $query->orWhere('id', $pesticideRequest->opt_target_id);
            }
        });

        $data = $request->validate([
            'date' => ['required', 'date'],
            'farmer_group' => ['required', 'string', 'max:150'],
            'kabupaten' => ['required', 'string', 'max:100'],
            'kecamatan' => ['required', 'string', 'max:100'],
            'desa' => ['required', 'string', 'max:100'],
            'impact_type' => ['required', 'in:opt,dpi'],
            'commodity_id' => ['required', $commodityRule],
            'opt_target_id' => ['nullable', 'required_if:impact_type,opt', $optTargetRule],
            'dpi_hazard_type' => ['nullable', 'required_if:impact_type,dpi', 'in:banjir,kekeringan,kebakaran'],
            'attack_area' => ['required', 'numeric', 'min:0.01'],
            'control_area' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:2000'],
            'method' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.pesticide_id' => ['required', 'distinct', 'exists:pesticides,id'],
            'items.*.quantity_requested' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit' => ['required', 'string', 'max:30'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $data = RegionHierarchy::normalizeNames($data);

        // pestisida_opt is the canonical eligibility source. Legacy pivot-only
        // rows are deliberately not merged here: doing so would invent a
        // recommendation that was never verified.
        $eligiblePesticideIds = Pesticide::active()->pesticide()
            ->forCanonicalCommodity((int) $data['commodity_id'])
            ->when(
                $data['impact_type'] === 'opt',
                fn ($query) => $query->forCanonicalOptTarget((int) $data['opt_target_id']),
            )
            ->whereIn('pesticides.id', collect($data['items'])->pluck('pesticide_id'))
            ->pluck('pesticides.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $pesticideUnits = Pesticide::query()
            ->whereIn('id', collect($data['items'])->pluck('pesticide_id'))
            ->pluck('unit', 'id')
            ->all();
        $legacyUnits = $pesticideRequest?->details()
            ->get(['pesticide_id', 'unit'])
            ->mapWithKeys(fn ($detail): array => [(int) $detail->pesticide_id => (string) $detail->unit])
            ->all() ?? [];

        foreach ($data['items'] as $index => $item) {
            $pesticideId = (int) $item['pesticide_id'];

            if (! in_array($pesticideId, $eligiblePesticideIds, true)) {
                throw ValidationException::withMessages([
                    "items.{$index}.pesticide_id" => 'Pilih pestisida aktif yang terdaftar untuk komoditas dan sasaran permohonan.',
                ]);
            }

            $rawPesticideUnit = (string) ($pesticideUnits[$pesticideId] ?? '');
            $expectedUnit = MeasurementUnit::resolve($rawPesticideUnit)?->code ?? $rawPesticideUnit;
            $submittedUnit = (string) $item['unit'];
            $resolvedUnit = MeasurementUnit::resolve($submittedUnit);
            $submittedKey = mb_strtolower(trim($resolvedUnit?->code ?? $submittedUnit));
            $expectedKey = mb_strtolower(trim($expectedUnit));
            $legacyUnit = $legacyUnits[$pesticideId] ?? null;

            if ($submittedKey !== $expectedKey
                && ! ($legacyUnit !== null && $submittedUnit === $legacyUnit)) {
                throw ValidationException::withMessages([
                    "items.{$index}.unit" => 'Satuan harus sesuai satuan kanonik pestisida yang dipilih.',
                ]);
            }

            // New writes store the canonical code; an unchanged legacy detail
            // keeps its original string without a bulk rewrite.
            $data['items'][$index]['unit'] = $legacyUnit !== null && $submittedUnit === $legacyUnit
                ? $submittedUnit
                : $expectedUnit;
        }

        return $data;
    }
}
