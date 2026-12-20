# Audit Kualitas Data Tahap 9.8

Tanggal: 24 November 2026  
Status: **Audit read-only. Tidak ada perubahan source, schema, konfigurasi, atau data produksi.**  
Lingkup: seluruh modul POPT Workspace (OPT/DPI, Brigade/layanan, Laboratorium, ISO/IEC 17025:2017, Dokumentasi/Gallery, Dashboard/pelaporan, master data, identitas/akses, audit trail, file/upload).

Dokumen ini adalah ringkasan kualitas data. Detail integritas ada di `DATA_INTEGRITY_REPORT.md`, relasi skema di `DATABASE_RELATIONSHIP_AUDIT.md`, matriks field di `DATA_VALIDATION_MATRIX.md`, daftar temuan di `DATA_ISSUE_REGISTER.md`, dan urutan perbaikan di `DATA_QUALITY_IMPROVEMENT_PLAN.md`.

---

## 1. Metode dan batas bukti

| Aspek | Keterangan |
| --- | --- |
| Database | Salinan snapshot read-only `C:\Users\bptph_3f2bly8\AppData\Local\Temp\sim-bpt-96-db-snapshot.sqlite` → `sim-bpt-98-audit.sqlite`. `PRAGMA query_only = ON`. Database produksi `database\database.sqlite` tidak ditulis. |
| Snapshot | 84 tabel termasuk `migrations`; 46/46 migrasi `Ran`; `PRAGMA foreign_key_check` → 0 pelanggaran; 45 dari 83 tabel non-migrasi kosong. |
| Kode | Controller, Request/Model, migrasi, route, dan test dibaca langsung. Baris yang dikutip adalah baris aktual pada 24 November 2026. |
| Runtime | Tidak ada endpoint yang dijalankan dengan data produksi. Test yang disebut sebagai bukti adalah baseline aman `php artisan test --compact` (`APP_ENV=testing`, `DB_DATABASE=:memory:`): 208 test, 206 lolos, 2 skipped, 2149 assertion. |
| Klasifikasi | **Critical** = data salah/hilang/ tidak dapat dibuktikan pemiliknya; **High** = kontrol penting lemah atau tidak terbukti; **Medium** = konsistensi/cakupan data; **Low** = kerapian/metadata. |
| Status bukti | **Terbukti** = dari snapshot + kode + atau test; **Potensial** = mekanisme memungkinkan masalah tetapi belum ada data aktual; **Perlu konfirmasi** = dasar teknis/SOP belum tersedia, tidak boleh dianggap salah. |

Catatan penting: dokumen Tahap 9.7 menyebut foto kosong pada 2 laporan OPT dan 1 laporan DPI. Snapshot 9.8 mengonfirmasi hal itu dengan bentuk yang lebih spesifik: `photo_paths = []` (bukan `NULL`, tetapi array kosong tanpa path). Tidak ada pernyataan dalam audit ini bahwa file foto hilang dari storage; yang terbukti adalah **tidak ada path foto yang tersimpan**.

---

## 2. Ringkasan eksekutif

