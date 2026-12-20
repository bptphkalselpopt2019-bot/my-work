# Tahap 9.11C — Security Audit & Assessment Report

**Tanggal:** 26 November 2026  
**Lingkup:** Audit keamanan read-only SIM-BPT lokal (`E:\WEBApp\sim-bpt`)  
**Sifat:** Audit, bukti, dan rekomendasi. **Tidak ada remediasi, perubahan kode, rute, middleware, migrasi, database, permission, konfigurasi, `.env`, dependensi, install, test perubahan data, cleanup, refactor, rotasi secret, penetration test destruktif, atau akses produksi.**  
**Keputusan akhir:** **FAIL** untuk klaim kesiapan produksi. Eksekusi audit selesai; Tahap 9.11D **tidak dimulai**.

---

## 1. Ringkasan Eksekutif

Audit 9.11C menemukan bahwa aplikasi lokal SIM-BPT memiliki kontrol dasar yang berfungsi: seluruh rute data berada di belakang `auth`/`verified`, CSRF aktif melalui middleware `web`, session regenerated saat login, Inertia tidak membocorkan field sensitif `User`, validasi upload dan query raw mayoritas sudah dibatasi, serta legacy bypass penerbitan LHU sudah dinonaktifkan.

Namun, terdapat empat risiko **High** yang menghalangi pernyataan production-ready:

1. **SEC-C-01** — lockfile Composer mengandung 17 advisory pada 7 paket, termasuk framework, Symfony, dan `webauthn-lib`.
2. **SEC-C-02** — kredensial demo administratif ditampilkan di halaman login publik dan dibuat oleh seeder dengan password pendek; akun ISO demo juga tidak memakai flag forced password change.
3. **SEC-C-03** — dokumen sensitif masih disimpan pada disk `public`; kontrol policy controller dapat dilewati bila symlink `/storage` diaktifkan seperti yang diinstruksikan panduan deploy.
4. **SEC-C-04** — konfigurasi lokal aktif adalah `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://...`, `LOG_LEVEL=debug`, dan `SESSION_SECURE_COOKIE` tidak diset; tidak ada security header pada respons yang diuji.

Temuan **Medium** meliputi autorisasi unduhan/print ISO yang terlalu luas, enumerate akun pada forgot-password, tidak adanya pengecekan `is_active` global, artefak devtools berisi token-shaped CSRF, dan endpoint browser-log Boost yang tidak terautentikasi saat debug aktif. Tidak ditemukan SQL injection, command injection, XSS eksploitable, path traversal, atau secret hardcoded di source first-party.

Karena kombinasi dependensi rentan, kredensial demo, paparan storage, dan config drift produksi, verdict keamanan ditetapkan **FAIL**, bukan **PASS WITH WARNINGS**. Ini adalah penilaian terhadap klaim produksi; aplikasi lokal tetap dapat dipakai untuk pengembangan dengan batasan yang dinyatakan di Bagian 26.

---

## 2. Tujuan, Ruang Lingkup, dan Batas Audit-Only

Tujuan 9.11C adalah menilai postur keamanan aktual berdasarkan kode dan perilaku yang dapat direproduksi, serta menyusun peta jalan perbaikan tanpa mengerjakan perbaikan tersebut.

Batas yang dipatuhi:

- Tidak mengubah source, route, middleware, migrasi, database, permission, konfigurasi, `.env`, dependency, file, atau data.
- Tidak melakukan install/update/build yang mengubah workspace.
- Tidak melakukan login brute-force, password/account change, upload berbahaya, destructive exploit, atau pengujian produksi.
- Tidak memutar/merotasi secret dan tidak menuliskan nilai secret lengkap ke laporan ini.
- Satu-satunya file workspace yang dibuat adalah laporan ini, sesuai deliverable 9.11C.

Semua perintah bersifat read-only atau hanya menulis artefak ke `%TEMP%`. Workspace bukan repository Git, sehingga integritas dibandingkan dengan manifest SHA-256, bukan `git diff`.

---

## 3. Metode dan Sumber Bukti

Bukti dikumpulkan dari:

| Sumber | Kegunaan | Artefak |
|---|---|---|
| Inspeksi source `routes/`, `app/`, `config/`, `resources/`, `database/seeders/` | Arsitektur, attack surface, autorisasi, validasi, sink | Pembacaan langsung |
| `php artisan route:list --json` | Inventaris 347 rute dan middleware | `%TEMP%\simbpt-911c-routes.json` |
| PHP `SQLite3` read-only | Integritas DB, jumlah tabel, count keamanan | `%TEMP%\simbpt-911c-db-security.json`, `%TEMP%\simbpt-911c-db-probe.json` |
| Probe HTTP CLI dengan session/cache `array` dan compiled view di `%TEMP%` | Status rute guest/admin/ISO, header, cookie, redirect | `%TEMP%\simbpt-911c-http-{guest,admin,iso}.json` |
| `php artisan test <file>` pada test keamanan existing | Regresi kontrol existing | `%TEMP%\simbpt-911c-security-tests.log` |
| `composer audit --locked --format=json` | Advisory dependensi | `%TEMP%\simbpt-911c-composer-audit.json` |
| Manifest SHA-256 sebelum/sesudah/final | Integritas workspace | `%TEMP%\simbpt-911c-manifest-before.txt`, `%TEMP%\simbpt-911c-manifest-after.txt`, `%TEMP%\simbpt-911c-manifest-final.txt` |
| Laporan sebelumnya | Baseline temuan dan status | Lihat Bagian 4 |

