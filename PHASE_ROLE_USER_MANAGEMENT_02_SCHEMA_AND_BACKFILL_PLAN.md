# PHASE 2 PLAN — Additive Schema, Backfill, and Compatibility Strategy

**Project:** SIM-BPT  
**Workspace:** `E:\WEBApp\sim-bpt`  
**Date:** 2026-11-27  
**Mode:** Planning/design only — **NO code, migration, DB, dependency, config, or deployment changes made**  
**Prerequisites:**  
- `PHASE_ROLE_USER_MANAGEMENT_00_AUDIT_REPORT.md` (Phase 0, read-only audit)  
- `PHASE_ROLE_USER_MANAGEMENT_01_DESIGN.md` (Phase 1, draft for approval)

**Status:** **DRAFT FOR APPROVAL**. Phase 3 implementation may start only after explicit approval of Phase 1 decisions and this Phase 2 plan.

## 1. Goal

Define a safe, additive, reversible implementation plan for:

- Canonical RBAC tables (`roles` extension, `permissions`, `role_user`, `permission_role`)
- SBAC tables (`user_scopes`, optional `user_work_units`)
- Authorization audit trail strategy
- Legacy compatibility (dual-read/dual-write/feature flags)
- Idempotent backfill/reconciliation plan
- Test and rollout gates

## 2. Hard Constraints

- **Additive only.** No drop/rename of existing columns/tables in Phase 2/3. Keep `users.role`, `users.access_modules`, `users.can_verify_reports`, `users.kabupaten/kecamatan/desa`, existing `roles` rows/slugs, existing `iso_personnel.position`.
- **No destructive DB commands.** No `migrate:fresh`, `db:wipe`, `truncate`, no mass delete/update on production data outside approved targeted backfill.
- **No fake data.** No fake users, regions, work units, ISO personnel, or assignments.
- **Backend authoritative.** Frontend checks are UX only.
- **Audit-first.** Role/permission/scope/assignment changes must produce audit records.
- **Feature-flagged rollout.** New RBAC/SBAC path must be disableable/fallback-capable until parity is proven.
- **No auth/permission/business behavior change before approved rollout.**

## 3. Current Schema Baseline (Relevant)

| Table | Source migration | Relevant shape | Phase 2 impact |
|---|---|---|---|
| `users` | `0001_01_01_000000_create_users_table.php`, `2026_11_04_000000_add_sim_bpt_fields_to_users_table.php`, `2026_11_12_000005_add_access_modules_to_users_table.php`, `2026_11_14_000002_add_report_verifier_permission.php` | `role` string default `petugas`, `nip/phone/kabupaten/kecamatan/desa/kelompok_tani`, `is_active`, `must_change_password`, `access_modules` JSON nullable, `can_verify_reports` bool default false | Keep; add relations; dual-read/write later |
| `roles` | `2026_11_04_000001_create_sim_bpt_tables.php` | `id,name,slug unique,description nullable,timestamps` | Additive columns only |
| `audit_logs` | `2026_11_04_000001_create_sim_bpt_tables.php` | `user_id nullable FK`, `action`, `model_type`, `model_id`, `description`, `old_values json`, `new_values json`, `ip_address`, timestamps | Extend additively **or** add separate authorization audit table (decision required) |
| `regions` | `2026_11_10_000000_create_regions_table.php` | `parent_id FK regions restrict`, `level indexed`, `code unique nullable`, `name`, `is_active`, unique `(parent_id,level,name)` | No structural change; referenced by `user_scopes.region_id` |
| `work_units` | `2026_11_25_000000_create_work_and_measurement_unit_masters.php` | `code unique`, `name unique`, `short_name`, `parent_id FK work_units restrict`, `description`, `is_active` | No structural change; optional reference by `user_work_units`/scope |
| `iso_personnel` | `2026_11_12_000001_create_iso_personnel_tables.php` | `user_id FK users nullOnDelete`, `name`, `employee_number`, `position`, `is_active` etc. | No structural change; domain attribute integration |

## 4. Proposed Additive Schema

> All names below are proposals. Final names should follow existing Laravel/PHP naming conventions and be reviewed before migration creation.

### 4.1 Extend `roles` (additive migration)

**Migration:** `YYYY_MM_DD_HHMMSS_extend_roles_for_rbac.php`

