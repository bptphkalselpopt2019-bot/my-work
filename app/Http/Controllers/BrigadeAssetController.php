<?php

namespace App\Http\Controllers;

use App\Models\BrigadeAsset;
use App\Models\BrigadeAssetEvent;
use App\Models\BrigadeAssetLoan;
use App\Models\BrigadeAssetUnit;
use App\Models\Region;
use App\Support\AuditLogger;
use App\Support\Authorization\AuthorizationService;
use App\Support\Authorization\ScopeService;
use App\Support\MasterData\MasterIntegration;
use App\Support\PrivateFile;
use App\Support\RegionHierarchy;
use App\Support\SecureUpload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BrigadeAssetController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'asset_type' => ['nullable', 'string', 'max:100'],
            'condition' => ['nullable', Rule::in(array_keys(BrigadeAsset::CONDITIONS))],
            'location' => ['nullable', 'string', 'max:180'],
            'region_id' => ['nullable', 'integer', 'exists:regions,id'],
        ]);
        $region = isset($filters['region_id'])
            ? Region::query()->active()->whereIn('level', [
                Region::LEVEL_KABUPATEN,
                Region::LEVEL_KECAMATAN,
                Region::LEVEL_DESA,
            ])->findOrFail($filters['region_id'])
            : null;

        $user = $request->user();
        $auth = app(AuthorizationService::class);
        $canViewAll = $auth->can($user, 'assets.brigade.view_all');

        $assetsQuery = BrigadeAsset::query()
            ->with(['kabupaten:id,name', 'kecamatan:id,name', 'desa:id,name'])
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(
                fn ($builder) => $builder
                    ->where('inventory_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('specifications', 'like', "%{$search}%"),
            ))
            ->when($filters['asset_type'] ?? null, fn ($query, $type) => $query->where('asset_type', $type))
            ->when($filters['condition'] ?? null, fn ($query, $condition) => $query->where('condition', $condition))
            ->when($filters['location'] ?? null, fn ($query, $location) => $query->where('location', 'like', "%{$location}%"))
            ->when($region, fn ($query) => $this->applyAssetRegion($query, $region));

        if (! $canViewAll) {
            $assetsQuery = $this->applyAssetScope($assetsQuery, $user);
        }

        $assets = $assetsQuery
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (BrigadeAsset $asset) => $this->assetSummary($asset));

        $statsQuery = BrigadeAsset::query();
        $loanStatsQuery = BrigadeAssetLoan::query()->whereIn('status', ['dipinjam', 'sebagian_dikembalikan']);
        if (! $canViewAll) {
            $statsQuery = $this->applyAssetScope($statsQuery, $user);
            $loanStatsQuery->whereHas('asset', fn ($query) => $this->applyAssetScope($query, $user));
        }

        return Inertia::render('bridage/assets/index', [
            'assets' => $assets,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'asset_type' => $filters['asset_type'] ?? '',
                'condition' => $filters['condition'] ?? '',
                'location' => $filters['location'] ?? '',
                'region_id' => (string) ($filters['region_id'] ?? ''),
            ],
            'assetTypes' => (clone $statsQuery)->distinct()->orderBy('asset_type')->pluck('asset_type'),
            'regions' => $this->regionOptions(),
            'conditions' => BrigadeAsset::CONDITIONS,
            'stats' => [
                'assets' => (clone $statsQuery)->count(),
                'quantity' => (clone $statsQuery)->sum('quantity'),
                'damaged' => (clone $statsQuery)->sum('damaged_quantity'),
                'open_loans' => $loanStatsQuery->count(),
            ],
            'canManage' => $request->user()->isAdmin(),
            ...MasterIntegration::props($request, [
                'regions',
                'work-units',
                'measurement-units',
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'inventory_code' => ['required', 'string', 'max:80', 'unique:brigade_assets,inventory_code'],
            'name' => ['required', 'string', 'max:180'],
            'asset_type' => ['required', 'string', 'max:100'],
            'specifications' => ['nullable', 'string', 'max:5000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'condition' => ['required', Rule::in(array_keys(BrigadeAsset::CONDITIONS))],
            'kabupaten_id' => ['required', 'integer', 'exists:regions,id'],
            'kecamatan_id' => ['required', 'integer', 'exists:regions,id'],
            'desa_id' => ['nullable', 'integer', 'exists:regions,id'],
            'location' => ['required', 'string', 'max:180'],
            'acquired_year' => ['nullable', 'integer', 'between:1900,'.now()->year],
            'usage_status' => ['required', Rule::in(array_keys(BrigadeAsset::USAGE_STATUSES))],
            'maintenance_interval_months' => ['nullable', 'integer', 'between:1,120'],
            'tracks_units' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ]);
        $regions = RegionHierarchy::resolve($data);
        $data['kabupaten_id'] = $regions['kabupaten']->id;
        $data['kecamatan_id'] = $regions['kecamatan']->id;
        $data['desa_id'] = $regions['desa']?->id;
        $data['tracks_units'] = (bool) ($data['tracks_units'] ?? false);
        $paths = $this->storeAttachments($request);

        try {
            $asset = DB::transaction(function () use ($data, $paths, $request) {
                $asset = BrigadeAsset::query()->create([
                    ...collect($data)->except('attachments')->all(),
                    'attachments' => $paths,
                    'created_by' => $request->user()->id,
                ]);
                if ($asset->tracks_units) {
                    $this->createUnitRange($asset, 1, $asset->quantity);
                }

                return $asset;
            });
        } catch (\Throwable $exception) {
            $this->deleteAttachments($paths);
            throw $exception;
        }

        AuditLogger::log('brigade_asset.created', 'Mencatat aset '.$asset->name, $asset);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Aset Brigade berhasil dicatat.']);

        return to_route('brigade.assets.show', $asset);
    }

    public function show(Request $request, BrigadeAsset $asset): Response
    {
        $this->authorizeAssetAccess($request, $asset);
        $asset->load([
            'kabupaten:id,name',
            'kecamatan:id,name',
            'desa:id,name',
            'loans.creator:id,name',
            'loans.unit:id,unit_code,status',
            'units',
            'events.creator:id,name',
            'events.loan:id,brigade_asset_id,borrower_name',
            'events.unit:id,unit_code,status',
        ]);
        $focusUnitId = $request->validate([
            'unit_id' => ['nullable', 'integer'],
        ])['unit_id'] ?? null;
        if ($focusUnitId && ! $asset->units()->whereKey($focusUnitId)->exists()) {
            abort(404);
        }
        $asset->setAttribute('available_quantity', $asset->availableQuantity());
        $asset->setAttribute('condition_label', BrigadeAsset::CONDITIONS[$asset->condition] ?? $asset->condition);
        $asset->setAttribute('usage_status_label', BrigadeAsset::USAGE_STATUSES[$asset->usage_status] ?? $asset->usage_status);
        $asset->setAttribute('region', collect([
            $asset->desa?->name,
            $asset->kecamatan?->name,
            $asset->kabupaten?->name,
        ])->filter()->implode(', '));
        $asset->setAttribute('attachments', $this->attachmentLinks($asset->attachments ?? []));
        $asset->units->each(fn ($unit) => $unit->setAttribute(
            'qr_url',
            route('brigade.assets.show', ['asset' => $asset, 'unit_id' => $unit->id]),
        ));
        $asset->events->each(fn (BrigadeAssetEvent $event) => $event->setAttribute(
            'attachments',
            $this->attachmentLinks($event->attachments ?? []),
        ));

        return Inertia::render('bridage/assets/show', [
            'asset' => $asset,
            'focusUnitId' => $focusUnitId,
            'regions' => $this->regionOptions(),
            'conditions' => BrigadeAsset::CONDITIONS,
            'canManage' => $request->user()->isAdmin(),
            'canReturnLoanIds' => $asset->loans
                ->filter(fn (BrigadeAssetLoan $loan) => $request->user()->isAdmin() || (int) $loan->created_by === (int) $request->user()->id)
                ->pluck('id')
                ->values(),
            ...MasterIntegration::props($request, [
                'regions',
                'work-units',
                'measurement-units',
            ]),
        ]);
    }

    public function update(Request $request, BrigadeAsset $asset): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $this->authorizeAssetAccess($request, $asset);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'asset_type' => ['required', 'string', 'max:100'],
            'specifications' => ['nullable', 'string', 'max:5000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'condition' => ['required', Rule::in(array_keys(BrigadeAsset::CONDITIONS))],
            'kabupaten_id' => ['required', 'integer', 'exists:regions,id'],
            'kecamatan_id' => ['required', 'integer', 'exists:regions,id'],
            'desa_id' => ['nullable', 'integer', 'exists:regions,id'],
            'location' => ['required', 'string', 'max:180'],
            'acquired_year' => ['nullable', 'integer', 'between:1900,'.now()->year],
            'usage_status' => ['required', Rule::in(array_keys(BrigadeAsset::USAGE_STATUSES))],
            'maintenance_interval_months' => ['nullable', 'integer', 'between:1,120'],
            'tracks_units' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ]);
        $regions = RegionHierarchy::resolve($data);
        $data['kabupaten_id'] = $regions['kabupaten']->id;
        $data['kecamatan_id'] = $regions['kecamatan']->id;
        $data['desa_id'] = $regions['desa']?->id;
        $data['tracks_units'] = (bool) ($data['tracks_units'] ?? $asset->tracks_units);
        $paths = $this->storeAttachments($request);
        $old = $asset->only([
            'name', 'asset_type', 'quantity', 'condition', 'kabupaten_id',
            'kecamatan_id', 'desa_id', 'location', 'usage_status',
            'maintenance_interval_months', 'tracks_units',
        ]);

        try {
            DB::transaction(function () use ($asset, $data, $paths) {
                $wasTrackingUnits = $asset->tracks_units;
                $previousQuantity = $asset->quantity;
                if ($asset->tracks_units && ! $data['tracks_units']) {
                    abort(422, 'Pelacakan per unit tidak dapat dinonaktifkan setelah unit terdaftar.');
                }
                if (
                    ! $asset->tracks_units
                    && $data['tracks_units']
                    && (
                        $asset->damaged_quantity > 0
                        || $asset->openLoans()->whereColumn('quantity', '>', 'returned_quantity')->exists()
                    )
                ) {
                    abort(422, 'Pelacakan per unit hanya dapat diaktifkan saat tidak ada unit rusak atau dipinjam.');
                }
                if ($asset->tracks_units && $data['quantity'] < $previousQuantity) {
                    abort(422, 'Jumlah aset terlacak tidak dapat dikurangi karena kode unit yang sudah diterbitkan harus tetap berlaku.');
                }
                $borrowed = $asset->openLoans()->sum('quantity') - $asset->openLoans()->sum('returned_quantity');
                if ($data['quantity'] < ($asset->damaged_quantity + $borrowed)) {
                    abort(422, 'Jumlah aset tidak dapat lebih kecil daripada jumlah rusak dan yang sedang dipinjam.');
                }
                $asset->update([
                    ...collect($data)->except('attachments')->all(),
                    'attachments' => array_merge($asset->attachments ?? [], $paths),
                ]);
                if ($wasTrackingUnits && $asset->quantity > $previousQuantity) {
                    $this->createUnitRange($asset, $previousQuantity + 1, $asset->quantity);
                }
                if (! $wasTrackingUnits && $data['tracks_units']) {
                    $this->createUnitRange($asset, 1, $asset->quantity);
                }
            });
        } catch (\Throwable $exception) {
            $this->deleteAttachments($paths);
            throw $exception;
        }

        AuditLogger::log('brigade_asset.updated', 'Memperbarui aset '.$asset->name, $asset, $old, $asset->only(array_keys($old)));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data aset diperbarui.']);

        return back();
    }

    public function borrow(Request $request, BrigadeAsset $asset): RedirectResponse
    {
        $this->authorizeAssetAccess($request, $asset);
        $data = $request->validate([
            'borrower_name' => ['required', 'string', 'max:180'],
            'borrower_contact' => ['nullable', 'string', 'max:100'],
            'purpose' => ['required', 'string', 'max:500'],
            'location' => ['nullable', 'string', 'max:180'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'unit_id' => ['nullable', 'integer', Rule::exists('brigade_asset_units', 'id')->where('brigade_asset_id', $asset->id)],
            'borrowed_on' => ['required', 'date', 'before_or_equal:today'],
            'due_on' => ['nullable', 'date', 'after_or_equal:borrowed_on'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        DB::transaction(function () use ($request, $asset, $data) {
            $asset = BrigadeAsset::query()->lockForUpdate()->findOrFail($asset->id);
            $available = $asset->availableQuantity();
            $unit = null;

            if ($asset->tracks_units) {
                if (empty($data['unit_id']) || (int) $data['quantity'] !== 1) {
                    throw ValidationException::withMessages([
                        'unit_id' => 'Pilih satu unit tertentu untuk peminjaman aset terlacak.',
                    ]);
                }
                $unit = $asset->units()->lockForUpdate()->findOrFail($data['unit_id']);
                if ($unit->status !== 'tersedia' || $asset->usage_status === 'nonaktif') {
                    abort(422, 'Unit tidak tersedia untuk dipinjam.');
                }
            } elseif ($asset->usage_status !== 'tersedia' || $data['quantity'] > $available) {
                abort(422, 'Jumlah yang dipinjam melebihi ketersediaan aset atau aset sedang tidak tersedia.');
            }

            $loan = BrigadeAssetLoan::query()->create([
                ...collect($data)->except('unit_id')->all(),
                'brigade_asset_id' => $asset->id,
                'brigade_asset_unit_id' => $unit?->id,
                'status' => 'dipinjam',
                'created_by' => $request->user()->id,
            ]);
            $unit?->update(['status' => 'dipinjam']);
            $asset->events()->create([
                'brigade_asset_loan_id' => $loan->id,
                'brigade_asset_unit_id' => $unit?->id,
                'event_type' => 'peminjaman',
                'quantity' => $loan->quantity,
                'performed_on' => $loan->borrowed_on,
                'person_name' => $loan->borrower_name,
                'location' => $loan->location,
                'status' => $loan->status,
                'notes' => $loan->purpose,
                'created_by' => $request->user()->id,
            ]);
            AuditLogger::log('brigade_asset.borrowed', 'Meminjam '.$asset->name, $loan);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Peminjaman aset tercatat.']);

        return back();
    }

    public function returnLoan(Request $request, BrigadeAssetLoan $loan): RedirectResponse
    {
        abort_unless(
            $request->user()->isAdmin() || (int) $loan->created_by === (int) $request->user()->id,
            403,
        );
        $this->authorizeAssetAccess($request, $loan->asset);

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'returned_on' => ['required', 'date', 'before_or_equal:today'],
            'condition' => ['nullable', Rule::in(array_keys(BrigadeAsset::CONDITIONS))],
            'damaged_quantity' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        DB::transaction(function () use ($request, $loan, $data) {
            $loan = BrigadeAssetLoan::query()->lockForUpdate()->findOrFail($loan->id);
            $remaining = $loan->quantity - $loan->returned_quantity;
            $damaged = (int) ($data['damaged_quantity'] ?? 0);

            if ($data['quantity'] > $remaining || $damaged > $data['quantity'] || ! in_array($loan->status, ['dipinjam', 'sebagian_dikembalikan'], true)) {
                abort(422, 'Jumlah pengembalian atau kerusakan tidak sesuai dengan sisa pinjaman.');
            }

            $loan->returned_quantity += $data['quantity'];
            $loan->status = $loan->returned_quantity === $loan->quantity ? 'dikembalikan' : 'sebagian_dikembalikan';
            $loan->save();
            $unit = $loan->brigade_asset_unit_id
                ? BrigadeAssetUnit::query()->lockForUpdate()->findOrFail($loan->brigade_asset_unit_id)
                : null;
            $unit?->update(['status' => (int) ($data['damaged_quantity'] ?? 0) > 0 ? 'rusak' : 'tersedia']);
            $asset = BrigadeAsset::query()->lockForUpdate()->findOrFail($loan->brigade_asset_id);
            $asset->events()->create([
                'brigade_asset_loan_id' => $loan->id,
                'brigade_asset_unit_id' => $unit?->id,
                'event_type' => 'pengembalian',
                'quantity' => $data['quantity'],
                'performed_on' => $data['returned_on'],
                'person_name' => $loan->borrower_name,
                'condition' => $data['condition'] ?? null,
                'status' => $loan->status,
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            if (! empty($data['condition'])) {
                $asset->update(['condition' => $data['condition']]);
            }

            if ($damaged > 0) {
                $asset->increment('damaged_quantity', $damaged);
                $asset->events()->create([
                    'brigade_asset_loan_id' => $loan->id,
                    'brigade_asset_unit_id' => $unit?->id,
                    'event_type' => 'kerusakan',
                    'quantity' => $damaged,
                    'performed_on' => $data['returned_on'],
                    'person_name' => $loan->borrower_name,
                    'condition' => $data['condition'] ?? 'perlu_perbaikan',
                    'status' => 'dilaporkan',
                    'notes' => $data['notes'] ?? 'Kerusakan dilaporkan saat pengembalian.',
                    'created_by' => $request->user()->id,
                ]);
                if (! empty($data['condition'])) {
                    $asset->update(['condition' => $data['condition']]);
                }
            }

            AuditLogger::log('brigade_asset.returned', 'Menerima pengembalian '.$asset->name, $loan);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengembalian aset tercatat.']);

        return back();
    }

    public function reportDamage(Request $request, BrigadeAsset $asset): RedirectResponse
    {
        $this->authorizeAssetAccess($request, $asset);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'unit_id' => ['nullable', 'integer', Rule::exists('brigade_asset_units', 'id')->where('brigade_asset_id', $asset->id)],
            'performed_on' => ['required', 'date', 'before_or_equal:today'],
            'repairs_damage' => ['required', 'boolean'],
            'person_name' => ['nullable', 'string', 'max:180'],
            'condition' => ['required', Rule::in(array_keys(BrigadeAsset::CONDITIONS))],
            'notes' => ['required', 'string', 'max:3000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ]);
        $paths = $this->storeAttachments($request);

        try {
            DB::transaction(function () use ($request, $asset, $data, $paths) {
                $asset = BrigadeAsset::query()->lockForUpdate()->findOrFail($asset->id);
                $unit = null;
                if ($asset->tracks_units) {
                    if (empty($data['unit_id']) || (int) $data['quantity'] !== 1) {
                        throw ValidationException::withMessages([
                            'unit_id' => 'Pilih satu unit tertentu untuk mencatat kerusakan aset terlacak.',
                        ]);
                    }
                    $unit = $asset->units()->lockForUpdate()->findOrFail($data['unit_id']);
                    if ($unit->status !== 'tersedia') {
                        abort(422, 'Unit harus tersedia agar kerusakannya dapat dicatat.');
                    }
                } elseif ($data['quantity'] > $asset->availableQuantity()) {
                    abort(422, 'Jumlah barang rusak melebihi jumlah aset yang tersedia.');
                }

                $asset->increment('damaged_quantity', $data['quantity']);
                $unit?->update(['status' => 'rusak']);
                $asset->update(['condition' => $data['condition']]);
                $asset->events()->create([
                    ...collect($data)->except(['attachments', 'unit_id'])->all(),
                    'event_type' => 'kerusakan',
                    'brigade_asset_unit_id' => $unit?->id,
                    'status' => 'dilaporkan',
                    'attachments' => $paths,
                    'created_by' => $request->user()->id,
                ]);
                AuditLogger::log('brigade_asset.damaged', 'Melaporkan kerusakan '.$asset->name, $asset);
            });
        } catch (\Throwable $exception) {
            $this->deleteAttachments($paths);
            throw $exception;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kerusakan aset berhasil dicatat.']);

        return back();
    }

    public function startMaintenance(Request $request, BrigadeAsset $asset): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $this->authorizeAssetAccess($request, $asset);

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'unit_id' => ['nullable', 'integer', Rule::exists('brigade_asset_units', 'id')->where('brigade_asset_id', $asset->id)],
            'performed_on' => ['required', 'date', 'before_or_equal:today'],
            'next_due_on' => ['nullable', 'date', 'after_or_equal:performed_on'],
            'service_provider' => ['nullable', 'string', 'max:180'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'repairs_damage' => ['required', 'boolean'],
            'notes' => ['required', 'string', 'max:3000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ]);
        $paths = $this->storeAttachments($request);

        try {
            DB::transaction(function () use ($request, $asset, $data, $paths) {
                $asset = BrigadeAsset::query()->lockForUpdate()->findOrFail($asset->id);
                $unit = null;
                if ($asset->tracks_units) {
                    if (empty($data['unit_id']) || (int) $data['quantity'] !== 1) {
                        throw ValidationException::withMessages([
                            'unit_id' => 'Pilih satu unit tertentu untuk pemeliharaan aset terlacak.',
                        ]);
                    }
                    $unit = $asset->units()->lockForUpdate()->findOrFail($data['unit_id']);
                    $expectedStatus = $data['repairs_damage'] ? 'rusak' : 'tersedia';
                    if ($unit->status !== $expectedStatus || $asset->usage_status === 'nonaktif') {
                        abort(422, 'Status unit tidak sesuai untuk pemeliharaan yang dipilih.');
                    }
                } elseif (
                    ($data['repairs_damage'] && $data['quantity'] > $asset->damaged_quantity)
                    || (! $data['repairs_damage'] && $data['quantity'] > $asset->availableQuantity())
                    || $asset->usage_status === 'pemeliharaan'
                ) {
                    abort(422, 'Jumlah atau status aset tidak sesuai untuk pemeliharaan.');
                }

                if (! $asset->tracks_units) {
                    $asset->update(['usage_status' => 'pemeliharaan']);
                }
                $unit?->update(['status' => 'pemeliharaan']);
                $asset->events()->create([
                    ...collect($data)->except(['attachments', 'unit_id'])->all(),
                    'event_type' => 'pemeliharaan',
                    'brigade_asset_unit_id' => $unit?->id,
                    'status' => 'dalam_proses',
                    'attachments' => $paths,
                    'created_by' => $request->user()->id,
                ]);
                AuditLogger::log('brigade_asset.maintenance_started', 'Memulai pemeliharaan '.$asset->name, $asset);
            });
        } catch (\Throwable $exception) {
            $this->deleteAttachments($paths);
            throw $exception;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pemeliharaan aset dicatat.']);

        return back();
    }

    public function completeMaintenance(Request $request, BrigadeAssetEvent $event): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $this->authorizeAssetAccess($request, $event->asset);

        $data = $request->validate([
            'completed_on' => ['required', 'date', 'before_or_equal:today'],
            'condition' => ['required', Rule::in(array_keys(BrigadeAsset::CONDITIONS))],
            'service_provider' => ['nullable', 'string', 'max:180'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        DB::transaction(function () use ($request, $event, $data) {
            $event = BrigadeAssetEvent::query()->lockForUpdate()->findOrFail($event->id);
            abort_unless($event->event_type === 'pemeliharaan' && $event->status === 'dalam_proses', 409);

            $asset = BrigadeAsset::query()->lockForUpdate()->findOrFail($event->brigade_asset_id);
            $unit = $event->brigade_asset_unit_id
                ? BrigadeAssetUnit::query()->lockForUpdate()->findOrFail($event->brigade_asset_unit_id)
                : null;
            $conditionIsDamaged = in_array($data['condition'], ['perlu_perbaikan', 'rusak', 'tidak_layak'], true);
            if ($asset->tracks_units && $unit) {
                if ($event->repairs_damage && ! $conditionIsDamaged) {
                    $asset->damaged_quantity = max(0, $asset->damaged_quantity - 1);
                } elseif (! $event->repairs_damage && $conditionIsDamaged) {
                    $asset->damaged_quantity++;
                }
                $unit->update(['status' => $conditionIsDamaged ? 'rusak' : 'tersedia']);
            } elseif ($event->repairs_damage) {
                $asset->damaged_quantity = max(0, $asset->damaged_quantity - $event->quantity);
            }
            $asset->condition = $data['condition'];
            if (! $asset->tracks_units) {
                $asset->usage_status = 'tersedia';
            }
            $asset->save();
            $nextDueOn = $asset->maintenance_interval_months
                ? Carbon::parse($data['completed_on'])
                    ->addMonthsNoOverflow($asset->maintenance_interval_months)
                    ->toDateString()
                : $event->next_due_on;
            $event->update([
                'status' => 'selesai',
                'completed_on' => $data['completed_on'],
                'next_due_on' => $nextDueOn,
                'condition' => $data['condition'],
                'service_provider' => $data['service_provider'] ?? $event->service_provider,
                'cost' => $data['cost'] ?? $event->cost,
                'notes' => $data['notes'] ?? $event->notes,
            ]);
            AuditLogger::log('brigade_asset.maintenance_completed', 'Menyelesaikan pemeliharaan '.$asset->name, $event);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pemeliharaan selesai dan kondisi dievaluasi.']);

        return back();
    }

    private function assetSummary(BrigadeAsset $asset): array
    {
        return [
            'id' => $asset->id,
            'inventory_code' => $asset->inventory_code,
            'name' => $asset->name,
            'asset_type' => $asset->asset_type,
            'specifications' => $asset->specifications,
            'quantity' => $asset->quantity,
            'damaged_quantity' => $asset->damaged_quantity,
            'available_quantity' => $asset->availableQuantity(),
            'condition' => $asset->condition,
            'condition_label' => BrigadeAsset::CONDITIONS[$asset->condition] ?? $asset->condition,
            'location' => $asset->location,
            'kabupaten_id' => $asset->kabupaten_id,
            'kecamatan_id' => $asset->kecamatan_id,
            'desa_id' => $asset->desa_id,
            'region' => collect([$asset->desa?->name, $asset->kecamatan?->name, $asset->kabupaten?->name])
                ->filter()
                ->implode(', '),
            'acquired_year' => $asset->acquired_year,
            'maintenance_interval_months' => $asset->maintenance_interval_months,
            'tracks_units' => $asset->tracks_units,
            'usage_status' => $asset->usage_status,
            'usage_status_label' => BrigadeAsset::USAGE_STATUSES[$asset->usage_status] ?? $asset->usage_status,
        ];
    }

    /**
     * @return EloquentCollection<int, Region>
     */
    private function regionOptions(): EloquentCollection
    {
        return Region::query()
            ->active()
            ->whereIn('level', [Region::LEVEL_KABUPATEN, Region::LEVEL_KECAMATAN, Region::LEVEL_DESA])
            ->orderByRaw("CASE level WHEN 'kabupaten' THEN 1 WHEN 'kecamatan' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get(['id', 'parent_id', 'level', 'name']);
    }

    private function applyAssetRegion(Builder $query, Region $region): Builder
    {
        return match ($region->level) {
            Region::LEVEL_KABUPATEN => $query->where('kabupaten_id', $region->id),
            Region::LEVEL_KECAMATAN => $query->where('kecamatan_id', $region->id),
            Region::LEVEL_DESA => $query->where('desa_id', $region->id),
            default => $query,
        };
    }

    private function applyAssetScope(Builder $query, $user): Builder
    {
        $scope = app(ScopeService::class);
        if (! $scope->sbacEnabled() || ! $scope->sbacEnforce()) {
            return $query;
        }

        $ids = $scope->effectiveRegionIds($user);
        if ($ids === ['*']) {
            return $query;
        }
        if ($ids === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $builder) use ($ids): void {
            $builder->whereIn('desa_id', $ids)
                ->orWhereIn('kecamatan_id', $ids)
                ->orWhereIn('kabupaten_id', $ids);
        });
    }

    private function authorizeAssetAccess(Request $request, BrigadeAsset $asset): void
    {
        $user = $request->user();
        $auth = app(AuthorizationService::class);
        if ($auth->can($user, 'assets.brigade.view_all')) {
            return;
        }

        $scope = app(ScopeService::class);
        if (! $scope->sbacEnabled() || ! $scope->sbacEnforce()) {
            return;
        }

        $ids = $scope->effectiveRegionIds($user);
        if ($ids === ['*']) {
            return;
        }

        $assetRegionIds = array_filter([
            $asset->desa_id ? (int) $asset->desa_id : null,
            $asset->kecamatan_id ? (int) $asset->kecamatan_id : null,
            $asset->kabupaten_id ? (int) $asset->kabupaten_id : null,
        ]);

        abort_unless(array_intersect($assetRegionIds, $ids) !== [], 403);
    }

    private function createUnitRange(BrigadeAsset $asset, int $first, int $last): void
    {
        for ($number = $first; $number <= $last; $number++) {
            $asset->units()->create([
                'unit_code' => $asset->inventory_code.'-U'.str_pad((string) $number, 4, '0', STR_PAD_LEFT),
                'status' => 'tersedia',
            ]);
        }
    }

    /**
     * @return array<int, array{path: string, name: string}>
     */
    private function storeAttachments(Request $request): array
    {
        $paths = [];

        foreach ($request->file('attachments', []) as $file) {
            $path = SecureUpload::store($file, 'brigade-assets');
            if ($path === false) {
                throw new \RuntimeException('Gagal menyimpan dokumentasi aset Brigade.');
            }
            $paths[] = ['path' => $path, 'name' => $file->getClientOriginalName()];
        }

        return $paths;
    }

    /**
     * @param  array<int, array{path: string, name: string}>  $attachments
     * @return array<int, array{name: string, url: string}>
     */
    private function attachmentLinks(array $attachments): array
    {
        return collect($attachments)
            ->map(fn (array $attachment) => [
                'name' => $attachment['name'],
                'url' => PrivateFile::url($attachment['path'], true),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array{path: string, name: string}>  $attachments
     */
    private function deleteAttachments(array $attachments): void
    {
        foreach ($attachments as $attachment) {
            Storage::disk('local')->delete($attachment['path']);
        }
    }
}
