# Laporan Audit Sistem Tahap 9.6 — System Audit & Feature Gap Analysis

Tanggal: 24 November 2026  
Status: **Audit selesai pada level source code, backend, database snapshot, dan inventarisasi test. Tidak ada perubahan kode, data, struktur proyek, atau konfigurasi.**

Dokumen pendukung:

- `FEATURE_GAP_ANALYSIS.md` — rincian kekurangan, dampak operasional, rekomendasi, prioritas.
- `MODULE_COMPLETION_MATRIX.md` — matriks status modul dan fitur.
- `PRIORITY_IMPROVEMENT_LIST.md` — urutan perbaikan.
- `TAHAP9_FINAL_REPORT.md`, `TAHAP9.5_FINAL_REPORT.md` — baseline residual dan kondisi pasca-cleanup.

---

## 1. Tujuan, metode, dan batasan bukti

### 1.1 Tujuan

Mengevaluasi kondisi aktual POPT Workspace setelah Tahap 1–9, Tahap 9, dan Tahap 9.5: fitur mana yang sudah berfungsi, belum lengkap, belum berfungsi, belum tersedia, perlu penyempurnaan, atau perlu validasi proses bisnis. Fokus pekerjaan adalah **evaluasi, bukan penambahan fitur**.

### 1.2 Metode

Audit dilakukan dengan:

1. Pembacaan source code frontend (`resources/js/**`), route (`routes/**`), controller (`app/Http/Controllers/**`), middleware, policy, model, dan service.
2. Pemeriksaan database **read-only** pada salinan snapshot `database/database.sqlite` di direktori temp; database asli tidak disentuh.
3. Inventarisasi seluruh file test PHP (`tests/**`) dan JavaScript (`resources/js/**/*.test.*`), lalu dipetakan ke fitur.
4. Konfirmasi silang antara UI, route, controller, tabel, dan test.

### 1.3 Batasan bukti — penting

- **UI bukan bukti backend berfungsi.** Sebuah fitur hanya dikatakan berfungsi jika ada rute dan controller/penyimpanan nyata **serta** terdapat test yang menguji skenario tersebut.
- Audit ini **tidak menjalankan** `php artisan test`, `npm test`, build, migrasi, atau perintah destruktif lain. Angka eksekusi memakai baseline tervalidasi dari Tahap 9/9.5:
  - PHP: **208 test**, 206 lolos, 2 skipped, 2149 assertions, 41 file test.
  - JS: **40 test**, 7 file test, 0 skipped.
- Karena tidak ada eksekusi ulang, status **F NEEDS VALIDATION** dipakai untuk fitur yang hanya bisa dipastikan dengan menjalankan fitur atau gate runtime.
- Tidak ada test end-to-end browser dan tidak ada test render komponen/React. Kesenjangan ini dicatat secara eksplisit.

### 1.4 Legenda klasifikasi

| Kode | Nama | Arti |
| --- | --- | --- |
| A | FUNCTIONAL | Halaman/route tersedia, backend dan penyimpanan nyata, serta ada bukti test untuk alur utama. |
| B | PARTIALLY FUNCTIONAL | Berjalan dan sebagian teruji, tetapi ada gap cakupan test, state, atau alur. |
| C | NON-FUNCTIONAL | Tampilan tersedia, tetapi fungsi utama tidak berjalan / tidak menyimpan data. |
| D | NOT AVAILABLE | Fitur belum tersedia di source/route. |
| E | NEEDS IMPROVEMENT | Berjalan, tetapi perlu perbaikan signifikan (UX, aksesibilitas, metadata, konsistensi). |
| F | NEEDS VALIDATION | Fungsi tersedia, tetapi kebenaran proses atau cakupan test belum dapat dipastikan. |

---

## 2. Ringkasan eksekutif

