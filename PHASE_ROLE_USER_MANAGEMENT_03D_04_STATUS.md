# PHASE 3D/4 + STEPS 4/5 STATUS — Safe Permission Wiring, User Assignment UI & Stock-Rule Validation

**Date:** 2026-11-30  
**Approval:** User explicitly approved Phase 3D/4 continuation with safe execution.

## Safety posture (active)

- No destructive DB commands executed.
- No fake users/regions/assignments created.
- No runtime enforcement activated: `config/authorization.php` defaults remain `rbac_enabled=false, rbac_enforce=false, sbac_enabled=false, sbac_enforce=false, legacy_fallback=true`.
- `EnsurePermission` middleware remains no-op unless `rbac_enabled && rbac_enforce`.
- Legacy columns/behavior remain authoritative.
- Step 5 was read-only: no draft/request/stock/user/region/assignment was created; a zero-stock option was injected only in browser DOM to exercise the client-side hint.

## Implemented

1. **PesticideRequest policy made RBAC-aware with legacy fallback** (`app/Policies/PesticideRequestPolicy.php`)
   - Uses `AuthorizationService::can()` for request permissions (`view_own/view_scope/view_all/create/update/cancel`).
   - Preserves ownership and status rules.
   - Because AuthorizationService falls back to legacy checks, current behavior remains compatible.

2. **Verification route permission middleware added (safe no-op)** (`routes/web.php`)
   - Added `permission:verification.workflow.*` middleware to verification routes.
   - No effect until RBAC enforcement is enabled.

3. **Verification controller object-level check** (`app/Http/Controllers/VerificationController.php`)
   - `show()` now calls `$this->authorize('view', $pesticideRequest)`.
   - Index uses `PesticideRequest::visibleTo(...)` with authorization service flags; legacy behavior preserved when SBAC not enforced.

4. **Scope/query foundation** (`app/Models/PesticideRequest.php`)
   - Added `scopeVisibleTo()`; uses `ScopeService`.
   - **Critical safety:** when SBAC is enforced but requests use text location fields, it returns empty set for non-national scoped users rather than leaking data. This is intentionally restrictive until approved text->region mapping is implemented.

5. **Authorization service legacy mapping refined** (`app/Support/Authorization/AuthorizationService.php`)
   - Explicit mapping for `requests.pesticide_request.*` and `verification.workflow.*` to preserve legacy intent.

6. **Pelaporan RBAC/SBAC wiring** (`OptReportController`, `DpiReportController`, `OptAreaRecordingController`, `ReportVerificationController`)
   - OPT/DPI/Area query scoping uses `visibleTo()` plus RBAC permissions; verification checks permission + region scope.
   - Legacy ownership/verifier semantics are preserved whenever RBAC/SBAC enforcement is OFF.
   - `ScopeService` gained conservative region-ID helpers used by Pelaporan and Brigade assets.

7. **Stock-rule atomicity fix** (`PesticideRequestController`)
   - Submit/update stock validation now runs inside the persistence transaction, so insufficient stock never leaves a partial draft.
   - Verification still re-checks available stock immediately before preparation starts; reservation changes after approval block preparation.
   - `BrigadeAssistanceWorkflowTest` now seeds stock and covers both rules explicitly.

8. **Authorization service schema safety**
   - `tablesReady()` result is cached per service instance.
   - `isSuperAdmin()` and `effectiveRoleSlugs()` only probe RBAC tables when `rbac_enabled` is true; shared Inertia props no longer query authorization tables while flags are OFF.

9. **IDOR/parity coverage for enforced mode**
   - `AuthorizationPhase3DTest`: request scope fail-closed/mapped behavior.
   - `AuthorizationPhase3ETest`: OPT/DPI report scoping and cross-scope verification denial; OPT area cross-scope edit denial.
   - `AuthorizationPhase3FTest`: BAST, distribution, and brigade asset cross-scope access denial.
   - Test config is reset after each strict-mode test to avoid leaking flags into unrelated tests.

