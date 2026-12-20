# FASE 10.2 — ISO Access Investigation Report

**Tanggal:** 2026-11-26  
**Workspace:** `E:\WEBApp\sim-bpt`  
**Metode:** read-only source/test/report audit + targeted test execution (`APP_ENV=testing`)  
**Tujuan:** menemukan penyebab HTTP 403 pada akses ISO dan menyusun rencana perbaikan.

---

## 1. Executive Summary

- Error yang dilaporkan historically adalah **E‑01**: petugas ISO dengan `access_modules=["iso"]` login → `/dashboard` → redirect `/permohonan` → **403**.
- Penyebab historis: `DashboardController` dulu melakukan redirect hard-code ke `route('requests.index')` (`/permohonan`), padahal route tersebut berada di grup middleware `module:brigade,reporting`. Petugas ISO tidak memiliki kedua modul itu, sehingga `EnsureModuleAccess` menolak dengan 403.
- **Status saat ini: E‑01 sudah FIXED di source dan ter-cover regression test.** `/dashboard` kini memilih landing berdasarkan modul yang benar-benar diakses dan jabatan ISO aktif; target ISO adalah `iso-17025.test-requests.index` (`/iso-17025/permohonan-pengujian`).
- Verifikasi langsung: `vendor\bin\pest.bat --filter UserModuleAccessTest` → **12 test / 85 assertion lolos, exit 0**.
- `OPERATIONAL_READINESS_ASSESSMENT_REPORT.md` dan `P0_3_FRESH_SMOKE_TEST_REPORT.md` masih menyatakan E‑01 OPEN/FAIL. Itu adalah **stale documentation**: P0.3 memang tidak mengubah kode, sedangkan perbaikan E‑01 dibuat setelahnya dan diverifikasi ulang oleh laporan 9.10C dan 9.11A.
- 403 lain yang masih terlihat pada akun ISO umumnya **by design** (module/role/position gate), bukan bug. Yang benar-benar open adalah:
  - inkonsistensi grant `master_data` vs route `role:admin`,
  - **D4‑02** upload arsip ISO lintas objek (kebalikan dari 403: authorization yang kurang),
  - route prototipe DPI/Serangan OPT yang tetap 200 placeholder,
  - sidebar logo yang bisa mengarahkan petugas ISO tanpa jabatan ke 403.
- Keputusan user sudah diperoleh pada sesi ini:
  - low-risk fixes + default fail-closed diizinkan,
  - ORA boleh di-refresh,
  - target environment belum tersedia → item target tetap BLOCKED.

**Kesimpulan FASE 10.2:** penyebab 403 ditemukan dan perbaikannya sudah ada di kode. Tidak ada perbaikan kode baru yang diperlukan untuk E‑01; yang diperlukan adalah koreksi status laporan dan penutupan item terkait di FASE 10.4/10.5/10.7.

---

## 2. Scope dan Metode

### Source yang diperiksa

- `app/Http/Controllers/DashboardController.php`
- `app/Http/Middleware/EnsureModuleAccess.php`
- `app/Http/Middleware/EnsureIsoPersonnelPosition.php`
- `app/Http/Middleware/EnsureRole.php`
- `app/Models/User.php`
- `routes/web.php`
- `bootstrap/app.php`
- `resources/js/components/app-sidebar.tsx`
- `resources/js/config/navigation.ts`, `route-map.ts`, `navigation.test.ts`
- `tests/Feature/UserModuleAccessTest.php`, `RoleBoundaryTest.php`, `IsoTestRequestWorkflowTest.php`, `IsoArchiveAuthorizationTest.php`
- `app/Support/IsoAuthorization.php`
- `app/Http/Controllers/IsoRecordArchiveController.php`
- Laporan: `P0_3_FRESH_SMOKE_TEST_REPORT.md`, `E01_LANDING_PAGE_REMEDIATION_REPORT.md`, `TAHAP_9_10C_PERFORMANCE_VERIFICATION_REPORT.md`, `TAHAP_9_11A_UI_UX_AUDIT_REPORT.md`, `OPERATIONAL_READINESS_ASSESSMENT_REPORT.md`

### Metode

- Static code tracing dari `/dashboard` sampai controller/middleware/route target.
- Rekonsiliasi timestamp dan klaim antar laporan.
- Eksekusi targeted test dengan PHPUnit/Pest pada environment `testing` (DB in-memory), bukan environment produksi/UAT.

