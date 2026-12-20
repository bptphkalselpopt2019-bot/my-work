# Laporan Integritas Data Tahap 9.8

Tanggal: 24 November 2026  
Status: **Audit read-only; tidak ada perubahan data, schema, atau business logic.**  
Fokus: transaksi, kunci/relasi, status dan transisi, konkurensi, soft/hard delete, audit trail, hak akses mutasi, serta integritas file.

Rujukan silang: `DATA_QUALITY_AUDIT.md`, `DATABASE_RELATIONSHIP_AUDIT.md`, `DATA_VALIDATION_MATRIX.md`, `DATA_ISSUE_REGISTER.md`, `DATA_QUALITY_IMPROVEMENT_PLAN.md`.

---

## 1. Kesimpulan singkat

| Dimensi integritas | Hasil |
| --- | --- |
| Foreign key | `PRAGMA foreign_key_check` → **0 pelanggaran** pada snapshot. |
| Primary key | Semua 83 tabel non-migrasi memiliki `INTEGER PRIMARY KEY` tunggal berupa `id`, kecuali tabel pivot tertentu yang menggunakan PK komposit sesuai migrasi. |
| Unique | Kode bisnis ISO (`request_number`, `sample_code`, `lhu_number`), periode OPT/DPI, dan `users.email` memiliki unique index. **`users.nip` tidak unik.** |
| Transaksi | OPT, DPI, dokumentasi kegiatan, dan sebagian alur ISO memakai `DB::transaction`. Beberapa generator nomor dipanggil sebelum transaksi dimulai. |
| Lock | OPT/DPI memakai `lockForUpdate()` pada verifikasi dan rekonsiliasi. ISO tidak memakai lock pada generator nomor/versi arsip. |
| Soft delete | **Tidak ada** kolom `deleted_at` pada schema snapshot. Semua penghapusan bersifat hard delete atau FK `SET NULL`/`CASCADE`. |
| Audit trail | `audit_logs` 72 entri, **72/72 `user_id = 1`**. Beberapa mutasi kritis tidak tercatat. Log tidak tamper-evident. |
| Akses mutasi | `role:admin`, `module:`, dan `iso.position` dipakai, tetapi aturan tersebar; admin dapat melewati `iso.position`. |
| File | `sha256` ada pada dokumen eksternal/arsip, tetapi tidak wajib pada semua upload; 70 PDF 0-byte tidak memiliki record induk. |

Status aplikasi: **belum production-ready** sampai Critical/High selesai dan gate regresi stabil.

---

## 2. Transaksi, lock, dan konkurensi

### 2.1 Yang sudah benar

| Alur | Mekanisme | Bukti |
| --- | --- | --- |
| Verifikasi OPT/DPI | `DB::transaction` + `lockForUpdate()` + cek status + urutan periode + tulis `verified_by` + `AuditLogger` | `app\Http\Controllers\ReportVerificationController.php:38-65` |
| Rekonsiliasi OPT | `lockForUpdate()` pada laporan sebelumnya; cek satuan dan persamaan luas dengan pembulatan sen | `app\Http\Controllers\OptReportController.php:329-350,544-610` |
| Dokumentasi kegiatan + pengeluaran stok + audit | `DB::transaction`; lampiran dihapus jika transaksi gagal | `app\Http\Controllers\ActivityDocumentationController.php:307-375` |
| Rekaman uji ISO | validasi hasil, peralatan, dan status; ringkasan otomatis hanya jika semua rekaman `disetujui` | `app\Http\Controllers\IsoTestRecordController.php:345-396,563-591` |

### 2.2 Temuan integritas

#### DI-01 — Generator nomor ISO tidak aman terhadap konkurensi (High)

**Lokasi:** `app\Support\DocumentNumber.php:14-32`; `app\Http\Controllers\IsoTestRequestController.php:363,371,380,1307,1313,1533,1538`.

**Deskripsi:** generator mengambil baris dengan `id` terbesar lalu menambah suffix nomor. Tidak ada `lockForUpdate()`, retry, atau parsing bentuk nomor. Beberapa pemanggilan terjadi sebelum `DB::transaction` dimulai.

**Dampak:** dua permintaan bersamaan dapat menghitung nomor sama; unique index mencegah duplikat tersimpan, tetapi salah satu transaksi akan gagal. Urutan berdasarkan `id` juga tidak menjamin nomor terbesar jika ada nomor manual.