Probe HTTP tidak melakukan login interaktif. Status admin/ISO disimulasikan dengan `Auth::login()` pada proses CLI; session driver ditimpa ke `array`, cache ke `array`, dan compiled view ke direktori `%TEMP%`, sehingga tidak ada sesi database atau view workspace yang ditulis.

---

## 4. Rekonsiliasi Laporan Sebelumnya

| Laporan | Hal yang dibawa ke 9.11C |
|---|---|
| `TAHAP_9_9_ROUND1_SYSTEM_AUDIT_REPORT.md` | SEC-01–SEC-05 menjadi baseline; LHU bypass dan CSV injection ditindaklanjuti di P0.1/P0.2. |
| `TAHAP9_FINAL_REPORT.md` | Residual industri: production hardening, backup, dan pengawasan peran. |
| `SYSTEM_AUDIT_REPORT.md`, `TAHAP9_AUDIT.md` | Inventarisasi fitur, storage, test, dan backend. |
| `P0_1_LHU_APPROVAL_REMEDIATION_REPORT.md` | Jalur singkat LHU ditutup; diverifikasi saat ini: rute legacy hanya komentar di `routes/web.php:404-410`. |
| `P0_2_DPI_SERANGAN_OPT_REMEDIATION_REPORT.md` | Prototipe DPI/Serangan OPT dipisahkan dari data aktif. |
| `P0_3_FRESH_SMOKE_TEST_REPORT.md` | Smoke test bukan jaminan bersih; warning dibawa sebagai konteks. |
| `TAHAP_F10_PRODUCTION_CONFIG_AUDIT_REPORT.md` | Config produksi masih terbuka; dikonfirmasi lagi di Bagian 16. |
| `TAHAP_9_10C_PERFORMANCE_VERIFICATION_REPORT.md` | Konteks environment, DB, log, dan perilaku regression. |
| `TAHAP_9_11A_UI_UX_AUDIT_REPORT.md` | Temuan IA/role dan aksesibilitas; sebagian masih terbuka. |
| `TAHAP_9_11B_5_FINAL_UI_UX_VERIFICATION_REPORT.md` | Kesimpulan B.5 **PASS WITH WARNINGS**, readiness **READY WITH WARNINGS** untuk UI lokal; bukan clearance keamanan produksi. |

Status B.5 yang masih terbuka dan dibawa sebagai backlog ke 9.11D.3: `P1-01`, `P1-05`, `P1-09`, `P2-01`, `P2-02`, `P2-03`, `P2-06`, `P2-07`, `P2-08`, `P2-09`, `A11Y-09`, `A11Y-10`, `A11Y-11`, `P3-01`–`P3-03`.

---

## 5. Environment dan Konfigurasi Aktual

| Item | Nilai terverifikasi | Catatan |
|---|---|---|
| `APP_ENV` | `local` | Dibaca dari `.env` tanpa menampilkan secret |
| `APP_DEBUG` | `true` | Berpotensi stack trace jika dipakai di produksi |
| `APP_URL` | `http://sim-bpt.test` | HTTP, bukan HTTPS |
| `APP_KEY` | hadir, **redacted** | Nilai tidak dicantumkan |
| `SESSION_DRIVER` | `database` | 84 row session pada DB audit |
| `SESSION_ENCRYPT` | `false` | Session DB tidak terenkripsi aplikasi |
| `SESSION_SECURE_COOKIE` | unset | `config/session.php:172` tidak punya fallback aman |
| `SESSION_HTTPONLY` | unset → default `true` | `config/session.php:185` |
| `SESSION_SAME_SITE` | unset → default `lax` | `config/session.php:202` |
| `FILESYSTEM_DISK` | `local` | root `storage/app/private` |
| `LOG_CHANNEL` | `stack` | `LOG_LEVEL=debug` |
| `OPENAI_API_KEY`, AWS keys | empty | Tidak ada kunci pihak ketiga aktif |
| Mail/Redis password | hadir, **redacted** | Nilai tidak dicantumkan |
| `public/storage` | tidak ada | Simlink belum dibuat di workspace lokal |
| `storage/app/private`, `storage/app/public` | ada | Keduanya berisi direktori aplikasi |

Semua nilai secret diredaksi. Tidak ada rotasi, penyalinan nilai penuh, atau perubahan `.env`.

---

## 6. Arsitektur dan Trust Boundary

Aplikasi adalah Laravel 13 + Fortify + Inertia/React dengan SQLite. Trust boundary utama:

1. **Public/unauthenticated** — welcome page, Fortify login/reset/2FA/passkey, `.well-known/passkey-endpoints`, health `/up`, storage routes, dan route debug Boost/Inertia devtools saat aktif.
2. **Authenticated + verified** — dashboard, notifikasi, settings, dan sebagian besar modul bisnis.
3. **Role `admin`** — master data, pengadaan, verifikasi, BAST admin, ISO dokumentasi admin, AI assistant, audit log.
4. **Module `brigade`/`reporting`/`iso`/`master_data`** — akses fitur oleh petugas; admin melewati pengecekan modul.
5. **ISO position** — `pelayanan_konsumen`, `analis`, `koordinator_teknis`, `koordinator_administrasi`, `kepala_laboratorium`.
6. **File boundary** — `local` private disk dengan signature, `public` disk dengan visibility publik dan URL `/storage`.
7. **External boundary** — OpenAI hanya dipanggil jika `OPENAI_API_KEY` diisi; saat audit kosong, sehingga tidak ada panggilan eksternal yang dilakukan.

