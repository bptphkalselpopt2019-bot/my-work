# Kebutuhan Master Data Terpusat — SIM-BPT (Tahap 9.8A)

Dokumen ini adalah **rancangan kebutuhan**, bukan implementasi. Tidak ada perubahan kode, skema, migrasi, data produksi, atau konfigurasi yang dilakukan pada tahap ini. Semua pernyataan dibedakan menjadi **Terbukti** (ada bukti kode/skema/snapshot), **Potensial** (mekanisme ada tetapi belum terjadi pada data aktual), dan **Perlu konfirmasi** (dasar SOP/standar belum tersedia di repo).

## 1. Tujuan

Menyusun arsitektur Master Data terpusat untuk POPT Workspace yang:

1. Menjadi **sumber kebenaran tunggal** untuk data referensi yang dipakai lintas modul.
2. Menghilangkan ketergantungan pada teks bebas, pilihan statis, dan denormalisasi yang tidak terkontrol.
3. Mempertahankan data historis dan transaksi yang sudah ada; tidak mengubah data lama hanya untuk format baru.
4. Memakai struktur, API, komponen UI, dan mekanisme otorisasi yang **benar-benar ada** di aplikasi.
5. Menyediakan tata kelola: status aktif/nonaktif, tanggal berlaku, audit trail, dan strategi histori.

## 2. Ruang lingkup

Area yang diaudit sesuai permintaan 9.8A:

| Area | Cakupan | Status audit |
|---|---|---|
| Pelaporan OPT | OPT Serangan, DPI, Opt Area/Rekap, impor/ekspor, verifikasi | Selesai |
| Brigade/layanan | Permohonan, pengadaan, stok, distribusi, BAST, bantuan, aset | Selesai |
| Laboratorium | Permohonan uji, sampel, rekaman uji, QC, arsip, LHU | Selesai |
| ISO/IEC 17025:2017 | Personel, peralatan, metode, parameter, dokumen, NCR, audit, kalibrasi | Selesai |
| Dokumentasi/Gallery | Dokumentasi aktivitas dan lampiran; label “Galeri dokumentasi” pada form OPT hanya preview, bukan modul tersendiri | Selesai |
| Dashboard/pelaporan | Statistik, rekap, filter periode, grafik | Selesai |
| Modul pendukung | User, wilayah, notifikasi, referensi, pengaturan | Selesai (skema/akses/UI) |

Kelompok Master Data yang wajib dikatalogkan: **Pertanian, OPT, Wilayah, Pengendalian, Laboratorium, Kelembagaan, Administrasi, Sistem**.

## 3. Prinsip dan batasan (ketentuan 9.8A)

- **Tidak ada implementasi** sebelum persetujuan eksplisit.
- **Tidak menghapus** tabel atau kolom yang masih dipakai, termasuk master lama yang masih disinkronkan.
- **Tidak mengubah data transaksi** maupun data historis hanya untuk menyesuaikan format baru.
- **Tidak membuat referensi berdasarkan asumsi**; setiap usulan harus bertumpu pada kode, skema, atau sumber resmi yang dapat ditunjuk.
- **Standar eksternal** (misalnya ISO/IEC 17025:2017) hanya dirujuk dari sumber resmi; bila tidak tersedia di repo, ditandai perlu konfirmasi.
- **Prioritas lintas modul** lebih utama daripada kenyamanan satu halaman.
- **Risiko teknis** dicantumkan untuk setiap keputusan rancangan.
- Produktif terhadap produksi tetap **read-only**; snapshot audit disimpan terpisah di `C:\Users\bptph_3f2bly8\AppData\Local\Temp\sim-bpt-98-audit.sqlite`.

## 4. Sumber bukti

