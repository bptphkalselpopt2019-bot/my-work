# Laporan Validasi Alur Kerja Tahap 9.7

Tanggal: 24 November 2026  
Status: **Validasi berdasarkan source code dan eksekusi test pada lingkungan aman. Tidak ada business logic yang diubah.**

Dokumen terkait: `BUSINESS_PROCESS_MAP.md`, `USER_RESPONSIBILITY_MATRIX.md`, `CROSS_MODULE_INTEGRATION_REPORT.md`, `BUSINESS_PROCESS_IMPROVEMENT_LIST.md`.

---

## 1. Metode validasi dan aman data

- Eksekusi test: `php artisan test --compact` dan `npm test` dijalankan ulang. Hasil:
  - PHP **208 test / 206 lolos / 2 skipped / 2149 assertions**; 2 skipped adalah registrasi yang memang nonaktif.
  - JS **40/40 lolos** dalam 7 file.
- `phpunit.xml` menetapkan `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`. **Tidak ada data produksi yang diubah.**
- Skenario dinilai **teruji** hanya jika nama test/eksekusi mendukung. Jika hanya ada source, statusnya **terimplementasi, belum terverifikasi**.
- Tidak ada SOP organisasi yang diarang; penilaian “sesuai” hanya berarti sesuai dengan alur yang terlihat di implementasi dan test.

### 1.1 Kategori hasil

| Kategori | Arti |
| --- | --- |
| **Sesuai** | Alur, penanggung jawab, verifikasi, dan hasil akhir terlihat di source serta teruji. |
| **Belum sesuai** | Ada implementasi, tetapi tahap penting tidak didukung atau menyesatkan. |
| **Belum dapat diverifikasi** | Tidak ada cukup bukti test/runtime/SOP untuk menilai. |

---

## 2. Matriks skenario operasional

Legenda: ✓ = ada test yang menguji skenario; `source` = implementasi/UI ada tetapi **TIDAK ADA TEST**; `tidak didukung` = tidak ada implementasi; — = tidak ditemukan test; N/A = tidak relevan dengan desain alur.

| Modul / alur | Normal | Tidak lengkap | Tidak valid | Ditolak | Dikembalikan/revisi | Ubah setelah persetujuan | Pembatalan | Pengarsipan |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| OPT — Rekap serangan | ✓ `consistent report is accepted...` | — | ✓ `report is rejected when remainder and outcomes do not reconcile...` | tidak didukung | tidak didukung | tidak didukung | tidak didukung | tidak didukung |
| OPT — Pendataan luas | ✓ `manual entry stores...` | ✓ duplikat/validasi numerik | ✓ `rejects negative and invalid numeric values` | — | — | ✓ `creator can view, edit, update, and delete own record` (sebelum verifikasi; tidak ada approval) | `source` batal impor, tanpa test | — |
| OPT — Rekap DPI | ✓ `flood report calculates...` | — | ✓ validasi hazard & previous state | tidak didukung | tidak didukung | tidak didukung | tidak didukung | tidak didukung |
| OPT — Dokumentasi kegiatan | ✓ `ActivityDocumentationTest` | ✓ monitoring wajib bukti | ✓ luasan/wilayah | — | — | **tidak didukung** (tanpa edit) | — | — |
| OPT — Prototipe DPI/Serangan | tidak didukung | tidak didukung | tidak didukung | tidak didukung | tidak didukung | tidak didukung | tidak didukung | tidak didukung |
| Brigade — Permohonan → BAST | ✓ `BrigadeAssistanceWorkflowTest` | ✓ cek stok | ✓ validasi | `source` tolak, tanpa test | `source` revisi, tanpa test | `source` policy, tanpa test | `source` batal, tanpa test | — |
| Brigade — Aset | ✓ lifecycle test | ✓ validasi | ✓ | — | — | — (tidak ada approval) | — | — |
| Brigade — Pengadaan | ✓ `ProcurementReceiptTest` | ✓ kuota sisa | ✓ blokir direct receive | — | ✓ penerimaan parsial (bukan revisi) | ✓ admin-only | `source` batal, tanpa test | — |
| Brigade — Stok | ✓ `StockLedgerTest`, `StockCardTest` | — | ✓ filter divalidasi | N/A | N/A | ✓ update lokasi beraudit | N/A | N/A |
| Brigade — Permohonan stok | — | — | — | — | — | — | — | — |
| Lab — Permohonan–LHU | ✓ `IsoTestRequestWorkflowTest` (35) | ✓ | ✓ | ✓ review decision | ✓ revisi/amandemen | **— independence rule tidak ada; `issueLhu()` melewati pengesahan** | — (tidak ada endpoint batal) | ✓ arsip |
| Lab — Sampel | ✓ `IsoSampleManagementTest` | ✓ | ✓ master nonaktif | — | ✓ edit sebelum review | — | — | — |
| Lab — QC | ✓ `IsoQualityControlTest` | ✓ | ✓ duplikasi scope | — | ✓ retest | — | — | — |
| ISO — Audit & NCR | ✓ `IsoInternalAuditTest` (8) | ✓ | ✓ | ✓ verifier ≠ PIC | ✓ effectiveness | **— auditor dapat mengaudit area sendiri** | — | ✓ bukti |
| ISO — Dokumen mutu | ✓ `IsoDocumentManagementTest` | ✓ | ✓ kode/revisi unik | — | ✓ auto-arsip revisi | **— tidak ada approval & distribusi** | — | ✓ arsip |
| ISO — Kalibrasi peralatan | ✓ `IsoEquipmentAssessmentTest` | ✓ | ✓ evaluasi | — | — | ✓ | — | — |
| User Management | ✓ `UserModuleAccessTest` | ✓ `required_if` module | ✓ rule in | ✓ 403 | ✓ edit grant | ✓ | ✓ hapus user di source | — |
| Settings | ✓ `ProfileUpdateTest`, `SecurityTest` | ✓ | ✓ password lama | — | — | ✓ verifikasi email reset | ✓ hapus akun | — |

