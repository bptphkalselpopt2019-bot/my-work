# PHASE 1 DESIGN — Role Management, Permission, User Management, Organizational & Regional Access Control

**Project:** SIM-BPT  
**Workspace:** `E:\WEBApp\sim-bpt`  
**Date:** 2026-11-27  
**Mode:** Design proposal only (no code, migration, DB, dependency, config, or deployment changes)  
**Prerequisite:** `PHASE_ROLE_USER_MANAGEMENT_00_AUDIT_REPORT.md`  
**Status:** **DRAFT FOR APPROVAL** — do not implement before explicit approval.

## 1. Purpose

Phase 1 defines the target design for implementing:

- RBAC (Role-Based Access Control)
- SBAC (Scope-Based Access Control)
- Organizational assignment
- Regional access control
- ISO personnel / POPT assignment integration
- Audit trail for authorization changes

This phase resolves the main design decisions before Phase 2 additive schema work.

## 2. Design Constraints

- **No destructive change** to existing auth/permissions/business flows during rollout.
- **Additive schema only** in future phases; no drop/rename of `users.role`, `users.access_modules`, `users.can_verify_reports` until parity proven.
- **Backend authoritative**: frontend visibility is UX only.
- **No fake data**: no fake users, no fake regions, no fake assignments.
- **No destructive DB commands**: no `migrate:fresh`, `db:wipe`, `truncate`.
- **Legacy compatibility**: current `admin` and `petugas` users must retain effective access during migration window.
- **Auditability**: every role/permission/scope/assignment mutation must be auditable.

## 3. Current Baseline (Audit Summary)

| Area | Current | Gap |
|---|---|---|
| Roles | `users.role` string: `admin`, `petugas`; `roles` table exists but not authoritative | No multi-role, no canonical RBAC |
| Permissions | `access_modules` JSON (`iso,brigade,reporting`) + `can_verify_reports` bool | No granular permission catalog/pivots |
| Scope | User has text `kabupaten/kecamatan/desa`; no scope assignment table | No SBAC enforcement |
| Organization | `work_units` master exists; no user-work-unit assignment | No organizational access model |
| ISO | `iso_personnel.position` + `iso.position` middleware; `IsoAuthorization` object checks | Parallel auth system |
| Policies | 3 policies only | Most modules lack object/action policies |
| Audit | `audit_logs` captures action/old/new/IP | No authorization decision/scope snapshot standard |

## 4. Target Architecture Decision

### 4.1 Decision: Hybrid RBAC + SBAC + Domain Attributes

Use three layers:

1. **RBAC** — role/permission grants answer “what action is allowed?”
2. **SBAC** — regional/organizational scope answers “on which records/area?”
3. **Domain attributes** — ISO personnel position, report verifier eligibility, ownership, workflow state answer “under which domain rule?”

This avoids forcing ISO positions or every workflow nuance into generic roles only.

### 4.2 Decision: Canonical Role Source

- Reuse/extend existing `roles` table as canonical role catalog.
- Keep existing slugs `admin`, `petugas` for backward compatibility.
- Add `super_admin` as new system role; map existing `admin` users to `super_admin` **only by explicit approved data decision**. Default safe mapping: existing `admin` -> `super_admin` or `admin` based on approval; proposal below assumes **existing `admin` => Super Admin** because current admin has full access.

> **Approval required:** confirm whether all current admins become `Super Admin`, or split into `Super Admin`/`Admin`.

## 5. Role Catalog (Proposed)

| Role Slug | Label | System | Default Scope | Description | Legacy Mapping |
|---|---|---:|---|---|---|
| `super_admin` | Super Admin | Yes | National | Full system access, role/permission/scope management, audit, sensitive config | Current `users.role=admin` (proposed) |
| `admin` | Admin | Yes | National/Assigned | Operational admin; can manage users/master data/modules as permitted, not necessarily system-wide security config | New assignment/manual |
| `verifikator` | Verifikator | No | Assigned | Verifies/approves workflow items in assigned domain/scope | Users with `can_verify_reports=true` or approval duties; requires review |
| `master_data_manager` | Pengelola Master Data | No | National/Assigned | Manages approved master data domains | Current admins; optionally delegated later |
| `petugas_brigade` | Petugas Brigade | No | Assigned regional | Brigade requests/assets/BAST/distribution/reporting tasks per module | `petugas` with `brigade` module |
| `analis` | Analis | No | Org/Lab/Assigned | Laboratory analyst/test execution role; ISO position remains domain attribute | ISO personnel position `analis` |
| `popt` | POPT | No | Assigned regional | Plant pest observer/reporting/field tasks in assigned area | New/manual assignment; possibly some existing petugas |
| `penyuluh` | Penyuluh | No | Assigned regional | Extension officer/reporting/assistance tasks in assigned area | New/manual assignment |

