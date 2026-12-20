# TAHAP 9.11D.5 — Final Security Reverification Report

| Item | Nilai |
|---|---|
| Tanggal | 2026-11-26 |
| Workspace | `E:\WEBApp\sim-bpt` (bukan Git repository) |
| Mode | **AUDIT ONLY — NO CODE CHANGES** |
| Ruang lingkup | Verifikasi final pasca 9.11C + 9.11D.1 + 9.11D.2 + 9.11D.3 + 9.11D.4 |
| Status eksekusi | **SELESAI** |
| Postur keamanan lokal | **PASS WITH WARNINGS** |
| Kesiapan produksi | **CONDITIONAL** — tidak ada clearance produksi; gate `DEPLOYMENT_CHECKLIST.md` wajib di environment target |
| Diff authority | Manifest SHA-256 `%TEMP%\simbpt-911d5-manifest-before.txt` vs `%TEMP%\simbpt-911d5-manifest-final.txt` |
| STOP | Dipatuhi: tidak ada remediasi, deployment, production configuration, migrasi, rotasi secret, atau phase berikutnya |

---

## 1. Ringkasan Eksekutif

Verifikasi final menemukan bahwa seluruh kontrol yang dinyatakan selesai pada 9.11C–9.11D.4 masih berfungsi pada kode terkini: `composer audit` bersih, 303 test PHP lolos (301 passed / 2 skipped / 3.049 assertion), 23/23 test keamanan gabungan lolos, 46/46 test Vitest lolos, `types:check` dan `php -l` (265 file) EXIT=0, rute privat masih `web → auth → verified → signed`, tidak ada `public/storage`, tidak ada referensi `disk('public')` di `app/`, dan data aplikasi DB tidak berubah.

Dua temuan terbuka tercatat pada tahap audit ini:

1. **D5-01 (Medium/Low, lokal)** — 19 snapshot Inertia DevTools berisi 36 nilai `csrf_token` berpanjang 40 karakter yang **tidak ter-redact**. Konfigurasi `config/inertia.php` mencantumkan `token` dan `_token`, tetapi bukan `csrf_token`; vendor melakukan pencocokan kunci eksak. DevTools nonaktif di produksi, sehingga risikunya terbatas pada environment lokal.
2. **D5-02 (Low, integritas artefak)** — tiga berkas TypeScript hasil generator Wayfinder ditimpa ulang oleh `npm test` (mtime 13:35:42–13:35:45). Tidak ada diedit manual; ekspor masih sesuai 5 method controller dan `types:check` tetap lolos. Dicatat karena manifest audit-only berubah.

Temuan lama yang tetap terbuka: **D4-02** (upload arsip ke objek asing masih diterima; menunggu keputusan workflow), CSP `'unsafe-inline'`, `P2-08`, `P2-09`, dan gate produksi yang belum dijalankan. Tidak ada regresi fungsional maupun keamanan yang teramati dari rangkaian perbaikan sebelumnya.

**Keputusan akhir:** verifikasi final **PASS WITH WARNINGS** untuk workspace lokal. Klaim production-ready **tidak dinyatakan**; status tetap **CONDITIONAL** sampai `DEPLOYMENT_CHECKLIST.md` dilaksanakan dan ditandatangani di environment target.

---

## 2. Tujuan, Mode, dan Batas Audit-Only

Tujuan 9.11D.5 adalah memastikan perbaikan 9.11C–9.11D.4 benar-benar efektif, tidak menimbulkan regresi, dan menetapkan status akhir postur keamanan. Tahap ini bukan remediasi.

Batas yang dipatuhi selama eksekusi:

- Tidak mengubah source yang ditulis manual, route, middleware, migrasi, skema, dependency, `.env`, akun, role, atau workflow.
- Tidak melakukan cleanup, refactor, hapus file, perbaikan langsung, deploy, atau konfigurasi produksi.
- Tidak melakukan destructive testing, brute-force, login interaktif, upload berbahaya, atau akses produksi.
- Tidak memutar/merotasi secret dan tidak menuliskan nilai secret lengkap ke laporan ini.
- Satu-satunya file workspace yang sengaja dibuat adalah laporan ini. Artefak bukti (`%TEMP%`) berada di luar workspace.
- Dua perubahan file yang teramati pada manifest (DB dan 3 TS generated) berasal dari traffic lokal/tooling, bukan edit manual; keduanya diungkapkan di Bagian 20–21.