| Sumber | Kegunaan |
|---|---|
| `database/migrations/*.php` | Struktur tabel, PK/FK, unique, nullable, default |
| `database/database.sqlite` (dibaca saja) dan snapshot 9.8 | Bukti data aktual, duplikasi, dan kelengkapan |
| `app/Models/*.php` | Konstanta status, tipe, relasi, `casts` |
| `app/Http/Controllers/*.php` | Validasi, transisi status, RBAC, perilaku impor |
| `routes/web.php` | Grup rute, middleware `role:admin`, `module:`, `iso.position:` |
| `resources/js/**` | Opsi statis UI, komponen, pola halaman |
| `DATA_ISSUE_REGISTER.md`, `DATABASE_RELATIONSHIP_AUDIT.md`, `DATA_QUALITY_AUDIT.md` | Baseline temuan 9.8 yang sudah diverifikasi |

## 5. Pemetaan awal area modul terhadap data referensi

Berikut ringkasan yang sudah terbukti dari audit domain OPT. Baris lain akan dilengkapi dari audit Brigade/Laboratorium/ISO.

| Area | Data referensi yang dipakai | Bukti ringkas | Kondisi saat ini |
|---|---|---|---|
| OPT Serangan | `regions`, `commodities`, `opt_targets`, `variety`, `period` I/II, `area_unit` Ha/m², severity, `verification_status` | `app/Http/Controllers/OptReportController.php:25-38,77,293,301,452,501`; `database/migrations/2026_11_13_000000_create_opt_attack_reports_table.php:11-65` | Master FK ada; `variety` teks bebas; periode/satuan/severity statis |
| DPI | `regions`, `commodities`, `hazard_type`, `event_code`, `mitigation_methods`, `area_unit`, `period` | `app/Http/Controllers/DpiReportController.php:23-43,63,144,148,178-192,293`; `database/migrations/2026_11_14_000000_create_dpi_reports_table.php:11-42` | Hazard/mitigasi statis; `event_code` UUID bisa manual/impor; `variety`/`coordinates` teks |
| Opt Area/Rekap | hierarki `regions`, `kode_kabupaten`, `commodities`, `opt_targets`, `category`, `area_unit`, `month`, `period` | `app/Models/OptAreaRecord.php:19-209`; `app/Http/Controllers/OptAreaRecordingController.php:475-563`; `app/Support/OptAreaImporter.php:785-1004` | FK ada; `kode_kabupaten` teks bebas; import dapat membuat/mengaktifkan master |
| Pestisida & rekomendasi | `pesticide_categories`, `pesticides`, `active_ingredients`, `komoditas_opt`, `pestisida_opt`, dosis/satuan/metode | `app/Models/Pesticide.php:16-75,227-253`; `database/migrations/2026_11_06_000000_integrate_opt_pesticide_master_data.php:13-98` | Master ada; tiga pasang koeksistensi lama/baru; dosis dan satuan teks bebas |
| Wilayah | `regions` dengan `parent_id`, `level`, `code`, `is_active` | `database/migrations/2026_11_10_000000_create_regions_table.php:11-22`; `app/Models/Region.php:19-80` | Master hierarkis sudah ada; format `code` perlu konfirmasi |
| Verifikasi laporan | `verification_status`, `validated_at`, `verified_by` | `database/migrations/2026_11_14_000001_add_report_verification_fields.php:12-28`; `app/Http/Controllers/ReportVerificationController.php:15-57` | Status di aplikasi; DQ-001/DQ-002/DQ-007 menunjukkan actor dan bukti belum konsisten |
| Brigade/stok | `pesticide_batches`, `storage_location`, `procurements`, `stock_transactions`, `distributions`, `bast_documents`, `brigade_assets`, `brigade_asset_units` | `database/migrations/2026_11_04_000001_create_sim_bpt_tables.php:73-261`; `2026_11_14_000015_create_brigade_asset_tables.php:11-73`; `2026_11_16_000004...:11-38` | Nomor dokumen unik; status string; `storage_location`, `asset_type`, `supplier` masih teks bebas |
| Laboratorium/ISO | `iso_samples`, `iso_test_methods`, `iso_test_parameters`, `iso_test_records`, `iso_quality_control_*`, `iso_personnel`, `iso_equipment`, `iso_internal_audit_*`, `iso_nonconformities` | `database/migrations/2026_11_14_000004_create_iso_samples_table.php:14-28`; `2026_11_14_000005_create_iso_test_record_tables.php:11-100`; `2026_11_14_000008_create_iso_internal_audits_and_nonconformities.php:11-114` | Kode unik kuat; tetapi `test_method`/`test_parameters`/`parameter_name` masih teks, bukan FK ke master |
| Dokumentasi | `activity_documentations` | `database/migrations/2026_11_14_000003_create_activity_documentations_table.php:11-35`; `app/Http/Controllers/ActivityDocumentationController.php:28-43,271,288` | Kategori/activity type/method statis; hanya create + monitoring (DQ-012) |
| Penomoran | PGD, TRM, BM, BK, DST, BAST, PRM, PSB, PU, SMP, LHU, IA, NC, ST-AUD, OPEN, kode aset/unit | `app/Support/DocumentNumber.php:14-32`; generator lokal di `IsoInternalAuditController.php:265`, `IsoNonconformityController.php:258`, `IsoAuditWorkflowController.php:90`, `BrigadeAssetController.php:635` | Format tidak seragam; `$dateColumn` tidak dipakai; generator tanpa lock (DQ-023) |