| Modul | Kondisi dominan | Kesimpulan operasional |
| --- | --- | --- |
| Dashboard | B | Statistik dan alert utama teruji; angka kartu dan state UI tidak diassert. |
| Pelaporan OPT | A, dengan 2 fitur C | Alur rekap dan pendataan luas sangat matang; dua halaman input masih prototipe. |
| Brigade dan layanan | A, dengan 1 B, 1 E, 2 F | Mutasi inti (permohonan, verifikasi, distribusi, BAST, stok, aset, pengadaan) solid. |
| Laboratorium | A/B | Alur permohonan–sampel–rekaman–LHU memiliki cakupan test luas; sebagian master kurang teruji. |
| ISO/IEC 17025:2017 | A/B/F | Audit, dokumen, kalibrasi, dan QC teruji; beberapa tabel masih kosong di data aktual. |
| Dokumentasi dan Gallery | D/F | Entri menu sengaja nonaktif; tidak ada galeri publik aktif. |
| User Management | A | Role, module grant, verifier, dan batas admin-only teruji. |
| Reporting | B/F | Rekap Brigade teruji; laporan umum tidak memiliki test fungsional. |
| Master Data | A/B | Wilayah dan pestisida kuat; beberapa master hanya berupa source tanpa test langsung. |
| Settings | A/F | Profil dan password teruji; 2FA/passkey bergantung konfigurasi runtime. |
| Auth/authz | A/D | Login, 2FA, verifikasi, reset teruji; registrasi dinonaktifkan. |

**Temuan paling penting:** risiko operasional terbesar bukan pada backend alur inti, melainkan pada **dua halaman prototipe yang tetap diekspos seolah-olah produksi**, **ketimpangan cakupan test**, **kualitas data master/transaksi pada snapshot**, dan **absennya ketertelusuran perubahan lintas pengguna**.

---

## 3. Audit per modul

### 3.1 Dashboard

| Fitur | Bukti | Kemampuan aktual | Bukti test | Status |
| --- | --- | --- | --- | --- |
| Dashboard admin | `routes/web.php:53-54`, `DashboardController.php:33-102`, `pages/System/Dashboard/Index.tsx:141-250` | Data dari `IsoTestRequest`, `PesticideRequest`, `OptAttackReport`, `DpiReport`, master, dan `User`. Petugas di-redirect ke `requests.index`. | `DashboardTest.php`: guest redirect, admin bisa membuka | **B** — akses teruji, angka tidak diassert |
| Dashboard Brigade + alert | `routes/web.php:55-57`, `DashboardController.php:104-280`, `pages/Brigade/Dashboard/Index.tsx:113-379` | Statistik stok, pengadaan, permohonan, distribusi, BAST; alert stok menipis/kedaluwarsa, permohonan tertunda, pemeliharaan. Gate `module:brigade`. | `DashboardTest.php`, `BrigadeOperationalAlertsTest.php` (6 test) | **B** — alert dan akses teruji, chart/recent activity tidak |

Tidak ada CRUD di dashboard. Tidak ada loading/error state eksplisit khusus halaman dashboard.

### 3.2 Pelaporan OPT

| Fitur | Bukti | Kemampuan aktual | Bukti test | Status |
| --- | --- | --- | --- | --- |
| `OptReportRecap` | `routes/web.php:64-87`, `OptReportController.php:90,440,498-694`, `ReportVerificationController.php:15-66` | Tambah, impor, ekspor, template, filter, verifikasi. Rekonsiliasi luasan, duplikat, urutan periode, verifikator independen. Append-only. | `OptAttackReportTest.php` (10 test), `OptReportFormTest.php` | **A** |
| `OptAreaRecap` | `routes/web.php:88-132`, `OptAreaRecordingController.php:75-698` | CRUD penuh, cek duplikat, pratinjau, impor XLS/XLSX/HTML, laporan kesalahan, ekspor, rekap. Petugas hanya mengelola record miliknya. | `OptAreaRecordingTest.php` (18 test) | **A** |
| `DpiReportRecap` | `routes/web.php:133-165`, `DpiReportController.php:58-499` | Create per hazard banjir/kekeringan/kebakaran, previous state, verifikasi, import/export. | `DpiReportTest.php` (6 test) | **A** |
| `PeriodReporting` | `routes/web.php:61-63`, `PeriodReportingController.php:21-79` | Agregasi OPT + DPI per year/month/period dengan status verifikasi. | `PeriodReportingTest.php` | **A** |
| `ActivityDocumentation` | `routes/web.php:169-177`, `ActivityDocumentationController.php:45,268-593` | Simpan dokumentasi + lampiran + bahan, serta monitoring lanjutan. Belum ada edit/update/delete/detail. | `ActivityDocumentationTest.php` (3 test) | **B** |
| `Pelaporan DPI` (prototipe) | `routes/web.php:166-168`, `pages/OptReporting/DpiReporting/Index.tsx:102-142,565-573` | Tombol “Simpan Laporan DPI” hanya `preventDefault()` + notice. Teks eksplisit “belum dikirim atau disimpan”. | Tidak ada | **C** |
| `Serangan OPT` (prototipe) | `routes/web.php:663-666`, `pages/OptReporting/SeranganOpt/Index.tsx:6-9,223-226,276-285` | Tombol “Simpan Data” hanya `preventDefault()` + notice + scroll. Berada di grup `role:admin`. | Tidak ada | **C** |