Probe HTTP live sengaja **tidak** dijalankan ulang karena `SESSION_DRIVER=database` akan menulis baris sesi. Verifikasi header dan kontrol HTTP dilakukan lewat test PHP (DB `:memory:`, session `array`) dan inspeksi source/middleware.

---

## 3. Referensi Wajib yang Dibaca Lengkap

| Laporan | SHA-256 | Peran dalam verifikasi |
|---|---|---|
| `TAHAP_9_11C_SECURITY_AUDIT_REPORT.md` | `BBADE43F899D5F2CD20CAAB2333939706C216760F6E76B7EC9B0CEE11833647E` | Register SEC-C-01…SEC-C-15, kriteria penerimaan, risiko residual |
| `TAHAP_9_11D_SECURITY_REMEDIATION_REPORT.md` | `465FD775E375055EC216185B37578908A78292FC570BBF6E453FA7A1430894A9` | Status D.1–D.3, warning terbuka, gate produksi |
| `TAHAP_9_11D_4_REMAINING_SECURITY_REMEDIATION_REPORT.md` | `2C913612BA14E41A55BEEC78D71B1E203C493AA4FEE463AEF60E331D730DC799` | D4-01 FIXED/VERIFIED, D4-02 DEFERRED |
| `TAHAP_9_11B_5_FINAL_UI_UX_VERIFICATION_REPORT.md` | `2C395398CB8F261DC69752B5A8064229130A9CCFD70FC8EC63A7F25F43198DB6` | Backlog P1/P2/A11Y/P3; P2-08/P2-09 residual |
| `TAHAP_9_9_ROUND1_SYSTEM_AUDIT_REPORT.md` | `547F86F8CE8C2D7A24FD5AF72438C5F3D2611AE6FDD45F0A22F2610C1701346B` | SEC-01…SEC-05, F-1…F-10 |
| `P0_1_LHU_APPROVAL_REMEDIATION_REPORT.md` | `C55C372A4840008B13D1207394CBCECF7C86B959744F5F772D0A37A7CFEB13F6` | Penutupan bypass LHU |
| `P0_2_DPI_SERANGAN_OPT_REMEDIATION_REPORT.md` | `792FEF13AD4141BBA8171F1985DAC1B1358E3E7D0B6EE869414C64BB959C0514` | Prototipe DPI/Serangan OPT dinonaktifkan |
| `TAHAP_F10_PRODUCTION_CONFIG_AUDIT_REPORT.md` | `75F8D2CA7611C9A8E0280313F31DF3374EC43EF2DA7DF62EF3D94A6BD223A087` | Config drift produksi, rekomendasi environment |
| `DEPLOYMENT_CHECKLIST.md` | `48F6DAF471CFEEE985C79F23D0F380827AFC8C473A69B03261CABDE01CC9FB7` | Gate produksi yang masih belum dijalankan |

---

## 4. Baseline Integritas Workspace

| Artefak | Baseline 9.11D.5 |
|---|---|
| Manifest | `%TEMP%\simbpt-911d5-manifest-before.txt`, **1.063 entri** SHA-256 |
| Eksklusi manifest | `node_modules`, `vendor`, `public\build`, `storage`, `.git` |
| `database/database.sqlite` | `2E77EB28AA840C4433A561E772E970CCC1C2025CCDAAF569AFACC9648BADBFE9` |
| `.env` lokal | `FE58C1649B441B78D5B4DB7A16571E0F92CD680989A21B50AD4FA3E026F3C7B6` |
| `storage/logs/laravel.log` | `F3116ABF3467CA8A1FB07F89F7BA47D05CAA547716FA819DE2DE3141551D83AB` |
| `storage/logs/browser.log` | `C75DEBB5FD3951F34A9766DE3DDC76C847599FAE890434CFCBF2F4FD482277AE` |
| Git | tidak tersedia (`fatal: not a git repository`) |

Workspace bukan repository Git, sehingga manifest SHA-256 menjadi otoritas diff. File di dalam `storage/` tidak termasuk manifest dan diverifikasi terpisah lewat hash langsung, hitungan berkas, dan pemindaian kredensial.

---

## 5. Metode Verifikasi

