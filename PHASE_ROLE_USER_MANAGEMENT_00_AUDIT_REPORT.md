# PHASE 0 AUDIT REPORT — Role Management, User Management, Organizational & Regional Access Control, ISO Personnel, Audit Trail

**Project:** SIM-BPT  
**Workspace:** `E:\WEBApp\sim-bpt`  
**Date:** 2026-11-27  
**Mode:** Read-only audit (no code, migration, DB, dependency, config, or deployment changes)  
**Scope:** Authentication/authorization, users/roles/permissions, regions/organization, ISO personnel, audit trail, module touchpoints, implementation readiness for Phase 1+.

## 1. Executive Summary

SIM-BPT currently uses a **simple two-role model** (`admin`, `petugas`) stored as `users.role` string, plus **module access flags** (`users.access_modules` JSON) and a **single special permission flag** (`users.can_verify_reports`). There is **no RBAC permission table**, no role-permission pivot, no scope model, no user-region assignment table, and no organizational assignment beyond free-text user location fields (`kabupaten/kecamatan/desa/kelompok_tani`) and ISO personnel position records.

**Current access control is fragmented but functional for the existing app shape:**
- Route/middleware gates: `role:admin`, `module:*`, `iso.position:*`, `auth`, `active`, `password.changed`.
- Object-level checks: a few Policies (`BastDocumentPolicy`, `DistributionPolicy`, `PesticideRequestPolicy`) and `IsoAuthorization` for ISO file/download/print access.
- Controller-level checks: many `abort_unless`, `isAdmin()`, `canAccessModule()`, owner checks, and ad hoc query scoping.

**Major readiness gap for the requested initiative:** the target state (RBAC + Scope-Based Access Control + Organizational/Regional assignment + POPT scope + ISO mapping + auditable permission changes) is **not representable** by current schema. Implementing it safely requires an additive schema design, data migration/backfill strategy, dual-read/compatibility period, and careful authorization refactor. Existing `roles` table is minimal and not the authority for user authorization; `Role` model relates by slug string, not foreign key.

**No destructive DB action was performed. No migration/code changes were made.**

## 2. Audit Method & Evidence

Read-only inspection covered:

- **Auth/authorization:** `app/Models/User.php`, `app/Models/Role.php`, `config/auth.php`, `config/fortify.php`, `bootstrap/app.php`, `app/Providers/*.php`, `app/Http/Middleware/*.php`, `app/Policies/*.php`, `app/Support/IsoAuthorization.php`.
- **Routes:** `routes/web.php`, `routes/settings.php`.
- **User/settings controllers:** `app/Http/Controllers/UserController.php`, `app/Http/Controllers/Settings/ProfileController.php`, `app/Http/Controllers/Settings/SecurityController.php`, `app/Http/Controllers/RegionController.php`, `app/Http/Controllers/AuditController.php`, `app/Http/Controllers/MasterData/*`, `app/Http/Controllers/IsoPersonnelController.php`.
- **Models/migrations/seeders:** `app/Models/*.php`, all `database/migrations/*.php` names and key migration contents, `database/seeders/DatabaseSeeder.php`, `RegionSeeder.php`.
- **Support/services:** `app/Support/AuditLogger.php`, `app/Support/MasterData/MasterResource.php`, `app/Support/MasterData/MasterLinks.php`, `app/Support/MasterData/MasterIntegration.php`, `app/Support/RegionHierarchy.php`.
- **Frontend patterns:** `resources/js/config/navigation.ts`, `resources/js/config/route-map.ts`, `resources/js/components/app-sidebar.tsx`, `resources/js/layouts/settings/layout.tsx`, `resources/js/hooks/use-permission.ts`, `resources/js/types/auth.ts`, `resources/js/types/sim.ts`, `resources/js/pages/UserManagement/Users/*`, `resources/js/components/forms/UserForm.tsx`, settings pages.
- **Pattern scans:** role/permission/module/iso.position/gate/can/authorize/scope/region patterns in PHP/TS/TSX/routes.

