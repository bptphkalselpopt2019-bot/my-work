# TAHAP 9.11D — Security Remediation Report

| Item | Nilai |
|---|---|
| Tanggal | 2026-11-26 |
| Ruang lingkup | `9.11D.1` + `9.11D.2` + `9.11D.3` (SEC-C-01 s/d SEC-C-15) |
| Workspace | `E:\WEBApp\sim-bpt` (bukan Git repository) |
| Diff authority | Manifest SHA-256 `%TEMP%\simbpt-911d-manifest-before.txt` vs `%TEMP%\simbpt-911d-manifest-final.txt` |
| Laporan sebelumnya | `TAHAP_9_11C_SECURITY_AUDIT_REPORT.md` (verdict 9.11C = **FAIL** untuk production readiness) |
| Status 9.11D | **SELESAI — PASS WITH WARNINGS** |
| Production readiness | **CONDITIONAL**: siap dideploy setelah gate produksi pada `DEPLOYMENT_CHECKLIST.md` dijalankan di environment target |

## 1. Ringkasan Eksekutif

| Paket | Status | Catatan |
|---|---|---|
| 9.11D.1 — P0 / blocker produksi | **PASS** | Lockfile patched & audit bersih, kredensial demo dihapus dari UI/seeder, storage sensitif privat, template profil produksi, session revocation teruji |
| 9.11D.2 — P1 / hardening | **PASS** | Otorisasi per-objek ISO, respons forgot-password seragam + throttle, active-user check, devtools dibatasi & retensi log, negative tests |
| 9.11D.3 — P2 / hygiene | **PASS WITH WARNINGS** | Raw SQL & `dangerouslySetInnerHTML` dihapus, upload/put dicek, work-form path diperbaiki, sebagian besar UI backlog ditutup; `P2-08` diterima sebagai keputusan desain dan `P2-09` hanya terverifikasi pada level token (bukan axe/Lighthouse) |

Tidak ada secret yang dirotasi, tidak ada kredensial akun existing yang diubah, dan `.env` lokal tidak disentuh. Semua nilai sensitif dalam laporan ini diredaksi.

---

## 2. Baseline dan Artefak Integritas

| Artefak | Baseline 9.11D | Akhir 9.11D |
|---|---|---|
| Manifest | 1.039 entri SHA-256 | 1.061 entri SHA-256 |
| `database/database.sqlite` | `33219FED9F75C951691A44337C43227A867C3839E76E2FD10BBDE299261F46E8` | `1ABCD445532C8AC0FAA23168296D2E56A6D1FE717F299D65B773672CDCE06602` |
| `storage/logs/laravel.log` | `3E23851E4075730255D3E1F7F52ED9623DB14515EA09610BB744D218919E6A34` | `F3116ABF3467CA8A1FB07F89F7BA47D05CAA547716FA819DE2DE3141551D83AB` |
| `.env` lokal | `FE58C1649B441B78D5B4DB7A16571E0F92CD680989A21B50AD4FA3E026F3C7B6` | **tidak berubah** |

Selisih manifest: **99 path mengalami perubahan hash**, **22 path baru**, **0 path hilang**. Dari 22 path baru, 21 merupakan artefak remediasi yang memang ditambahkan (termasuk laporan ini dan `scripts/check-contrast.mjs`); satu entri (`, $r[c], PHP_EOL; }`) adalah file stray tanpa ekstensi yang sudah ada sejak 2026-11-25 dan dilewati generator baseline karena tidak berekstensi — bukan dibuat oleh remediasi ini.

Perubahan hash DB dan log **bukan** perubahan data aplikasi:
- `SESSION_DRIVER=database` dan aplikasi lokal `https://sim-bpt.test/` tetap aktif; setiap request menulis baris session baru (84 → 87 selama verifikasi).
- `users` tetap 11, `audit_logs` 102, `iso_personnel` 6, `must_change_password=true` 6, 2FA secret 0, seluruh hash password berawalan `$2y$12$`; `PRAGMA integrity_check = ok`.
- Log bertambah karena request verifikasi; tidak ditemukan string `123456` maupun `admin@admin.com` di `laravel.log`/`browser.log`.
- Akun existing di DB **tidak** disentuh; tidak ada rotasi secret.

---

## 3. 9.11D.1 — P0 / Blocker Produksi

### D.1.1 Dependency patched (SEC-C-01)
- `composer update ... --with-all-dependencies --no-scripts --no-interaction` → `EXIT=0`.
- Versi akhir: `laravel/framework 13.44.1`, `symfony/http-foundation 8.1.12`, `web-auth/webauthn-lib 5.3.17`.
- `composer audit --locked --format=json` → `EXIT=0`, `{ "advisories": [], "abandoned": [], "filter": [], "cooldown": [] }` (`%TEMP%\simbpt-911d-audit-after.json`, diulang sebagai `%TEMP%\simbpt-911d-audit-final.json`).