| Modul | Kualitas data | Integritas | Status |
| --- | --- | --- | --- |
| Pelaporan OPT/DPI | 2 laporan OPT + 1 DPI terverifikasi tanpa `verified_by`; `plant_age` NULL, koordinat NULL, `photo_paths=[]`; pembuatan laporan tidak diaudit | Verifikasi menulis `verified_by` di kode, tetapi data snapshot tidak memilikinya; tidak ada status tolak/revisi/batal | **Critical** |
| Brigade/layanan | Sebagian besar tabel operasional kosong pada snapshot; `StockRequests` tanpa test; penghapusan draft tidak diaudit; satuan permohonan bebas dari client; `reserved_quantity` tidak pernah ditulis | FK `SET NULL`/`CASCADE` dominan; tidak ada soft delete; cabang status tidak terbukti; batal tanpa lock | **High** |
| Laboratorium | 4 permohonan, 4 sampel, 4 rekaman uji; LHU #2 terbit tanpa approval, tanpa file LHU, tanpa bukti serah terima | Verifikator = approver = reviewer = personel #4 pada rekaman #1 | **Critical** |
| ISO/IEC 17025 | Dokumen mutu, NCR, arsip, amandemen, dan QC kosong di snapshot; dokumen eksternal memiliki `sha256` | Status `berlaku` langsung saat unggah; tidak ada penerima distribusi | **High** |
| Dokumentasi/Gallery | `activity_documentations` dan `activity_monitorings` kosong; create-only; `status` selalu `tercatat` | Ada `AuditLogger` saat create, tetapi tidak ada jalur koreksi | **High** |
| Dashboard/Reporting | Filter tidak divalidasi; `reports_year` memakai `created_at`; valuasi stok memakai ledger × harga; agregat stok memakai `leftJoin` langsung yang berpotensi double count | Agregasi dapat berbeda antarhalaman; dasar penilaian perlu konfirmasi | **High** |
| Master data | 3 pasang master lama/baru koeksistensi; `nip` tidak unik (kode ISO sudah unik); `commodities.code`/`opt_targets.code` tanpa unique; relasi `komoditas_opt` hanya insert | Tidak ada sumber kebenaran tunggal; relasi dapat stale | **High** |
| Identitas/akses | 6 akun NIP identik; 0 akun `can_verify_reports=1`; DPI memakai kriteria akses tidak seragam; admin bypass middleware; hapus profil cascade ke permohonan; unduh bukti ISO tanpa otorisasi per-record | Audit log hanya `user_id=1`; actor dan wewenang tidak konsisten | **Critical** |
| File/upload | 70 PDF 0-byte di `private/nonconformity-evidence`; 1 file public tidak direferensikan; SHA256 hanya pada upload ISO; file sensitif sebagian di disk `public` | Tidak ada checksum merata/cleanup otomatis; jangan hapus tanpa konfirmasi | **High** |
| Prototipe UI | `/pelaporan-dpi` dan `/serangan-opt` masih ter-routing, tetapi sudah ada label eksplisit “belum disimpan” dan rekap nyata di `OptReportRecap`/`DpiReportRecap` | Risiko utama kebingungan pengguna, bukan kehilangan data | **Low** |

**Kesimpulan:** aplikasi **belum production-ready**. P0/P1 Tahap 9.6, temuan Critical/High Tahap 9.7, dan temuan Critical/High Tahap 9.8 harus diselesaikan dan gate regresi stabil terlebih dahulu. Audit ini tidak memutuskan perbaikan atau mengubah business logic.

---

## 3. Temuan berdasarkan dimensi kualitas

### 3.1 Akurasi dan konsistensi nilai — DQ-001 (Critical)

**Lokasi**
- Snapshot: `opt_attack_reports` id 1–2; `dpi_reports` id 1; `users.can_verify_reports`.
- Kode: `app\Http\Controllers\ReportVerificationController.php:53-65`.

**Deskripsi**
Ketiga laporan berstatus `terverifikasi` dan memiliki `validated_at`, tetapi `verified_by = NULL`. Padahal jalur verifikasi di kode secara eksplisit menulis `verified_by => $request->user()->id` dan mencatat `report.verified`. Seluruh 11 akun memiliki `can_verify_reports = 0`, sehingga tidak ada akun yang memenuhi syarat memverifikasi menurut konfigurasi saat ini.

**Dampak**
Status “terverifikasi” tidak dapat dibuktikan pelakunya. Angka yang dipakai untuk pengambilan keputusan tidak memiliki penanggung jawab verifikasi yang dapat diaudit.

**Bukti**

| Tabel | ID | Status | `verified_by` | `validated_at` |
| --- | ---: | --- | --- | --- |
| `opt_attack_reports` | 1 | terverifikasi | NULL | 2026-11-13 03:25:24 |
| `opt_attack_reports` | 2 | terverifikasi | NULL | 2026-11-13 03:26:44 |
| `dpi_reports` | 1 | terverifikasi | NULL | 2026-11-13 06:09:57 |

`SELECT role, is_active, SUM(can_verify_reports) FROM users GROUP BY ...` → 0 verifier untuk admin (1 akun) maupun petugas (10 akun).

**Rekomendasi**
Konfirmasi asal data (seed/legacy/impor) sebelum koreksi. Jangan mengisi `verified_by` otomatis. Setelah pemilik proses menyetujui, tentukan prosedur koreksi yang diaudit dan validasi kelengkapan identitas verifikator pada transisi status.

### 3.2 Kelengkapan field laporan — DQ-005 (High)

**Lokasi**
- Snapshot: `opt_attack_reports` id 1–2, `dpi_reports` id 1.
- Kode: `app\Http\Controllers\OptReportController.php:498-527` (simpan manual), `:525-527` (`coordinates`/`photos` opsional), `:538-610` (rekonsiliasi saat simpan), `app\Http\Controllers\ReportVerificationController.php:33-65` (verifikasi hanya status/urutan).

