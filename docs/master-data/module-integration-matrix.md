# Module Integration Matrix — Master Data

Matriks ini hanya mencakup modul yang benar-benar ada di kode dan/atau memiliki bukti pengujian. Sumber utama: `app/Support/MasterData/MasterResource.php:31-47`, `routes/web.php:535-539,598-626`, controller terkait, dan laporan E4/E5/E6.

Kebijakan referensi:

- **Active-only**: master nonaktif ditolak untuk transaksi baru.
- **Active-or-current**: master nonaktif diterima hanya jika sedang dipakai transaksi lama yang sedang diedit.
- **Historical accepted**: baris lama tidak divalidasi ulang atau ditimpa.

## 1. Matriks utama

| Modul / hubungan | Master Data digunakan | Cara referensi disimpan | Validasi | Kebijakan | Status |
|---|---|---|---|---|---|
| Pelaporan OPT — rekap serangan | `regions`, `commodities`, `opt-targets`, `measurement-units` | FK `kabupaten_id`, `kecamatan_id`, `desa_id`, `commodity_id`, `opt_target_id`; teks `area_unit` + `measurement_unit_id` | `OptReportController.php:442-452,506-520,731-747`; impor `:259-320` | Active-only untuk create/impor | PASS — `OptReportingMasterIntegrationTest.php:16-33`; E5 `:63` |
| Pelaporan OPT — pendataan luas | `regions` 4 level, `commodities`, `opt-targets`, `measurement-units` | 4 FK region + `commodity_id`, `opt_target_id`; teks `area_unit` + link | `OptAreaRecordingController.php:516-523,565-670`; `OptAreaImporter.php:438-493,610-665` | Active-or-current saat edit; active-only saat create/impor | PASS — `CrossModuleMasterConsistencyTest.php:207-310`; E5 F-3/F-8 selesai |
| Pelaporan OPT — rekap DPI | `regions`, `commodities`, `measurement-units` | FK region/commodity; teks `area_unit` + link | `DpiReportController.php:133-141,180-210,390-399` | Active-only; tidak ada jalur revisi | PASS untuk create/filter/impor — E5 `:67`. Catatan: controller ini tidak memancarkan `masterLinks` |
| Brigade — rekap brigade | `regions`, `pesticides`, `commodities`, `measurement-units` | Turunan dari permohonan, stok, distribusi, aset, dokumentasi | `BrigadeReportController.php:23-33,81-100` | Filter region active-only; baris lama tidak ditulis ulang | PASS — `BrigadeMasterIntegrationTest.php:16-30` |
| Brigade — permohonan → verifikasi → distribusi → BAST | `users`, `commodities`, `opt-targets`, `pesticides`, `measurement-units`; `regions` masih teks | FK `commodity_id`, `opt_target_id`, `pesticide_id`, `user_id`; teks `unit` + link | `PesticideRequestController.php:353-445`; `StockService.php:181-191` | Active-only baru; active-or-current saat edit draft; pestisida harus aktif dan eligibel di `pestisida_opt` | PASS — `MasterDataActiveReferenceTest.php:20-58,86-109`; E5 `:73` |
| Brigade — pengadaan | `pesticides`, `measurement-units`, `users` | `procurement_details.pesticide_id` + teks `unit` + link | `ProcurementController.php:369-389`, khusus `:381-384` | Active-only pesticide | PASS — F-1 diperbaiki; `CrossModuleMasterConsistencyTest.php:97-142` |
| Brigade — stok/distribusi/permohonan stok | `pesticides`, `measurement-units`, `users` | FK detail + teks `unit` + link | `StockService.php:152-191`; `StockRequestController.php:183-196` | Stok aktif dipaksa saat issue; permohonan stok hanya `exists` tanpa filter aktif | PASS untuk stok/ledger/distribusi; WARNING untuk permohonan stok spesifik (tidak ada test khusus, E5 `:75-76`) |
| Brigade — inventaris aset | `regions` FK; `work-units` dan `measurement-units` hanya tautan UI | FK region pada `brigade_assets`; `brigade_asset_units.unit_code` adalah serial inventaris, bukan satuan ukur | `BrigadeAssetController.php:79-114,200-222` | Active-only region | PASS untuk tautan — `BrigadeMasterIntegrationTest.php:32-44`. Phantom master satuan dinonaktifkan, bukan dihapus |
| Laboratorium — permohonan uji/sampel | `regions`, `commodities`, `users`/`iso_personnel`, `measurement-units`, `iso_test_parameters` | FK pada request/sample; pivot `iso_test_request_parameter`; teks unit + link | `IsoTestRequestController.php:116-121,268-321,506-556`; `IsoSampleController.php:190-217` | Active-only untuk create/sample | PASS — `LaboratoryMasterIntegrationTest.php:44-58`; E5 `:77` |
| Laboratorium — parameter pengujian | `iso_personnel`/`users`, `work-units` (UI), `measurement-units` | `default_analyst_personnel_id` FK; teks `unit` + link | `IsoTestParameterController.php:68-111,193-235` | Active-or-current hanya untuk analis yang sedang dipakai entitas yang diedit | PASS — F-2 diperbaiki; `CrossModuleMasterConsistencyTest.php:144-205` |
| Laboratorium — rekaman/hasil uji | `iso_personnel`, `iso_equipment`, `iso_reagents`, `measurement-units` | FK ke personel/peralatan/reagen; pivot; teks `unit` + link | `IsoTestRecordController.php:345-396` | Active-only analyst/equipment; reagen hanya `exists`; histori dipertahankan | PASS pada level test; WARNING pada I-08/I-09 (LHU tidak wajib approve, reagen kosong di snapshot) |
| ISO/IEC 17025 — personel/peralatan/audit internal | `users`, `work-units` dan `measurement-units` (UI), `iso_personnel`, `iso_equipment` | `iso_personnel.user_id`; `iso_equipment.responsible_personnel_id`; FK audit | `IsoPersonnelController.php:239-253`; `IsoEquipmentController.php:225-252`; `IsoInternalAuditController.php:217-255` | Active-only untuk user→personnel dan auditor; equipment personnel hanya `exists` | PASS untuk tautan; WARNING F-10 (tidak ada active-or-current pada edit ISO request) |
| Dokumentasi kegiatan / galeri bukti | `regions`, `commodities`, `opt-targets`, `pesticides`, `users`, `work-units` (UI), lintas modul | FK pada `activity_documentations`; `opt_target_id`; kaitan ke laporan/distribusi | `ActivityDocumentationController.php:266-312,465-568`; `StockService.php:181-191` | Active-only untuk link baru; tidak ada active-or-current saat edit lama | PASS untuk create/filter/auth; WARNING F-10; I-03 menyatakan koreksi belum didukung |
| Master Data — 9 resource CRUD/API + form legacy | Seluruh 9 resource | Tabel master, pivot, dual-write unit | `MasterResource.php:231-391`; `ApiController.php:19-48`; `PesticideController.php:329-381` | Deaktivasi/reaktivasi, bukan hapus; blocker FK | PASS — 78/78 test master/akses (E5 `:81`) |
| Dashboard / administrasi / referensi | Seluruh 9 di dashboard Master; agregat read-only di dashboard utama | Tidak ada storage baru | `DashboardController.php:48-99`; `MasterData\DashboardController.php:29-86` | Read-only; F-4/F-5 diterima sebagai kebijakan histori | PASS — `MasterDataDashboardTest.php:9-63` |