Front-end helper `use-permission.ts` dan `route-map.ts` secara eksplisit hanya untuk UI; source of truth keamanan adalah Laravel middleware/controller/policy.

---

## 7. Peta Attack Surface

Dari 347 rute aktif:

| Kategori | Jumlah | Catatan |
|---|---:|---|
| Tanpa `auth` | 16 | Termasuk login, reset, passkey login, `/up`, `/storage/{path}` GET/PUT, `/_boost/browser-logs`, devtools |
| `auth` + `verified` | 307 | Mayoritas rute aplikasi |
| `auth` tanpa role/module/iso/verified | 24 | Dashboard, settings, notifikasi, verification email, passkey/2FA self-service |
| `role:admin` | 131 | Master data, admin ISO docs, procurement, verification, AI, audit |
| `module:*` | 69 | Brigade/reporting/ISO; dapat overlap dengan grup lain |
| `iso.position:*` | 100 | Workflow laboratorium; admin bypass |

Permukaan input meliputi:

- Form login/reset/2FA/passkey (Fortify).
- CRUD master data, permohonan, distribusi, pengadaan, BAST, laporan OPT/DPI, dokumentasi, aset brigade.
- Import spreadsheet (`xlsx`, `xls`, `csv`) dan ekspor CSV.
- Upload dokumen/foto ke disk `public` dan `local`.
- Endpoint AI assistant dengan input teks maksimal 2.000 karakter.
- Parameter filter, sort, pagination, date range, model_type, user_id.
- File download/print dengan ID resource.

Tidak ditemukan rute `api.php` aktif; JSON dihasilkan dari rute web/Inertia atau endpoint internal. Tidak ada mutation state-changing melalui GET yang terkonfirmasi.

---

## 8. Autentikasi, Session, dan Cookie

Kontrol positif:

- Fortify menangani login, logout, reset password, email verification, 2FA, dan passkey.
- Registration dinonaktifkan.
- Login throttle `5/min` per `email|IP` di `FortifyServiceProvider.php:88-92`.
- Session regenerated saat login; logout meng-invalidate session dan CSRF token.
- `User::$hidden` menyembunyikan `password`, `two_factor_secret`, `two_factor_recovery_codes`, `remember_token`.
- Production password policy min 12 karakter, mixed case, angka, simbol, uncompromised (`AppServiceProvider.php:40-48`), tetapi tidak aktif di `APP_ENV=local`.
- Probe guest: `/dashboard`, `/master-database`, `/master-data/api/regions` mengembalikan 302 ke login.

Celah:

- Kredensial demo administratif ditampilkan di `Login.tsx:108-124` dan seeder membuat akun dengan password pendek (`DatabaseSeeder.php:40-52`, `IsoDemoSeeder.php:55-65`). **SEC-C-02**.
- Akun ISO demo memakai `must_change_password=false`, sehingga `EnsurePasswordChanged.php:16` tidak memaksa ganti password jika seeder dipakai di produksi. **SEC-C-02**.
- Tidak ada login-time reject untuk `is_active=false`; pengecekan hanya di middleware role/module/iso. **SEC-C-07**.
- Reset/change password tidak meng-invalidate session lain. **SEC-C-09**.
- `SESSION_SECURE_COOKIE` tidak diset; cookie Secure bergantung pada env/proxy. **SEC-C-04**.

Probe CLI memakai session array sehingga `Set-Cookie` session tidak dapat dinilai runtime; penilaian cookie didasarkan pada config.

---

## 9. Autorisasi dan Matriks Peran/Izin

| Principal | Akses aktif | Batasan |
|---|---|---|
| Guest | Welcome, Fortify auth/reset, passkey metadata, health, storage signed routes | Tidak ada data aplikasi sensitif |
| Authenticated verified | Dashboard, settings, notifikasi | Dashboard Controller melakukan filtering role/module |
| Admin | Semua grup admin, bypass module/ ISO position | Tetap `auth`, `verified`, dan `is_active` lewat `EnsureRole` pada grup admin |
| Petugas + `brigade` | Dashboard brigade, aset, ringkasan/ekspor | Beberapa aksi admin-only di controller |
| Petugas + `reporting` | OPT/DPI/pendataan/periode, import/export | Verifikasi tambahan memakai `canVerifyReports()` dan larangan self-verify |
| Petugas + `brigade`/`reporting` | Permohonan, distribusi, BAST | Ownership via policy `PesticideRequestPolicy`, `DistributionPolicy`, `BastDocumentPolicy` |
| Petugas + `iso` + active personnel | Group ISO umum | Position middleware membatasi banyak mutasi, tetapi tidak semua download/print |
| Petugas + `master_data` | Module ada di data/UI | Rute master-data aktif tetap `role:admin` |

Kontrol positif: ownership request/distribusi/BAST, self-verification prevention, status/workflow checks, owner-scoped notifications/assistant conversations, dan admin-only FormRequest master data.

Celah utama:

- Download audit/NCR dan print/download request ISO hanya memakai keanggotaan group ISO luas, bukan per-object policy. **SEC-C-05**.
- Admin bypass di `EnsureModuleAccess` dan `EnsureIsoPersonnelPosition` bersifat disengaja; perlu dicatat dalam model ancaman internal.
- Flag `can_verify_reports` memberi hak verifikasi lintas petugas; harus tetap diaudit sebagai privileged permission.

---

## 10. Rute dan Middleware

Referensi: `routes/web.php`, `routes/settings.php`, `bootstrap/app.php`.

- Middleware global web: `HandleAppearance`, `HandleInertiaRequests`, `AddLinkHeadersForPreloadedAssets`, `EnsurePasswordChanged`.
- Alias: `role`, `module`, `iso.position`.
- `EnsureRole.php:15-23` menolak user tidak aktif dan role mismatch.
- `EnsureModuleAccess.php:15-23` menolak user tidak aktif; admin bypass.
- `EnsureIsoPersonnelPosition.php:16-33` menolak user tidak aktif, mengharuskan module `iso` dan personnel aktif; tanpa argumen position, semua personnel ISO lolos.
- `EnsurePasswordChanged.php:16-23` hanya aktif di produksi dan hanya untuk user berflag.
- CSRF tidak dikecualikan di bootstrap; Fortify/Inertia memakai token `_token` dan `csrf_token`.
- 419 handler di `bootstrap/app.php:44-61` mengembalikan JSON generik atau redirect login dengan toast.

Tidak ditemukan huruf besar/kecil rute yang memberi bypass, tidak ada state-changing GET terkonfirmasi, dan legacy `issue-lhu` sudah menjadi komentar. Yang perlu diperbaiki adalah cakupan middleware pada endpoint download/print ISO dan pengecekan aktif global.

---

## 11. Validasi Input dan Aturan Bisnis

Mayoritas controller memakai inline `$request->validate([...])`; Settings dan Master Data memakai FormRequest. Contoh kontrol:

- Upload PDF/gambar memakai `mimes`/`image` plus `max`.
- Filter audit divalidasi (`search` max 150, `from`/`to` date, integer IDs, `per_page` 5–100).
- Master data resource dibatasi `whereIn(..., MasterResource::keys())`; record `whereNumber`.
- DPI hazard type dibatasi `whereIn`.
- Sort OPT memakai whitelist `SORTABLE_COLUMNS` dan normalisasi arah.
- AI message divalidasi `required|string|max:2000`.

Risiko residual: validasi tersebar di banyak controller meningkatkan drift; beberapa hasil `Storage::put()` tidak dicek meskipun `throw=false`. Ini bukan eksploitasi langsung, tetapi menurunkan konsistensi keamanan.

---

## 12. Injeksi, Output Encoding, dan XSS

Tidak ditemukan:

- SQL injection: raw SQL memakai konstanta, binding, subquery statis, atau whitelist kolom.
- Command injection: tidak ada `shell_exec`, `exec`, `proc_open`, `system`, `passthru`, atau `Process::run` di first-party code.
- Reflected/stored/DOM XSS eksploitable: React melakukan escaping default; Blade memakai `{{ }}`.
- Dynamic class instantiation tidak terhubung ke input HTTP; `AuditLog::isAllowedModelType()` membatasi tipe.

Sink yang ditinjau dan dianggap aman saat ini:

- `dangerouslySetInnerHTML` di `pagination.tsx` (label paginator Laravel) dan `two-factor-setup-modal.tsx` (SVG QR server-generated).
- `orderByRaw` di `OptAreaRecordingController.php:463` dengan whitelist.
- `selectRaw`/`whereRaw` di laporan/stock/dashboard dengan konstanta atau binding.
- `window.open` di `file.service.ts:118` memakai route Wayfinder dan `noopener,noreferrer`.

Rekomendasi hardening: hilangkan raw HTML bila tidak perlu dan ganti raw order-by dengan Query Builder, meskipun saat ini tidak eksploitable.

---

## 13. CSRF dan Kontrol HTTP

Kontrol:

- `VerifyCsrfToken` aktif melalui grup `web`; tidak ada `withoutMiddleware` di aplikasi first-party.
- Inertia sharing `csrf_token` dan form auth memiliki hidden `_token`.
- 419 ditangani secara lokal dan generik.

Observasi probe:

- Guest `/`, `/login`, `/forgot-password` mengeluarkan cookie `XSRF-TOKEN` dengan `samesite=lax`.
- Tidak ada header `Content-Security-Policy`, `Strict-Transport-Security`, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, atau `Permissions-Policy` pada respons yang diuji.
- Tidak ada marker debug `Whoops`/`Stack trace` pada halaman normal/404 yang diuji; namun config `APP_DEBUG=true` tetap menjadi risiko saat error tidak tertangani. **SEC-C-04**.
- Endpoint `POST /_boost/browser-logs` berada di luar `auth` dan secara eksplisit `withoutMiddleware(VerifyCsrfToken::class)`; hanya aktif jika Boost `shouldRun()` true (local atau debug true). **SEC-C-11**.

---

## 14. Upload dan Storage

Disk:

- `local`: `storage/app/private`, `serve=true`, visibility private, signature diperlukan.
- `public`: `storage/app/public`, `visibility=public`, URL `APP_URL/storage`.
- `public/storage` belum ada di workspace, sehingga paparan langsung belum teramati secara lokal.