| Metode | Bukti |
|---|---|
| Pembacaan source aktual: `bootstrap/app.php`, `routes/web.php`, middleware, controller, model, `app/Support`, `config/`, seeder, test | Pembacaan langsung; baris dirujuk pada bagian terkait |
| `php artisan test --compact` | `%TEMP%\simbpt-911d5-tests-final.log` |
| Test keamanan gabungan (4 file) | `%TEMP%\simbpt-911d5-security-tests.log` |
| `npm test`, `npm run types:check`, `npm run check:contrast` | `%TEMP%\simbpt-911d5-npm-test.log`, `-types.log`, `-contrast.log` |
| `composer audit --locked --format=json` | `%TEMP%\simbpt-911d5-audit.json` |
| `php -l` seluruh PHP di `app`, `tests`, `routes`, `config`, `database/seeders`, `bootstrap` | 265 file, 0 error |
| `php artisan route:list --json` dan `--name=private.file -v` | `%TEMP%\simbpt-911d5-routes.json` |
| SQLite3 **read-only** (`SQLITE3_OPEN_READONLY`) | `%TEMP%\simbpt-911d5-probe.php` |
| Override proses `APP_ENV=production` pada `config:show` | Output konsol; tidak mengubah `.env` |
| Manifest SHA-256 sebelum/sesudah | `%TEMP%\simbpt-911d5-manifest{, -before, -final}.ps1/.txt` |

`npm run build` **tidak** dijalankan pada tahap ini karena akan menulis `public/build` dan meng-regenerate artefak Wayfinder; bukti build D.4 tetap berlaku karena tidak ada perubahan source PHP/route sejak D.4.

---

## 6. Rekonsiliasi Register 9.11C

| ID | Severity 9.11C | Status akhir | Evidence ringkas |
|---|---|---|---|
| SEC-C-01 | High | **VERIFIED** | `composer audit` 0 advisory, EXIT=0 |
| SEC-C-02 | High | **VERIFIED**; akun lokal lama = ACCEPTED RISK | Tidak ada string demo di UI/seeder; seeder memakai `Str::password(32,…)` + `must_change_password=true` |
| SEC-C-03 | High (latent) | **VERIFIED** | `public/storage` absent; `PrivateFile` allowlist + signed route; 0 `disk('public')` |
| SEC-C-04 | High (deployment) | **VERIFIED parsial** | Header hadir via `AddSecurityHeaders`; target produksi masih gate |
| SEC-C-05 | Medium | **VERIFIED** | `IsoAuthorization` per-objek; D4-01 menutup celah arsip |
| SEC-C-06 | Medium | **VERIFIED** | `UniformPasswordResetLinkResponse` + throttle 5/menit; test known/unknown identik & 429 |
| SEC-C-07 | Medium | **VERIFIED** | `EnsureUserIsActive` + `Fortify::authenticateUsing` menolak nonaktif |
| SEC-C-08 | Medium/Low | **PARTIAL → D5-01** | Snapshot berkurang dari 2.269 menjadi 19; redaction belum mencakup `csrf_token` |
| SEC-C-09 | Medium/Low | **VERIFIED** | `invalidateSessions()` di reset/change/deactivate/delete; test lolos |
| SEC-C-10 | Low | **VERIFIED** | `LOG_STACK=daily`, `max_files=14`; laravel.log tidak bertambah selama audit |
| SEC-C-11 | Medium | **VERIFIED** | Boost & Inertia DevTools `false` saat `APP_ENV=production` |
| SEC-C-12 | Low | **VERIFIED** | 0 `dangerouslySetInnerHTML` di `.tsx`; order-by dinamis diganti Query Builder |
| SEC-C-13 | Low | **VERIFIED** | Upload lewat `SecureUpload::store()`; gagal `store()` melempar exception |
| SEC-C-14 | Low | **VERIFIED** | Work-form ISO memakai disk `local` + prefix/traversal validation |
| SEC-C-15 | Low | **VERIFIED sebagian** | P1/P2/A11Y/P3 mayoritas closed; P2-08/P2-09 residual |

Tidak ada temuan 9.11C yang kembali menjadi HIGH pada workspace lokal. Satu kontrol (SEC-C-08) turun menjadi **PARTIAL** karena data baru yang dihasilkan lokal memperlihatkan celah redaction; lihat Bagian 20.

---

## 7. Verifikasi 9.11D.1 — P0 / Blocker Produksi

