# Matriks Penyelesaian Modul dan Fitur Tahap 9.6

Tanggal: 24 November 2026  
Status: **Matriks disusun dari bukti source code, backend, database snapshot, dan inventarisasi test. “Teruji” berarti ada test otomatis untuk skenario yang disebutkan, bukan jaminan seluruh fitur bebas bug.**

Legenda status:

| Kode | Nama |
| --- | --- |
| A | FUNCTIONAL |
| B | PARTIALLY FUNCTIONAL |
| C | NON-FUNCTIONAL |
| D | NOT AVAILABLE |
| E | NEEDS IMPROVEMENT |
| F | NEEDS VALIDATION |

---

## 1. Dashboard

| Modul | Fitur | Halaman / route | Backend & data | Validasi, relasi, role | Bukti test | Status | Keyakinan |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Dashboard | Dashboard admin | `web.php:53-54`, `System/Dashboard/Index.tsx` | Agregasi ISO, permohonan, OPT, DPI, master, user | Petugas redirect; admin saja | `DashboardTest.php` (akses) | B | Tinggi |
| Dashboard | Dashboard Brigade | `web.php:55-57`, `Brigade/Dashboard/Index.tsx` | Stok, pengadaan, permohonan, distribusi, BAST | `module:brigade` + `canAccessModule` | `DashboardTest.php`, `BrigadeOperationalAlertsTest.php` (6) | B | Tinggi |

## 2. Pelaporan OPT

| Modul | Fitur | Halaman / route | Backend & data | Validasi, relasi, role | Bukti test | Status | Keyakinan |
| --- | --- | --- | --- | --- | --- | --- | --- |
| OPT | Rekapitulasi OPT | `web.php:64-87`, `OptReportController.php` | Create, impor, ekspor, verifikasi; append-only | Rekonsiliasi, duplikat, urutan, verifikator independen | `OptAttackReportTest.php` (10), `OptReportFormTest.php` | A | Tinggi |
| OPT | Pendataan luas OPT | `web.php:88-132`, `OptAreaRecordingController.php` | CRUD penuh, pratinjau, impor, ekspor | Duplikat, hierarki, owner/verifier | `OptAreaRecordingTest.php` (18) | A | Tinggi |
| OPT | Rekap DPI | `web.php:133-165`, `DpiReportController.php` | Create per hazard, verifikasi, impor/ekspor | Validasi banjir/kekeringan/kebakaran, verifikator | `DpiReportTest.php` (6) | A | Tinggi |
| OPT | Laporan periode | `web.php:61-63`, `PeriodReportingController.php` | Agregasi OPT + DPI | Filter tervalidasi, scope petugas | `PeriodReportingTest.php` | A | Tinggi |
| OPT | Dokumentasi kegiatan | `web.php:169-177`, `ActivityDocumentationController.php` | Simpan + monitoring; tanpa koreksi | `module:brigade,reporting`, relasi OPT/DPI/distribusi | `ActivityDocumentationTest.php` (3) | B | Tinggi |
| OPT | Pelaporan DPI (prototipe) | `web.php:166-168`, `DpiReporting/Index.tsx` | Tidak ada write | Tombol hanya notice | Tidak ada | C | Tinggi |
| OPT | Serangan OPT (prototipe) | `web.php:663-666`, `SeranganOpt/Index.tsx` | Tidak ada write | Tombol hanya notice, `role:admin` | Tidak ada | C | Tinggi |

## 3. Brigade dan layanan