---

## 3. Gejala Historis (P0.3)

| Item | Bukti |
|---|---|
| Reproduksi | `P0_3_FRESH_SMOKE_TEST_REPORT.md:48-56` |
| Alur | login `iso-pelayanan-konsumen@admin.com` → 302 `/dashboard` → 302 `/permohonan` → 403 “Akses ditolak” |
| Dampak | Petugas ISO tidak mendapat halaman kerja yang sah setelah login |
| Klasifikasi saat itu | P1 aktif, E‑01 |

Catatan penting: `P0_3_FRESH_SMOKE_TEST_REPORT.md:7` menyatakan eksplisit **“Perubahan kode: TIDAK ADA. P0.3 murni pengujian.”** Jadi laporan tersebut adalah bukti gejala pada waktu itu, bukan bukti kondisi kode saat ini.

---

## 4. Root Cause

1. `DashboardController` dulu hardcoded redirect petugas ke `requests.index`.
2. `requests.index` = `/permohonan` berada di grup `Route::middleware('module:brigade,reporting')` (`routes/web.php:723-739`).
3. `EnsureModuleAccess` (`app/Http/Middleware/EnsureModuleAccess.php:15-21`) menolak user non-admin yang tidak memiliki salah satu modul yang diizinkan.
4. Akun ISO hanya memiliki `access_modules=["iso"]`, sehingga 403 adalah konsekuensi logis dari redirect yang salah, bukan dari otorisasi ISO.

Dengan kata lain: **salah arah redirect**, bukan salah konfigurasi role/module.

---

## 5. Status Kode Saat Ini — FIXED

| Lokasi | Bukti |
|---|---|
| `app/Http/Controllers/DashboardController.php:33-39` | Redirect memanggil `route($this->petugasLandingRoute($user))`, bukan hardcode `requests.index`. |
| `DashboardController.php:229-254` | `petugasLandingRoute()` memilih: brigade → `requests.index`; ISO + `IsoPersonnel` aktif → `iso-17025.test-requests.index`; reporting → `opt-report-recap.index`; otherwise `abort(403, 'Akun Anda belum memiliki modul yang dapat dibuka...')`. |
| `routes/web.php:64` | `/dashboard` tidak di-gate `module:`/`role:`, sehingga keputusan controller bersifat final. |
| `routes/web.php:214-476` | Rute ISO berada di grup `iso.position`; target landing terdaftar di `:378-379`. |
| `EnsureIsoPersonnelPosition.php:24-33` | Non-admin wajib punya grant `iso`, personel aktif, dan jabatan sesuai. |
| `E01_LANDING_PAGE_REMEDIATION_REPORT.md:29,41-45,57-61` | Perbaikan terdokumentasi PASS dengan bukti browser lokal. |
| `TAHAP_9_10C_PERFORMANCE_VERIFICATION_REPORT.md:256,345,359` | Re-verifikasi setelah perbaikan: ISO → `/iso-17025/permohonan-pengujian` 200; E‑01 tidak kambuh. |
| `TAHAP_9_11A_UI_UX_AUDIT_REPORT.md:22,345` | E‑01 dinyatakan **CLOSED / REMEDIATED**. |

### Test evidence (dijalankan ulang pada sesi ini)

```text
vendor\bin\pest.bat --filter UserModuleAccessTest
Tests:  12 passed
Assertions: 85
Exit: 0
```

Cakupan test:
- `:62-78` petugas ISO + jabatan aktif → `/dashboard` redirect ke `iso-17025.test-requests.index`, target 200.
- `:80-86` petugas brigade tetap ke `/permohonan`.
- `:88-94` petugas reporting → `opt-report-recap.index`.
- `:96-102` petugas ISO tanpa jabatan aktif → 403 eksplisit.
- `:36-60` penolakan lintas modul tetap berlaku.

---

## 6. Rekonsiliasi Laporan

