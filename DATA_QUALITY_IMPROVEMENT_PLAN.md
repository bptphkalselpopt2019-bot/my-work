# Rencana Perbaikan Kualitas & Integritas Data Tahap 9.8

Tanggal: 24 November 2026  
Status: **Rencana. Tidak ada item yang diimplementasikan dalam Tahap 9.8.**  
Input: `DATA_ISSUE_REGISTER.md` (49 temuan: 4 Critical, 20 High, 21 Medium, 4 Low), `DATA_QUALITY_AUDIT.md`, `DATA_INTEGRITY_REPORT.md`, `DATABASE_RELATIONSHIP_AUDIT.md`, `DATA_VALIDATION_MATRIX.md`.

---

## 1. Prinsip eksekusi

1. **Keputusan pemilik proses sebelum kode.** Jika SOP/aturan belum ada, temuan tetap dicatat sebagai “perlu konfirmasi”; jangan mengarang formula atau status baru.
2. **Data historis tidak disentuh otomatis.** `verified_by`, `lhu_approved_by_personnel_id`, NIP, nomor, dan metadata lama tidak boleh diisi/diubah massal hanya agar tampak valid.
3. **Tidak ada penghapusan data atau file.** 70 PDF 0-byte, file public orphan, akun demo, dan master lama tetap dipertahankan sampai ada keputusan tertulis.
4. **Perbaikan mengikuti urutan dampak:** hentikan data yang salah/tidak tersimpan → tegakkan identitas & pengesahan → tutup jejak dan akses → konsistensi pelaporan → utang teknis.
5. **Gate regresi wajib stabil** sebelum klaim selesai: `php artisan test --compact` (baseline 208/206/2/2149), `npm test` 40/40, `npm run types:check`, `npm run build`. Gate pre-existing yang merah (`npm run check`, Pint, PHPStan) ditangani sebagai program terpisah.
6. **Lingkungan aman.** Semua pengujian memakai `APP_ENV=testing`, `DB_DATABASE=:memory:` sesuai `phpunit.xml`. Dilarang menjalankan seeder, `migrate:fresh`, atau query tulis pada database produksi sebagai pengujian.

---

## 2. Urutan perbaikan

### Fase 0 — Keputusan (blokir semua perubahan business logic)

| No | Keputusan yang dibutuhkan | Terkait | Output |
| ---: | --- | --- | --- |
| 1 | Status prototipe `/pelaporan-dpi` dan `/serangan-opt`: diaktifkan sebagai alur produksi atau diberi penanda demo dan dikeluarkan dari menu. | DQ-004 | Keputusan produk + gate test. |
| 2 | Jalur LHU yang sah: apakah `issueLhu()` dihapus/dibatasi hanya dari `menunggu_pengesahan_lhu`, atau jalur approval diubah. | DQ-002 | Diagram status + daftar field wajib. |
| 3 | Aturan independensi laboratorium/ISO: reviewer, verifikator, approver, preparer LHU, auditor internal. | DQ-006, DQ-026 | Matriks wewenang yang disetujui. |
| 4 | Identitas penanggung jawab: apakah NIP wajib unik dan bagaimana akun demo ditangani. | DQ-003 | Prosedur data, bukan penghapusan langsung. |
| 5 | Definisi data: periode I/II, target 15 hari, satuan hasil uji, dosis/satuan pestisida, valuasi stok, variabel QC, makna `unmet`, dan `usageByOpt`. | DQ-019, DQ-027, DQ-029, DQ-039, DQ-040 | Spesifikasi teknis yang ditandatangani. |
| 6 | Master kanonik untuk OPT/komoditas, pestisida/OPT, dan bahan aktif, termasuk kode unik dan sinkronisasi relasi. | DQ-008, DQ-045, DQ-046 | Keputusan sumber kebenaran + arbitrasi. |
| 7 | Kebijakan retensi/soft delete, audit log, hapus akun, dan file orphan. | DQ-007, DQ-015, DQ-018, DQ-030, DQ-042 | Kebijakan minimum lintas modul. |
| 8 | Kebijakan reservasi stok dan satuan permohonan Brigade. | DQ-031, DQ-032 | Alur prepare→reserve→issue + daftar satuan sah. |
| 9 | Admin bypass modul/jabatan ISO dan cakupan modul default petugas. | DQ-041 | Matriks wewenang yang disetujui. |
| 10 | Otorisasi per-record download bukti ISO serta checksum/disk/cleanup upload. | DQ-043, DQ-044 | Kebijakan akses file + standar integritas berkas. |
| 11 | Rekonsiliasi OPT area, mutasi master saat import, dan tipe luasan antar modul. | DQ-033–DQ-036, DQ-049 | Keputusan desain schema/validasi. |

