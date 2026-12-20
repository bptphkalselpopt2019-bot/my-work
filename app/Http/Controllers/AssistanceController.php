<?php

namespace App\Http\Controllers;

use App\Models\BastDocument;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AssistanceController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->only(['search', 'status']);

        $documents = BastDocument::query()
            ->with('request.user', 'request.commodity', 'request.optTarget', 'request.details.pesticide', 'distribution', 'latestUpload')
            ->when($user->isPetugas(), fn ($query) => $query->whereHas('request', fn ($q) => $q->where('user_id', $user->id)))
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('number', 'like', "%{$search}%")
                        ->orWhereHas('request', fn ($q) => $q->where('number', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('date')->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('bridage/assistance/index', [
            'documents' => $documents,
            'filters' => $filters,
            'statuses' => BastDocument::STATUSES,
        ]);
    }

    public function show(Request $request, BastDocument $bast): Response
    {
        $this->authorize('view', $bast);

        $bast->load([
            'request.user', 'request.commodity', 'request.optTarget',
            'distribution.details.pesticide', 'distribution.details.batch',
            'uploads.uploader', 'histories.user', 'verifier',
        ]);

        return Inertia::render('bridage/assistance/show', [
            'bast' => $bast,
            'canUpload' => $request->user()->can('upload', $bast),
        ]);
    }
}