## 6. Temuan data yang perlu master referensi

### 6.1 Masih ditulis manual / teks bebas (Terbukti)

- `commodities.code`, `opt_targets.code` nullable dan tanpa unique pada skema awal; controller membuat kode otomatis tetapi format belum distandardisasi (DQ-045). Bukti: `database/migrations/2026_11_04_000001_create_sim_bpt_tables.php:28-33,54-65`; `app/Http/Controllers/CommodityController.php:296-307,323-336`; `app/Http/Controllers/OptTargetController.php:280-319`.
- `pesticides.active_ingredient`, `concentration`, `type`, `formulation`, `manufacturer`, `registration_number`, `registration_holder`, `origin_country`, `unit`, `reference_source` sebagian besar string bebas (DQ-008, DQ-045).
- `opt_attack_reports.variety`, `plant_age`; `dpi_reports.variety`, `event_code`, `mitigation_notes`, `coordinates`; `opt_area_records.kode_kabupaten`.
- `pestisida_opt.dose`, `dose_unit`, `application_method`, `reference_source`; `pestisida_bahan_aktif.concentration`, `concentration_unit`.
- Satuan item permohonan pestisida hanya `required|string|max:30` dan tidak dicocokkan dengan `pesticides.unit` (DQ-032).

### 6.2 Masih berupa pilihan statis/hardcoded (Terbukti)