## 3. Existing Architecture Summary

### 3.1 Authentication

| Area | Current State | Evidence |
|---|---|---|
| Auth guard/provider | Laravel session guard `web`, Eloquent provider `App\Models\User` | `config/auth.php` |
| Auth stack | Fortify features: registration, password reset, two-factor with confirm+passwordConfirm; email verification disabled | `config/fortify.php` |
| User model | Implements `PasskeyUser`, uses `Notifiable`, `PasskeyAuthenticatable`, `TwoFactorAuthenticatable`; no `MustVerifyEmail` | `app/Models/User.php` |
| Active-user enforcement | `EnsureUserIsActive` logs out inactive session users and redirects to login | `app/Http/Middleware/EnsureUserIsActive.php`, registered in `bootstrap/app.php` |
| Password change enforcement | `EnsurePasswordChanged` forces default password change in production only when `must_change_password` | `app/Http/Middleware/EnsurePasswordChanged.php` |
| Session invalidation | `User::invalidateSessions()` deletes DB sessions and clears remember token on sensitive account changes | `app/Models/User.php` |

### 3.2 Authorization Model (Current)

| Mechanism | Current State | Evidence |
|---|---|---|
| Roles | Two string roles: `admin`, `petugas` on `users.role`; constants in `User` model | `User::ROLE_ADMIN/ROLE_PETUGAS`, migration `2026_11_04_000000_add_sim_bpt_fields_to_users_table.php` |
| Role table | `roles` table exists (`name, slug unique, description`) but not FK-linked to users; `Role::users()` uses `hasMany(User::class,'role','slug')` | migration `2026_11_04_000001_create_sim_bpt_tables.php`, `app/Models/Role.php`, `DatabaseSeeder` seeds admin/petugas roles |
| Module access | `users.access_modules` JSON array; allowed values in code: `iso`, `brigade`, `reporting`; `master_data` explicitly excluded/stripped | `User::ACCESS_MODULES`, `User::accessModules()` accessor, `canAccessModule()` |
| Special permission flag | `users.can_verify_reports` boolean, petugas+reporting only by validation | `User`, `UserController`, `MasterResource` |
| Admin bypass | `isAdmin()` grants broad access; module middleware bypasses admin; `master_data` is role-gated/admin-only by convention | `EnsureModuleAccess`, `User::canAccessModule`, routes |
| Route middleware | `role`, `module`, `iso.position` aliases registered; global web middleware includes security headers, appearance, HandleInertiaRequests, active/password checks | `bootstrap/app.php` |
| Policies | Only 3 policies exist: `PesticideRequestPolicy`, `DistributionPolicy`, `BastDocumentPolicy`; no AuthServiceProvider registration found | `app/Policies/*`, `app/Providers/*` |
| Gates/permissions | No `Gate::define`, no Spatie/Bouncer, no permission tables/migrations found | grep scan, composer.json |
| ISO authorization | Position-based and object-related checks in `IsoAuthorization`; middleware `EnsureIsoPersonnelPosition` enforces active ISO personnel position | `app/Support/IsoAuthorization.php`, `EnsureIsoPersonnelPosition` |
| Frontend authz | `use-permission` hook checks role/module/canVerifyReports/isoPosition; sidebar filters by module/admin; **UI only, not security boundary** | `resources/js/hooks/use-permission.ts`, `app-sidebar.tsx`, `HandleInertiaRequests` |

### 3.3 Data/Domain Structures Relevant to Target