| Modul | Fitur | Halaman / route | Backend & data | Validasi, relasi, role | Bukti test | Status | Keyakinan |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Brigade | Layanan brigade | `web.php:58-60`, `1bridage/...` | Hub kartu | `module:brigade,reporting`; target kartu ke prototipe | Tidak ada | E | Tinggi |
| Brigade | Aset | `web.php:189-199`, `BrigadeAssetController.php` | Lifecycle aset + unit/QR | Transaksi, admin-only untuk mutasi utama | `BrigadeAssetsAndSummaryTest.php` | A | Tinggi |
| Brigade | Bantuan (riwayat) | `web.php:692-695` | Read-only dari BAST | Owner scope, policy | `BrigadeAssistanceWorkflowTest.php` | A | Tinggi |
| Brigade | BAST | `web.php:637-639,698-702` | Unggah, verifikasi, revisi, unduh, cetak | `BastDocumentPolicy`; transaksi | `BrigadeAssistanceWorkflowTest.php` | A | Tinggi |
| Brigade | Distribusi | `web.php:634,677-678` | Catat keluar + stok + BAST | `DistributionPolicy`, append-only | `BrigadeAssistanceWorkflowTest.php`, `StockLedgerTest.php` | A | Tinggi |
| Brigade | Pengadaan | `web.php:607-620` | Usul hingga verifikasi penerimaan | Admin-only, stok setelah verifikasi | `ProcurementReceiptTest.php` (3) | A | Tinggi |
| Brigade | Permohonan pestisida | `web.php:680-689` | Draft–ajukan–batal–cetak | Policy owner/status | `BrigadeAssistanceWorkflowTest.php` | A | Tinggi |
| Brigade | Stok & kartu stok | `web.php:602-604` | Ledger sebagai sumber saldo | Validasi filter, admin-only | `StockLedgerTest.php`, `StockCardTest.php` | A | Tinggi |
| Brigade | Permohonan stok | `web.php:642-648` | CRUD + status + cetak | Status draft/ditolak | Tidak ada | F | Sedang |
| Brigade | Verifikasi permohonan | `web.php:623-629` | Setujui/tolak/revisi/siap + distribusi | Lock, transaksi, cek stok | `BrigadeAssistanceWorkflowTest.php` | A | Tinggi |
| Brigade | Rekap Brigade | `web.php:179-187` | Agregasi stok/aset/bantuan | `module:brigade` | `BrigadeAssetsAndSummaryTest.php` | A | Tinggi |
| Reporting | Laporan umum | `web.php:650-653`, `ReportController.php` | 10 jenis, filter, CSV, cetak | `role:admin`, filter tanpa validasi eksplisit | `RoleBoundaryTest.php` saja | F | Sedang |

## 4. Laboratorium

| Modul | Fitur | Bukti utama | Bukti test | Status | Keyakinan |
| --- | --- | --- | --- | --- | --- |
| Laboratorium | Permohonan pengujian | `IsoTestRequestController.php` | `IsoTestRequestWorkflowTest.php` (35) | A | Tinggi |
| Laboratorium | Sampel | `IsoSampleController.php` | `IsoSampleManagementTest.php` (6) | A | Tinggi |
| Laboratorium | Parameter pengujian | `IsoTestParameterController.php` | `IsoTestParameterTest.php` (5) | A | Tinggi |
| Laboratorium | Rekaman pengujian | `IsoTestRecordController.php` | Teruji lewat workflow; index/show tanpa test | B | Sedang |
| Laboratorium | Pengendalian mutu | `IsoQualityControlController.php` | `IsoQualityControlTest.php` (3) | B | Sedang |

## 5. ISO/IEC 17025:2017

| Modul | Fitur | Bukti utama | Bukti test | Status | Keyakinan |
| --- | --- | --- | --- | --- | --- |
| ISO | Dokumen internal | `IsoDocumentController.php` | `IsoDocumentManagementTest.php` (4) | A | Tinggi |
| ISO | Dokumen eksternal | `IsoExternalDocumentController.php` | `IsoExternalDocumentManagementTest.php` (3) | A | Tinggi |
| ISO | Audit internal & checklist | `IsoInternalAuditController.php` | `IsoInternalAuditTest.php` (8), `IsoAuditWorkflowTest.php` (4) | A | Tinggi |
| ISO | Ketidaksesuaian / NCR | `IsoNonconformityController.php` | Teruji pada workflow; sebagian endpoint tanpa test | B | Sedang |
| ISO | Peralatan & kalibrasi | `IsoEquipmentAssessmentController.php` | `IsoEquipmentAssessmentTest.php` (4) | B | Sedang |
| ISO | Personel & pelatihan | `IsoPersonnelController.php` | Sebagian lewat `UserModuleAccessTest`; `trainings.*` tanpa test | B | Sedang |
| ISO | Pusat dokumen | `IsoDocumentHubController.php` | Tidak ada | F | Sedang |
| ISO | Arsip rekaman & amandemen LHU | `iso_record_archives`, `iso_lhu_amendments` | Tabel kosong pada snapshot | F | Sedang |

