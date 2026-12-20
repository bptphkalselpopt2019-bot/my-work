# PHASE 3A DRAFT — Additive Implementation Blueprint (REVIEW ONLY)

**Project:** SIM-BPT  
**Date:** 2026-11-27  
**Status:** **DRAFT / NOT APPROVED / NOT IMPLEMENTED**  
**Mode:** Design artifact only. **No code, migration files, DB changes, dependency, config, or deployment changes have been made.**

## 0. Hard Stop

Do **not** execute Phase 3A until all approval gates are explicitly confirmed:

- Phase 1 decisions #1-#9 approved (`PHASE_ROLE_USER_MANAGEMENT_01_DESIGN.md`).
- Phase 2 decisions approved (`PHASE_ROLE_USER_MANAGEMENT_02_SCHEMA_AND_BACKFILL_PLAN.md` section 12).
- Explicit instruction to begin implementation.

Safety rules remain in force:
- No destructive DB commands (`migrate:fresh`, `db:wipe`, `truncate`).
- No fake users/regions/work units/assignments.
- No auth/permission/business behavior change before feature-flagged rollout and parity tests.
- Keep legacy columns/tables intact: `users.role`, `users.access_modules`, `users.can_verify_reports`, `roles.slug`, `iso_personnel.position`.

## 1. Phase 3A Scope (after approval)

Phase 3A is **schema + model + seed + dry-run tooling + tests**, with **feature flags OFF** and **legacy fallback ON**.

| In scope | Out of scope |
|---|---|
| Additive migrations | Removing legacy columns |
| Eloquent models/relations | Enforcing new RBAC/SBAC on all routes |
| Idempotent seeders/catalog | Auto-creating regions/users |
| Dry-run backfill/reconciliation commands | Destructive data cleanup |
| Unit/feature tests, parity report | Deployment |

## 2. Proposed Additive Migrations (blueprints)

> Filenames/timestamps below are placeholders. Actual files must be created only after approval.

### 2.1 `xxxx_xx_xx_xxxxxx_extend_roles_for_rbac.php`

```php
Schema::table('roles', function (Blueprint $table) {
    $table->string('label', 100)->nullable()->after('name');
    $table->boolean('is_system')->default(false)->after('description');
    $table->boolean('is_active')->default(true)->after('is_system');
    $table->unsignedSmallInteger('sort_order')->default(100)->after('is_active');
    $table->string('guard_name', 30)->default('web')->after('sort_order');
    $table->index('is_active');
});
```

Rollback: drop added columns/index only.

### 2.2 `xxxx_xx_xx_xxxxxx_create_permissions_table.php`

```php
Schema::create('permissions', function (Blueprint $table) {
    $table->id();
    $table->string('slug', 150)->unique();
    $table->string('name', 150);
    $table->string('module', 50)->nullable()->index();
    $table->string('resource', 80)->nullable()->index();
    $table->string('action', 50)->nullable()->index();
    $table->text('description')->nullable();
    $table->boolean('is_system')->default(true);
    $table->boolean('is_sensitive')->default(false);
    $table->boolean('is_active')->default(true)->index();
    $table->timestamps();
    $table->index(['module', 'resource', 'action']);
});
```

### 2.3 `xxxx_xx_xx_xxxxxx_create_role_user_table.php`

```php
Schema::create('role_user', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
    $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
    $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('assigned_at')->nullable();
    $table->boolean('is_primary')->default(false);
    $table->string('notes', 255)->nullable();
    $table->timestamps();
    $table->unique(['user_id', 'role_id']);
    $table->index(['role_id', 'user_id']);
});
```

### 2.4 `xxxx_xx_xx_xxxxxx_create_permission_role_table.php`

```php
Schema::create('permission_role', function (Blueprint $table) {
    $table->id();
    $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
    $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
    $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();
    $table->unique(['permission_id', 'role_id']);
});
```

### 2.5 `xxxx_xx_xx_xxxxxx_create_user_scopes_table.php`

```php
Schema::create('user_scopes', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
    $table->string('scope_type', 20)->index();
    $table->foreignId('region_id')->nullable()->constrained('regions')->restrictOnDelete();
    $table->foreignId('work_unit_id')->nullable()->constrained('work_units')->restrictOnDelete();
    $table->boolean('include_descendants')->default(true);
    $table->boolean('is_primary')->default(false);
    $table->boolean('is_active')->default(true)->index();
    $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
    $table->date('starts_at')->nullable();
    $table->date('ends_at')->nullable();
    $table->string('notes', 255)->nullable();
    $table->timestamps();
    $table->index(['user_id', 'is_active']);
    $table->index(['scope_type', 'region_id']);
    $table->index(['region_id', 'is_active']);
});
```

**Important:** avoid DB unique index that breaks on nullable `region_id/work_unit_id` across SQLite/MySQL. Enforce exact-duplicate prevention in app validation/service + transaction; add DB unique only after cross-engine verification.

### 2.6 `xxxx_xx_xx_xxxxxx_create_user_work_units_table.php` (optional)

```php
Schema::create('user_work_units', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
    $table->foreignId('work_unit_id')->constrained('work_units')->restrictOnDelete();
    $table->string('assignment_type', 20)->default('member');
    $table->string('position_title', 150)->nullable();
    $table->boolean('is_active')->default(true)->index();
    $table->date('starts_at')->nullable();
    $table->date('ends_at')->nullable();
    $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();
    $table->unique(['user_id', 'work_unit_id', 'assignment_type']);
});
```

### 2.7 Audit extension (decision-dependent)

**Option A - extend `audit_logs` (recommended if compatible):**

