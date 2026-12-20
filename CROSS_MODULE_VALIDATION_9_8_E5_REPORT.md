# Laporan Validasi 9.8E.5 — Cross-Module Validation

Tanggal: 2026-11-25  
Status: **VALIDASI DAN TINDAK LANJUT SELESAI — MENUNGGU PERSETUJUAN 9.8E.6**  
Catatan status: audit dan pembuktian runtime selesai. 5 FAIL terkonfirmasi (F-1, F-2, F-3, F-4, F-8). Atas persetujuan, F-1/F-2/F-3/F-8 telah diperbaiki dan divalidasi ulang. F-4/F-5 mendapat keputusan tertulis untuk dipertahankan sebagai kebijakan histori. 9.8E.6 **belum dimulai**.

---

## 1. Ringkasan eksekusi

| Item | Bukti | Status | Catatan |
|---|---|---|---|
| Gate PHP baseline (pre-fix) | `php_full_baseline.log`: 272 test, 270 lolos, 2 skipped, 2870 assertions | PASS | Sama dengan 9.8E.4 |
| Gate JS | `js_tests.log` / `js_tests_postfix.log`: 44/44 | PASS | Tidak berubah |
| TypeScript | `tsc.log` / `tsc_postfix.log`: lolos | PASS | Tidak berubah |
| Integritas DB baseline | `db_integrity_baseline.json`: `ok`, 197 FK valid, 0 orphan | PASS | — |
| Gate PHP pasca-perbaikan | `php_full_postfix.log`: 278 test, 276 lolos, 2 skipped, 2920 assertions | PASS | +6 regression test baru |
| Integritas DB pasca-perbaikan | `db_integrity_postfix.json`: `ok`, 197 FK valid, 0 orphan, 82 tabel historis 0 mismatch, `master_duplicates=[]` | PASS | Tanpa migrasi/perubahan skema |
| Harness pre-fix | `cross_module_harness_final.log`: 9/9 test, 103 assertions | PASS | Merekam perilaku lama; 5 di antaranya membuktikan FAIL aplikasi |
| Harness pasca-perbaikan | `cross_module_harness_postfix.log`: 9/9 test, 104 assertions | PASS | F-1/F-2/F-3/F-8 kini lolos; F-4/F-5 masih sesuai perilaku lama |
| Perubahan skema / data produksi | Tidak ada | PASS | Hanya 4 file source + 1 file test yang diubah |
| 9.8E.6 | Belum dimulai | NOT APPLICABLE | Menunggu persetujuan lanjutan |

