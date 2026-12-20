<?php

namespace App\Http\Controllers;

use App\Models\Region;
use App\Models\Role;
use App\Models\User;
use App\Models\UserScope;
use App\Models\WorkUnit;
use App\Support\AuditLogger;
use App\Support\Authorization\LegacyAccessMapper;
use App\Support\Authorization\RoleCatalog;
use App\Support\MasterData\MasterResource;
use App\Support\RegionHierarchy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    private const RBAC_ROLE_NOTE_LEGACY = 'Synced from legacy user fields (Phase 3B dual-write)';

    private const RBAC_ROLE_NOTE_MANUAL = 'Assigned from user management UI (additive)';

    public function index(Request $request): Response
    {
        $search = $request->query('search');
        $role = $request->query('role');

        $users = User::query()
            ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('kabupaten', 'like', "%{$search}%");
            }))
            ->when($role, fn ($query) => $query->where('role', $role))
            ->orderBy('role')->orderBy('name')
            ->get();

        return Inertia::render('master/users/index', [
            'users' => $users,
            'filters' => ['search' => $search, 'role' => $role],
            'stats' => [
                'total' => User::count(),
                'admin' => User::where('role', User::ROLE_ADMIN)->count(),
                'petugas' => User::where('role', User::ROLE_PETUGAS)->count(),
                'active' => User::where('is_active', true)->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('master/users/create', [
            'accessModules' => User::ACCESS_MODULES,
        ]);
    }

    public function edit(User $user): Response
    {
        $rbacReady = Schema::hasTable('roles') && Schema::hasTable('role_user');
        $legacyRoleIds = $rbacReady
            ? Role::query()
                ->whereIn('slug', LegacyAccessMapper::roleSlugsFor($user))
                ->pluck('id')
                ->values()
                ->all()
            : [];

        return Inertia::render('master/users/edit', [
            'user' => $user->only([
                'id', 'name', 'email', 'role', 'access_modules', 'nip',
                'phone', 'kabupaten', 'kecamatan', 'desa', 'kelompok_tani',
                'is_active', 'must_change_password', 'can_verify_reports',
            ]),
            'accessModules' => User::ACCESS_MODULES,
            'rbac' => [
                'ready' => $rbacReady,
                'roles' => $rbacReady
                    ? Role::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug', 'label'])
                    : [],
                'assigned_role_ids' => $rbacReady ? $user->rbacRoles()->pluck('roles.id')->values()->all() : [],
                'legacy_role_ids' => $legacyRoleIds,
                'scopes' => $rbacReady && Schema::hasTable('user_scopes')
                    ? UserScope::query()
                        ->where('user_id', $user->id)
                        ->with('region:id,name,level', 'workUnit:id,name,code')
                        ->orderByDesc('is_primary')
                        ->get(['id', 'scope_type', 'region_id', 'work_unit_id', 'include_descendants', 'is_primary', 'is_active'])
                    : [],
                'work_units' => $rbacReady && Schema::hasTable('work_units')
                    ? WorkUnit::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code'])
                    : [],
                'assigned_work_unit_ids' => $rbacReady && Schema::hasTable('user_work_units')
                    ? $user->workUnits()->pluck('work_units.id')->values()->all()
                    : [],
                'regions' => Schema::hasTable('regions')
                    ? Region::query()->where('is_active', true)->orderBy('level')->orderBy('name')->limit(500)->get(['id', 'name', 'level', 'parent_id'])
                    : [],
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:admin,petugas'],
            'access_modules' => ['required_if:role,petugas', 'array', 'min:1'],
            'access_modules.*' => ['string', Rule::in(array_keys(User::ACCESS_MODULES)), Rule::notIn(['master_data'])],
            'nip' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:30'],
            'kabupaten' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'desa' => ['nullable', 'string', 'max:100'],
            'kelompok_tani' => ['nullable', 'string', 'max:100'],
            'is_active' => ['boolean'],
            'can_verify_reports' => ['boolean'],
        ]);
        $data = RegionHierarchy::normalizeNames($data);
        $this->validateVerifierAccess($data);

        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['must_change_password'] = true;
        $data['access_modules'] = $data['role'] === User::ROLE_ADMIN
            ? null
            : array_values(array_unique($data['access_modules'] ?? []));
        $data['can_verify_reports'] = $data['role'] === User::ROLE_PETUGAS
            && $request->boolean('can_verify_reports');

        $user = User::create($data);
        $this->syncRbacRoles($user, $request->user());
        AuditLogger::log(
            'user.created',
            'Menambahkan akun '.$user->name.' ('.$user->role.')',
            $user,
            [],
            [
                'role' => $user->role,
                'access_modules' => $user->access_modules,
                'can_verify_reports' => $user->can_verify_reports,
            ],
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Akun pengguna berhasil dibuat.']);

        return redirect()->route('users.index');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate($this->userUpdateRules($request, $user));
        $data = RegionHierarchy::normalizeNames($data);
        $this->validateVerifierAccess($data);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
            $data['must_change_password'] = true;
        } else {
            unset($data['password']);
        }

        $previousAccess = [
            'role' => $user->role,
            'access_modules' => $user->access_modules,
            'can_verify_reports' => $user->can_verify_reports,
        ];
        $data['access_modules'] = $data['role'] === User::ROLE_ADMIN
            ? null
            : array_values(array_unique($data['access_modules'] ?? []));
        $data['can_verify_reports'] = $data['role'] === User::ROLE_PETUGAS
            && $request->boolean('can_verify_reports');
        $data['is_active'] = $request->boolean('is_active', true);
        $passwordChanged = ! empty($data['password']);
        $deactivated = ! $data['is_active'];

        $user->update($data);
        $this->syncRbacRoles($user, $request->user());
        $this->syncRbacAssignments($user, $request->user(), $data);

        if ($passwordChanged || $deactivated) {
            $user->invalidateSessions();
        }

        $user->isoPersonnel?->update([
            'name' => $user->name,
            'employee_number' => $user->nip,
            'email' => $user->email,
            'phone' => $user->phone,
        ]);

        AuditLogger::log(
            'user.updated',
            'Memperbarui akun '.$user->name,
            $user,
            $previousAccess,
            [
                'role' => $user->role,
                'access_modules' => $user->access_modules,
                'can_verify_reports' => $user->can_verify_reports,
            ],
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Akun pengguna berhasil diperbarui.']);

        return redirect()->route('users.index');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Anda tidak dapat menghapus akun Anda sendiri.']);

            return back();
        }

        $blockers = MasterResource::blockers($user, (int) $request->user()->getKey());

        if ($blockers !== []) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Akun tidak dapat dihapus karena masih digunakan oleh '.implode(', ', $blockers).'. Nonaktifkan akun sebagai gantinya.',
            ]);

            return back();
        }

        $old = $user->only(MasterResource::snapshotFields(MasterResource::USERS));
        $name = $user->name;
        $user->invalidateSessions();
        $user->delete();
        AuditLogger::log('user.deleted', 'Menghapus akun '.$name, null, $old);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Akun pengguna berhasil dihapus.']);

        return back();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function userUpdateRules(Request $request, User $user): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', 'in:admin,petugas'],
            'access_modules' => ['required_if:role,petugas', 'array', 'min:1'],
            'access_modules.*' => ['string', Rule::in(array_keys(User::ACCESS_MODULES)), Rule::notIn(['master_data'])],
            'nip' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:30'],
            'kabupaten' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'desa' => ['nullable', 'string', 'max:100'],
            'kelompok_tani' => ['nullable', 'string', 'max:100'],
            'is_active' => ['boolean'],
            'can_verify_reports' => ['boolean'],
        ];

        if (! $this->authorizationSchemaReady()) {
            return $rules;
        }

        $scopeType = $request->input('rbac_scope.scope_type');
        $regionLevels = ['provinsi', 'kabupaten', 'kecamatan', 'desa'];

        $rules['rbac_role_ids'] = ['nullable', 'array', 'max:100'];
        $rules['rbac_role_ids.*'] = ['integer', Rule::exists('roles', 'id')->where('is_active', true)];

        $rules['rbac_scope'] = ['nullable', 'array'];
        $rules['rbac_scope.scope_type'] = ['nullable', Rule::in(['national', ...$regionLevels, 'work_unit'])];
        $rules['rbac_scope.include_descendants'] = ['nullable', 'boolean'];

        if (in_array($scopeType, $regionLevels, true)) {
            $rules['rbac_scope.region_id'] = [
                'required',
                'integer',
                Rule::exists('regions', 'id')->where(function ($query) use ($scopeType) {
                    $query->where('is_active', true)->where('level', $scopeType);
                }),
            ];
        } else {
            $rules['rbac_scope.region_id'] = ['nullable', 'integer'];
        }

        if ($scopeType === 'work_unit' && Schema::hasTable('work_units')) {
            $rules['rbac_scope.work_unit_id'] = [
                'required',
                'integer',
                Rule::exists('work_units', 'id')->where('is_active', true),
            ];
        } else {
            $rules['rbac_scope.work_unit_id'] = ['nullable', 'integer'];
        }

        if (Schema::hasTable('work_units')) {
            $rules['rbac_work_unit_ids'] = ['nullable', 'array', 'max:100'];
            $rules['rbac_work_unit_ids.*'] = ['integer', Rule::exists('work_units', 'id')->where('is_active', true)];
        }

        return $rules;
    }

    private function authorizationSchemaReady(): bool
    {
        return Schema::hasTable('roles') && Schema::hasTable('role_user');
    }

    private function validateVerifierAccess(array $data): void
    {
        if (
            ($data['can_verify_reports'] ?? false)
            && ($data['role'] !== User::ROLE_PETUGAS
                || ! in_array('reporting', $data['access_modules'] ?? [], true))
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'can_verify_reports' => 'Pemeriksa laporan harus memiliki akses modul Pelaporan POPT.',
            ]);
        }
    }

    private function syncRbacRoles(User $user, ?User $actor): void
    {
        if (! $this->authorizationSchemaReady()) {
            return;
        }

        $slugs = LegacyAccessMapper::roleSlugsFor($user);
        $roleIds = Role::query()->whereIn('slug', $slugs)->pluck('id', 'slug');

        $sync = [];
        foreach ($slugs as $slug) {
            $roleId = $roleIds[$slug] ?? null;
            if (! $roleId) {
                continue;
            }
            $sync[$roleId] = [
                'assigned_by' => $actor?->id,
                'assigned_at' => now(),
                'is_primary' => $slug === RoleCatalog::SUPER_ADMIN || $slug === $user->role,
                'notes' => self::RBAC_ROLE_NOTE_LEGACY,
            ];
        }

        // Dual-write: keep legacy fields authoritative for runtime until enforcement is enabled.
        $user->rbacRoles()->sync($sync);

        if ($sync !== []) {
            AuditLogger::log('authorization.role.synced', 'Sinkronisasi role RBAC untuk akun '.$user->name, $user, [], [
                'role_slugs' => $slugs,
                'source' => 'legacy_dual_write',
            ]);
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function syncRbacAssignments(User $user, ?User $actor, array $data): void
    {
        if (! $this->authorizationSchemaReady()) {
            return;
        }

        // Additive manual RBAC assignment; legacy fields remain authoritative until enforcement enabled.
        if (array_key_exists('rbac_role_ids', $data)) {
            $selectedRoleIds = collect($data['rbac_role_ids'] ?? [])
                ->map(fn (mixed $id): int => (int) $id)
                ->filter()
                ->unique()
                ->values()
                ->all();

            $legacySlugs = LegacyAccessMapper::roleSlugsFor($user);
            $legacyRoleIds = Role::query()->whereIn('slug', $legacySlugs)->pluck('id', 'slug')->all();
            $selectedActiveRoleIds = Role::query()
                ->whereIn('id', $selectedRoleIds)
                ->where('is_active', true)
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->all();

            $existing = $user->rbacRoles()->get()->keyBy(fn (Role $role): int => (int) $role->getKey());
            $previousRoleIds = $existing->keys()->map(fn (mixed $id): int => (int) $id)->values()->all();

            // Always retain legacy-derived roles so the UI cannot accidentally remove
            // access that is still driven by authoritative legacy columns.
            $sync = [];
            foreach ($legacyRoleIds as $slug => $roleId) {
                $roleId = (int) $roleId;
                $pivot = $existing->get($roleId)?->pivot;
                $sync[$roleId] = [
                    'assigned_by' => $pivot?->assigned_by ?? $actor?->id,
                    'assigned_at' => $pivot?->assigned_at ?? now(),
                    'is_primary' => $slug === RoleCatalog::SUPER_ADMIN || $slug === $user->role,
                    'notes' => self::RBAC_ROLE_NOTE_LEGACY,
                ];
            }

            foreach ($selectedActiveRoleIds as $roleId) {
                if (isset($sync[$roleId])) {
                    continue;
                }
                $pivot = $existing->get($roleId)?->pivot;
                $sync[$roleId] = [
                    'assigned_by' => $pivot?->assigned_by ?? $actor?->id,
                    'assigned_at' => $pivot?->assigned_at ?? now(),
                    'is_primary' => (bool) ($pivot?->is_primary ?? false),
                    'notes' => $pivot?->notes ?: self::RBAC_ROLE_NOTE_MANUAL,
                ];
            }

            $user->rbacRoles()->sync($sync);
            $newRoleIds = array_map('intval', array_keys($sync));
            AuditLogger::log('authorization.role.assigned', 'Penetapan role RBAC untuk akun '.$user->name, $user, [
                'role_ids' => $previousRoleIds,
            ], [
                'role_ids' => $newRoleIds,
                'legacy_role_ids' => array_map('intval', array_values($legacyRoleIds)),
                'manual_role_ids' => array_values(array_diff($newRoleIds, array_map('intval', array_values($legacyRoleIds)))),
            ]);
        }

        if (array_key_exists('rbac_scope', $data) && Schema::hasTable('user_scopes')) {
            $scope = is_array($data['rbac_scope']) ? $data['rbac_scope'] : [];
            $type = $scope['scope_type'] ?? null;
            $regionLevels = ['provinsi', 'kabupaten', 'kecamatan', 'desa'];

            if (is_string($type) && $type !== '') {
                $attributes = [
                    'user_id' => $user->id,
                    'scope_type' => $type,
                    'region_id' => in_array($type, $regionLevels, true) ? (int) ($scope['region_id'] ?? 0) : null,
                    'work_unit_id' => $type === 'work_unit' ? (int) ($scope['work_unit_id'] ?? 0) : null,
                ];
                $values = [
                    ...$attributes,
                    'include_descendants' => (bool) ($scope['include_descendants'] ?? true),
                    'is_primary' => false,
                    'is_active' => true,
                    'assigned_by' => $actor?->id,
                    'notes' => 'Assigned from user management UI (additive)',
                ];

                $existing = UserScope::query()->where($attributes)->first();
                $old = $existing === null
                    ? []
                    : ['scope_id' => $existing->id, 'is_active' => $existing->is_active, 'include_descendants' => $existing->include_descendants];

                if ($existing) {
                    $existing->update($values);
                } else {
                    UserScope::query()->create($values);
                }

                AuditLogger::log('authorization.scope.assigned', 'Penetapan scope RBAC untuk akun '.$user->name, $user, $old, $attributes);
            }
        }

        if (array_key_exists('rbac_work_unit_ids', $data) && Schema::hasTable('user_work_units') && Schema::hasTable('work_units')) {
            $ids = WorkUnit::query()
                ->whereIn('id', $data['rbac_work_unit_ids'] ?? [])
                ->where('is_active', true)
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->all();

            $existing = $user->workUnits()->get()->keyBy(fn (WorkUnit $workUnit): int => (int) $workUnit->getKey());
            $previousWorkUnitIds = $existing->keys()->map(fn (mixed $id): int => (int) $id)->values()->all();

            $sync = [];
            foreach ($ids as $id) {
                $pivot = $existing->get($id)?->pivot;
                $sync[$id] = [
                    'assignment_type' => $pivot?->assignment_type ?? 'additional',
                    'position_title' => $pivot?->position_title,
                    'is_active' => true,
                    'starts_at' => $pivot?->starts_at,
                    'ends_at' => $pivot?->ends_at,
                    'assigned_by' => $actor?->id ?? $pivot?->assigned_by,
                ];
            }

            $user->workUnits()->sync($sync);
            AuditLogger::log('authorization.work_unit.assigned', 'Penetapan unit kerja RBAC untuk akun '.$user->name, $user, [
                'work_unit_ids' => $previousWorkUnitIds,
            ], [
                'work_unit_ids' => array_map('intval', array_keys($sync)),
            ]);
        }
    }
}