| Domain | Current State | Evidence |
|---|---|---|
| Users | Single `users` table with identity, role string, location text fields, access_modules JSON, active flag, must_change_password, can_verify_reports, 2FA/passkey fields | users migrations, `User` model |
| Regions | Hierarchical `regions` table: `parent_id`, `level` (provinsi/kabupaten/kecamatan/desa), `code` unique nullable, `name`, `is_active`; seeded Kalsel province/regencies | `regions` migration, `Region` model, `RegionSeeder` |
| Work units | `work_units` table exists (code/name/short_name/parent_id/description/is_active) with `WorkUnit` model; exposed in Master Data API/resource registry | work/measurement unit migration, `WorkUnit`, `MasterResource` |
| ISO personnel | `iso_personnel` table/model maps optional `user_id` to one ISO personnel record with `position`, active flag, responsibilities, education, etc. | `IsoPersonnel` model, `IsoPersonnelController`, migrations |
| Audit logs | `audit_logs` table stores user_id, action, model_type/model_id morph, description, old/new JSON, IP; `AuditLogger` writes; `AuditController` reads with filters/pagination | `AuditLog`, `AuditLogger`, `AuditController`, initial migration |
| Settings | Settings routes/pages are profile/general/appearance/notifications/security/system; no system settings DB table identified beyond user prefs/local storage patterns | `routes/settings.php`, settings pages |

## 4. Existing Table/Column Inventory (Relevant)

### 4.1 Identity & Access Tables

| Table | Key Columns / Notes | Source |
|---|---|---|
| `users` | `id,name,email,email_verified_at,password,remember_token,timestamps`; +`role,nip,phone,kabupaten,kecamatan,desa,kelompok_tani,is_active,must_change_password`; +2FA columns; +`access_modules` JSON nullable; +`can_verify_reports` bool default false | create users + SIM fields + 2FA + access_modules + report verifier migrations |
| `roles` | `id,name,slug unique,description,timestamps`. Seeded `admin`, `petugas`. No FK from users. | `create_sim_bpt_tables`, `DatabaseSeeder`, `Role` model |
| `sessions` | standard Laravel sessions table, `user_id` nullable indexed | create users migration |
| `password_reset_tokens` | email/token/created_at | create users migration |
| `passkeys` | passkey support table | passkeys migration |
| `audit_logs` | `user_id FK nullable`, `action`, `model_type`, `model_id`, `description`, `old_values JSON`, `new_values JSON`, `ip_address`, timestamps | create sim tables migration |
| `app_notifications` | per-user notifications | create sim tables migration |

### 4.2 Organization / Region / ISO Tables

| Table | Key Columns / Notes | Source |
|---|---|---|
| `regions` | `parent_id FK regions restrict`, `level index`, `code unique nullable`, `name`, `is_active`, unique `(parent_id,level,name)`, index `(level,name)` | create regions migration |
| `work_units` | `code unique`, `name unique`, `short_name`, `parent_id FK work_units restrict`, `description`, `is_active` | work/measurement units migration |
| `iso_personnel` | includes `user_id` nullable, identity fields, `position`, `responsibilities`, `is_active`, joined_on etc. (from model/controller usage; migration files present in ISO personnel migration) | ISO personnel migrations, `IsoPersonnel` model/controller |

### 4.3 Tables With Regional/User Ownership Signals

| Table/Area | Signal | Risk/Note |
|---|---|---|
| `users` | text `kabupaten/kecamatan/desa/kelompok_tani` | free-text legacy; not FK to `regions`; normalization helper exists but historical rows may diverge |
| `pesticide_requests` | has `user_id`, location/commodity/opt fields; approval flow; policy checks owner/admin | regional scoping currently implicit by owner, not by assigned work area |
| `distributions` | linked to request/user through relations; distribution policy allows admin or request owner | no explicit regional scope field observed in audit sample |
| `brigade_assets` | has `kabupaten_id/kecamatan_id/desa_id` added later | region IDs exist for assets; useful for future scope checks |
| `opt_attack_reports`, `dpi_reports`, `opt_area_records` | reporting modules have regional/location concepts in domain (not fully audited field-by-field) | needs deep module audit before scope enforcement |
| `audit_logs` | captures actor and model target; no permission/scope dimension | adequate for basic audit, insufficient for full authorization decision trail |

## 5. Current Roles / Permissions / Access Patterns

### 5.1 Role Model