| Column | Type | Null | Default | Notes |
|---|---|---:|---|---|
| `label` | string(100) | yes | null | Display label; fallback to `name` |
| `is_system` | boolean | no | false | Protects `super_admin/admin/petugas` compatibility roles |
| `is_active` | boolean | no | true | Soft-disable without deleting |
| `sort_order` | unsigned smallint | no | 100 | UI ordering |
| `guard_name` | string(30) | no | `web` | Future-proofing; current app uses web guard |

**Indexes/constraints:** existing `slug` unique remains. Add index on `is_active`, optional index on `guard_name`.

**Backfill:** for existing roles by slug:
- `admin`: `label='Administrator'`, `is_system=true`, `is_active=true`
- `petugas`: `label='Petugas'`, `is_system=true`, `is_active=true`
- others: `is_system=false`

**Risk:** none expected; additive columns.

### 4.2 Create `permissions`

**Migration:** `..._create_permissions_table.php`

| Column | Type | Null | Default | Notes |
|---|---|---:|---|---|
| `id` | bigint PK | no |  | |
| `slug` | string(150) | no |  | unique, canonical e.g. `users.assign_scope` |
| `name` | string(150) | no |  | human label |
| `module` | string(50) | yes | null | `users`, `roles`, `master`, `requests`, `iso`, etc. indexed |
| `resource` | string(80) | yes | null | indexed |
| `action` | string(50) | yes | null | indexed |
| `description` | text | yes | null | |
| `is_system` | boolean | no | true | seeded permissions protected |
| `is_sensitive` | boolean | no | false | audit emphasis/UI warning |
| `is_active` | boolean | no | true | |
| timestamps |  |  |  | |

**Indexes:** `unique(slug)`, `index(module)`, `index(['module','resource','action'])`, `index(is_active)`.

### 4.3 Create `role_user`

**Migration:** `..._create_role_user_table.php`

| Column | Type | Null | Default | Notes |
|---|---|---:|---|---|
| `id` | bigint PK | no |  | |
| `user_id` | foreignId | no |  | constrained `users`, cascadeOnDelete |
| `role_id` | foreignId | no |  | constrained `roles`, cascadeOnDelete |
| `assigned_by` | foreignId | yes | null | constrained `users`, nullOnDelete |
| `assigned_at` | timestamp | yes | null | |
| `is_primary` | boolean | no | false | optional UX; not authorization authority |
| `notes` | string(255) | yes | null | admin reason |
| timestamps |  |  |  | |

**Indexes/constraints:** `unique(['user_id','role_id'])`, `index(['role_id','user_id'])`, `index(['user_id','is_primary'])`.

### 4.4 Create `permission_role`

**Migration:** `..._create_permission_role_table.php`

| Column | Type | Null | Default | Notes |
|---|---|---:|---|---|
| `id` | bigint PK | no |  | |
| `permission_id` | foreignId | no |  | constrained `permissions`, cascadeOnDelete |
| `role_id` | foreignId | no |  | constrained `roles`, cascadeOnDelete |
| `granted_by` | foreignId | yes | null | constrained `users`, nullOnDelete |
| timestamps |  |  |  | |

**Constraints:** `unique(['permission_id','role_id'])`, indexes for both FKs.

### 4.5 Create `user_scopes`

**Migration:** `..._create_user_scopes_table.php`

| Column | Type | Null | Default | Notes |
|---|---|---:|---|---|
| `id` | bigint PK | no |  | |
| `user_id` | foreignId | no |  | constrained `users`, cascadeOnDelete |
| `scope_type` | string(20) | no |  | `national/provinsi/kabupaten/kecamatan/desa`; indexed |
| `region_id` | foreignId | yes | null | constrained `regions`, restrictOnDelete; null only for `national` |
| `work_unit_id` | foreignId | yes | null | optional future org scope; constrained `work_units`, restrictOnDelete |
| `include_descendants` | boolean | no | true | default true; future flexibility |
| `is_primary` | boolean | no | false | |
| `is_active` | boolean | no | true | indexed |
| `assigned_by` | foreignId | yes | null | constrained `users`, nullOnDelete |
| `starts_at` | date | yes | null | optional |
| `ends_at` | date | yes | null | optional |
| `notes` | string(255) | yes | null | |
| timestamps |  |  |  | |

**Indexes/constraints:**
- `index(['user_id','is_active'])`
- `index(['scope_type','region_id'])`
- `index(['region_id','is_active'])`
- `unique` guard for exact active duplicate: `['user_id','scope_type','region_id','work_unit_id']` (verify null behavior in MySQL/SQLite; may need app-level dedupe + generated key if needed). For SQLite dev, prefer app-level validation plus non-unique index; for MySQL prod, consider `unique` with careful null handling or a normalized `region_id_or_zero/work_unit_id_or_zero`.