| Kontrol | Kondisi aktual | Hasil |
|---|---|---|
| Dependency (D.1.1) | `composer audit --locked --format=json` → `{"advisories":[],"abandoned":[],"filter":[],"cooldown":[]}`, EXIT=0 | PASS |
| Demo credential (D.1.2) | `Login.tsx` tidak memuat `123456`/`admin@admin.com`; `GeneratesSecureDemoUsers.php:30,37` memakai `Str::password(32,…)` dan `must_change_password=true` | PASS di kode; akun DB lokal sengaja tidak diubah |
| Storage sensitif (D.1.3) | Route `private.file` = `web → auth → verified → signed`; `PrivateFile::assertPath()` menolak traversal, absolut, drive-qualified, dan prefix di luar allowlist 11 direktori; `public/storage` tidak ada | PASS |
| Profil produksi (D.1.4) | `config/security.php`, `.env.production.example`, `bootstrap/app.php` aktif; override `APP_ENV=production` → `boost.enabled=false`, `inertia.devtools.enabled=false`, logging `daily` | PASS di template; verifikasi target masih gate |
| Session revocation (D.1.5) | `User::invalidateSessions()` dipanggil di `ResetUserPassword`, `Settings\SecurityController`, `UserController`; test revocation lolos | PASS |

---

## 8. Verifikasi 9.11D.2 — P1 / Hardening

| Kontrol | Kondisi aktual | Hasil |
|---|---|---|
| Otorisasi per-objek ISO (D.2.1) | `IsoAuthorization::canAccessAudit/canAccessNonconformity/canAccessRequest/canAccessAmendment/canAccessTestParameter/canAccessArchive` aktif; default deny; admin bypass terdokumentasi | PASS |
| Forgot-password (D.2.2) | Binding Fortify ke `UniformPasswordResetLinkResponse` untuk failed + successful; `ThrottlePasswordReset` untuk `password.email`/`password.update` | PASS |
| Active-user (D.2.3) | `FortifyServiceProvider.php:65` mengembalikan user hanya bila `is_active`; `EnsureUserIsActive` logout pada request berikutnya | PASS |
| Devtools & log (D.2.4) | TTL 2 jam, limit 25, redaction key/header; Boost/DevTools false di produksi | PASS sebagian → D5-01 |
| Negative tests (D.2.5) | 23/23 test keamanan gabungan lolos, 127 assertion | PASS |

---

## 9. Verifikasi 9.11D.3 — P2 / Hygiene

| Kontrol | Kondisi aktual | Hasil |
|---|---|---|
| Raw SQL / raw HTML (D.3.1) | `grep dangerouslySetInnerHTML` pada `.tsx` = 0; order-by dinamis di `OptAreaRecordingController` sudah memakai whitelist + `orderBy()` | PASS |
| Upload & `Storage::put()` (D.3.2) | `SecureUpload.php:16-25` menggagalkan `store()` yang gagal; nama hash Laravel + `basename()` saat download | PASS |
| Work-form ISO (D.3.3) | Root disk `local`, prefix `iso-17025/formulir-kerja/`, traversal ditolak | PASS |
| UI/IA/A11Y (D.3.4) | `npm run check:contrast` 30/30 token ≥ 4,5:1; P2-08 accepted design; P2-09 baru token-level | PASS WITH WARNINGS |
| Kebijakan AI (D.3.5) | `AI_THIRD_PARTY_DATA_POLICY.md` hadir; template produksi `OPENAI_API_KEY=` kosong | PASS |

---

## 10. Verifikasi 9.11D.4 — D4-01 dan D4-02

### D4-01 — FIXED & VERIFIED
`IsoAuthorization::canAccessArchive()` (`app/Support/IsoAuthorization.php:174-220`) memeriksa uploader, relasi ke permohonan, analis/verifikator/penyetuju rekaman untuk `lembar_kerja`, dan antrean verifikasi; default deny. `IsoRecordArchiveController::authorizeArchiveAccess()` (`:211-220`) memakai helper tersebut untuk `download()` dan `preview()` dengan `abort(403)` fail-closed. Test `IsoArchiveAuthorizationTest.php` (3 test) lolos: koordinator tidak terkait ditolak 403 untuk download/preview, analis hanya membuka worksheet terkait, admin tetap 200, berkas hilang 404.

### D4-02 — MASIH OPEN / DEFERRED
`IsoRecordArchiveController::storeWorksheet()` (`:129-147`) dan `storeDocument()` (`:149-183`) masih hanya memvalidasi file, status, dan tipe; **tidak ada** pemanggilan `IsoAuthorization`. Rute `routes/web.php:313-315` dan `:449-452` hanya memakai `iso.position:analis` / `iso.position:koordinator_administrasi`. Status: **Medium/Low**, DEFERRED karena perbaikannya mengubah aturan workflow yang diuji eksisting. Reproduksi D.4 (302 untuk aktor tidak terkait) masih relevan pada kode terkini. **STOP** — tidak diperbaiki pada audit-only ini.