### D.1.2 Kredensial demo (SEC-C-02)
- `resources/js/pages/UserManagement/Auth/Login.tsx`: panel kredensial demo dihapus.
- Seeders memakai `database/seeders/Concerns/GeneratesSecureDemoUsers.php`: `Str::password(32, true, true, true, false)`, `must_change_password=true`, dan `firstOrCreate` sehingga **tidak menimpa akun existing**.
- Tidak ada string `'password' => '123456'` lagi di seeder (ditegaskan oleh test `seeders no longer hardcode the shared demo password`).
- Test: `login page does not expose demo credentials` lulus.

### D.1.3 Storage sensitif (SEC-C-03)
- `app/Support/SecureUpload.php`: satu titik masuk upload → disk `local`, gagal `store()` melempar `RuntimeException`.
- `app/Support/PrivateFile.php`: signed URL + allowlist 11 prefix, menolak traversal, path absolut, drive-qualified path, dan direktori di luar allowlist.
- Route `GET private-file` (`private.file`) berada di grup `auth, verified` dan ditambah `signed` — diverifikasi: `web → auth → verified → signed`.
- `PrivateFileController`: 403 untuk user null/inactive, 404 untuk path tidak ada, header `Cache-Control: no-store, private` + `X-Content-Type-Options: nosniff`.
- 9 controller dimigrasikan (`Procurement`, `DpiReport`, `ActivityDocumentation`, `Distribution`, `Commodity`, `BrigadeAsset`, `PesticideRequest`, `OptReport`, `Pesticide`), termasuk URL attachment dan `ImageThumbnail` (kini `local`, visibility `private`).
- 19 berkas dipindah `storage/app/public/**` → `storage/app/private/**` (8 `commodities`, 9 `derived/thumbs`, 1 `pesticides`, 1 `.gitignore`); `storage/app/public` kini hanya berisi `.gitignore`.
- `public/storage` **tidak ada**; tidak ada lagi referensi `disk('public')` di `app/`, `routes/`, maupun seeder (seeder gambar komoditas kini memakai `local` + pengecekan hasil `put()`).