**Bukti:** snapshot belum memiliki duplikat `request_number`/`sample_code`/`lhu_number`; ini adalah **potensi runtime**, bukan data cacat aktual.

**Rekomendasi:** tentukan strategi penomoran yang disetujui (lock/sequence/retry) sebelum implementasi; jangan mengubah nomor historis.

#### DI-02 — Versi arsip dan amandemen LHU tidak stabil (High)

**Lokasi:** `app\Http\Controllers\IsoTestRequestController.php:1456-1476,1994-2033`; `app\Http\Controllers\IsoRecordArchiveController.php:248-284`; `routes\web.php:412-414`.

**Deskripsi:**
- Amandemen kedua menghasilkan `LHU-X-A1-A2` karena suffix ditambahkan ke nomor saat ini, bukan ke nomor dasar.
- `lhu_revision` diisi, tetapi `approved_by_personnel_id` pada tabel amandemen tidak pernah diisi.
- Versi arsip dihitung `max(version)+1` tanpa lock/unique constraint.
- Arsip backfill memiliki `sha256 = NULL` dan `file_size = 0`.

**Dampak:** ketertelusuran revisi dokumen dan arsip menjadi ambigu; amandemen tidak memiliki pengesahan tersimpan.

**Bukti:** kode + migrasi `2026_11_22_000003_extend_iso_test_request_workflow.php:45`; test hanya menguji satu amandemen (`IsoTestRequestWorkflowTest.php:1413-1441`).

**Rekomendasi:** putuskan format amandemen dan aturan approval-nya, lalu terapkan dengan test multi-amandemen. Jangan menulis ulang nomor lama otomatis.

#### DI-03 — Jalur penerbitan LHU melewati pengesahan (Critical)

**Lokasi:** `app\Models\IsoTestRequest.php:206-209`; `app\Http\Controllers\IsoTestRequestController.php:1499-1549`; `routes\web.php:400-402,409-411`; snapshot `iso_test_requests` id 2.

**Deskripsi:** `issueLhu()` mengizinkan status `pengujian_selesai`/`menunggu_penerbitan_lhu`, memvalidasi nomor/tanggal/kesimpulan/penyiap/PDF opsional, lalu langsung menulis `lhu_terbit`. Tidak ada pemeriksaan `lhu_approved_by_personnel_id`, `lhu_approved_at`, `STATUS_LHU_PENDING_APPROVAL`, atau “semua rekaman disetujui”. Jalur lengkap lewat `submitLhuForApproval()` → `approveLhu()` memang ada dan teruji, tetapi bukan satu-satunya jalur.

**Bukti data:** `PU/2026/XI/0001` memiliki `lhu_number`, `lhu_issued_on`, dan status `diserahkan`, tetapi approval, file LHU, metode serah terima, dan bukti terima kosong.

**Dampak:** status final LHU tidak membuktikan pengesahan. Apakah ini pelanggaran SOP organisasi **perlu konfirmasi**; secara teknis kontrol tidak konsisten.

**Rekomendasi:** putuskan satu jalur penerbitan yang sah sebelum mengubah kode. Jangan mengisi field approval secara retroaktif.

#### DI-04 — Kronologi beberapa tahap ISO tidak divalidasi penuh (High)

**Lokasi:** `app\Http\Controllers\IsoTestRequestController.php:1165,1509,1574`; `app\Http\Controllers\IsoSampleController.php:190-217`.

**Deskripsi:** sudah ada validasi `tested_on >= test_started_on`, `test_completed_on >= test_started_on`, dan `next_due_on >= performed_on`. Namun `test_started_on`, `lhu_issued_on`, dan `handover_on` hanya divalidasi sebagai tanggal; tidak ada pembanding `lhu_issued_on >= test_completed_on`, `handover_on >= lhu_issued_on`, atau `test_started_on >= reviewed_at`. Saat edit sampel, `target_completion_on` dapat diubah asal `after_or_equal:received_on`, sehingga aturan 15 hari tidak mutlak.

**Dampak:** urutan proses dapat tercatat mundur waktu; target yang sudah disepakati bisa berubah tanpa jejak keputusan.