---

## 11. Verifikasi Temuan 9.9, P0.1, dan P0.2

| ID | Kondisi aktual | Status |
|---|---|---|
| SEC-01 / INT-01 | Rute legacy `issue-lhu` hanya komentar di `routes/web.php:410-416`; 0 rute aktif; `issueLhu()` fail-closed | VERIFIED |
| SEC-02 | Admin bypass eksplisit di middleware masih berlaku dan konsisten dengan model ancaman | ACCEPTED RISK |
| SEC-03 / INT-04 | Prototipe DPI/Serangan OPT tidak dirender; menu dan kartu berlabel “Belum tersedia” | DEFERRED/VERIFIED |
| SEC-04 | Nilai master nonaktif historis masih diterima (F-4/F-5) | ACCEPTED RISK |
| SEC-05 | 2FA/passkey kondisional; limiter login 5/menit, two-factor 5/menit, passkeys 10/menit | DEFERRED ke gate produksi |
| P0.2 | Tidak ada endpoint POST untuk prototipe; test navigasi 46/46 JS lolos | VERIFIED |

---

## 12. Autentikasi, Session, dan Cookie

- `FortifyServiceProvider.php:40-66`: retrieve + `validateCredentials` tanpa login lebih awal, lalu `return $user->is_active ? $user : null` — pipeline 2FA tetap utuh.
- Login throttle 5/menit per `email|IP`; forgot-password 5/menit; two-factor 5/menit; passkeys 10/menit.
- `invalidateSessions()` menghapus baris session lain dan remember token; test `invalidate sessions removes other sessions and remember tokens` lolos.
- `EnsurePasswordChanged` tetap produksi-only; `must_change_password=true` pada 6 akun DB lokal.
- Cookie runtime tidak diprobe ulang (menghindari penulisan sesi); konfigurasi produksi menetapkan `SESSION_SECURE_COOKIE=true`, `HTTP_ONLY=true`, `SAME_SITE=lax`.
- 11/11 hash password berawalan `$2y$12$`; 2FA secret terisi = 0.

---

## 13. Autorisasi dan Kontrol Per-Objek

- `IsoAuthorization.php:57-234` mencakup audit, checklist item, NCR, request (request/signed_form/lhu/amendment), amendment, arsip, dan test parameter; semua melalui `authorize()` dengan default deny.
- `canAccessArchive()` menutup celah D4-01 yang sebelumnya hanya memakai jabatan.
- Admin aktif tetap bypass sesuai kebijakan D.2.1 (ACCEPTED RISK).
- `PesticideRequestPolicy`, `DistributionPolicy`, `BastDocumentPolicy`, owner-scoped notification/assistant, dan self-verification prevention tetap hadir dan diuji dalam suite penuh.
- Celah yang tersisa: **D4-02** pada jalur upload arsip (Bagian 10).

---

## 14. Upload, Storage, dan Private File

- `SecureUpload::store()` memakai disk `local`, menolak hasil `false`/`''` dengan `RuntimeException`.
- `PrivateFile::ALLOWED_PREFIXES` berisi 11 prefix; `assertPath()` menolak `..`, NUL, path absolut, drive-qualified path, backslash, dan direktori di luar allowlist.
- Route `private.file`: `GET|HEAD private-file`, middleware `web → auth → verified → signed`; `PrivateFileController` mengembalikan 403 untuk user null/inactive dan 404 untuk berkas tidak ada, dengan `Cache-Control: no-store, private` dan `X-Content-Type-Options: nosniff`.
- Pencarian `disk('public')` di `app/**/*.php` = **0 hasil**; `public/storage` = **absent**.
- `storage/inertia-devtools` berisi 19 berkas `.json` + 1 `.gitignore` (bukan 1 berkas seperti yang dicatat D.2.4); regenerasi lokal pasca-cleanup. Lihat D5-01.

---

## 15. Rute, Middleware, dan CSRF

- `route:list --json` = **348 rute**; `private.file` terverifikasi seperti di atas.
- Alias middleware: `role`, `module`, `iso.position`; grup web meng-append `AddSecurityHeaders`, `HandleAppearance`, `HandleInertiaRequests`, `AddLinkHeadersForPreloadedAssets`, `ThrottlePasswordReset`, `EnsureUserIsActive`, `EnsurePasswordChanged`.
- Tidak ada `withoutMiddleware` first-party yang ditemukan; CSRF aktif lewat grup `web`; 419 handler mengembalikan JSON generik atau redirect login.
- `POST /_boost/browser-logs` tetap terdaftar tanpa auth/CSRF, tetapi `boost.enabled=false` pada profil produksi; pada lokal endpoint ini aktif dan menjadi sumber `browser.log`.
- Tidak ada state-changing GET yang terkonfirmasi; legacy `issue-lhu` tidak aktif.