### Role Rules

- Users may have **multiple roles** in target model, but Phase 3 backfill should assign one primary compatible role first.
- `super_admin` bypasses permission checks but still writes audit logs.
- `admin` does **not** automatically equal `super_admin`.
- `master_data` access is no longer hard-coded only to old admin role; it becomes permission-based, but rollout keeps legacy admin behavior until migrated.
- POPT/Penyuluh are not automatically interchangeable; permissions may overlap.

## 6. Permission Catalog (Proposed)

### 6.1 Permission Naming Convention

Format: `domain.resource.action`

Examples: `users.view`, `users.assign_role`, `requests.approve`, `reports.opt.verify`, `master.regions.update`.

All permissions stored in `permissions` table with: `slug`, `name`, `module`, `resource`, `action`, `description`, `is_system`, `is_active`.

### 6.2 Core Permission Groups

| Module/Domain | Permissions (proposed) | Notes |
|---|---|---|
| Dashboard | `dashboard.view`, `dashboard.brigade.view`, `dashboard.admin.view` | coarse visibility |
| User Management | `users.view`, `users.create`, `users.update`, `users.delete`, `users.activate`, `users.assign_role`, `users.assign_scope`, `users.assign_org`, `users.reset_password`, `users.view_audit` | sensitive |
| Role/Permission | `roles.view`, `roles.create`, `roles.update`, `roles.delete`, `permissions.view`, `permissions.assign` | Super Admin/system admin only initially |
| Audit Trail | `audit.view`, `audit.export`, `audit.view_sensitive` | includes authorization audit |
| Master Data | `master.view`, `master.regions.*`, `master.work_units.*`, `master.commodities.*`, `master.opt_targets.*`, `master.pesticides.*`, `master.categories.*`, `master.active_ingredients.*`, `master.measurement_units.*`, `master.users.*` | can be split by resource; `master.*.manage` optional aggregate |
| Wilayah | `regions.view`, `regions.create`, `regions.update`, `regions.delete`, `regions.import`, `regions.export` | may alias master.regions |
| Brigade Permohonan | `requests.view_own`, `requests.view_scope`, `requests.view_all`, `requests.create`, `requests.update`, `requests.submit`, `requests.cancel`, `requests.print` | owner/scope/all separated |
| Verifikasi | `verification.view`, `verification.begin`, `verification.approve`, `verification.reject`, `verification.revision`, `verification.prepare` | critical workflow |
| BAST/Distribusi | `bast.view`, `bast.upload`, `bast.verify`, `bast.revision`, `distributions.view`, `distributions.create`, `distributions.issue` | split by workflow |
| Pengadaan/Stok | `procurements.view`, `procurements.create`, `procurements.approve`, `procurements.receive`, `stock.view`, `stock.adjust`, `stock_requests.*` | map to existing routes |
| Brigade Assets | `assets.view_scope`, `assets.view_all`, `assets.create`, `assets.update`, `assets.loan`, `assets.return`, `assets.maintenance` | regional scope candidate |
| Pelaporan OPT/DPI | `reports.opt.view_scope`, `reports.opt.view_all`, `reports.opt.create`, `reports.opt.update`, `reports.opt.verify`, `reports.opt.export`, `reports.dpi.*`, `reports.period.view` | separate verify from edit |
| ISO Management | `iso.view`, `iso.documents.manage`, `iso.personnel.manage`, `iso.equipment.manage`, `iso.audits.manage`, `iso.nonconformities.manage` | admin/quality roles |
| ISO Lab Workflow | `iso.requests.view`, `iso.requests.create`, `iso.requests.review`, `iso.requests.assign`, `iso.requests.test`, `iso.requests.verify_result`, `iso.requests.approve_lhu`, `iso.records.archive` | combine with ISO position/domain rules |
| Settings | `settings.profile.manage`, `settings.system.manage`, `settings.notifications.manage` | system settings restricted |

