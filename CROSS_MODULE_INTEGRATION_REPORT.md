# Laporan Integrasi Antarmodul Tahap 9.7

Tanggal: 24 November 2026  
Status: **Integrasi dinilai dari foreign key/relasi Eloquent, kolom penyambung, controller, dan test yang dijalankan. Tidak ada relasi baru yang diusulkan.**

Dokumen terkait: `BUSINESS_PROCESS_MAP.md`, `WORKFLOW_VALIDATION_REPORT.md`, `USER_RESPONSIBILITY_MATRIX.md`.

---

## 1. Metode

- Pemeriksaan `PRAGMA foreign_key_list` dan `PRAGMA foreign_key_check` pada snapshot DB: **0 pelanggaran FK** dari 84 tabel.
- Pembacaan relasi Eloquent dan pemakaiannya di controller/test.
- Eksekusi ulang test: PHP 208 test / 206 lolos / 2 skip / 2149 assertions; JS 40/40.
- Relasi yang hanya muncul di UI tanpa pemakaian backend ditandai **UI-only** dan tidak dihitung sebagai integrasi.

---

## 2. Peta integrasi

| No | Integrasi | Penyambung | Bukti backend | Bukti test | Status |
| --- | --- | --- | --- | --- | --- |
| I-01 | Pengamatan/serangan OPT → rekapitulasi pelaporan | `opt_attack_reports.opt_target_id`, `commodity_id`, `kabupaten_id`/`kecamatan_id`/`desa_id`; `previous state` dihitung dari record periode sebelumnya | `OptReportController.php` rekonsiliasi `:543-609` | `OptAttackReportTest.php` (10) | **Terverifikasi** |
| I-02 | Pendataan luas OPT → rekap/ekspor | `opt_area_records` + wilayah/komoditas/OPT + `created_by` | `OptAreaRecordingController.php` | `OptAreaRecordingTest.php` (18) | **Terverifikasi** |
| I-03 | OPT/DPI → dokumentasi kegiatan | `activity_documentations` relasi ke `OptAttackReport`, `DpiReport`, `Distribution` | `ActivityDocumentationController.php:268-593` | `ActivityDocumentationTest.php` (3) | **Terverifikasi untuk create; koreksi tidak didukung** |
| I-04 | Permohonan pestisida → verifikasi → distribusi → BAST | `pesticide_requests` → `verification` → `distributions` → `bast_documents`; `StockService` | `VerificationController`, `DistributionController`, `BastController` | `BrigadeAssistanceWorkflowTest.php` | **Terverifikasi** |
| I-05 | Distribusi → mutasi stok (ledger) | `stock_transactions`, `stock_transaction_details`, `distribution_details` | `StockService`, `withLedgerStock()` | `StockLedgerTest.php`, `StockCardTest.php`, workflow test | **Terverifikasi** |
| I-06 | Pengadaan → penerimaan → stok | `procurements`, `procurement_receipts`, `procurement_receipt_details`, `stock_transactions` | Stok bertambah hanya setelah verifikasi penerimaan | `ProcurementReceiptTest.php` (3) | **Terverifikasi** |
| I-07 | Aset → peminjaman/kerusakan/pemeliharaan → alert | `brigade_assets`, `brigade_asset_units`, `brigade_asset_loans`, `brigade_asset_events` | `BrigadeAssetController`, command alert | `BrigadeAssetsAndSummaryTest.php`, `BrigadeOperationalAlertsTest.php` | **Terverifikasi** |
| I-08 | Permohonan uji → sampel → rekaman → hasil → LHU | `iso_test_requests` → `iso_samples` → `iso_test_records` → `iso_test_record_results` → `lhu_*`; pivot `iso_test_request_parameter` membawa `iso_sample_id`, `analyst_personnel_id`, `target_completion_on` | `IsoTestRequestController`, `IsoSampleController`, `IsoTestRecordController` | `IsoTestRequestWorkflowTest.php` (35), `IsoSampleManagementTest.php` (6) | **Terverifikasi untuk relasi data; alur pengesahan belum sesuai** — `issueLhu()` (`IsoTestRequestController.php:1499`) menerbitkan LHU tanpa `approveLhu()` |
| I-09 | Parameter/metode/reagen → rekaman uji | `iso_test_parameters`, `iso_test_methods`, `iso_reagents`, `iso_test_record_equipment`, `iso_test_record_reagents` | Controller terkait | `IsoTestParameterTest.php` (5), `IsoQualityControlTest.php` (3) | **Terverifikasi sebagian** (`iso_reagents` 0 baris di snapshot) |
| I-10 | QC → rekaman/parameter | `iso_quality_control_plans/records/events` | `IsoQualityControlController` | `IsoQualityControlTest.php` (3) | **Terverifikasi sebagian** (tabel kosong di data aktual) |
| I-11 | Audit internal → checklist → temuan → NCR → tindakan → efektivitas | `iso_internal_audits`, `iso_internal_audit_checklist_items`, `iso_internal_audit_findings`, `iso_nonconformities`, `iso_nonconformity_events` | `IsoInternalAuditController`, `IsoNonconformityController` | `IsoInternalAuditTest.php` (8), `IsoAuditWorkflowTest.php` (4) | **Terverifikasi di source/test; data NCR kosong** |
| I-12 | Dokumen mutu → revisi → arsip → **distribusi** | `iso_documents` (`code + revision` unik, `sha256`, `status`), `iso_external_documents`, `iso_record_archives`; **tidak ada FK/tabel penerima atau tanda terima distribusi** | Auto-arsip revisi berlaku; `IsoDocumentHubController` hanya menggabungkan internal/eksternal dan tautan unduh | `IsoDocumentManagementTest.php` (4), `IsoExternalDocumentManagementTest.php` (3) | **Register/revisi/arsip terverifikasi; distribusi belum termodel; arsip kosong di snapshot** |
| I-13 | LHU → amandemen | `iso_lhu_amendments`, `lhu_revision`, `lhu_approved_by_personnel_id` | `amendLhu()` membuat versi `-A1` tanpa re-approval | `IsoTestRequestWorkflowTest` mencakup amandemen | **Terverifikasi di source; re-approval belum ada; tabel kosong** |
| I-14 | Master wilayah → OPT/brigade/ISO/user | `regions` (31 baris hierarkis), `kabupaten_id`, `kecamatan_id`, `desa_id`, profil user | `RegionController`, validasi di banyak controller | `RegionTest.php` (6), `ActivityDocumentationTest`, dll. | **Terverifikasi** |
| I-15 | Master komoditas/OPT/pestisida → form & permohonan | `commodities`, `opt_targets`, `pesticides`, `commodity_pesticide`, `opt_target_pesticide`, `pesticide_active_ingredients` | Validasi relasi komoditas–OPT | `PesticideTest.php` (6), `OptReportFormTest.php` | **Terverifikasi sebagian; master lama `komoditas_opt`/`pestisida_opt` masih koeksistensi** |
| I-16 | User ↔ ISO personnel ↔ verifier | `users`, `iso_personnel.user_id`, `can_verify_reports`, `access_modules` | `UserController.php` sinkronisasi personel; `EnsureIsoPersonnelPosition.php` | `UserModuleAccessTest.php` (8) | **Terverifikasi**. `can_verify_reports` adalah verifier laporan OPT/DPI, **bukan** verifier ISO |
| I-17 | Aktivitas sistem → audit trail | `audit_logs` (`action`, `model_type`, `model_id`, `old_values`, `new_values`) | `AuditLogger::log()` pada mutasi | Beberapa test mengassert `audit_logs` | **Terverifikasi di test; format jejak tidak seragam antarmodul; data aktual hanya 1 user** |
| I-18 | BrigadeServices → halaman prototipe | Kartu di `BrigadeServices/Index.tsx` menuju `/pelaporan-dpi`, `/serangan-opt` | Tidak ada penghubung data/controller | Tidak ada test | **UI-only, bukan integrasi data** |
| I-19 | Gallery/Blog ↔ dokumentasi | `galleryService` alias `documentationService`; entri `enabled: false` | Tidak ada rute aktif | Tidak ada | **Tidak tersedia (disengaja)** |
| I-20 | Alert brigade → notifikasi → tindak lanjut | `app_notifications.user_id`, `link`, `last_processing_notification_at` | `brigade:notify-deadlines`, `StockService` | `BrigadeOperationalAlertsTest.php` | **Terverifikasi** |
| I-21 | Registrasi Fortify → pembuatan user | `FortifyServiceProvider` merender `auth/register` | View tidak ada; registrasi nonaktif; user dibuat admin | 2 test registrasi diskip | **Tidak tersedia (disengaja), bukan jalur pembuatan user** |