10. **Step 4 admin UI for role/scope/work-unit assignment**
   - `app/Http/Controllers/UserController.php` validates `rbac_role_ids`, `rbac_scope`, and `rbac_work_unit_ids`.
   - Legacy-derived role IDs are preserved: persisted roles are `legacy role IDs ∪ selected manual role IDs`; locked legacy roles cannot be removed from the UI.
   - Active roles/work units only; duplicate scope rows are reactivated instead of duplicated.
   - Before/after authorization snapshots are written to `audit_logs`.
   - `resources/js/components/forms/UserForm.tsx` gained an additive RBAC/SBAC section for role checkboxes, scope type, region, work-unit checkboxes, and additional-scope display.
   - `tests/Feature/AuthorizationStep4UserAssignmentTest.php`: 4 tests, 69 assertions.

11. **Step 5 manual browser validation of pesticide stock-rule UX**
   - Used headless Chrome/CDP against local `https://sim-bpt.test` because the preview webview kept timing out.
   - `/permohonan/buat`: stock column rendered; with all active pesticides at `0` stock the picker shows `Tidak ada produk sesuai sasaran` and no selectable zero-stock option. A browser-only DOM injection of `Amistar Top (stock 0)` exercised the zero-stock branch: stock cell `0,00 Liter` and hint `Stok habis, produk tidak dapat diajukan.` were displayed. No request/draft was created.
   - `/verifikasi/7`: detail table showed `Dimohon 1,00 L`, `Stok Tersedia 0,00 Liter`, approved `1,00 L`, and `Mulai Penyiapan`. Clicking preparation produced the server-side validation message `Stok Amistar Top tidak mencukupi untuk penyiapan barang.` and the request remained `disetujui`.
   - No browser console errors; no database mutation from the validation clicks.
   - Temporary build aliases and `public/hot` used only to work around the existing page-name casing mismatch were removed; the temporary Vite dev server was stopped.

## Verification

- `php artisan test --stop-on-failure` — PASS (323 tests, 321 passed, 2 skipped, 3,272 assertions)
- `php artisan authz:parity-report` — PASS (11 users, 11 matched, 0 missing RBAC, 0 mismatch)
- `php artisan test --filter=AuthorizationPhase3ATest` — PASS (6, 28)
- `php artisan test --filter=AuthorizationPhase3DTest` — PASS (5, 16)
- `php artisan test --filter=AuthorizationPhase3ETest` — PASS (3, 42)
- `php artisan test --filter=AuthorizationPhase3FTest` — PASS (2, 21)
- `php artisan test --filter=UserModuleAccessTest` — PASS (15, 109)
- `php artisan test --filter=BrigadeAssistanceWorkflowTest` — PASS (7, 127)
- `php artisan test --filter=OptAreaRecordingTest` — PASS (19, 194)
- `php artisan test --filter=AuthorizationStep4UserAssignmentTest` — PASS (4, 69)
- Step 5 headless-browser check — PASS (create-form stock labels/hint, verification stock display, failed-preparation validation message, no console errors, request still `disetujui`)
- `php -l` changed PHP files — PASS
- `npm run -s types:check` — PASS
- `npm run -s build` — PASS

## Not yet implemented (next safe steps)

- **Text->region mapping for PesticideRequest SBAC**: conservative exact-name mapping exists, but approved aliases/prefix handling and province-only policy are still required before enforcement rollout.
- **Runtime rollout approval**: all `rbac_*`/`sbac_*` flags remain OFF; enforcement must not be enabled until parity review and explicit approval.
- **Positive-stock browser recheck (optional)**: local active pesticide stock is all `0`, so the create-form positive-stock quantity hint (`Jumlah melebihi stok tersedia`) was covered by code/tests rather than a live browser selection. Re-check visually when a non-zero local fixture is available; no data was created for this run.
- **Backfill execution in approved env**: migrate, seed AuthorizationSeeder, dry-run backfill/reconcile, review, apply, parity report.
- **Web Push Phase 2**: separate approval still required.

## Commands for approved env (read-only first)

```bash
php artisan migrate
php artisan db:seed --class=AuthorizationSeeder
php artisan authz:backfill-user-access
php artisan authz:reconcile-user-regions
php artisan authz:parity-report
# after review:
php artisan authz:backfill-user-access --apply
```