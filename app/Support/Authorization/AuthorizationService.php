<?php

namespace App\Support\Authorization;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

final class AuthorizationService
{
    private ?bool $tablesReady = null;

    public function rbacEnabled(): bool
    {
        return (bool) config('authorization.rbac_enabled', false);
    }

    public function rbacEnforce(): bool
    {
        return (bool) config('authorization.rbac_enforce', false);
    }

    public function legacyFallback(): bool
    {
        return (bool) config('authorization.legacy_fallback', true);
    }

    public function tablesReady(): bool
    {
        if ($this->tablesReady !== null) {
            return $this->tablesReady;
        }

        return $this->tablesReady = Schema::hasTable('roles')
            && Schema::hasTable('permissions')
            && Schema::hasTable('role_user')
            && Schema::hasTable('permission_role');
    }

    public function can(User $user, string $permission): bool
    {
        return $this->hasPermission($user, $permission);
    }

    public function canAccessModule(User $user, string $module): bool
    {
        // Compatibility bridge for legacy module checks.
        $map = [
            'brigade' => 'requests.pesticide_request.view_scope',
            'reporting' => 'reports.opt.view_scope',
            'iso' => 'iso.management.view',
            'master_data' => 'master.regions.view',
        ];

        $permission = $map[$module] ?? null;
        if ($permission && $this->rbacEnabled() && $this->tablesReady()) {
            $allowed = $this->can($user, $permission);
            if ($allowed || ($this->rbacEnforce() && ! $this->legacyFallback())) {
                return $allowed;
            }
        }

        return $this->legacyFallback() ? $user->canAccessModule($module) : false;
    }

    public function hasPermission(User $user, string $permission): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($this->rbacEnabled() && $this->tablesReady()) {
            if ($this->isSuperAdmin($user)) {
                return true;
            }

            $hasRbac = $user->rbacRoles()
                ->where('roles.is_active', true)
                ->whereHas('permissions', function ($query) use ($permission) {
                    $query->where('slug', $permission)->where('is_active', true);
                })->exists();

            if ($hasRbac) {
                return true;
            }

            if ($this->rbacEnforce() && ! $this->legacyFallback()) {
                return false;
            }
        }

        if ($this->legacyFallback() || ! $this->rbacEnabled()) {
            return $this->legacyCan($user, $permission);
        }

        return false;
    }

    public function isSuperAdmin(User $user): bool
    {
        // RBAC tables are relevant only while the RBAC layer is enabled. This
        // also avoids schema introspection on deployments that have not run
        // the additive authorization migrations yet.
        if ($this->rbacEnabled() && $this->tablesReady()) {
            $has = $user->rbacRoles()
                ->where('slug', RoleCatalog::SUPER_ADMIN)
                ->where('is_active', true)
                ->exists();
            if ($has) {
                return true;
            }
        }

        // Legacy fallback for transition window.
        return $this->legacyFallback() && $user->isAdmin();
    }

    /** @return array<int, string> */
    public function effectiveRoleSlugs(User $user): array
    {
        $slugs = [];
        // Keep shared auth context on the legacy source until RBAC is enabled;
        // no schema probes or RBAC queries happen while the flag is OFF.
        if ($this->rbacEnabled() && $this->tablesReady()) {
            $slugs = $user->rbacRoles()->where('is_active', true)->pluck('slug')->all();
        }
        if ($slugs === [] && $this->legacyFallback()) {
            $slugs = LegacyAccessMapper::roleSlugsFor($user);
        }
        return array_values(array_unique($slugs));
    }

    private function legacyCan(User $user, string $permission): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (str_starts_with($permission, 'settings.profile.')) {
            return true;
        }

        if (str_starts_with($permission, 'reports.') && str_ends_with($permission, '.verify')) {
            return $user->canVerifyReports();
        }

        if (str_starts_with($permission, 'requests.pesticide_request.')) {
            $action = substr($permission, strlen('requests.pesticide_request.'));
            $canAccessBrigadeRequest = $user->isAdmin() || $user->canAccessModule('brigade') || $user->canAccessModule('reporting');

            return match ($action) {
                'view_all', 'view_scope' => $user->isAdmin(),
                'view_own', 'create', 'update', 'submit', 'cancel', 'print' => $canAccessBrigadeRequest,
                default => $canAccessBrigadeRequest,
            };
        }

        if (str_starts_with($permission, 'verification.workflow.')) {
            return $user->isAdmin() || $user->canVerifyReports();
        }

        $moduleMap = [
            'bast.' => 'brigade',
            'distributions.' => 'brigade',
            'assets.' => 'brigade',
            'reports.' => 'reporting',
            'iso.' => 'iso',
            'master.' => 'master_data',
        ];

        foreach ($moduleMap as $prefix => $module) {
            if (str_starts_with($permission, $prefix)) {
                if ($module === 'master_data') {
                    return $user->isAdmin();
                }

                return $user->canAccessModule($module) || ($module === 'reporting' && $user->canVerifyReports());
            }
        }

        return false;
    }
}