---

## 16. Validasi Input, Injeksi, dan XSS

- `dangerouslySetInnerHTML` di `.tsx` = 0; pagination dan QR 2FA telah dirender aman.
- `orderByRaw` yang tersisa memakai konstanta SQL statis (mis. `CASE level …`, `Region::levelOrderSql()`), bukan input user; satu-satunya order-by dinamis yang dulu berbahaya sudah diganti `orderBy()` dengan whitelist.
- Tidak ada `shell_exec`, `exec`, `proc_open`, `passthru`, atau `Process::run` di first-party code; `fpassthru($stream)` di `IsoDocumentController` adalah streaming file, bukan command execution.
- Upload PDF/gambar memakai `mimes`/`image` + `max`; filter audit dan sort OPT divalidasi/whitelist; `AuditLog::isAllowedModelType()` membatasi model_type.
- Tidak ada XSS/SQLi/command injection eksploitable yang ditemukan pada verifikasi ini.

---

## 17. Dependency dan Supply Chain

`composer audit --locked --format=json` → EXIT=0, 0 advisory, 0 abandoned, 0 cooldown. Tidak ada dependency yang di-update, di-install, atau dihapus pada 9.11D.5. `npm audit` tidak dijalankan ulang; bukti 0 vulnerability dari 9.11C tetap menjadi konteks, bukan bukti baru tahap ini.

---

## 18. Konfigurasi, Secret, dan Logging

- `.env` lokal hash tidak berubah (`FE58C164…C7B6`); tidak ada rotasi secret dan tidak ada nilai secret lengkap di laporan ini.
- `.env.production.example` berisi placeholder: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<domain-resmi>`, `LOG_LEVEL=warning`, `LOG_DAILY_DAYS=14`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `TRUSTED_PROXIES=<ip-proxy-1>,<ip-proxy-2>`, `SECURITY_HSTS_ENABLED=true`, `BOOST_ENABLED=false`, `INERTIA_DEVTOOLS_ENABLED=false`, `OPENAI_API_KEY=` kosong.
- `config/logging.php:59,74`: stack default `daily` dengan `max_files=env('LOG_DAILY_DAYS',14)`.
- Override proses `APP_ENV=production` menghasilkan `boost.enabled=false` dan `inertia.devtools.enabled=false`; `SECURITY_HSTS_ENABLED` tetap `false` karena `.env` lokal tidak meng-set-nya — template produksi yang meng-set `true`. Ini menegaskan bahwa verifikasi produksi bersifat **template-based**, bukan bukti environment target.
- `laravel.log` tidak berubah selama audit; 0 kemunculan `123456` / `admin@admin.com`.

---

## 19. Security Headers, CSP, dan HSTS

`AddSecurityHeaders.php:22-45` menetapkan `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, dan CSP pada setiap respons web. HSTS hanya bila `$request->secure()` **dan** `SECURITY_HSTS_ENABLED=true`; dengan demikian HSTS lokal sengaja absen.

Test `baseline security headers are present` lolos. CSP default (`config/security.php:20-23`) masih mengizinkan `'unsafe-inline'` untuk `script-src` dan `style-src` karena kebutuhan Inertia/Vite — residual **DEFERRED**, bukan regresi.

---

## 20. Temuan Baru D5-01 — CSRF Token pada Snapshot DevTools

| Field | Nilai |
|---|---|
| ID | **D5-01** |
| Severity | **Medium/Low** (lokal; production devtools = false) |
| Lokasi | `storage/inertia-devtools/*.json`; konfigurasi `config/inertia.php` `devtools.redact.keys` |
| Evidence | 19 berkas JSON; 36 nilai pada kunci `csrf_token`, **semua panjang 40 karakter**, **0 yang ter-redact**. Vendor `RedactsSensitiveData.php:54-64` mencocokkan kunci secara eksak; daftar redact memuat `token` dan `_token`, tetapi **tidak** memuat `csrf_token`. Contoh jalur (tanpa nilai): `01M8B220TFZYG2T1X730JWEW8B.json → http/responseBody/value/props/csrf_token`. |
| Risk | Material CSRF tersimpan di disk pada environment lokal dan dapat dibaca oleh proses/endpoint DevTools lokal selama sesi masih valid. Dibatasi TTL 2 jam, limit 25 entri, dan `INERTIA_DEVTOOLS_ENABLED=false` di produksi. Tidak ada bukti eksploitasi. |
| Rekomendasi remediation | Tambahkan `csrf_token` ke `inertia.devtools.redact.keys`, lalu hapus/prune snapshot lama; verifikasi ulang 0 nilai token-shaped. **Tidak dilakukan di audit ini** — memerlukan perubahan konfigurasi, yaitu di luar mode audit-only. |
| Status | **OPEN — STOP**, diserahkan sebagai rekomendasi |