**Deskripsi**
Data terverifikasi memiliki `plant_age = NULL`, `coordinates = NULL`, dan `photo_paths = []`. Validasi penyimpanan membolehkan field tersebut kosong; proses verifikasi tidak memeriksa kelengkapan koordinat/foto/umur tanaman. Field wajib numerik luas dan satuan sudah divalidasi dengan benar (`planting_area` `gt:0`, `decimal:0,2`; `area_unit` `in:Ha,m²`).

**Dampak**
Laporan yang dinyatakan sah tidak memiliki bukti lokasi dan kondisi lapang. Koreksi menjadi sulit karena tidak ada jalur edit/revisi.

**Bukti ringkas**

| ID | `plant_age` | `coordinates` | `photo_paths` | Rekonsiliasi luas (`prior = sisa+terkendali+panen`; `current = sisa+tambah`) |
| --- | --- | --- | --- | --- |
| OPT-1 | NULL | NULL | `[]` | 0 = 0; 1 = 1 |
| OPT-2 | NULL | NULL | `[]` | 1 = 1; 0 = 0 |
| DPI-1 | NULL | NULL | `[]` | state JSON `terkena`/`puso` 0 |

Rekonsiliasi penjumlahan luas pada snapshot **konsisten** sesuai pola yang terlihat di kode. Temuan Tahap 9.7 tentang “selisih hitungan” tidak dapat direproduksi dari angka snapshot ini; dasar intensitas/akurasi agronomi **perlu konfirmasi** pemilik proses.

**Rekomendasi**
Tentukan daftar field minimum sebelum status `terverifikasi`. Jangan mengubah nilai historis hanya untuk mengisi format baru; gunakan koreksi yang dilog dan disetujui.

### 3.3 Identitas penanggung jawab — DQ-003 (Critical)

**Lokasi**
- Snapshot: `users` id 1, 5, 6, 7, 8, 9.
- Kode: validasi `nip` hanya `nullable|string|max:50`; skema hanya meng-unique-kan `email`.

**Deskripsi**
Enam akun aktif memakai NIP `199206042019031009`, termasuk Super Admin dan lima akun demo. Tidak ada constraint unik pada `nip`.

**Dampak**
Penandatangan, verifikator, dan penanggung jawab tidak dapat dibedakan. Audit trail yang hanya mencatat `user_id` menjadi kurang bermakna jika identitas NIP identik.

**Rekomendasi**
Putuskan apakah NIP wajib unik dan bagaimana akun demo ditangani. Gunakan prosedur data terkontrol; jangan hapus akun langsung.

### 3.4 Data tidak tersimpan — DQ-004 (Critical)

**Lokasi**
- `routes\web.php:166` (`/pelaporan-dpi`) dan `:665-666` (`/serangan-opt`).
- Halaman `resources\js\Pages\dpi-reporting\index` dan `SeranganOPT/Index`.

**Deskripsi**
Kedua halaman aktif dan terlihat operasional, tetapi tombol simpan hanya mengubah state notifikasi lokal. Tidak ada controller, tabel, atau test yang menyimpan data.

**Dampak**
Petugas dapat mengira laporan bencana/serangan sudah terkirim padahal hilang.

**Rekomendasi**
Putuskan status produk: hubungkan ke backend yang sudah ada atau tandakan sebagai demo dan keluarkan dari menu operasional. Jangan hapus file sebelum keputusan.

### 3.5 Laboratorium dan ISO — DQ-002 (Critical), DQ-006 (High), DQ-013 (High)

**Lokasi**
- Snapshot: `iso_test_requests` id 2; `iso_test_records` id 1; `iso_documents` (kosong).
- Kode: `app\Http\Controllers\IsoTestRequestController.php:1499` (`issueLhu()`), `routes\web.php:400`, `IsoDocumentController.php` (status unggah), `IsoRecordArchiveController.php`, tabel NCR/arsip/amandemen/QC.

**Deskripsi dan bukti**

