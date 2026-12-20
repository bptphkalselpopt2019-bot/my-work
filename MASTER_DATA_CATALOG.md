# Katalog Master Data — SIM-BPT (Tahap 9.8A)

Katalog ini mendaftarkan jenis data referensi yang **benar-benar ada** di kode, migrasi, dan snapshot 9.8. Ini adalah rancangan, bukan implementasi. Tidak ada tabel baru yang diusulkan tanpa menunjukkan fungsi yang belum terpenuhi oleh tabel existing.

## 1. Cara membaca katalog

| Kolom | Arti |
|---|---|
| Atribut | Kolom/konstanta yang saat ini dipakai; bukan usulan penambahan |
| Kode unik | Kunci bisnis yang ada; `—` berarti belum ada kode unik yang dapat diandalkan |
| Sumber | Asal nilai: **Internal** (CRUD aplikasi), **Seed** (data awal), **Statik** (konstanta kode/UI), **Eksternal** (standar/resmi), **K** = perlu konfirmasi |
| Relasi | FK/pivot yang menghubungkan ke master atau transaksi lain |
| Modul | Modul yang memakai data tersebut |
| Status | **Ada** (tabel/master eksplisit), **Manual** (teks bebas), **Statik** (hardcoded), **Berulang** (koeksistensi), **K** (perlu konfirmasi) |

Prinsip penting: koeksistensi lama/baru **tidak disebut duplikat tanpa kualifikasi**. Contoh: `pestisida_opt` menyimpan dosis dan verifikasi, sedangkan `opt_target_pesticide` hanya pasangan umum; keduanya memiliki fungsi berbeda.

## 2. Ringkasan 8 kelompok

| No | Kelompok | Jenis master utama | Kebutuhan tata kelola |
|---|---|---|---|
| 1 | Pertanian | Komoditas, kelompok komoditas, varietas, sub-kategori, populasi/ha | Kode unik komoditas, sumber varietas, standar populasi |
| 2 | OPT | OPT target, tipe OPT, relasi komoditas–OPT, severity | Kode unik OPT, sumber taksonomi, definisi severity |
| 3 | Wilayah | Hierarki provinsi–kabupaten–kecamatan–desa, `kode_kabupaten` | Sumber kode wilayah resmi, sinkronisasi kode impor |
| 4 | Pengendalian | Golongan pestisida, pestisida, bahan aktif, rekomendasi, dosis/satuan | Master kanonik bahan aktif, standardisasi dosis/registrasi |
| 5 | Laboratorium | Metode uji, reagen, parameter uji, satuan hasil, QC | Sumber metode/parameter, satuan hasil, kriteria QC |
| 6 | Kelembagaan | Personel ISO, posisi, peralatan, kompetensi, kalibrasi | Identitas personel, kriteria layak alat, batas jabatan |
| 7 | Administrasi | User, role/akses, status verifikasi, status transaksi | NIP unik, actor audit, enum status |
| 8 | Sistem | Tipe dokumen, status dokumen, penomoran, opsi UI, format impor/ekspor | Sumber format, versi kontrak, sequence penomoran |

## 3. Detail kelompok

### 3.1 Pertanian

| Jenis master | Tabel/atribut existing | Kode unik | Sumber | Relasi | Modul pengguna | Status |
|---|---|---|---|---|---|---|
| Komoditas | `commodities`: `id, code, name, scientific_name, group_name, sub_category, population_per_ha, description, image_path, is_active` | `name` unique; `code` nullable, tanpa unique pada skema awal | Internal CRUD; validasi kode di `CommodityController.php:296-307,323-336` | FK dari laporan OPT/DPI/OptArea, `komoditas_opt`, `commodity_pesticide`, `pestisida_opt` | MasterData, OPT, DPI, OptArea, referensi | Ada + K (format kode) |
| Kelompok komoditas | `Commodity::GROUPS = Pangan, Hortikultura, Perkebunan` | — | Statik: `app/Models/Commodity.php:11`; validasi `CommodityController.php:299`; UI `MasterData/OptTargets/Form.tsx:48-66` | `commodities.group_name` | MasterData, OptArea, form OPT | Statik |
| Sub-kategori komoditas | `commodities.sub_category` | — | Internal; index `group_name,sub_category` | Melekat pada komoditas | MasterData, filter | Ada + K |
| Varietas | `opt_attack_reports.variety`, `dpi_reports.variety` (teks bebas, default kosong) | — | Manual pengguna/impor | Bagian dari unique laporan OPT | OPT, DPI, OptArea | Manual + K (sumber varietas resmi) |
| Populasi per hektar | `commodities.population_per_ha` | — | Internal; tidak ditemukan SOP di repo | Melekat pada komoditas | MasterData, possibly OPT | Ada + K (satuan/standar) |