**Gate Fase 0:** tidak ada kode/status/schema yang diubah sebelum sebelas keputusan tersebut didokumentasikan.

---

### Fase 1 — Hentikan risiko langsung (Critical)

| Urutan | Tindakan | Temuan | Gate sebelum selesai |
| ---: | --- | --- | --- |
| 1 | Putuskan status prototipe DPI/Serangan OPT; label “belum disimpan” sudah ada dan rekap nyata tersedia, jadi fokus pada kejelasan navigasi. | DQ-004 | Test alur simpan jika diaktifkan, atau test menu/tautan rekap jika dinonaktifkan; tidak ada klaim kehilangan data. |
| 2 | audit manual 3 laporan terverifikasi; tetapkan prosedur koreksi `verified_by` dan kelengkapan field. | DQ-001, DQ-005 | Rekonsiliasi beraudit; tidak ada overwrite massal; test verifikasi menolak data tanpa actor. |
| 3 | Samakan jalur penerbitan LHU dan wajibkan field approval sesuai keputusan Fase 0. | DQ-002 | Test negatif `issueLhu()` tanpa approval; test alur penuh dengan rekaman uji nyata. |
| 4 | Tegakkan keunikan/kejelasan NIP melalui prosedur data yang disetujui. | DQ-003 | Test validasi NIP + verifikasi audit trail setelah perubahan. |

---

### Fase 2 — Tutup kontrol inti (High)

| Urutan | Tindakan | Temuan | Gate |
| ---: | --- | --- | --- |
| 5 | Terapkan aturan independensi laboratorium/ISO yang sudah disetujui. | DQ-006, DQ-026 | Test reviewer ≠ penerima, verifikator ≠ analis, approver ≠ verifikator, approver LHU ≠ preparer, auditor ≠ PIC area sendiri. |
| 6 | Perbaiki audit trail: verifikasi dua akun, tambahkan log create/import OPT/DPI, hapus `StockRequests`, hapus profil, hapus percakapan AI, dan tetapkan format jejak minimum (actor/request id/role snapshot). | DQ-007 | `audit_logs` mencatat ≥2 `user_id` pada skenario uji; daftar aksi wajib log teruji. |
| 7 | Tetapkan sumber kebenaran master dan validasi arbitrasi. | DQ-008 | Test konsistensi daftar/ekspor/rekomendasi dari master kanonik. |
| 8 | Validasi filter laporan dan audit; samakan definisi periode. | DQ-009, DQ-021 | Test filter tanggal invalid ditolak; test 10 jenis laporan dengan data uji aman. |
| 9 | Samakan metrik dashboard dengan laporan detail; uji potensi double count `leftJoin` dan tentukan dasar valuasi stok. | DQ-010, DQ-037 | Angka dashboard = angka laporan pada fixture yang sama; kartu `low_stock` = daftar alert; dokumentasi valuasi disetujui. |
| 10 | Samakan akses DPI untuk daftar, ekspor, tahun, form, `previousReport()`, dan `assertNoLaterReport()`. | DQ-011 | Test verifier dapat melihat, mengekspor, dan merangkai urutan laporan sesuai wewenang yang disetujui. |
| 11 | Tambahkan koreksi dokumentasi kegiatan beraudit dan status yang disepakati. | DQ-012 | Test update + audit + pembatasan status. |
| 12 | Tetapkan approval dan bukti distribusi dokumen mutu. | DQ-013 | Test unggah tidak bisa langsung `berlaku` tanpa keputusan yang disepakati. |
| 13 | Uji seluruh cabang Brigade dan `StockRequests` yang sudah ada di kode. | DQ-014 | Feature test create/update/status/delete/cetak dan cabang tolak/revisi/batal/revisi BAST. |
| 14 | Perbaiki generator nomor, amandemen, arsip, dan kronologi ISO sesuai spesifikasi. | DQ-023–DQ-026 | Test konkurensi/format, multi-amandemen, urutan tanggal, dan actor/writer. |
| 15 | Tentukan dan terapkan kebijakan reservasi stok: siapa menulis `reserved_quantity`, kapan dilepaskan. | DQ-031 | Test dua `preparing` konkuren ditolak jika stok tidak cukup; test pelepasan setelah issue. |
| 16 | Validasi satuan dan quantity permohonan Brigade terhadap master produk dan kapasitas kolom. | DQ-032 | Test satuan mismatch ditolak; test quantity melebihi `decimal(14,2)` ditolak; test BAST/transaksi memakai satuan master. |
| 17 | Tinjau admin bypass middleware dan seragamkan hapus akun dengan guard relasi + audit. | DQ-041, DQ-042 | Test wewenang sesuai keputusan; test hapus profil dengan permohonan ditolak atau dinonaktifkan, bukan cascade. |
| 18 | Tambahkan otorisasi per-record pada download bukti ISO. | DQ-043 | Test personel di luar sampel audit ditolak; test peserta audit diizinkan. |
| 19 | Tetapkan checksum, disk privat, dan cleanup file lama Upload. | DQ-044 | Test checksum tersimpan; test file lama dihapus sesuai kebijakan; test akses publik ditolak. |
| 20 | Pindahkan log approve ke dalam transaksi dan lock transisi batal/update child Brigade. | DQ-038 | Test approve gagal ⇒ log tidak tertulis; test batal konkuren tidak mengubah status dua kali. |