Catatan: backend DPI yang benar adalah `DpiReportRecap`, bukan halaman `/pelaporan-dpi`. Petugas dapat salah masuk ke prototipe melalui menu maupun kartu layanan brigade.

### 3.3 Brigade dan layanan

| Fitur | Bukti | Kemampuan aktual | Bukti test | Status |
| --- | --- | --- | --- | --- |
| `BrigadeServices` | `routes/web.php:58-60`, `pages/1bridage/brigade-services/index.tsx:1-2` → `pages/Brigade/BrigadeServices/Index.tsx` | Hub kartu, filter berdasarkan `auth.modules`. Path typo `1bridage` aktif; kartu mengarah ke prototipe. | Tidak ada test khusus | **E** |
| `Assets` | `routes/web.php:189-199`, `BrigadeAssetController.php:25-560` | Catat aset, unit/QR, pinjam, kembali, kerusakan, pemeliharaan. Tanpa delete, siklus hidup lengkap. | `BrigadeAssetsAndSummaryTest.php` | **A** |
| `Assistance` | `routes/web.php:692-695`, `AssistanceController.php:12-52` | Riwayat bantuan read-only, scoped ke owner. | `BrigadeAssistanceWorkflowTest.php` | **A** |
| `Bast` | `routes/web.php:637-639,698-702`, `BastController.php:19-256`, `BastDocumentPolicy.php:15-32` | Unggah, verifikasi, revisi, unduh, cetak. Masih ada `window.confirm` di `components/sim/bast-detail.tsx:79`. | `BrigadeAssistanceWorkflowTest.php` | **A** |
| `Distributions` | `routes/web.php:634,677-678`, `DistributionController.php:16-143` | Pencatatan pengeluaran + mutasi stok + BAST. Append-only. | `BrigadeAssistanceWorkflowTest.php`, `StockLedgerTest.php` | **A** |
| `Procurements` | `routes/web.php:607-620`, `ProcurementController.php:21-362` | Usul → setujui → proses → terima → verifikasi → batal → cetak. Stok bertambah hanya setelah penerimaan terverifikasi. | `ProcurementReceiptTest.php` (3 test) | **A** |
| `Requests` | `routes/web.php:680-689`, `PesticideRequestController.php:25-338`, `PesticideRequestPolicy.php:15-44` | Draft, ajukan, edit, batal, cetak, dokumen; owner-only pada status tertentu. | `BrigadeAssistanceWorkflowTest.php` | **A** |
| `Stock` | `routes/web.php:602-604`, `StockController.php:18-170` | Kartu stok berbasis ledger, update lokasi batch, admin-only. | `StockLedgerTest.php`, `StockCardTest.php` | **A** |
| `StockRequests` | `routes/web.php:642-648`, `StockRequestController.php:18-195` | CRUD + status + cetak; hanya draft/ditolak bisa diubah, hanya draft bisa dihapus. | Tidak ada test | **F** |
| `Verification` | `routes/web.php:623-629`, `VerificationController.php:16-306` | Mulai, setujui, siapkan, tolak, revisi, catat distribusi; `lockForUpdate`, transaksi, cek stok. | `BrigadeAssistanceWorkflowTest.php` | **A** |
| Rekap Brigade | `routes/web.php:179-187`, `BrigadeReportController.php:22-180` | Agregasi stok ledger, aset, peminjaman, distribusi, permohonan; Excel & cetak. | `BrigadeAssetsAndSummaryTest.php` | **A** |
| Laporan umum | `routes/web.php:650-653`, `ReportController.php:22-435` | 10 jenis laporan, filter, CSV, cetak; admin-only. Filter tidak divalidasi eksplisit. | Hanya `RoleBoundaryTest.php` (403) | **F** |

