# TAHAP 9.11D.4 — Remaining Security Findings Remediation Report

| Item | Nilai |
|---|---|
| Tanggal | 2026-11-26 |
| Workspace | `E:\WEBApp\sim-bpt` (bukan Git repository) |
| Ruang lingkup | Backlog keamanan yang tersisa setelah 9.11D.1–D.3 |
| Status tahap | **SELESAI — PASS WITH WARNINGS** |
| Production readiness | **CONDITIONAL** — gate `DEPLOYMENT_CHECKLIST.md` wajib dijalankan di environment target |
| Diff authority | Manifest SHA-256 `%TEMP%\simbpt-911d4-manifest-before.txt` vs `%TEMP%\simbpt-911d4-manifest-final.txt` |
| Stop condition | Dipatuhi: 9.11D.5, deployment, dan production configuration **tidak** dimulai |

---

## 1. Executive Summary

Fase A (audit backlog) menemukan satu temuan **Medium** yang masih benar-benar eksploitable pada kode terkini: endpoint download/preview arsip pengujian ISO hanya memeriksa jabatan (role/position), bukan hubungan dengan objek permohonan yang diminta. Akun dengan jabatan `koordinator_administrasi`, `koordinator_teknis`, atau `analis` dapat menebak ID arsip dan membaca berkas permohonan lain. Temuan ini diberi ID **D4-01**, direproduksi dengan test negatif (HTTP 200 untuk akun tidak terkait), lalu diperbaiki dengan otorisasi per-objek terpusat.

Satu temuan lain (**D4-02**, upload arsip ke permohonan/rekaman lain) juga berhasil direproduksi, tetapi perbaikannya akan mengubah aturan kepemilikan workflow yang saat ini di-encoded oleh test regresi yang ada. Sesuai batas scope, temuan ini **DEFERRED** dan memerlukan keputusan produk, bukan patch sepihak.

Seluruh kontrol D.1–D.3 tetap utuh: `composer audit` bersih, private storage tetap privat, signed route masih `auth → verified → signed`, kredensial demo tidak muncul di UI/seeder, dan `.env` lokal tidak berubah.

Verdict: **PASS WITH WARNINGS**. Tidak ada regression; satu temuan Medium ditutup dan terverifikasi, sisanya didefer dengan alasan terdokumentasi.

---

## 2. Status Tahap

| Paket | Status |
|---|---|
| Fase A — inventarisasi & verifikasi ulang backlog | SELESAI |
| Fase B — scope D.4 (D4-01) | SELESAI |
| Fase C — regression & quality gates | SELESAI |
| Fase D — pelaporan & STOP | SELESAI |
| 9.11D.5 | TIDAK DIMULAI |

---

## 3. Referensi Audit

Dibaca dan dievaluasi terhadap kode aktual:

1. `TAHAP_9_11C_SECURITY_AUDIT_REPORT.md` — register SEC-C-01…SEC-C-15, kriteria penerimaan, risiko residual.
2. `TAHAP_9_11D_SECURITY_REMEDIATION_REPORT.md` — status D.1–D.3 dan warning terbuka.
3. `TAHAP_9_11B_5_FINAL_UI_UX_VERIFICATION_REPORT.md` — backlog P1/P2/A11Y/P3.
4. `TAHAP_9_9_ROUND1_SYSTEM_AUDIT_REPORT.md` — SEC-01…SEC-05.
5. `P0_1_LHU_APPROVAL_REMEDIATION_REPORT.md`, `P0_2_DPI_SERANGAN_OPT_REMEDIATION_REPORT.md`, `TAHAP_F10_PRODUCTION_CONFIG_AUDIT_REPORT.md`.
6. Kondisi aktual: `bootstrap/app.php`, `routes/web.php`, `app/Providers/FortifyServiceProvider.php`, middleware keamanan, `app/Support/IsoAuthorization.php`, `app/Support/PrivateFile.php`, controller ISO, storage, test suite, dan dependency.

---

## 4. Baseline Git

Workspace **bukan Git repository**. Baseline yang dipakai:

| Artefak | Nilai |
|---|---|
| Manifest sebelum | 1.061 entri SHA-256, `%TEMP%\simbpt-911d4-manifest-before.txt` |
| Eksklusi manifest | `node_modules`, `vendor`, `public\build`, `storage`, `.git` |
| Backup file relevan | `%TEMP%\simbpt-911d4-backup\` — versi **sebelum** D.4 direkonstruksi dari edit dan diverifikasi **hash-nya sama persis dengan manifest baseline** untuk `IsoAuthorization.php` (`083DC3A4…`) dan `IsoRecordArchiveController.php` (`AA360DA9…`); versi sesudah juga disimpan |
| Artefak test baseline | `%TEMP%\simbpt-911d4-tests-baseline.log` |

Catatan: backup sebelum perubahan dibuat secara retrospektif dari pasangan edit yang tercatat, bukan dari Git; kesetiaannya dibuktikan oleh hash baseline yang identik.

---

## 5. Baseline Database

| Artefak | Sebelum D.4 | Sesudah D.4 |
|---|---|---|
| `database/database.sqlite` | `4C49E2AAC8CC24ED0EECCF27C50E9F6EA2D2DF0DF972965A2D0828ADBAA21E00` | `D3FAA2D2C946278EFA4CA56A644B8A9DEC7BA2CFA309411248C3ED9DD41720A4` |
| Ukuran | 15.183.872 byte | 15.183.872 byte |
| `sessions` | 88 | 89 (1 baris sesi lokal dari verifikasi header HTTP) |
| `PRAGMA integrity_check` | — | `ok` |
| `PRAGMA foreign_key_check` | — | `ok` (0 baris) |
| `users` / `audit_logs` | 11 / 102 | 11 / 102 |
| `must_change_password=true` | 6 | 6 |
| 2FA secret terisi | 0 | 0 |
| `.env` lokal | `FE58C1649B441B78D5B4DB7A16571E0F92CD680989A21B50AD4FA3E026F3C7B6` | **hash sama** |

Hash file DB berubah karena `SESSION_DRIVER=database`: request GET ke `/login` untuk verifikasi header menulis satu baris sesi. Data aplikasi tidak berubah (users, audit_logs, dan `must_change_password` identik; ukuran file sama). Tidak ada DML aplikasi, migrasi, perubahan skema, atau perubahan akun. Test memakai database uji terpisah/`Storage::fake('local')`.

---

## 6. Backlog Security Findings (Fase A)

| Finding ID | Severity | Status sebelumnya | Kondisi aktual | Risiko | Tindakan |
|---|---|---|---|---|---|
| SEC-C-01 | High | Open | `composer audit` 0 advisory; framework 13.44.1 | Tertutup | VERIFIED (D.1.1), tidak diulang |
| SEC-C-02 | High | Open | Tidak ada kredensial demo di UI/seeder; akun DB lokal sengaja tidak diubah | Tertutup di kode | VERIFIED (D.1.2); residual akun lokal = ACCEPTED RISK |
| SEC-C-03 | High (latent) | Open | `public/storage` tidak ada; disk `local` + route signed | Tertutup | VERIFIED (D.1.3), tidak diulang |
| SEC-C-04 | High (deployment) | Open | Header hadir; profil produksi di-template; target belum diverifikasi | Deployment-dependent | VERIFIED parsial; gate produksi DEFERRED |
| SEC-C-05 | Medium | Open | Audit/NCR/request terotorisasi per-objek; **arsip belum** | Medium | Bagian terdahulu VERIFIED; celah arsip → **D4-01 FIXED** |
| SEC-C-06 | Medium | Open | Respons seragam + throttle 5/menit aktif | Tertutup | VERIFIED (D.2.2) |
| SEC-C-07 | Medium | Open | `EnsureUserIsActive` + Fortify auth check aktif | Tertutup | VERIFIED (D.2.3) |
| SEC-C-08 | Medium/Low | Open | Snapshot devtools 1 berkas; redaksi + TTL aktif | Tertutup | VERIFIED (D.2.4) |
| SEC-C-09 | Medium/Low | Open | `invalidateSessions()` dipakai reset/change/deactivate/delete | Tertutup | VERIFIED (D.1.5) |
| SEC-C-10 | Low | Open | Logging daily/14 hari | Tertutup | VERIFIED (D.2.4) |
| SEC-C-11 | Medium | Open (kondisional) | Boost/Inertia devtools false di produksi | Tertutup | VERIFIED (D.1.4) |
| SEC-C-12 | Low | Hardening | 0 `dangerouslySetInnerHTML`, order-by whitelist | Tertutup | VERIFIED (D.3.1) |
| SEC-C-13 | Low | Open | Upload terpusat, hasil `store()` dicek | Tertutup | VERIFIED (D.3.2) |
| SEC-C-14 | Low | Open | Work-form path divalidasi | Tertutup | VERIFIED (D.3.3) |
| SEC-C-15 | Low | Open | UI backlog sebagian besar closed | Tertutup sebagian | VERIFIED; P2-08/P2-09 dibawa sebagai warning |
| **D4-01** | **Medium** | Baru, terverifikasi | Download/preview arsip ISO hanya cek posisi | **Medium** | **FIXED + VERIFIED di D.4** |
| **D4-02** | Medium/Low | Baru, terverifikasi | Upload arsip ke request/record asing masih diterima (302) | Medium/Low | **DEFERRED** — butuh keputusan workflow |
| SEC-01 (9.9) | P0/High | Warning | Route legacy `issue-lhu` 0 aktif; `issueLhu()` fail-closed | Tertutup | VERIFIED via P0.1 + test |
| SEC-02 (9.9) | P1 | Warning | Admin bypass eksplisit masih berlaku | Disetujui | ACCEPTED RISK (kebijakan sistem) |
| SEC-03 (9.9) | P1 | Warning | Prototipe DPI/OPT dinonaktifkan pada P0.2 | Rendah | DEFERRED |
| SEC-04 (9.9) | P2 | Warning | Nilai master nonaktif historis masih diterima | Rendah | ACCEPTED RISK (F-4/F-5) |
| SEC-05 (9.9) | P3 | Warning | 2FA/passkey kondisional; limiter login/2FA/passkey ada | Rendah | DEFERRED ke gate produksi |
| CSP `unsafe-inline` | Low | Warning D | Masih ada untuk script/style (Inertia/Vite) | Low | DEFERRED |
| P2-08 | Low | Accepted | Tabel data panjang, bukan overflow halaman | Low | ACCEPTED RISK (desain) |
| P2-09 | Low | Partial | 30/30 token ≥ 4,5:1; axe/Lighthouse belum | Low | DEFERRED |

---

## 7. Scope yang Dipilih

Hanya **D4-01**: otorisasi per-objek untuk `IsoRecordArchiveController::download()` dan `::preview()`.

Alasan: temuan ini (a) masih eksploitable pada kode terkini, (b) dapat direproduksi secara non-destruktif, (c) perbaikannya lokal pada satu helper + satu controller, (d) tidak mengubah skema, dependency, konfigurasi, atau business logic, dan (e) memiliki test regresi yang jelas.

---

## 8. Scope yang Dikecualikan

- **D4-02** — upload arsip ke objek asing. Reproduksi berhasil (`302` untuk koordinator tidak terkait dan analis tidak terkait), tetapi test regresi existing (`IsoTestRequestWorkflowTest`) secara eksplisit menetapkan bahwa jabatan aktif cukup untuk mengarsipkan lembar kerja/LHU pada permohonan mana pun. Mengubahnya berarti mengubah aturan workflow; **STOP** pada temuan ini sesuai instruksi.
- **CSP hardening** — memerlukan nonce/hash lintas Inertia/Vite dan berisiko regressi; bukan perubahan minimal.
- **P2-08 / P2-09** — desain dan cakupan tooling, bukan perbaikan keamanan yang layak dalam scope ini.
- **Akun demo lokal** — dilarang diubah oleh instruksi.
- **Environment produksi** — tidak tersedia; gate tetap di `DEPLOYMENT_CHECKLIST.md`.
- Dependency, migrasi, storage, config, deployment, cleanup file, dan phase berikutnya.

---

## 9. Temuan yang Sudah Tertutup Otomatis

SEC-C-01…SEC-C-15 tidak dikerjakan ulang. Verifikasi ulang singkat: `composer audit` 0 advisory; `private-file` masih `web → auth → verified → signed`; 0 referensi `disk('public')` di `app/**/*.php`; tidak ada string kredensial demo di UI/seeder; `EnsureUserIsActive`, `ThrottlePasswordReset`, `UniformPasswordResetLinkResponse`, `invalidateSessions()`, dan 5 negative test ISO masih aktif. SEC-01 (9.9) juga tetap tertutup.

---

## 10. Temuan yang Diperbaiki (D4-01)

**Gejala:** akun `petugas` aktif dengan jabatan `koordinator_administrasi`, `koordinator_teknis`, atau `analis` dan modul ISO dapat membuka `/iso-17025/arsip-pengujian/{id}/unduh` dan `/lihat` milik permohonan lain hanya dengan mengganti ID.

**Reproduksi aman:** test baru `tests/Feature/IsoArchiveAuthorizationTest.php` dibuat lebih dulu dengan `Storage::fake('local')` dan factory user/personnel. Sebelum perbaikan: 2 test gagal dengan `Expected 403 but received 200` (cross-coordinator dan cross-analyst). Log lengkap: `%TEMP%\simbpt-911d4-repro-archive.log`.

**Status akhir:** FIXED → VERIFIED.

---

## 11. Root Cause

`IsoRecordArchiveController::authorizeArchiveAccess()` hanya:

1. menolak `analis` mengakses arsip bukan `lembar_kerja`; dan
2. memastikan berkas ada.

Tidak ada pengecekan bahwa personel/user memiliki hubungan dengan `iso_test_request_id` pada arsip. Middleware rute `iso.position:...` bersifat coarse (berdasarkan jabatan), sehingga ID arsip menjadi satu-satunya "kunci". Ini melanggar prinsip explicit authorization dan least privilege pada objek per permohonan.

---

## 12. Implementasi Perubahan

1. `app/Support/IsoAuthorization.php`
   - Metode baru `canAccessArchive(?User, IsoRecordArchive): bool`.
   - Admin aktif tetap bypass (konsisten dengan kebijakan D.2.1).
   - User harus aktif, memiliki rekaman `IsoPersonnel` aktif, dan jabatannya termasuk mutu/teknis/administrasi.
   - Akses diberikan bila: uploader arsipnya sendiri; atau user terkait dengan permohonan via `isRequestRelated()`; atau untuk `lembar_kerja`, user adalah analis/verifikator/penyetuju rekaman terkait; atau reviewer mutu/teknis membuka lembar kerja yang masih menunggu verifikasi (`tercatat` / `perlu_perbaikan`) sesuai antrean verifikasi yang sudah ada.
   - Default deny.
2. `app\Http\Controllers\IsoRecordArchiveController.php`
   - `authorizeArchiveAccess()` menggantikan cek jabatan tunggal dengan `IsoAuthorization::canAccessArchive()` dan `abort(403, ...)` fail-closed.
   - Pengecekan keberadaan berkas (`404`) dipertahankan.
   - Dipakai bersama oleh `download()` dan `preview()`.
3. `tests/Feature/IsoArchiveAuthorizationTest.php` (baru)
   - Koordinator tidak terkait ditolak 403 untuk download **dan** preview; pemilik tetap 200.
   - Analis hanya dapat membuka lembar kerja yang terkait dengan rekamannya; lembar kerja rekaman lain ditolak 403.
   - Admin tetap 200; berkas hilang tetap 404.

Tidak ada perubahan pada upload, workflow, skema, route, atau config.

---

## 13. File yang Berubah

| File | Perubahan |
|---|---|
| `app/Support/IsoAuthorization.php` | +`canAccessArchive()`, 2 import model baru |
| `app\Http\Controllers\IsoRecordArchiveController.php` | +import `IsoAuthorization`, ganti logika `authorizeArchiveAccess()` |
| `tests/Feature/IsoArchiveAuthorizationTest.php` | **Baru**, 3 test |
| `resources/js/actions/App/Http/Controllers/IsoRecordArchiveController.ts` | Di-regenerate oleh `npm run build` (Wayfinder); bukan perubahan logika |
| `resources/js/routes/iso-17025/record-archives/index.ts` | Di-regenerate oleh `npm run build` (Wayfinder) |
| `resources/js/routes/iso-17025/test-records/archives/index.ts` | Di-regenerate oleh `npm run build` (Wayfinder) |
| `resources/js/routes/iso-17025/test-requests/archives/index.ts` | Di-regenerate oleh `npm run build` (Wayfinder) |
| `database/database.sqlite` | 1 baris sesi lokal baru (lihat §5), bukan DML aplikasi |
| `TAHAP_9_11D_4_REMAINING_SECURITY_REMEDIATION_REPORT.md` | **Baru**, laporan ini |

Backup dan artefak di `%TEMP%` (di luar workspace): `simbpt-911d4-backup\`, `simbpt-911d4-manifest-before.txt`, `simbpt-911d4-manifest-final.txt`, `simbpt-911d4-manifest.ps1`, `simbpt-911d4-repro-archive.log`, `simbpt-911d4-repro-upload.log`, `simbpt-911d4-archive-after.log`, `simbpt-911d4-tests-baseline.log`, `simbpt-911d4-tests-final.log`, `simbpt-911d4-security-tests.log`, `simbpt-911d4-audit.json`, `simbpt-911d4-npm-test.log`, `simbpt-911d4-types.log`, `simbpt-911d4-build.log`, `simbpt-911d4-contrast.log`, `simbpt-911d4-routes.txt`.

---

## 14. Security Test Results

| Pemeriksaan | Hasil |
|---|---|
| Reproduksi sebelum fix | 2/3 gagal: `403 expected, 200 received` |
| Test ISO auth setelah fix | 8/8 lolos, 49 assertion (`IsoArchiveAuthorizationTest` + `IsoAuthorizationTest`) |
| Test keamanan gabungan | **17/17 lolos, 82 assertion** (3 baru + 5 ISO + 9 D.1–D.3) |
| Authorized user | Pemilik arsip, admin, analis terkait, dan reviewer antrean → 200 |
| Unauthorized user | Koordinator tidak terkait → 403 download & preview; analis tidak terkait → 403 |
| Boundary | Arsip tanpa berkas → 404 |
| Private file & signed route | `private.file` masih `web → auth → verified → signed`; 0 `disk('public')` |

---

## 15. Regression Test Results

| Pemeriksaan | Baseline | Final |
|---|---|---|
| `php artisan test --compact` | 300 test, 298 lolos, 2 skip, 3.041 assertion, EXIT=0 | **303 test, 301 lolos, 2 skip, 3.049 assertion, EXIT=0** |

Seluruh fitur yang disebut pada instruksi (ISO management/download, private storage, signed route, object-level authorization, login, password reset, session revocation, active-user check, Brigade, Laboratorium, laporan OPT, master data, dokumentasi, dashboard) tetap lolos dalam suite penuh. Tiga test baru menambah 3 test / 8 assertion; tidak ada test yang dinonaktifkan atau assertion yang diturunkan.

---

## 16. Composer Audit

`composer audit --locked --format=json` → **EXIT=0**, `{ "advisories": [], "abandoned": [], "filter": [], "cooldown": [] }`. Tidak ada dependency yang di-update.

---

## 17. TypeScript / Vitest / Build

| Gate | Hasil |
|---|---|
| `npm test` | 8 file, **46/46 test**, EXIT=0 |
| `npm run types:check` | `tsc --noEmit`, EXIT=0 |
| `npm run build` | EXIT=0, 3.288 modul, warning fontaine (sudah ada sebelumnya) |
| `npm run check:contrast` | 30/30 pasangan token ≥ 4,5:1, EXIT=0 |
| `php -l` 3 file PHP | 3/3 tanpa syntax error |

---

## 18. Database Integrity

Hash DB berubah (`4C49E2AA…E00` → `D3FAA2D2…20A4`) karena satu baris sesi lokal (`sessions` 88 → 89) dari request verifikasi header; ukuran file sama. `PRAGMA integrity_check = ok`, `foreign_key_check = ok`. Jumlah baris aplikasi tetap: users 11, audit_logs 102, `must_change_password=true` 6, 2FA secret 0. Tidak ada migrasi, DML aplikasi, atau perubahan akun. `.env` lokal tidak berubah.

---

## 19. Log Verification

| Log | Baseline | Final | Pemeriksaan |
|---|---|---|---|
| `storage/logs/laravel.log` | `F3116ABF3467CA8A1FB07F89F7BA47D05CAA547716FA819DE2DE3141551D83AB` | **hash sama** | 0 baris `123456` / `admin@admin.com`; 0 entri `ERROR` baru setelah 12:00 pada 2026-11-26 |
| `storage/logs/browser.log` | `D69D69271F505D0599D1AF156862E614BBDCB716F67EE0407265EAE27A5636F2` | **hash sama** | 0 baris `123456` / `admin@admin.com`; hanya entri headless lama |

Header live `https://sim-bpt.test/login` (verifikasi, diredaksi): `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: …`, CSP hadir; cookie `secure; httponly; samesite=lax`; HSTS sengaja absen di lokal.