Bukti skema: `database/migrations/2026_11_04_000001_create_sim_bpt_tables.php:28-33`; `database/migrations/2026_11_06_000000_integrate_opt_pesticide_master_data.php:13-21`; `database/migrations/2026_11_06_010000_add_commodity_details.php:11-17`.

Risiko: kode komoditas di-backfill sebagai 3 huruf + suffix, tetapi tidak ada unique di DB; duplikat aktual masih perlu diverifikasi (DQ-045).

### 3.2 OPT

| Jenis master | Tabel/atribut existing | Kode unik | Sumber | Relasi | Modul pengguna | Status |
|---|---|---|---|---|---|---|
| OPT target | `opt_targets`: `id, code, name, scientific_name, type, plant_parts, commodities, description, symptoms, notes, is_active` | `name` unique via validasi; `code` nullable, generator `OPT-###` | Internal CRUD/import; `OptTargetController.php:280-319` | FK laporan OPT/OptArea; pivot `komoditas_opt`, `opt_target_pesticide`, `pestisida_opt` | MasterData, OPT, DPI, OptArea, pestisida | Ada + K (format kode) |
| Tipe OPT | `OptTarget::TYPES = Hama, Penyakit, Gulma, Lainnya` | — | Statik: `app/Models/OptTarget.php:12`; normalisasi alias impor `OptTargetController.php:321-349` | `opt_targets.type` | MasterData, import/ekspor | Statik + K (taksonomi resmi) |
| Relasi komoditas–OPT (aktif) | `komoditas_opt`: `id, commodity_id, opt_target_id, timestamps` | unique `(commodity_id, opt_target_id)` | Internal; backfill dari teks | FK cascade ke komoditas & OPT | Validasi laporan OPT, MasterData, referensi | Ada |
| Relasi komoditas–OPT (ringkasan) | `opt_targets.commodities` (teks) | — | Disinkronkan dari pivot saat CRUD | Denormalisasi | Tampilan legacy/ekspor | Berulang (koeksistensi) |
| Severity/intensitas | OPT: `light/medium/heavy/puso`; DPI kekeringan: `ringan/sedang/berat/puso`; banjir/kebakaran: `terkena/puso/surut` | — | Statik: `OptReportController.php:40`; `DpiReportController.php:35-37,167-176`; `OptAreaRecord.php:83-118` | Field laporan | OPT, DPI, OptArea | Statik + K (definisi agronomi) |

Bukti skema: `database/migrations/2026_11_04_000001_create_sim_bpt_tables.php:54-65,67-71`; `database/migrations/2026_11_06_000000_integrate_opt_pesticide_master_data.php:23-29,69-77`.

Risiko: `komoditas_opt` hanya menerima insert pada sinkronisasi pestisida (`Pesticide.php:227-238`), sehingga relasi bisa stale (DQ-046).

### 3.3 Wilayah

| Jenis master | Tabel/atribut existing | Kode unik | Sumber | Relasi | Modul pengguna | Status |
|---|---|---|---|---|---|---|
| Hierarki wilayah | `regions`: `id, parent_id, level, code, name, is_active` | unique `code`; unique `(parent_id, level, name)` | Internal CRUD + `RegionSeeder.php:12-53` (Kalimantan Selatan) | Self FK `parent_id` restrict; FK dari laporan, user, opt area | Semua modul | Ada + K (format kode resmi) |
| Level wilayah | `Region::LEVELS` (provinsi/kabupaten/kecamatan/desa) | — | Statik: `app/Models/Region.php:19-39`; validasi `RegionController.php:263` | `regions.level` | MasterData, form wilayah | Statik |
| `kode_kabupaten` Opt Area | `opt_area_records.kode_kabupaten` (teks, nullable) | — | Manual/impor; fallback `regions.code` | Tidak ada FK langsung | OptArea, impor | Manual + K (format/sumber) |