- **Admin (`admin`)**: full access by convention; bypasses module middleware; can access all module groups in sidebar; Master Data is admin-only.
- **Petugas (`petugas`)**: access determined by `access_modules` JSON; may have `can_verify_reports` if reporting module granted.

### 5.2 Module Access Matrix (Current)

| Module Key | Meaning in Code/UI | Gate |
|---|---|---|
| `iso` | ISO 17025 / Laboratory + ISO Management menus | `module:iso`, `iso.position` for many ISO actions |
| `brigade` | Brigade services/requests/assets/recap, some shared reporting docs | `module:brigade` |
| `reporting` | OPT/DPI/activity documentation/reporting menus | `module:reporting` |
| `master_data` | Master Data menus/API; **admin-only by design**; stripped from user access_modules | `role:admin`/admin checks, `MasterResource` rules, `User::canAccessModule` returns false |

### 5.3 Authorization Touchpoints

| Layer | Pattern | Assessment |
|---|---|---|
| Routes | Middleware groups `role:admin`, `module:*`, `iso.position:*` | Good coarse gate; not sufficient for fine-grained RBAC/scope |
| Middleware | `EnsureRole`, `EnsureModuleAccess`, `EnsureIsoPersonnelPosition`, active/password | Clear and simple; `EnsureRole` returns 403 message generic; no scope awareness |
| Policies | 3 policies only | Major gap for target RBAC object policies |
| Controllers | Frequent inline checks (`isAdmin`, owner checks, module checks) | Works now, but high refactor cost/risk for central permission system |
| Frontend | menu filtering and action visibility by role/module/iso position | Must remain secondary to backend after RBAC rollout |
| Master Data API | `MasterDataRequest::authorize()` requires admin | Correct for current master-data policy; will need redesign if delegated admin roles introduced |

### 5.4 Inconsistencies / Gaps

1. **Dual role representation:** `roles` table exists, but authorization uses `users.role` string. `Role` model is not authoritative.
2. **No permissions table/pivot:** cannot represent granular permission catalog or role-permission mapping.
3. **No user-role pivot:** cannot support multi-role users without schema redesign.
4. **Module access is coarse:** JSON array with 3 business modules + special admin-only master data rule.
5. **Special flag permission:** `can_verify_reports` is a one-off column; pattern will sprawl if more permissions added.
6. **Regional assignment is text-based:** user has kabupaten/kecamatan/desa strings; no FK to regions, no scope type, no multi-region assignment.
7. **No organizational assignment model:** work units exist but users are not assigned to work units.
8. **ISO personnel separate from user role system:** `iso_personnel.position` controls ISO actions; not integrated into general RBAC.
9. **Policy coverage is minimal:** most modules rely on route/middleware/controller checks.
10. **Audit log lacks actor role/scope snapshot and decision metadata:** logs actions, but not “permission denied/allowed because…” or before/after role-scope snapshots in a standard shape.
11. **Frontend types hardcode role union `'admin' | 'petugas'`** in `resources/js/types/auth.ts` and `sim.ts` SimpleUser.

## 6. Existing UI / Route Inventory (Relevant)

### 6.1 User Management

| Route/UI | Current Behavior | Access |
|---|---|---|
| `/pengguna` index/create/edit/store/update/delete | Legacy/admin user management pages using `UserController` + `resources/js/pages/master/users/*` wrappers to `UserManagement/Users/*` | `role:admin` |
| `/master-data/users` | Master Data resource page/API surface for users registry | `role:admin`, Master Data API admin-only |
| User form fields | name,email,password,role,access_modules,nip,phone,kabupaten/kecamatan/desa/kelompok_tani,is_active,can_verify_reports | no region IDs, no org assignment, no scope, no role assignment table |

### 6.2 Regional / Master Data

| Route/UI | Current Behavior | Access |
|---|---|---|
| `/wilayah` | Region CRUD/import/export with hierarchy validation | admin/master-data area |
| `/master-data/regions` and API | MasterResource-based region management | admin |
| `/master-data/work-units` | WorkUnit exposed through MasterResource/API | admin |