Mayoritas mutasi Brigade berada di grup `role:admin` (`routes/web.php:469`), sedangkan petugas mendapat create request, dokumentasi kegiatan, dan akses baca.

### 3.4 Laboratorium dan ISO/IEC 17025:2017

| Fitur | Bukti | Bukti test | Status |
| --- | --- | --- | --- |
| Permohonan pengujian (draft → selesai, LHU, amandemen, serah terima, cetak) | `IsoTestRequestController.php`, `routes/web.php` grup ISO | `IsoTestRequestWorkflowTest.php` — 35 test, alur paling luas di proyek | **A** |
| Sampel | `IsoSampleController.php` | `IsoSampleManagementTest.php` — 6 test termasuk multi sampel dan migrasi | **A** |
| Parameter pengujian | `IsoTestParameterController.php` | `IsoTestParameterTest.php` — 5 test | **A** |
| Rekaman pengujian | `IsoTestRecordController.php` | Teruji lewat workflow; `index`/`show` tidak diuji terpisah | **B** |
| Pengendalian mutu | `IsoQualityControlController.php` | `IsoQualityControlTest.php` — 3 test; `index` dan `plans.update` tanpa test | **B** |
| Peralatan & kalibrasi | `IsoEquipmentAssessmentController.php`, `IsoEquipmentController.php` | `IsoEquipmentAssessmentTest.php` — 4 test; master peralatan tidak diuji | **B** |
| Dokumen internal & eksternal | `IsoDocumentController.php`, `IsoExternalDocumentController.php` | `IsoDocumentManagementTest.php` (4), `IsoExternalDocumentManagementTest.php` (3) | **A** |
| Pusat dokumen ISO | `IsoDocumentHubController.php` | Tidak ada test | **F** |
| Audit internal, program, checklist, temuan | `IsoInternalAuditController.php` | `IsoInternalAuditTest.php` (8), `IsoAuditWorkflowTest.php` (4) | **A** |
| Ketidaksesuaian / NCR | `IsoNonconformityController.php` | Teruji pada workflow audit; sebagian endpoint tanpa test | **B** |
| Personel & pelatihan | `IsoPersonnelController.php` | Sebagian teruji lewat `UserModuleAccessTest`; `trainings.*` tanpa test | **B** |
| Arsip rekaman & amandemen LHU | `iso_record_archives`, `iso_lhu_amendments` | Tabel ada, 0 baris pada snapshot | **F** |

Rincian akhir untuk modul ini mengikuti hasil audit khusus Laboratorium/ISO yang terintegrasi dalam matriks.

### 3.5 Dokumentasi, Gallery, User Management, Auth, Reporting, Master Data, Settings

| Area | Temuan ringkas | Status |
| --- | --- | --- |
| Dokumentasi & Gallery | `galleryService` adalah alias `documentationService`; entri Blog/Gallery sengaja `enabled: false`. Tidak ada galeri publik aktif. | **D** |
| User Management | CRUD admin, `access_modules`, `can_verify_reports`, `must_change_password`, sinkronisasi `IsoPersonnel`. Diuji oleh `UserModuleAccessTest.php` (8) dan `RoleBoundaryTest.php` (2). | **A** |
| Auth | Login, logout, 2FA challenge, verifikasi email, reset password teruji. Registrasi dinonaktifkan; 2 test skipped. Fortify merender `auth/register` yang tidak ada. | **A / D / C** |
| Notifikasi & asisten AI | Controller ada, tetapi tidak ada test PHP langsung. | **F** |
| Master Data | Wilayah (6 test), pestisida (6 test), komoditas (detail + template; CRUD/import aktual tanpa test), OPT target, kategori, bahan aktif, referensi teknis tanpa test langsung. | **A / B** |
| Settings — profil & password | `ProfileUpdateTest.php` (5), `SecurityTest.php` (6). | **A** |
| Settings — 2FA & passkey | Bergantung `Features::canManageTwoFactorAuthentication()` / `canManagePasskeys()`; sebagian test bersifat kondisional. | **F** |
| Settings — appearance | Halaman statis; tidak ada test fokus. | **B** |
| Navigasi & breadcrumb | Master Data `adminOnly` teruji; metadata `route-map` masih menyebut `module:master_data`; helper `routePath` tidak dipakai runtime. | **E** |

