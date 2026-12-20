# PHASE 3C STATUS — Safe Wiring, Parity, and SBAC Foundation

**Date:** 2026-11-28  
**Status:** Implemented (additive, flags OFF, legacy fallback ON)  
**Approval:** User approved Phase 2 and 3 execution.

## Implemented

- `app/Console/Commands/RbacParityReport.php`
  - `authz:parity-report` read-only command.
  - Compares legacy `role/access_modules/can_verify_reports` expected RBAC roles (via `LegacyAccessMapper`) against actual `role_user` assignments.
  - Outputs summary and optional JSON report. No DB writes.

- `app/Support/Authorization/RegionScopeResolver.php`
  - Resolves region descendant IDs with bounded traversal guard.
  - Read-only helper for future SBAC filtering.

- `app/Support/Authorization/ScopeService.php`
  - Reads `user_scopes` when present.
  - `effectiveRegionIds()` returns `['*']` for national scope.
  - `applyRegionScope()` only filters when `sbac_enabled` and `sbac_enforce` are true; otherwise no-op.
  - No runtime behavior change with current defaults.

- `app/Support/Authorization/AuthorizationService.php`
  - Added `canAccessModule()` compatibility bridge for future module->permission migration. Preserves legacy module checks when fallback is on.

## Existing Phase 3A/3B components (already in place)

- Additive migrations for roles extension, permissions, role_user, permission_role, user_scopes, user_work_units, audit_logs extension.
- Models/relations: Permission, UserScope, UserWorkUnit, Role members/permissions, User rbacRoles/scopes/workUnits.
- Authorization catalog/seed: PermissionCatalog, RoleCatalog, AuthorizationSeeder.
- Legacy mapping: conservative; no POPT/Penyuluh/Analis guessing.
- Backfill/reconcile commands: `authz:backfill-user-access` dry-run default, `authz:reconcile-user-regions` read-only.
- EnsurePermission middleware registered but no-op unless `rbac_enabled && rbac_enforce`.
- Gate::before for dot abilities/super admin.
- UserController dual-writes role_user on create/update.
- Inertia shares additive auth authorization context.

## Verification

- `php artisan test --filter=AuthorizationPhase3ATest` — PASS (6, 28)
- `php artisan test --filter=ProfileUpdateTest` — PASS (5, 20)
- `php artisan test --filter=UserModuleAccessTest` — PASS (15, 109)
- `php -l` on new/changed PHP files — PASS
- `npm run -s types:check` — PASS
- `npm run -s build` — PASS (after Phase 3B)

## Still required before runtime enforcement

1. Run additive migrations in approved dev/staging DB (no destructive commands).
2. Run `php artisan db:seed --class=AuthorizationSeeder`.
3. Run `php artisan authz:backfill-user-access` (dry-run), review, then `--apply`.
4. Run `php artisan authz:reconcile-user-regions` and review unmatched/ambiguous.
5. Run `php artisan authz:parity-report` and resolve mismatches.
6. Add permission middleware alongside legacy route middleware gradually; keep flags OFF until parity passes.
7. Wire SBAC `ScopeService::applyRegionScope()` into scoped module queries/controllers behind `sbac_enforce`.
8. Add role/scope management UI and authorization audit events.
9. Regression tests for all scoped modules and IDOR/object-level access.

## Operational commands (safe)

```bash
php artisan authz:backfill-user-access            # dry-run
php artisan authz:backfill-user-access --apply    # after review
php artisan authz:reconcile-user-regions          # read-only
php artisan authz:parity-report                   # read-only
```