---

## 3. Hasil validasi per modul

### 3.1 Pelaporan OPT

| Aspek | Hasil | Keterangan |
| --- | --- | --- |
| Alur normal rekap, luas, DPI, periode | **Sesuai** | Test backend kuat; verifikator independen dan urutan periode diuji. |
| Cabang ditolak/revisi/batal/arsip OPT & DPI | **Belum sesuai** | Tidak ada field, route, atau `*_events` untuk status tersebut; seluruhnya TIDAK ADA TEST. |
| Kelengkapan data pendukung | **Belum sesuai** | 2 record terverifikasi tanpa `plant_age`, koordinat, foto; ada selisih hitungan. |
| Akses daftar/ekspor verifier DPI | **Belum sesuai** | `filteredReportsQuery()` dan ekspor memakai `!isAdmin()` (`DpiReportController.php:366,467,484`), sementara `years`/`create()` memakai `!isAdmin() && !canVerifyReports()` (`:92,107`). Diverifikasi langsung dari source. |
| Koreksi dokumentasi kegiatan | **Belum sesuai** | Hanya create + monitoring; tidak ada update/delete/detail; field `status` tidak punya transisi. |
| Prototipe DPI/Serangan OPT | **Belum sesuai** | Tombol simpan tidak menyimpan; menyesatkan secara operasional. |
| Riwayat | **Sesuai sebagian** | Status verifikasi, `validated_at`, `verified_by`; `audit_logs` hanya `report.verified` — pembuatan laporan tidak diaudit. |

### 3.2 Brigade dan layanan

| Aspek | Hasil | Keterangan |
| --- | --- | --- |
| Rantai permohonan–verifikasi–distribusi–BAST | **Sesuai untuk jalur normal** | Teruji oleh `BrigadeAssistanceWorkflowTest`; transaksi dan lock ada. |
| Tolak/revisi permohonan; revisi BAST; batal pengadaan/distribusi | **Belum dapat diverifikasi** | Route/UI ada, tetapi TIDAK ADA TEST yang mengeksekusinya. |
| Perubahan setelah persetujuan & pembatalan permohonan | **Belum dapat diverifikasi** | Policy menolak edit di luar draft/revisi dan `requests.cancel` tersedia, tetapi tidak ada test. |
| FEFO/reservasi stok | **Sesuai** | `StockLedgerTest`, `ProcurementReceiptTest`. |
| Pengadaan: stok hanya setelah verifikasi | **Sesuai** | Teruji eksplisit. |
| Permohonan stok | **Belum dapat diverifikasi** | Source ada, nol test; status bebas dalam enum dan penghapusan tidak diaudit. |
| Jejak proses Brigade | **Belum sesuai** | Format tidak seragam (`audit_logs`, `bast_histories`, `brigade_asset_events`, ledger); tidak ada arsip proses terpadu. |
| Konsentrasi mutasi admin | **Sesuai di kode** | Verifikasi, distribusi, pengadaan, stok, BAST verify, dan laporan umum ber-`role:admin`; batas umum teruji, bukan per aksi. |
| Laporan umum | **Belum dapat diverifikasi** | Hanya batas role yang diuji. |
| Hub kartu layanan | **Belum sesuai** | Path typo dan mengarah ke prototipe. |

### 3.3 Laboratorium