## 6. Dokumentasi, User, Auth, Settings

| Modul | Fitur | Bukti utama | Bukti test | Status | Keyakinan |
| --- | --- | --- | --- | --- | --- |
| Dokumentasi | Gallery/Blog | Menu sengaja `enabled: false` | Tidak ada | D | Tinggi |
| User | Kelola user & akses modul | `UserController.php`, `User.php` | `UserModuleAccessTest.php` (8), `RoleBoundaryTest.php` (2) | A | Tinggi |
| Auth | Login/logout/verifikasi/reset/2FA | Fortify + controller terkait | Test auth lengkap (skipped hanya registrasi) | A | Tinggi |
| Auth | Registrasi | `config/fortify.php` nonaktif | 2 test skipped | D | Tinggi |
| Auth | View `auth/register` | Dirender Fortify, file tidak ada | Tidak ada | C | Sedang |
| Notifikasi | Endpoint baca notifikasi | `NotificationController.php` | Tidak ada PHP test | F | Sedang |
| AI | Asisten | `AssistantController.php` | Tidak ada test | F | Sedang |
| Settings | Profil | `ProfileController.php` | `ProfileUpdateTest.php` (5) | A | Tinggi |
| Settings | Password & `must_change_password` | `SecurityController.php` | `SecurityTest.php` (6) | A | Tinggi |
| Settings | 2FA & passkey | `routes/settings.php:29-34` | Bersifat kondisional | F | Sedang |
| Settings | Appearance | `settings/Appearance/Index.tsx` | Tidak ada test fokus | B | Tinggi |
| Navigasi | Sidebar & breadcrumb | `navigation.ts`, `route-map.ts` | `navigation.test.ts` (2) | E | Tinggi |

## 7. Master Data

| Modul | Fitur | Bukti utama | Bukti test | Status | Keyakinan |
| --- | --- | --- | --- | --- | --- |
| Master | Pestisida | `PesticideController.php` | `PesticideTest.php` (6) | A | Tinggi |
| Master | Komoditas | `CommodityController.php` | Detail + template saja | B | Tinggi |
| Master | Wilayah | `RegionController.php` | `RegionTest.php` (6) | A | Tinggi |
| Master | OPT target | `OptTargetController.php` | Tidak ada test langsung | B | Sedang |
| Master | Kategori pestisida | `PesticideCategoryController.php` | Tidak ada | B | Sedang |
| Master | Bahan aktif | `ActiveIngredientController.php` | Tidak ada | B | Sedang |
| Master | Referensi teknis | `ReferenceController.php` | Tidak ada | B | Sedang |
| Master | Akun pengguna | lihat User | lihat User | A | Tinggi |

---

## 8. Ringkasan jumlah status

| Status | Jumlah entri | Catatan |
| --- | ---: | --- |
| A FUNCTIONAL | 26 | Mayoritas alur bisnis inti |
| B PARTIALLY FUNCTIONAL | 14 | Test sebagian / alur belum lengkap |
| C NON-FUNCTIONAL | 3 | 2 prototipe + view registrasi |
| D NOT AVAILABLE | 2 | Gallery/Blog, registrasi |
| E NEEDS IMPROVEMENT | 2 | Layanan brigade, navigasi |
| F NEEDS VALIDATION | 7 | Laporan umum, stok requests, settings runtime, dll. |

Jumlah di atas adalah ringkasan entri pada matriks ini, bukan jumlah total fungsi aplikasi. Rincian dan prioritas ada di `FEATURE_GAP_ANALYSIS.md` dan `PRIORITY_IMPROVEMENT_LIST.md`.