---

## 20. Residual Risk

1. **D4-02** — jabatan aktif masih cukup untuk mengarsipkan berkas ke permohonan/rekaman mana pun. Butuh keputusan produk tentang kepemilikan workflow.
2. CSP masih mengizinkan `'unsafe-inline'` untuk script/style.
3. Akun lokal existing masih dapat login sesuai instruksi; hanya UI/seeder yang dibersihkan.
4. Config produksi, `TRUSTED_PROXIES`, `APP_KEY`, secret manager, TLS end-to-end, dan HSTS belum diverifikasi di environment target.
5. Tidak ada penetration test formal, audit axe/Lighthouse, screen reader, atau cross-browser verification.
6. File DB berubah hash karena satu baris sesi lokal; data aplikasi tetap. Traffic lokal dapat menulis sesi baru bila aplikasi diakses setelah laporan ini.

---

## 21. Deferred Findings

| ID | Alasan | Residual risk |
|---|---|---|
| D4-02 | Perbaikan mengubah aturan workflow yang diuji existing; tidak ada persetujuan perubahan business logic | Akun berjabatan dapat mengarsipkan berkas ke objek asing |
| CSP nonce/hash | Perubahan lintas Inertia/Vite, risiko regresi tinggi, bukan minimal patch | `'unsafe-inline'` tetap diizinkan |
| P2-09 | Tidak ada dependency axe/Lighthouse; penambahan tooling di luar scope | Aksesibilitas hanya terverifikasi level token |
| Production gate | Environment target tidak tersedia dalam tahap ini | Production readiness tetap CONDITIONAL |
| SEC-03 / SEC-05 (9.9) | Prototipe DPI dinonaktifkan; 2FA/passkey bergantung flag produksi | Status akun bisa salah diasumsikan bila flag tidak diverifikasi |