---

## 4. Pemeriksaan kualitas data

Bukti: snapshot read-only `database/database.sqlite`, 84 tabel, 46/46 migrasi `Ran`, 0 pelanggaran `PRAGMA foreign_key_check`.

### 4.1 Konsistensi dan relasi

- Relasi logis ISO yang diperiksa bersih: rekaman pengujian tanpa sampel = 0; event permohonan tanpa permohonan = 0; event rekaman tanpa rekaman = 0; checklist tanpa audit = 0; NCR tanpa event/finding = 0.
- Hierarki `regions` berhasil diimpor dengan 31 baris (1 provinsi, kabupaten, kecamatan, desa) dan teruji oleh `RegionTest.php`.
- Tidak ditemukan duplikasi nama/kode pada master utama yang diperiksa.

### 4.2 Masalah kualitas data

| Temuan | Bukti | Dampak |
| --- | --- | --- |
| **45 dari 83 tabel non-migrasi kosong** pada snapshot | Antara lain seluruh `brigade_assets*`, `distributions*`, `procurements*`, `bast_*`, `stock_transactions*`, `activity_documentations`, `iso_nonconformities`, `iso_quality_control*`, `iso_record_archives`, `iso_lhu_amendments`, `passkeys` | Fitur berada di level kode/test, tetapi tidak ada bukti penggunaan operasional berkelanjutan pada data aktual. |
| **Duplikasi NIP** | 6 akun memakai `199206042019031009` (id 1, 5, 6, 7, 8, 9) | NIP bukan identitas unik; berisiko pada identitas petugas, tanda tangan, dan traceability. |
| **Data OPT tidak konsisten** | 2 laporan terverifikasi; keduanya kosong `plant_age`, `coordinates`, `photo_paths`. Laporan id=2: `current_light_area` seharusnya 1 menjadi 0; `controlled_area` seharusnya 0 menjadi 1. | Akurasi rekap luasan dan kepercayaan laporan lebih rendah meski statusnya “terverifikasi”. |
| **Master data ganda konseptual** | `komoditas_opt` (24), `pestisida_opt` (42), `pestisida_bahan_aktif` (13) hidup bersama `opt_targets` (13), `pesticides` (9), `active_ingredients` (13), `commodity_pesticide`, `opt_target_pesticide`, `pesticide_active_ingredients` | Berisiko sinkronisasi ganda; perlu dipastikan mana sumber kebenaran. |
| **Audit trail tunggal** | 72 entri `audit_logs`, semuanya `user_id = 1`, rentang 12–23 Nov 2026 | Ketertelusuran perubahan lintas petugas belum terbukti di data aktual. |

### 4.3 Validasi input dan akurasi perhitungan

- Validasi backend kuat pada alur utama: rekonsiliasi luasan OPT/DPI, duplikat dan urutan periode, hierarki wilayah, komoditas–OPT, FEFO/reservasi stok, penerimaan pengadaan, dan transisi status ISO.
- Namun data aktual menunjukkan validasi tersebut tidak sepenuhnya terpakai pada record lama (lihat temuan OPT di atas).
- Tidak ditemukan bukti test untuk perhitungan angka pada dashboard dan laporan umum.

---

## 5. Cakupan automated test

### 5.1 Yang sudah kuat

- Alur bisnis utama: auth, OPT/DPI, pendataan luas, stok/FEFO, pengadaan–penerimaan, bantuan brigade/BAST, dan hampir seluruh alur ISO 17025.
- Role boundary, module access, dan verifikator independen memiliki test khusus.

