# Rencana Implementasi Master Data — SIM-BPT (Tahap 9.8A)

Dokumen ini adalah **rencana**, bukan izin implementasi. Sesuai ketentuan 9.8A, tidak ada perubahan kode, skema, migrasi, data produksi, atau konfigurasi sebelum persetujuan eksplisit. Rencana ini mengacu pada lima dokumen lain: `MASTER_DATA_REQUIREMENT.md`, `MASTER_DATA_CATALOG.md`, `MASTER_DATA_RELATIONSHIP.md`, `MASTER_DATA_DATABASE_DESIGN.md`, dan `MASTER_DATA_ACCESS_MATRIX.md`.

## 1. Tujuan rencana

- Menyediakan urutan kerja yang aman dan dapat dibatalkan.
- Mengutamakan perbaikan yang **lintas modul** daripada perbaikan lokal satu halaman.
- Menjaga data historis dan transaksi tetap utuh.
- Menyiapkan gate regresi dan persetujuan yang jelas sebelum setiap fase.

## 2. Fase implementasi (usulan)

### Fase 0 — Persetujuan dan pembekuan ruang lingkup

| Aktivitas | Hasil | Gate |
|---|---|---|
| Tinjau enam dokumen 9.8A | Keputusan tertulis atas rancangan | Semua dokumen saling konsisten |
| Tentukan master kanonik untuk tiga pasang koeksistensi | Keputusan arbitrasi | Tidak ada tabel lama dihapus sebelum migrasi disetujui |
| Tetapkan format kode dan sumber referensi | Daftar kode resmi | Item tanpa sumber tetap berstatus perlu konfirmasi |
| Tetapkan makna `module:master_data` dan batas admin/PJ ISO | Keputusan akses | Sesuai `MASTER_DATA_ACCESS_MATRIX.md` |
| Tetapkan format actor & alasan audit | Spesifikasi audit | DQ-001/DQ-007 memiliki prosedur |

**Tidak ada perubahan teknis pada Fase 0.**

### Fase 1 — Fondasi tata kelola (P0)

| Prioritas | Aktivitas | Modul terdampak | Ketergantungan |
|---|---|---|---|
| P0-1 | Audit wajib untuk setiap perubahan master; actor berasal dari auth, bukan hardcoded | Semua modul | Fase 0; DQ-007 |
| P0-2 | Validasi satuan permohonan terhadap `pesticides.unit` dan batas presisi quantity | Brigade, MasterData, stok | DQ-032 |
| P0-3 | Cegah nonaktif/hapus master yang masih direferensikan transaksi aktif | Semua modul | DQ-015, DQ-046 |
| P0-4 | Pisahkan hak antara mengelola status master dan menjalankan verifikasi laporan | OPT, DPI, User | DQ-001, `can_verify_reports()` |
| P0-5 | Kebijakan impor Opt Area: apakah boleh membuat/mengaktifkan master; bila boleh, wajib beraudit | OptArea, MasterData | DQ-036 |

### Fase 2 — Kode dan identitas master (P0/P1)

| Prioritas | Aktivitas | Modul terdampak | Ketergantungan |
|---|---|---|---|
| P0-6 | Putuskan dan terapkan format kode unik `commodities.code`, `opt_targets.code` setelah cleanup | MasterData, OPT, impor | DB-01/DB-02; DQ-045 |
| P0-7 | Sumber kebenaran tunggal untuk tiga pasang master lama/baru dengan sinkronisasi dua arah beraudit | MasterData, OPT, pestisida | DQ-008, DQ-046, DR-01/DR-02 |
| P1-1 | Jadikan referensi satuan luas, periode/bulan, dan kategori sebagai master/konstanta tunggal yang dipakai semua modul | OPT, DPI, OptArea, dashboard | Perlu konfirmasi sumber |
| P1-2 | Validasi `kode_kabupaten`/`event_code` terhadap referensi atau tetapkan sebagai atribut transaksi dengan format tervalidasi | OptArea, DPI | Perlu konfirmasi |
| P1-3 | Strategi penomoran `PU`/`SMP`/`LHU` yang aman konkurensi | Lab, ISO | DQ-023, DB-07 |