Catatan: `config/inertia.php` sudah meredaksi header `cookie`, `set-cookie`, `authorization`, `x-xsrf-token`, `x-csrf-token`; celahnya spesifik pada prop `csrf_token` yang dikirim Inertia ke halaman.

---

## 21. D5-02 — Efek Samping Tooling pada Artefak Generated

| Field | Nilai |
|---|---|
| ID | **D5-02** |
| Severity | **Low** (integritas artefak, bukan kerentanan eksploitable) |
| Lokasi | `resources/js/actions/App/Http/Controllers/IsoRecordArchiveController.ts`, `resources/js/routes/iso-17025/record-archives/index.ts`, `resources/js/routes/iso-17025/test-requests/archives/index.ts` |
| Evidence | Manifest baseline vs akhir: 3 hash berubah. mtime `13:35:42`–`13:35:45` bertepatan dengan `npm test`; Wayfinder plugin men-generate ulang berkas saat Vitest memuat rute. Tidak ada diedit manual. `export const` pada file actions tetap 5 (index, storeWorksheet, storeDocument, download, preview) sesuai 5 method publik controller; `npm run types:check` EXIT=0 setelah regenerasi. |
| Risk | Diff audit tampak berubah pada berkas generated; dapat menyamarkan perubahan manual jika tidak dicatat. Tidak ada perubahan logika PHP/route/config. |
| Rekomendasi | Jalankan quality gate JS dengan artefak generated di-exclude dari diff audit, atau pulihkan dari artefak build terverifikasi sebelum review diff. Perbaikan generator bukan bagian dari 9.11D.5. |
| Status | **OPEN — STOP**, dicatat sebagai efek samping tooling |

Perubahan keempat pada manifest adalah `database/database.sqlite` (Bagian 22). Tidak ada file PHP/route/config manual yang berubah.

---

## 22. Quality Gates dan Regresi

| Gate | Hasil 9.11D.5 | Baseline 9.11D.4 |
|---|---|---|
| `php artisan test --compact` | **303 test, 301 lolos, 2 skip, 3.049 assertion, EXIT=0** | 303 / 301 / 2 / 3.049, EXIT=0 |
| Test keamanan gabungan (4 file) | **23/23 lolos, 127 assertion, EXIT=0** | 17/17 pada kombinasi 3 file; 6 test Settings ditambahkan di sini |
| `npm test` | 8 file, **46/46 lolos**, EXIT=0 | 46/46 |
| `npm run types:check` | EXIT=0 | EXIT=0 |
| `npm run build` | **Tidak dijalankan** (audit-only) | EXIT=0, warning fontaine lama |
| `npm run check:contrast` | **30/30 token ≥ 4,5:1**, EXIT=0 | 30/30 |
| `php -l` | **265 file, 0 error** | 3 file pada D.4 |
| `composer audit` | **0 advisory, EXIT=0** | 0 advisory |

Tidak ada test yang dinonaktifkan, assertion yang diturunkan, atau regression pada modul ISO, login, password reset, session revocation, active-user check, Brigade, Laboratorium, OPT, master data, dokumentasi, maupun dashboard.

---

## 23. Database Integrity dan Data at Rest

| Pemeriksaan | Hasil |
|---|---|
| Hash DB akhir | `DAE0E1C5680A5FECE5D4B749C6452936BA7E860B522844C721E854416E740CE6` |
| Hash DB baseline | `2E77EB28AA840C4433A561E772E970CCC1C2025CCDAAF569AFACC9648BADBFE9` |
| Ukuran | 15.183.872 byte (tidak berubah) |
| `PRAGMA integrity_check` | `ok` |
| `PRAGMA foreign_key_check` | 0 baris |
| `users` / `audit_logs` | 11 / 102 |
| `sessions` | 90 (D.4 akhir 89) |
| `must_change_password=true` | 6 |
| 2FA secret terisi | 0 |
| Hash password `$2y$12$` | 11/11 |