| Temuan | Bukti aktual | Dampak |
| --- | --- | --- |
| DQ-002 | `PU/2026/XI/0001` status `diserahkan`, `lhu_number = LHU/2026/XI/0001`, `lhu_issued_on = 2026-11-21`, tetapi `lhu_approved_by_personnel_id`, `lhu_approved_at`, `lhu_file_path`, `handover_method`, `handover_receipt_path`, dan `completed_at` semuanya NULL. `issueLhu()` dapat mengubah status tanpa `approveLhu()`. | LHU beredar tanpa pengesahan dan tanpa berkas/bukti terima yang dapat diverifikasi. |
| DQ-006 | `iso_test_records` id 1: `analyst_personnel_id=5`, `verified_by_personnel_id=4`, `approved_by_personnel_id=4`; permohonan id 2 juga `reviewer_personnel_id=4`. Tidak ada aturan reviewer ≠ penerima, verifikator ≠ analis, atau approver ≠ verifikator. | Risiko konflik kepentingan dan jejak persetujuan yang tidak independen. |
| DQ-013 | `iso_documents.status` default `draft`; unggah dapat memilih `berlaku` langsung. Tidak ada tabel penerima/tanda terima distribusi. | Tidak ada bukti persetujuan dan penyebaran dokumen mutu. |

**Rekomendasi**
Tentukan jalur penerbitan LHU yang sah, aturan independensi, dan tahap persetujuan dokumen mutu sebelum mengubah transisi/status. Tidak boleh mengisi `lhu_approved_by_personnel_id` secara otomatis.

### 3.6 Audit trail — DQ-007 (High)

**Lokasi**
- Snapshot: `audit_logs` 72 baris, `MIN(created_at)=2026-11-12 03:15:46`, `MAX=2026-11-23 00:55:17`.
- Kode: `app\Support\AuditLogger.php`, `app\Http\Controllers\AuditController.php:12-35`, `routes\web.php:661` (dalam grup `role:admin`).

**Deskripsi**
100% log (`72/72`) memiliki `user_id = 1`. Beberapa aksi penting tidak tercatat di `audit_logs`: pembuatan laporan OPT/DPI (hanya `report.verified`) dan penghapusan `StockRequests`. Jejak terpisah juga ada di `bast_histories`, `brigade_asset_events`, dan ledger; tidak ada arsip proses terpadu OPT/Brigade.

**Dampak**
Tidak terbuktinya pelaksanaan audit trail multipengguna dan jejak mutasi kritis.

**Rekomendasi**
Verifikasi `AuditLogger` dengan minimal dua akun berbeda. Tentukan format jejak minimum lintas modul tanpa menyatukan paksa tabel yang sudah ada sebelum keputusan pemilik proses.

### 3.7 Master data dan relasi — DQ-008 (High)

**Lokasi**
- Snapshot: `komoditas_opt` (24), `opt_targets` (13), `pestisida_opt` (42), `opt_target_pesticide` (26), `pestisida_bahan_aktif` (13), `pesticides` (9), `active_ingredients` (13), `pesticide_active_ingredients` (13).
- Kode: `app\Http\Controllers\ActivityDocumentationController.php:492-559` memakai `opt_targets.commodityLinks()`, bukan `komoditas_opt`.

**Deskripsi**
Master lama dan baru koeksistensi. `pesticides.active_ingredient` masih menyimpan teks (mis. “Deltamethrin”) di samping tabel normalisasi. Tidak ada penanda sumber kebenaran. `PRAGMA foreign_key_check` tetap 0 pelanggaran, sehingga masalahnya adalah **ambiguitas sumber data**, bukan FK rusak.

**Dampak**
Rekomendasi pestisida/OPT dan daftar komoditas dapat berbeda antarhalaman/ekspor.

**Rekomendasi**
Tetapkan satu sumber kebenaran dan rencana arbitrasi. Jangan menghapus tabel lama sebelum migrasi disetujui.

### 3.8 Dashboard dan pelaporan — DQ-009 (High), DQ-010 (High)

**Lokasi**
- `app\Http\Controllers\ReportController.php:35-41,57-62,82-87,97-110,120-121,158,235,307`.
- `app\Http\Controllers\DashboardController.php:39-46,110-123,155-176`.
- `app\Http\Controllers\AuditController.php:12-27`.

**Deskripsi**
Filter `from`, `to`, `status`, dan lain-lain diambil dengan `$request->only()` lalu langsung dipakai di query; tidak ada validasi `date`. Makna `from/to` pada laporan stok adalah `expiry_date` (`:120-121`), sedangkan laporan lain memakai kolom transaksi/tanggal berbeda. `DashboardController::index()` menghitung `reports_year` dari `whereYear('created_at', $year)`, bukan dari `year` pada laporan. `stock_value` mengalikan saldo ledger dengan `pb.price` tanpa dasar penilaian yang didokumentasikan. `monthlyOutgoing` memakai `StockTransaction.total_quantity`, sementara `stockByCategory` menjumlahkan `stock_transaction_details.quantity`; keduanya bisa berbeda jika detail tidak lengkap.

