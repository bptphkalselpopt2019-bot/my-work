# Peta Proses Bisnis Tahap 9.7 — POPT Workspace

Tanggal: 24 November 2026  
Status: **Peta disusun dari implementasi aktual (route, controller, model, policy, middleware) dan test yang dijalankan. Ini adalah deskripsi proses yang terimplementasi, bukan SOP organisasi yang ditulis baru.**

Dokumen terkait:

- `WORKFLOW_VALIDATION_REPORT.md` — validasi alur dan skenario.
- `USER_RESPONSIBILITY_MATRIX.md` — pemilik aktivitas dan hak akses.
- `CROSS_MODULE_INTEGRATION_REPORT.md` — keterkaitan data antarmodul.
- `BUSINESS_PROCESS_IMPROVEMENT_LIST.md` — kesenjangan dan rekomendasi.

---

## 1. Sumber bukti dan batasan

### 1.1 Bukti yang dipakai

- Source: `routes/web.php`, `routes/settings.php`, controller di `app/Http/Controllers/**`, model di `app/Models/**`, policy, middleware, dan halaman `resources/js/pages/**`.
- Test: seluruh test PHP dan JS dieksekusi ulang pada lingkungan aman:
  - `php artisan test --compact` → **208 test, 206 lolos, 2 skipped, 2149 assertions**.
  - `npm test` → **7 file, 40 test lolos**.
  - `phpunit.xml` menetapkan `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`. **Database produksi tidak disentuh.**
- Data: snapshot database read-only dari Tahap 9.6 (84 tabel termasuk `migrations`, 46/46 migrasi `Ran`, 0 FK violation).

### 1.2 Cara membaca status

| Label | Arti |
| --- | --- |
| **Terverifikasi** | Alur terlihat di source **dan** ada test yang menguji transisi/status related. |
| **Terimplementasi, belum terverifikasi** | Alur ada di source, tetapi tidak ada test langsung untuk skenario tersebut. |
| **Belum dapat diverifikasi** | Diperlukan pemeriksaan runtime/SOP organisasi yang tidak tersedia dalam audit ini. |
| **Tidak didukung** | Tidak ada implementasi untuk tahap yang dibutuhkan. |

### 1.3 Aturan penulisan

- Tidak ada nama unit kerja, jabatan, atau SOP baru yang diciptakan. Role yang disebut adalah role yang benar-benar ada di kode: `admin`, `petugas`, `access_modules`, dan posisi personel ISO.
- “Selesai” selalu merujuk pada status akhir/artifact yang terlihat di kode, bukan kesimpulan administratif.

---

## 2. Peta proses Pelaporan OPT

### 2.1 Rekapitulasi serangan OPT — `OptReportRecap`

| Elemen | Implementasi saat ini | Status |
| --- | --- | --- |
| Pemulai | Petugas dengan modul `reporting` | Terverifikasi (`OptAttackReportTest`) |
| Input | Wilayah, komoditas, OPT, tahun/bulan/periode, luasan sebelumnya, luasan tambahan/penanganan, foto | Terverifikasi |
| Penanggung jawab | Pembuat laporan; admin/verifier untuk tahap lanjutan | Terverifikasi |
| Tahap berikutnya | Validasi rekonsiliasi → status menunggu verifikasi → verifikasi | Terverifikasi |
| Verifikasi | Verifikator independen; tidak boleh verifikasi laporan sendiri; urutan periode wajib | Terverifikasi |
| Persetujuan | Verifikasi oleh akun dengan `can_verify_reports` | Terverifikasi |
| Selesai | Status `terverifikasi` dan tersedia di rekap/ekspor | Terverifikasi |
| Riwayat | `verification_status`, `validated_at`, `verified_by`; `audit_logs` hanya mencatat `report.verified` saat verifikasi | Terverifikasi untuk verifikasi; **pembuatan laporan tidak diaudit** |
| Kesenjangan | Tidak ada field/route untuk ditolak, revisi, batal, arsip, edit, atau hapus; tidak ada tabel `*_events` OPT | **Belum sesuai** untuk skenario operasional lanjutan |