| Kelompok data | Nilai | Bukti |
|---|---|---|
| Periode | `I`, `II` | `app/Http/Controllers/OptReportController.php:77`; `app/Http/Controllers/PeriodReportingController.php:26`; `app/Models/OptAreaRecord.php:31-33` |
| Satuan luas | `Ha`, `m²` | `app/Http/Controllers/OptReportController.php:301`; `app/Http/Controllers/DpiReportController.php:190`; `app/Models/OptAreaRecord.php:27-29` |
| Bulan | daftar label bulan | `app/Http/Controllers/OptReportController.php:25-38`; `app/Http/Controllers/DpiReportController.php:29-33`; `app/Models/OptAreaRecord.php:35-48` |
| Kelompok komoditas | `Pangan`, `Hortikultura`, `Perkebunan` | `app/Models/Commodity.php:11`; `app/Http/Controllers/CommodityController.php:299` |
| Tipe OPT | `Hama`, `Penyakit`, `Gulma`, `Lainnya` | `app/Models/OptTarget.php:12`; `app/Http/Controllers/OptTargetController.php:283,321-349` |
| Hazard DPI | `banjir`, `kekeringan`, `kebakaran` | `app/Http/Controllers/DpiReportController.php:23-27`; `routes/web.php:141-161` |
| Metode mitigasi DPI | opsi tetap + `Lainnya` | `app/Http/Controllers/DpiReportController.php:39-43,191-192` |
| Severity OPT/DPI | `light/medium/heavy/puso` dan varian kondisi | `app/Http/Controllers/OptReportController.php:40`; `app/Http/Controllers/DpiReportController.php:35-37,167-176` |
| Status rekomendasi pestisida | `belum_diverifikasi`, `terverifikasi`, `ditolak` | `app/Models/PestisidaOpt.php:11`; `app/Http/Controllers/PesticideController.php:330,418` |
| Tipe inventaris pestisida | `pestisida`, `aph`, `bahan_lain` | `app/Models/Pesticide.php:16-20`; `app/Http/Controllers/PesticideController.php:294` |
| Status registrasi pestisida | `aktif`, `kedaluwarsa`, `dicabut`, `belum_diverifikasi` | `app/Models/Pesticide.php:22-27`; `app/Http/Controllers/PesticideController.php:311` |
| Satuan produk/ Form.tsx | `Liter, Kg, Gram, Mililiter, Sak, Botol, Pcs` | `resources/js/pages/MasterData/Pesticides/Form.tsx:1100-1108` |
| Dosis aplikasi/ Form.tsx | `g/l, ml/l, g/ha, ml/ha, kg/ha, l/ha, %` | `resources/js/pages/MasterData/Pesticides/Form.tsx:52,970-996` |
| User/akses | `ROLE_ADMIN/PETUGAS`; modul `iso, brigade, reporting, master_data`; default petugas `['brigade','reporting']`; `can_verify_reports` | `app/Models/User.php:53-83`; `app/Http/Controllers/UserController.php:68-71,115-126,193-203` |
| ISO personel | `IsoPersonnel::POSITIONS` | `app/Models/IsoPersonnel.php:30-47` |
| ISO peralatan | `IsoEquipment::STATUSES/CONDITIONS/HISTORY_TYPES`, `IsoEquipmentAssessment/History::TYPES` | `app/Models/IsoEquipment.php:14-33`; `app/Models/IsoEquipmentAssessment.php:10-18`; `app/Models/IsoEquipmentHistory.php:10-18` |
| ISO dokumen | `IsoDocument::TYPES/STATUSES`; `IsoExternalDocument::CLASSIFICATIONS/ACQUISITIONS/STATUSES`; `IsoRecordArchive::TYPES` | `app/Models/IsoDocument.php:10-22`; `app/Models/IsoExternalDocument.php:10-33`; `app/Models/IsoRecordArchive.php:19-38` |
| Status workflow lintas modul | `PesticideRequest::STATUSES`, `BastDocument::STATUSES`, `StockRequest::STATUSES`, `StockTransaction::TYPES`, `IsoTestRequest::STATUSES`, `IsoTestRecord::STATUSES`, QC & NCR status | `app/Models/PesticideRequest.php:23-54`; `app/Models/BastDocument.php:11-27`; `app/Models/StockRequest.php:10-20`; `app/Models/StockTransaction.php:11-17`; `app/Models/IsoTestRequest.php:16-68`; `app/Models/IsoTestRecord.php:30-46`; `app/Models/IsoNonconformity.php:65-84` |
| Keputusan/transisi inline controller | review LHU, mode `draft/ajukan/kirim`, decision `terima/disetujui/dikembalikan/tidak_dapat_dilaksanakan/tolak`, metode serah terima | `app/Http/Controllers/IsoTestRequestController.php:122-126,197-200,302,1012,1576`; `app/Http/Controllers/IsoTestRecordController.php:92-99,473` |
| Brigade – status/alur | 10 status permohonan pestisida; 8 status pengadaan; 7 status permohonan stok; prioritas rendah/sedang/tinggi; `impact_type opt/dpi`; hazard | `app/Models/PesticideRequest.php:43-54`; `resources/js/pages/Brigade/Requests/Show.tsx:44-69`; `resources/js/pages/Brigade/Procurements/Index.tsx:241-257`; `resources/js/pages/Brigade/StockRequests/Show.tsx:36-46,354-360` |
| Aset & gudang | kondisi `baik/cukup/perlu_perbaikan/rusak/tidak_layak`; penggunaan `tersedia/pemeliharaan/nonaktif`; `tracks_units 0/1`; filter kedaluwarsa 90/180 | `app/Models/BrigadeAsset.php:11-23`; `resources/js/pages/Brigade/Assets/Index.tsx:533-561`; `resources/js/pages/Brigade/Stock/Index.tsx:341-361` |
| ISO – jabatan & alat | 16 posisi personel; status alat 5; kondisi 4; kelayakan 3; evaluasi `layak/tidak_layak`; tipe penilaian `kalibrasi/pengecekan_antara` | `app/Models/IsoPersonnel.php:30-47`; `app/Models/IsoEquipment.php:14-33`; `app/Models/IsoEquipmentAssessment.php:10-18` |
| ISO – audit/NCR | status audit 4; klasifikasi temuan 3; kategori NCR 3; verifikasi `diterima/perlu_perbaikan`; efektivitas `efektif/tidak_efektif`; checklist `sesuai/tidak_sesuai/observasi/tidak_berlaku` | `app/Models/IsoInternalAudit.php:52-57`; `app/Models/IsoInternalAuditFinding.php:26-30`; `app/Models/IsoNonconformity.php:65-84`; `app/Models/IsoInternalAuditChecklistItem.php:34-52` |
| SLA/ambang batas aplikasi | target uji 15 hari; kalibrasi 30 hari; kedaluwarsa 90 hari; pengingat 7/14 hari | `resources/js/pages/Laboratory/TestRequests/Create.tsx:84,208,356`; `app/Http/Controllers/IsoEquipmentAssessmentController.php:70-74`; `DashboardController.php:224-232`; `NotifyStockThresholds.php:23-29`; `NotifyBrigadeDeadlines.php:19-23`; `NotifyIsoDeadlines.php:23-26` |