Bukti skema: `database/migrations/2026_11_10_000000_create_regions_table.php:11-22`; `app/Models/Region.php:19-80`; `app/Support/OptAreaImporter.php:170,513-514`.

Risiko: import Opt Area dapat membuat/mengaktifkan `Region` saat disimpan (`OptAreaImporter.php:785-946`), sehingga master berubah tanpa audit tersendiri (DQ-036).

### 3.4 Pengendalian

| Jenis master | Tabel/atribut existing | Kode unik | Sumber | Relasi | Modul pengguna | Status |
|---|---|---|---|---|---|---|
| Golongan pestisida | `pesticide_categories`: `code, name, description, is_active` | unique `code` | Internal CRUD | `pesticides.category_id` restrict | MasterData, pestisida, stok | Ada |
| Pestisida | `pesticides`: `id, code, inventory_type, trade_name, active_ingredient, concentration, category_id, type, formulation, manufacturer, registration_number, registration_holder, origin_country, registration_date, registration_expiry_date, registration_status, unit, min_stock, description, reference_source, photo_path, is_active` | unique `code` | Internal CRUD/impor | FK kategori; pivot ke OPT/komoditas/bahan aktif; stok & transaksi | MasterData, Brigade, stok, pelaporan | Ada + Manual (banyak field teks) |
| Tipe inventaris | `Pesticide::INVENTORY_TYPES = pestisida, aph, bahan_lain` | — | Statik: `app/Models/Pesticide.php:16-20`; `PesticideController.php:294` | `pesticides.inventory_type` | MasterData, stok | Statik |
| Status registrasi | `Pesticide::REGISTRATION_STATUSES = aktif, kedaluwarsa, dicabut, belum_diverifikasi` | — | Statik: `app/Models/Pesticide.php:22-27`; `PesticideController.php:311` | `pesticides.registration_status` | MasterData | Statik + K (sumber resmi pendaftaran) |
| Satuan produk | `Pesticide::UNITS = Liter, Kg, Gram, Mililiter, Sak, Botol, Pcs`; DB `unit` default `Liter` | — | Statik + teks bebas; validasi `required\|string\|max:30` | `pesticides.unit`; dipakai permohonan/stok | MasterData, Brigade | Statik + Manual + K (DQ-032) |
| Bahan aktif (master baru) | `active_ingredients`: `id, name, common_name, chemical_group, mechanism, description, is_active` | unique `name` | Internal CRUD; backfill dari `pesticide_active_ingredients` | pivot `pestisida_bahan_aktif` | MasterData, pestisida | Ada + K (sumber kimia resmi) |
| Pivot bahan aktif baru | `pestisida_bahan_aktif`: `concentration, concentration_unit` | unique `(pesticide_id, active_ingredient_id)` | Internal | FK pesticide cascade, active ingredient restrict | MasterData | Ada + Manual |
| Bahan aktif lama | `pesticide_active_ingredients`: `name, concentration, position` | — | Backfill legacy | FK pesticide cascade | Sinkronisasi lama | Berulang (koeksistensi) |
| Teks bahan aktif pada pestisida | `pesticides.active_ingredient, concentration` | — | Manual/impor | Tidak ada FK | MasterData, ekspor | Manual + Berulang |
| Rekomendasi pestisida | `pestisida_opt`: `pesticide_id, opt_target_id, commodity_id, dose, dose_unit, application_method, usage_notes, reference_source, verification_status, verified_at, verified_by` | unique `(pesticide_id, commodity_id, opt_target_id)` | Internal + verifikasi | FK ke tiga master; `verified_by` null | MasterData, referensi, OPT | Ada + Manual |
| Relasi OPT–pestisida umum | `opt_target_pesticide`: `pesticide_id, opt_target_id` | PK gabungan | Internal/sinkronisasi | FK cascade | Model relasi lama | Berulang (koeksistensi) |
| Dosis & metode aplikasi | `pestisida_opt.dose, dose_unit, application_method`; UI opsi `g/l, ml/l, g/ha, ml/ha, kg/ha, l/ha, %` | — | Statik UI + teks bebas DB | Melekat pada rekomendasi | MasterData, referensi | Statik + Manual + K |
| Batch pestisida | `pesticide_batches`: `(pesticide_id, batch_number)` unique, expiry, `storage_location`, notifikasi | unique pasangan | Internal | FK pesticide; dipakai pengadaan, stok, distribusi | Brigade, stok | Ada + Manual (lokasi) |
| Lokasi penyimpanan | `storage_location` pada `pesticide_batches`, `procurement_details`, `procurement_receipt_details` | — | Manual/teks bebas | Tidak ada FK ke master gudang | Brigade, stok | Manual + K |
| Status pengadaan | 8 nilai: `draft, proposed, approved, ordered, pending_verification, partially_received, received, cancelled` | — | Statik: `ProcurementController.php:370-385`; `Brigade/Procurements/Index.tsx:241-257` | `procurements.status` | Brigade, pengadaan | Statik |
| Status/ prioritas permohonan | 10 status `PesticideRequest`; 7 status `StockRequest`; prioritas rendah/sedang/tinggi | — | Statik model/UI | `pesticide_requests.status`, `stock_requests.status/priority` | Brigade | Statik |
| Status distribusi & BAST | `distributions.status` default `issued`; `bast_documents.status` default `menunggu_upload`; status upload/history | — | Statik model | FK request/distribution | Brigade, BAST | Statik |
| Jenis transaksi stok | `in, out, adjustment, reversal`; `direction in/out`; `reference_type/id` polimorfik | — | Statik `StockService`; `StockTransaction::TYPES` | `stock_transactions`, `stock_transaction_details` | Stok | Statik (bukan FK DB) |
| Aset Brigade | `brigade_assets`: `inventory_code` unique, `asset_type`, `condition`, `usage`, `location`, FK region | `inventory_code` unique | Internal + teks | FK region; relasi ke loan/event/unit | Brigade, aset | Ada + Manual |
| Unit aset | `brigade_asset_units`: `unit_code` unique, status | `unit_code` unique | Internal; generator `inventory_code-U0001` | FK dari loan/event | Brigade, aset | Ada |
| Kondisi/penggunaan aset | kondisi 5; penggunaan 3; `tracks_units 0/1` | — | Statik: `BrigadeAsset.php:11-23`; `Brigade/Assets/Index.tsx:533-561` | `brigade_assets.condition/usage` | Brigade, aset | Statik |
| Dokumentasi aktivitas | `activity_documentations`: `category in:opt,dpi,opt-dpi`, `activity_type`, `method` | — | Statik controller: `ActivityDocumentationController.php:28-43` | FK user/region/distribution/report | Brigade, pelaporan | Statik + Manual (DQ-012) |