Kontrol positif:

- Laravel `mimes` memeriksa contents-derived extension dan menolak PHP upload.
- `store()` memakai hash name, bukan nama klien; tidak ada `storeAs()` dengan nama klien.
- Private served files memerlukan relative signature, `no-store`, dan sandbox CSP; path traversal ditangani.
- BAST, ISO documents, external docs, archives, audit evidence, NCR evidence, dan work form pada umumnya memakai disk `local`.

Temuan:

- **SEC-C-03 (High, latent):** dokumen permohonan, procurement, activity documentation, attachment aset, dan foto OPT/DPI tetap pada disk `public`. Panduan deploy membuat symlink `/storage`, yang membuatnya dapat diakses langsung tanpa policy controller.
- **SEC-C-13 (Low):** beberapa `store()` tidak dicek dan `basename()` pada download filename tidak konsisten.
- **SEC-C-14 (Low):** `IsoTestParameterController::workForm()` membangun path `storage/app/...`, padahal disk `local` root adalah `storage/app/private/...`; ini terutama defect fungsional/availability.
- Tidak ada malicious upload yang dicoba selama audit.

---

## 15. Database dan Data at Rest

Probe read-only PHP `SQLite3`:

| Pemeriksaan | Hasil |
|---|---|
| File | `database/database.sqlite` |
| Ukuran | 15.183.872 byte |
| SHA-256 | `76D546B1247C11CCB38E662C3A53B677451A83704742D351BB232D7B787E5602` |
| Last write | 2026-11-26 09:31:02 |
| `PRAGMA integrity_check` | `ok` |
| `PRAGMA foreign_key_check` | 0 baris |
| Jumlah tabel | 86 |
| Migrations | 52 |
| Users | 11 |
| Sessions | 84 |
| Audit logs | 102 |
| ISO personnel | 6 |
| Password hash | 11/11 awalan `$2y$12$` |
| `must_change_password=true` | 6 |
| 2FA secret non-null | 0 |

Hash DB sebelum dan sesudah seluruh probe tetap sama. Tidak ada plaintext password yang terlihat. Session, reset token, passkey, audit log, dan notifikasi berada dalam DB yang sama; akses filesystem DB adalah bagian dari trust boundary produksi. Tidak ada enkripsi session level aplikasi (`SESSION_ENCRYPT=false`).

---

## 16. Secret, Konfigurasi, dan Manajemen Lingkungan

Kontrol positif:

- `.env`, `.env.backup`, `.env.production` diabaikan oleh `.gitignore`.
- `.env.example` hanya placeholder kosong untuk secret pihak ketiga.
- Tidak ada hardcoded credential di `config/*.php`.
- Tidak ada secret pattern dalam log yang dipindai.
- Composer plugin allowlist dibatasi; `.npmrc` memakai `ignore-scripts=true`.

Temuan:

- **SEC-C-04 (High jika dipakai produksi):** config drift. `.env` lokal memakai debug=true dan HTTP APP_URL; template juga tidak menyetel `SESSION_SECURE_COOKIE`. Panduan `DEPLOYMENT_CHECKLIST.md` sudah benar, tetapi tidak diotomatisasi.
- **SEC-C-08 (Medium/Low):** 1.881 snapshot devtools mengandung token-shaped CSRF (2.278 file JSON total). Direktori diabaikan Git dan tidak masuk backup, tetapi tetap berada di disk.
- **SEC-C-10 (Low):** log 3.311.044 byte, 17.409 baris, 163 entri `ERROR`, `LOG_LEVEL=debug`, tanpa retensi terkonfirmasi.
- **SEC-C-16 (Low):** `composer setup` menyalin `.env.example`, generate key, dan `migrate --force`; menjalankannya di produksi tanpa hardening mengulang config drift.

Tidak ada nilai `APP_KEY`, password, API key, atau token yang dicantumkan lengkap di laporan ini.

---

## 17. Dependensi dan Supply Chain

`composer audit --locked` menghasilkan **17 advisory pada 7 paket** (exit 1):

| Paket | Advisory | Arah perbaikan |
|---|---:|---|
| `laravel/framework` | 1 | ≥ 13.40.0 |
| `symfony/http-foundation` | 4 | ≥ 8.1.11 |
| `symfony/http-kernel` | 1 | ≥ 8.1.11 |
| `symfony/routing` | 1 | ≥ 8.1.11 |
| `symfony/serializer` | 3 | ≥ 8.1.11 |
| `symfony/yaml` | 1 (dev-only) | ≥ 8.1.11 |
| `web-auth/webauthn-lib` | 6 | ≥ 5.3.13 |

Isu meliputi trusted-proxy handling, generated URL host selection, path-rule bypass, host placeholder/path access-control bypass, serializer file/object hazards, YAML parser DoS, dan several WebAuthn attestation/metadata issues. Satu advisory memiliki severity `low`; sebagian tidak membawa field severity di output lokal. Dampak aktual bergantung pada fitur yang dipakai dan deployment, tetapi lockfile production-facing tertinggal dari perbaikan yang tersedia. **SEC-C-01**.

JS dependency audit (`npm audit --package-lock-only`) dilaporkan 0 vulnerabilities. Tidak ada install/update yang dijalankan.