### Fase 3 — Konsolidasi Laboratorium, ISO, dan UI (P1)

| Prioritas | Aktivitas | Modul terdampak | Ketergantungan |
|---|---|---|---|
| P1-4 | Master metode uji, parameter, reagen, satuan hasil dengan sumber resmi yang ditunjuk | Lab, ISO | Perlu konfirmasi SOP |
| P1-5 | Master personel/posisi/peralatan ISO dengan identitas unik (`employee_number`, bukan NIP) | ISO, Lab, User | DQ-003, DQ-006 |
| P1-6 | Aturan independensi dan kriteria “layak” alat sesuai SOP yang disetujui | ISO, Lab | Perlu konfirmasi |
| P1-7 | Dashboard Master Data, daftar, detail, tambah/edit, riwayat, status, pencarian/filter memakai komponen existing | MasterData, semua modul | Fase 1–2; `DESIGN_SYSTEM.md` |
| P1-8 | Konsistensi kontrak impor/ekspor bila format master berubah | OPT, DPI, OptArea | Hindari perubahan data historis |
| P1-9 | Referensi lokasi penyimpanan, jenis aset, dan wilayah pada permohonan/user | Brigade, MasterData, OPT | Daftar resmi tersedia (DR-09, DR-10) |
| P1-10 | Jadikan metode/parameter uji dan satuan hasil sebagai master yang dirujuk FK | Lab, ISO, LHU | Sumber metode disetujui (DR-08) |
| P1-11 | Samakan klasifikasi temuan/NCR dan matriks transisi status Brigade/Lab/ISO | ISO, Brigade, Lab | Keputusan pemilik proses |

### Fase 4 — Gate regresi dan produksionalisasi

| Aktivitas | Gate |
|---|---|
| Jalankan baseline regresi | `php artisan test --compact` → 208 test / 206 lolos / 2 skipped / 2149 assertions |
| Jalankan test frontend | `npm test` → 40/40 |
| Cek tipe & build | `npm run types:check` lolos; `npm run build` sukses (baseline 3272 modul) |
| Cek rute | `php artisan route:list` → 340 route (baseline) |
| Verifikasi integritas DB | `PRAGMA foreign_key_check` = 0; FK tidak berubah tanpa migrasi disetujui |
| Verifikasi audit | Uji dua akun menghasilkan actor berbeda di `audit_logs` |
| Verifikasi data historis | Tidak ada data transaksi lama yang berubah hanya karena format baru |

Gate pre-existing yang **merah** dan bukan penghalang rancangan ini, tetapi harus dicatat: `npm run check` (95 file formatting), Pint gagal, PHPStan 1199 findings. Perbaikan gate tersebut bukan bagian 9.8A.

## 3. Prioritas lintas modul

| Peringkat | Masalah | Modul yang terdampak | Mengapa didahulukan | Status |
|---|---|---|---|---|
| 1 | Master lama/baru tanpa sumber kebenaran | MasterData, OPT, pestisida, referensi | Menyebabkan daftar/rekomendasi berbeda lintas halaman | Terbukti (DQ-008) |
| 2 | Kode master tidak unik/ nullable | MasterData, impor, OPT | Merusak kunci bisnis dan impor | Terbukti (DQ-045) |
| 3 | Actor audit tidak dapat dipercaya | Semua modul | Menghalangi semua perbaikan tata kelola | Terbukti (DQ-007) |
| 4 | Satuan & quantity tidak tervalidasi | Brigade, stok, BAST, pelaporan | Kesalahan merambat ke banyak tabel | Terbukti (DQ-032) |
| 5 | Impor memutasi master tanpa audit | OptArea, MasterData | Master berubah di luar kendali | Terbukti (DQ-036) |
| 6 | Penomoran konkurensi | Lab, ISO | Transaksi bisa gagal saat bersamaan | Potensial (DQ-023) |
| 7 | Identitas personel/NIP duplikat | ISO, Lab, User, tanda tangan | Penanggung jawab tidak dapat dibedakan | Terbukti (DQ-003) |
| 8 | Enum statis tersebar | Semua modul | Konsistensi sulit, tetapi dampaknya lebih lambat | Terbukti/Perlu konfirmasi |
| 9 | Tanggal berlaku & histori master | Semua modul | Baru diperlukan setelah master kanonik disepakati | Perlu konfirmasi |
| 10 | Metode/parameter uji masih teks, bukan FK | Lab, ISO, LHU | Master metode tidak menjadi sumber kebenaran | Terbukti (DR-08) |
| 11 | Wilayah teks pada user & permohonan | Brigade, OPT, dashboard | Rekap wilayah bisa berbeda dari `regions` | Terbukti (DR-09) |
| 12 | Format penomoran tidak seragam | Brigade, Lab, ISO, aset | Nomor tidak mengikuti tanggal dokumen; konkurensi gagal | Perlu konfirmasi (DR-13) |
| 13 | Kriteria layak alat & QC/z-score belum bersumber | ISO, Lab, mutu | Penilaian tidak dapat diaudit | Perlu konfirmasi |
| 14 | Klasifikasi temuan/NCR tidak konsisten | ISO, audit mutu | Pelaporan audit ambigu | Perlu konfirmasi |