Pilihan statis ini **tidak boleh langsung dijadikan tabel master** tanpa keputusan: sebagian adalah enum workflow (status), sebagian adalah satuan/kategori yang layak menjadi referensi, dan sebagian bergantung pada SOP yang belum ada.

### 6.3 Tersimpan berulang / koeksistensi (Terbukti, bukan duplikat sederhana)

1. `opt_targets.commodities` (teks ringkas) ↔ pivot `komoditas_opt` ↔ validasi laporan OPT. Pivot adalah relasi aktif; teks dipakai untuk ringkasan/legacy. Bukti: `app/Http/Controllers/OptTargetController.php:299-304`; `app/Http/Controllers/OptReportController.php:323-327,539-541`.
2. `opt_target_pesticide` (pasangan umum) ↔ `pestisida_opt` (rekomendasi dengan dosis, metode, sumber, verifikasi). Bukti: `app/Models/Pesticide.php:244-253`; `app/Models/OptTarget.php:23-26,34-39`.
3. `pesticides.active_ingredient`/`concentration` ↔ `pesticide_active_ingredients` ↔ `active_ingredients` + `pestisida_bahan_aktif`. Ada jalur sinkronisasi/backfill, bukan tabel yang bisa dihapus. Bukti: `app/Models/Pesticide.php:55-75,227-237`.
4. Bulan/periode/satuan/kategori direpresentasikan ulang di beberapa controller/model; nilai saat ini setara, tetapi tidak ada satu definisi resmi.

### 6.4 Belum punya sumber referensi resmi (Perlu konfirmasi)

