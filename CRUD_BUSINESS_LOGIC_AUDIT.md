# Audit Tahap 8 — CRUD & Business Logic

Status: **audit READ-ONLY**. Tidak ada kode aplikasi yang diubah pada tahap audit ini.
Bukti: `php artisan migrate:status --no-ansi`, pembacaan source `database/migrations`, `app/Models`, `app/Http/Controllers`, `app/Services`, `app/Support`, `routes/*`, `resources/js/**`.

## Ringkasan eksekutif

Backend aplikasi **sudah jauh lebih lengkap** daripada asumsi awal. Sebagian besar CRUD, workflow, business logic, transaksi, audit trail, dan import/export sudah diimplementasikan. Tahap 8 karena itu difokuskan pada:

1. Menyambungkan halaman produksi ke lapisan API Tahap 7 yang sampai saat ini **belum dipakai sama sekali**.
2. Menutup halaman yang masih prototipe/pratinjau.
3. Menyamakan kualitas UI (konfirmasi, sorting, validasi klien) tanpa mengubah desain/struktur Tahap 1–7.
4. Hanya menambah backend bila audit endpoint menemukan celah yang benar-benar ada.

---

## 1. Database, model & business logic (audit backend #1)

### 1.1 Keadaan skema

- Semua migration berstatus **Ran**, batch 1–29, **0 pending**. Koneksi aktif: `DB_CONNECTION=sqlite` (`.env:23`), file `database/database.sqlite`.
- **48 file migration**, **83 tabel** `Schema::create`, **68 model** Eloquent.
- **Tidak ada** `softDeletes()`, kolom `deleted_at`, atau trait `SoftDeletes` di aplikasi.
- **Tidak ada** observer, `$dispatchesEvents`, atau Eloquent event/listener. Satu-satunya hook model: `app/Models/User.php:64` (`creating` → role/access modules default).
- **Tidak ada** class Job, Notification Laravel, Spatie Permission/ActivityLog, Maatwebsite/Excel, Dompdf/Barryvdh.

### 1.2 Tabel dan modul penting

| Domain | Tabel utama | Bukti |
|---|---|---|
| Auth/user | `users`, `roles`, `passkeys`, `sessions`, `password_reset_tokens` | `database/migrations/0001_01_01_000000_create_users_table.php:14`, `2026_11_04_000000_add_sim_bpt_fields_to_users_table.php:11`, `2026_11_12_000005_add_access_modules_to_users_table.php:13`, `2026_11_14_000002_add_report_verifier_permission.php:11` |
| Master data | `pesticide_categories`, `commodities`, `pesticides`, `opt_targets`, `active_ingredients`, `regions`, `komoditas_opt`, `pestisida_opt` | `2026_11_04_000001_create_sim_bpt_tables.php:19`, `2026_11_06_000000_integrate_opt_pesticide_master_data.php:13`, `2026_11_10_000000_create_regions_table.php:11` |
| Permohonan→stok | `pesticide_requests`, `pesticide_request_details`, `procurements`, `procurement_receipts`, `distributions`, `bast_documents`, `bast_uploads`, `bast_histories`, `stock_transactions` | `2026_11_04_000001_create_sim_bpt_tables.php:87`, `2026_11_14_000011_create_procurement_plans_and_receipts.php:21` |
| OPT/DPI | `opt_attack_reports`, `dpi_reports`, `opt_area_records`, `activity_documentations`, `activity_monitorings` | `2026_11_13_000000_create_opt_attack_reports_table.php:11`, `2026_11_14_000000_create_dpi_reports_table.php:11`, `2026_11_23_000000_create_opt_area_records_table.php:11` |
| Brigade | `brigade_assets`, `brigade_asset_loans`, `brigade_asset_events`, `brigade_asset_units` | `2026_11_14_000015_create_brigade_asset_tables.php:11`, `2026_11_16_000004_...:16` |
| Laboratorium/ISO | `iso_test_requests`, `iso_samples`, `iso_test_records`, `iso_test_parameters`, `iso_lhu_amendments`, `iso_record_archives`, `iso_quality_control_records`, `iso_internal_audits`, `iso_nonconformities` | `2026_11_12_000003_...:11`, `2026_11_14_000004_...:14`, `2026_11_14_000005_...:31`, `2026_11_22_000003_...:35`, `2026_11_14_000008_...:73` |
| Audit & notifikasi | `audit_logs`, `app_notifications`, `ai_conversations`, `ai_messages` | `2026_11_04_000001_...:263` |