---

## 3. Penilaian kebutuhan bisnis

### 3.1 Integrasi yang memang diperlukan dan sudah ada

- Rantai **permohonan → verifikasi → distribusi → BAST → stok → dokumentasi** membentuk satu rangkaian pertanggungjawaban bantuan. Tidak ada tautan berlebih: tiap tahap menghasilkan artifact yang dipakai tahap berikutnya.
- Rantai **permohonan uji → sampel → rekaman → LHU → arsip** sesuai dengan kebutuhan laboratorium pengujian pada level relasi data.
- Rantai **audit → temuan → NCR → tindakan → efektivitas** sesuai dengan sikap perbaikan berkelanjutan ISO 17025.
- Master wilayah, komoditas, OPT, dan pestisida dipakai bersama oleh pelaporan, brigade, dan laboratorium; validasi relasi mencegah kombinasi mustahil.

### 3.2 Integrasi yang tidak diperlukan / berisiko

- Tautan dari kartu layanan brigade langsung ke **prototipe** bukan integrasi data; menyesatkan pengguna.
- Duplikasi master lama/baru (`komoditas_opt` vs `opt_targets`, `pestisida_opt` vs `pesticides`, `pestisida_bahan_aktif` vs `active_ingredients`) adalah **duplikasi konseptual**, bukan integrasi yang sah. Perlu satu sumber kebenaran tanpa menghapus tabel sebelum migrasi disetujui.
- Tidak ada alasan bisnis untuk menghubungkan prototipe DPI/Serangan OPT ke rekap DPI/Serangan yang sudah ada sebelum status prototipe diputuskan.
- **Pengesahan LHU dapat dilewati:** `issueLhu()` (`IsoTestRequestController.php:1499`, route `web.php:400`) mengubah status langsung menjadi `lhu_terbit` tanpa `approveLhu()`, sehingga relasi `lhu_approved_by_personnel_id` tidak harus terisi pada LHU yang terbit. Ini bukan relasi rusak, melainkan tahap yang tidak dipaksa.
- **Distribusi dokumen mutu belum termodel:** tidak ada tabel penerima/tanda terima; `IsoDocumentHubController` hanya menggabungkan daftar dan tautan unduh.
- **Pembatasan daftar verifier DPI tidak konsisten:** daftar/ekspor memakai `!isAdmin()`, sementara `years` dan `create()` memakai `!isAdmin() && !canVerifyReports()`. Petugas verifier bisa melihat tahun/form tetapi tidak melihat daftar laporan petugas lain.