Catatan: snapshot data aktual menunjukkan 2 record terverifikasi dengan kelengkapan dan hitungan yang bermasalah (lihat `SYSTEM_AUDIT_REPORT.md`). Artinya aturan verifikasi teruji di test, tetapi penerapan pada data lama perlu audit manual. Seluruh cabang ditolak/revisi/batal/arsip **TIDAK ADA TEST** (`OptAttackReportTest`).

### 2.2 Pendataan luas OPT — `OptAreaRecap`

| Elemen | Implementasi saat ini | Status |
| --- | --- | --- |
| Pemulai | Petugas modul `reporting`; admin/verifier | Terverifikasi (`OptAreaRecordingTest`, 18 test) |
| Input | Manual atau impor XLS/XLSX/HTML; kode kabupaten, komoditas, OPT, luasan, desimal | Terverifikasi |
| Pemeriksaan | Cek duplikat, pratinjau baris, laporan kesalahan | Terverifikasi |
| Verifikasi | Tidak ada verifikasi independen; kontrol berupa `canManageRecord` (creator/admin/verifier) | Terverifikasi |
| Persetujuan | Tidak ada tahap approval terpisah | Terverifikasi |
| Selesai | Record tersimpan dan muncul di rekap; ekspor tersedia | Terverifikasi |
| Riwayat | `created_by`, `updated_by`, `audit_logs`; impor menyimpan provenance | Terverifikasi |

### 2.3 Rekap DPI — `DpiReportRecap`

| Elemen | Implementasi saat ini | Status |
| --- | --- | --- |
| Pemulai | Petugas modul `reporting` | Terverifikasi (`DpiReportTest`, 6 test) |
| Input | Hazard banjir/kekeringan/kebakaran, wilayah, luasan, mitigasi, foto, previous state | Terverifikasi |
| Verifikasi | Verifikator independen, serupa OPT | Terverifikasi |
| Akses verifier | Daftar/ekspor memakai `!isAdmin()`, sedangkan `years` dan `create()` memakai `!isAdmin() && !canVerifyReports()` | **Belum sesuai** — verifier tidak melihat daftar/ekspor laporan petugas lain |
| Selesai | Status terverifikasi; rekap per hazard; template/impor/ekspor | Terverifikasi |
| Riwayat | Status verifikasi + `report.verified`; pembuatan laporan tidak diaudit | Terverifikasi sebagian |
| Kesenjangan | Tidak ada skenario ditolak/revisi/batal/arsip; seluruhnya **TIDAK ADA TEST** | **Belum sesuai** |

### 2.4 Laporan periode — `PeriodReporting`

Mengagregasi `OptAttackReport` dan `DpiReport` per tahun/bulan/periode beserta status verifikasi. Diuji oleh `PeriodReportingTest`. Tidak ada input baru; merupakan output lintas modul.

### 2.5 Dokumentasi kegiatan — `ActivityDocumentation`

| Elemen | Implementasi saat ini | Status |
| --- | --- | --- |
| Pemulai | Petugas dengan modul `brigade` atau `reporting` | Terverifikasi (`ActivityDocumentationTest`) |
| Input | Tanggal, kategori insiden, wilayah, lampiran, bahan dari stok, relasi ke OPT/DPI/distribusi | Terverifikasi |
| Tahap berikutnya | Monitoring lanjutan via endpoint terpisah | Terverifikasi |
| Verifikasi | Pengecekan wilayah dan luasan tertangani di controller | Terverifikasi |
| Persetujuan | Tidak ada | Terverifikasi |
| Selesai | Dokumentasi tersimpan; field `status` default `tercatat` hanya ditampilkan tanpa transisi | Terverifikasi |
| Riwayat | `activity_documentation.created`, `activity.stock_issued`, `activity.monitoring_recorded` | Terverifikasi |
| Kesenjangan | **Tidak ada edit/update/delete/detail** → koreksi data tidak didukung; status tidak pernah berubah; tidak ada approval/batal/arsip | Tidak didukung |

### 2.6 Prototipe DPI dan Serangan OPT

Tombol simpan hanya `preventDefault()` + notifikasi; tidak ada controller/API/DB write. Status: **Tidak didukung** untuk proses bisnis, meskipun halaman dan rute aktif.

---

## 3. Peta proses Brigade dan layanan

### 3.1 Rantai bantuan pestisida (intisari)

