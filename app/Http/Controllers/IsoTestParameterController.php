<?php

namespace App\Http\Controllers;

use App\Models\IsoPersonnel;
use App\Models\IsoTestParameter;
use App\Support\AuditLogger;
use App\Support\IsoAuthorization;
use App\Support\MasterData\MasterIntegration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IsoTestParameterController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
        ]);

        $parameters = IsoTestParameter::query()
            ->with(['defaultAnalyst:id,name,position'])
            ->withCount('testRequests')
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('method', 'like', "%{$search}%")
                        ->orWhere('instruction_number', 'like', "%{$search}%");
                });
            })
            ->when(($filters['status'] ?? null) === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'nonaktif', fn ($query) => $query->where('is_active', false))
            ->orderBy('code')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (IsoTestParameter $parameter) => [
                'id' => $parameter->id,
                'code' => $parameter->code,
                'name' => $parameter->name,
                'unit' => $parameter->unit,
                'method' => $parameter->method,
                'instruction_number' => $parameter->instruction_number,
                'work_form' => $parameter->work_form,
                'has_work_form_file' => (bool) $parameter->work_form_path,
                'work_form_download_url' => $parameter->work_form_path
                    ? route('iso-17025.test-parameters.work-form', $parameter)
                    : null,
                'is_active' => $parameter->is_active,
                'default_analyst_name' => $parameter->defaultAnalyst?->name,
                'test_requests_count' => $parameter->test_requests_count,
            ]);

        return Inertia::render('iso-17025/test-parameters/index', [
            'parameters' => $parameters,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'stats' => [
                'total' => IsoTestParameter::count(),
                'active' => IsoTestParameter::where('is_active', true)->count(),
                'with_work_form' => IsoTestParameter::whereNotNull('work_form_path')->count(),
            ],
            ...MasterIntegration::props($request, [
                'users',
                'work-units',
                'measurement-units',
            ]),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('iso-17025/test-parameters/create', [
            'analysts' => $this->analystOptions(),
            ...MasterIntegration::props($request, [
                'users',
                'work-units',
                'measurement-units',
            ]),
        ]);
    }

    public function edit(Request $request, IsoTestParameter $isoTestParameter): Response
    {
        return Inertia::render('iso-17025/test-parameters/edit', [
            'parameter' => [
                'id' => $isoTestParameter->id,
                'code' => $isoTestParameter->code,
                'name' => $isoTestParameter->name,
                'unit' => $isoTestParameter->unit,
                'method' => $isoTestParameter->method,
                'instruction_number' => $isoTestParameter->instruction_number,
                'work_form' => $isoTestParameter->work_form,
                'has_work_form_file' => (bool) $isoTestParameter->work_form_path,
                'work_form_download_url' => $isoTestParameter->work_form_path
                    ? route('iso-17025.test-parameters.work-form', $isoTestParameter)
                    : null,
                'default_analyst_personnel_id' => $isoTestParameter->default_analyst_personnel_id,
                'is_active' => $isoTestParameter->is_active,
            ],
            'analysts' => $this->analystOptions(),
            ...MasterIntegration::props($request, [
                'users',
                'work-units',
                'measurement-units',
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateRequest($request);
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('work_form_file')) {
            $file = $request->file('work_form_file');
            $data['work_form_path'] = $file->store('iso-17025/formulir-kerja', 'local');
            $data['work_form_original_name'] = $file->getClientOriginalName();
        }
        unset($data['work_form_file']);

        $parameter = IsoTestParameter::create($data);

        AuditLogger::log(
            'iso_test_parameter.created',
            'Membuat parameter pengujian '.$parameter->code.' — '.$parameter->name,
            $parameter,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Parameter pengujian berhasil ditambahkan.']);

        return redirect()->route('iso-17025.test-parameters.index');
    }

    public function update(Request $request, IsoTestParameter $isoTestParameter): RedirectResponse
    {
        $data = $this->validateRequest($request, $isoTestParameter->id);
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('work_form_file')) {
            $file = $request->file('work_form_file');
            $data['work_form_path'] = $file->store('iso-17025/formulir-kerja', 'local');
            $data['work_form_original_name'] = $file->getClientOriginalName();
        }
        unset($data['work_form_file']);

        $old = $isoTestParameter->only(array_keys($data));
        $isoTestParameter->update($data);

        AuditLogger::log(
            'iso_test_parameter.updated',
            'Memperbarui parameter pengujian '.$isoTestParameter->code,
            $isoTestParameter,
            $old,
            $isoTestParameter->only(array_keys($data)),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Parameter pengujian berhasil diperbarui.']);

        return redirect()->route('iso-17025.test-parameters.index');
    }

    public function destroy(IsoTestParameter $isoTestParameter): RedirectResponse
    {
        abort_if($isoTestParameter->testRequests()->exists(), 422, 'Parameter sudah digunakan pada permohonan sehingga tidak dapat dihapus. Nonaktifkan saja parameter ini.');

        $code = $isoTestParameter->code;
        $isoTestParameter->delete();

        AuditLogger::log('iso_test_parameter.deleted', 'Menghapus parameter pengujian '.$code);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Parameter pengujian berhasil dihapus.']);

        return redirect()->route('iso-17025.test-parameters.index');
    }

    public function workForm(Request $request, IsoTestParameter $isoTestParameter): StreamedResponse
    {
        abort_unless(IsoAuthorization::canAccessTestParameter($request->user(), $isoTestParameter), 403);

        $path = $isoTestParameter->work_form_path;
        // Files are stored on the private local disk root (storage/app/private),
        // never at storage_path('app'). Reject traversal and unexpected roots.
        abort_unless(
            is_string($path)
                && $path !== ''
                && ! str_contains($path, '..')
                && ! str_contains($path, '\\')
                && str_starts_with($path, 'iso-17025/formulir-kerja/'),
            404,
        );
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download(
            $path,
            basename($isoTestParameter->work_form_original_name ?: $path),
        );
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, IsoPersonnel> */
    private function analystOptions()
    {
        return IsoPersonnel::query()
            ->where('is_active', true)
            ->where('position', 'analis')
            ->orderBy('name')
            ->get(['id', 'name', 'position']);
    }

    private function validateRequest(Request $request, ?int $id = null): array
    {
        // Opsi form hanya menampilkan analis aktif. Saat mengedit parameter lama,
        // analis yang sedang dipakai tetap diterima walaupun statusnya nonaktif.
        $currentAnalystId = $id !== null
            ? (int) (IsoTestParameter::query()->whereKey($id)->value('default_analyst_personnel_id') ?? 0)
            : 0;

        $analystExists = Rule::exists('iso_personnel', 'id')
            ->where(function ($query) use ($currentAnalystId) {
                $query->where('position', 'analis')
                    ->where(function ($query) use ($currentAnalystId) {
                        $query->where('is_active', true);

                        if ($currentAnalystId > 0) {
                            $query->orWhere('id', $currentAnalystId);
                        }
                    });
            });

        return $request->validate([
            'code' => ['required', 'string', 'max:80', 'unique:iso_test_parameters,code'.($id ? ','.$id : '')],
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:80'],
            'method' => ['nullable', 'string', 'max:160'],
            'instruction_number' => ['nullable', 'string', 'max:80'],
            'work_form' => ['nullable', 'string', 'max:160'],
            'work_form_file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'default_analyst_personnel_id' => ['nullable', $analystExists],
        ], [
            'code.unique' => 'Kode parameter sudah digunakan.',
            'work_form_file.mimes' => 'Formulir kerja harus berformat PDF.',
            'work_form_file.max' => 'Ukuran formulir kerja maksimal 10 MB.',
        ]);
    }
}