Constraint penting: unique komposit pada `opt_area_records` (11 kolom, `:45-46` migration), `pestisida_opt`, `iso_test_request_parameter` (request+sample+parameter), `iso_documents` (code+revision), `iso_internal_audit_programs` (name+year), dan FK `restrict` pada relasi wilayah/komoditas/laporan.

### 1.3 Business logic yang sudah ada

| Modul | Implementasi | Lokasi |
|---|---|---|
| Master & users | CRUD + import/export + audit | `app/Http/Controllers/RegionController.php:17`, `CommodityController.php:29`, `OptTargetController.php:19`, `PesticideController.php:22`, `UserController.php:15` |
| Permohonan & verifikasi | Nomor dokumen, detail, transisi status, alokasi stok | `PesticideRequestController.php:80`, `VerificationController.php:75` |
| Pengadaan & penerimaan | Rencana, terima, verifikasi, batal | `ProcurementController.php:70`, `:164`, `:180`, `:213`, `:308` |
| Ledger stok | Lock row, ledger, batch, reserve, validasi lokasi | `app/Services/StockService.php:24`, `:152`, `:263`, `:359`; `StockLedger.php:11-89` |
| Distribusi & BAST | Issue stok, upload, verifikasi, revisi, histori | `DistributionController.php:128`, `BastController.php:83`, `:144`, `:201` |
| OPT/DPI | Validasi header/baris (maks 5000), luasan, verifikasi, impor | `OptReportController.php:154`, `:186`, `:250`, `:496`; `DpiReportController.php:160`, `:310` |
| Pendataan luas OPT | Preview session, validasi baris, duplicate strategy, commit atomik, error report | `OptAreaRecordingController.php:249`, `:279`, `:319`; `app/Support/OptAreaImporter.php:85`, `:952` |
| Rekap OPT | Agregasi 7 metrik luasan | `app/Models/OptAreaRecord.php:193`; `OptAreaRecordingController.php:360-396` |
| Dokumentasi aktivitas | Relasi distribusi/OPT/DPI, pemotongan stok, monitoring | `ActivityDocumentationController.php:268`, `:382` |
| Aset brigade | Pinjam/kembali/rusak/maintenance, semua atomik | `BrigadeAssetController.php:81`, `:135`, `:265`, `:326`, `:401`, `:457`, `:522` |
| ISO uji | 16 transaksi dari submit sampai complete, status guard | `IsoTestRequestController.php:272-1662`; `app/Models/IsoTestRequest.php:167-240` |
| ISO rekaman | Hasil uji, verifikasi, approval, auto-complete | `IsoTestRecordController.php:205`, `:331`, `:468`, `:519`, `:591` |
| ISO mutu/audit/NCR | Plan, record, re-evaluasi, temuan, NCR berjenjang | `IsoQualityControlController.php:222`, `:298`, `:385`; `IsoInternalAuditController.php:211-574`; `IsoNonconformityController.php:208-465` |
| Penomoran dokumen | `PREFIX/TAHUN/BULAN ROMAWI/0001` | `app/Support/DocumentNumber.php:14` |
| Spreadsheet | Export XLSX + import XLSX/XLS/CSV/HTML tanpa dependency baru | `app/Support/Spreadsheet.php:21`, `:55`; `XlsReader.php:35` |
| Deadline | Notifikasi ambang/expiry stok, ISO, brigade via console command | `app/Console/Commands/NotifyStockThresholds.php:18`, `NotifyIsoDeadlines.php:17`, `NotifyBrigadeDeadlines.php:25` |

### 1.4 Transaksi & audit trail

- **80 lokasi `DB::transaction`**. Workflow kritis (stok, verifikasi, pengadaan, BAST, import, aktivitas, aset brigade, ISO) sudah atomik.
- Tanpa transaksi level controller: `ActiveIngredientController.php:46`, `PesticideCategoryController.php:21`, `UserController.php:62`, `StockRequestController.php:109`, `PesticideController.php:96` (sebagian di model), `IsoTestCatalogController.php:27`, `IsoPersonnelController.php:102`, `IsoTestParameterController.php:98`.
- Audit trail: tabel `audit_logs` + `app/Support/AuditLogger.php:12-27` (`user_id`, `action`, `model_type`, `model_id`, `description`, `old_values`, `new_values`, `ip_address`), dipakai luas di controller/service.
- Event khusus ISO dengan `old_values`/`new_values`: `iso_test_request_events`, `iso_test_record_events`, `iso_quality_control_events`, `iso_nonconformity_events`.