### 6.3 ISO Personnel

| Route/UI | Current Behavior | Access |
|---|---|---|
| `/iso-17025/personil` and related routes | ISO personnel CRUD + trainings; links personnel to user account and ISO position | admin in ISO management routes |
| `iso.position` middleware | gates ISO actions by active ISO personnel position; admin bypass | ISO routes |

### 6.4 Settings & Audit

| Route/UI | Current Behavior | Access |
|---|---|---|
| `/settings/*` | profile/general/appearance/notifications/security/system | authenticated |
| `/log-aktivitas` | audit log index with filters/pagination | admin |

## 7. Conflict / Risk Findings

### Critical

1. **Schema mismatch with target RBAC/SBAC model.** Current `users.role` string + `access_modules` JSON + `can_verify_reports` cannot safely represent granular permissions, multi-role, scopes, regional assignments, or delegation.  
   *Impact:* High - core domain redesign.
2. **Authorization logic is distributed.** Checks exist in routes, middleware, policies, controllers, support classes, and frontend.  
   *Impact:* High - regression risk when introducing central permission checks.
3. **No scope-aware data filtering.** Most queries are role/module/owner based; regional scope is not a first-class authorization filter.  
   *Impact:* High - data leakage risk if scope rules are partially implemented.

### High

4. **`roles` table is legacy/simple and not authoritative.** It may conflict with new Role model/table design or cause duplicate concepts.  
   *Impact:* High - migration/backfill complexity.
5. **User identity uses text regions, while `regions` table uses normalized IDs/hierarchy.**  
   *Impact:* High - backfill ambiguity, dirty legacy data, scope assignment confidence issues.
6. **`master_data` access rule is intentionally admin-only and hard-coded in several places.**  
   *Impact:* High - future delegated “Pengelola Master Data” role requires careful policy refactor.
7. **Audit trail insufficient for permission governance.** Current logs capture old/new values but not standardized actor role snapshot, scope snapshot, permission decision, or sensitive action taxonomy.  
   *Impact:* High - compliance/auditability gap.

### Medium

8. **Frontend role/type coupling.** `User.role` typed as `'admin'|'petugas'`; UI conditionals assume admin/petugas.  
   *Impact:* Medium - broad TS/UI updates needed.
9. **Master Data user API currently admin-only.** Any new role management endpoints must avoid accidental privilege expansion.  
   *Impact:* Medium.
10. **WorkUnit exists but unused for access control.** Needs decision: organizational unit vs work area vs both.  
   *Impact:* Medium - data model ambiguity.
11. **ISO personnel position model is parallel authorization system.** Need mapping strategy: ISO positions as roles, role attributes, or permission bundles.  
   *Impact:* Medium/High depending on chosen design.

### Low / Observational

12. **Policies are auto-discoverable by Laravel conventions, but explicit registration is absent.** Current policy coverage is small; not an immediate bug, but governance should be explicit in future.
13. **`DatabaseSeeder` seeds roles/users/demo data behavior; production safety depends on deployment discipline.** Audit only; no change made.

## 8. Migration / Data Risks

| Risk | Description | Mitigation Direction |
|---|---|---|
| Destructive migration risk | Replacing `users.role`/`access_modules` directly would break auth, routes, UI, and queries | Additive migrations only; dual-write/dual-read; remove legacy columns only after stabilization |
| Role duplication/conflict | Existing `roles` table rows (`admin`,`petugas`) may conflict with new role catalog | Define canonical role source; map legacy slug to new role records; keep slugs stable |
| User-role backfill risk | Existing users have single role string; multi-role target requires pivot and default assignment | Backfill pivot from `users.role`; preserve admin/petugas semantics |
| Permission backfill risk | `access_modules` and `can_verify_reports` must map to permissions without losing access | Create explicit mapping matrix and idempotent backfill seeder/command |
| Regional text dirty data | `users.kabupaten/kecamatan/desa` are free text; may not match `regions` | Build reconciliation report first; no fake region creation; require mapping/exception queue |
| Scope explosion | Row-per-user-per-desa for broad scopes can grow quickly | Use scope level + region reference model; support kabupaten/kecamatan/desa/national scopes efficiently |
| Audit log volume/perf | Permission checks and audit events can grow rapidly | Log sensitive mutations and denied critical actions selectively; index by user/action/model/created_at |
| ISO personnel mapping | Existing `iso_personnel.position` may not map 1:1 to requested roles | Create mapping table/config and preserve existing position workflow until migrated |
| Session/authorization cache staleness | Role/scope changes must take effect safely | Invalidate sessions/permissions cache on sensitive changes; define propagation rule |

