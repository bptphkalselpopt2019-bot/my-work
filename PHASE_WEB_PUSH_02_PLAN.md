# PHASE WEB PUSH 02 PLAN — Additive Browser Notification Transport

**Project:** SIM-BPT  
**Workspace:** `E:\WEBApp\sim-bpt`  
**Date:** 2026-11-30  
**Mode:** Planning/design only — **NO code, migration, DB, dependency, config, `.env`, deployment, or service-worker changes made**  
**Status:** **DRAFT FOR APPROVAL**. Implementation may start only after the approval gates in section 12 are signed off.  
**Basis:** read-only inventory of the current notification infrastructure plus the existing additive/flag-gated conventions used by the RBAC/SBAC work.

## 1. Goal

Define a safe, additive, reversible Web Push capability that can eventually deliver existing SIM-BPT notifications to opted-in browsers **without changing authorization, permission, workflow, or notification-generation behavior**.

Phase 2 scope is limited to:

- A dedicated per-user browser subscription store.
- Explicit per-device opt-in/opt-out UX.
- VAPID-based push delivery through a queued, fail-soft channel.
- A minimal service worker for `push` / `notificationclick` handling.
- Feature flags that keep the entire path disabled by default.
- Tests and a staged rollout procedure.

Out of scope for Phase 2:

- Changing which events create notifications.
- Changing `users.role`, `users.access_modules`, `users.can_verify_reports`, RBAC/SBAC flags, or authorization logic.
- Offline/PWA caching, background sync, push payload rich media, or notification action buttons.
- Admin broadcast/compose UI.
- Service-worker-based authentication or token refresh.
- Removing or replacing the existing tab-only browser notification behavior.

## 2. Hard Constraints

- **Approval required before any implementation** for: PHP dependency, migration/table, VAPID env/config, service worker, and rollout flags.
- **Additive only.** No drop/rename of existing columns/tables. The only new table proposed is `push_subscriptions`.
- **No destructive DB commands.** No `migrate:fresh`, `db:wipe`, `truncate`, or mass delete/update.
- **No `.env` edit.** Only `.env.example` placeholders may be proposed after approval.
- **No fake users/regions/assignments/subscriptions in real databases.** Tests may use the existing isolated test database and factory conventions only.
- **Backend authoritative.** Browser permission state is advisory; the server validates ownership, flags, and payload safety.
- **Fail-soft delivery.** Push failure must never roll back or block a business transaction.
- **No sensitive payloads.** Notifications carry a sanitized title, short body, same-origin URL, and type only — no credentials, tokens, document contents, or unrestricted personal data.
- **HTTPS only** outside local development. The service worker must be same-origin with scope `/`.
- **No runtime flag is enabled in this planning phase.**

## 3. Current Baseline and Integration Points

The following is the factual baseline from the read-only inventory. It is not a proposed change.

### 3.1 Existing notification storage and creation

- `app_notifications` is created in `database/migrations/2026_11_04_000001_create_sim_bpt_tables.php:263-272` with `user_id`, `title`, `message`, `type`, `link`, `is_read`, and timestamps. There is currently no dedicated `[user_id, is_read]` index.
- `app/Models/AppNotification.php:8-22` casts `is_read` to boolean and defines `user()`.
- `app/Support/Notify.php:10-23` is the single creation helper: `Notify::send(?int $userId, string $title, string $message, string $type = 'info', ?string $link = null)`. It no-ops for null/zero user and writes exactly the fields above. `Notify::admins()` at `:25-31` fans out to active legacy admins.
- Common call sites include:
  - Controllers: `BastController.php:136-141,193-199,240-246`, `VerificationController.php:205,262,297,330`, `PesticideRequestController.php:366`, `IsoInternalAuditController.php:665-670`, `IsoNonconformityController.php:683-688`.
  - Service: `app/Services/StockService.php:525-531`.
  - Scheduled commands: `NotifyIsoDeadlines.php:20-75`, `NotifyStockThresholds.php:23-93`, `NotifyBrigadeDeadlines.php:30-136`, registered daily at 08:00 with `withoutOverlapping()` in `routes/console.php:11-21`.