---

## 2. Cakupan frontend (audit frontend #3)

### 2.1 Halaman & CRUD

Implementasi aktif memakai PascalCase di `resources/js/pages/**`; folder kebab-case umumnya wrapper 2 baris yang me-re-export.

| Modul | Halaman aktif | Cakupan |
|---|---|---|
| Master Data | `MasterData/{Commodities,Pesticides,OptTargets,Regions,ActiveIngredients,PesticideCategories}/**` | CRUD lengkap untuk komoditas/pestisida/OPT/wilayah; inline CRUD bahan aktif & golongan; `Show.tsx` dengan riwayat stok; referensi read-only |
| Brigade | `Brigade/{Assets,Requests,Verification,Procurements,Stock,StockRequests,Distributions,Assistance,Reports,Bast,BrigadeServices,Dashboard}/**` | Lengkap: permohonan, verifikasi, pengadaan, stok, distribusi, BAST, bantuan, aset + transaksi pinjam/kembali/rusak/maintenance |
| Laboratorium | `Laboratory/{TestRequests,Samples,TestRecords,TestParameters,TestCatalog,QualityControl,RecordArchives}/**` | Lengkap: permohonan, sampel, parameter, rekaman, verifikasi/approval, QC, arsip, cetak LHU |
| ISO Management | `IsoManagement/{Documents,ExternalDocuments,InternalAudits,Nonconformities,Equipment,EquipmentCalibrations,Personnel,DocumentManagement,Dashboard}/**` | Lengkap: dokumen, audit internal, temuan, NCR, peralatan, personil |
| OPT/DPI | `OptReporting/{OptAreaRecap,OptReportRecap,DpiReportRecap,ActivityDocumentation,PeriodReporting,SeranganOpt,DpiReporting}/**` | Lengkap untuk pendataan/rekap/dokumentasi; **SeranganOpt prototipe**, **DpiReporting pratinjau tanpa simpan** |
| System | `System/{AuditLog,Assistant,Dashboard,Welcome}/**` | Audit log baca/filter/diff; asisten + hapus percakapan |
| Users/Settings | `UserManagement/Users/**`, `settings/**`, `components/forms/UserForm.tsx` | CRUD user, profil, keamanan, 2FA |

### 2.2 Validasi, workflow, permission, import/export, audit trail

- Tidak ada `react-hook-form`, `zod`, `yup` di `package.json:13-48`. Pola dominan: Inertia `useForm` (`errors`, `processing`) dan manual `useState` + `router.post` + `onError`.
- Error dirender terpusat oleh `components/sim/form.tsx:52-82` (`aria-invalid`, `aria-describedby`, teks error, penanda required).
- `useConfirm()` tersedia (`components/shared/feedback/use-confirm.tsx:16-60`) dan dipakai di beberapa halaman. Sisa `window.confirm`: `lib/confirm.ts:9`, `hooks/use-unsaved-changes-guard.ts:51`, `components/sim/bast-detail.tsx:79`, `MasterData/Commodities/Show.tsx:161`, `MasterData/Pesticides/Form.tsx:1239`, `IsoManagement/InternalAudits/Plan.tsx:102`, `Checklist.tsx:187`.
- `components/sim/data-table.tsx:21-86` tidak punya sorting bawaan; sorting khusus hanya di `OptAreaRecap/Index.tsx:78-96`.
- Workflow UI kuat: FLOW 7 tahap permohonan (`Brigade/Requests/Show.tsx:44-69`), verifikasi terkunci per status (`Brigade/Verification/Show.tsx:68-71`), workflow lab berbasis posisi (`Laboratory/TestRequests/Show.tsx:218-232`, `:373-420`), NCR berjenjang (`IsoManagement/Nonconformities/Show.tsx:165-210`).
- `hooks/use-permission.ts:15-24` (`hasRole`, `hasModule`, `canVerifyReports`, `hasIsoPosition`) **tidak dipakai halaman**; halaman memakai `useAuth()`/`user.role`/posisi ISO langsung. Backend tetap memaksa lewat `bootstrap/app.php:33-36`, `EnsureModuleAccess.php:11-23`, `EnsureRole.php:24-36`, `EnsureIsoPersonnelPosition.php:12-35`.
- Import/export nyata: master data (komoditas, OPT, wilayah), OPT/DPI (template, preview, commit, error report, batal), rekap luas OPT, laporan brigade (CSV/PDF), cetak dokumen. Tidak ada bulk import di Laboratorium, ISO (selain upload), User Management, AuditLog.
- Audit trail UI: pusat di `System/AuditLog/Index.tsx:186-289` + riwayat per record di Brigade, Lab, ISO, OPT dengan format berbeda-beda.

