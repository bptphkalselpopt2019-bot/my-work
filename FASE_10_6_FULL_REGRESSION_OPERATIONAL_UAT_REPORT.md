# FASE 10.6 — Full Regression & Operational UAT Report

**Tanggal:** 2026-11-26  
**Workspace:** `E:\WEBApp\sim-bpt`  
**Isolasi test:** `LARAVEL_STORAGE_PATH=%TEMP%\opencode\sim-bpt-fase106-storage`  
**Target environment:** BELUM ADA (dikonfirmasi user)

---

## 1. Executive Summary

Gate regresi penuh lokal **lolos**. Untuk pertama kalinya dalam roadmap ini, seluruh suite PHP dijalankan ulang dengan storage test terisolasi di temp, bukan dilarang karena `SecurityRemediation911DTest.php` menulis ke `storage/app/private`. Semua perubahan FASE 10.4/10.5 ikut terverifikasi dalam suite tersebut.

Operational UAT tetap **sebagian**: hanya bukti lokal dan read-only yang tersedia. Brigade/Reporting BLOCKED karena tidak ada akun terverifikasi; smoke test browser produksi, header/TLS target, dan restore drill target **NOT TESTED**.

**Verdict:** `REGRESSION PASSED LOCALLY — OPERATIONAL UAT PARTIAL — TARGET-DEPENDENT ITEMS NOT TESTED`.

---

## 2. Gate PHP

Perintah:

```powershell
$env:LARAVEL_STORAGE_PATH='...\opencode\sim-bpt-fase106-storage'
vendor\bin\pest.bat --colors=never
```

Hasil:

| Metrik | Nilai |
|---|---|
| Total test | 311 |
| Passed | 309 |
| Skipped | 2 |
| Assertion | 3118 |
| Durasi | 93.715 ms |
| Exit | 0 |
| Log | `%TEMP%\simbpt-fase106-full-pest.txt` |

Targeted gate sebelumnya:

| Gate | Hasil |
|---|---|
| `UserModuleAccessTest` (E‑01) | 12 test / 85 assertion, exit 0 |
| `IsoArchiveAuthorizationTest` + `IsoTestRequestWorkflowTest` | 45 test / 586 assertion, exit 0 |
| `UserModuleAccessTest` + `MasterDataResourcePageTest` | 18 test / 127 assertion, exit 0 |
| Independensi hasil uji (sebelum gabung) | 40 test / 563 assertion, exit 0 |

Dua test skipped adalah kondisi existing, bukan kegagalan perubahan.

---

## 3. Gate Frontend & Route

| Gate | Hasil |
|---|---|
| `tsc --noEmit` | exit 0, tanpa diagnostics |
| `vp test run` | 8 file / 46 test, exit 0 |
| `vp build` | 3.279 module transformed, exit 0 |
| `route:list --json` | 349 entri route |
| Alias ekspor | `GET|HEAD laporan/export .. reports.export › ReportController@export` dan `GET|HEAD laporan/ekspor › ReportController@export` keduanya ada |

Build menghasilkan churn `public/build/**` dan file generated Wayfinder; itu konsekuensi perubahan frontend yang disetujui, bukan deploy.

---

## 4. Gate Database & Konfigurasi

| Pemeriksaan | Hasil |
|---|---|
| Hash `database/database.sqlite` | `CBB5685955EC0C535315FF20936C45F6DFFB3349E8FA3F6C1166A6BBC0795305` — sama dengan baseline 10.2–10.7 |
| `PRAGMA integrity_check` | `ok` |
| `PRAGMA foreign_key_check` | 0 violation |
| Migrasi | 52 file = 52 baris, pending 0 |
| Tabel bisnis kunci | users 11, commodities 14, active_ingredients 14, pesticide_categories 12, opt_targets 15, komoditas_opt 26, audit_logs 120, work_units 2 |
| `.env` | hash `FE58C1…` tidak berubah |
| `public/storage` | tidak ada |

Data UAT tidak dibersihkan; pivot `37`, artefak `151`, dan akun demo tetap dipertahankan.

---

## 5. Manifest Diff (Authority)

Baseline: `%TEMP%\simbpt-roadmap-1002-1007-manifest-before.txt` SHA-256 `8660BCBE4063267C2780DA67EA64CBE3EA1D92A4E27B85B4EB21DEE08CA4E92E` (2.117 entri).  
Akhir: `%TEMP%\simbpt-roadmap-1002-1007-manifest-after.txt` SHA-256 `8F0A362844494BA130E945C4DE061DC77693AADBF38ABC1413C362D29AD883B5` (2.119 entri).

| Cakupan | Removed | Added | Changed |
|---|---:|---:|---:|
| Full manifest | 215 | 217 | 24 |
| Source-only | 0 | 2 | 22 |

- Source added: `FASE_10_2_ISO_ACCESS_INVESTIGATION_REPORT.md`, `FASE_10_3_DATABASE_INTEGRITY_UAT_CLOSURE_REPORT.md`.
- Source changed: 13 file source/test/docs yang diizinkan + 6 file generated Wayfinder + 2 laporan tambahan yang ditulis setelah manifest diambil.
- Full churn terutama `public/build/**` (build), satu artefak test `storage/framework/testing/disks/local/iso-17025/...pdf`, dan `storage/logs/laravel.log` dari targeted test agen yang tidak memakai isolasi. Bukan data UAT.
- `database/database.sqlite` dan `.env` **tidak** masuk daftar changed.

Baseline source-only: `%TEMP%\simbpt-roadmap-1002-1007-source-before.txt` SHA-256 `09BCFA012E85120FC252B4B1AE645D081D2D418B84F541211B1258CBAE645770`.  
Akhir source-only: `%TEMP%\simbpt-roadmap-1002-1007-source-after.txt` SHA-256 `839DF4DFFD3AF9F13A6EA8747ACD6D2557CBD429D726A633EEC56088C8C39371`.

---

## 6. Operational UAT

| Cakupan | Status | Bukti / alasan |
|---|---|---|
| E‑01 ISO landing | PASS lokal | Kode + 12 test; browser lokal terverifikasi di `E01_LANDING_PAGE_REMEDIATION_REPORT.md`, re-verifikasi 9.10C/9.11A |
| D4‑02 upload arsip | PASS lokal | Negative test upload lintas objek |
| Independensi hasil uji | PASS lokal | Negative test same-user verifier/approver |
| Master Data admin | PASS lokal | Create/edit/parity test |
| Alias `/laporan/ekspor` | PASS structural | Route list; isi file unduhan belum dibuka |
| Brigade petugas | BLOCKED | `demobrigade@admin.com` belum verifikasi |
| Reporting petugas | BLOCKED | `demopetugas@admin.com` belum verifikasi |
| Smoke test browser target | NOT TESTED | Tidak ada environment target |
| Header/TLS/HSTS target | NOT TESTED | Target belum ada |
| Restore drill target | NOT TESTED | Target belum ada |
| Cross-browser / accessibility lanjutan / pentest | NOT TESTED | Di luar cakupan lokal |

---

## 7. Kesimpulan

Regresi teknis lokal lolos tanpa degradasi: 311 test PHP, 46 test JS, type check, build, route, dan integritas DB. Namun operational UAT tidak dapat dinyatakan selesai karena cakupan role dan environment target belum tersedia. Ini bukan go/no-go dan bukan izin deployment.

**Verdict:** `REGRESSION PASSED LOCALLY — OPERATIONAL UAT PARTIAL — TARGET-DEPENDENT ITEMS NOT TESTED`.