**Bukti:** kode; snapshot id 2 target 17 hari sejak penerimaan — **perlu konfirmasi** apakah masih dalam toleransi.

**Rekomendasi:** tetapkan aturan kronologi dan target yang disetujui, lalu terapkan validasi lintas field.

#### DI-05 — Admin dapat menimpa writer/personel ISO (High)

**Lokasi:** `app\Http\Middleware\EnsureIsoPersonnelPosition.php:20-22`; `app\Http\Controllers\IsoTestRequestController.php:316-318,1024-1026,1300,1303-1305,1388,1393-1395,1514,1518-1520,1584-1586`.

**Deskripsi:** middleware `iso.position` membiarkan admin lewat tanpa memeriksa jabatan personel. Controller hanya memaksa `*_by_personnel_id` menjadi personel login untuk non-admin. Beberapa validasi `exists` juga tidak memfilter `is_active`. `AuditLogger` mencatat `Auth::user()`, sementara event permohonan mencatat `personnel_id` dari request; keduanya dapat berbeda.

**Dampak:** actor pada log dan actor pada data dapat berbeda; wewenang jabatan tidak konsisten untuk admin.

**Rekomendasi:** tetapkan apakah admin boleh bertindak sebagai jabatan laboratorium. Jika tidak, samakan middleware dan writer; jika ya, wajibkan pencatatan delegasi yang diaudit.

---

## 3. Status dan transisi

| Modul | Status aktual di snapshot | Penilaian integritas |
| --- | --- | --- |
| OPT/DPI | Hanya `terverifikasi`; tidak ada `ditolak`, `revisi`, `batal`, `arsip`; pembuatan tidak diaudit. | Critical/High — tidak ada jalur koreksi yang tercatat. |
| Brigade | Tabel permohonan, pengadaan, distribusi, BAST, dan aset kosong di snapshot; cabang tolak/revisi/batal tidak punya test. | High — desain ada, bukti operasional tidak ada. |
| ISO permohonan | `diserahkan`, `pengujian`, `menunggu_dokumen_bertanda_tangan`, `draft_permohonan`. | Status konsisten dengan kode, tetapi LHU final tidak mensyaratkan approval (DI-03). |
| ISO rekaman uji | 1 `disetujui`, 3 `belum_dikerjakan`. | Verifikator = approver = reviewer personel #4 pada rekaman #1; independensi tidak ditegakkan. |
| Dokumentasi | `status` default `tercatat`, tidak ada transisi. | High — tidak ada koreksi; tabel kosong. |
| Dokumen mutu | Tabel `iso_documents` kosong; unggah dapat langsung `berlaku`. | High — approval/distribusi tidak terbukti. |

Tidak ada status di luar konstanta aplikasi pada snapshot. Namun status hanya divalidasi di aplikasi, bukan `CHECK` constraint DB.

---

## 4. Soft delete, hard delete, dan FK

**Lokasi:** hasil `PRAGMA` pada snapshot; `database\migrations\*`.

| Aturan FK | Jumlah | Implikasi |
| --- | ---: | --- |
| `SET NULL` | 91 | Baris anak tetap ada tetapi kehilangan tautan; histori bisa kehilangan konteks. |
| `CASCADE` | 47 | Baris anak ikut terhapus saat induk dihapus. |
| `RESTRICT` | 47 | Penghapusan induk ditolak jika anak ada. |
| `NO ACTION` | sisanya | Bergantung urutan/transaksi. |

Tidak ada kolom `deleted_at`, tidak ada `SoftDeletes`/`restore` di `app/` maupun `database/`. Penghapusan yang tidak diaudit antara lain `StockRequests`, profil sendiri (`ProfileController.php:49-58`), dan percakapan AI (`AssistantController.php:88-94`); penghapusan item checklist ISO dan draft permohonan dapat menghapus turunan via cascade (F-08 subagent). Hapus profil juga mengikutsertakan `pesticide_requests` karena FK `cascadeOnDelete`.

**Dampak:** penghapusan satu induk dapat mengubah atau menghilangkan jejak historis tanpa kemampuan pemulihan native.

**Rekomendasi:** tentukan kebijakan retensi/soft delete per modul sebelum menambah fitur. Jangan menjalankan migrasi destruktif.

---

## 5. Audit trail

### 5.1 Fakta snapshot