---

### Fase 3 — Konsistensi data & metadata (Medium/Low)

| Urutan | Tindakan | Temuan | Gate |
| ---: | --- | --- | --- |
| 21 | Tentukan kebijakan delete/soft delete dan dampak FK `SET NULL`/`CASCADE`. | DQ-015 | Dokumentasi kebijakan + test penghapusan induk pada data uji. |
| 22 | Terapkan unique/validasi identitas dan sequence secara terpisah. | DQ-016 | Test NIP duplikat ditolak; test nomor tidak berulang saat konkurensi. |
| 23 | Konfirmasi operasional 45 tabel kosong dengan data uji aman. | DQ-017 | Laporan konfirmasi pemilik proses; tidak ada data produksi yang diisi. |
| 24 | Verifikasi kepemilikan 70 file 0-byte dan 1 file orphan; jangan hapus otomatis. | DQ-018 | Keputusan tertulis: arsipkan, hapus melalui prosedur, atau biarkan dengan penanda. |
| 25 | Dokumentasikan definisi periode/target/satuan/valuasi/QC/`unmet`/`usageByOpt`. | DQ-019, DQ-027, DQ-029, DQ-039, DQ-040 | Spesifikasi teknis disetujui; test mengikuti spesifikasi, bukan sebaliknya. |
| 26 | Evaluasi `CHECK` DB / validasi impor status. | DQ-020 | Test impor status di luar enum ditolak. |
| 27 | Tentukan perlakuan update draft ISO agar turunan tidak hilang tanpa jejak. | DQ-028 | Test update draft + event/log turunan. |
| 28 | Validasi filter tanggal audit dan kelengkapan metadata minimum. | DQ-021, DQ-022 | Test filter + daftar field wajib disetujui. |
| 29 | Evaluasi kebutuhan tamper-evident audit log. | DQ-030 | Keputusan tertulis; jangan menambah hash/chain tanpa kebutuhan. |
| 30 | Samakan batas import OPT dengan form dan kapasitas `decimal(12,2)`; samakan kontrak null/0 OPT area. | DQ-033, DQ-034 | Test import nilai batas ditolak; test detail/ekspor menampilkan representasi yang disepakati. |
| 31 | Tentukan apakah OPT area perlu rekonsiliasi dan apakah import boleh memutasi master. | DQ-035, DQ-036 | Keputusan tertulis + test sesuai desain; jangan menambah rumus baru. |
| 32 | Tetapkan kunci master unik, sinkronisasi `komoditas_opt`, dan tipe luasan yang seragam. | DQ-045, DQ-046, DQ-049 | Test duplikat kode ditolak; test relasi stale dibersihkan; test tipe luasan konsisten. |
| 33 | Uji unique parameter ISO dengan `iso_sample_id` NULL dan kondisi migrasi ledger sebelum eksekusi. | DQ-047, DQ-048 | Test duplikat NULL ditolak; migrasi dijalankan hanya pada cadangan dengan data terverifikasi. |

