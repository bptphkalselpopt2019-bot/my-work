<?php

namespace App\Http\Controllers;

use App\Models\IsoDocument;
use App\Models\IsoExternalDocument;
use Inertia\Inertia;
use Inertia\Response;

class IsoDocumentHubController extends Controller
{
    public function index(): Response
    {
        $internalDocuments = IsoDocument::query()
            ->orderBy('code')
            ->orderByDesc('revision')
            ->orderByDesc('id')
            ->get();

        $internal = $internalDocuments
            ->groupBy('code')
            ->map(function ($revisions) {
                /** @var IsoDocument $latest */
                $latest = $revisions->first();

                return [
                    'key' => 'internal-'.$latest->id,
                    'source' => 'internal',
                    'source_label' => 'Internal',
                    'id' => $latest->id,
                    'code' => $latest->code,
                    'title' => $latest->title,
                    'category' => IsoDocument::TYPES[$latest->document_type] ?? $latest->document_type,
                    'identity' => 'Revisi '.$latest->revision
                        .($revisions->count() > 1 ? ' · '.$revisions->count().' revisi' : ''),
                    'effective_date' => $latest->effective_date?->format('Y-m-d'),
                    'status' => $latest->status,
                    'status_label' => IsoDocument::STATUSES[$latest->status] ?? $latest->status,
                    'file_url' => route('iso-17025.documents.download', $latest),
                    'manage_url' => route('iso-17025.documents.index'),
                    'updated_at' => $latest->updated_at?->toIso8601String(),
                ];
            })
            ->values();

        $external = IsoExternalDocument::query()
            ->latest('acquired_on')
            ->latest('id')
            ->get()
            ->map(fn (IsoExternalDocument $document) => [
                'key' => 'external-'.$document->id,
                'source' => 'eksternal',
                'source_label' => 'Eksternal',
                'id' => $document->id,
                'code' => $document->document_number ?: 'Tanpa nomor',
                'title' => $document->title,
                'category' => IsoExternalDocument::CLASSIFICATIONS[$document->classification] ?? $document->classification,
                'identity' => collect([
                    $document->edition ? 'Edisi '.$document->edition : null,
                    $document->publisher,
                ])->filter()->implode(' · ') ?: '-',
                'effective_date' => $document->effective_date?->format('Y-m-d'),
                'status' => $document->status,
                'status_label' => IsoExternalDocument::STATUSES[$document->status] ?? $document->status,
                'file_url' => route('iso-17025.external-documents.download', $document),
                'manage_url' => route('iso-17025.external-documents.index'),
                'updated_at' => $document->updated_at?->toIso8601String(),
            ])
            ->values();

        $documents = $internal->concat($external)
            ->sortByDesc('updated_at')
            ->values();

        return Inertia::render('iso-17025/document-management', [
            'documents' => $documents,
            'stats' => [
                'internal_codes' => $internal->count(),
                'internal_revisions' => $internalDocuments->count(),
                'external' => $external->count(),
                'effective' => $internal->where('status', 'berlaku')->count()
                    + $external->where('status', 'berlaku')->count(),
            ],
        ]);
    }
}
