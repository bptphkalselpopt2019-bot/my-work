<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Distribution;
use App\Models\PesticideRequest;
use App\Services\StockService;
use Illuminate\Http\Request;
use App\Support\PrivateFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class DistributionController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $auth = app(\App\Support\Authorization\AuthorizationService::class);
        $canViewAll = $auth->can($user, 'requests.pesticide_request.view_all');
        $canViewScope = $auth->can($user, 'requests.pesticide_request.view_scope');
        $filters = $request->only(['search', 'from', 'to']);

        $visibleDistributions = Distribution::query()
            ->whereHas('request', fn ($requestQuery) => $requestQuery->visibleTo($user, $canViewAll, $canViewScope));

        $distributions = (clone $visibleDistributions)
            ->with('request.user', 'bast', 'stockTransaction')
            ->withCount('details')
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('number', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%")
                        ->orWhere('received_by', 'like', "%{$search}%")
                        ->orWhereHas('request', fn ($q) => $q->where('number', 'like', "%{$search}%"))
                        ->orWhereHas('request.user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('date', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('date', '<=', $date))
            ->latest('date')->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('bridage/distributions/index', [
            'distributions' => $distributions,
            'filters' => $filters,
            'stats' => [
                'total' => (clone $visibleDistributions)->count(),
                'quantity' => (float) (clone $visibleDistributions)->sum('total_quantity'),
                'this_month' => (clone $visibleDistributions)
                    ->whereYear('date', now()->year)
                    ->whereMonth('date', now()->month)
                    ->count(),
                'bast_pending' => (clone $visibleDistributions)
                    ->whereHas('bast', fn ($query) => $query->where('status', 'menunggu_upload'))
                    ->count(),
            ],
        ]);
    }

    public function show(Distribution $distribution): Response
    {
        $this->authorize('view', $distribution);

        $distribution->load(
            'request.user',
            'request.commodity',
            'request.optTarget',
            'details.pesticide.category',
            'details.batch',
            'details.requestDetail',
            'details.stockTransactionDetails',
            'stockTransaction.user',
            'stockTransaction.details.pesticide',
            'stockTransaction.details.batch',
            'bast.uploads',
            'creator',
            'activityDocumentations.kabupaten',
            'activityDocumentations.kecamatan',
            'activityDocumentations.desa',
        );

        return Inertia::render('bridage/distributions/show', [
            'distribution' => $distribution,
            'history' => AuditLog::query()
                ->with('user:id,name')
                ->where('model_type', Distribution::class)
                ->where('model_id', $distribution->id)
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
                ->values(),
            'activityDocumentations' => $distribution->activityDocumentations
                ->map(fn ($activity) => [
                    'id' => $activity->id,
                    'activity_name' => $activity->activity_name,
                    'activity_type' => $activity->activity_type,
                    'activity_date' => $activity->activity_date->format('Y-m-d'),
                    'location' => collect([
                        $activity->location_detail,
                        $activity->desa?->name,
                        $activity->kecamatan?->name,
                        $activity->kabupaten?->name,
                    ])->filter()->implode(', '),
                    'attachments' => collect($activity->attachments ?? [])
                        ->map(fn (array $attachment) => [
                            'name' => $attachment['name'],
                            'url' => PrivateFile::url($attachment['path'], true),
                        ])
                        ->values(),
                ])
                ->values(),
        ]);
    }

    public function store(Request $request, PesticideRequest $pesticideRequest, StockService $stockService)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'issued_by' => ['required', 'string', 'max:150'],
            'received_by' => ['required', 'string', 'max:150'],
            'location' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $distribution = $stockService->issue($pesticideRequest, $data, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengeluaran berhasil. Stok berkurang dan BAST otomatis diterbitkan.']);

        return to_route('bast.show', $distribution->bast);
    }
}