---

## 3. Analisis dampak perubahan (wajib sebelum implementasi)

Setiap perbaikan Fase 1–3 wajib mengisi matriks ringkas berikut:

| Pertanyaan | Yang harus dijawab |
| --- | --- |
| Status/data apa yang berubah? | Sebut field, tabel, dan nilai lama/baru. |
| Siapa actor yang diizinkan? | Role/modul/jabatan dan sumber keputusan. |
| Apakah data historis ikut berubah? | Jika ya, berhenti dan minta prosedur data terpisah. |
| Apakah audit trail ditulis? | Nama event, actor, old/new values. |
| Apakah ada hard delete/cascade? | Jika ya, sebut mekanisme pengaman. |
| Apakah ada pengaruh ke dashboard/ekspor? | Sebut halaman dan angka yang terdampak. |
| Test apa yang membuktikan? | Nama test negatif dan positif. |
| Bagaimana rollback? | Cadangkan artifact yang diubah; jangan hapus data pengguna. |

---

## 4. Gate kualitas Keseluruhan

| Gate | Baseline | Syarat selesai |
| --- | --- | --- |
| PHPUnit | 208 test, 206 lolos, 2 skipped, 2149 assertion | Minimal tetap lolos; skipped ditinjau sesuai keputusan registrasi. |
| Vitest | 40/40 | Tetap lolos. |
| TypeScript | lolos | Tetap lolos. |
| Build | sukses, 3272 modul | Tetap sukses. |
| `npm run check` | 95 file formatting merah | Program P3 terpisah; tidak boleh menutup temuan 9.8. |
| Pint / PHPStan | gagal / 1199 findings | Program P3 terpisah. |
| Preview tooling | error `innerText`/`ownerDocument` pre-existing | Bukan bukti proses; ditangani terpisah. |

**Definisi selesai 9.8:** seluruh temuan Critical dan High memiliki keputusan pemilik proses, perbaikan yang disetujui, test pendukung, dan tidak menurunkan gate regresi. Temuan Medium/Low minimal memiliki keputusan tertulis dan pemilik.

---

## 5. Yang dilarang sebagai “perbaikan cepat”

- Mengubah `verified_by` atau approval LHU historis tanpa prosedur data beraudit.
- Menjalankan seeder yang dapat menimpa upload/master.
- Menghapus 70 file 0-byte, file orphan, akun demo, atau master lama sebelum konfirmasi.
- Menambah status, formula intensitas, z-score, atau aturan independensi baru tanpa SOP.
- Mengubah data produksi agar laporan/dashboard tampak cocok.
- Menghapus prototipe sebelum keputusan produk Fase 0.
- Menjalankan migrasi rekonsiliasi ledger pada produksi sebelum saldo/mutasi existing diverifikasi dengan cadangan.
- Menghapus akun melalui profil tanpa guard relasi dan audit, atau mengubah `reserved_quantity` langsung di data produksi.
- Menyatakan aplikasi production-ready sebelum Fase 1–2 selesai dan gate stabil.

---

## 6. Hubungan dengan dokumen sebelumnya

| Dokumen | Hubungan |
| --- | --- |
| `PRIORITY_IMPROVEMENT_LIST.md` (9.6) | DQ-001/003/004 = P0-2/3/1; DQ-007/008 = P1-7/8. |
| `BUSINESS_PROCESS_IMPROVEMENT_LIST.md` (9.7) | DQ-001–014 memperdalam BP-01–BP-16 dengan bukti data/validasi. |
| `SYSTEM_AUDIT_REPORT.md`, `FEATURE_GAP_ANALYSIS.md` | Baseline kondisi teknis dan gap fitur; tidak diubah oleh audit 9.8. |
| `phpunit.xml` | Menjamin pengujian memakai database in-memory, aman untuk produksi. |

Rencana ini adalah **rekomendasi urutan**, bukan izin eksekusi. Semua perubahan tetap memerlukan evaluasi dan persetujuan terpisah.