Bukti skema: `database/migrations/2026_11_04_000001_create_sim_bpt_tables.php:19-52,67-71`; `database/migrations/2026_11_05_000000_add_active_ingredients_and_commodity_targets.php:12-30`; `database/migrations/2026_11_06_000000_integrate_opt_pesticide_master_data.php:31-98`.

Bukti tambahan (Brigade): `database/migrations/2026_11_04_000001_create_sim_bpt_tables.php:73-261`; `database/migrations/2026_11_14_000010_add_stock_locations_and_reconcile_ledger.php:12-105`; `database/migrations/2026_11_14_000011_create_procurement_plans_and_receipts.php:21-45`; `database/migrations/2026_11_14_000015_create_brigade_asset_tables.php:11-73`; `database/migrations/2026_11_16_000004_add_asset_schedule_and_unit_tracking.php:11-38`; `database/migrations/2026_11_14_000003_create_activity_documentations_table.php:11-35`.

Risiko utama: tiga representasi bahan aktif dan dua representasi relasi OPT–pestisida; sumber kebenaran belum ditetapkan (DQ-008, DQ-045, DQ-046). **Jangan menghapus** master lama sebelum migrasi dan arbitrasi disetujui.

### 3.5 Laboratorium

| Jenis master | Tabel/atribut existing | Kode unik | Sumber | Relasi | Modul pengguna | Status |
|---|---|---|---|---|---|---|
| Metode uji | `iso_test_methods`: `code` unique, `is_active` | `code` unique | Internal; sebagian diimpor/di-input manual | Dipakai parameter dan rekaman uji | Lab, ISO, LHU | Ada + K (sumber metode resmi) |
| Reagen | `iso_reagents`: `code` unique, `is_active` | `code` unique | Internal | Dipakai parameter/rekaman | Lab, ISO | Ada |
| Parameter uji | `iso_test_parameters`: `code, unit, method, instruction_number, work_form, work_form_path, default_analyst_personnel_id, is_active` | `code` unique | Internal | FK default analyst ke `iso_personnel` nullOnDelete; pivot `iso_test_request_parameter` | Lab, ISO, rekaman uji | Ada + K (sumber parameter) |
| Satuan hasil uji | `iso_test_parameters.unit`; nilai rekaman uji | — | Manual/parameter | Melekat pada parameter | Lab, LHU | Manual + K |
| Status permohonan/rekaman/QC | `IsoTestRequest::STATUSES`, `IsoTestRecord::STATUSES`, QC status, NCR status | — | Statik model/controller | Transisi workflow | Lab, ISO | Statik |
| Penomoran `request_number`, `sample_code`, `lhu_number` | unique index ada | Unique index | Generator `DocumentNumber.php:14-32` id terbesar + suffix | Transaksi Lab/ISO | Lab, ISO | Ada + P (konkurensi DQ-023) |
| Kriteria QC (`z_score`, `conformity_status`) | input pengguna | — | Manual; tidak dihitung ulang | `iso_quality_control_records` | Lab | Manual + K (DQ-027) |
| Sampel uji | `iso_samples`: `sample_code` unique; FK request/commodity/region; `sample_type`, `sample_condition` teks | `sample_code` unique | Internal + generator `SMP/Y/ROMAN/0001` | FK ke permohonan, komoditas, wilayah | Lab, ISO | Ada + Manual |
| Permohonan uji | `iso_test_requests`: `request_number`, `lhu_number` unique; 17 status; `test_method`/`test_parameters` teks | `request_number`, `lhu_number` unique | Internal | FK personel/user; bukan FK ke master metode/parameter | Lab, ISO | Ada + Berulang + K |
| Rekam uji | `iso_test_records`: unique `(sample, method)`; status 5 nilai | — | Internal | FK sample/metode/personel; relasi reagen & alat kuat | Lab | Ada |
| Hasil uji | `iso_test_record_results`: `parameter_name`, `result_value`, `unit` | — | Manual | FK rekam uji; `parameter_name` bukan FK ke `iso_test_parameters` | Lab, LHU | Manual + Berulang + K |
| Rencana & rekaman QC | `iso_quality_control_plans` (scope, frequency, acceptance criteria), `iso_quality_control_records` | — | Statik + teks | FK metode/rekam/analis; `parameter_name` bukan FK | Lab, mutu | Statik + Manual + K |
| Arsip rekam | `iso_record_archives`: 6 `record_type`, `sha256`, `version` | — | Internal | FK permohonan/rekam | Lab, ISO | Ada |
| Amandemen LHU | `iso_lhu_amendments`: unique `(request, amendment_number)` | unique pasangan | Internal | FK permohonan | Lab, ISO | Ada |

