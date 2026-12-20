# PHASE 3B PLAN/PROGRESS — Dual-Write, Guards, and Safe Wiring (Additive)

**Date:** 2026-11-28  
**Status:** IN PROGRESS (additive, non-breaking)  
**Approval basis:** “Setuju Phase 3A: YA dengan default” + “lanjut ke phase 3B”

## Guardrails

- No destructive DB commands.
- No fake users/regions/assignments.
- No runtime auth/permission/business behavior change while feature flags are OFF.
- Legacy columns remain authoritative during transition: `users.role`, `access_modules`, `can_verify_reports`.
- `config/authorization.php` defaults remain OFF/fallback ON.

## Implemented in this pass

1. **Authorization service hardened** (`app/Support/Authorization/AuthorizationService.php`)
   - Added `can()`, `rbacEnforce()`, `isSuperAdmin()`, `effectiveRoleSlugs()`.
   - RBAC path checks active role-permission assignments when enabled; super_admin bypass.
   - Legacy fallback preserved when RBAC disabled/not enforcing.

2. **Permission middleware scaffold** (`app/Http/Middleware/EnsurePermission.php`)
   - Alias registered as `permission` in `bootstrap/app.php`.
   - **Safety behavior:** if RBAC not enabled/enforced, middleware is no-op pass-through (no legacy behavior change).

3. **Gate hook** (`app/Providers/AppServiceProvider.php`)
   - `Gate::before` returns true for super admin; for dot-notation abilities, consults `AuthorizationService`.
   - Because flags default OFF, legacy fallback applies; no behavior change intended.

4. **Inertia auth context** (`app/Http/Middleware/HandleInertiaRequests.php`)
   - Shares additive fields: `auth.role_slugs`, `auth.is_super_admin`, `auth.authorization` flags.
   - Existing `auth.user/modules/iso_position` preserved.

5. **Dual-write on legacy user management** (`app/Http/Controllers/UserController.php`)
   - On create/update, after saving legacy fields, syncs `role_user` via `syncRbacRoles()` using `LegacyAccessMapper`.
   - Conservative mapping: no POPT/Penyuluh/Analis guessing.
   - Guarded by table existence check; safe before migrations.

6. **AuditLogger additive target fields** (`app/Support/AuditLogger.php`)
   - Fills `event`, `target_type`, `target_id` additively.

## Verification

- `php artisan test --filter=AuthorizationPhase3ATest` — PASS (6/28)
- `php artisan test --filter=ProfileUpdateTest` — PASS (5/20)
- `php artisan test --filter=UserModuleAccessTest` — PASS (15/109)
- `php -l` on changed PHP files — PASS
- `npm run -s types:check` — PASS

## Not yet done (next Phase 3B/3C steps)

1. **Do not enable enforcement yet.** Flags remain OFF.
2. Run additive migrations + `AuthorizationSeeder` in approved dev/staging env; then dry-run backfill/reconciliation commands.
3. Add parity report command/tests comparing legacy decisions vs RBAC decisions.
4. Wire `permission` middleware alongside legacy `role/module` on selected low-risk routes first (still no-op until enforce flag).
5. Implement SBAC scope resolver (`user_scopes`/region descendants) and `visibleTo` query helpers; keep disabled by flag.
6. Add dual-write for future role/scope admin UI (not built yet).
7. Add authorization audit events for role/scope assignment changes and sensitive denials (rate-limited).
8. Frontend: optional `can()` helper consuming `auth.authorization`/effective permissions; keep backend authoritative.

## Risk notes

- `Gate::before` now consults AuthorizationService for dot abilities; safe with current defaults but should be covered by tests before enabling `rbac_enforce`.
- `user_scopes` exact-duplicate prevention remains app-level due nullable unique constraints across SQLite/MySQL.
- Existing `EnsureRole/EnsureModuleAccess` still enforce legacy behavior; `EnsurePermission` is intentionally passive until flags are enabled.