- 72 entri `audit_logs`; semuanya `user_id = 1`.
- Rentang waktu: 2026-11-12 03:15:46 sampai 2026-11-23 00:55:17.
- Aksi paling banyak: `region.created` 14, `commodity.updated` 8, `user.created` 5, `iso_test_request.created` 3, `iso_sample.created` 3.
- Banyak entri memiliki `old_values`/`new_values` NULL (mis. 14/14 `region.created`, 3/3 `iso_test_request.created`, 3/3 `iso_sample.created`); tidak dapat disimpulkan sebagai cacat tanpa kontrak `AuditLogger`, tetapi mengurangi detail perubahan.

### 5.2 Celah pencatatan

| Aksi | Status |
| --- | --- |
| Pembuatan/import laporan OPT/DPI | Tidak diaudit; hanya `report.verified` saat verifikasi (`OptReportController.php:496`, `DpiReportController.php:160`). |
| Penghapusan `StockRequests` | Tidak diaudit (`StockRequestController.php:169-180`). |
| Penghapusan profil dan percakapan AI | Tidak diaudit (`ProfileController.php:49-58`, `AssistantController.php:88-94`). |
| Penghapusan rekaman uji/parameter saat update draft ISO | Turunan cascade tanpa log per item. |
| Aksi Brigade lain | Jejak tersebar di `bast_histories`, `brigade_asset_events`, ledger; tidak ada arsip proses terpadu. |
| Audit log itu sendiri | Tidak ada request id, role snapshot, hash/chain; `user_id`/`personnel_id` nullable `nullOnDelete`. |

**Rekomendasi:** verifikasi `AuditLogger` dengan dua akun dan tentukan daftar aksi wajib log. Jangan menyamakan “test lolos” dengan bukti operasional multipengguna.

---

## 6. Hak akses mutasi

| Temuan | Bukti | Dampak |
| --- | --- | --- |
| DPI verifier tidak konsisten | `DpiReportController.php:92,107` vs `:366,467,484` | Verifier tidak melihat daftar/ekspor yang seharusnya menjadi tanggung jawabnya. |
| Admin bypass jabatan ISO | `EnsureIsoPersonnelPosition.php:20-22` | Actor data dan actor log dapat berbeda (DI-05). |
| Mutasi administratif Brigade terpusat di admin | `routes\web.php` grup `role:admin` | Ketergantungan admin tinggi; perlu evaluasi beban, bukan perubahan peran sepihak. |
| Audit log hanya admin | `routes\web.php:661` dalam grup `role:admin` | Sesuai untuk pembatasan, tetapi tidak ada bukti auditor non-admin dapat meninjau jejak ISO. |

Tidak ada `Iso*Policy` terpusat; aturan tersebar di middleware, `abort_unless`, dan konstanta model.

---

## 7. Integritas file/upload

| Lokasi | Fakta | Penilaian |
| --- | --- | --- |
| `iso_external_documents` | 1 baris; `sha256` terisi; file ada di `storage\app\private\iso-17025\external\...` sesuai disk `local` (`config\filesystems.php:33-35`). | Baik. |
| `iso_test_requests.lhu_file_path` | NULL pada LHU yang sudah terbit. | Critical — dokumen final tidak tersimpan (DI-03). |
| `storage\app\private\nonconformity-evidence` | 70 PDF 0-byte; `iso_nonconformities` kosong. | Medium — artifact orphan/placeholder; **jangan hapus**. |
| `storage\app\public\commodities` | 1 file `.png` tidak direferensikan `commodities.image_path`. | Low — orphan satu file. |
| `ActivityDocumentationController.php:297-298,395-396` | validasi `mimes`, `max:10240`, 10 file; rollback saat gagal. | Baik. |
| `IsoQualityControlController.php` | `z_score`/`conformity_status` berasal dari input, tidak dihitung ulang. | Medium — integritas hasil QC bergantung input user. |

---

## 8. Daftar temuan integritas dan rekomendasi