### D.1.4 Profil produksi (SEC-C-04, SEC-C-11)
- Baru: `.env.production.example` (placeholder, tanpa kredensial nyata), `config/security.php`, `config/boost.php`.
- Diubah: `.env.example`, `config/logging.php` (`daily`, `LOG_DAILY_DAYS=14`), `config/inertia.php` (devtools TTL 2 jam, limit 25, redaksi key/header sensitif), `DEPLOYMENT_CHECKLIST.md`, `bootstrap/app.php`.
- `bootstrap/app.php`: trusted proxy dari `TRUSTED_PROXIES` dengan `X-Forwarded-For/Host/Port/Proto`; semua web response mendapat `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, CSP; HSTS hanya pada request HTTPS + `SECURITY_HSTS_ENABLED=true`.
- Tidak ada pemanggilan `app()->environment()` di dalam file `config/**` (menggunakan `env('APP_ENV', ...)`).
- Verifikasi override proses `APP_ENV=production`: `boost.enabled=false`, `inertia.devtools.enabled=false`, logging `daily`/14 hari. Verifikasi live `https://sim-bpt.test/login`: kelima header hadir; cookie `secure; httponly; samesite=lax`. HSTS lokal sengaja `false`.

### D.1.5 Session revocation (SEC-C-07, SEC-C-09)
- `User::invalidateSessions()` menghapus baris session (memakai nama tabel dari config, aman bila tabel belum ada) dan menghapus remember token.
- Dipakai di `ResetUserPassword`, `Settings\SecurityController`, dan `UserController` saat reset/change password, deaktivasi, dan penghapusan user.
- Test `invalidate sessions removes other sessions and remember tokens` lulus.

---

## 4. 9.11D.2 — P1 / Hardening

### D.2.1 Otorisasi per-objek ISO (SEC-C-05)
- Baru `app/Support/IsoAuthorization.php`: admin bypass, lalu user aktif + `IsoPersonnel` aktif + posisi relevan + relasi ke **objek yang diminta**; default deny.
- Diterapkan pada download/print audit, checklist evidence, NCR evidence/print, label & request form, seluruh LHU print/download, signed form, amendment, dan work form.
- `IsoTestParameterController::workForm()` kini memakai disk `local`, memvalidasi prefix `iso-17025/formulir-kerja/`, menolak `..`/backslash, dan memakai `basename()` untuk filename.
- 5 test negatif di `tests/Feature/IsoAuthorizationTest.php`: cross-account audit, posisi tidak relevan, cross-account NCR/owner mismatch, cross-account test-request/LHU, dan analyst work-form + traversal — semuanya lulus.

### D.2.2 forgot-password (SEC-C-06)
- `UniformPasswordResetLinkResponse` menggantikan binding Fortify untuk failed **dan** successful reset-link request; kedua kasus mengembalikan redirect + status generik yang identik.
- `ThrottlePasswordReset` (global web middleware, hanya untuk `password.email` dan `password.update`) memakai limiter `forgot-password` 5/menit per email+IP.
- Test: respons known vs unknown email identik; request ke-6 menghasilkan 429 — lulus.

### D.2.3 Active-user check (SEC-C-07)
- `Fortify::authenticateUsing` melakukan retrieve + validate credentials **tanpa login lebih awal** (menjaga pipeline 2FA Fortify), lalu menolak `is_active=false`.
- `EnsureUserIsActive` pada grup web: user nonaktif ter-logout dan di-redirect ke login pada request berikutnya.
- Test `deactivated users lose their session on the next request` lulus; test auth/2FA existing kembali lulus setelah perbaikan ini.

### D.2.4 Devtools & retensi log (SEC-C-08, SEC-C-10)
- Snapshot `storage/inertia-devtools` dibersihkan: **2.269 → 1 berkas** (hanya `.gitignore`).
- Inertia devtools: `enabled=false` di produksi, TTL 2 jam, limit 25, redaksi password/token/secret/api_key dan cookie/authorization/CSRF.
- Boost: `enabled=false` di produksi. Logging harian dengan retensi 14 hari.

### D.2.5 Negative tests
Lihat D.2.1 dan `tests/Feature/SecurityRemediation911DTest.php` (9 test: demo credential, seeder, forgot-password uniform + throttle, inactive user, session revocation, signed private-file + traversal/allowlist, security headers).

---

## 5. 9.11D.3 — P2 / Hygiene

### D.3.1 Raw SQL & raw HTML (SEC-C-12)
- `OptAreaRecordingController::filteredQuery()`: `orderByRaw($column.' '.$direction)` → `orderBy($column, $direction)` dengan whitelist `SORTABLE_COLUMNS`.
- `resources/js/components/sim/pagination.tsx`: tidak lagi memakai `dangerouslySetInnerHTML`; label paginator didekode untuk entity yang dikenal lalu dibersihkan dari tag.
- `resources/js/components/two-factor-setup-modal.tsx`: QR SVG dirender sebagai `<img src="data:image/svg+xml,...">` dengan `alt`, bukan HTML mentah.
- `grep dangerouslySetInnerHTML` pada `resources/js/**/*.tsx` → **0 hasil**.

### D.3.2 Upload & `Storage::put()` (SEC-C-13)
- Seluruh upload user masuk `SecureUpload::store()`; hasil `store()`/`put()` dicek dan exception bila gagal (termasuk seeder gambar komoditas).
- Nama berkas tetap hash name dari Laravel + `basename()` saat download.

### D.3.3 Work-form ISO (SEC-C-14)
Ditangani pada D.2.1: root path diperbaiki dan traversal ditolak (test traversal lulus).

### D.3.4 UI/IA/A11Y backlog B.5 (SEC-C-15)

| ID | Status | Bukti |
|---|---|---|
| P1-01 | CLOSED | `adminOnly: true` + route-map `role:admin` untuk Referensi Pengendalian OPT |
| P1-05 | CLOSED | 6 form `Brigade/Assets/Show.tsx` memakai `useForm`, `transform`, `processing`, `InputError` |
| P1-09 | CLOSED | Footer memakai `getVisiblePublicModuleLinks(user, modules)` |
| P2-01 | CLOSED | Tabel rekap memiliki wrapper `role="region"`, scroll terbatas, sticky header, petunjuk geser |
| P2-02 | CLOSED | Label eksplisit “pengurutan belum tersedia”; tidak ada header sortable palsu |
| P2-03 | CLOSED | Hard-coded color diganti token (`success`, `warning`, `info`, `danger`, `primary`, `ring`) |
| P2-06 | CLOSED | Route-map direkonsiliasi: `/serangan-opt`, `/rekapitulasi-dpi/:hazardType`, `/referensi-pengendalian` |
| P2-07 | CLOSED | Klausa ISO diberi label referensi statis, bukan metrik real-time |
| P2-08 | **ACCEPTED (OPEN)** | Tinggi dokumen panjang adalah konsekuensi tabel data; tidak ada overflow horizontal halaman. Pereduksian tinggi memerlukan pagination/redesign halaman di luar ruang lingkup remediasi keamanan |
| P2-09 | **PARTIAL** | `npm run check:contrast` mengukur 30 pasangan token (light+dark), semua ≥ 4.5:1; dua token gagal diperbaiki (`sidebar-primary-foreground`, dark `destructive-foreground`). Audit axe/Lighthouse penuh masih belum dijalankan |
| A11Y-09 | CLOSED | Status forgot-password: `role="status"`, `aria-live="polite"`, fokus berpindah |
| A11Y-10 | CLOSED | `aria-label` pada nav publik desktop & mobile |
| A11Y-11 | CLOSED | Checkbox remember diperbesar (`size-5`) + cursor pointer |
| P3-01 | CLOSED | Breadcrumb duplikat/redutan dihilangkan |
| P3-02 | CLOSED | Alias `/layanan-brigade/index` dihapus |
| P3-03 | CLOSED | Entri `/galeri` yang disabled dihapus |

Dua token yang diperbaiki pada D.3.4:
- `--sidebar-primary-foreground` → `oklch(0.2 0.03 165)` (7.15:1, sebelumnya 2.41:1).
- Dark `--destructive-foreground` → `oklch(0.985 0 0)` (9.63:1, sebelumnya 2.63:1).

### D.3.5 Kebijakan data AI pihak ketiga
- Baru `AI_THIRD_PARTY_DATA_POLICY.md`; template produksi menetapkan `OPENAI_API_KEY=` kosong kecuali ada otorisasi tertulis.

---

## 6. Hasil Verifikasi

| Pemeriksaan | Hasil |
|---|---|
| `php artisan test --compact` | **300 tests, 298 passed, 2 skipped, 3041 assertions, EXIT=0** (`%TEMP%\simbpt-911d-tests-final.log`) |
| `npm test` | 8 file, 46 test, EXIT=0 |
| `npm run types:check` | `tsc --noEmit`, EXIT=0 |
| `npm run check:contrast` | 30/30 pasangan ≥ 4.5:1, EXIT=0 |
| `php -l` semua PHP yang diubah | LINT_DONE, tanpa error |
| `composer audit --locked --format=json` | 0 advisory, EXIT=0 |
| `php artisan route:list --name=private.file -v` | `web → auth → verified → signed` |
| `php artisan config:show` (override `APP_ENV=production`) | Boost & Inertia devtools `false`, logging `daily`/14 |
| Live `https://sim-bpt.test/login` | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, CSP hadir; HSTS lokal `false` sesuai desain |
| `storage/inertia-devtools` | 2.269 → 1 berkas |
| `public/storage` | tidak ada |
| `.env` lokal | hash tidak berubah |