- Several notification writes happen inside `DB::transaction(...)` and are paired with `last_*_notification_at` dedupe columns. Therefore any push dispatch must be **after commit**, not inline inside the transaction.
- `audit_logs` exists separately (`2026_11_04_000001_create_sim_bpt_tables.php:274-285`) and was extended additively by `2026_11_27_000007_extend_audit_logs_for_authorization.php:11-20`. Web Push Phase 2 should not redefine audit semantics; delivery failures may use ordinary logging, while any future audit-event use must follow `App\Support\AuditLogger.php:12-42`.

### 3.2 Existing notification read/UI behavior

- `app/Http/Middleware/HandleInertiaRequests.php:44-46,71-74` shares the latest 8 notifications and unread count to Inertia.
- `app/Http/Controllers/NotificationController.php:10-23` enforces strict ownership (`abort_unless($notification->user_id === $request->user()->id, 403)`) for mark-read actions. Routes are `POST /notifikasi/baca-semua` and `POST /notifikasi/{notification}/baca` at `routes/web.php:211-212`.
- UI components:
  - `resources/js/components/sim/notification-bell.tsx:16-132` — bell dropdown, type dots, mark-all-read, per-item read links.
  - `resources/js/hooks/use-notification.ts:14-62` — detects newly seen unread IDs and calls `showBrowserNotification(...)` for at most 3 items.
  - `resources/js/lib/browser-notifications.ts:3-74` — **tab-only** browser Notification API, gated by `localStorage` key `notif.browser_enabled`, suppressed when the tab is visible/focused, using `/favicon.svg` for icon/badge. There is no service worker registration.
  - `resources/js/hooks/use-browser-notifications.ts:11-49` — permission/enable state hook.
  - `resources/js/pages/settings/notifications.tsx:18-175` — settings page with channel, browser, and type sections. Lines `156-163` explicitly warn that notifications when the browser is fully closed require Web Push/service worker and are “not enabled yet”.
  - i18n text confirming this limitation: `resources/js/hooks/use-i18n.ts:70-82` (ID) and `:436-448` (EN).
- Web Push should be an **additional transport** beside this behavior, not a replacement. The existing tab-only suppression should remain for foreground tabs where applicable.

### 3.3 Auth, routes, and conventions

- Authentication is `web` guard via Laravel/Fortify (`config/fortify.php:18`).
- Most application routes are inside `Route::middleware(['auth'])->group(...)` at `routes/web.php:58`; notification routes at `:211-212` follow that pattern.
- Settings routes are grouped at `routes/settings.php:8-29`; `settings/notifications` is currently `Route::inertia('settings/notifications', 'settings/notifications')` named `settings.notifications.edit` at `:15`. `settings/security` uses `RequirePassword` and `settings/password` uses `throttle:6,1`, giving precedent for sensitive endpoint protection.
- Current-user idiom is `$request->user()` in controllers; strict ownership comparison plus 403 is already used in `NotificationController.php:12`.
- Middleware aliases (`role`, `module`, `permission`, `iso.position`) are registered in `bootstrap/app.php:53-58`. Web Push subscription endpoints need only `auth` plus throttling; they must not add new role/permission requirements during Phase 2.
- URL style is Indonesian slugs for business routes and existing English `/settings/...` for settings. Route names are dotted (`notifications.read-all`, `settings.notifications.edit`).

### 3.4 Dependencies, config, and secrets conventions

- `composer.json:11-32`: PHP `^8.3`, Laravel `^13.17`, Inertia Laravel `^3`, Fortify `^1.37.2`, Wayfinder `^0.1.14`; dev tools include Pest `^5.3`, pest-plugin-laravel `^5.0`, Pint, Larastan. `sort-packages: true` at `:111`.
- `package.json:5-13` uses `vite-plus` (`vp build`, `vp check`, `vp test run`, `tsc --noEmit`); no PWA/push package is present.
- No `minishlink`, `web-push`, `webpush`, `notification-channels`, `vapid`, or PWA dependency exists in `composer.lock` or `package-lock.json`.
- Config files are plain `return [ ... ]` with `env(...)` defaults. Default-off flag precedent: `config/authorization.php:5-22`. Security header precedent: `config/security.php:20-23` (CSP currently allows `'self'`, inline scripts/styles, `blob:`, and `connect-src 'self'`). Queue default is `database` (`.env.example:78`).
- `.env.example` and `.env.production.example` are tracked; actual `.env` files are ignored (`.gitignore:16-18`). Production example already directs credentials to a secret manager (`.env.production.example:101-111`). No `WEB_PUSH_*` keys exist today.
- Generated Wayfinder route/action artifacts are ignored (`.gitignore:11-13`); if new routes are added after approval, generated artifacts should be regenerated locally and not committed as a source change unless the owner approves otherwise.