---

## 22. Accepted Risks

| ID | Alasan |
|---|---|
| P2-08 | Tinggi halaman adalah konsekuensi tabel data; bukan overflow halaman; redesign di luar scope keamanan |
| SEC-02 (9.9) | Admin bypass adalah kebijakan sistem yang sudah ada dan dipertahankan secara konsisten (D.2.1) |
| SEC-04 (9.9) | Nilai master nonaktif historis diterima sebagai F-4/F-5 |
| Akun demo lokal | Instruksi eksplisit: jangan mengubah akun existing; perbaikan hanya UI + seeder |

---

## 23. Perubahan yang Tidak Dilakukan

Tidak ada: perubahan `.env`, rotasi secret, perubahan akun/role massal, migrasi/schema, DML, dependency update, perubahan config/deployment, perubahan storage privat yang sudah aman, cleanup/refactor unrelated, penghapusan test, pelemahan assertion, phase 9.11D.5, deployment, atau production configuration.

---

## 24. Production Readiness Assessment

**CONDITIONAL.** D.4 menutup satu celah authorization tambahan dan tidak menurunkan kontrol D.1–D.3. Namun kriteria penerimaan 9.11C yang bergantung environment target — config produksi, HSTS, trusted proxy, `APP_KEY`, secret manager, dan TLS end-to-end — belum terpenuhi di workspace ini. Gate wajib: `DEPLOYMENT_CHECKLIST.md` pada environment target sebelum deploy.