## 4. Daftar risiko teknis

| ID | Risiko | Dampak | Mitigasi rancangan | Status |
|---|---|---|---|---|
| RT-01 | Unique index pada `code` gagal karena data kosong/duplikat | Migrasi gagal, impor lama ditolak | Cleanup + backfill beraudit sebelum constraint; uji di lingkungan uji | Terbukti (DQ-045) |
| RT-02 | Sinkronisasi dua arah master lama/baru tidak lengkap | Data tetap divergen | Tentukan master kanonik dan daftar field yang disinkronkan; audit setiap sinkronisasi | Terbukti (DQ-008) |
| RT-03 | Import Opt Area menimpa master yang sudah dikurasi | Master berubah tanpa persetujuan | Pisahkan pencocokan master dari pembuatan; minta keputusan kebijakan | Terbukti (DQ-036) |
| RT-04 | Perubahan satuan merusak rekap historis | Angka lama berubah makna | Validasi hanya input baru; jangan konversi data historis | Terbukti (DQ-032) |
| RT-05 | Generator nomor gagal saat konkuren | Transaksi Lab/ISO gagal | Sequence/lock/retry yang disetujui; uji konkurensi aman | Potensial (DQ-023) |
| RT-06 | Unique dengan `NULL` tidak berfungsi pada parameter uji | Duplikat parameter tanpa sampel | Uji perilaku RDBMS; tentukan sentinel atau partial index | Perlu konfirmasi (DQ-048) |
| RT-07 | `SET NULL` pada `verified_by` menghilangkan actor | Jejak audit putus | Larang pengisian otomatis; actor wajib nyata saat verifikasi | Terbukti (DQ-001) |
| RT-08 | Tidak ada soft delete | Riwayat bisa hilang saat hard delete | Pakai `AuditLogger` dan tabel event; tentukan retensi sebelum menambah endpoint hapus | Terbukti (DQ-015) |
| RT-09 | Guard `role:admin` vs `module:master_data` membingungkan | Akses PJ tidak berfungsi atau terlalu luas | Putuskan makna sebelum mengubah route | Perlu konfirmasi (AM-01) |
| RT-10 | Perubahan kontrak impor/ekspor | File lama tidak dapat diimpor | Versi kontrak baru, kompatibel dengan header lama | Perlu konfirmasi |
| RT-11 | Standar eksternal tidak tersedia di repo | Referensi dibuat dari asumsi | Minta dokumen resmi dari pemilik proses; tandai K sampai tersedia | Perlu konfirmasi |
| RT-12 | API layer/Inertia campuran | Endpoint master tidak konsisten | Pakai pola Inertia/Wayfinder existing; API layer additif | Perlu konfirmasi |
| RT-13 | Backfill teks `test_method`/`parameter_name` ke FK master gagal | Master metode/parameter tetap tidak terpakai | Pendingkan perubahan sampai sumber metode disetujui; jangan menebak mapping | Terbukti (DR-08) |
| RT-14 | Wilayah teks pada user/permohonan tidak cocok dengan `regions` | Rekap wilayah salah | Validasi input baru; koreksi lama beraudit | Terbukti (DR-09) |
| RT-15 | `storage_location`/`asset_type` belum memiliki daftar resmi | Master gudang/aset dibuat dari asumsi | Kumpulkan daftar dari pemilik proses sebelum referensi | Perlu konfirmasi |
| RT-16 | Ambang SLA 7/14/30/90 hari dijadikan standar tanpa SOP | Notifikasi dan penilaian salah | Tandai perlu konfirmasi; jangan mengubah angka historis | Perlu konfirmasi |
| RT-17 | Surat tugas audit mengulang data personel | Jabatan/employee number stale | Rujuk ke master personel setelah identitas unik tersedia | Terbukti (DR-12) |