### 3.5 Existing PWA/service-worker/VAPID assets

None found in application code:

- No `sw.js`, service-worker registration, `pushManager.subscribe`, VAPID key, `config/webpush.php`, `push_subscriptions` table, web-push dependency, PWA plugin, or `manifest.webmanifest`.
- `public/` contains only `build/`, `.htaccess`, icons, `index.php`, `robots.txt`, and a Vite build manifest. `public/build/manifest.json` is a Vite asset manifest, not a PWA manifest.
- `resources/views/app.blade.php:29-36` includes icons and `@vite(...)` only.
- `vite.config.ts:10-30` contains Inertia/React/Tailwind/Wayfinder/fonts plugins; `:42-47` configures JS tests. No PWA plugin.

### 3.6 Test conventions

- Pest Feature tests extend `Tests\TestCase` with `RefreshDatabase` (`tests/Pest.php:17-19`). A global before-each disables Inertia page-existence checks and calls `withoutVite()` (`:24-27`).
- `phpunit.xml:20-31` uses SQLite `:memory:`, `CACHE_STORE=array`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array`.
- Notification test precedents: `tests/Feature/BrigadeOperationalAlertsTest.php:86-114` (artisan command plus `assertDatabaseHas('app_notifications', ...)`), `:144-172,202,270` (repeat suppression), `tests/Feature/IsoInternalAuditTest.php:255-294`, `tests/Feature/StockLedgerTest.php:164-168`.
- `Notification::fake()` precedent for Laravel mail notifications exists in `tests/Feature/Auth/PasswordResetTest.php:19-53`.
- Settings/auth test precedent: `tests/Feature/Settings/SecurityTest.php:8-31,33-68` using `actingAs`, `withSession`, `assertInertia`, and config flag toggling.
- JS test precedent near the notification hook: `resources/js/hooks/ui.test.tsx:118-153`.

## 4. Proposed Additive Schema

### 4.1 `push_subscriptions`

**Migration:** `YYYY_MM_DD_HHMMSS_create_push_subscriptions_table.php`, following the existing anonymous-migration convention with explicit `up()` / `down()`.

| Column | Type | Null | Default | Notes |
|---|---|---:|---|---|
| `id` | bigint PK | no |  | |
| `user_id` | foreignId | no |  | constrained `users`, `cascadeOnDelete` |
| `endpoint` | string(2048) | no |  | full push endpoint URL; unique |
| `public_key` | string(512) | no |  | `p256dh` key, encrypted at rest |
| `auth_token` | string(512) | no |  | browser auth secret, encrypted at rest |
| `content_encoding` | string(30) | yes | `aes128gcm` | reported by client; allowlist `aes128gcm` / `aesgcm` |
| `device_label` | string(120) | yes | null | sanitized plain text |
| `user_agent` | string(512) | yes | null | truncated |
| `is_active` | boolean | no | true | opt-out soft flag; no delete in Phase 2 |
| `last_used_at` | timestamp | yes | null | last successful delivery |
| `last_failed_at` | timestamp | yes | null | last delivery failure |
| `failure_count` | unsigned smallint | no | 0 | reset on success; deactivate at configured threshold |
| timestamps |  |  |  | |

**Indexes/constraints:**

- `foreignId('user_id')->constrained()->cascadeOnDelete()`.
- `unique(['endpoint'])`.
- `index(['user_id', 'is_active'])`.
- `index(['is_active', 'last_failed_at'])` for cleanup/maintenance selection.

**Lifecycle:**

- Subscribe is idempotent by `endpoint`: if the same endpoint exists for the same user, reactivate it and refresh keys/metadata; if it belongs to another user, reject without revealing ownership details.
- Enforce `max_subscriptions_per_user` (proposed default `10`) before creating new rows.
- Unsubscribe sets `is_active=false` for that user's subscription; it does not delete audit-visible history.
- A dedicated maintenance command may deactivate endpoints after repeated `410 Gone` / `404 Not Found` or after the failure threshold. No physical delete in Phase 2 without separate approval.
- Because the encrypted casts depend on `APP_KEY`, an `APP_KEY` rotation requires an approved re-subscribe/re-encrypt procedure. This must be documented before rollout.

**Rollback:** the migration `down()` drops only `push_subscriptions`. No existing table is touched.

## 5. Proposed Configuration and Secrets

### 5.1 `config/webpush.php` (new, additive)

| Key | Default | Purpose |
|---|---|---|
| `enabled` | `false` | global kill switch |
| `subscribe_ui_enabled` | `false` | show opt-in UI / register service worker |
| `delivery_enabled` | `false` | enqueue/send push payloads |
| `test_endpoint_enabled` | `false` | allow “send test notification” control |
| `vapid.subject` | `null` | `mailto:` team alias or canonical HTTPS URL |
| `vapid.public_key` | `null` | exposed to browser subscription code only |
| `vapid.private_key` | `null` | secret; never exposed to frontend or logs |
| `queue.connection` | `config('queue.default')` | delivery queue connection |
| `queue.name` | `notifications` | queue name |
| `max_payload_bytes` | `4096` | conservative cap before encryption overhead |
| `max_subscriptions_per_user` | `10` | abuse prevention |
| `inactive_after_failures` | `5` | deactivation threshold |
| `endpoint_host_allowlist` | `[]` | optional push-service host allowlist after approval |
| `allowed_event_types` | `[]` | no event types pushed until explicitly listed |

All flags default to `false`. No flag is enabled in this planning phase.

### 5.2 `.env.example` additions (proposal only)

```dotenv
WEB_PUSH_ENABLED=false
WEB_PUSH_SUBSCRIBE_UI_ENABLED=false
WEB_PUSH_DELIVERY_ENABLED=false
WEB_PUSH_TEST_ENDPOINT_ENABLED=false