### 2.3 Integrasi API Tahap 7 — celah utama

- Lapisan lengkap: `resources/js/api/index.ts:1-45`, `endpoints/**`, `services/**`, `hooks/**`.
- **Pemakaian produksi: tidak ditemukan.** Tidak ada import `@/api`, `*Service`, `useApiQuery`, `useApiMutation`, `useFileUpload`, atau `useAuthApi` di `pages/`, `components/`, `hooks/`.
- Halaman masih memakai `router`/`useForm` dan `fetch` langsung untuk 3 endpoint JSON:
  - duplikat OPT: `OptAreaRecap/Create.tsx:182-193` (service tersedia di `api/services/opt.service.ts:45-54`)
  - previous state OPT: `OptReportRecap/Create.tsx:281-284` (`opt.service.ts:85-93`)
  - previous state DPI: `DpiReportRecap/Create.tsx:246-249`
- Ini bukan bug fungsional, tetapi duplikasi logika HTTP/validasi/error handling yang sudah disentralisasi di Tahap 7.

---

## 3. Matriks status per modul (sementara, menunggu audit endpoint)

| Modul | CRUD backend | CRUD frontend | Business logic | Workflow | Audit trail | Import/export | API T7 dipakai |
|---|---|---|---|---|---|---|---|
| Master Data | Sudah ada | Lengkap | Sudah ada | Parsial | Parsial | Ya | Tidak |
| Brigade | Sudah ada | Lengkap | Sudah ada | Kuat | Ya | Ya | Tidak |
| Laboratorium | Sudah ada | Lengkap | Sudah ada | Kuat + posisi | Ya | Cetak saja | Tidak |
| ISO Management | Sudah ada | Lengkap | Sudah ada | Kuat | Ya | Upload dokumen | Tidak |
| OPT/DPI | Sudah ada | Lengkap*, 2 halaman prototipe | Sudah ada | Verifikasi | Ya | Sangat lengkap | Tidak |
| Users/Settings | Sudah ada | Lengkap | Parsial | — | Tidak ada UI | Tidak | Tidak |
| System/Audit | Sudah ada | Baca + filter | — | — | Ya (pusat) | Tidak | Tidak |

\* dengan catatan pada `SeranganOpt` dan `DpiReporting`.

## 4. Endpoint, role/permission & workflow (audit backend #2)

### 4.1 Inventaris endpoint

- Rute aktif: `routes/web.php:51-698` + `routes/settings.php:8-34`, semuanya memiliki helper Wayfinder generated di `resources/js/routes/**`.
- Hanya **4 endpoint JSON/fetch** (selain Inertia flash+redirect):
  - `GET /.well-known/passkey-endpoints` — `routes/settings.php:29-34`
  - `GET /rekapitulasi-opt/keadaan-sebelumnya` — `routes/web.php:67-69`
  - `POST /pendataan-opt/cek-duplikat` — `routes/web.php:97-99`
  - `GET /rekapitulasi-dpi/keadaan-sebelumnya` — `routes/web.php:133-135`
- Grup middleware utama: `auth,verified` (`routes/web.php:53`), `module:...` (`:56-59`, `:674-697`), `iso.position` (`:204-462`), `role:admin` (`:469-667`).
- Pipeline import lengkap hanya di pendataan OPT (`routes/web.php:97-117`: template, preview, commit, error report, cancel, export).

### 4.2 Role, modul & permission