```text
Permohonan (petugas)
  → Verifikasi (admin: mulai/setujui/tolak/revisi)
  → Persiapan (admin)
  → Distribusi + mutasi stok (admin)
  → BAST (unggah oleh owner, verifikasi admin)
  → Dokumentasi kegiatan + monitoring
```

| Tahap | Pemulai | Input utama | Verifikasi / persetujuan | Selesai | Riwayat | Bukti |
| --- | --- | --- | --- | --- | --- | --- |
| Permohonan | Petugas owner | OPT/DPI, komoditas, pestisida, jumlah, dokumen | Policy owner/status | Draft/ajukan | `audit_logs` | `BrigadeAssistanceWorkflowTest` |
| Verifikasi | Admin | Permohonan + stok | Setujui/tolak/revisi di source; **tolak/revisi TIDAK ADA TEST** | Status disetujui | Audit | `BrigadeAssistanceWorkflowTest` (jalur setujui) |
| Persiapan | Admin | Ketersediaan stok | Cek stok | Status siap | Audit | `BrigadeAssistanceWorkflowTest` |
| Distribusi | Admin | Batch FEFO, jumlah | `DistributionPolicy`, transaksi | BAST terbentuk; pembatalan TIDAK ADA TEST | Mutasi stok + audit | `StockLedgerTest`, workflow test |
| BAST | Owner unggah; admin verifikasi | Dokumen BAST | `BastDocumentPolicy`; revisi ada di source/UI, **TIDAK ADA TEST** | Terverifikasi | Audit + `bast_histories` | workflow test |
| Dokumentasi | Petugas | Kegiatan + lampiran | Cek wilayah/luasan | Record tersimpan | Audit | `ActivityDocumentationTest` |

Catatan: permohonan memiliki status `ditolak`, `perlu_perbaikan`, `dibatalkan` dan policy yang melarang edit setelah persetujuan, tetapi **tidak ada test** yang menegakkan cabang tersebut. Mutasi administratif (verifikasi, distribusi, pengadaan, stok, BAST verify, laporan umum) berada di belakang `role:admin`; petugas terutama mengajukan, mengunggah BAST, mendokumentasikan, dan melihat riwayat sendiri. Batas role diuji umum oleh `RoleBoundaryTest` dan `UserModuleAccessTest`, bukan untuk setiap aksi.

### 3.2 Aset brigade

Pemulai admin untuk create/update/pemeliharaan; petugas modul brigade untuk pinjam dan catat kerusakan. Selesai = siklus aset/unit tercatat (pinjam → kembali, rusak, pemeliharaan selesai). Riwayat: event aset, peminjaman, audit. Diuji oleh `BrigadeAssetsAndSummaryTest` dan `BrigadeOperationalAlertsTest`.

### 3.3 Pengadaan dan penerimaan

```text
Usul (admin) → setujui → proses → terima (sebagian/penuh) → verifikasi penerimaan → stok bertambah
```

Stok **tidak** bertambah sebelum penerimaan terverifikasi. Diuji oleh `ProcurementReceiptTest` (3 test). Pembatalan hanya pada `draft/proposed/approved` di source, tetapi **TIDAK ADA TEST**.

### 3.4 Stok, kartu stok, permohonan stok

Sumber kebenaran saldo adalah ledger `StockTransaction`, bukan angka statis. Admin memperbarui lokasi batch. `StockRequests` memiliki status draft/ditolak untuk diubah dan draft untuk dihapus; status dapat diubah admin ke nilai mana pun dari enum (bukan mesin status berjenjang) dan **penghapusan draft tidak diaudit**. Seluruh fitur **TIDAK ADA TEST** → “terimplementasi, belum terverifikasi”.

### 3.5 Riwayat bantuan dan rekap

`Assistance` adalah tampilan baca-saja dari BAST/distribusi, scoped ke owner. Rekap Brigade mengagregasi ledger, aset, peminjaman, dan permohonan; Excel/cetak tersedia dan teruji.

---

## 4. Peta proses Laboratorium

```text
Permohonan (draft)
 → ajukan → tanda tangan → review
 → assign analis → pengujian → verifikasi hasil
 → persetujuan LHU → terbit LHU → serah terima → arsip
 → amandemen LHU (jika ada)
```