**Dampak**
Filter yang salah dapat menghasilkan laporan kosong atau salah periode. Angka dashboard dapat tidak cocok dengan laporan detail. Dasar valuasi stok **perlu konfirmasi**.

**Rekomendasi**
Validasi filter dan satukan definisi periode/valuasi dengan pemilik proses. Jangan mengubah angka historis agar cocok dengan dashboard.

### 3.9 Akses, dokumentasi, dan cakupan operasional — DQ-011–DQ-014 (High)

| ID | Bukti | Dampak singkat |
| --- | --- | --- |
| DQ-011 | `DpiReportController.php:92,107` memakai `!isAdmin() && !canVerifyReports()`; `:366,467,484` memakai `!isAdmin()`. | Verifier dapat mengakses form/tahun tetapi tidak daftar/ekspor laporan petugas lain. |
| DQ-012 | `ActivityDocumentationController.php:268-380` hanya `store`; tidak ada `edit/update/destroy`; `status` default `tercatat`. Tabel `activity_documentations` dan `activity_monitorings` kosong. | Salah input tidak bisa dikoreksi petugas; belum ada bukti pemakaian operasional. |
| DQ-013 | Lihat 3.5. | Persetujuan dan distribusi dokumen mutu tidak terbukti. |
| DQ-014 | Cabang tolak/revisi permohonan, revisi BAST, batal pengadaan/distribusi, edit pasca-setujui, dan `StockRequests` tidak memiliki feature test; penghapusan `StockRequests` tidak diaudit. | Perubahan status pendukung belum terbukti aman. |

### 3.10 Konsistensi struktur dan metadata — DQ-015–DQ-022 (Medium/Low; lihat juga DQ-030)

| ID | Temuan | Status bukti |
| --- | --- | --- |
| DQ-015 | Tidak ada tabel dengan `deleted_at` (hasil `PRAGMA`: 0 tabel). FK: 91 `SET NULL`, 47 `CASCADE`, 47 `RESTRICT`, sisanya `NO ACTION`. Penghapusan induk dapat menghilangkan/mengosongkan histori; tidak semua delete diaudit. | Terbukti dari schema; dampak potensial saat delete terjadi. |
| DQ-016 | `nip` tidak memiliki `UNIQUE`; sebaliknya `request_number`, `sample_code`, dan `lhu_number` **memiliki** unique index. Generator kode ISO tetap tanpa lock/retry, sehingga konkurensi dapat membuat transaksi gagal meski duplikat tidak tersimpan. | Terbukti schema + potensial runtime. |
| DQ-017 | 45 dari 83 tabel non-migrasi kosong, termasuk Brigade, NCR, arsip, dokumen mutu, QC, dan amandemen LHU. | Terbukti snapshot; bukan bukti fitur tidak ada. |
| DQ-018 | `storage\app\private\nonconformity-evidence` berisi 70 PDF 0-byte sementara `iso_nonconformities` kosong; 1 file di `storage\app\public\commodities` tidak direferensikan DB. | Terbukti filesystem + snapshot. **Jangan hapus** tanpa konfirmasi pemilik. |
| DQ-019 | OPT bulan 11 memakai `period I`/`II`; permohonan `PU/2026/XI/0001` memiliki target 17 hari sejak penerimaan. Definisi periode dan aturan target **perlu konfirmasi**; tidak dinyatakan salah. | Perlu konfirmasi. |
| DQ-020 | Status hanya divalidasi aplikasi (`Rule::in`/konstanta model); tidak ada `CHECK` di SQLite. Impor langsung dapat memasukkan nilai di luar enum. | Terbukti schema; potensial. |
| DQ-021 | `AuditController.php:14-26` memakai filter tanpa validasi tanggal. | Terbukti kode. |
| DQ-022 | Data aktif memiliki metadata kosong: `iso_equipment.last_calibrated_on`/`condition`/`suitability_evaluated_at`, `iso_external_documents.document_number`/`publisher`/`review_due_date`, `iso_samples.sample_condition`. Kelengkapan minimum **perlu konfirmasi**. | Terbukti snapshot; kewajiban field perlu konfirmasi. |