Bukti skema: `database/migrations/2026_11_14_000005_create_iso_test_record_tables.php:11-29`; `database/migrations/2026_11_22_000002_create_iso_test_parameters_table.php:11-36`; `app/Models/IsoTestRequest.php:16-68`; `app/Models/IsoTestRecord.php:30-46`; `app/Support/DocumentNumber.php:14-32`.

Bukti tambahan (Lab): `database/migrations/2026_11_12_000003_create_iso_test_requests_tables.php:11-69`; `database/migrations/2026_11_14_000004_create_iso_samples_table.php:14-28`; `database/migrations/2026_11_14_000005_create_iso_test_record_tables.php:31-100`; `database/migrations/2026_11_14_000007_create_iso_quality_control_tables.php:11-65`; `database/migrations/2026_11_22_000001_create_iso_record_archives_table.php:12-45`; `database/migrations/2026_11_22_000003_extend_iso_test_request_workflow.php:11-50`.

Perlu konfirmasi: dasar target 15 hari LHU, satuan hasil uji, z-score QC, dan sumber metode/parameter menurut SOP laboratorium. Rujukan ISO/IEC 17025:2017 harus mengacu dokumen resmi; repo tidak memuat salinan resmi yang dapat dijadikan sumber tabel.

### 3.6 Kelembagaan