Artifact bukti: `C:\Users\bptph_3f2bly8\AppData\Local\Temp\opencode\sim_bpt_9e5_evidence\`.  
Pengujian memakai `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` (`phpunit.xml:21-28`, `tests/Pest.php:17-19`), sehingga **tidak ada data produksi** yang dipakai atau diubah.

---

## 2. Daftar modul yang benar-benar ada di kode

1. Pelaporan OPT: rekap serangan, pendataan luas, rekap DPI, laporan periode, dokumentasi kegiatan, prototipe DPI/Serangan OPT (tanpa write).
2. Brigade: permohonan pestisida, verifikasi, distribusi/BAST, pengadaan, stok, aset, rekap brigade, permohonan stok.
3. Laboratorium: permohonan uji, sampel, parameter pengujian, rekaman uji, pengendalian mutu.
4. ISO 17025: audit internal/checklist/NCR, dokumen internal/eksternal, peralatan/kalibrasi, personel/pelatihan, arsip rekaman, amandemen LHU.
5. Dokumentasi/Gallery: dokumentasi kegiatan aktif; Gallery/Blog sengaja nonaktif.
6. Master Data: 9 resource generik + halaman/API legacy.
7. Pengguna & hak akses: user, role, module grant, verifier, profil/security.
8. Dashboard, laporan umum, export/import, referensi pengendalian, audit trail.

---

## 3. Audit Master Data per modul

| Modul | Master used | Form / API reference | Write path | Reopen / display | Search / filter | Legacy reference |
|---|---|---|---|---|---|---|
| Pelaporan OPT | `regions`, `commodities`, `opt-targets`, `measurement-units` | `OptReportController.php:417-452`, `OptAreaRecordingController.php:529-557`, `DpiReportController.php:103-141`; props `masterLinks` | `OptAreaRecordingController.php:114-136`, `:598-647`; `OptReportController.php:619-701`; `DpiReportController.php:234-275` | `:139-155` (show), list `:76-100` | `OptReportController.php:120-154`, `OptAreaRecordingController.php:424-442` | `area_unit` teks `Ha`/`m²` (`:576`, `:517`, `:303`); impor kini menolak master nonaktif (F-8) |
| Brigade | `regions`, `pesticides`, `commodities`, `opt-targets`, `work-units`, `measurement-units`, users, kategori pestisida | `PesticideRequestController.php:52-83`, `BrigadeAssetController.php:26-84`, `ProcurementController.php:60-67`, `StockController.php:48-106` | `ProcurementController.php:70-119` + `:368-399`; `PesticideRequestController.php:338-445`; `BrigadeAssetController.php:87-138` | `BrigadeAssetController.php:141-193`; redirect pasca-simpan `:138` | `BrigadeAssetController.php:28-58`, `StockController.php:50-89` | Raw `unit`, raw `kabupaten`/`kecamatan`/`desa` di `PesticideRequestController.php:98-100`, `:244-246`, `:371-373`; `brigade_asset_units.unit_code` = serial aset, bukan satuan |
| Laboratorium / ISO 17025 | users, `work-units`, `measurement-units`, `regions`, `commodities`, `iso_personnel`, `iso_equipment`, `iso_test_parameters`, `iso_test_methods`, `iso_reagents` | `IsoTestRequestController.php:116-121`, `:266-282`; `IsoTestParameterController.php:56-111`, `:191-199`; `IsoEquipmentController.php:69-94` | `IsoTestParameterController.php:126-137` + `:201-218`; `IsoTestRequestController.php:285-349`; `IsoTestRecordController.php:345-409` | `IsoTestRequestController.php:266-282`; `IsoTestRecordController.php:205-235` | `IsoTestParameterController.php:18-37`; `IsoTestRecordController.php:178-186` | `unit` free text (`:206`, `:352`); validasi analis kini active-only + active-or-current untuk edit; katalog ISO di luar `MasterResource::keys()` |
| Dokumentasi / Gallery | `regions`, `commodities`, `opt-targets`, `pesticides`, users, `work-units`, distribusi/rekap OPT/DPI | `ActivityDocumentationController.php:46-100`, `:170-206`, `:211-274` | `ActivityDocumentationController.php:277-316`, `:501-595` | `:65-168` (list + attachment/monitoring) | `:48-92` (`year`, `category`, `region_id`, `search`) | Array konstanta activity type/method `:29-44`, `:296-297`; tanpa active-or-current untuk record terkait |
| Master Data admin | 9 resource generik | `MasterResource.php:31-63`; route `web.php:535-539`, `:598-626`; legacy `web.php:541-592`, `:631-634` | `ApiController.php`, legacy controller; dual-write `unit` + `measurement_unit_id` | `DashboardController.php:40`, `:83-84`; halaman status aktif/nonaktif | `ApiController.php:26-48` | Beberapa FK master memakai `exists` tanpa `is_active` (`MasterResource.php:252`, `:292`, `:300`, `:313`, `:319`) |
| Dashboard / laporan / referensi | kategori pestisida, OPT, petugas, wilayah | `DashboardController.php:49-54`, `:157`; `ReportController.php:35-64`; `ReferenceController.php:16-91` | Bukan transaksi master (read-only agregasi) | `bridage/reports/index`, `master/reference/index` | `ReportController.php:39`; `ReferenceController.php:18-19` | Raw `users.kabupaten`/`kecamatan` (`DashboardController.php:146-153`, `ReportController.php:405-417`); lookup/filter masih bisa menampilkan nonaktif (F-4/F-5 diterima untuk histori) |

Kesimpulan audit: seluruh modul memakai ID master kanonik yang sama dan 0 FK orphan di DB. Jalur tulis yang tidak konsisten telah diselaraskan; dua keputusan kebijakan lookup/filter masih menunggu.

---

## 4. Hasil pengujian per modul / fitur (final pasca-perbaikan)

Format wajib: `| Modul | Fitur | Skenario | Hasil | Status | Catatan |`

| Modul | Fitur | Skenario | Hasil | Status | Catatan |
|---|---|---|---|---|---|
| Pelaporan OPT | Rekap serangan | create, select reference, save, reopen, edit, search/filter, auth, validation | 45/45 test OPT lolos | PASS | `tests_opt.log`; `OptAttackReportTest`, `OptReportFormTest` |
| Pelaporan OPT | Pendataan luas — manual | create, select reference, save, reopen, edit, update, delete, no-duplicate | 18/18 `OptAreaRecordingTest` + regression baru | PASS | `tests_opt.log`, `tests_fixes_targeted.log` |
| Pelaporan OPT | Pendataan luas — edit historis | inactive master on old transaction, lalu PUT | PUT diterima, ID master historis tidak berubah | PASS | Pre-fix FAIL (F-3); harness E5-B + `CrossModuleMasterConsistencyTest` |
| Pelaporan OPT | Pendataan luas — impor CSV | master nonaktif pada berkas impor | Baris ditolak sebagai error; master tetap nonaktif; 0 record tersimpan | PASS | Pre-fix FAIL (F-8); harness E5-F + `CrossModuleMasterConsistencyTest` |
| Pelaporan OPT | Rekap DPI | create per hazard, save, reopen, filter, import/export, auth, validation | `DpiReportTest` lolos | PASS | `tests_opt.log`; edit/revisi memang tidak tersedia |
| Pelaporan OPT | Laporan periode | agregasi OPT + DPI, filter, scope petugas | `PeriodReportingTest` lolos | PASS | `tests_opt.log` |
| Pelaporan OPT | Prototipe Serangan OPT / DPI | menyimpan transaksi | Tidak ada endpoint write | NOT APPLICABLE | `MODULE_COMPLETION_MATRIX.md:35-36` |
| Dokumentasi | Dokumentasi kegiatan | create, select reference, save, reopen/display, filter, auth, validation | `ActivityDocumentationTest` lolos | PASS | `tests_opt.log` |
| Dokumentasi | Gallery / Blog | transaksi master | Modul sengaja dinonaktifkan | NOT APPLICABLE | `route-map.ts:106-113` |
| Dokumentasi | Edit historis dengan master nonaktif | active-or-current pada record terkait | Tidak ditemukan implementasi; belum ada bukti runtime gagal | WARNING | `ActivityDocumentationController.php:501-568`; risiko, bukan FAIL terkonfirmasi |
| Brigade | Permohonan → verifikasi → BAST | create, select reference, save, reopen, edit draft, filter, auth, validation, no-duplicate | 30/30 test Brigade lolos | PASS | `tests_brigade.log` |
| Brigade | Pengadaan | form active-only vs direct POST | POST kini menolak pestisida nonaktif; 0 procurement tersimpan | PASS | Pre-fix FAIL (F-1); harness E5-C + `CrossModuleMasterConsistencyTest` |
| Brigade | Aset / stok / rekap | CRUD, select reference, save, reopen, filter, auth, ledger | `StockLedgerTest`, `StockCardTest`, `BrigadeAssetsAndSummaryTest` lolos | PASS | `tests_brigade.log` |
| Brigade | Permohonan stok | CRUD, status, cetak | Implementasi ada; 0 test spesifik | WARNING | `StockRequestController.php:20-89`; coverage gap, bukan bukti gagal |
| Laboratorium | Permohonan uji / sampel / rekaman | create, select reference, save, reopen, edit, search/filter, auth, validation | 79/79 test Lab/ISO lolos | PASS | `tests_iso_lab.log` |
| Laboratorium | Parameter uji | form analis aktif vs direct POST | POST kini menolak analis nonaktif; edit historis tetap diterima | PASS | Pre-fix FAIL (F-2); harness E5-D + `CrossModuleMasterConsistencyTest` |
| ISO 17025 | Audit internal / NCR / dokumen / peralatan / personel | create, revisi, arsip, filter, auth | Test grup ISO lolos | PASS | `tests_iso_lab.log` |
| ISO 17025 | Edit historis dengan master nonaktif | active-or-current | Tidak ada padanan `activeOrCurrent`; belum ada bukti runtime gagal | WARNING | `IsoTestRequestController.php:318`, `:545`, `:1028`, `:1117`, `:1176`, `:1313`, `:1401`, `:1527`, `:1592` |
| Master Data | 9 resource generik + legacy | CRUD, status, history, API, blocker, auth | 78/78 test master/akses lolos | PASS | `tests_master_access.log` |
| Cross-module | Identitas master sama | satu ID dipakai lintas form/transaksi | 0 orphan FK, 0 duplikat master aktif | PASS | `db_integrity_postfix.json` |
| Cross-module | Referensi historis nonaktif | buka ulang transaksi lama | show + edit page tetap menampilkan ID master yang sama | PASS | Harness E5-A; `cross_module_harness_postfix.log` |
| Referensi pengendalian | Lookup komoditas via query string | paksa `commodity_id` nonaktif | `selectedCommodity` tetap terisi dengan `is_active=false` | PASS | F-4 diterima sebagai kebijakan histori; harness E5-E |
| Laporan umum | Opsi filter | kategori/OPT/petugas nonaktif | Ketiganya tetap muncul di props | PASS | F-5 diterima sebagai kebijakan histori; harness E5-G |
| Laporan umum | Hak akses export | petugas mengakses `reports.export` | 403 | PASS | Harness E5-H |
| Import/export | CSV, template, kode unik | sanitasi, impor, ekspor, no-duplicate | `CsvExportTest`, `CommodityImportTemplateTest`, `OptAreaRecordingTest` lolos | PASS | `tests_master_access.log`, `tests_opt.log` |
| Audit trail | Target polimorfik | valid/invalid target, fallback UI | `ReferentialIntegrityValidationTest` lolos | WARNING | 2 log lama `id=109/110` dipertahankan sesuai keputusan 9.8E.4 |
| Seluruh modul | Legacy / hardcoded reference | wilayah teks, `unit` teks, array konstanta | 41 temuan statis; tidak ada perubahan skema | WARNING | Lampiran A; utang arsitektur |

---

## 5. Bukti harness eksekusi

File: `harness/CrossModuleEvidenceTest.php`, config `phpunit.e5.xml`.  
Log pre-fix: `cross_module_harness_final.log` (9/9, 103 assertions) — merekam perilaku sebelum perbaikan.  
Log post-fix: `cross_module_harness_postfix.log` (9/9, 104 assertions) — merekam perilaku setelah perbaikan.

| Kode | Test (nama post-fix) | Perilaku pre-fix | Perilaku post-fix | Status akhir |
|---|---|---|---|---|
| E5-A | `testEvidenceHistoricalOptAreaWithInactiveMastersCanStillBeDisplayed` | show + edit mempertahankan ID master | Tidak berubah | PASS |
| E5-B | `testEvidenceHistoricalOptAreaEditAcceptsCurrentInactiveMasters` | PUT ditolak (`commodity_id`) | PUT diterima, ID tidak berubah | PASS |
| E5-C | `testEvidenceProcurementDirectPostRejectsInactivePesticide` | POST menyimpan pestisida nonaktif | POST ditolak, 0 procurement | PASS |
| E5-D | `testEvidenceIsoParameterDirectPostRejectsInactiveAnalyst` | POST menyimpan analis nonaktif | POST ditolak, 0 parameter | PASS |
| E5-E | `testEvidenceInactiveCommodityCanBeForcedIntoReferenceLookup` | Komoditas nonaktif masuk lookup | Tidak berubah (diterima untuk histori) | PASS |
| E5-F | `testEvidenceOptAreaImportRejectsInactiveMasters` | Impor mengaktifkan ulang master | Baris error, master tetap nonaktif | PASS |
| E5-G | `testEvidenceGeneralReportFilterOptionsIncludeInactiveMasters` | Master nonaktif muncul di filter | Tidak berubah (diterima untuk histori) | PASS |
| E5-H | `testEvidencePetugasCannotExportGeneralReports` | 403 | 403 | PASS |
| E5-I | `EvidenceHarnessTest` | Smoketest harness | Smoketest harness | PASS |

Catatan: `Status akhir` adalah status aplikasi yang dibuktikan, bukan status kegagalan test. Kedua log sengaja disimpan sebagai bukti sebelum/sesudah perbaikan.

---

## 6. Daftar masalah dan tindak lanjut

| ID | Keparahan | Masalah | Lokasi asli | Tindak lanjut |
|---|---|---|---|---|
| F-1 | High | Form pengadaan active-only, tetapi POST hanya `exists:pesticides,id` | `ProcurementController.php:66` vs `:380` | **DIPERBAIKI & TERVERIFIKASI** |
| F-2 | High | Form parameter active-only, tetapi POST menerima analis nonaktif | `IsoTestParameterController.php:194-198` vs `:211` | **DIPERBAIKI & TERVERIFIKASI** |
| F-3 | High | Edit pendataan OPT lama menolak komoditas/OPT nonaktif | `OptAreaRecordingController.php:587-625` | **DIPERBAIKI & TERVERIFIKASI** |
| F-4 | Low | Lookup referensi bisa dipaksa memakai komoditas nonaktif | `ReferenceController.php:25-27` | **DITERIMA SEBAGAI KEBIJAKAN HISTORI** (keputusan user) |
| F-5 | Low | Filter laporan memasukkan master/petugas nonaktif | `ReportController.php:51-53`, `StockController.php:97` | **DITERIMA SEBAGAI KEBIJAKAN HISTORI** (keputusan user) |
| F-8 | High | Impor mengaktifkan ulang master nonaktif | `OptAreaImporter.php:840-843`, `:875-877`, `:916-918` | **DIPERBAIKI & TERVERIFIKASI** |
| F-6 | Info | Katalog ISO di luar registry `MasterResource` | `MasterResource.php:31-63` | Utang arsitektur, tidak diubah |
| F-7 | Info | Enum bisnis masih berupa array konstanta | `OptReportController.php:27-72`, `DpiReportController.php:24-36` | Utang arsitektur, tidak diubah |
| F-9 | Info | Referensi legacy berupa teks wilayah/unit | Lampiran A | Utang arsitektur, tidak diubah |
| F-10 | Info | Edit historis ISO/Dokumentasi belum active-or-current | `IsoTestRequestController.php:318`, `:545`; `ActivityDocumentationController.php:501-568` | Risiko tercatat, tidak diubah |

---

## 7. Perbaikan yang dilakukan (semua sudah disetujui)

Tidak ada migrasi, perubahan skema, penghapusan tabel/kolam lama, refactoring besar, atau pemakaian data produksi. Setiap perubahan bersifat lokal dan tercatat di bawah ini.

| # | File | Perubahan | Alasan |
|---|---|---|---|
| 1 | `app/Http/Controllers/ProcurementController.php` | Tambah `use Illuminate\Validation\Rule`; rule `items.*.pesticide_id` kini `Rule::exists('pesticides','id')->where('is_active', true)` | F-1: samakan POST dengan form active-only |
| 2 | `app/Http/Controllers/IsoTestParameterController.php` | Tambah `use Illuminate\Validation\Rule`; `validateRequest()` membangun rule `analystExists` (aktif + posisi `analis`), dengan pengecualian active-or-current hanya untuk analis yang sedang dipakai parameter yang diedit | F-2: form dan validasi konsisten, edit historis tidak rusak |
| 3 | `app/Http\Controllers\OptAreaRecordingController.php` | `resolveManualData()` memuat record saat `ignoreId` ada; `resolveAttributes()` menerima `?OptAreaRecord $current` dan memakai filter `is_active OR id = current_id` untuk wilayah, komoditas, dan OPT saat edit | F-3: transaksi lama tetap bisa diperbarui tanpa mengubah status master; master asing tetap ditolak |
| 4 | `app/Support\OptAreaImporter.php` | Tambah lookup `regionsById`; `resolveRegions()` hanya mendaftarkan master virtual; `validateRow()` menolak baris yang merujuk wilayah/komoditas/OPT nonaktif; `materializeMasters()` tidak lagi menyetel `is_active=true` pada master yang sudah ada | F-8: impor tidak membangkitkan master yang sengaja dinonaktifkan |
| 5 | `tests/Feature/CrossModuleMasterConsistencyTest.php` | File baru, 6 regression test: pengadaan, parameter ISO (create + edit historis), edit OPT area (sukses + master asing ditolak), impor master nonaktif | Mengunci perbaikan F-1/F-2/F-3/F-8 agar tidak kembali |

Rollback utama tetap: restore backup terverifikasi `C:\Users\bptph_3f2bly8\AppData\Local\Temp\opencode\sim_bpt_9e4_pre_fix_backup.sqlite` (SHA-256 `e1852cc869f2174e763999aeb60460207d6f7a8f3ab7cfe79d9b0b6050246f96`). Karena tidak ada perubahan DB pada 9.8E.5, rollback source dapat dilakukan dengan mengembalikan 5 file di atas.

---

## 8. Pengujian ulang

| Pengujian | Baseline | Pasca-perbaikan | Hasil |
|---|---|---|---|
| `php artisan test --compact` | 272 / 270 lolos / 2 skipped / 2870 assertions | 278 / 276 lolos / 2 skipped / 2920 assertions | PASS (+6 test) |
| `npm test` | 44/44 | 44/44 | PASS |
| `npm run types:check` | lolos | lolos | PASS |
| Verifikasi DB | `ok`, 197 FK, 0 orphan | `ok`, 197 FK, 0 orphan, 82 tabel historis 0 mismatch, 0 duplikat master | PASS |
| Harness lintas modul | 9/9 membuktikan perilaku lama | 9/9 membuktikan perilaku baru | PASS |
| Targeted test modul terdampak | 33/33 | 33/33 | PASS |

Tidak ada gate regresi yang menurun. Pint baseline merah tidak berubah dan bukan gate yang diperbaiki.

---

## 9. Rekomendasi tindak lanjut

1. **F-4/F-5 ditutup**: user memutuskan perilaku lookup/filter yang menampilkan master nonaktif dipertahankan untuk kebutuhan histori. Tidak ada perubahan kode untuk keduanya; bukti tetap tersimpan di harness E5-E/E5-G.
2. Catat F-6, F-7, F-9, F-10 sebagai utang arsitektur; jangan di-refactor besar pada tahap ini dan jangan isi referensi hilang dengan data perkiraan.
3. **9.8E.6 baru dimulai setelah ada persetujuan lanjutan.**

---

## 10. Kesimpulan

Audit dan validasi eksekusi 9.8E.5 selesai. Semua modul yang benar-benar ada di kode dicakup; Master Data per modul dipetakan; 10 skenario wajib diuji lewat test workspace dan harness bukti di luar workspace. 5 FAIL terkonfirmasi dengan bukti runtime. Empat di antaranya (F-1, F-2, F-3, F-8) telah diperbaiki sesuai persetujuan dan terverifikasi dengan seluruh gate hijau serta 6 regression test baru. F-4 dan F-5 diterima sebagai kebijakan histori sesuai keputusan user. **9.8E.5 selesai; 9.8E.6 masih menunggu persetujuan.**

---

## Lampiran A — Ringkasan temuan legacy / hardcoded (41 item, bukti kode)

| Kategori | Contoh lokasi | Dampak | Status |
|---|---|---|---|
| Impor membuat master di luar registry | `OptAreaImporter.php:258-279`, `:438-456`, `:899-941` | Master baru masih dibuat saat impor; master nonaktif kini ditolak (F-8) | WARNING |
| Wilayah disimpan sebagai teks mentah | `PesticideRequestController.php:98-100`, `:244-246`, `:371-373`; `UserController.php:75-77`, `:82`, `:123-125`; `DashboardController.php:146-153`; `ReportController.php:405-417`; `BrigadeReportController.php:487-506` | Filter/group by nama, bukan FK master | WARNING |
| `unit` free text tanpa FK measurement unit | `PesticideRequestController.php:347`, `:388`; `ProcurementController.php:106`, `:382`; `IsoTestParameterController.php:206`; `MasterResource.php:755-797`; `SyncsMeasurementUnitLink.php:9-21` | Dual-write sengaja dipertahankan; raw text tetap source of truth historis | WARNING |
| Enum bisnis hardcode di controller/UI | `DpiReportController.php:24-44`, `:181`, `:193-195`; `ActivityDocumentationController.php:29-44`, `:280`, `:296-297`; `OptAreaRecordingController.php:480-483`, `:574-576`; `OptReportController.php:42`, `:303`, `:517` | Validasi bergantung konstanta lokal, bukan master terpusat | WARNING |
| Fallback label `-` / `#id` untuk relasi hilang | `BrigadeReportController.php:229-230`, `:256`, `:391`; `OptAreaRecordingController.php:370`, `:799-809`; `DpiReportController.php:517-520`; `OptReportController.php:891-894` | Label sintetis, bukan data perkiraan; dipertahankan untuk histori | WARNING |
| Prototipe DPI/Serangan OPT memakai input bebas | `SeranganOpt/Index.tsx:6-9`, `:306-360`, `:399-496`; `DpiReporting/Index.tsx:26-64`, `:234-276`, `:295-463` | Tidak ada endpoint write; bukan transaksi | NOT APPLICABLE |
| Duplikasi konstanta tipe/role di TS | `types/sim.ts:15`, `:53`, `:74`, `:159`, `:177-182`; `types/auth.ts:10`; `UserManagement/Users/Index.tsx:25-29` | Utang konsistensi UI, bukan FAIL runtime | WARNING |