### 5.2 Celah yang harus dinyatakan jujur

- **Tidak ada test render komponen/halaman React** dan tidak ada test E2E browser.
- **Tidak ada test langsung** untuk: master bahan aktif, kategori pestisida, CRUD OPT target, referensi teknis, `StockRequests`, laporan umum, asisten AI, riwayat bantuan, endpoint notifikasi, pusat dokumen ISO, master peralatan ISO, cetak permohonan, halaman statis (layanan brigade, prototipe DPI/Serangan OPT, ISO landing), well-known passkey, dan command backup.
- Modul yang punya test tetapi tidak seluruh fiturnya: komoditas, pestisida, wilayah, user, permohonan, verifikasi, BAST, pengadaan, dokumen ISO, personel, audit internal, NCR, QC, sampel, parameter, rekaman, dan log aktivitas.
- Karena itu klaim harus dibatasi menjadi **“fitur X memiliki test pada skenario A–B”**, bukan **“modul X terverifikasi seluruhnya”**.

---

## 6. Evaluasi proses bisnis BPTPH/LPHP

### 6.1 Didukung dengan baik

- Penyiapan master hierarki wilayah, komoditas, OPT, pestisida, dan akun petugas dengan `access_modules`.
- Pelaporan dan verifikasi OPT/DPI dengan aturan verifikator independen dan urutan periode.
- Pendataan luas OPT dengan impor massal, cek duplikat, dan kepemilikan records.
- Alur bantuan: permohonan → verifikasi → persiapan → distribusi → BAST → dokumentasi kegiatan.
- Inventarisasi aset brigade dan alert operasional (stok menipis/kedaluwarsa, pemeliharaan, deadline).
- Alur laboratorium ISO 17025 dari permohonan hingga LHU dan serah terima.

### 6.2 Belum mendukung penuh

- Dua input lapangan (DPI dan Serangan OPT) masih prototipe; petugas bisa mengira data tersimpan.
- `ActivityDocumentation` belum mendukung koreksi data setelah tersimpan.
- Laporan umum dan permohonan stok belum terverifikasi fungsional.
- Audit trail tidak menunjukkan aktivitas multi-petugas pada data aktual.
- Metadata navigasi dan helper routing yang drift dapat menyesatkan pengelola saat mengonfigurasi akses.

---

## 7. Gate kualitas dan lingkungan

Berdasarkan baseline Tahap 9/9.5 (tidak dijalankan ulang pada audit ini):

| Gate | Baseline |
| --- | --- |
| `php artisan test --compact` | 208 test, 206 lolos, 2 skipped, 2149 assertions |
| `npm test` | 40/40 lolos |
| `npm run types:check` | Lolos |
| `npm run build` | Sukses, 3272 modul |
| `php artisan route:list` | 340 route |
| `npm run check` | 95 file formatting |
| Pint | Gagal, himpunan file sama dengan baseline |
| PHPStan | 1199 findings |

Gate merah ini adalah **utang kualitas pre-existing**, bukan regresi Tahap 9.6. Error preview tooling `innerText`/`ownerDocument` juga sudah ada sebelum cleanup dan bukan bukti regresi.

---

## 8. Kesimpulan

1. Alur inti POPT Workspace — pelaporan OPT/DPI, pendataan luas, bantuan dan stok brigade, serta alur ISO 17025 — sebagian besar **berfungsi dan teruji di backend**.
2. Kesiapan operasional **tidak merata**. Dua halaman prototipe aktif, sejumlah fitur pendukung tanpa test, dan data aktual yang kosong/tidak konsisten menurunkan kepercayaan operasional.
3. Klasifikasi A–F dan matriks lengkap ada di `MODULE_COMPLETION_MATRIX.md`; rincian gap dan prioritas ada di `FEATURE_GAP_ANALYSIS.md` dan `PRIORITY_IMPROVEMENT_LIST.md`.
4. Audit ini **tidak menyatakan aplikasi production-ready**. Rekomendasi urutan perbaikan diberikan di dokumen prioritas.
