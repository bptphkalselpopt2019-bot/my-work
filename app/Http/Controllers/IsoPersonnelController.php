<?php

namespace App\Http\Controllers;

use App\Models\IsoPersonnel;
use App\Models\IsoPersonnelTraining;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\MasterData\MasterIntegration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class IsoPersonnelController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'position' => ['nullable', Rule::in(array_keys(IsoPersonnel::POSITIONS))],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $personnel = IsoPersonnel::query()
            ->with('user:id,name,nip,email,phone')
            ->withCount('trainings')
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('employee_number', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($userQuery) => $userQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('nip', 'like', "%{$search}%"));
                });
            })
            ->when($filters['position'] ?? null, fn ($query, string $position) => $query->where('position', $position))
            ->when(($filters['status'] ?? null) === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'nonaktif', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (IsoPersonnel $person) => [
                'id' => $person->id,
                'user_id' => $person->user_id,
                'name' => $person->user?->name ?? $person->name,
                'employee_number' => $person->user?->nip ?? $person->employee_number,
                'email' => $person->user?->email ?? $person->email,
                'phone' => $person->user?->phone ?? $person->phone,
                'position' => $person->position,
                'position_label' => $person->position_label,
                'responsibilities' => $person->responsibilities,
                'education' => $person->education,
                'joined_on' => $person->joined_on?->format('Y-m-d'),
                'is_active' => $person->is_active,
                'notes' => $person->notes,
                'trainings_count' => $person->trainings_count,
            ]);

        $currentPageAccountIds = $personnel->getCollection()
            ->pluck('user_id')
            ->filter()
            ->values();
        $accounts = User::query()
            ->where('role', User::ROLE_PETUGAS)
            ->where('is_active', true)
            ->where(function ($query) use ($currentPageAccountIds) {
                $query->whereNotIn(
                    'id',
                    IsoPersonnel::query()->whereNotNull('user_id')->select('user_id'),
                );

                if ($currentPageAccountIds->isNotEmpty()) {
                    $query->orWhereIn('id', $currentPageAccountIds);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return Inertia::render('iso-17025/personnel/index', [
            'personnel' => $personnel,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'position' => $filters['position'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'positions' => IsoPersonnel::POSITIONS,
            'canManageAccounts' => $request->user()->isAdmin(),
            'accounts' => $accounts,
            'stats' => [
                'total' => IsoPersonnel::count(),
                'active' => IsoPersonnel::where('is_active', true)->count(),
                'analis' => IsoPersonnel::where('position', 'analis')->count(),
                'koordinator' => IsoPersonnel::whereIn('position', ['koordinator_teknis', 'koordinator_administrasi'])->count(),
            ],
            ...MasterIntegration::props($request, ['users', 'work-units']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatePersonnel($request);
        $data = $this->withAccountIdentity($data);

        $person = IsoPersonnel::create($data);

        AuditLogger::log('iso_personnel.created', 'Menambahkan personil ISO '.$person->name, $person);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data personil berhasil ditambahkan.']);

        return back();
    }

    public function update(Request $request, IsoPersonnel $isoPersonnel)
    {
        $data = $this->validatePersonnel($request, $isoPersonnel);
        $data = $this->withAccountIdentity($data, $isoPersonnel);

        $isoPersonnel->update($data);

        AuditLogger::log('iso_personnel.updated', 'Memperbarui data personil ISO '.$isoPersonnel->name, $isoPersonnel);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data personil berhasil diperbarui.']);

        return back();
    }

    public function show(Request $request, IsoPersonnel $isoPersonnel): Response
    {
        $isoPersonnel->load([
            'user:id,name,nip,email,phone',
            'trainings',
            'equipment' => fn ($query) => $query->orderBy('name'),
        ]);

        return Inertia::render('iso-17025/personnel/show', [
            'personnel' => [
                'id' => $isoPersonnel->id,
                'user_id' => $isoPersonnel->user_id,
                'name' => $isoPersonnel->user?->name ?? $isoPersonnel->name,
                'employee_number' => $isoPersonnel->user?->nip ?? $isoPersonnel->employee_number,
                'email' => $isoPersonnel->user?->email ?? $isoPersonnel->email,
                'phone' => $isoPersonnel->user?->phone ?? $isoPersonnel->phone,
                'position' => $isoPersonnel->position,
                'position_label' => $isoPersonnel->position_label,
                'responsibilities' => $isoPersonnel->responsibilities,
                'education' => $isoPersonnel->education,
                'joined_on' => $isoPersonnel->joined_on?->format('Y-m-d'),
                'is_active' => $isoPersonnel->is_active,
                'notes' => $isoPersonnel->notes,
                'trainings' => $isoPersonnel->trainings->map(fn (IsoPersonnelTraining $training) => [
                    'id' => $training->id,
                    'title' => $training->title,
                    'provider' => $training->provider,
                    'started_on' => $training->started_on?->format('Y-m-d'),
                    'completed_on' => $training->completed_on?->format('Y-m-d'),
                    'certificate_number' => $training->certificate_number,
                    'has_certificate' => (bool) $training->certificate_path,
                    'certificate_url' => $training->certificate_path
                        ? route('iso-17025.personnel.trainings.certificate', $training)
                        : null,
                    'notes' => $training->notes,
                ])->values(),
                'equipment' => $isoPersonnel->equipment->map(fn ($equipment) => [
                    'id' => $equipment->id,
                    'code' => $equipment->code,
                    'name' => $equipment->name,
                    'status' => $equipment->status,
                    'status_label' => $equipment->status_label,
                ])->values(),
            ],
            'positions' => IsoPersonnel::POSITIONS,
            'canManageAccounts' => $request->user()->isAdmin(),
        ]);
    }

    public function storeTraining(Request $request, IsoPersonnel $isoPersonnel)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'provider' => ['nullable', 'string', 'max:255'],
            'started_on' => ['required', 'date'],
            'completed_on' => ['nullable', 'date', 'after_or_equal:started_on'],
            'certificate_number' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'certificate' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        if ($request->hasFile('certificate')) {
            $file = $request->file('certificate');
            $data['certificate_path'] = $file->store('iso-17025/personnel-certificates', 'local');
        }

        unset($data['certificate']);

        $training = $isoPersonnel->trainings()->create($data);

        AuditLogger::log(
            'iso_personnel_training.created',
            'Menambahkan riwayat pelatihan '.$training->title.' untuk '.$isoPersonnel->name,
            $training,
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Riwayat pelatihan berhasil ditambahkan.']);

        return back();
    }

    public function destroyTraining(IsoPersonnelTraining $isoPersonnelTraining)
    {
        if ($isoPersonnelTraining->certificate_path) {
            Storage::disk('local')->delete($isoPersonnelTraining->certificate_path);
        }

        $title = $isoPersonnelTraining->title;
        $isoPersonnelTraining->delete();

        AuditLogger::log('iso_personnel_training.deleted', 'Menghapus riwayat pelatihan '.$title);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Riwayat pelatihan dihapus.']);

        return back();
    }

    public function downloadCertificate(IsoPersonnelTraining $isoPersonnelTraining)
    {
        abort_unless(
            $isoPersonnelTraining->certificate_path
                && Storage::disk('local')->exists($isoPersonnelTraining->certificate_path),
            404,
        );

        return Storage::disk('local')->download(
            $isoPersonnelTraining->certificate_path,
            basename($isoPersonnelTraining->certificate_path),
        );
    }

    private function validatePersonnel(Request $request, ?IsoPersonnel $personnel = null): array
    {
        return $request->validate([
            'user_id' => [
                'required',
                Rule::exists('users', 'id')->where('role', User::ROLE_PETUGAS)->where('is_active', true),
                Rule::unique('iso_personnel', 'user_id')->ignore($personnel?->id),
            ],
            'position' => ['required', Rule::in(array_keys(IsoPersonnel::POSITIONS))],
            'responsibilities' => ['nullable', 'string', 'max:2000'],
            'education' => ['nullable', 'string', 'max:255'],
            'joined_on' => ['nullable', 'date'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);
    }

    private function withAccountIdentity(array $data, ?IsoPersonnel $personnel = null): array
    {
        $account = User::query()->findOrFail($data['user_id']);

        if ($account->nip !== null) {
            $duplicateEmployeeNumber = IsoPersonnel::query()
                ->where('employee_number', $account->nip)
                ->when($personnel, fn ($query) => $query->where('id', '!=', $personnel->id))
                ->exists();

            if ($duplicateEmployeeNumber) {
                throw ValidationException::withMessages([
                    'user_id' => 'NIP akun sudah digunakan oleh personel ISO lain.',
                ]);
            }
        }

        $data['name'] = $account->name;
        $data['employee_number'] = $account->nip;
        $data['email'] = $account->email;
        $data['phone'] = $account->phone;

        return $data;
    }
}