### 6.3 Sensitive Permissions (Audit Mandatory)

- `users.assign_role`, `users.assign_scope`, `users.assign_org`, `users.activate`, `users.reset_password`, `users.delete`
- `roles.*`, `permissions.assign`
- `verification.approve/reject/revision`
- `reports.*.verify`
- `iso.requests.approve_lhu`, `iso.nonconformities.verify`
- `master.*.delete`, `regions.delete`
- any permission override / scope override

## 7. Scope Model (SBAC)

### 7.1 Scope Types

| Scope Type | region_id | Meaning | Typical Roles |
|---|---|---|---|
| `national` | null | All regions/data | Super Admin, Admin, Master Data Manager |
| `provinsi` | required | Province and descendants | rare/supervisory |
| `kabupaten` | required | Regency and descendants | POPT, Penyuluh, Petugas Brigade, Verifikator |
| `kecamatan` | required | District and descendants | POPT, Penyuluh |
| `desa` | required | Village only | POPT, Penyuluh, field officer |

### 7.2 Scope Rules

- Scope assignment references `regions.id` only; no free-text scope source of truth.
- Default descendant rule: a region scope includes child regions unless `include_descendants=false` is explicitly added later (not needed in phase 1; default true).
- Multiple scope assignments per user allowed.
- Effective access = union of all active scope assignments.
- `national` scope overrides regional narrowing for that domain.
- Scope is evaluated **after** RBAC permission allows action.
- Ownership can still grant access to own records where business rules allow (`requests.view_own`), but not privilege escalation.

### 7.3 Scope Application by Data Domain

| Domain | Scope Source | Rule |
|---|---|---|
| Permohonan/BAST/Distribusi | request owner + request location/asset/request region fields | user can see own; scoped users can see records in assigned region tree; admin/super admin all |
| Pelaporan OPT/DPI/Area | report region fields | filter by assigned region IDs/descendants |
| Brigade assets | asset kabupaten/kecamatan/desa IDs | filter by region IDs; movement/history inherits asset |
| Stok/Pengadaan | usually national/org-based, not desa-level by default | Phase 1 recommends org/national scope, not regional SBAC unless approved |
| Master data | national by default | permission-based, not regional |
| ISO records | org/lab/position-based | SBAC regional not primary; use domain/position rules |

> **Approval required:** which modules require strict regional SBAC in Phase 4 first rollout.

## 8. Organizational Assignment Model

### 8.1 Decision

Use `work_units` as organizational master. Add user-to-work-unit assignment as additive structure.

### 8.2 Proposed `user_work_units` (future additive table)

| Column | Type | Notes |
|---|---|---|
| `id` | PK | |
| `user_id` | FK users | indexed |
| `work_unit_id` | FK work_units | indexed |
| `assignment_type` | string | `primary`, `secondary`, `member` |
| `position_title` | string nullable | human-readable jabatan |
| `is_active` | bool default true | |
| `starts_at`/`ends_at` | date nullable | optional |
| `created_by` | FK users nullable | audit |
| timestamps | | |

### 8.3 Rules

- A user may belong to multiple work units; one primary recommended.
- Work unit assignment does not replace regional scope for POPT/Penyuluh.
- ISO personnel may also be linked to work unit later; initial rollout can keep ISO personnel table as source of lab position.

## 9. ISO Personnel Integration

### 9.1 Current ISO Positions

`IsoPersonnel::POSITIONS` includes Kepala Balai, PJ Teknis/Administrasi/Mutu, deputi, kepala laboratorium, koordinator teknis/mutu/administrasi, analis, quality_control, infodok, pelayanan_konsumen, pelaksana sarpras/logistik, tata usaha pengembangan SDM.

### 9.2 Decision: Keep ISO Position as Domain Attribute

Do **not** convert ISO positions directly into top-level RBAC roles for all positions. Instead:

- Keep `iso_personnel` table and position field as domain source for ISO workflow.
- Map selected positions to RBAC roles/permissions for menu access and coarse gating.
- Keep fine object workflow checks in `IsoAuthorization`/policies, refactored to consult permission service.

### 9.3 Proposed Mapping