| Jenis master | Tabel/atribut existing | Kode unik | Sumber | Relasi | Modul pengguna | Status |
|---|---|---|---|---|---|---|
| Personel ISO | `iso_personnel`: `user_id, employee_number, position, is_active` (+ training/competency) | `employee_number` unique nullable | Internal CRUD; sebagian terkait user | `user_id` nullOnDelete; child cascade; default analyst parameter; equipment responsible | ISO, Lab | Ada + K (NIP duplikat DQ-003) |
| Posisi ISO | `IsoPersonnel::POSITIONS` | — | Statik: `app/Models/IsoPersonnel.php:30-47`; migrasi posisi `2026_11_12_000004_update_iso_personnel_positions.php:10-13` | `iso_personnel.position`; middleware `iso.position` | ISO, Lab | Statik + K (definisi jabatan) |
| Peralatan | `iso_equipment`: `code, status, next_calibration_on, responsible_personnel_id` | `code` unique | Internal | FK personel nullOnDelete; histories cascade | ISO, Lab | Ada + K (kriteria layak) |
| Riwayat peralatan | `iso_equipment_histories`: `type, performed_on, performed_by_personnel_id, performed_by_name, result, next_due_on` | — | Internal; tabel histori sudah ada | FK equipment cascade | ISO | Ada |
| Kompetensi & pelatihan | tabel child `iso_personnel` | — | Internal | FK personel cascade | ISO | Ada |
| Status peralatan/kondisi | `IsoEquipment::STATUSES/CONDITIONS/HISTORY_TYPES` | — | Statik: `app/Models/IsoEquipment.php:14-33` | `iso_equipment.status` | ISO | Statik + K (kriteria “layak”) |
| Penilaian peralatan | `iso_equipment_assessments`: type `kalibrasi/pengecekan_antara`, evaluation `layak/tidak_layak`, `acceptance_criteria` teks | — | Statik + manual: `IsoEquipmentAssessmentController.php:81-91` | FK alat/user | ISO, Lab | Statik + Manual + K |
| Program audit internal | `iso_internal_audit_programs`: unique `(name, year)`, `number` unique; tipe/scope/frequency/method | unique pasangan & number | Statik + internal | FK ke audit | ISO, audit mutu | Ada + Statik + K |
| Audit internal | `iso_internal_audits`: `audit_code`, `report_number` unique; 4 status; checklist & findings | unique kode | Internal + statik | FK program/personel | ISO, audit mutu | Ada + Statik |
| Checklist audit | `iso_internal_audit_checklist_items`: kind `group/clause/item`, 5 status, hasil `sesuai/tidak_sesuai/tidak_berlaku` | — | Statik model | FK audit/parent | ISO, audit mutu | Statik |
| Temuan & NCR | `iso_internal_audit_findings` (mayor/minor/observasi), `iso_nonconformities` (`number` unik, kategori 1/2/observasi) | `number` unique | Statik + internal | FK audit/checklist; NCR unique finding | ISO, NCR | Statik + Manual + K |
| Surat tugas audit | `iso_audit_assignment_letters`: `letter_number` unique, unique audit; item berisi `employee_number/position/team` teks | `letter_number` unique | Internal + generator `ST-AUD-%d-%04d` | FK audit/personel | ISO, audit | Ada + Berulang |
| Notifikasi & SLA ISO | ambang 30 hari kalibrasi, 7 hari pengingat NCR/audit | — | Statik controller/command | — | ISO, Lab | Statik + K |

Bukti skema: `database/migrations/2026_11_12_000001_create_iso_personnel_tables.php:11-25`; `database/migrations/2026_11_12_000002_create_iso_equipment_tables.php:11-43`; `app/Http/Middleware/EnsureIsoPersonnelPosition.php:16-35`.

Bukti tambahan (ISO): `database/migrations/2026_11_14_000006_create_iso_equipment_assessments_table.php:11-38`; `database/migrations/2026_11_14_000008_create_iso_internal_audits_and_nonconformities.php:11-114`; `database/migrations/2026_11_23_000100_expand_iso_internal_audit_workflow.php:11-105`; `database/migrations/2026_11_23_000200_add_number_and_scope_to_iso_audit_programs.php:11-14`.

Perlu konfirmasi: kriteria “layak” peralatan, batas jabatan untuk verifikasi/approval LHU, dan independensi personel (DQ-006).

### 3.7 Administrasi