---

## 7. Risiko Residual dan Gate Produksi

1. **Environment target belum diverifikasi.** Config produksi diuji lewat override proses dan template; `APP_KEY`, secret manager, TLS end-to-end, dan `TRUSTED_PROXIES` nyata harus diverifikasi saat deploy (`DEPLOYMENT_CHECKLIST.md`).
2. **P2-08 tetap OPEN** oleh keputusan desain: halaman daftar panjang memakai tabel data; tidak ada overflow horizontal level halaman.
3. **P2-09 baru terverifikasi pada level token.** Belum ada axe/Lighthouse/CI accessibility scanner; penambahan dependency tidak dilakukan dalam ruang lingkup ini.
4. **Kredensial lokal existing masih dapat login di workspace lokal** sesuai instruksi; perbaikan hanya pada UI dan seeder. Tidak ada akun DB yang diubah atau dirotasi.
5. **DB hash berubah karena session aktif**, bukan karena perubahan data aplikasi. Bila diperlukan hash stabil, hentikan traffic lokal atau kecualikan tabel `sessions` dari probe.
6. **Tidak ada penetration test formal, screen reader, atau cross-browser verification.**
7. **CSP masih mengizinkan `'unsafe-inline'`** untuk script/style karena kebutuhan Inertia/Vite; dapat diperketat dengan nonce/hash pada fase terpisah.

---

## 8. Kesimpulan

Seluruh blocker 9.11D.1 dan hardening 9.11D.2 selesai dan terbukti dengan test/audit baru. 9.11D.3 selesai dengan dua catatan terbuka yang bersifat desain/cakupan alat (`P2-08`, cakupan penuh `P2-09`). Kriteria penerimaan 9.11C yang bisa dibuktikan di workspace ini telah terpenuhi; satu kriteria — verifikasi config produksi **di environment target** — tetap menjadi gate deploy.

**Verdict 9.11D: SELESAI / PASS WITH WARNINGS.** Tahap berikutnya tidak dimulai sebelum laporan ini disampaikan.