| ISO Position | RBAC Role/Permission Mapping | Notes |
|---|---|---|
| `analis` | Role `analis` + ISO test execution permissions | direct mapping candidate |
| `koordinator_teknis` | `verifikator` or ISO technical coordinator permissions | can be role or permission bundle; prefer permission bundle + existing position |
| `kepala_laboratorium` | LHU approval permission bundle | domain position critical |
| `koordinator_administrasi` | ISO admin workflow permissions | LHU prep/archive/handover |
| `pelayanan_konsumen` | ISO customer service permissions | sample/request intake |
| `koordinator_mutu`, `penanggung_jawab_mutu`, etc. | ISO management/audit permissions | map by permission bundles |

> **Approval required:** whether ISO positions become assignable RBAC roles in UI, or remain ISO personnel positions with hidden permission bundles.

## 10. Data Model (Future Additive Schema Proposal)

### 10.1 New Tables

#### `permissions`
- `id`
- `slug` unique
- `name`
- `module` nullable/indexed
- `resource` nullable/indexed
- `action` nullable/indexed
- `description` nullable
- `is_system` bool default false
- `is_active` bool default true
- timestamps

#### `role_user`
- `id`
- `user_id` FK users cascade
- `role_id` FK roles cascade
- `assigned_by` FK users nullable
- `assigned_at` timestamp nullable
- timestamps
- unique (`user_id`,`role_id`)

#### `permission_role`
- `id`
- `permission_id` FK permissions cascade
- `role_id` FK roles cascade
- timestamps
- unique (`permission_id`,`role_id`)

#### `user_scopes`
- `id`
- `user_id` FK users cascade
- `scope_type` string indexed (`national/provinsi/kabupaten/kecamatan/desa`)
- `region_id` FK regions nullable restrict
- `work_unit_id` FK work_units nullable restrict (optional; only if org scope needed)
- `is_primary` bool default false
- `is_active` bool default true
- `assigned_by` FK users nullable
- `notes` nullable
- timestamps
- unique guard for exact duplicate assignment

#### `user_work_units` (optional but recommended)
- as section 8.2.

#### `authorization_audit_logs` (optional) or extend `audit_logs`
- Prefer extending existing `audit_logs` with additive nullable columns if safe/simple: `event_type`, `actor_role_snapshot`, `actor_scope_snapshot`, `target_type`, `target_id`, `metadata`.
- If extending risks compatibility, create dedicated `authorization_audit_logs` table.

### 10.2 Existing Tables Impact (Additive, Later)

| Table | Additive Change | Do Not Do Initially |
|---|---|---|
| `roles` | add `label`, `is_system`, `description` already exists, maybe `is_active`, `sort_order` | do not drop table or change slug semantics |
| `users` | keep legacy columns; optionally add `primary_work_unit_id` later if needed | do not drop `role`, `access_modules`, `can_verify_reports` early |
| `regions` | no structural change expected | no fake region seeding |
| `work_units` | no structural change expected |  |
| `iso_personnel` | no structural change required initially | do not remove position workflow |

## 11. Legacy Compatibility & Backfill Plan

### 11.1 Role Backfill

| Legacy | Target |
|---|---|
| `users.role=admin` | assign `super_admin` (proposal, needs approval) |
| `users.role=petugas` | assign `petugas_brigade` only if brigade module present; else evaluate `popt/penyuluh/analis` by admin review. Default safe fallback: `petugas` legacy compatibility role or `petugas_brigade`+module-based permissions |

> **Risk:** current `petugas` may mean brigade, reporting, ISO, or mixed. Automatic mapping to one business role may be wrong. **Recommendation:** backfill permissions from `access_modules` first; assign business role conservatively and generate review report.

### 11.2 Permission Backfill Mapping

| Legacy Signal | Target Permission/Role |
|---|---|
| `isAdmin()` / role admin | all permissions or super_admin role |
| `access_modules contains brigade` | brigade module view/action permissions as currently allowed |
| `access_modules contains reporting` | reporting module permissions |
| `access_modules contains iso` | ISO module permissions, but ISO position still required for privileged ISO actions |
| `can_verify_reports=true` | `reports.opt.verify`, `reports.dpi.verify` or equivalent; also assign `verifikator` role if approved |