## 9. Recommended Target Architecture (For Approval Before Phase 1)

### 9.1 Core Principles

- **Additive first:** introduce new tables/models/services without dropping legacy columns until compatibility window closes.
- **Backend authoritative:** frontend hides/shows only; backend policies/gates/middleware enforce.
- **RBAC + SBAC separation:** RBAC answers “can do action”; SBAC answers “on which organizational/regional records”.
- **Auditable by design:** all role/permission/scope/user-assignment mutations produce audit events with before/after snapshots.
- **No fake data:** regional assignments must map to real `regions`; unresolved mappings go to reconciliation report.

### 9.2 Recommended Data Model

| Entity | Recommendation | Notes |
|---|---|---|
| `roles` | Reuse/extend existing table carefully as canonical roles catalog | Add columns additively if needed: `label`, `is_system`, `guard_name`/`scope_type` metadata only if justified; preserve `admin`,`petugas` slugs |
| `permissions` | New table for granular permission catalog (`slug`, `name`, `module`, `description`, `is_active`) | Use stable slugs, e.g. `users.view`, `requests.approve`, `master.regions.manage` |
| `role_user` | New pivot (`user_id`,`role_id`, timestamps, optional assigned_by) | Supports multi-role future; backfill from `users.role` |
| `permission_role` | New pivot | Role-permission mapping |
| `permission_user` | Optional pivot for rare direct overrides | Prefer role mapping; only if needed |
| `user_scopes` / `user_regional_assignments` | New table for SBAC assignments | Suggested fields: `user_id`, `scope_type` (`national`,`provinsi`,`kabupaten`,`kecamatan`,`desa`), `region_id` nullable for national, `is_primary`, `assigned_by`, timestamps; unique guard to prevent duplicates |
| `user_organization_assignments` | New table or columns depending design | If work unit assignment needed: `user_id`, `work_unit_id`, `position_title`, `is_primary`; keep ISO personnel separate |
| `iso_personnel` | Keep as ISO domain record; add explicit mapping to roles/permissions | Do not replace ISO workflow table; link to user and position remains |
| `audit_logs` | Extend additively or add `authorization_audit_logs` | Minimum: action taxonomy for role/scope changes, actor snapshot, target snapshot, reason/context metadata |

### 9.3 Role Catalog (Target Proposal)

| Role | Intended Scope | Notes |
|---|---|---|
| Super Admin | national/system | maps from current `admin`; full system access, but still auditable |
| Admin | national or assigned org | administrative operations; narrower than super admin if approved |
| Verifikator | regional/org as assigned | verify/approve workflows as permitted |
| Pengelola Master Data | usually national/limited | can manage approved master data domains; must replace hard-coded admin-only master_data rule carefully |
| Petugas Brigade | regional scope | maps from brigade module users |
| Analis | lab/ISO scope | maps from ISO analyst position/personnel |
| POPT | regional scope (kabupaten/kecamatan/desa) | requested role; needs scope-aware data filtering |
| Penyuluh | regional scope | requested role; module/record visibility to be defined |

*Note:* exact permission bundles must be approved before implementation.

### 9.4 Scope Rules (Target Proposal)