| Jenis master | Tabel/atribut existing | Kode unik | Sumber | Relasi | Modul pengguna | Status |
|---|---|---|---|---|---|---|
| User | `users`: `email` unique, `role`, `nip`, `phone`, `kabupaten`, `kecamatan`, `desa`, `kelompok_tani`, `is_active`, `must_change_password`, `access_modules`, `can_verify_reports` | `email` unique; `nip` **tidak unik** | Internal user management | FK dari laporan, audit, personel | Semua modul | Ada + K (NIP duplikat) |
| Role | `roles`: `name, slug unique` | `slug` unique | Skema ada; penggunaan runtime tidak ditemukan | Tidak ada FK/model aktif yang terdeteksi | — | K |
| Modul akses | `User::ACCESS_MODULES = iso, brigade, reporting, master_data`; default petugas `['brigade','reporting']` | — | Statik: `app/Models/User.php:53-83`; validasi `UserController.php:68-71,115-126` | `users.access_modules` JSON | User management, middleware | Statik + K (makna `master_data`) |
| Izin verifikasi | `can_verify_reports` | — | Statik + validasi: `UserController.php:193-203` | `users.can_verify_reports` | OPT/DPI, user management | Statik + K (0/11 akun) |
| Status verifikasi laporan | `belum_diverifikasi, terverifikasi` (OPT/DPI); `PestisidaOpt` juga `ditolak` | — | Statik model + kolom DB | Laporan, rekomendasi | OPT, DPI, Lab/ISO | Statik + Ada |
| Status transaksi | `PesticideRequest::STATUSES`, `BastDocument::STATUSES`, `StockRequest::STATUSES`, `StockTransaction::TYPES` | — | Statik model | Brigade, stok, BAST | Brigade | Statik |
| Audit log | `audit_logs`: `user_id, action, model_type, model_id, description, old_values, new_values, ip_address` | — | `AuditLogger.php:12-26` | Semua modul | Audit, administrator | Ada + K (actor/hash) |

Bukti: `database/migrations/0001_01_01_000000_create_users_table.php:14-21`; `database/migrations/2026_11_04_000000_add_sim_bpt_fields_to_users_table.php:11-21`; `database/migrations/2026_11_12_000005_add_access_modules_to_users_table.php:13-20`; `database/migrations/2026_11_14_000002_add_report_verifier_permission.php:11-13`.

Risiko: NIP identik pada 6 akun (DQ-003), 72/72 audit log dari `user_id=1` (DQ-007), dan 0/11 verifikator (DQ-001). Master Kelembagaan tidak boleh memakai NIP sebagai kunci unik sebelum hal ini diselesaikan.

### 3.8 Sistem

| Jenis master | Tabel/atribut existing | Kode unik | Sumber | Relasi | Modul pengguna | Status |
|---|---|---|---|---|---|---|
| Tipe/status dokumen internal | `IsoDocument::TYPES/STATUSES`; `iso_documents`: `document_type, code, clause, revision, effective_date, status` | `code` tidak ditegaskan unik di migrasi | Statik + internal | `uploaded_by` nullOnDelete | ISO, dokumentasi | Ada + Statik + K |
| Klasifikasi dokumen eksternal | `IsoExternalDocument::CLASSIFICATIONS/ACQUISITIONS/STATUSES`; `classification, document_number, publisher, status` | — | Statik + internal | `uploaded_by` nullOnDelete | ISO | Statik + K |
| Arsip rekaman | `IsoRecordArchive::TYPES`; `iso_record_archives`: `record_type, file_path, sha256, version` | — | Statik + internal | FK request/record | Lab, ISO | Ada + K |
| Format penomoran | `DocumentNumber.php:14-32` (`PU`, `SMP`, `LHU`) | unique index di tabel transaksi | Generator id terbesar + suffix | Transaksi Lab/ISO | Lab, ISO | Ada + P (DQ-023) |
| Opsi UI statis | `resources/js/pages/**` dan komponen shared | — | Statik frontend | Tidak ada tabel | Semua modul | Statik |
| Kontrak impor/ekspor | Header `OptAreaRecord::...`, `OptAreaImporter.php:49-80,1012-1031`, `OptReportController.php:42-70`, `DpiReportController.php:45-56` | — | Statik kode | File impor/ekspor | OPT, DPI, OptArea | Statik + K (versi kontrak) |
| Periode & bulan | `I/II`, daftar bulan | — | Statik: controller/model | Laporan, rekap, filter | OPT, DPI, OptArea, dashboard | Statik + K (hubungan month↔period) |
| Referensi API/route | `resources/js/api/**`, `resources/js/actions/**`, `resources/js/config/route-map.ts` | — | Wayfinder + Inertia | Navigasi, endpoint | Semua modul | Ada + K (penggunaan aktif) |
| Generator nomor dokumen | `DocumentNumber::make()` `PREFIX/YEAR/ROMAN/0001`; lokal: `IA-%d-%04d`, `NC-%d-%04d`, `ST-AUD-%d-%04d`, `OPEN-%08d`, `inventory_code-U0001`, `SMP/Y/ROMAN/0001` | Unique index di tabel transaksi | Internal; `$dateColumn` tidak dipakai | PGD, TRM, BM, BK, DST, BAST, PRM, PSB, PU, SMP, LHU, IA, NC, ST-AUD, OPEN | Brigade, Lab, ISO, aset | Ada + K (format/lock) |
| Ambang notifikasi | 30 hari kalibrasi, 90 hari kedaluwarsa, 7 hari stok/Brigade/ISO, 14 hari pemeliharaan aset | — | Statik controller/command | — | Brigade, Lab, ISO, dashboard | Statik + K |