| Laporan | Klaim | Penilaian FASE 10.2 |
|---|---|---|
| `P0_3_FRESH_SMOKE_TEST_REPORT.md:48-56` | E‑01 FAIL | Historical; benar pada saat pengujian, tetapi tidak mencerminkan kode saat ini. |
| `E01_LANDING_PAGE_REMEDIATION_REPORT.md:5,88` | E‑01 PASS | Sesuai kode dan test saat ini. |
| `TAHAP_9_10C...:345,359` | E‑01 tetap teratasi | Mendukung (re-verifikasi setelah perbaikan). |
| `TAHAP_9_11A...:345` | CLOSED / REMEDIATED | Mendukung. |
| `OPERATIONAL_READINESS_ASSESSMENT_REPORT.md:40,56,135,261,285,326,398,402,463,482` | E‑01 OPEN, P1, blocker | **Stale**. Perlu di-refresh di FASE 10.7. |

Timestamp pendukung: `DashboardController.php` terakhir ditulis 2026‑11‑25 19:09; ORA ditulis 2026‑11‑26 15:14 tetapi masih mengutip P0.3.

---

## 7. Inventaris 403 pada Akses ISO

### 7.1 By design — tidak perlu perbaikan

| Gate | Bukti | Penilaian |
|---|---|---|
| `module:` lintas modul | `EnsureModuleAccess.php:15-21`; `UserModuleAccessTest.php:36-60`; `RoleBoundaryTest.php:15-35` | Petugas ISO ditolak di `/permohonan`, `/master-database`, `/dashboard/brigade`, `/pengguna`, dll. Sesuai desain. |
| `iso.position:` | `EnsureIsoPersonnelPosition.php:16-33`; `IsoTestRequestWorkflowTest.php:100-126` | Jabatan/personel aktif wajib. Sesuai desain. |
| `role:admin` | `routes/web.php:483-543`; `IsoDocumentManagementTest.php:115-124` | Dokumen/peralatan/personel ISO admin-only. Sesuai desain. |
| `IsoAuthorization` per objek | `IsoAuthorization.php:16-25,57-234,279-300`; `IsoAuthorizationTest.php:50,86,105,160,227` | Default deny + admin bypass. Sesuai desain. |
| Workflow status/owner | `IsoTestRecordController.php:334-343,470,521`; `IsoTestRequestController.php:1951-1961` | Fail-closed. Sesuai desain. |
| `private.file` | `PrivateFileController.php:18-25`; `PrivateFile.php:15-65` | 403 user nonaktif, 404 berkas tidak ada. Sesuai desain. |

### 7.2 Open / perlu tindakan

| Item | Sifat | Status | Rencana |
|---|---|---|---|
| `master_data` grant vs `role:admin` | Inkonsistensi kebijakan | Open | Hapus `master_data` dari grant yang bisa diberikan (disetujui user). |
| D4‑02 upload arsip ISO | **Missing 403**, bukan 403 berlebih | Open/DEFERRED | Terapkan `IsoAuthorization` pada upload + negative test (disetujui user). |
| Sidebar logo ISO | UI alignment | Open | Arahkan ke `/dashboard` bila tidak ada `iso_position` aktif (disetujui user). |
| Prototipe `/pelaporan-dpi`, `/serangan-opt` | Residual W‑03 | Accepted residual | Route tetap 200 placeholder; flag compile-time false. Tidak diubah. |
| P1‑01 menu “Referensi Pengendalian OPT” | Sudah diperbaiki | Closed | `navigation.ts:161-166` sudah `adminOnly: true`; laporan lama stale. |
| E‑01 | Sudah diperbaiki | Closed in code | Refresh status ORA di FASE 10.7. |

---

## 8. Detail Item Open

### 8.1 `master_data` grant

- `User.php:59-64` masih memasukkan `master_data` dalam `ACCESS_MODULES`.
- `UserController.php:71-72,119-120` menerima semua key dari konstanta tersebut.
- Semua route Master Data berada di `role:admin` (`routes/web.php:483,545-563,610-637`).
- `MasterDataResourcePageTest.php:31-42` membuktikan petugas dengan grant `master_data` tetap 403.
- `MASTER_DATA_ACCESS_MATRIX.md:3,18-19,32,52` menyebut desain ini sebagai proposal, bukan implementasi.
- **Keputusan user:** hapus dari grant yang bisa diberikan; stale value di DB tetap tidak beri akses.

### 8.2 D4‑02 — upload arsip

- `IsoRecordArchiveController.php:129-147` (`storeWorksheet`) dan `:149-183` (`storeDocument`) tidak memanggil `IsoAuthorization`.
- Route hanya membatasi jabatan: `routes/web.php:313-315` (`analis`) dan `:449-452` (`koordinator_administrasi`).
- `IsoAuthorization.php:168-220` sudah punya `canAccessArchive()` untuk download/preview (`:185-220` controller), tetapi tidak dipakai saat upload.
- `IsoArchiveAuthorizationTest.php:85-134` baru menguji download/preview.
- **Keputusan user:** terapkan fail-closed per-object authorization untuk upload + negative test.