```php
Schema::table('audit_logs', function (Blueprint $table) {
    $table->string('event', 100)->nullable()->index()->after('action');
    $table->json('actor_role_snapshot')->nullable()->after('new_values');
    $table->json('actor_scope_snapshot')->nullable()->after('actor_role_snapshot');
    $table->string('target_type', 150)->nullable()->after('actor_scope_snapshot');
    $table->unsignedBigInteger('target_id')->nullable()->after('target_type');
    $table->json('metadata')->nullable()->after('target_id');
    $table->string('severity', 20)->nullable()->after('metadata');
    $table->index(['target_type', 'target_id']);
});
```

Compatibility note: `AuditLog::booted()` currently rejects unknown `model_type`; authz events must keep `model_type` valid or adjust validation carefully in same approved change.

**Option B - separate `authorization_audit_logs`:** cleaner isolation, more UI/query work.

## 3. Model / Relation Draft

| File | Planned change |
|---|---|
| `app/Models/Role.php` | `users(): belongsToMany(User::class)->withPivot(...)`, `permissions(): belongsToMany(Permission::class)`, casts for booleans; keep old slug-based relation only if needed under explicit deprecated name |
| `app/Models/Permission.php` | new model; `roles()` relation |
| `app/Models/UserScope.php` | new model; `user`, `region`, `workUnit`, `assignedBy` |
| `app/Models/UserWorkUnit.php` | optional new model |
| `app/Models/User.php` | add `roles`, `scopes`, `workUnits`; add helper methods behind service, not ad-hoc scattered checks; preserve existing `isAdmin/canAccessModule/canVerifyReports` legacy behavior |
| `app/Models/AuditLog.php` | allow additive fields/casts; preserve existing behavior |

## 4. Seed / Catalog Draft

Idempotent seeders:

- `RoleSeeder`: ensure system roles (`admin`, `petugas` existing; add approved new roles). Never delete existing roles.
- `PermissionSeeder`: upsert by `slug` from `PermissionCatalog`.
- `RolePermissionSeeder`: attach default bundles by role; idempotent sync without removing unapproved custom grants unless explicitly specified.

`PermissionCatalog` should be code-defined (single source) with groups:

- `dashboard.*`
- `users.*`, `roles.*`, `permissions.*`, `audit.*`
- `master.*` (resource-level)
- `requests.*`, `verification.*`, `bast.*`, `distributions.*`, `assets.*`, `stock.*`, `procurements.*`
- `reports.opt.*`, `reports.dpi.*`, `reports.area.*`, `reports.period.*`
- `iso.*`
- `settings.*`

## 5. Backfill / Reconciliation Commands (dry-run first)

| Command | Default mode | Writes DB | Notes |
|---|---|---:|---|
| `authz:backfill-roles` | dry-run | only with `--apply` | upsert roles/assignments; audit summary |
| `authz:backfill-permissions` | dry-run | only with `--apply` | upsert catalog; idempotent |
| `authz:backfill-user-access` | dry-run | only with `--apply` | map legacy role/module/can_verify_reports; conservative petugas mapping |
| `authz:reconcile-user-regions` | dry-run | never creates regions | report matched/ambiguous/unmatched/empty |
| `authz:backfill-user-scopes` | dry-run | only with `--apply --only-matched` | create scope rows only for exact matches |
| `authz:parity-report` | read-only | no | compare legacy vs RBAC/SBAC decisions |

All commands must emit a report file path and summary counts. No silent writes.

## 6. Feature Flags (config, reserved)

```php
// config/authorization.php (proposed, not created yet)
return [
    'rbac_enabled' => false,
    'rbac_enforce' => false,
    'sbac_enabled' => false,
    'sbac_enforce' => false,
    'legacy_fallback' => true,
    'audit_denials' => false,
];
```

Default posture: **new tables readable only by explicit tooling; runtime behavior unchanged**.

## 7. Test Plan (minimum before any enforcement)

- Migration tests: fresh SQLite migrate; additive columns/tables exist; rollback safe for new tables.
- Seed idempotency: running seeders twice produces no duplicates/errors.
- Legacy compatibility: existing admin/petugas behavior unchanged with flags off.
- Backfill dry-run: no writes; report generated.
- Backfill apply: idempotent; no fake regions; ambiguous text not auto-assigned.
- Audit: role/scope assignment events recorded.
- Regression: `ProfileUpdateTest`, `SecurityRemediation911DTest`, user/master/verification related tests selected by affected area.

## 8. Execution Order After Approval

1. Confirm Phase 1/2 decisions in writing.
2. Create additive migrations only.
3. Run tests/migrations in dev/test environment (no destructive commands).
4. Add models/relations/catalog/seeders.
5. Add dry-run backfill/reconciliation commands.
6. Run parity report on real data snapshot/staging-approved environment.
7. Only then begin Phase 3B dual-read/dual-write integration behind flags.

## 9. Decision Checklist (copy/paste for approval)

Please reply with explicit decisions:

1. **Admin mapping:** all current `admin` -> `super_admin`? or split?
2. **Petugas mapping:** default conservative compatibility role? no auto-guess POPT/Penyuluh?
3. **Scope:** multi-scope allowed? descendant included by default? POPT/Penyuluh must have active scope?
4. **Master Data delegation:** which role(s) manage which master resources?
5. **ISO positions:** domain attributes only, or also assignable RBAC role/bundles?
6. **SBAC strict wave 1:** permohonan/verifikasi/pelaporan/assets/BAST - which first?
7. **Direct user permission overrides:** allowed or role-only?
8. **Audit storage:** extend `audit_logs` or separate `authorization_audit_logs`?
9. **Include `user_work_units` in Phase 3A?** yes/no.
10. **Approval to start Phase 3A implementation?** yes/no.