- **Super Admin:** global.
- **Admin/Pengelola Master Data:** configurable; default national unless business decides otherwise.
- **POPT/Penyuluh/Petugas Brigade:** assigned regional nodes; effective scope includes descendants (e.g., kabupaten assignment covers kecamatan/desa under it) unless explicitly restricted.
- **Analis:** organizational/lab assignment plus ISO personnel position; not automatically regional POPT scope.
- **Verifikator:** assigned by workflow domain and region/org scope.

### 9.5 Authorization Service Design

- Centralize permission checks in `Policy`/`Gate` + dedicated `AccessControl`/`PermissionService`.
- Add scope filter helpers/traits for query scoping (`scopeVisibleTo`, `scopeByRegionalAssignment`).
- Keep middleware for coarse gates; move fine decisions to policies/services.
- Introduce permission slug constants/enum-like catalog in code for maintainability.
- Cache resolved permissions/scopes per user; invalidate on assignment change.

## 10. Impacted Modules / Files (Expected)

### 10.1 Backend - High Impact

- `app/Models/User.php` - roles/permissions/scopes relations, helpers, legacy compatibility.
- `app/Models/Role.php` - evolve into canonical role model or replace carefully.
- `app/Http/Middleware/*` - role/module/scope middleware adaptation.
- `app/Policies/*` and new policies for users/regions/master data/requests/reports/ISO.
- `app/Providers/*` - Gate/policy registration or authorization service provider.
- `app/Http/Controllers/UserController.php` and Master Data user API/controllers/requests - role/scope assignment UI/API.
- `app/Support/MasterData/MasterResource.php` - user fields/rules/snapshot/blockers for new assignments.
- `app/Support/AuditLogger.php` / audit model/controller - richer authorization audit events.
- `routes/web.php`, `routes/settings.php` - new management routes, permission middleware.

### 10.2 Backend - Module Touchpoints for SBAC/RBAC

- **Permohonan:** `PesticideRequestController`, `VerificationController`, `PesticideRequestPolicy`, request models/queries.
- **Pelaporan OPT/DPI/Period/Area:** `OptReportController`, `DpiReportController`, `OptAreaRecordingController`, `PeriodReportingController`, report verification controllers/models.
- **Brigade/BAST/Distribusi:** `BastController`, `DistributionController`, `AssistanceController`, `BrigadeAssetController`, `BrigadeReportController`.
- **Pengadaan/Stok:** `ProcurementController`, `StockController`, `StockRequestController`, `StockService/StockLedger` read paths as needed.
- **ISO:** `IsoPersonnelController`, ISO request/record/document/audit controllers, `IsoAuthorization`, `EnsureIsoPersonnelPosition`.
- **Master Data & Wilayah:** `RegionController`, `MasterData/*`, `WorkUnit` resource.

### 10.3 Frontend - High Impact

- `resources/js/types/auth.ts`, `resources/js/types/sim.ts` - role/permission/scope types.
- `resources/js/hooks/use-permission.ts` - permission/role/scope-aware checks.
- `resources/js/config/navigation.ts`, `app-sidebar.tsx`, `route-map.ts` - permission-driven nav.
- `resources/js/pages/UserManagement/Users/*`, `components/forms/UserForm.tsx` - role assignment, regional/org scope UI.
- `resources/js/pages/master-data/*`, region/user master pages - new assignment/reference UI.
- `resources/js/pages/settings/*` - possible access/audit/admin settings sections.
- `resources/js/lib/i18n-store.ts` and locale wiring - new labels/ID-EN coverage.

### 10.4 Database/Migrations (Future, approval required)

- New additive tables: permissions, pivots, scope assignments, possibly org assignments/audit extensions.
- Data backfill migrations/commands/seeds (idempotent, non-destructive).
- Indexes for authorization lookup and scoped queries.
- **No destructive drop/rename of legacy columns in initial phases.**

## 11. Recommended Implementation Plan (Phased)

### Phase 0 — Audit (Current)
- Read-only audit and report. **Complete with this report.**

### Phase 1 — Design & Approval (No destructive DB change)
- Approve role catalog, permission catalog, scope matrix, ISO mapping, and data ownership rules.
- Produce ERD/schema proposal and backfill mapping spec.
- Identify exact permission slugs per module/action.