---

## 25. Kesimpulan dan Rekomendasi Tahap Berikutnya

**9.11D.4: SELESAI — PASS WITH WARNINGS.**

- Backlog keamanan diinventarisasi dan diverifikasi ulang terhadap kode aktual.
- D4-01 diperbaiki dan diverifikasi: 3 test baru, 8 test otorisasi, 17 test keamanan, suite penuh 303 test tanpa regression.
- D4-02 didefer dengan bukti reproduksi dan alasan keputusan produk.
- Data aplikasi DB, log, secret, storage, dan `.env` tetap dalam batas; satu baris sesi lokal dicatat sebagai perubahan file DB yang bukan DML aplikasi.
- Laporan ini dibuat sebagai artefak akhir.

**Rekomendasi:** (1) jalankan gate produksi di `DEPLOYMENT_CHECKLIST.md`; (2) ambil keputusan produk untuk D4-02 sebelum mengubah aturan upload ISO; (3) bila diperlukan, jadwalkan audit axe/Lighthouse sebagai tahap terpisah. **Tahap berikutnya tidak dimulai. STOP.**

---

### Manifest final

Manifest akhir: **1.063 entri** (baseline 1.061); delta 16 baris = 9 hash baru / 7 hash lama. Di luar laporan ini: 3 file PHP (2 dimodifikasi + 1 test baru), 4 file TS yang di-regenerate Wayfinder saat `npm run build`, dan `database.sqlite` (1 baris sesi lokal). Manifest lengkap: `%TEMP%\simbpt-911d4-manifest-final.txt` (hash laporan ini sengaja tidak dicantumkan agar ringkasan tetap stabil setelah edit terakhir).