- Standar kode `commodities.code` (3 huruf + suffix) dan `opt_targets.code` (`OPT-###`).
- Format/sumber `kode_kabupaten` pada Opt Area dan `event_code` DPI.
- Satuan luas `Ha` vs `m²` serta aturan konversi/rekap lintas satuan.
- Dosis, konsentrasi, satuan aplikasi, dan metode aplikasi pestisida.
- Sumber resmi kategori komoditas, tipe OPT, hazard, severity, dan metode mitigasi.
- Hubungan `month` ↔ `period` I/II dan dasar target 15 hari pada LHU (DQ-019).
- Kriteria “layak” peralatan, z-score QC, satuan hasil uji, valuasi stok, makna `unmet`/`usageByOpt`, rekonsiliasi OPT area, dan tipe luasan antar modul (baseline 9.8).
- Kebijakan impor Opt Area yang membuat/mengaktifkan master saat simpan (DQ-036; `app/Support/OptAreaImporter.php:785-946`).
- Status pemakaian tabel `roles`: ada di skema (`database/migrations/2026_11_04_000001_create_sim_bpt_tables.php:11-17`), tetapi tidak ditemukan model/CRUD/relasi aktif; akses memakai kolom `users.role` + `EnsureRole`.
- Arti `module:master_data`: tercantum di `User::ACCESS_MODULES`, navigasi, dan route-map, tetapi route CRUD master berada di `role:admin`; apakah ini gating UI saja atau rencana akses petugas belum diputuskan.
- Apakah diperlukan policy/permission granular untuk master; policy yang ada baru mencakup permohonan, distribusi, dan BAST.
- Batas tanggung jawab administrator versus jabatan ISO untuk master ISO, karena sebagian route ISO berada di grup `role:admin` dan sebagian di `iso.position`.
- Mana direktori halaman MasterData yang aktif: `resources/js/pages/MasterData/*` dan `resources/js/pages/master/*` keduanya ada.
- Cakupan aktif API layer `resources/js/api`: tersedia, tetapi halaman MasterData lebih banyak memakai Inertia router/Wayfinder; perlu diputuskan apakah rancangan memakainya atau tidak.
- Format resmi seluruh nomor dokumen: PGD, TRM, BM, BK, DST, BAST, PRM, PSB, PU, SMP, LHU, IA, NC, ST-AUD, OPEN, kode aset/unit. Bukti: `app/Support/DocumentNumber.php:14-32` dan generator lokal pada controller terkait. `$dateColumn` tidak dipakai, sehingga tahun mengikuti `now()`, bukan tanggal dokumen.
- Kriteria “layak/tidak layak” alat, siapa penetapnya, format sertifikat, serta interval kalibrasi/pemeriksaan antara termasuk ambang 30 hari.
- Interpretasi `z_score` QC, batas penerimaan QC/uji profisiensi, dan kriteria penerimaan hasil uji.
- Klasifikasi temuan/NCR: `mayor/minor/observasi` pada finding versus `kategori_1/kategori_2/observasi` pada NCR dan kolom `category` teks.
- Sumber resmi metode uji, parameter, satuan hasil, reagen, instruksi kerja, dan struktur jabatan/posisi ISO.
- Sumber resmi data pestisida: nomor pendaftaran, status registrasi, produsen, dosis, dan relasi OPT/komoditas.
- Definisi `Audit Internal` vs `Audit Penyedia Eksternal` dan tujuan audit `kesesuaian_sm/kinerja_peluang/efektivitas_sm`.
- Transisi status lengkap dan pelaku setiap transaksi untuk pengadaan, permohonan pestisida, permohonan stok, BAST, permohonan uji, rekam uji, NCR, dan audit.
- Satuan yang diizinkan dan konversinya; lokasi penyimpanan (`storage_location`) masih teks bebas di batch, detail pengadaan, dan penerimaan.
- Wilayah pada `users.kabupaten/kecamatan/desa` dan `pesticide_requests.kabupaten/kecamatan/desa` masih teks, bukan FK ke `regions`.
- `iso_test_requests.test_method`/`test_parameters`, `iso_test_parameters.method`, `iso_test_record_results.parameter_name`, dan `iso_quality_control_*.parameter_name` masih teks, bukan FK ke master metode/parameter.
- Tenggat NCR/audit/kalibrasi dan notifikasi 7/14/30/90 hari; metode serah terima `langsung/elektronik` serta daftar metode pengendalian.

## 7. Kebutuhan fungsional