### 3.11 Kontrol ISO tambahan hasil audit kode — DQ-023–DQ-030 (High/Medium/Low)

Temuan berikut berasal dari audit desain kode laboratorium/ISO. Tabel terkait sebagian kosong pada snapshot, sehingga statusnya adalah **kode terbukti, dampak runtime potensial/perlu konfirmasi** — bukan bukti bahwa data produksi sudah cacat.

| ID | Temuan | Status bukti |
| --- | --- | --- |
| DQ-023 | Generator `PU`/`SMP`/`LHU` memakai `id` terbesar + suffix tanpa `lockForUpdate`/retry; beberapa pemanggilan sebelum transaksi. Unique index tetap ada, sehingga duplikat tidak tersimpan tetapi transaksi konkuren dapat gagal. | Kode terbukti; potensial konkurensi. |
| DQ-024 | Amandemen kedua menghasilkan `LHU-X-A1-A2`; approval amandemen tidak diisi; versi arsip `max+1` tanpa lock/unique; arsip backfill `sha256` NULL dan `file_size=0`. | Kode terbukti; test hanya satu amandemen. |
| DQ-025 | `test_started_on`, `lhu_issued_on`, dan `handover_on` hanya divalidasi `date`; tidak ada perbandingan lintas tahap. Target 15 hari dapat diubah saat edit sampel. | Kode terbukti; aturan target **perlu konfirmasi**. |
| DQ-026 | Admin melewati middleware `iso.position`; writer personel dipaksa hanya untuk non-admin. `AuditLogger` memakai `Auth::user()` sementara event memakai `personnel_id` request, sehingga actor dapat berbeda. | Kode terbukti; kebijakan delegasi **perlu konfirmasi**. |
| DQ-027 | `z_score` dan `conformity_status` QC berasal dari input user, tidak dihitung ulang dari hasil/reference/acceptance criteria. | Kode terbukti; rumus QC **perlu konfirmasi**. |
| DQ-028 | Update draft ISO menghapus pivot parameter dan rekaman uji beserta turunannya via cascade tanpa log penghapusan per item. | Kode + FK terbukti. |
| DQ-029 | Statistik kalibrasi/pemeriksaan peralatan mengabaikan status alat; statistik dokumen eksternal hanya menghitung status `berlaku`. | Kode terbukti; definisi statistik **perlu konfirmasi**. |
| DQ-030 | Audit log tidak tamper-evident (tanpa hash/chain); `user_id`/`personnel_id` nullable `nullOnDelete`; sebagian snapshot tidak mencakup perubahan turunan. | Kode + schema; potensial. |

### 3.12 OPT area, Brigade, dan stok — DQ-031–DQ-040 (High/Medium/Low)

| ID | Temuan | Status bukti |
| --- | --- | --- |
| DQ-031 | `reserved_quantity` hanya dibaca oleh `StockLedger`/`StockService`, tidak pernah ditulis saat `preparing` atau dilepaskan saat issue. | Kode terbukti; dampak konkurensi perlu diuji. |
| DQ-032 | Satuan item permohonan Brigade diterima bebas dari client dan terbawa ke distribusi/BAST/transaksi; quantity tanpa `decimal`/`max` padahal kolom `decimal(14,2)`. | Kode + skema terbukti. |
| DQ-033 | Import OPT tidak memakai batas `max` seperti form create; empty control area diubah menjadi `0`. | Kode terbukti; dampak DB perlu konfirmasi SQL mode. |
| DQ-034 | UI OPT area menyatakan field kosong disimpan `0`, backend menyimpan `null`; `totals()` membaca null sebagai 0. | Kode frontend/backend terbukti. |
| DQ-035 | OPT area tidak memiliki rekonsiliasi LSS→LTS→LP→LKS seperti OPT serangan/DPI. | Terbukti absennya aturan; perlu konfirmasi desain. |
| DQ-036 | Import OPT area membuat/mengaktifkan `Region`, `Commodity`, dan `OptTarget` tanpa audit master tersendiri. | Kode + test terbukti; kebijakan master perlu konfirmasi. |
| DQ-037 | Kartu `low_stock` dashboard dan daftar alert memakai kriteria berbeda (saldo >0 vs 0, filter `is_active`). | Kode terbukti. |
| DQ-038 | `cancel()` permohonan/pengadaan tanpa lock/transaksi; update permohonan hard-delete child tanpa old child di audit; log approve ditulis setelah transaksi. | Kode terbukti; dampak konkurensi perlu diuji. |
| DQ-039 | `usageByCategory` memakai transaksi keluar aktual, `usageByOpt` memakai `quantity_approved` dengan label “Jumlah Disetujui”. | Perlu konfirmasi definisi metrik. |
| DQ-040 | Rekomendasi stok menyebut `unmet`, tetapi menjumlahkan permohonan `approved|preparing` dan transaksi batch expired. | Perlu konfirmasi rumus/terminologi. |