## 5. Keterkaitan dengan tahap sebelumnya

| Sumber | Hubungan dengan 9.8A |
|---|---|
| `PRIORITY_IMPROVEMENT_LIST.md` (9.6) | P0/P1 tetap menjadi prasyarat produksi; Master Data tidak boleh menutup temuan tersebut |
| `BUSINESS_PROCESS_IMPROVEMENT_LIST.md` (9.7) | BP-16/BP-21/BP-25 berkaitan dengan master, migrasi, dan skema luasan |
| `DATA_ISSUE_REGISTER.md` (9.8) | DQ-001, -002, -003, -006, -007, -008, -015, -019, -020, -023, -027, -031, -032, -036, -045, -046, -048 menjadi dasar prioritas |
| `DATABASE_RELATIONSHIP_AUDIT.md` | DR-04/DR-09 menjadi dasar arbitrasi dan kunci bisnis |
| `DESIGN_SYSTEM.md`, `API_INTEGRATION.md`, `ADMIN_GUIDE.md` | Menjaga rancangan tetap pada komponen, API, dan peran yang ada |

## 6. Persetujuan yang dibutuhkan sebelum Fase 1

1. Enam dokumen 9.8A disetujui sebagai rancangan.
2. Master kanonik untuk tiga pasang koeksistensi diputuskan.
3. Format kode dan sumber referensi resmi disediakan pemilik proses.
4. Kebijakan akses `module:master_data` dan batas PJ ISO diputuskan.
5. Format audit actor/alasan disetujui.
6. Kebijakan impor terhadap master diputuskan.
7. Rencana backfill/koreksi disetujui sebagai prosedur beraudit.
8. Lingkungan uji disiapkan untuk DQ-023 dan DQ-048; produksi tetap read-only.
9. Format resmi seluruh nomor dokumen dan apakah tahun mengikuti tanggal dokumen diputuskan.
10. Kriteria layak alat, interval kalibrasi, interpretasi z-score, dan kriteria penerimaan hasil uji disediakan pemilik proses.
11. Klasifikasi temuan/NCR dan definisi jenis audit disepakati.
12. Daftar satuan, lokasi penyimpanan, dan jenis aset yang diizinkan disediakan pemilik proses.
13. Matriks transisi status dan pelaku untuk Brigade, Laboratorium, dan ISO disetujui.

## 7. Larangan selama tahap ini

- Tidak menjalankan migrasi, seeder, `migrate:fresh`, atau query tulis pada `database/database.sqlite`.
- Tidak menghapus tabel/kolom existing, termasuk master lama dan field teks legacy.
- Tidak mengubah data transaksi atau data historis hanya untuk format baru.
- Tidak membuat master baru dari asumsi atau dari opsi statis tanpa sumber resmi.
- Tidak menurunkan guard `role:admin` atau menambah permission baru tanpa keputusan.
- Tidak menghapus 70 PDF 0-byte, file orphan, akun demo, atau master lama tanpa konfirmasi pemilik.

## 8. Status akhir tahap

Rancangan 9.8A dinyatakan selesai bila:

- enam dokumen hadir dan konsisten;
- seluruh item tanpa dasar resmi berstatus **Perlu konfirmasi**;
- prioritas dan risiko teknis tercantum;
- tidak ada perubahan kode/DB;
- persetujuan tertulis menjadi pintu masuk Fase 1.

Sampai persetujuan tersebut ada, aplikasi tetap **belum production-ready** dan tidak ada implementasi Master Data yang dijalankan.