### 3.3 Integrasi yang belum dapat diverifikasi

- NCR, arsip rekaman, LHU amendment, QC, dokumen mutu, dan passkey kosong pada snapshot. Source dan test menunjukkan alur tersedia, tetapi tidak ada bukti pemakaian operasional.
- Jejak OPT/DPI hanya `report.verified` saat verifikasi; **pembuatan laporan tidak diaudit** dan tidak ada tabel `*_events` untuk ditolak/revisi/batal/arsip. Permohonan menggabungkan `audit_logs` + `bast_histories`, aset memakai `brigade_asset_events`, stok memakai ledger — belum ada arsip proses terpadu untuk OPT/Brigade.
- Audit trail hanya mencatat satu pengguna pada data aktual; integrasi identitas pelaku belum terbukti. NIP 6 akun sama melemahkan pembuktian penandatangan.
- Otorisasi ISO tersebar di middleware dan `abort_unless` manual; tidak ada `Iso*Policy` terpusat. Endpoint dokumen, peralatan, dan personel hanya `role:admin`, bukan `iso.position:`.

---

## 4. Ringkasan

| Kategori | Jumlah integrasi | Contoh |
| --- | ---: | --- |
| Terverifikasi untuk relasi data | 14 | OPT→rekap, permohonan→BAST, sampel→LHU, alert→notifikasi, master→form |
| Terverifikasi sebagian / data kosong / tahap belum dipaksa | 4 | QC, NCR, arsip, amandemen LHU, pengesahan LHU, distribusi dokumen |
| UI-only / bukan integrasi | 1 | Kartu layanan ke prototipe |
| Tidak tersedia (disengaja) | 2 | Gallery/Blog, registrasi Fortify |

Tidak ada foreign key violation. Risiko utama bukan pada kerusakan relasi, melainkan pada **duplikasi master**, **prototipe yang ditautkan sebagai layanan**, **tahap yang dapat dilewati (pengesahan LHU, approval dokumen)**, **jejak proses yang tidak seragam**, dan **ketiadaan bukti operasional pada tabel kosong**. Tidak ada relasi baru yang diusulkan.