### 8.3 Sidebar logo

- `app-sidebar.tsx:190-199` memilih `/iso-17025/permohonan-pengujian` hanya berdasarkan `modules.includes('iso')`.
- `HandleInertiaRequests.php:53-55` sudah membagikan `auth.iso_position`.
- Tanpa jabatan aktif, target tersebut 403 (`EnsureIsoPersonnelPosition.php:26-33`), sementara backend landing sudah menangani fallback dengan pesan jelas.
- **Keputusan user:** arahkan non-admin ke `/dashboard` bila `iso_position` tidak aktif.

---

## 9. Rencana Perbaikan

| No | Tindakan | Phase | Status |
|---:|---|---|---|
| 1 | Koreksi status E‑01 di ORA dan matriks readiness | 10.7 | Akan dilakukan |
| 2 | Hapus `master_data` dari assignable grants + update test/UI | 10.4 | Sedang dikerjakan |
| 3 | `IsoAuthorization` pada upload arsip + negative test | 10.4/10.5 | Sedang dikerjakan |
| 4 | Enforce verifier≠analyst dan approver≠verifier | 10.4 | Sedang dikerjakan |
| 5 | Sidebar logo lintas `/dashboard` | 10.4 | Sedang dikerjakan |
| 6 | D5‑01 `csrf_token` redaction | 10.5 | Sedang dikerjakan |
| 7 | Koreksi drift dokumen 46→52 / 84→86 / `storage:link` | 10.5 | Sedang dikerjakan |
| 8 | Alias `/laporan/ekspor` → `/laporan/export` | 10.4 | Sedang dikerjakan |
| 9 | Full regression dengan storage terisolasi | 10.6 | Akan dilakukan |
| 10 | Refresh ORA + laporan final 10.7 | 10.7 | Akan dilakukan |

Item yang **tidak** diubah: target environment, data UAT, akun/role selain kebijakan yang disetujui, DB/migrasi, deploy, flag prototipe.

---

## 10. Verification Plan

1. Targeted PHP test untuk setiap perubahan (user access, archive auth, ISO workflow, reports).
2. `tsc --noEmit` + JS test + `vp build` untuk perubahan frontend.
3. `php artisan route:list` untuk memastikan alias `/laporan/ekspor` dan route lama tetap ada.
4. Full PHP suite dengan `LARAVEL_STORAGE_PATH` ke temp directory.
5. `app:verify-backup` terhadap artefak backup yang sudah ada (read-only).
6. Manifest SHA-256 sebelum/sesudah untuk membuktikan tidak ada perubahan di luar file yang diizinkan.

---

## 11. Risk Assessment

| Risiko | Mitigasi |
|---|---|
| Perubahan policy memecah workflow test existing | Update fixture test dengan actor berbeda, bukan melemahkan aturan |
| Stale grant `master_data` di DB | Tetap ditolak route `role:admin`; tidak ada menu |
| Upload authorization terlalu ketat | Pakai helper relatedness yang sama dengan `canAccessArchive()`, admin bypass dipertahankan |
| ORA contradiction | Addendum tanggal + edit baris status kunci, verdict tetap NOT READY bila blocker target ada |
| Target belum ada | Semua klaim produksi ditandai BLOCKED/NOT TESTED |

---

## 12. Kesimpulan

Penyebab HTTP 403 E‑01 adalah **redirect landing yang salah ke route `module:brigade,reporting`**, dan perbaikannya **sudah aktif serta terverifikasi**. FASE 10.2 menutup investigasi dengan status **ROOT CAUSE IDENTIFIED — FIX VERIFIED IN CODE**. Tindakan lanjutan yang masih open bukan lagi E‑01, melainkan konsistensi kebijakan akses dan otorisasi yang sedang dikerjakan di FASE 10.4/10.5, lalu diverifikasi di 10.6 dan direfleksikan di 10.7.

**Handoff:** FASE 10.3 (Database Integrity & UAT Closure) dapat berjalan paralel; tidak ada blocker dari FASE 10.2 untuk pemeriksaan DB.