---

## 18. API, AI Assistant, dan Integrasi Eksternal

Rute AI: `GET/POST /ai-assistant`, `DELETE /ai-assistant/{conversation}`, berada di grup `auth,verified,role:admin`.

Kontrol:

- Percakapan dan pesan di-scope ke `user_id` pemilik.
- Input `message` dibatasi 2.000 karakter.
- `conversation_id` diverifikasi terhadap user sebelum dipakai.
- `destroy()` melakukan `abort_unless($conversation->user_id === $request->user()->id, 403)`.
- `BrigadeAssistant` hanya memanggil OpenAI jika `OPENAI_API_KEY` tersedia; saat audit=kosong.
- System prompt membatasi jawaban pada ringkasan data aktual dan prinsip PHT; fallback lokal dipakai saat gagal.

Risiko:

- Jika API key diisi, ringkasan data bisnis dikirim ke pihak ketiga; perlu kebijakan data retention dan DPA/approval.
- Tidak ada throttle khusus pada `assistant.store`; bergantung pada sesi admin dan rate limiter web/proxy.
- Tidak ada pemanggilan OpenAI yang dilakukan selama audit.

Tidak ada API public bearing data selain endpoint Fortify/storage/debug yang telah disebutkan.

---

## 19. Logging, Error Handling, dan Monitoring

- Log channel `stack`, level `debug`, file `storage/logs/laravel.log`.
- `laravel.log` tidak berubah selama probe HTTP dan test: hash tetap `3E23851E4075730255D3E1F7F52ED9623DB14515EA09610BB744D218919E6A34`.
- Error log existing mengandung stack trace dan path internal; targeted scan tidak menemukan bearer token, password/CSRF JSON, `APP_KEY`-like value, atau OpenAI-style key.
- Custom 419 handler memberi pesan generik dan tidak membocorkan exception message.
- Tidak ada bukti central logging, alerting, WAF, atau retention otomatis dalam workspace.
- Endpoint Boost browser-log dapat menulis entri log dari request tanpa auth/CSRF saat debug aktif. **SEC-C-11**.

Rekomendasi: untuk produksi gunakan `LOG_LEVEL=info|warning`, rotasi/retention, dan nonaktifkan Boost browser watcher/Inertia devtools.

---

## 20. Register Temuan dan Severity

Skala: **Critical** = eksploitasi langsung tanpa auth dengan dampak besar; **High** = production blocker; **Medium** = perlu perbaikan sebelum eksposur sensitif; **Low** = hardening/hygiene.

| ID | Severity | Temuan | Status saat ini |
|---|---|---|---|
| SEC-C-01 | **High** | 17 advisory Composer lock pada 7 paket | Open |
| SEC-C-02 | **High** | Kredensial demo admin/ISO yang lemah ditampilkan & di-seed; ISO demo tanpa forced change | Open |
| SEC-C-03 | **High (latent)** | Dokumen sensitif pada disk `public`; policy dapat dilewati bila symlink aktif | Open, tidak teramati lokal |
| SEC-C-04 | **High (deployment-dependent)** | Debug/HTTP/config drift, cookie Secure unset, tanpa security header | Open |
| SEC-C-05 | **Medium** | ISO audit/NCR/request download & print без per-object authorization | Open |
| SEC-C-06 | **Medium** | Forgot-password mengungkap keberadaan akun & tidak ada route throttle | Open |
| SEC-C-07 | **Medium** | `is_active` tidak dicek global/login-time | Open |
| SEC-C-08 | **Medium/Low** | Token-shaped CSRF dalam snapshot devtools | Open |
| SEC-C-09 | **Medium/Low** | Password reset/change tidak meng-invalidate session lain | Open |
| SEC-C-10 | **Low** | Log debug tumbuh dengan stack trace/internal path | Open |
| SEC-C-11 | **Medium** | `/_boost/browser-logs` tanpa auth & CSRF saat debug aktif | Open, kondisional |
| SEC-C-12 | **Low** | Sink raw HTML/raw SQL existing, saat ini trusted/whitelisted | Hardening |
| SEC-C-13 | **Low** | Hasil `store()` tidak dicek; `basename()` tidak konsisten | Open |
| SEC-C-14 | **Low** | Path work-form ISO salah root | Open |
| SEC-C-15 | **Low** | UI P1-01/P1-09 menampilkan/menautkan modul admin tanpa filter | Open dari B.5 |

**Critical:** tidak ada yang terkonfirmasi.

---

## 21. Matriks Risiko