| Aspek | Hasil | Keterangan |
| --- | --- | --- |
| Draft → review → analis → pengujian → verifikasi → LHU → serah terima → arsip | **Belum sesuai** | 35 test menguji jalur normal, tetapi `issueLhu()` aktif (`IsoTestRequestController.php:1499`, route `web.php:400`) menerbitkan LHU langsung dari `pengujian_selesai`/`menunggu_penerbitan_lhu` tanpa `submitLhuForApproval()`/`approveLhu()`. |
| Independence rule laboratorium | **Belum sesuai** | Tidak ada pemeriksaan reviewer ≠ penerima sampel, verifikator ≠ analis, approver ≠ verifikator, atau approver LHU ≠ preparer LHU. `verify()` dan `approve()` dapat dilakukan `koordinator_teknis` yang sama. |
| Relasi sampel–permohonan–rekaman | **Sesuai** | FK dan test sample management. |
| Penyelesaian pengujian | **Belum sesuai** | `completeTest()` ditolak bila masih ada `testRecords`, sementara `IsoTestRecordController::approve()` otomatis menyelesaikan permohonan; test alur penuh memakai permohonan tanpa sampel sehingga jalur `completeTest()` tidak benar-benar teruji. |
| Pengendalian mutu | **Belum dapat diverifikasi** | Rekaman/rencana teruji, tetapi tabel QC kosong dan test memakai admin, bukan `koordinator_teknis` sungguhan. |
| Amandemen LHU | **Belum sesuai** | Versi baru `-A1` dibuat, tetapi tidak ada re-approval kepala laboratorium; tabel `iso_lhu_amendments` kosong pada snapshot. |

### 3.4 ISO/IEC 17025:2017

| Aspek | Hasil | Keterangan |
| --- | --- | --- |
| Audit → checklist → temuan → NCR → tindakan → efektivitas → tutup | **Sesuai sebagian** | 8 + 4 test; verifier NCR ≠ PIC sudah teruji. Namun auditor dapat mengaudit area/work-nya sendiri karena `canWorkOnAudit()` juga menerima manajer mutu. |
| Dokumen internal/eksternal + revisi/arsip | **Belum sesuai** | Test unggah/unduh/arsip/keunikan revisi lolos, tetapi status `berlaku` langsung dipilih saat unggah tanpa approval dan pusat dokumen tidak mencatat distribusi (penerima/tanggal/bukti). |
| Kalibrasi peralatan | **Sesuai sebagian** | Penilaian teruji; master peralatan dan histori belum. |
| Otorisasi ISO | **Belum sesuai** | Tidak ada `Iso*Policy` terpusat; aturan tersebar di `iso.position`, `role:admin`, dan `abort_unless` manual. Endpoint dokumen/peralatan/personel hanya `role:admin`. |
| Ketertelusuran data aktual | **Belum dapat diverifikasi** | Tabel NCR, arsip, dokumen, LHU amendment, dan QC kosong. |

### 3.5 Modul pendukung

| Modul | Hasil | Keterangan |
| --- | --- | --- |
| User Management | **Sesuai** | Role, grant modul, verifier, batas admin-only teruji. |
| Master Data | **Sesuai sebagian** | Wilayah/pestisida kuat; beberapa master tanpa test. |
| Dashboard | **Belum dapat diverifikasi sebagian** | Akses/alert teruji, angka tidak diassert. |
| Reporting | **Belum dapat diverifikasi** | Konten/filter/ekspor tanpa test. |
| Dokumentasi/Gallery | **Tidak tersedia** | Entri sengaja nonaktif. |
| Settings | **Sesuai sebagian** | Profil/password teruji; 2FA/passkey bergantung konfigurasi runtime. |

---

## 4. Kesimpulan validasi

1. Alur bisnis inti yang paling matang adalah **Brigade bantuan–stok–BAST (jalur normal)** dan **OPT rekap/pendataan/DPI (create + verify)**. Laboratorium/ISO memiliki test paling banyak, tetapi validasi lanjutan menemukan **jalur alternatif yang melewati pengesahan LHU** dan **independence rule yang belum eksplisit**.
2. Ketidaksesuaian paling berdampak adalah: **input prototipe yang tidak tersimpan**, **pengalihan pengesahan LHU**, **verifikator/approver yang bisa orang sama**, **ketiadaan cabang ditolak/revisi/batal/arsip pada OPT/DPI**, **pembuatan laporan OPT/DPI yang tidak diaudit**, **ketiadaan koreksi dokumentasi**, dan **data yang sudah berstatus selesai tetapi tidak konsisten**.
3. Beberapa proses hanya dapat dinyatakan **belum dapat diverifikasi** karena tidak ada test langsung atau data aktual kosong (tolak/revisi Brigade, revisi BAST, batal pengadaan, StockRequests, NCR, QC, dokumen, arsip, amandemen LHU). Ini bukan bukti gagal, tetapi juga bukan bukti berfungsi.
4. Detail masalah dan urutan perbaikan ada di `BUSINESS_PROCESS_IMPROVEMENT_LIST.md`.

Catatan verifikasi: temuan LHU dan independence dikonfirmasi langsung dari `IsoTestRequestController.php:1499-1537`, `IsoTestRequest.php:206-219`, `IsoTestRecordController.php:468-549`, dan `routes/web.php:400-412`; ketidaksesuaian daftar verifier DPI dikonfirmasi dari `DpiReportController.php:92,107,366,467,484` — bukan hanya dari laporan audit.
