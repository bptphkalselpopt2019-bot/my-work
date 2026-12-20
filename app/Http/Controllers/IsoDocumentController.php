<?php

namespace App\Http\Controllers;

use App\Models\IsoDocument;
use App\Support\AuditLogger;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class IsoDocumentController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', Rule::in(array_keys(IsoDocument::TYPES))],
            'status' => ['nullable', Rule::in(array_keys(IsoDocument::STATUSES))],
        ]);

        $documents = IsoDocument::query()
            ->with('uploader:id,name')
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('clause', 'like', "%{$search}%");
                });
            })
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('document_type', $type))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest('updated_at')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (IsoDocument $document) => [
                'id' => $document->id,
                'document_type' => $document->document_type,
                'type_label' => IsoDocument::TYPES[$document->document_type] ?? $document->document_type,
                'code' => $document->code,
                'title' => $document->title,
                'clause' => $document->clause,
                'revision' => $document->revision,
                'effective_date' => $document->effective_date?->format('Y-m-d'),
                'status' => $document->status,
                'status_label' => IsoDocument::STATUSES[$document->status] ?? $document->status,
                'description' => $document->description,
                'original_name' => $document->original_name,
                'mime_type' => $document->mime_type,
                'file_size' => $document->file_size,
                'sha256' => $document->sha256,
                'uploaded_by_name' => $document->uploader?->name,
                'updated_at' => $document->updated_at?->toIso8601String(),
                'download_url' => route('iso-17025.documents.download', $document),
            ]);

        return Inertia::render('iso-17025/documents', [
            'documents' => $documents,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'type' => $filters['type'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'types' => IsoDocument::TYPES,
            'statuses' => IsoDocument::STATUSES,
            'stats' => [
                'total' => IsoDocument::count(),
                'effective' => IsoDocument::where('status', 'berlaku')->count(),
                'review' => IsoDocument::where('status', 'review')->count(),
                'draft' => IsoDocument::where('status', 'draft')->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateDocument($request, creating: true);
        $file = $data['file'];
        unset($data['file']);
        $path = $file->store('iso-17025', 'local');

        if (! $path) {
            return back()->withErrors(['file' => 'File tidak dapat disimpan. Silakan coba kembali.']);
        }

        $data['file_path'] = $path;
        $data['original_name'] = $file->getClientOriginalName();
        $data['mime_type'] = $file->getMimeType();
        $data['file_size'] = $file->getSize();
        $data['sha256'] = hash_file('sha256', $file->getRealPath()) ?: null;
        $data['uploaded_by'] = $request->user()->id;

        try {
            $document = DB::transaction(function () use ($data) {
                if ($data['status'] === 'berlaku') {
                    IsoDocument::query()
                        ->where('code', $data['code'])
                        ->where('status', 'berlaku')
                        ->update(['status' => 'arsip', 'updated_at' => now()]);
                }

                return IsoDocument::create($data);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        AuditLogger::log('iso_document.created', 'Mengunggah dokumen ISO '.$document->code.' revisi '.$document->revision, $document);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dokumen ISO berhasil disimpan.']);

        return back();
    }

    public function update(Request $request, IsoDocument $isoDocument)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'clause' => ['nullable', 'string', 'max:80'],
            'effective_date' => ['nullable', 'date', Rule::requiredIf(fn () => $request->input('status') === 'berlaku')],
            'status' => ['required', Rule::in(array_keys(IsoDocument::STATUSES))],
            'description' => ['nullable', 'string', 'max:3000'],
        ]);

        DB::transaction(function () use ($data, $isoDocument) {
            if ($data['status'] === 'berlaku') {
                IsoDocument::query()
                    ->where('code', $isoDocument->code)
                    ->where('status', 'berlaku')
                    ->whereKeyNot($isoDocument->id)
                    ->update(['status' => 'arsip', 'updated_at' => now()]);
            }

            $isoDocument->update($data);
        });

        AuditLogger::log('iso_document.updated', 'Memperbarui metadata dokumen ISO '.$isoDocument->code.' revisi '.$isoDocument->revision, $isoDocument);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Metadata dokumen ISO berhasil diperbarui.']);

        return back();
    }

    public function archive(IsoDocument $isoDocument)
    {
        if ($isoDocument->status !== 'arsip') {
            $isoDocument->update(['status' => 'arsip']);
            AuditLogger::log('iso_document.archived', 'Mengarsipkan dokumen ISO '.$isoDocument->code.' revisi '.$isoDocument->revision, $isoDocument);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dokumen dipindahkan ke arsip; file tetap tersimpan.']);

        return back();
    }

    public function download(IsoDocument $isoDocument)
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($isoDocument->file_path), 404);
        $stream = $disk->readStream($isoDocument->file_path);
        abort_if($stream === false, 404);

        return response()->streamDownload(function () use ($stream) {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, $isoDocument->original_name);
    }

    private function validateDocument(Request $request, bool $creating): array
    {
        $revision = (string) $request->input('revision');

        return $request->validate([
            'document_type' => ['required', Rule::in(array_keys(IsoDocument::TYPES))],
            'code' => [
                'required',
                'string',
                'max:80',
                'regex:/^[A-Za-z0-9][A-Za-z0-9._\/-]*$/',
                Rule::unique('iso_documents', 'code')->where(fn (Builder $query) => $query->where('revision', $revision)),
            ],
            'title' => ['required', 'string', 'max:255'],
            'clause' => ['nullable', 'string', 'max:80'],
            'revision' => ['required', 'string', 'max:20'],
            'effective_date' => ['nullable', 'date', Rule::requiredIf(fn () => $request->input('status') === 'berlaku')],
            'status' => ['required', Rule::in(array_keys(IsoDocument::STATUSES))],
            'description' => ['nullable', 'string', 'max:3000'],
            'file' => [
                $creating ? 'required' : 'sometimes',
                'file',
                'mimes:pdf,doc,docx,xls,xlsx,odt,ods',
                'max:20480',
            ],
        ]);
    }
}