| ID | Kebutuhan | Prioritas | Dasar |
|---|---|---|---|
| F-01 | Katalog master dikelompokkan ke 8 kelompok dengan atribut, kode unik, sumber, relasi, dan modul pengguna | P0 | Permintaan 9.8A |
| F-02 | Satu kode unik bisnis per jenis master, dengan aturan pembentukan yang terdokumentasi dan dapat dikonfirmasi | P0 | DQ-045 |
| F-03 | Status aktif/nonaktif pada setiap master yang dipakai transaksi, tanpa menghapus baris lama | P0 | Pola `is_active` sudah ada |
| F-04 | Tanggal berlaku/efektif untuk master yang nilainya berubah mengikuti waktu (misalnya periode, standar, metode, personel) | P1 | Kebutuhan histori 9.8A; belum ada di skema |
| F-05 | Riwayat perubahan master (siapa, kapan, field berubah, alasan) memakai mekanisme `AuditLogger` yang ada | P0 | DQ-007, DQ-036 |
| F-06 | Hubungan antarmaster memakai FK eksplisit dan kardinalitas yang didefinisikan; tidak menambah tabel yang menduplikasi fungsi existing | P0 | `DATABASE_RELATIONSHIP_AUDIT.md` DR-04/DR-09 |
| F-07 | Pilihan statis yang bersifat satuan/kategori dikonsolidasikan menjadi referensi; enum workflow tetap berupa status dengan validasi aplikasi sampai disepakati | P1 | Bagian 6.2 |
| F-08 | Validasi input transaksi terhadap master aktif (misalnya satuan permohonan vs `pesticides.unit`) tanpa memaksa perubahan data lama | P0 | DQ-032 |
| F-09 | Impor dapat mencocokkan master, tetapi pembuatan/perubahan master memerlukan kebijakan dan audit tersendiri | P1 | DQ-036 |
| F-10 | Pencarian/filter daftar master memakai pola halaman existing (Index/Show/Form) dan komponen `NativeSelect`, `PageHeader`, tabel, badge | P1 | `DESIGN_SYSTEM.md:170-185` |

## 8. Kebutuhan integritas data

- PK tetap `id` (bigint) mengikuti pola existing; kode bisnis memakai unique index bila sudah disepakati.
- FK `RESTRICT` untuk master yang direferensikan transaksi; `SET NULL` hanya bila kehilangan referensi memang diterima; `CASCADE` hanya untuk pivot murni.
- Status dan tipe tetap divalidasi di aplikasi; evaluasi `CHECK` DB dilakukan setelah daftar status final disetujui (DQ-020).
- Tidak ada `soft delete` saat ini; strategi histori harus memakai tabel riwayat atau audit, bukan `deleted_at` baru tanpa keputusan (DQ-015).
- Data historis tidak diubah massal; koreksi memakai prosedur beraudit.
- Generator nomor (misalnya `PU`/`SMP`/`LHU`) rentan konkurensi (DQ-023); rancangan harus membahas sequence/lock/retry, bukan mengubah kode sekarang.

## 9. Kebutuhan hak akses

- Administrator: kelola seluruh master, termasuk status aktif/nonaktif dan audit.
- Penanggung jawab modul: kelola master dalam domainnya (misalnya Pertanian/OPT, Laboratorium, ISO) sesuai `access_modules`.
- Pengguna: read-only terhadap master yang dipakai untuk memilih; tidak dapat membuat/mengubah master.
- Mekanisme yang tersedia dan terbukti:
  - `auth,verified` untuk seluruh route bisnis (`routes/web.php:53`).
  - `role:admin` untuk CRUD Master Data saat ini (`routes/web.php:531-592`) dan `EnsureRole` (`app/Http/Middleware/EnsureRole.php:15-23`).
  - `module:*` untuk akses petugas berdasarkan `users.access_modules` (`app/Http/Middleware/EnsureModuleAccess.php:15-23`, `app/Models/User.php:75-77`).
  - `iso.position[:positions]` untuk operasi laboratorium/ISO (`app/Http/Middleware/EnsureIsoPersonnelPosition.php:16-35`, `routes/web.php:204,284-453`).
  - `can_verify_reports()` untuk verifikasi laporan OPT/DPI (`app/Models/User.php:80-83`, `app/Http/Controllers/ReportVerificationController.php:15-80`).
  - Policy yang ada: `PesticideRequestPolicy`, `DistributionPolicy`, `BastDocumentPolicy` (`app/Policies/*.php`); belum ada policy khusus master.