## 2. Klaim dokumentasi yang tidak sesuai implementasi aktual

| Klaim lama | Kondisi aktual |
|---|---|
| Gallery/Blog terintegrasi dengan dokumentasi | `gallery.index` dinonaktifkan di `resources/js/config/route-map.ts:105-113`; tidak ada rute aktif |
| BrigadeServices terhubung ke DPI/Serangan OPT | UI-only prototype di `routes/web.php:62-64` |
| Modul Serangan OPT penuh | Prototype Inertia di `routes/web.php:701-704`, tanpa endpoint tulis |
| Distribusi/tanda terima dokumen ISO | Tidak dimodelkan; tidak ada tabel penerima/acknowledgement |
| LHU selalu memaksa approval | `issueLhu()` dapat publish tanpa `approveLhu()` |
| Registrasi Fortify sebagai jalur buat user | Fitur registration dinonaktifkan di `config/fortify.php:164-171`; test skipped |
| Menu Unit Kerja dan Satuan Pengukuran “belum tersedia” | Sudah menjadi resource resmi; yang benar adalah `work_units` masih 0 baris data operasional |
| `work-units` sebagai FK transaksi | Tidak ada kolom `work_unit_id`; hanya props UI/dashboard |
| Katalog ISO (metode, reagen, personel, peralatan) termasuk 9 Master Data | Di luar registry; utang arsitektur F-6/F-7/F-9/F-10 |
| Arbitrase canonical `komoditas_opt` vs teks dan `pestisida_opt` vs pivot lama | Masih rancangan; lama dan baru coexist |
| Module owner dapat menulis Master Data | Masih usulan; semua CRUD Master Data berada di bawah admin |

## 3. Kesimpulan

Hubungan Master Data yang benar-benar terverifikasi adalah FK/pivot-backed links untuk `regions`, `commodities`, `opt-targets`, `pesticides`, kategori/bahan aktif, `users`/ISO personnel, serta dual-write satuan teks + `measurement_unit_id`. `work-units` adalah master resmi tetapi saat ini hanya tautan UI. Beberapa klaim lama bersifat prototype, disabled, stale, atau design-only dan tidak boleh dijadikan bukti implementasi.