| ID | Likelihood | Impact | Risk | Justifikasi |
|---|---|---|---|---|
| SEC-C-01 | Medium | High | **High** | Advisory diketahui, patch tersedia, belum diterapkan |
| SEC-C-02 | High jika seeder dipakai | High | **High** | Admin langsung masuk dengan kredensial yang terlihat |
| SEC-C-03 | Low lokal / High produksi | High | **High (latent)** | Symlink belum ada, tetapi panduan deploy mengaktifkannya |
| SEC-C-04 | High jika config disalin | High | **High** | Debug + HTTP + cookie non-Secret + tanpa header |
| SEC-C-05 | Medium | Medium | **Medium** | Butuh akun ISO aktif; ID harus diketahui, tetapi tidak ada per-object check |
| SEC-C-06 | Medium | Low–Medium | **Medium** | User enumeration membantu phishing/brute-force |
| SEC-C-07 | Low–Medium | Medium | **Medium** | Revoke akun tidak langsung menutup sesi |
| SEC-C-08 | Low | Medium | **Medium/Low** | Token bukan session ID, tetapi tetap material debug |
| SEC-C-09 | Low | Medium | **Medium/Low** | Membutuhkan akses akun/sesi lain untuk eksploitasi |
| SEC-C-10 | Low | Low | **Low** | Informational internal path plus disk growth |
| SEC-C-11 | Low produksi hardened / Medium debug | Medium | **Medium** | CSRF-exempt log writer, tetapi tidak aktif if debug=false |
| SEC-C-12 | Low | Low | **Low** | Sumber trusted dan whitelist sudah ada |
| SEC-C-13 | Low | Low | **Low** | Konsistensi/availability, bukan bypass langsung |
| SEC-C-14 | Low | Low | **Low** | Download gagal/functional, bukan data leak |
| SEC-C-15 | Low | Low | **Low** | UI/IA mislead; backend still enforces |

---

## 22. Kontrol Positif yang Terverifikasi

- Guest tidak dapat mengakses rute terlindungi; probe menghasilkan 302 ke login.
- Petugas ISO yang diuji mendapat 403 pada rute admin/master-database/log-aktivitas.
- Admin dapat mengakses dashboard, master database, log aktivitas, profile, dan master-data API.
- Tidak ada debug stack trace pada halaman normal/404 yang diuji.
- Tidak ada security header, tetapi juga tidak ada error verbatim yang membocorkan config pada probe.
- Legacy LHU shortcut tidak aktif; alur aktif `prepare → submit → approve`.
- CSV injection dinetralisasi oleh `CsvExport::sanitizeCell()`.
- `must_change_password` handling existing dan production-only enforcement hadir.
- SQL/XSS/command/path sinks yang ditinjau tidak menunjukkan eksploitasi.
- Seed ownership policy dan self-verification prevention hadir.
- 61 test keamanan existing lulus dengan 698 assertion.
- DB, log, dan workspace tidak berubah akibat audit.

Test yang dijalankan: `RoleBoundaryTest` (2), `UserModuleAccessTest` (12), `CsvExportTest` (2), `Settings/SecurityTest` (6), `IsoTestRequestWorkflowTest` (38), `SQLiteBackupTest` (1). DB hash sebelum/sesudah tetap sama.

---

## 23. Prioritas Remediasi dan Backlog 9.11D

### 9.11D.1 — P0 / Blocker produksi

1. Perbarui Composer lock ke versi patched: framework ≥13.40, Symfony ≥8.1.11, `webauthn-lib` ≥5.3.13; jalankan ulang `composer audit`. **SEC-C-01**.
2. Hilangkan kredensial demo dari UI dan seeder untuk environment yang dapat diakses; ganti dengan akun generated/unique, paksa ganti password, dan pastikan ISO demo tidak `must_change_password=false`. **SEC-C-02**.
3. Pindahkan dokumen sensitif dari disk `public` ke disk `local`/private atau serve via signed URL; validasi ulang policy download. **SEC-C-03**.
4. Terapkan profil produksi: `APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=info|warning`, HSTS/CSP/X-Content-Type-Options/Referrer-Policy, trusted proxy yang benar, dan nonaktifkan Boost/Inertia devtools. **SEC-C-04, SEC-C-11**.
5. Pastikan perubahan password/reset dan deaktivasi akun meng-invalidate session. **SEC-C-07, SEC-C-09**.

Exit criteria 9.11D.1: tidak ada advisory High pada lockfile runtime, tidak ada kredensial demo valid, tidak ada file sensitif di `/storage` publik, config produksi terverifikasi, dan session revocation teruji.

### 9.11D.2 — P1 / Hardening sebelum eksposur sensitif

1. Tambah per-object authorization pada download audit/NCR, signed form, amendment, work form, dan print request ISO. **SEC-C-05**.
2. Samakan respons forgot-password dan tambahkan throttle route-level. **SEC-C-06**.
3. Terapkan global active-user check atau custom Fortify authentication pipeline. **SEC-C-07**.
4. Bersihkan atau batasi akses `storage/inertia-devtools`; tambahkan retention log. **SEC-C-08, SEC-C-10**.
5. Tambah negative tests untuk cross-account/ISO download dan owner mismatch.

### 9.11D.3 — P2 / Hygiene dan kelanjutan UI backlog

1. Ganti raw SQL order-by dengan Query Builder dan evaluasi ulang sink `dangerouslySetInnerHTML`. **SEC-C-12**.
2. Sentralisasi validasi upload/FormRequest dan cek hasil `Storage::put()`. **SEC-C-13**.
3. Perbaiki root path work-form ISO. **SEC-C-14**.
4. Selesaikan UI/IA/A11Y backlog B.5: `P1-01`, `P1-05`, `P1-09`, `P2-01`, `P2-02`, `P2-03`, `P2-06`, `P2-07`, `P2-08`, `P2-09`, `A11Y-09`, `A11Y-10`, `A11Y-11`, `P3-01`–`P3-03`. **SEC-C-15**.
5. Dokumentasikan kebijakan data AI pihak ketiga bila API key produksi akan dipakai.