**Validation rules (app-level, future):**
- `scope_type=national` => `region_id` must be null.
- other scope types => `region_id` required and must match region level compatible with scope type.
- region must be active at assignment time (or warning).

### 4.6 Create `user_work_units` (optional, recommended)

**Migration:** `..._create_user_work_units_table.php`

| Column | Type | Null | Default | Notes |
|---|---|---:|---|---|
| `id` | bigint PK | no |  | |
| `user_id` | foreignId | no |  | cascadeOnDelete |
| `work_unit_id` | foreignId | no |  | restrictOnDelete |
| `assignment_type` | string(20) | no | `member` | `primary/secondary/member` |
| `position_title` | string(150) | yes | null | human jabatan |
| `is_active` | boolean | no | true | |
| `starts_at` | date | yes | null | |
| `ends_at` | date | yes | null | |
| `assigned_by` | foreignId | yes | null | nullOnDelete |
| timestamps |  |  |  | |

**Constraints:** `unique(['user_id','work_unit_id','assignment_type'])` or simpler `unique(['user_id','work_unit_id'])` with app rule; index `['work_unit_id','is_active']`.

### 4.7 Audit Trail Strategy

**Decision required (Phase 1 #8):** extend `audit_logs` or create `authorization_audit_logs`.

#### Option A — Extend `audit_logs` (preferred if simple)

Additive migration: `..._extend_audit_logs_for_authorization.php`

| Column | Type | Null | Notes |
|---|---|---:|---|
| `event` | string(100) | yes | normalized event key, e.g. `authorization.user_role.assigned` |
| `actor_role_snapshot` | json | yes | role slugs at action time |
| `actor_scope_snapshot` | json | yes | compact scope summary |
| `target_type` | string(150) | yes | for non-morph targets / explicit target |
| `target_id` | unsignedBigInteger | yes | |
| `metadata` | json | yes | request id, reason, route, denied permission, etc. |
| `severity` | string(20) | yes | `info/warning/security` |

**Pros:** reuses existing `AuditLogger`, `AuditLog` model, audit UI/export.  
**Cons:** must preserve existing columns/behavior; careful with `model_type` validation in `AuditLog::booted()`.

#### Option B — `authorization_audit_logs`

Separate table for authz events only.  
**Pros:** clean separation, no risk to existing audit behavior.  
**Cons:** duplicate audit UI/export/query paths.

**Recommendation:** Option A with strict backward compatibility: keep existing fields required by current code; add nullable columns; do not tighten `model_type` rules for rows that use new target fields.

## 5. Eloquent/Code Structure Plan (Phase 3+, no code now)

### 5.1 Models/Relations

| Model | Planned relations |
|---|---|
| `User` | `roles(): belongsToMany(Role)`, `permissions(): through roles + optional direct later`, `scopes(): hasMany(UserScope)`, `workUnits(): belongsToMany/hasMany`, existing relations preserved |
| `Role` | `users(): belongsToMany(User)`, `permissions(): belongsToMany(Permission)`; keep legacy `users()` by slug only as temporary compatibility method renamed or deprecated carefully |
| `Permission` | `roles(): belongsToMany(Role)` |
| `UserScope` | `user()`, `region()`, `workUnit()`, `assignedBy()` |
| `UserWorkUnit` | `user()`, `workUnit()`, `assignedBy()` |

### 5.2 Support Classes

| Class | Purpose |
|---|---|
| `App\Support\Authorization\PermissionCatalog` | canonical permission slugs, groups, labels, sensitive flags |
| `App\Support\Authorization\RoleCatalog` | system roles, defaults, legacy mapping metadata |
| `App\Support\Authorization\AccessService` | `can`, `canAny`, `canAll`, `scopeIds`, `visibleTo`, cache/invalidation |
| `App\Support\Authorization\LegacyAccessMapper` | maps legacy role/module/can_verify_reports to effective permissions |
| `App\Support\Authorization\RegionScopeResolver` | resolves descendant region IDs with caching/bounded recursion |
| `App\Support\Authorization\AuthorizationAudit` | standard audit payload for authz events |

### 5.3 Middleware/Policy Plan

- Add `EnsurePermission` middleware (permission slug based), keep `EnsureRole` and `EnsureModuleAccess` during transition.
- Migrate routes in waves: add permission middleware alongside legacy middleware behind feature flag, then remove legacy when parity proven.
- Add policies for high-risk models first: `User`, `PesticideRequest`, `BastDocument`/distribution, `OptAttackReport`/`DpiReport`/`OptAreaRecord`, `Region`, master resources.

## 6. Backfill & Reconciliation Plan

All backfill commands must be: **idempotent**, **dry-run capable**, **audited**, **no fake data creation**, **no destructive deletes**.

### 6.1 Command Set (proposed)

| Command | Purpose | Safety |
|---|---|---|
| `authz:backfill-roles --dry-run` | Create/ensure system roles and map legacy role assignments | idempotent upsert; no delete |
| `authz:backfill-permissions --dry-run` | Seed permission catalog and role-permission defaults | idempotent upsert by slug |
| `authz:backfill-user-access --dry-run` | Map `users.role/access_modules/can_verify_reports` to `role_user`/effective grants | conservative; writes report |
| `authz:reconcile-user-regions --dry-run` | Match `users.kabupaten/kecamatan/desa` text to `regions` | no region creation; outputs ambiguous/unmatched |
| `authz:backfill-user-scopes --apply --only-matched` | Create `user_scopes` only for exact matches | requires explicit apply flag |
| `authz:report-parity --user= --sample=` | Compare legacy effective access vs RBAC/SBAC decision | read-only |

### 6.2 Role Backfill Rules

| Existing data | Action | Approval |
|---|---|---|
| `roles.slug=admin` exists | extend row as system role | none |
| `roles.slug=petugas` exists | extend row as system role | none |
| missing `super_admin` role | create system role row | required by Phase 1 decision |
| `users.role='admin'` | assign `super_admin` **or** `admin` per decision; record mapping audit | required |
| `users.role='petugas'` | assign compatibility/default role by rule; do not guess POPT/Penyuluh without evidence | required |

**Conservative default proposal:** create/ensure `petugas` compatibility role with permissions derived from `access_modules`; do not auto-assign `popt`/`penyuluh` unless explicit approved mapping source exists.

### 6.3 Permission Backfill Matrix

| Legacy signal | Permission bundle |
|---|---|
| `admin` | `super_admin` role gets `*`/bypass; `admin` gets approved admin bundle |
| `access_modules` contains `brigade` | brigade module view/create/update/submit/print as currently allowed |
| `access_modules` contains `reporting` | reporting view/create/update/export as currently allowed; verify only if `can_verify_reports` |
| `access_modules` contains `iso` | ISO module view; privileged actions still require ISO personnel position/domain rule |
| `can_verify_reports=true` | reporting verify permissions; optionally `verifikator` role |
| `master_data` implicit admin-only | `master.*` permissions for approved admin/master manager roles |

### 6.4 Region Reconciliation Rules

Input: `users.kabupaten`, `kecamatan`, `desa` free text.

Process:
1. Normalize case/whitespace/prefixes (`Kab.`, `Kabupaten`, `Kota`, `Kec.`, `Desa/Kel.`).
2. Resolve against active `regions` hierarchy.
3. Classify each user as `matched`, `ambiguous`, `unmatched`, `empty`.
4. Produce CSV/JSON report in temp/report path; do not modify DB in dry-run.
5. Only `matched` rows eligible for automatic `user_scopes` creation when `--apply --only-matched` is explicitly used.

**No auto-create regions. No fuzzy-guess writes without review.**

## 7. Dual-Read / Dual-Write / Feature Flags

### 7.1 Feature Flags (proposed config keys)

> Config file not created now; names reserved for Phase 3.

| Flag | Default | Meaning |
|---|---:|---|
| `authorization.rbac_enabled` | false | Read/check RBAC tables |
| `authorization.rbac_enforce` | false | Deny when RBAC check fails (after parity) |
| `authorization.sbac_enabled` | false | Apply regional/org scope filters |
| `authorization.sbac_enforce` | false | Deny/filter strictly by scope |
| `authorization.legacy_fallback` | true | Fallback to `role/access_modules/can_verify_reports` |
| `authorization.audit_denials` | false | Log denied sensitive checks (rate-limited) |

### 7.2 Read Order

1. If RBAC enabled and user has role/permission data, evaluate RBAC.
2. If RBAC result is deny/absent and legacy fallback enabled, evaluate legacy.
3. Apply SBAC when enabled for scoped resource.
4. Apply domain rules (ISO position, ownership, workflow).

### 7.3 Write Order (during transition)

When admin updates user access in legacy/new UI:
1. Validate request.
2. Write legacy columns (`role`, `access_modules`, `can_verify_reports`) as needed for compatibility.
3. Write RBAC/SBAC tables (`role_user`, `user_scopes`, etc.).
4. Emit audit log for old/new values.
5. Invalidate permission/scope cache.

## 8. Route/Module Migration Waves

| Wave | Routes/Areas | Current guard | Target guard | Notes |
|---:|---|---|---|---|
| 1 | `/admin/users`, future role/scope screens | `role:admin` | `permission:users.*` + sensitive audit | foundation |
| 2 | `/verifikasi/*`, approval actions | `can:verify-reports` / module checks | `permission:verification.*` + scope | critical workflow |
| 3 | reporting routes (`opt-report-recap`, `opt-area-recap`, `dpi-reports`, `period-reporting`) | `module:reporting` | `permission:reports.*` + scope | POPT/Penyuluh scope |
| 4 | brigade requests/BAST/distribution/assets | `module:brigade*` | `permission:requests.*`/`bast.*`/`assets.*` + scope | regional operational data |
| 5 | master data/wilayah | `master_data` admin-only | `permission:master.*` | delegated admin possible |
| 6 | ISO | `module:iso` + `iso.position` | `permission:iso.*` + domain position policy | keep IsoAuthorization domain rules |
| 7 | dashboard/settings/admin tools | mixed | permission-based | final cleanup |

## 9. Test Plan (for Phase 3+ implementation)

### 9.1 Schema/Migration Tests

- Migrations run on clean SQLite test DB and existing-seeded DB.
- Rollback of additive migrations is safe where possible; no legacy column removal.
- Unique/index constraints behave as expected, especially `user_scopes` null uniqueness.

### 9.2 Backfill Tests

- Dry-run produces report, no DB writes.
- Idempotent: running twice yields same effective assignments.
- Legacy admin/petugas mapping creates expected roles/permissions.
- Region reconciliation classifies matched/ambiguous/unmatched correctly.
- No fake regions/users created.

### 9.3 Authorization Tests

- RBAC allow/deny by permission.
- SBAC allow/deny by region descendant.
- Legacy fallback parity when RBAC disabled.
- Dual-write keeps legacy and new tables consistent.
- Sensitive actions write audit logs.

### 9.4 Regression Tests

- Existing `ProfileUpdateTest`, `SecurityRemediation911DTest`, user management tests, verification/report tests.
- Master data admin-only behavior preserved until delegated permissions enabled.

## 10. Risks & Controls

| Risk | Control |
|---|---|
| Null-unique behavior differs across SQLite/MySQL for `user_scopes` | app-level duplicate guard + DB-specific unique strategy; test on both engines used by project |
| Legacy `Role::users()` relation uses `role` slug string | keep method temporarily, add new `members()`/`usersMany()` relation; deprecate carefully |
| `AuditLog::saving` validates `model_type` as `App\Models\*` | extend carefully; for authz events targeting non-model concepts, use metadata/target fields compatibly |
| Backfill misclassifies petugas | conservative default, parity report, manual review queue |
| Scope query performance | index `region_id`, `user_id`, `scope_type`; precompute descendant IDs; cache per user/request |
| Route guard migration causes lockout | feature flags, legacy fallback, super_admin break-glass account/process, staged rollout |

## 11. Phase 2 Deliverables

- This plan: `PHASE_ROLE_USER_MANAGEMENT_02_SCHEMA_AND_BACKFILL_PLAN.md`
- No code/migration/schema/config changes executed.

## 12. Approval Gate for Phase 3

Phase 3 (additive migrations/models/seeders, no enforcement cutover) should start only after explicit approval of:

1. Phase 1 decisions #1-#9 in `PHASE_ROLE_USER_MANAGEMENT_01_DESIGN.md`.
2. Audit strategy: extend `audit_logs` vs separate `authorization_audit_logs`.
3. `user_scopes` uniqueness/null-handling strategy for MySQL/SQLite compatibility.
4. Conservative petugas backfill rule (no auto-guess POPT/Penyuluh).
5. Feature flag names/defaults and rollout waves.
6. Whether `user_work_units` is included in initial Phase 3 migration set.

## 13. Recommended Immediate Next Step (after approval)

Implement **Phase 3A (schema only, additive, no behavior change)**:

1. Extend `roles`; create `permissions`, `role_user`, `permission_role`, `user_scopes`; optionally `user_work_units`; audit extension.
2. Add Eloquent models/relations/factories.
3. Seed system roles and permission catalog idempotently.
4. Add dry-run backfill commands and parity report.
5. Add tests for migrations/backfill/parity.
6. Keep all feature flags off / legacy fallback on.