### 11.3 Regional Backfill

- Do **not** auto-create regions.
- Build reconciliation script/report that attempts to match `users.kabupaten/kecamatan/desa` text to active `regions`.
- Output: matched, ambiguous, unmatched.
- Only matched records become candidate `user_scopes`; ambiguous/unmatched require admin review.

### 11.4 Dual-Read / Dual-Write Strategy

During transition:

- **Write:** when admin updates user role/access in old UI, write legacy columns and new pivot/scope tables.
- **Read:** authorization service checks new tables first when enabled; falls back to legacy fields.
- **Feature flag:** `authorization.rbac_enabled`, `authorization.sbac_enabled`, `authorization.rbac_enforce`.
- **Cutover:** after parity tests and audit, disable legacy fallback by config, then later remove legacy columns in separate approved cleanup phase.

## 12. Authorization Service Design

### 12.1 Backend Components (Future)

- `App\Support\Authorization\PermissionCatalog` — canonical slugs.
- `App\Support\Authorization\AccessService` — `can($user,$permission,$record=null)`, `scopeQuery(...)`.
- `Policies/*` — per model/action.
- `Middleware/EnsurePermission` — coarse route guard by permission slug.
- `Middleware/EnsureScopeAccess` or policy-level scope checks.
- Cache: user permission and scope snapshot cache, invalidated on assignment changes.

### 12.2 Check Order

1. user authenticated and active
2. super admin bypass (audited for sensitive actions)
3. RBAC permission check
4. SBAC/scope check (if resource is scoped)
5. domain rule check (ownership, ISO position, workflow state)

### 12.3 Query Scoping Pattern

For scoped modules, controllers/services must never fetch unscoped records before authorization for list/detail/export actions. Use:

```php
$query->visibleTo($user, 'requests.view_scope', 'requests.view_all');
```

or policy/service-applied constraints.

## 13. Audit Trail Design

### 13.1 Mandatory Audit Events

| Event | Action slug | Data |
|---|---|---|
| Role created/updated/deactivated | `authorization.role.*` | before/after |
| Permission assigned/removed from role | `authorization.permission_role.*` | role, permission, actor |
| User role assigned/removed | `authorization.user_role.*` | user, role, actor, reason |
| User scope assigned/updated/removed | `authorization.user_scope.*` | scope type, region, actor |
| User org assignment changed | `authorization.user_work_unit.*` | work unit, position |
| Sensitive permission denied | `authorization.denied` | permission, route/resource, actor, scope summary; rate-limit/log selectively |
| Legacy access mapped/backfilled | `authorization.backfill.*` | source, target, confidence |

### 13.2 Audit Payload Minimum

- actor user id
- actor role snapshot (slugs)
- actor scope snapshot summary
- target model/type/id
- action
- old/new values
- metadata: IP, user agent, request id, reason (for admin changes)
- timestamp

## 14. UI / UX Design (Phase 5)

### 14.1 User Management

- Keep existing user create/edit flow, add sections/tabs:
  - **Account**: identity, active, password reset.
  - **Roles**: multi-select system roles.
  - **Module/Permissions**: read-only effective permissions + optional advanced direct permissions (if approved).
  - **Regional Scope**: add region scope rows by level and region picker.
  - **Organizational Assignment**: work unit/position.
  - **ISO Assignment**: link ISO personnel/position where applicable.
  - **Audit**: recent authorization changes.

### 14.2 Role Management

- New admin screen: list roles, description, system flag, assigned permissions, user count.
- Edit permissions by module group with search and sensitive badge.
- System roles (`super_admin`, legacy `admin/petugas` compatibility) protected from destructive deletion.

### 14.3 Scope Assignment UI

- Region picker uses existing `regions` hierarchy.
- Prevent duplicate exact scope.
- Show effective descendant coverage preview.
- For POPT/Penyuluh, require at least one regional scope before activation (approval required).

### 14.4 Frontend Permission Hook

Replace role/module-only checks gradually with:

```ts
can('requests.approve')
canAny([...])
canScope('kabupaten', regionId) // optional UI helper
```

Backend remains authoritative.

## 15. Module Rollout Priority