| Elemen | Implementasi saat ini | Status |
| --- | --- | --- |
| Pemulai | `pelayanan_konsumen` membuat/mengajukan; `koordinator_teknis` review & penugasan; `analis` menguji; `koordinator_administrasi` menyiapkan LHU; `kepala_laboratorium` mengesahkan; admin dapat melewati sebagian peran | Terverifikasi (`IsoTestRequestWorkflowTest`, 35 test) |
| Data | Customer, tanggal terima, metode, parameter, sampel, analis, hasil, LHU | Terverifikasi |
| Penanggung jawab | Penerima sampel, reviewer, analis, verifier hasil, preparer LHU, approver LHU | Terverifikasi sebagian |
| Verifikasi/persetujuan | Review wajib `review_notes` untuk penolakan/pengembalian; `submitLhuForApproval()` + `approveLhu()` hanya kepala laboratorium. **Namun `issueLhu()` aktif di `routes/web.php:400` mengubah status langsung menjadi `lhu_terbit` dari `pengujian_selesai`/`menunggu_penerbitan_lhu` tanpa pengesahan** (`IsoTestRequestController.php:1499`, `IsoTestRequest.php:206`) | **Belum sesuai** |
| Independence rule | Tidak ada pemeriksaan reviewer ≠ penerima sampel, verifikator ≠ analis, approver ≠ verifikator, atau approver LHU ≠ preparer LHU | **Belum sesuai** |
| Selesai | LHU diterbitkan, serah terima, status `selesai`, arsip berversi | Terverifikasi untuk jalur normal; jalur bypass menghasilkan artifact tanpa pengesahan |
| Riwayat | `iso_test_request_events` (`stage`, `action`, `decision`, `old_values`, `new_values`), `decision_history`, `iso_test_record_events`, `audit_logs`, arsip PDF | Terverifikasi |
| Kesenjangan lain | Jalur ganda penyelesaian pengujian (`completeTest()` vs `approve()` yang otomatis menyelesaikan); status `menunggu_verifikasi`, `perlu_perbaikan_hasil`, `dibatalkan` tidak punya endpoint; amandemen LHU tanpa re-approval; `index/show` rekaman dan `trainings.*` tanpa test | Belum sesuai / belum terverifikasi |

Sampel, parameter pengujian, dan rekaman pengujian terhubung ke permohonan/metode/sampel melalui foreign key dan diuji (`IsoSampleManagementTest`, `IsoTestParameterTest`). QC memiliki test untuk rekaman dan rencana, tetapi tidak untuk `index`; tabel QC kosong pada snapshot sehingga belum dapat diverifikasi empiris.

---

## 5. Peta proses ISO/IEC 17025:2017

### 5.1 Audit internal dan NCR

```text
Program audit → surat tugas → audit plan → checklist
 → temuan → NCR → koreksi → analisis akar → tindakan perbaikan
 → verifikasi → evaluasi efektivitas → tutup
```

| Elemen | Implementasi saat ini | Status |
| --- | --- | --- |
| Pemulai | `penanggung_jawab_mutu` / `koordinator_mutu` / `kepala_laboratorium` atau admin; auditor yang ditugaskan mengerjakan checklist | Terverifikasi (`IsoInternalAuditTest`, `IsoAuditWorkflowTest`) |
| Verifikasi | NCR tidak boleh diverifikasi oleh PIC-nya sendiri — aturan ini ada dan teruji. **Namun auditor boleh mengaudit area/work-nya sendiri** (manager mutu juga masuk `canWorkOnAudit()`) | Sesuai sebagian / **belum sesuai** |
| Selesai | Laporan hanya terbit jika checklist lengkap dan temuan mayor/minor memiliki NCR; NCR `ditutup` setelah verifikasi + efektivitas | Terverifikasi di source/test; data NCR kosong |
| Riwayat | `iso_nonconformity_events`, `audit_logs`, bukti di `iso-17025/audit-evidence`, laporan di `iso-17025/audit-reports` | Terverifikasi |
| Kesenjangan | Tabel NCR kosong di snapshot; sebagian endpoint (index/show/evidence/assignment, downloadReport) tanpa test; tidak ada policy ISO terpusat | Belum dapat diverifikasi / belum sesuai |

