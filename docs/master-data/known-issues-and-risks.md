# Known Issues & Risks — Master Data

Daftar ini hanya memuat masalah yang masih terbuka pada akhir Tahap 9.8E.7. Masalah yang sudah diperbaiki dan terverifikasi (F-1, F-2, F-3, F-8) tidak diulang di sini. Status akhir proyek ditetapkan **COMPLETED WITH WARNINGS**, bukan COMPLETED.

## 1. Risiko tinggi

| ID | Masalah | Status | Bukti | Dampak | Rekomendasi |
|---|---|---|---|---|---|
| R-01 | Restore produksi belum pernah diuji | UNVERIFIED | `ADMIN_GUIDE.md:99`; `DEPLOYMENT_CHECKLIST.md:119`; `TAHAP9_TEST_REPORT.md:82` | Prosedur backup tidak terbukti pulih di produksi | Latihan restore pada salinan produksi dengan checklist tertandatangani |
| R-02 | Tidak ada scheduled backup | UNVERIFIED / GAP | `ADMIN_GUIDE.md:98`; `DEPLOYMENT_CHECKLIST.md:92`; `storage/backups/` kosong saat dicek | Backup bergantung pada tindakan manual | Jadwalkan backup otomatis + retensi + notifikasi |
| R-03 | Arbitrase canonical lama/baru belum diputuskan | WARNING | `MASTER_DATA_RELATIONSHIP.md:3,42-50`; E4 report `:56` | Dua jalur tulis dapat divergen | Putuskan canonical per pasangan sebelum refactoring |
| R-04 | Status produksi tidak diverifikasi | UNVERIFIED | E7 hanya membaca DB lokal/snapshot | Angka lokal tidak merepresentasikan produksi | Audit produksi read-only dengan jendela maintenance |

## 2. Risiko menengah

| ID | Masalah | Status | Bukti | Dampak | Rekomendasi |
|---|---|---|---|---|---|
| R-05 | F-4/F-5: master nonaktif muncul di lookup/filter | ACCEPTED POLICY | E5 report `:122-123,165` | Pilihan lama tampak aktif bagi pengguna | Beri label "nonaktif" di UI bila diperlukan; jangan hapus kebijakan tanpa keputusan produk |
| R-06 | F-10: tidak ada active-or-current pada edit ISO request dan dokumentasi | WARNING | E5 report `:72,80,128` | Edit transaksi lama bisa menolak master yang sedang dipakai | Terapkan pola active-or-current seperti OPT area |
| R-07 | `work_units` 0 baris dan hanya tautan UI | WARNING | E4 report `:38`; E5 `:128`; grep `work_unit_id` kosong | Modul yang menampilkan unit kerja tidak memiliki data nyata | Isi dari sumber resmi yang disetujui; jangan pakai data perkiraan |
| R-08 | Denormalisasi wilayah dan unit masih teks | WARNING | `DATA_QUALITY_AUDIT.md:143-145`; `MASTER_DATA_REQUIREMENT.md:66,144-145` | Perubahan master tidak sinkron ke histori | Backfill terkontrol ke FK setelah validasi pemilik data |
| R-09 | `iso_reagents` kosong pada snapshot; LHU tidak wajib approve | WARNING | `CROSS_MODULE_INTEGRATION_REPORT.md:30-31,35,61` | Rekaman uji tidak lengkap secara proses | Tentukan kebijakan approval dan isi katalog reagen |
| R-10 | Permohonan stok hanya `exists:pesticides,id`, tanpa filter aktif | WARNING | E5 report `:75-76` | Pestisida nonaktif bisa dipilih pada permohonan baru | Samakan dengan aturan pengadaan (active-only) |
| R-11 | `audit_logs` tanpa indeks; p95 31,8 ms pada 2700 log | WARNING | E6 report `:73-80` | Query riwayat melakukan full scan | Tambah indeks pada kolom filter yang dipakai, dengan uji regresi |
| R-12 | Query berulang tetap pada dashboard dan simpan OPT | WARNING | E6 report `:73-80` | Biaya query konstan, bukan N+1 | Optimasi hanya bila ada bukti masalah produksi |
| R-13 | Batas skala lingkungan uji | WARNING | E6 report `:188` | Tidak ada bukti performa pada volume produksi | Uji beban pada dataset seukuran produksi |
| R-14 | 49 temuan DQ-001…DQ-049 belum diperbaiki | WARNING | `DATA_ISSUE_REGISTER.md:4-6,109-114` | Kualitas data menyeluruh belum production-ready | Prioritaskan Critical/High dengan persetujuan produk |
| R-15 | DI-01…DI-20 dan temuan DR masih terbuka | WARNING | `DATA_INTEGRITY_REPORT.md:194-213`; `DATABASE_RELATIONSHIP_AUDIT.md:140-150` | Catatan integritas historis belum tertutup | Tinjau per temuan; jangan hapus data historis |
| R-22 | Form generik pestisida tidak mengekspos field/relasi yang diterima API | WARNING | `MasterResource.php:306-336` vs `config/master-data.ts:402-455` | Data pendaftaran dan relasi hanya bisa diisi lewat form legacy atau API langsung | Samakan config form dengan aturan API setelah persetujuan produk |
| R-23 | Pemeriksaan hapus dan validasi jalur legacy lebih sempit dari API generik | WARNING | `PesticideController.php:226-247,344-350`; `OptTargetController.php:149-169` vs `MasterResource.php:709-749` | Hasil hapus/validasi bisa berbeda tergantung jalur | Satukan aturan blocker/validasi atau dokumentasikan perbedaan di UI |
| R-24 | Dokumen lama menyebut 8 route/4 endpoint dan hanya 3 resource API | INFO / STALE | `MASTER_DATA_9.8C_REPORT.md:21,72,78-80`; `API_INTEGRATION.md:12,180` | Pembaca bisa mengira API belum lengkap | Tandai sebagai arsip Tahap 7/9.8C; rujuk docs/master-data untuk kondisi aktual |