### 3.13 Akses, hapus akun, file, dan skema — DQ-041–DQ-049 (High/Medium)

| ID | Temuan | Status bukti |
| --- | --- | --- |
| DQ-041 | Middleware `EnsureModuleAccess`/`EnsureIsoPersonnelPosition` langsung mengizinkan admin; petugas baru otomatis mendapat modul `brigade` + `reporting`. | Kode terbukti; kebijakan wewenang perlu konfirmasi. |
| DQ-042 | Hapus profil sendiri tanpa guard relasi/audit; FK `pesticide_requests.user_id` `cascadeOnDelete` ikut menghapus riwayat, berbeda dengan `UserController::destroy()`. | Kode + skema terbukti. |
| DQ-043 | Download bukti audit/checklist/ketidaksesuaian ISO hanya mengecek file, tanpa otorisasi per-record. | Kode terbukti. |
| DQ-044 | SHA256 hanya pada upload ISO; BAST, permohonan, OPT/DPI, dokumentasi tanpa checksum; sebagian file sensitif di disk `public`; update path tanpa hapus file lama. | Kode terbukti. |
| DQ-045 | `commodities.code`/`opt_targets.code` nullable tanpa unique; dua representasi bahan aktif tetap disinkronkan. | Skema terbukti; duplikat aktual perlu konfirmasi. |
| DQ-046 | `syncOptRelations()` hanya insert, tidak menghapus pasangan `komoditas_opt` lama. | Kode terbukti. |
| DQ-047 | Migrasi rekonsiliasi ledger melempar `RuntimeException` pada saldo negatif/mutasi tak terpetakan. | Kode terbukti; kondisi data perlu konfirmasi. |
| DQ-048 | Unique `(request, sample, parameter)` mencakup `iso_sample_id` nullable; duplikat pada baris tanpa sampel mungkin tidak dicegah. | Skema terbukti; perlu uji RDBMS. |
| DQ-049 | OPT/DPI `decimal(12,2)` + `area_unit` default `Ha`; OPT area `decimal(14,2)` + satuan wajib. | Skema terbukti. |

---

## 4. Formula dan agregasi yang terlihat di kode

Tidak ada formula organisasi baru yang dibuat dalam audit ini. Yang tercatat di bawah adalah **rumus implementation saat ini**, bukan ketentuan teknis resmi.