| ID | Kelas | Lokasi | Dampak | Rekomendasi |
| --- | --- | --- | --- | --- |
| DI-01 | High | `DocumentNumber.php:14-32`; `IsoTestRequestController.php:363,1307,1533` | Konkurensi nomor bisa gagal transaksi | Tentukan strategi sequence/lock/retry yang disetujui |
| DI-02 | High | `IsoTestRequestController.php:1456-1476,1994-2033` | Nomor amandemen bertingkat; arsip tanpa hash | Putuskan format & approval amandemen |
| DI-03 | Critical | `IsoTestRequestController.php:1499-1549`; snapshot id 2 | LHU final tanpa approval | Satukan jalur penerbitan LHU |
| DI-04 | High | `IsoTestRequestController.php:1165,1509,1574` | Kronologi mundur/target berubah | Validasi lintas tanggal sesuai SOP |
| DI-05 | High | `EnsureIsoPersonnelPosition.php:20-22` | Actor ≠ writer | Samakan middleware & writer atau catat delegasi |
| DI-06 | High | `ReportVerificationController.php:53-65`; snapshot 3 laporan | Verifikator tidak terbukti | Konfirmasi asal data; koreksi via prosedur audit |
| DI-07 | High | `audit_logs` 72/72 user 1 | Tidak ada bukti multipengguna | Verifikasi dua akun + daftar aksi wajib log |
| DI-08 | High | `DpiReportController.php:90-95,102-109,361-370,464-478,481-489` | Akses verifier tidak konsisten, termasuk `previousReport()`/`assertNoLaterReport()` | Samakan kriteria daftar/ekspor/form/rangkai urutan |
| DI-09 | Medium | seluruh schema + controller delete | Hard delete + `SET NULL`/`CASCADE`; hapus profil cascade ke permohonan | Tentukan retensi/soft delete per modul |
| DI-10 | Medium | `IsoQualityControlController.php:302-317,428-467` | QC bergantung input | Tentukan apakah z-score perlu dihitung ulang |
| DI-11 | Medium | `storage\app\private\nonconformity-evidence` | 70 file 0-byte tanpa induk | Konfirmasi pemilik; jangan hapus dulu |
| DI-12 | Low | `AuditLogger.php:12-26` | Log tidak tamper-evident; tanpa request id/role snapshot | Evaluasi hash/chain bila diperlukan |
| DI-13 | High | `VerificationController.php:209-236`; `StockLedger.php:45-56`; `StockService.php:419-488` | `reserved_quantity` tidak ditulis/dilepaskan; dua prepare dapat lolos untuk stok yang sama | Tentukan kebijakan reservasi sebelum mengubah alur |
| DI-14 | High | `PesticideRequestController.php:341-365`; `StockService.php:461-479` | Satuan/quantity permohonan dari client masuk transaksi stok | Validasi terhadap master produk dan kapasitas kolom |
| DI-15 | High | `EnsureModuleAccess.php:11-23`; `EnsureIsoPersonnelPosition.php:12-35`; `User.php:64-83` | Admin bypass modul/jabatan; default modul petugas terlalu luas | Tinjau kebijakan wewenang & provisioning |
| DI-16 | High | `ProfileController.php:49-58`; `UserController.php:171-190`; FK `pesticide_requests.user_id` | Hapus profil tanpa guard/audit dan ikut menghapus permohonan | Samakan guard, audit, dan pertimbangkan nonaktifkan akun |
| DI-17 | High | `routes\web.php:204-224,256-265`; `IsoInternalAuditController.php:580-598`; `IsoNonconformityController.php:474-504` | Download bukti ISO tanpa otorisasi per-record | Tambahkan otorisasi peserta audit/jabatan |
| DI-18 | High | `IsoDocumentController.php:94`; `BastController.php:87-115`; `OptReportController.php:687-697`; `ActivityDocumentationController.php:142-147` | Checksum tidak merata; file sensitif di disk `public`; path lama tidak dihapus | Tetapkan checksum, disk privat, dan cleanup |
| DI-19 | Medium | `PesticideRequestController.php:267-275`; `ProcurementController.php:327-339`; `VerificationController.php:124-195` | Batal tanpa lock; log approve setelah transaksi; child lama hilang | Pindahkan log ke dalam transaksi; lock transisi |
| DI-20 | Medium | `migrations/2026_11_22_000004...:11-23`; `migrations/2026_11_14_000010...:36-50,110-126` | Unique dengan `iso_sample_id` nullable; migrasi ledger bisa gagal pada data existing | Uji dengan data uji aman sebelum migrasi |

Semua temuan di atas **belum diperbaiki** dalam Tahap 9.8.