- Tidak boleh menambahkan sistem permission baru sebelum disetujui. `module:master_data` saat ini hanya tampak di UI/nav/route-map dan `User::ACCESS_MODULES`, bukan guard route master CRUD; status ini perlu konfirmasi.
- Setiap perubahan master wajib mencatat actor yang sebenarnya (DQ-001/DQ-007); 72/72 log existing berasal dari `user_id=1`, sehingga actor harus diuji dengan dua akun.

## 10. Kebutuhan antarmuka

- Dashboard Master Data: ringkasan jumlah master aktif/nonaktif, master dengan kode kosong/duplikat, dan tautan ke kelompok.
- Halaman kategori: satu entri per kelompok (8 kelompok) dengan deskripsi dan modul pemakai.
- Daftar: tabel dengan pencarian, filter status/kode/kelompok, pagination.
- Detail: atribut master, daftar relasi, dan riwayat perubahan.
- Tambah/Edit: `SectionCard` + `Field` + `Input`/`NativeSelect`, validasi sisi server, konfirmasi untuk perubahan status.
- Riwayat: urutan kejadian dari `AuditLogger`/tabel histori, dengan nama actor dan alasan.
- Komponen yang tersedia (bukan daftar hipotetis):
  - Primitif UI: `resources/js/components/ui/*` (`button`, `dialog`, `select`, `input`, `badge`, `tabs`, dll.).
  - SIM design system: `resources/js/components/sim/data-table.tsx:1-86`, `form.tsx:1-129`, `page-header.tsx:1-55`, `pagination.tsx:1-100`, `section-card.tsx:1-60`, `status-badge.tsx:1-28`, `empty-state`, `charts`.
  - Shared: `search-filter.tsx`, `modal.tsx`, `confirm-dialog.tsx` (`resources/js/components/shared/**`).
  - Hook: `use-filters.ts:1-48`, `use-permission.ts:1-25`, `use-modal.ts:1-31`, `use-pagination.ts:1-74`, `useConfirm()` dengan API `{ confirm, dialog }`.
  - Contoh halaman aktif: `MasterData/{Commodities,Pesticides,OptTargets,Regions,ActiveIngredients,PesticideCategories}/**` (`resources/js/pages/MasterData/**`).
- URL memakai pola rute Inertia yang ada. Wayfinder tersedia (`resources/js/actions/App/Http/Controllers/*Controller.ts`), tetapi sebagian halaman MasterData masih memakai path literal; rancangan tidak boleh menambah API bearer/CORS/mock.
- Contoh halaman CRUD master sudah ada untuk komoditas, pestisida, OPT, wilayah, bahan aktif, dan golongan; rancangan UI Master Data terpusat harus mengikuti pola tersebut, bukan membuat pola baru.

## 11. Kebutuhan integrasi

- API layer bersifat additif; tidak menggantikan Inertia.
- Kontrak impor/ekspor OPT Area dan OPT/DPI adalah header yang sudah ada; perubahan harus kompatibel atau melalui versi baru.
- Master yang dipakai lintas modul tidak boleh diubah diam-diam oleh proses impor transaksi.
- `VITE_API_BASE_URL` hanya dipakai `rawJsonRequest`; bukan jalur master baru.

## 12. Kriteria penerimaan rancangan

1. Enam dokumen 9.8A hadir dan saling konsisten.
2. Setiap jenis master memiliki: atribut, kode unik, sumber, relasi, modul pengguna, PK/FK, kardinalitas, status, tanggal berlaku, audit/histori.
3. Tidak ada usulan penghapusan tabel/kolom yang masih dipakai.
4. Semua item tanpa dasar resmi ditandai **Perlu konfirmasi**.
5. Prioritas dan risiko teknis tercantum.
6. Tidak ada perubahan kode/DB pada tahap ini.
7. Implementasi hanya dimulai setelah persetujuan eksplisit.
