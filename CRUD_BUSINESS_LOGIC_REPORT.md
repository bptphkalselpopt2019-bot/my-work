# Laporan Tahap 8 — CRUD & Business Logic

## Pendekatan

Audit dulu tiga lapis (database/model/business logic, endpoint/role/workflow backend, cakupan CRUD frontend), lalu implementasi **bertahap per modul** tanpa mengubah backend, pages lain, layout, routing, atau design system. Hasil audit lengkap: `CRUD_BUSINESS_LOGIC_AUDIT.md`.

Temuan paling penting: **backend sudah memiliki hampir seluruh CRUD dan business logic**. Oleh karena itu Tahap 8 difokuskan pada penutupan celah integrasi dan registry yang benar-benar ada, bukan membuat endpoint/CRM palsu.

## 1. Modul yang telah selesai

| Modul | Status | Keterangan |
|---|---|---|
| Pelaporan OPT/DPI (pendataan luas, rekap OPT, rekap DPI) | **Selesai untuk cakupan yang ada** | 3 endpoint JSON nyata kini lewat service Tahap 7; CRUD, impor, ekspor, verifikasi, dan rekap sudah ada di backend/UI |
| Brigade & layanan (permohonan, verifikasi, pengadaan, stok, distribusi, BAST, aset, bantuan) | **Selesai untuk cakupan yang ada** | Workflow backend lengkap; registry verifikasi ditambahkan ke lapisan API |
| Laboratorium ISO/IEC 17025 | **Selesai untuk cakupan yang ada** | Workflow uji/LHU lengkap; registry cetak LHU dan URL download ditambahkan |
| ISO Management (dokumen, audit internal, NCR, peralatan, personil, mutu) | **Selesai untuk cakupan yang ada** | Tidak ada perubahan; audit mengonfirmasi CRUD/workflow/audit trail sudah berjalan |
| Master Data & Users | **Selesai untuk cakupan yang ada** | CRUD + import/export sudah ada; audit trail user tercatat via `audit_logs` |
| System/Audit Log, Settings/Auth | **Selesai untuk cakupan yang ada** | Audit log pusat dengan filter dan diff sudah tersedia |

## 2. CRUD yang telah berfungsi

Seluruh CRUD utama sudah berfungsi sebelum Tahap 8 dan **tidak dirusak**:

- Master data: wilayah, komoditas, OPT target, pestisida, bahan aktif, golongan, referensi.
- Brigade: permohonan, verifikasi, pengadaan + penerimaan, stok, distribusi, BAST, aset + pinjam/kembali/rusak/pemeliharaan, bantuan.
- Laboratorium: permohonan uji, sampel, parameter, metode/reagen, rekaman uji, verifikasi/approval, QC, arsip, LHU + amandemen.
- ISO: dokumen internal/eksternal, personil + pelatihan, peralatan + kalibrasi/penilaian, program & audit internal, checklist, temuan, NCR, rekaman mutu, arsip.
- OPT/DPI: pendataan luas, laporan OPT/DPI, rekap, dokumentasi kegiatan, monitoring, periode pelaporan.
- Users, profil, keamanan/2FA, notifikasi, audit log, asisten.

Pada Tahap 8 sendiri yang **ditambahkan/diperbaiki**:

- 3 halaman OPT/DPI tidak lagi memanggil `fetch()` langsung; memakai `optService`.
- Registry endpoint `verification.*` dan 4 rute cetak/unduh LHU.
- URL builder cetak/unduh LHU di `laboratoryService`.

## 3. Business logic yang diterapkan

Tidak ada business logic baru yang direkayasa. Yang dipastikan berjalan dan tersambung:

- Perhitungan luasan OPT dan rekap 7 metrik (`app/Models/OptAreaRecord.php:193`).
- Cek duplikat pendataan OPT dengan `exclude_id` saat edit (`OptAreaRecordingController.php:212-237`).
- Keadaan sebelumnya OPT/DPI untuk mengisi luasan awal dan validasi konsistensi.
- Alokasi stok FEFO + ledger transaksional (`app/Services/StockService.php`, `StockLedger.php`).
- Status guard workflow ISO (`IsoTestRequest.php:167-240`) dan anti self-verify (`ReportVerificationController.php:35-36`).
- Penomoran otomatis (`DocumentNumber.php:14`), audit trail (`AuditLogger.php:12-27`), notifikasi dan deadline command.

## 4. Endpoint dan database yang digunakan

### Endpoint

- **JSON/fetch nyata (4)**: `GET /.well-known/passkey-endpoints`, `GET /rekapitulasi-opt/keadaan-sebelumnya`, `POST /pendataan-opt/cek-duplikat`, `GET /rekapitulasi-dpi/keadaan-sebelumnya`.
- Semua endpoint lain tetap **Inertia same-origin + session cookie + CSRF**, bukan REST bearer token.
- Sumber URL: helper Wayfinder di `resources/js/routes/**`; tidak ada URL bisnis yang di-hardcode di service.
- Registry baru: `resources/js/api/endpoints/verification.ts`; penambahan pada `endpoints/opt.ts`, `endpoints/laboratory.ts`, `endpoints/index.ts`, `services/brigade.service.ts`, `services/laboratory.service.ts`.

### Database

- 48 migration aktif, 83 tabel, 0 pending; SQLite aktif.
- Tabel yang dipakai modul Tahap 8: `opt_area_records`, `opt_attack_reports`, `dpi_reports`, `activity_documentations`, `activity_monitorings`, `pesticide_requests`, `procurements`, `distributions`, `bast_documents`, `stock_transactions`, `brigade_assets`, `iso_*`, `audit_logs`, `app_notifications`, `users`.
- 80 lokasi `DB::transaction` sudah melindungi workflow kritis. Tidak ada migration baru.

## 5. Workflow dan permission

- Role: `admin`, `petugas`; modul: `iso`, `brigade`, `reporting`, `master_data`; 16 posisi ISO.
- Enforcement backend: `EnsureModuleAccess`, `EnsureIsoPersonnelPosition`, `EnsureRole`, plus 3 Policy (`PesticideRequestPolicy`, `BastDocumentPolicy`, `DistributionPolicy`). Frontend hanya menyembunyikan aksi; otorisasi tetap di backend.
- Workflow yang dijalankan: permohonan `draft→diajukan→dalam_verifikasi→disetujui→penyiapan_barang→diproses→selesai` (+ `ditolak`/`perlu_perbaikan`/`dibatalkan`); pengadaan `proposed→approved→ordered→received`; BAST `menunggu_upload→menunggu_verifikasi→terverifikasi|perlu_perbaikan`; OPT/DPI verifikasi berurutan; ISO uji sampai LHU terbit/diserahkan/selesai; NCR `terbuka→dalam_tindakan→menunggu_verifikasi→menunggu_efektivitas→ditutup`; audit internal `terjadwal→berlangsung→selesai`.
- Setiap transisi kritis mencatat `audit_logs` / event ISO dengan `old_values`/`new_values`.

## 6. Kendala yang ditemukan

1. **Backend sudah sangat lengkap** sehingga tidak ada "CRUD baru" yang bisa dibuat tanpa mengarang endpoint; ruang kerja Tahap 8 lebih banyak integrasi dan verifikasi.
2. Beberapa transisi status tidak memakai `lockForUpdate`/recheck (`reject`, `revision`, `cancel` pengadaan, NCR, audit internal, rekaman uji). Ini adalah risiko konkurensi yang sudah ada, bukan regresi Tahap 8.
3. `EnsureRole.php:24-34` memiliki celah: user non-admin bisa lolos dari `role:admin` bila path cocok peta modul dan `canAccessModule()` true.
4. Tidak ada Policy/Gate untuk sebagian besar modul; validasi tersebar inline di controller (tidak ada FormRequest bisnis).
5. `vp check` seluruh workspace masih melaporkan formatting issues pada 118 file lama yang tidak disentuh; pemeriksaan Tahap 8 difokuskan ke file yang diubah.
6. Warning build opsional `fontaine` masih ada (sudah ada sebelumnya).