### 5.2 Dokumen mutu

Dokumen internal dan eksternal memiliki register, unggah, unduh, arsip, validasi `code + revision` unik, dan auto-arsip revisi. Diuji oleh `IsoDocumentManagementTest` (4) dan `IsoExternalDocumentManagementTest` (3). Namun **status `berlaku` dipilih langsung saat unggah tanpa alur approval**, dan pusat dokumen hanya menyediakan tautan unduh: tidak ada penerima, tanggal, atau bukti distribusi dokumen. `IsoDocumentHubController` tidak memiliki test. Tabel `iso_documents` kosong pada snapshot.

### 5.3 Peralatan, kalibrasi, personel

Penilaian layak/kalibrasi diuji (`IsoEquipmentAssessmentTest`, 4 test), tetapi hanya untuk admin. Master peralatan, histori, dan pelatihan personel tidak memiliki test khusus. Arsip rekaman dan amandemen LHU tersedia sebagai tabel, tetapi kosong pada snapshot. Otorisasi ISO tersebar di `iso.position`, `role:admin`, dan `abort_unless` manual; tidak ada `Iso*Policy` terpusat.

---

## 6. Peta proses modul pendukung

| Modul | Proses utama | Pemulai | Output | Riwayat | Status |
| --- | --- | --- | --- | --- | --- |
| Dashboard | Agregasi metrik dan alert | Sistem, dibuka admin/petugas | Kartu, grafik, tautan tindak lanjut | Tidak ada (read-only) | Terverifikasi untuk akses/alert; angka tidak diassert |
| Reporting | Laporan umum 10 jenis + CSV/cetak | Admin | Laporan/ekspor | Tidak ada | Terimplementasi, belum terverifikasi fungsinya |
| User Management | Buat/update user, module grant, verifier | Admin | Akun + akses | `audit_logs` | Terverifikasi (`UserModuleAccessTest`) |
| Master Data | Kelola wilayah, komoditas, OPT, pestisida, dll. | Admin (role:admin) | Master aktif | Audit + validasi relasi | Terverifikasi sebagian; beberapa master tanpa test |
| Dokumentasi/Gallery | Entri sengaja nonaktif | — | — | — | Tidak tersedia |
| Settings | Profil, password, 2FA/passkey, tampilan | Pemilik akun | Perubahan akun | Audit/implem. Fortify | Profil/password terverifikasi; 2FA/passkey bergantung runtime |

---

## 7. Ringkasan status peta proses

| Kategori | Modul/Alur |
| --- | --- |
| **Terverifikasi untuk alur inti** | OPT rekap/pendataan/DPI/periode (create+verify); Brigade bantuan–BAST–stok–aset–penerimaan; sampel dan parameter laboratorium; kalibrasi peralatan; user access; profil/password |
| **Belum sesuai** | OPT/DPI tanpa cabang ditolak/revisi/batal/arsip dan tanpa audit pembuatan; daftar verifier DPI tidak konsisten; `ActivityDocumentation` status tanpa transisi dan tanpa koreksi; pengesahan LHU dapat dilewati; independence rule laboratorium; jalur ganda penyelesaian uji; auditor dapat mengaudit area sendiri; dokumen mutu tanpa approval/distribusi; NIP 6 akun sama |
| **Terimplementasi, belum terverifikasi** | Tolak/revisi permohonan dan revisi BAST di source/UI; pembatalan pengadaan/distribusi; edit & batal permohonan pasca-status; StockRequests, laporan umum, master tertentu, pusat dokumen ISO, personel/pelatihan, unduhan/arsip sebagian, 2FA/passkey |
| **Belum dapat diverifikasi** | NCR/arsip/QC/dokumen dengan data aktual kosong; jejak `audit_logs` hanya satu user; SOP organisasi yang tidak tersedia dalam artifact |
| **Tidak didukung** | Prototipe Pelaporan DPI & Serangan OPT, koreksi `ActivityDocumentation`, Gallery/Blog, registrasi aktif |

Peta ini menjadi dasar `WORKFLOW_VALIDATION_REPORT.md`. Detail pemilik aktivitas dan integrasi antarmodul menyusul pada dokumen terkait.