| Modul | Rumus di kode | Sumber | Catatan |
| --- | --- | --- | --- |
| OPT | `prior[*] = previous.current[*]` atau 0; `current[*] = remaining[*] + added[*]`; `remaining + puso + terkendali + panen` dibandingkan dengan `prior` (pakai pembulatan sen) | `OptReportController.php:329-350,544-610,639-642` | Rekonsiliasi snapshot lolos. Dasar intensitas/akurasi agronomi **perlu konfirmasi**. |
| OPT (model agregat) | `luas_serangan = Σ LSS_FIELDS`, `luas_tambah_serangan = Σ LTS_FIELDS`, `luas_pengendalian = Σ LP_FIELDS`, `luas_keadaan_akhir = Σ LKS_FIELDS` | `app\Models\OptAreaRecord.php:193-208` | Tabel terkait kosong di snapshot; hanya bukti kode. |
| DPI | `current = remaining + added` per kunci `terkena`/`puso`/`surut`; rekonsiliasi memakai perbandingan sen | `DpiReportController.php:212-264,442-455` | JSON snapshot konsisten secara penjumlahan; definisi kunci **perlu konfirmasi**. |
| Stok | saldo = `Σ (in ? +qty : out ? -qty : 0)` dari ledger; valuasi dashboard = saldo × `pb.price` | `app\Services\StockLedger.php`, `DashboardController.php:159-163` | Dasar valuasi (harga historis vs harga kini) **perlu konfirmasi**. |
| Brigade | ringkasan memakai `SUM(quantity_approved)`, `COUNT(DISTINCT request)`, `SUM(total_quantity)` pada status tertentu | `ReportController.php:335-432` | Status filter divalidasi aplikasi, bukan DB. |
| ISO | target selesai diisi pada permohonan; 15 hari terlihat pada data id 5, tetapi id 2 17 hari | `IsoTestRequestController.php`, snapshot `iso_test_requests` | Aturan target **perlu konfirmasi**. |
| Dashboard | `reports_year = count(OPT created_at tahun ini) + count(DPI created_at tahun ini)` | `DashboardController.php:45-46` | Tidak memakai `year` pada laporan. |
| OPT (rekonsiliasi sen) | `cents(x) = round(x*100)`; jika `Σcents(previous.current_*) > 0`, harus sama dengan `Σcents(remaining_*) + cents(controlled) + cents(harvested)` | `OptReportController.php:553-587` | Satuan harus sama; previous 0 ⇒ rekonsiliasi dilewati. |
| OPT area | `totals()` menjumlahkan LSS/LTS/LP/LKS; rekap dikelompokkan per `recapKey|area_unit` | `OptAreaRecord.php:193-208`; `OptAreaRecordingController.php:354-414` | Ha dan m² tidak dijumlahkan; null dibaca 0. |
| DPI | Kekeringan: severity `ringan/sedang/berat/puso`; banjir/kebakaran: `terkena/puso/surut`; `current = remaining + added` | `DpiReportController.php:217-229,430-462,652-660` | Definisi kunci **perlu konfirmasi**. |
| Stok/FEFO | saldo batch = `Σ(in ? +qty : out ? -qty : 0)`; tersedia = `max(0, saldo - reserved)`; batch non-expired diurut `expiry_date,id`, `take = min(needed, available)` | `StockLedger.php:11-56`; `StockService.php:419-488` | `reserved_quantity` tidak pernah ditulis aplikasi (DQ-031). |
| Pengadaan | `remaining = line.quantity - Σreceived`; penerimaan > remaining ditolak; `subtotal = unit_price × qty`; `expiry_date > received_on` | `ProcurementController.php:228,254-295` | Perhitungan jelas. |
| Rekomendasi stok | `out = Σ out 3 bulan`; `monthly = out/3`; `unmet = Σ quantity_approved` status `approved|preparing`; `suggested = max(0, round(monthly*2 + unmet + min_stock - stock, 2))` | `StockRequestController.php:36-71` | Pembagi konstan 3 aman; makna `unmet` **perlu konfirmasi**. |
| Brigade report | `fulfillment = eligible>0 ? round(fulfilled/eligible*100,1) : 0`; `realisasi = affected>0 ? round(handled/affected*100,1) : 0` | `BrigadeReportController.php:212-214,393-429` | Luas dibulatkan 2 desimal. |
| Rekap periode | `opt_total = COUNT(*)`, `dpi_total = COUNT(*)`, `pending_total = SUM(verification_status='belum_diverifikasi')` | `PeriodReportingController.php:29-70` | Tidak ada pembagian. |

---

## 5. Hal yang sengaja tidak disimpulkan

- Tidak menyatakan laporan OPT/DPI “salah secara agronomi” tanpa SOP/intensitas yang disetujui.
- Tidak menyatakan periode I/II pada bulan 11 invalid tanpa definisi resmi.
- Tidak menyatakan 17 hari melanggar target 15 hari tanpa dasar aturan yang ditandatangani.
- Tidak menyatakan tabel kosong sebagai fitur tidak ada; itu hanya berarti tidak ada bukti operasional pada snapshot.
- Tidak menghapus file 0-byte/orphan meskipun tidak direferensikan; diperlukan konfirmasi pemilik.
- Tidak mengubah data historis agar tampak konsisten dengan format baru.
- Tidak menyatakan prototipe DPI/Serangan OPT sebagai penyebab kehilangan data; halaman sudah berlabel “belum disimpan” dan rekap nyata tersedia terpisah (DQ-004).

---

## 6. Rujukan silang

- `DATA_INTEGRITY_REPORT.md` — transaksi, status, soft delete, audit trail, hak akses.
- `DATABASE_RELATIONSHIP_AUDIT.md` — PK/FK, kardinalitas, duplikasi master, DDL vs kode.
- `DATA_VALIDATION_MATRIX.md` — aturan field dan hasil pengamatannya.
- `DATA_ISSUE_REGISTER.md` — 49 temuan dengan ID `DQ-001`–`DQ-049`.
- `DATA_QUALITY_IMPROVEMENT_PLAN.md` — urutan perbaikan tanpa eksekusi.