## 7. Fitur yang belum selesai / tidak dibuat

Sengaja tidak dibuat karena backend tidak menyediakannya (sesuai instruksi "jangan mengarang endpoint"):

| Fitur | Alasan |
|---|---|
| Gallery album/subalbum, upload/hapus foto, metadata/tag/publikasi/arsip | Tidak ada rute/controller; `galleryService` hanya facade ke dokumentasi kegiatan |
| CRUD kelompok tani | Hanya field `kelompok_tani` di user/profile |
| Penugasan petugas umum lintas modul | Hanya penugasan kontekstual ISO |
| Publikasi LHU untuk publik | Tidak ada rute publik |
| Generator PDF asli | Cetak berupa HTML; PDF hanya berkas unggahan |
| CRUD JSON terpisah untuk mutasi | Mutasi tetap Inertia redirect |
| Preview/error report/cancel import di semua modul | Hanya pendataan OPT yang memilikinya |
| Policy/Gate dan FormRequest bisnis tambahan | Tidak ada registrasi; memerlukan perubahan backend |
| Halaman `SeranganOpt` dan `DpiReporting` dari prototipe ke CRUD nyata | Rute `serangan-opt` hanya `Route::inertia`; `pelaporan-dpi` hanya pratinjau tanpa simpan |

Juga belum dirapikan (warisan Tahap 6/7, tidak dirusak): sisa `window.confirm` di 7 lokasi, sorting bawaan `DataTable`, pemakaian `usePermission()` oleh halaman, dan tipe global `Auth.user` non-null.

## 8. Status penyelesaian Tahap 8

**Status: selesai untuk ruang lingkup yang tersedia di backend; tidak dinyatakan 100% untuk fitur yang memerlukan endpoint/database baru.**

- Seluruh CRUD utama yang ada berfungsi dan tetap terintegrasi dengan Tahap 7.
- Validasi frontend memakai Inertia `useForm`/error server; validasi backend memakai `Validator` di controller (sudah ada).
- Business logic, workflow, permission backend, dan audit trail berjalan sesuai proses kerja yang sudah ditanam di aplikasi.
- Tidak ada data palsu/mock yang dijadikan produksi.
- Fitur pada bagian 7 tercatat sebagai **belum selesai**, bukan dianggap selesai.

### File dibuat

- `CRUD_BUSINESS_LOGIC_AUDIT.md`
- `CRUD_BUSINESS_LOGIC_REPORT.md`
- `resources/js/api/endpoints/verification.ts`

### File dimodifikasi

- `resources/js/api/endpoints/index.ts`
- `resources/js/api/endpoints/laboratory.ts`
- `resources/js/api/services/brigade.service.ts`
- `resources/js/api/services/laboratory.service.ts`
- `resources/js/api/services/opt.service.ts`
- `resources/js/api/api.test.ts`
- `resources/js/pages/OptReporting/OptAreaRecap/Create.tsx`
- `resources/js/pages/OptReporting/OptReportRecap/Create.tsx`
- `resources/js/pages/OptReporting/DpiReportRecap/Create.tsx`

Tidak ada perubahan pada backend, migration, `composer.json`, `package.json`, layout, routing, komponen design system, atau halaman di luar 3 halaman OPT/DPI tersebut.

### Verifikasi

| Pemeriksaan | Hasil |
|---|---|
| `npm run types:check` | Lolos |
| `vp test run` | 6 file / **37 test lolos** |
| `vp fmt --check` (9 file Tahap 8) | Lolos |
| `vp lint resources/js/api` + 3 halaman | Lolos, 0 warning |
| `npm run build` | Lolos; hanya warning opsional `fontaine` |
| `php artisan test --compact` | 202 test, 200 lolos, 2 skipped, 2130 assertions |
| `grep fetch(` di `resources/js/pages/**` | 0 hasil (semua endpoint JSON lewat API services) |