## 3. Risiko rendah / pencatatan

| ID | Masalah | Status | Bukti |
|---|---|---|---|
| R-16 | Pint baseline merah tidak diperbaiki | NOT APPLICABLE (bukan gate E7) | E6 report |
| R-17 | Workspace bukan Git repository; perubahan uncommitted | INFO | E4 report `:97` |
| R-18 | Hash `database.sqlite` berubah karena sesi/cache DB di environment `local` | INFO / RISIKO REPRODUKSI | `SESSION_DRIVER=database`, `CACHE_STORE=database`; `sim_bpt_9e7_evidence\inspect_db_activity.php` |
| R-19 | Restore drill khusus backup E4 tidak ada artefak log | UNVERIFIED | Hanya kebijakan rollback di E4 report `:32,90` |
| R-20 | Dokumen pendukung 9.8B, 9.8D, 9.8E.3 tidak ditemukan | UNVERIFIED | Inventori dokumen root |
| R-21 | `gallery.index` disabled, BrigadeServices/Serangan OPT prototype, registrasi Fortify disabled, distribusi dokumen ISO tidak dimodelkan | INFO / DEBT | `CROSS_MODULE_INTEGRATION_REPORT.md:34,40-43,58,62,80-81`; `routes/web.php:62-64,701-704` |

## 4. Catatan hash database E7

Hash `database/database.sqlite` pada akhir E6 adalah `6b9ecdf74e67af81ef6a3403a39597ea2bc41df0e8094f847748e567b40f0369`. Selama E7, file berubah menjadi `e1b4d1a6...` lalu `b4205293...` pada 13:29 dan 13:31. Penyebab yang terverifikasi: environment `local` memakai `SESSION_DRIVER=database` dan `CACHE_STORE=database`, sehingga tabel `sessions` (9 baris) dan `cache` (12 baris) ditulis oleh aktivitas aplikasi lokal. Audit read-only E7 tidak menjalankan migrasi/DML.

Verifikasi ulang tetap menunjukkan `integrity_check ok`, `foreign_key_check_rows 0`, `tables_checked 82`, `mismatches []`, `master_duplicates []`. Jadi ini adalah risiko reproducibility hash, bukan FAIL integritas. Hash E6 tidak boleh dipakai sebagai hash current DB tanpa verifikasi ulang.

## 5. Yang tidak termasuk known issue

- F-1/F-2/F-3/F-8: diperbaiki dan terverifikasi pada E5.
- 2 log polimorfik invalid `audit_logs.id=109,110`: dipertahankan sesuai keputusan produk, bukan FAIL.
- `pestisida_opt` canonical dan tidak di-merge otomatis: sesuai keputusan produk.
- `M2` sebagai master `m²`, `HA` sebagai master `Ha`: sesuai keputusan produk.
- Dual-write `unit` / `measurement_unit_id`: disengaja dipertahankan.

## 6. Kesimpulan

Tidak ada FAIL kritis baru pada 9.8E.7. Semua masalah di atas sudah terdokumentasi dan menjadi dasar rekomendasi tindak lanjut. Karena masalah menengah/tinggi masih terbuka, status akhir tidak boleh dinyatakan `COMPLETED`.