Perubahan hash DB berasal dari **1 baris sesi lokal** yang ditulis traffic preview/browser pada `13:34:00` (sebelum test dijalankan). Test PHP memakai `DB_DATABASE=:memory:` dan `SESSION_DRIVER=array`, sehingga tidak menulis DB workspace. Tidak ada DML aplikasi, migrasi, perubahan skema, akun, atau role pada 9.11D.5.

---

## 24. Log, Secret, dan Verifikasi Browser

| Item | Hasil |
|---|---|
| `laravel.log` | `F3116ABF…83AB`, **tidak berubah**; 0 hit `123456` / `admin@admin.com` |
| `browser.log` | `C75DEBB5…277AE`, **tidak berubah sejak baseline D5**; 0 hit kredensial |
| Selisih dengan angka D.4 | D.4 mencatat `D69D6927…36F2`; selisih terjadi karena 1 entri console browser lokal pada `2026-11-26 05:33:56 UTC` (`/dashboard`, user-agent Chrome) **sebelum** baseline D.5 diambil. Bukan perubahan aplikasi. |
| Entri terakhir browser.log | Banner Herd Studio + URL `/dashboard`; tidak memuat kredensial/token |
| Secret | Tidak ada `APP_KEY`, password, API key, atau token lengkap yang dicantumkan di laporan ini; tidak ada rotasi |

---

## 25. Verdict Akhir, Residual Backlog, Rekomendasi, dan STOP

### Verdict
- **Eksekusi 9.11D.5:** SELESAI dengan bukti yang dapat direproduksi.
- **Postur keamanan lokal:** **PASS WITH WARNINGS**. Tidak ada regresi dari 9.11C–D.4; seluruh blocker lama tetap tertutup di kode terkini.
- **Kesiapan produksi:** **CONDITIONAL**. `DEPLOYMENT_CHECKLIST.md` belum dijalankan di environment target; HSTS, TLS end-to-end, `TRUSTED_PROXIES`, `APP_KEY`, secret manager, dan header aktual belum diverifikasi di luar template/override proses.

### Residual backlog
| ID | Severity | Status | Tindakan yang disarankan |
|---|---|---|---|
| D4-02 | Medium/Low | DEFERRED | Keputusan produk, lalu otorisasi per-objek pada upload arsip + negative test |
| D5-01 | Medium/Low | OPEN | Tambah `csrf_token` ke redact keys DevTools + prune snapshot |
| D5-02 | Low | OPEN | Karantina artefak generated dari diff audit / restore dari build terverifikasi |
| CSP `'unsafe-inline'` | Low | DEFERRED | Nonce/hash lintas Inertia/Vite sebagai fase terpisah |
| P2-08 | Low | ACCEPTED RISK | Redesign tabel bila diperlukan; bukan isu keamanan |
| P2-09 | Low | DEFERRED | Audit axe/Lighthouse/screen-reader terpisah |
| Gate produksi | — | OPEN | Jalankan & tandatangani `DEPLOYMENT_CHECKLIST.md` di environment target |
| Penetration test / cross-browser | — | OPEN | Jadwalkan pengujian eksternal terpisah |

### Manifest akhir
Manifest akhir: **1.064 entri** (baseline 1.063); delta **9 baris** = 5 hash baru / 4 hash lama. Di luar laporan ini: 3 berkas TypeScript generated (D5-02) dan `database.sqlite` (1 sesi lokal). Hash laporan ini sengaja tidak dicantumkan agar ringkasan manifest tetap stabil. Manifest lengkap: `%TEMP%\simbpt-911d5-manifest-final.txt`.

### Rekomendasi dan STOP
1. Jalankan `DEPLOYMENT_CHECKLIST.md` di environment target sebelum klaim production-ready.
2. Ambil keputusan produk untuk D4-02 sebelum mengubah aturan upload ISO.
3. Perlakukan D5-01 dan D5-02 sebagai remediasi terpisah; jangan digabung ke audit-only ini.
4. Jadwalkan audit aksesibilitas dan penetration test terpisah bila diperlukan.

**STOP — 9.11D.5 ditutup di sini.** Tidak ada 9.11D.6, deployment, production configuration, perbaikan temuan, perubahan akun, migrasi, dependency, cleanup, atau rotasi secret yang dilakukan.