WEB_PUSH_VAPID_SUBJECT=
WEB_PUSH_VAPID_PUBLIC_KEY=
WEB_PUSH_VAPID_PRIVATE_KEY=
```

**Hard rule:** no real value is written to `.env` in this phase. VAPID keys are generated only after approval and stored in the deployment secret manager. The private key must never enter version control, logs, Inertia props, error reports, or push payloads. `subject` should use a stable team alias, not an individual's personal mailbox, unless explicitly approved.

## 6. Proposed Dependency Decision

Two implementation routes are possible:

| Option | Pros | Cons |
|---|---|---|
| `minishlink/web-push` | Low-level, explicit VAPID + encryption control; we own the schema and queue job; transport can sit behind our own interface | Slightly more code; careful key/config handling required |
| `laravel-notification-channels/webpush` | Laravel Notification channel idiom; smaller integration code | Adds a package with its own subscription model/config conventions; may duplicate our schema; app notifications are currently plain Eloquent rows, not Laravel Notification objects |

**Recommendation:** use `minishlink/web-push` (or the currently approved equivalent) with our own `push_subscriptions` table, a `WebPushTransport` interface, and a queued delivery job. Rationale: the table remains first-class in our schema, the transport is isolated for testing, and no package-owned model/config becomes part of the authorization surface.

**Approval required:** exact package and version before `composer require`, plus permission to update `composer.lock`. No install in this phase.

## 7. Proposed Backend Design

### 7.1 Models and services

- `App\Models\PushSubscription` — Eloquent model with encrypted casts for `public_key` and `auth_token`, scopes for active subscriptions, and no mass-assignment of `user_id` from request input.
- `App\Contracts\WebPushTransport` — thin interface so tests can fake delivery without real VAPID/cURL calls.
- `App\Services\WebPush\WebPushService` — single entry point for:
  - `isConfigured()`: all VAPID values present and `enabled=true`.
  - `subscribe(User $user, array $payload): PushSubscription`.
  - `unsubscribe(User $user, int $subscriptionId): void`.
  - `sendToUser(User $user, array $notification): void`.
  - `buildPayload(AppNotification $notification): array` with title/body/link sanitization and type allowlist.
- `App\Jobs\SendWebPushNotification` — queued on `config('webpush.queue.name')`, retry-limited, fail-soft; never re-throws into the request lifecycle or business transaction.
- `App\Console\Commands\PruneStalePushSubscriptions` — optional maintenance command that deactivates repeated failures; no physical delete in Phase 2.
- VAPID key generation: use the approved package's generator in a one-off local command only after approval. Output goes to the secret manager, not to the repository or a committed file.

### 7.2 Routes and controllers

Add to `routes/settings.php` inside the existing `auth` group, with CSRF from the `web` group and explicit throttling. Proposed names use the existing dotted convention.

| Method | Route | Name | Purpose |
|---|---|---|---|
| `GET` | `/settings/notifications/push/vapid-public-key` | `settings.notifications.push.vapid-key` | public VAPID key only; 404/204 when disabled/unconfigured |
| `POST` | `/settings/notifications/push/subscriptions` | `settings.notifications.push.subscriptions.store` | create/reactivate own subscription |
| `DELETE` | `/settings/notifications/push/subscriptions/{subscription}` | `settings.notifications.push.subscriptions.destroy` | opt out one own subscription |
| `DELETE` | `/settings/notifications/push/subscriptions` | `settings.notifications.push.subscriptions.destroy-all` | opt out all own subscriptions |
| `POST` | `/settings/notifications/push/test` | `settings.notifications.push.test` | optional test notification, flag-gated |

A separate `/settings/notifications/push` Inertia page is **not** proposed; the settings section should be added to the existing `settings/notifications` page (`resources/js/pages/settings/notifications.tsx`) and receive only the minimum props/flag state needed.

Ownership rules:

- A user may only create, read status for, and unsubscribe their own subscriptions.
- Endpoint uniqueness is global; an endpoint owned by another user is rejected with a generic validation error.
- No admin endpoint to enumerate or send to another user's devices in Phase 2.
- `RequirePassword` is not proposed for routine opt-in; `throttle` is proposed for subscribe/test endpoints, with exact limits subject to approval.

### 7.3 Validation

- `endpoint`: required URL, max 2048, HTTPS in production, no loopback/private/link-local target, optional configurable host allowlist.
- `keys.p256dh` / `keys.auth`: required bounded strings; never logged.
- `content_encoding`: optional allowlist `aes128gcm` / `aesgcm`.
- `device_label`: optional, max 120; plain text sanitized, no HTML.
- `user_agent`: derived server-side and truncated.
- Reject malformed payloads with standard Laravel validation errors; no partial writes.
- Enforce per-user subscription cap before insert.

### 7.4 Delivery integration

- The existing notification creation path and `Notify::send()` call sites remain unchanged in behavior.
- After approval, add a hook **inside `Notify::send()`** that, when `delivery_enabled=true` and the event type is in `allowed_event_types`, dispatches after the surrounding transaction commits (for example via `DB::afterCommit(...)`). This avoids phantom pushes for rolled-back business actions and avoids touching every controller/command call site.
- The job sends one sanitized payload per active subscription belonging to the recipient.
- Payload rules:
  - `title`: bounded, plain text.
  - `body`: `AppNotification.message` stripped of tags and truncated conservatively.
  - `url`: same-origin relative path only; reject/normalize external or malformed links.
  - `type`: included for client-side tagging only; used with `allowed_event_types`.
  - No file contents, names, tokens, endpoint URLs, or encryption keys in payload.
- `410 Gone` / `404 Not Found` marks the subscription inactive; transient failures increment `failure_count`.
- Delivery failures are logged at `warning` level with subscription ID and exception class only — never key material, endpoint tokens, or payload body.
- `dispatch` is a no-op when `enabled` or `delivery_enabled` is false, VAPID is unconfigured, or the event type is not allowed.
- Tests must explicitly opt in to any push behavior; default test config remains fully disabled.

## 8. Proposed Frontend Design

### 8.1 Settings UX

- Extend `resources/js/pages/settings/notifications.tsx` additively with a Web Push subsection under the existing browser-notification area.
- Show one of: unsupported / permission denied / permission default / push active / push inactive / disabled by administrator.
- Keep current localStorage-based tab notifications intact; present Web Push as “notifications when the tab or browser is closed”.
- Only request `Notification.requestPermission()` from an explicit user click. No prompt on page load.
- After permission is granted, call `navigator.serviceWorker.register('/sw.js', { scope: '/' })`, await `navigator.serviceWorker.ready`, then `registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: <public VAPID key> })`.
- POST the resulting `subscription.toJSON()` payload to the backend; show inline success/error state.
- Provide `Aktifkan Web Push`, `Nonaktifkan Web Push`, and optional `Kirim notifikasi uji` controls, all disabled when the relevant flag is off, VAPID is unconfigured, or permission is denied.
- Add i18n keys alongside the current `notifications.browser.*` entries; update the existing closed-browser note only after approval so it no longer says Web Push is unavailable.
- Registration must be gated by `web_push.subscribe_ui_enabled` and browser support. If the flag is later turned off, the UI hides controls and does not register/update the worker.

### 8.2 Service worker

**Asset:** `public/sw.js` (or a Vite-built equivalent if approved), scope `/`, served same-origin with `Cache-Control: no-cache`.

Responsibilities:

- `install`: `self.skipWaiting()`.
- `activate`: `clients.claim()`; no offline cache in Phase 2.
- `push`: parse JSON payload, show notification with title/body/icon/tag/data.url; fallback to a generic notification on invalid JSON.
- `notificationclick`: close notification, focus an existing same-origin client if available, otherwise `clients.openWindow(data.url)`.
- Validate `data.url` starts with `/` and is same-origin before opening.

Constraints:

- Compatible with current CSP (`script-src 'self'`; no third-party scripts).
- No third-party assets, no notification action handlers, no background sync, no cache storage.
- Rollback must include an approved way to unregister or replace an already-installed worker; disabling flags alone stops new pushes but does not remove an installed worker.

## 9. Test Strategy

### 9.1 Automated (Pest/Feature)

New `tests/Feature/WebPushSubscriptionTest.php` should cover:

- Auth is required for every push endpoint.
- VAPID public-key endpoint exposes only the public key and returns 404/204 when disabled or unconfigured.
- Subscribe is idempotent by endpoint and reactivates the same user's inactive row.
- Cross-user endpoint reuse is rejected without revealing ownership.
- Per-user subscription cap is enforced.
- Unsubscribe one/all only affects the authenticated user's rows.
- Malformed endpoint/keys/encoding/label payloads are rejected.
- Flags off means no dispatch and no send, including when `app_notifications` rows are created by existing flows.
- `Notify::send()` dispatch is after commit: a rolled-back transaction produces no queued job.
- Queued job handles `410` / `404` by deactivating the subscription and increments failure count on transient errors.
- Existing `app_notifications` creation/read behavior is unchanged with push flags off.
- Transport is faked through `WebPushTransport`; no real VAPID/network call in tests.

Because `phpunit.xml:30` sets `QUEUE_CONNECTION=sync`, tests should use `Queue::fake()` / `Bus::fake()` where asserting dispatch behavior. Config flags should be set per test and reset by the global test setup conventions.

### 9.2 JS tests

Add/extend a test near `resources/js/hooks/ui.test.tsx` for:

- Unsupported/denied/default/granted/subscribed/inactive state rendering.
- No permission prompt on mount.
- Subscribe/unsubscribe calls and inline error handling.
- Disabled controls when flags/props are off.

### 9.3 Manual browser checklist

- Browser without permission: no prompt on load; explicit click prompts.
- Denied permission: UI explains how to re-enable; no API error spam.
- Subscribe: one row per endpoint; repeated subscribe does not duplicate.
- Test notification: visible notification; click opens the intended same-origin URL or focuses the tab.
- Unsubscribe one/all: no further delivery to that endpoint.
- Service worker update does not clear app data or introduce offline caching.
- No console errors; no sensitive data in notification body; no private key in DevTools network/props.
- HTTPS behavior verified outside localhost.

## 10. Rollout and Rollback

### 10.1 Staged rollout (each stage needs approval)

0. **Current stage:** planning only; no dependency, migration, env value, config, SW, or runtime change.
1. **Schema/config only** — additive migration, config, `.env.example` placeholders, service worker asset present; all flags `false`; UI hidden and worker not registered.
2. **Internal opt-in** — `subscribe_ui_enabled=true` for internal test accounts only; no delivery.
3. **Test delivery** — `test_endpoint_enabled=true` and `delivery_enabled=true` for internal accounts; verify queue, after-commit behavior, cleanup, and UI.
4. **Broader opt-in** — enable opt-in UI for all users; delivery remains limited to `allowed_event_types`.
5. **General availability** — add further notification event types only after monitoring confirms low failure rate.

### 10.2 Operational safety

- Run `php artisan migrate` only (additive). No seeder, backfill, or destructive command is required for Phase 2.
- Queue worker must be running on the chosen queue before delivery is enabled.
- Monitor `failed_jobs`, `failure_count`, `last_failed_at`, and 410/404 rate.
- Rollback sequence:
  1. Set all `WEB_PUSH_*` flags to `false`.
  2. Hide UI/registration and deploy an approved worker unregister/no-op update if an installed worker must be retired.
  3. Leave subscription rows intact unless a full rollback is explicitly approved.
  4. Run the migration `down()` only with separate approval; it drops only `push_subscriptions`.
- Disabling flags must not delete subscriptions, alter `app_notifications`, or affect existing workflows.

## 11. Security and Privacy Notes

- VAPID private key is a deployment secret; public key is the only key exposed to the browser.
- Subscription keys are encrypted at rest via Laravel encrypted casts; `APP_KEY` rotation needs an approved re-subscribe procedure.
- Endpoint URLs can contain opaque tokens: do not log them, display them raw, or include them in audit metadata.
- Validate push-service endpoints against HTTPS, non-private addresses, and an optional host allowlist before storing.
- Rate-limit subscribe/test endpoints and cap subscriptions per user to prevent storage abuse.
- `allowed_event_types` starts empty; no production event is pushed until the owner approves the list.
- Payload body is sanitized/truncated and URL is same-origin only; sensitive workflow detail stays in the in-app notification list, not the browser push.
- No push-based authentication, session refresh, or privileged action handling in the service worker.

## 12. Approval Gates

Implementation must not begin until the owner explicitly approves:

1. **Dependency**: exact PHP package/version and whether `composer.lock` may be updated.
2. **Schema**: `push_subscriptions` columns, indexes, encrypted casts, no-delete lifecycle, and `APP_KEY` rotation procedure.
3. **Secrets**: VAPID key generation method, `subject` value, and secret-storage location.
4. **Config/flags**: flag names, defaults, subscription cap, failure threshold, and default-off rollout sequence.
5. **Service worker**: asset path, scope `/`, registration/unregister code, cache headers, and CSP compatibility.
6. **Endpoints**: routes, ownership rules, validation, throttling, and host allowlist policy.
7. **Notification events**: which existing event types, if any, may enter `allowed_event_types` in stage 3+.
8. **Deployment**: queue connection/name, worker owner, monitoring owner, and HTTPS precondition.

## 13. Deliverables After Approval

- Additive migration, model, and maintenance command.
- Config file plus `.env.example` placeholders only; no real `.env` value committed.
- Transport interface, service, queued job, and no-op-safe after-commit hook in `Notify::send()`.
- Authenticated subscription endpoints with ownership and throttling.
- Additive settings UI section, i18n strings, and VAPID public-key delivery.
- Service worker plus registration/unregister helper.
- Pest feature tests, JS tests, and manual browser checklist results.
- Updated phase status document with verification counts and rollout evidence.

## 14. Open Questions for Owner

- Which dependency option is approved: `minishlink/web-push` or the Laravel notification-channel package?
- What should `WEB_PUSH_VAPID_SUBJECT` be (recommended: a team alias such as `mailto:...`)?
- Should push endpoints be restricted to a host allowlist, or only HTTPS + non-private address checks?
- Which notification `type` values are allowed in early rollout (recommended: start with a very small explicit list)?
- Which queue/worker and monitoring owner should be used?
- Is browser support limited to Chromium-based browsers initially, or should Firefox behavior be included in stage 3 acceptance?

## 15. Current Status

- Planning document created/updated; no implementation performed.
- No dependency installed or `composer.lock` changed.
- No migration created.
- No `.env` or `.env.example` changed.
- No VAPID key generated.
- No service worker created or registered.
- No runtime flag changed; all authorization and proposed push flags remain OFF/dev-default.
- No database touched by this phase.
- No fake users, regions, assignments, notifications, or subscriptions created.