| Priority | Module | Reason |
|---:|---|---|
| P1 | User/Role/Scope management, Audit | foundation and governance |
| P1 | Permohonan + Verifikasi | sensitive workflow, stock/approval impact |
| P1 | Pelaporan OPT/DPI/Area/Period | explicitly requested POPT/Penyuluh scope |
| P2 | BAST/Distribusi/Assistance | tied to permohonan and regional work |
| P2 | Brigade assets/recap | has region IDs, operational scope |
| P2 | Master Data + Wilayah | delegation opportunity, admin-heavy |
| P3 | ISO modules | already has position domain; integrate carefully |
| P3 | Pengadaan/Stok/Stock requests | usually org/national; scope rules need business confirmation |

## 16. Testing & Acceptance Criteria (Future Phases)

### 16.1 Security/Authorization Tests

- Super Admin can manage roles/scopes/users.
- Admin cannot perform Super Admin-only system actions unless granted.
- POPT/Penyuluh only see records in assigned regional scope and descendants.
- Verifikator cannot approve outside assigned scope/domain.
- Pengelola Master Data can manage approved master domains only.
- Analis ISO permissions require appropriate ISO position/domain rule where applicable.
- No IDOR: direct URL/object access denied outside scope.
- Frontend-hidden actions still rejected by backend.

### 16.2 Migration/Compatibility Tests

- Existing admin/petugas users retain expected access after backfill.
- `can_verify_reports` users retain verification ability.
- `access_modules` users retain module visibility until legacy fallback removed.
- Unmatched region text users flagged, not silently assigned.

### 16.3 Audit Tests

- Role/scope/permission assignment creates audit log with before/after.
- Sensitive denied actions logged per policy.

## 17. Risks & Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| Wrong automatic role mapping for petugas | Access loss or over-permission | conservative backfill, review report, dual-read fallback |
| Regional text mismatch | Wrong scope or missing scope | reconciliation report; manual review; no auto-create regions |
| Scope checks missed in query/export/print | Data leakage | central `visibleTo` scope, policy tests, audit of all list/export endpoints |
| ISO workflow regression | Lab process disruption | keep ISO position domain rules, integrate gradually, dedicated ISO tests |
| Performance on scoped queries | Slow lists/exports | proper indexes, scope subqueries/joins, cache effective regions |
| Permission sprawl | Unmaintainable UI | grouped permission catalog, role templates, minimal direct overrides |

## 18. Decisions Required Before Phase 2

1. **Admin mapping:** are all current `admin` users `Super Admin`, or split?
2. **Petugas mapping:** default backfill role for mixed `petugas` accounts (`petugas_brigade`, `popt`, `penyuluh`, or compatibility role)?
3. **POPT/Penyuluh scope cardinality:** multiple regions allowed? descendant inclusion always on?
4. **Master Data delegation:** which roles can manage which master resources?
5. **ISO position representation:** positions remain domain attributes only, or also visible as assignable roles/bundles?
6. **Regional SBAC phase 1 rollout:** which modules must be strict first (requests, reporting, assets, BAST)?
7. **Direct permission overrides:** allow `permission_user` or role-only?
8. **Audit storage:** extend `audit_logs` additively or create `authorization_audit_logs`?
9. **Scope requirement:** must POPT/Penyuluh have at least one active regional scope?

## 19. Phase 2 Implementation Plan (After Approval)

1. Create additive migrations for `permissions`, `role_user`, `permission_role`, `user_scopes`, optional `user_work_units`, and role/audit extensions.
2. Add models/relations/factories/seeders for permission catalog and system roles.
3. Build idempotent backfill command: roles, permissions, legacy access map, region reconciliation report.
4. Add `AccessService` + Gates/Policies + feature flags (disabled/enforce off).
5. Add dual-write in user management paths.
6. Add tests for backfill and compatibility.
7. Do not remove legacy columns or fallback until Phase 6+.

## 20. Deliverables Produced

- `PHASE_ROLE_USER_MANAGEMENT_00_AUDIT_REPORT.md` — completed read-only audit.
- `PHASE_ROLE_USER_MANAGEMENT_01_DESIGN.md` — this design proposal for approval.

## 21. Approval Gate

**No implementation has been started.**  
Phase 2 may begin only after explicit approval of:

- role catalog and mappings
- permission catalog granularity
- scope model and module rollout order
- ISO position integration strategy
- additive schema and backfill strategy
- audit/event logging scope