- Role: `admin`, `petugas` (`app/Models/User.php:53-55`); modul: `iso`, `brigade`, `reporting`, `master_data` (`:57-62`); default petugas `['brigade','reporting']` (`:66-71`). Posisi ISO: 16 nilai (`IsoPersonnel.php:30-47`).
- Middleware: `EnsureModuleAccess.php:15-23` (admin bypass, user aktif + punya modul), `EnsureIsoPersonnelPosition.php:16-35` (admin bypass, personil aktif, posisi cocok), `EnsureRole.php:20-34`.
- **Celah**: `EnsureRole.php:24-34` masih bisa diloloskan user non-admin bila path cocok peta modul dan `canAccessModule($module)` true.
- Policy hanya 3: `PesticideRequestPolicy.php:10-44`, `BastDocumentPolicy.php:10-32`, `DistributionPolicy.php:10-14`. Tidak ada registrasi Gate/policy tambahan di `app/Providers`; FormRequest bisnis tidak ada (`app/Http/Requests` hanya 4 file Settings).
- Enforcement kuat: permohonan/pengadaan/BAST (policy + middleware + validasi), OPT/DPI verifikasi (`ReportVerificationController.php:35-36` anti self-verify), ISO per posisi (`routes/web.php:281-459`).
- Celah permission: sebagian besar modul hanya mengandalkan middleware grup, bukan Policy; audit trail UI tersedia pusat (`resources/js/pages/System/AuditLog/Index.tsx`) tetapi tidak semua modul punya Policy terpisah.

### 4.3 Transisi status penting

| Modul | Transisi kuat (lock + recheck + history) | Transisi tanpa lock/recheck |
|---|---|---|
| Permohonan bantuan | `diajukan→dalam_verifikasi` `VerificationController.php:83-91`; `→disetujui` `:124-133`; `→penyiapan_barang` `:220-228` | `reject` `:246-260`, `revision` `:278-291`, `cancel` `:271` |
| Pengadaan/BAST | `transition()` `ProcurementController.php:390-399`; `storeReceipt` `:232-239`; `StockService::issue` `:369-383`; BAST `:92-101`, `:149-163`, `:208-215` | `cancel` `:337` |
| OPT/DPI | verifikasi berurutan + anti self-verify `ReportVerificationController.php:38-51` | — |
| ISO uji | 16 transaksi dengan guard `IsoTestRequest.php:167-240` + event | rekaman uji `IsoTestRecordController.php:400,484,533` (transaksi tanpa lock) |
| NCR/audit internal | — | NCR `:312,358,406,435,456`; audit `:291,566` |
| Aset brigade | pinjam/kembali `BrigadeAssetController.php:279-296,341-357` | — |

Status yang didefinisikan tetapi tidak punya writer: `BastDocument::STATUS_COMPLETED` (`app/Models/BastDocument.php:19,26`), `IsoTestRequest::STATUS_AWAITING_VERIFICATION` (`:26,58`), `STATUS_CANCELLED` (`:46,66`).

### 4.4 Import/export & Wayfinder

- Export XLSX/CSV tersedia untuk master data, OPT/DPI, rekap brigade, laporan umum; **generator PDF tidak ada** (cetak semuanya HTML, PDF hanya berkas unggahan).
- Preview commit/error report/cancel import hanya ada di pendataan OPT; modul lain tidak punya.
- Wayfinder: 259 simbol helper API Tahap 7 terverifikasi **tanpa ketidaksesuaian**. Celah bersifat cakupan: `verification.*` belum dipetakan; 4 rute cetak LHU belum dipetakan; Gallery sengaja tidak dibuat; `serangan-opt` hanya `Route::inertia` tanpa controller.

### 4.5 Endpoint yang tidak ada di backend

- Gallery (list/upload/hapus foto): tidak ada rute; `resources/js/api/services/documentation.ts:5-10` sudah mencatatnya sebagai facade dokumentasi kegiatan.
- Kelompok tani: hanya field `kelompok_tani` di user/profile, tanpa CRUD.
- Penugasan petugas umum lintas modul: hanya penugasan kontekstual ISO (surat tugas audit, analis, PIC NCR).
- Publikasi LHU publik, CRUD JSON mutasi, PDF generator, Policy/FormRequest bisnis, preview import lintas modul: tidak ditemukan.