Bukti: `database/migrations/2026_11_11_000001_create_iso_documents_table.php:11-35`; `database/migrations/2026_11_11_000002_create_iso_external_documents_table.php:11-40`; `database/migrations/2026_11_22_000001_create_iso_record_archives_table.php:12-45`.

Risiko: perubahan kontrak impor/ekspor atau generator penomoran tanpa versi/lock dapat merusak data historis dan transaksi konkuren (DQ-023).

## 4. Daftar item tanpa sumber resmi/eksternal yang dapat ditunjuk

1. Format kode `commodities.code`, `opt_targets.code`, `kode_kabupaten`, `event_code`.
2. Daftar dan definisi kelompok komoditas, tipe OPT, hazard, severity, metode mitigasi.
3. Satuan luas, konversi antarsatuan, dan hubungan `month`↔`period`.
4. Dosis, konsentrasi, satuan aplikasi, dan status registrasi pestisida.
5. Metode uji, parameter, satuan hasil, kriteria QC/z-score, dasar target 15 hari LHU.
6. Posisi/jabatan ISO, kriteria peralatan layak, aturan independensi personel.
7. Sumber varietas, populasi per hektar, dan taksonomi OPT.
8. Format penomoran dan kontrak impor/ekspor.
9. Sumber resmi ISO/IEC 17025:2017 tidak tersedia sebagai dokumen di repo; rujukan eksternal harus ditunjukkan oleh pemilik proses sebelum dijadikan tabel master.
10. Format resmi seluruh nomor dokumen Brigade/Lab/ISO/aset serta apakah tahun mengikuti tanggal dokumen atau `now()`.
11. Kriteria layak alat, interval kalibrasi/pemeriksaan antara, dan interpretasi `z_score` QC.
12. Klasifikasi temuan/NCR (`mayor/minor/observasi` vs `kategori_1/kategori_2/observasi`) dan definisi audit internal vs penyedia eksternal.
13. Sumber resmi nomor pendaftaran, produsen, dan data pestisida lain; sumber kode wilayah; struktur jabatan ISO.
14. Satuan/lokasi penyimpanan, tenggat notifikasi 7/14/30/90 hari, dan metode serah terima `langsung/elektronik`.
15. Transisi status lengkap dan pelaku untuk pengadaan, permohonan, BAST, permohonan uji, rekam uji, NCR, dan audit.

## 5. Batasan katalog

- Tidak ada master baru yang diusulkan sebagai pengganti tabel existing tanpa alasan fungsi yang belum terpenuhi.
- Tabel lama yang masih dipakai tidak dihapus; perubahan apa pun memerlukan migrasi arbitrasi yang disetujui.
- Item berstatus **K** harus tetap berupa konstanta/field existing sampai sumber resmi dan keputusan pemilik tersedia.
- Katalog ini akan diselaraskan dengan hasil audit Brigade/Laboratorium/ISO yang masih berjalan sebelum tahap persetujuan.