### Phase 2 — Additive Schema & Models
- Add roles/permissions/pivots/scope tables additively.
- Add Eloquent models/relations/factories/seeders for new tables.
- Keep legacy `users.role`, `access_modules`, `can_verify_reports` active.

### Phase 3 — Backfill & Compatibility
- Backfill roles from existing `users.role`.
- Map `access_modules` + `can_verify_reports` to permissions/roles.
- Build reconciliation report for user text regions -> `regions` IDs.
- Implement dual-read/dual-write compatibility layer.

### Phase 4 — Authorization Service & Backend Enforcement
- Introduce central Gates/Policies/Permission service.
- Refactor middleware for coarse checks; policies for object/action checks.
- Add scope query filters in critical modules first (permohonan, pelaporan, brigade, verifikasi).

### Phase 5 — Admin UI / User Management
- Role management UI, user role assignment, regional/org scope assignment.
- Audit trail UI for permission/assignment changes.
- Master data integration for regions/work units/roles.

### Phase 6 — Module Rollout & Regression Hardening
- Module-by-module enforcement and tests.
- Remove legacy authorization paths only after parity verified.
- Final cleanup/migration deprecation plan (separate approval).

## 12. Rollback / Safety Plan

1. **Additive-only schema:** new tables/columns can be ignored/rolled back by code path without dropping legacy data.
2. **Dual-read/dual-write period:** legacy `role/access_modules/can_verify_reports` remain source-compatible until new system verified.
3. **Feature flags/config toggles:** gate new authorization engine by config/permission flag for staged rollout.
4. **Idempotent backfill scripts:** rerunnable; no fake records; produce reconciliation output.
5. **Audit all permission changes:** before/after snapshots for role/scope assignments.
6. **No destructive migration in early phases:** no column/table drops, no `migrate:fresh`, no `db:wipe`, no truncate.
7. **Module rollout order:** start with admin/user management and read-only visibility, then sensitive workflow modules.
8. **Session invalidation strategy:** revoke sessions/tokens on privilege escalation/removal events as appropriate.
9. **Backup before migration phases:** operational backup/restore checkpoint before any approved schema change phase.

## 13. Open Questions / Approval Needed

1. **Role catalog finalization:** confirm exact roles, labels, descriptions, and whether `Admin` and `Super Admin` are both required.
2. **Permission granularity:** action-level per module (view/create/update/delete/verify/export/import/assign) needs business-approved matrix.
3. **POPT/Penyuluh scope model:** can users have multiple regions? does kabupaten scope imply all child kecamatan/desa? can exceptions exist?
4. **Organizational assignment:** should `work_units` be the assignment source, or is a separate organization structure needed?
5. **ISO mapping:** are ISO positions roles, permissions, or attributes attached to user assignments?
6. **Master Data delegation:** which roles can manage which master data domains? currently admin-only by design.
7. **Legacy user region backfill:** how to resolve ambiguous text-only kabupaten/kecamatan/desa values against `regions`?
8. **Audit retention/detail:** what events must be stored (all permission checks vs sensitive mutations only)?
9. **Phase 2+ approval:** schema/migration/dependency/config changes require explicit approval before execution.

## 14. Audit Conclusion

**Phase 0 status:** COMPLETE (read-only).  
**Implementation status:** NOT STARTED - awaiting approval.

The codebase has a usable baseline (auth, simple roles, module middleware, ISO personnel, regions, audit logs), but the requested RBAC+SBAC+organizational/regional assignment initiative requires a **careful additive redesign**. The highest risks are schema mismatch, distributed authorization logic, and regional text-to-ID backfill ambiguity. The safest path is phased additive rollout with dual compatibility, explicit permission catalog, scope-aware policies, and strong audit logging.

**Recommended next step:** approve Phase 1 design artifacts (role/permission matrix, scope model, ERD, backfill mapping rules) before any schema or code changes.