**Tidak ada bagian dari 9.11D yang dikerjakan pada 9.11C.**

---

## 24. Risiko Residual dan Kriteria Penerimaan

Risiko residual setelah audit (belum diremediasi):

- Dependency exploitability bergantung pada deployment, tetapi advisory tetap terbuka.
- Demo accounts tetap dapat dipakai di workspace lokal.
- Sensitive public-disk exposure bersifat latent sampai symlink/webserver alias dibuat.
- Authorisasi ISO masih mengandalkan kepercayaan pada keanggotaan group untuk sebagian download.
- Tidak ada jaminan proxy/TLS/WAF eksternal karena tidak diuji.
- Tidak ada formal penetration test, screen reader, axe/Lighthouse, atau cross-browser verification.

Kriteria penerimaan sebelum status security dapat naik menjadi PASS WITH WARNINGS:

- Semua blocker 9.11D.1 selesai dan dibuktikan dengan audit/test baru.
- Tidak ada kredensial default yang dapat login ke environment selain lokal terisolasi.
- Tidak ada dokumen sensitif yang dapat diunduh tanpa authorization.
- `composer audit` bersih untuk runtime packages.
- Config produksi dan security header terverifikasi pada environment target.

---

## 25. Integritas Workspace, Database, dan Artefak

| Pemeriksaan | Hasil |
|---|---|
| Baseline manifest | `%TEMP%\simbpt-911c-manifest-before.txt`; 1.039 baris, terdiri dari 1 baris artefak generator dan 1.038 entri hash valid |
| Manifest akhir audit | `%TEMP%\simbpt-911c-manifest-final.txt`; 1.039 entri hash valid |
| Exclusion | `node_modules`, `vendor`, `public\build`, `storage`, `.git` |
| Selisih hash sebelum vs sesudah probe | 0 |
| Selisih hash sebelum vs final | 1 entri baru: `TAHAP_9_11C_SECURITY_AUDIT_REPORT.md` |
| Perubahan workspace oleh tooling | Tidak ada; satu-satunya file baru adalah laporan ini |
| DB hash baseline/akhir | `76D546B1247C11CCB38E662C3A53B677451A83704742D351BB232D7B787E5602` |
| DB size | 15.183.872 byte |
| DB integrity | `ok`, foreign key check 0 |
| Log hash sebelum/sesudah probe | `3E23851E4075730255D3E1F7F52ED9623DB14515EA09610BB744D218919E6A34` (tidak berubah) |
| Git | Tidak tersedia (`fatal: not a git repository`) |

Catatan: hash DB 9.11C berbeda dengan akhir B.5 (`079247BB6E85F85C1A7DE5B4B318EDA50DB794B6104FEA067D73C3D6032821BE`) sebelum baseline 9.11C dicatat. Tidak ada perubahan data yang disengaja dalam 9.11C; perbedaan terjadi sebelum baseline tahap ini dan tidak di-revert.

Semua artefak probe berada di `%TEMP%`, bukan di workspace. Pengecualian manifest mengikuti baseline yang sudah dipakai B.5.

---

## 26. Keterbatasan Bukti

- Tidak ada pengujian produksi, external service mutation, brute-force, destructive exploit, atau malicious upload.
- Tidak ada akses ke konfigurasi webserver/reverse proxy/TLS/WAF; header dan lintasan HTTPS hanya dinilai dari aplikasi dan config.
- `public/storage` belum ada secara lokal, sehingga SEC-C-03 tidak didemonstrasikan dengan unduhan langsung; statusnya latent berdasarkan config dan panduan deploy.
- Probe HTTP memakai session/cache array; Secure/HttpOnly cookie runtime tidak sepenuhnya teramati, hanya dikonfirmasi dari config.
- `npm audit --package-lock-only` dijadikan bukti audit stream; tidak dijalankan ulang dalam sesi final.
- Tidak ada `axe`/Lighthouse, screen reader, formal contrast measurement, atau cross-browser testing; klaim aksesibilitas tidak diperluas dari B.5.
- Tidak ada Git history, sehingga perubahan historis tidak dapat dibandingkan per commit.
- Vendor dependency advisories dinilai dari metadata lokal; exploitability tidak dibuktikan dengan proof-of-concept.
- `composer audit` melakukan lookup metadata read-only; tidak ada install/update.
- Secret tidak dibuka nilainya, tidak diuji rotasi, dan tidak dicantumkan lengkap.

---

## 27. Kesimpulan Akhir dan STOP

**Eksekusi audit:** selesai dengan bukti yang dapat direproduksi.  
**Postur keamanan untuk produksi:** **FAIL**.  
**Alasan:** empat risiko High aktif/latent dependency, kredensial demo, sensitive public storage, dan config drift ditambah sejumlah temuan Medium. B5 **PASS WITH WARNINGS / READY WITH WARNINGS** hanya berlaku untuk kesiapan UI/UX lokal dan tidak dapat diartikan sebagai clearance keamanan produksi.

**Rekomendasi keputusan:** jangan mengevakuasi status FAIL menjadi PASS sampai 9.11D.1 selesai dan diverifikasi ulang.

**STOP — 9.11C ditutup di sini.** Tidak ada 9.11D yang dimulai. Tidak ada perbaikan, install, update, migrasi, config change, cleanup, refactor, rotasi secret, penghapusan data, atau pengujian produksi yang dilakukan.
