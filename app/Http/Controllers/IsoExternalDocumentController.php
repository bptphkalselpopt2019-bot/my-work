<?php

namespace App\Http\Controllers;

use App\Models\IsoExternalDocument;
use App\Support\AuditLogger;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class IsoExternalDocumentController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'classification' => ['nullable', Rule::in(array_keys(IsoExternalDocument::CLASSIFICATIONS))],
            'status' => ['nullable', Rule::in(array_keys(IsoExternalDocument::STATUSES))],
        ]);

        $documents = IsoExternalDocument::query()
            ->with('acquirer:id,name')
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('document_number', 'like', "%{$search}%")
                        ->orWhere('publisher', 'like', "%{$search}%")
                        ->orWhere('source_name', 'like', "%{$search}%");
                });
            })
            ->when($filters['classification'] ?? null, fn ($query, string $classification) => $query->where('classification', $classification))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest('acquired_on')->latest('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (IsoExternalDocument $document) => [
                'id' => $document->id,
                'classification' => $document->classification,
                'classification_label' => IsoExternalDocument::CLASSIFICATIONS[$document->classification] ?? $document->classification,
                'title' => $document->title,
                'document_number' => $document->document_number,
                'publisher' => $document->publisher,
                'edition' => $document->edition,
                'published_date' => $document->published_date?->format('Y-m-d'),
                'effective_date' => $document->effective_date?->format('Y-m-d'),
                'acquired_on' => $document->acquired_on->format('Y-m-d'),
                'acquisition_method' => $document->acquisition_method,
                'acquisition_method_label' => IsoExternalDocument::ACQUISITION_METHODS[$document->acquisition_method] ?? $document->acquisition_method,
                'source_name' => $document->source_name,
                'source_url' => $document->source_url,
                'review_due_date' => $document->review_due_date?->format('Y-m-d'),
                'status' => $document->status,
                'status_label' => IsoExternalDocument::STATUSES[$document->status] ?? $document->status,
                'notes' => $document->notes,
                'original_name' => $document->original_name,
                'mime_type' => $document->mime_type,
                'file_size' => $document->file_size,
                'sha256' => $document->sha256,
                'acquired_by_name' => $document->acquirer?->name,
                'download_url' => route('iso-17025.external-documents.download', $document),
            ]);

        return Inertia::render('iso-17025/external-documents', [
            'documents' => $documents,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'classification' => $filters['classification'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'classifications' => IsoExternalDocument::CLASSIFICATIONS,
            'acquisitionMethods' => IsoExternalDocument::ACQUISITION_METHODS,
            'statuses' => IsoExternalDocument::STATUSES,
            'stats' => [
                'total' => IsoExternalDocument::count(),
                'active' => IsoExternalDocument::where('status', 'berlaku')->count(),
                'review' => IsoExternalDocument::where('status', 'perlu_tinjau')->count(),
                'overdue' => IsoExternalDocument::where('status', 'berlaku')
                    ->whereDate('review_due_date', '<', today())
                    ->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateDocument($request);
        $file = $data['file'];
        unset($data['file']);

        $path = $file->store('iso-17025/external', 'local');

        if (! $path) {
            return back()->withErrors(['file' => 'File tidak dapat disimpan. Silakan coba kembali.']);
        }

        $data['file_path'] = $path;
        $data['original_name'] = $file->getClientOriginalName();
        $data['mime_type'] = $file->getMimeType();
        $data['file_size'] = $file->getSize();
        $data['sha256'] = hash_file('sha256', $file->getRealPath()) ?: null;
        $data['acquired_by'] = $request->user()->id;

        try {
            $document = DB::transaction(fn () => IsoExternalDocument::create($data));
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        AuditLogger::log(
            'iso_external_document.created',
            'Mencatat dokumen eksternal ISO: '.$document->title,
            $document,
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dokumen eksternal berhasil disimpan.']);

        return back();
    }

    public function update(Request $request, IsoExternalDocument $isoExternalDocument)
    {
        $data = $request->validate([
            'classification' => ['required', Rule::in(array_keys(IsoExternalDocument::CLASSIFICATIONS))],
            'title' => ['required', 'string', 'max:255'],
            'document_number' => ['nullable', 'string', 'max:120'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'edition' => ['nullable', 'string', 'max:100'],
            'published_date' => ['nullable', 'date'],
            'effective_date' => ['nullable', 'date'],
            'acquired_on' => ['required', 'date'],
            'acquisition_method' => ['required', Rule::in(array_keys(IsoExternalDocument::ACQUISITION_METHODS))],
            'source_name' => ['nullable', 'string', 'max:255'],
            'source_url' => ['nullable', 'url:http,https', 'max:2000'],
            'review_due_date' => ['nullable', 'date', 'after_or_equal:acquired_on'],
            'status' => ['required', Rule::in(array_keys(IsoExternalDocument::STATUSES))],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $isoExternalDocument->update($data);
        AuditLogger::log(
            'iso_external_document.updated',
            'Memperbarui metadata dokumen eksternal ISO: '.$isoExternalDocument->title,
            $isoExternalDocument,
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Metadata dokumen eksternal berhasil diperbarui.']);

        return back();
    }

    public function archive(IsoExternalDocument $isoExternalDocument)
    {
        if ($isoExternalDocument->status !== 'arsip') {
            $isoExternalDocument->update(['status' => 'arsip']);
            AuditLogger::log(
                'iso_external_document.archived',
                'Mengarsipkan dokumen eksternal ISO: '.$isoExternalDocument->title,
                $isoExternalDocument,
            );
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dokumen eksternal diarsipkan; file tetap tersimpan.']);

        return back();
    }

    public function download(IsoExternalDocument $isoExternalDocument)
    {
        abort_unless(Storage::disk('local')->exists($isoExternalDocument->file_path), 404);

        return response()->download(
            Storage::disk('local')->path($isoExternalDocument->file_path),
            $isoExternalDocument->original_name,
        );
    }

    private function validateDocument(Request $request): array
    {
        return $request->validate([
            'classification' => ['required', Rule::in(array_keys(IsoExternalDocument::CLASSIFICATIONS))],
            'title' => ['required', 'string', 'max:255'],
            'document_number' => ['nullable', 'string', 'max:120'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'edition' => ['nullable', 'string', 'max:100'],
            'published_date' => ['nullable', 'date'],
            'effective_date' => ['nullable', 'date'],
            'acquired_on' => ['required', 'date'],
            'acquisition_method' => ['required', Rule::in(array_keys(IsoExternalDocument::ACQUISITION_METHODS))],
            'source_name' => ['nullable', 'string', 'max:255'],
            'source_url' => ['nullable', 'url:http,https', 'max:2000'],
            'review_due_date' => ['nullable', 'date', 'after_or_equal:acquired_on'],
            'status' => ['required', Rule::in(array_keys(IsoExternalDocument::STATUSES))],
            'notes' => ['nullable', 'string', 'max:3000'],
            'file' => [
                'required',
                'file',
                'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,odt,ods,txt,csv',
                'max:20480',
            ],
        ]);
    }
}
