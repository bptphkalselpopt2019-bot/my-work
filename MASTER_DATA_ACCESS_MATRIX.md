# Matriks Hak Akses Master Data — SIM-BPT (Tahap 9.8A)

Dokumen ini merancang hak akses Master Data berdasarkan **mekanisme autentikasi/otorisasi yang benar-benar ada**, bukan sistem permission baru. Status rancangan: **usulan, belum diimplementasikan**. Tidak ada perubahan route, middleware, policy, atau data pengguna pada tahap ini.

Legenda status bukti: **T** = Terbukti dari kode/skema; **P** = Potensial/tergantung konfigurasi; **K** = Perlu konfirmasi.

## 1. Mekanisme otorisasi existing

| Mekanisme | Implementasi | Bukti | Status |
|---|---|---|---|
| Autentikasi & verifikasi email | Group `auth,verified` untuk seluruh route bisnis | `routes/web.php:53` | T |
| Paksa ganti password | `EnsurePasswordChanged` di web group; produksi + `must_change_password` | `bootstrap/app.php:26-31` | T |
| Role admin | `EnsureRole`: cek `is_active` dan role tepat; `role:admin` | `app/Http/Middleware/EnsureRole.php:15-23`; `routes/web.php:469-668` | T |
| Akses modul | `EnsureModuleAccess`: admin lolos; petugas harus memiliki salah satu modul di `users.access_modules` | `app/Http/Middleware/EnsureModuleAccess.php:15-23`; `app/Models/User.php:75-77`; `routes/web.php:56,59,62` | T |
| Posisi ISO | `EnsureIsoPersonnelPosition`: admin lolos; non-admin harus aktif, punya akses `iso`, dan `IsoPersonnel` aktif dengan posisi sesuai argumen | `app/Http/Middleware/EnsureIsoPersonnelPosition.php:16-35`; `routes/web.php:204,284-453` | T |
| Izin verifikasi laporan | `User::canVerifyReports()`; admin atau petugas dengan module `reporting` + `can_verify_reports`; tidak boleh verifikasi laporan sendiri; urutan status dan `lockForUpdate` | `app/Models/User.php:80-83`; `app/Http/Controllers/ReportVerificationController.php:15-80`; `app/Http/Controllers/UserController.php:193-203` | T |
| Policy resource | `PesticideRequestPolicy`, `DistributionPolicy`, `BastDocumentPolicy` | `app/Policies/*.php`; `app/Http/Controllers/PesticideRequestController.php:127,188,207,253,269,280`; `BastController.php:52,69,85,146,203,250`; `DistributionController.php:68` | T |
| Master Data CRUD | Berada di grup `role:admin`, bukan `module:master_data` | `routes/web.php:531-592` | T |
| Modul `master_data` | Tercantum di `User::ACCESS_MODULES`, navigasi, dan route-map | `app/Models/User.php:57-62`; `resources/js/config/navigation.ts:339-387`; `resources/js/config/route-map.ts:534-562` | T, makna K |
| Tabel `roles` | Ada di skema, belum ditemukan model/CRUD/relasi aktif | `database/migrations/2026_11_04_000001_create_sim_bpt_tables.php:11-17` | K |

**Keputusan rancangan:** memakai `role:admin`, `module:`, `iso.position:`, dan `can_verify_reports()` apa adanya. Tidak menambah permission granuler, tabel permission, atau `Role` model baru tanpa persetujuan.

## 2. Definisi peran usulan

| Peran | Definisi berdasarkan sistem existing | Cakupan Master Data usulan | Status |
|---|---|---|---|
| Administrator | `users.role = 'admin'` dan aktif; lolos semua grup `role:admin` | Kelola seluruh 8 kelompok: tambah, ubah, nonaktifkan, aktifkan kembali, lihat riwayat, impor master, dan menetapkan sumber referensi | T untuk identitas; P untuk cakupan penuh |
| Penanggung jawab modul | Petugas dengan `access_modules` sesuai domain; untuk ISO juga harus `IsoPersonnel` aktif dan posisi cocok | Kelola master dalam domainnya saja; tidak dapat mengubah master lintas domain; tidak dapat menghapus master yang dipakai transaksi | P, perlu konfirmasi |
| Pengguna | Petugas dengan akses modul tempat master dipakai; tanpa tanggung jawab tata kelola | Read-only: memilih master aktif pada form/filter; melihat detail dan riwayat; tidak dapat membuat/ mengubah/ menonaktifkan master | T untuk pola read-only referensi; P untuk penegakan seragam |

Catatan penting: saat ini **semua** CRUD Master Data berada di `role:admin` (`routes/web.php:531-592`). Memberi akses tulis kepada penanggung jawab modul adalah **perubahan kebijakan** yang harus disetujui; rancangan tidak mengubahnya sekarang.

## 3. Matriks akses per kelompok master

Singkatan: **A** = Administrator; **PJ** = Penanggung jawab modul; **U** = Pengguna; **✓** = diizinkan; **—** = tidak diizinkan; **R** = read-only; **K** = perlu konfirmasi.

| Kelompok | Contoh master existing | A: lihat | A: tambah/ubah | A: aktif/nonaktif | A: riwayat | PJ: lihat | PJ: tambah/ubah | PJ: aktif/nonaktif | U: lihat | U: tulis |
|---|---|---|---|---|---|---|---|---|---|---|
| Pertanian | `commodities`, `commodity_pesticide`, `group_name`, `sub_category` | ✓ | ✓ | ✓ | ✓ | R | K | — | R | — |
| OPT | `opt_targets`, `komoditas_opt`, `opt_target_pesticide`, tipe OPT | ✓ | ✓ | ✓ | ✓ | R | K | — | R | — |
| Wilayah | `regions` hierarki, `code`, `level` | ✓ | ✓ | ✓ | ✓ | R | K | — | R | — |
| Pengendalian | `pesticide_categories`, `pesticides`, `active_ingredients`, `pestisida_opt`, dosis/satuan | ✓ | ✓ | ✓ | ✓ | R | K | — | R | — |
| Laboratorium | `iso_test_methods`, `iso_reagents`, `iso_test_parameters`, satuan hasil uji | ✓ | ✓ | ✓ | ✓ | R | K | K | R | — |
| Kelembagaan | `iso_personnel`, `iso_equipment`, posisi ISO, kompetensi, kalibrasi | ✓ | ✓ | ✓ | ✓ | R | K | K | R | — |
| Administrasi | `users`, `access_modules`, `can_verify_reports`, `verification_status`, status transaksi | ✓ | ✓ | ✓ | ✓ | R | — | — | R | — |
| Sistem | tipe dokumen/status/distribusi, format penomoran, opsi UI, konstanta import/ekspor | ✓ | ✓ | ✓ | ✓ | R | — | — | R | — |

Keterangan:

1. **Administrator** tetap satu-satunya peran yang saat ini secara eksplisit memiliki akses tulis ke master (bukti T).
2. **PJ modul** direncanakan untuk domain Pertanian/OPT/Wilayah/Pengendalian melalui `module:master_data` atau modul terkait, dan untuk Laboratorium/Kelembagaan melalui `iso.position`; ini **K** karena route master belum memakai `module:`.
3. **Pengguna** boleh melihat master aktif untuk keperluan pengisian form; akses tulis tidak diberikan.
4. Mengubah `verification_status` laporan bukan hak mengelola master; tetap memakai `can_verify_reports()` dan aturan verifikasi existing.
5. Menonaktifkan master yang masih direferensikan transaksi harus dicegah oleh validasi, bukan dengan menghapus baris (DQ-015, DQ-046).

## 4. Matriks akses berdasarkan rute existing

| Grup rute | Guard existing | Master yang terkait | Usulan perlakuan |
|---|---|---|---|
| `routes/web.php:53` | `auth,verified` | Semua | Tetap; master tidak boleh diakses sebelum autentikasi/verifikasi |
| `routes/web.php:531-592` | `role:admin` | CRUD komoditas, pestisida, OPT, wilayah, bahan aktif, golongan | Dipertahankan sampai keputusan `module:master_data` diambil |
| `routes/web.php:204,284-453` | `iso.position` | Master laboratorium/ISO, personel, peralatan, metode, dokumen | Dipakai untuk PJ ISO; admin tetap lolos |
| `routes/web.php:469-668` | `role:admin` (sebagian ISO, user management, dll.) | Master administrasi & sistem | Dipertahankan |
| `routes/web.php:141-161` | rute DPI/hazard | Referensi hazard/mitigasi | Read-only untuk pengguna; perubahan daftar hanya oleh administrator/PJ setelah disetujui |
| `routes/web.php:665-668` | prototipe `/serangan-opt` | Opsi contoh UI | Tidak boleh dijadikan sumber master; tidak diberikan akses tulis master |

## 5. Audit trail dan akuntabilitas

| Kebutuhan | Mekanisme existing | Bukti | Catatan |
|---|---|---|---|
| Catat perubahan master | `AuditLogger::log` → `audit_logs` (`user_id, action, model_type, model_id, description, old_values, new_values, ip_address`) | `app/Support/AuditLogger.php:12-26`; `database/migrations/2026_11_04_000001_create_sim_bpt_tables.php:274-285` | 134 call sites di `app`; belum ada untuk mutasi master oleh import (DQ-036) |
| Riwayat domain tertentu | `bast_histories`, `iso_test_request_events`, `iso_test_record_events`, `iso_quality_control_events`, `iso_nonconformity_events`, `iso_equipment_histories`, `iso_record_archives`, `iso_lhu_amendments`, `brigade_asset_events` | lihat `DATABASE_RELATIONSHIP_AUDIT.md` dan inventaris audit 9.8A | Dipakai sebagai contoh pola histori, bukan diganti |
| Actor sebenarnya | `users.id` pada `audit_logs.user_id` | DQ-007: 72/72 log dari `user_id=1` | Wajib diuji dengan dua akun sebelum gate produksi |
| Alasan perubahan | Belum ada field standar di `audit_logs` | `app/Support/AuditLogger.php:12-26` | Perlu konfirmasi apakah alasan masuk `description`, `new_values`, atau field baru |
| Proteksi log | Tidak ada hash/rantai; log dapat diubah | DQ-007 | Risiko teknis; rancangan tidak menambah mekanisme baru sekarang |

**Aturan akuntabilitas usulan:**

- Setiap tambah/ubah/nonaktifkan/aktifkan master wajib memanggil `AuditLogger` dengan actor dari auth, bukan actor hardcoded.
- Perubahan kode master, kode wilayah, dosis/satuan, dan status aktif wajib memiliki alasan.
- Import yang menyentuh master wajib menghasilkan log master tersendiri, terpisah dari log transaksi impor.
- Riwayat tidak boleh dihapus; tidak ada `deleted_at` saat ini (DQ-015), sehingga histori memakai tabel audit/event yang sudah ada.

## 6. Kesenjangan dan risiko

| ID | Kesenjangan | Dampak | Status | Tindakan rancangan |
|---|---|---|---|---|
| AM-01 | Master CRUD hanya `role:admin`, sementara `module:master_data` ada di UI | PJ tidak dapat mengelola master meski modul dicantumkan | K | Putuskan makna `module:master_data` sebelum membuka route |
| AM-02 | Tidak ada policy master | Kontrol bergantung seluruhnya pada guard route | T | Tidak menambah policy baru tanpa persetujuan; dokumentasikan sebagai risiko |
| AM-03 | 0/11 akun memiliki `can_verify_reports=1`, tetapi ada laporan terverifikasi dengan `verified_by=NULL` | Actor verifikasi tidak dapat diaudit | T | Pemisahan jelas antara “kelola master status verifikasi” dan “verifikasi laporan” |
| AM-04 | NIP duplikat pada 6 akun | Penanggung jawab/penandatangan tidak dapat dibedakan | T | Master Kelembagaan tidak boleh memakai NIP sebagai kunci unik sebelum DQ-003 selesai |
| AM-05 | Sebagian route ISO di `role:admin`, sebagian di `iso.position` | Batas admin vs jabatan ISO kabur | K | Tegaskan aturan sebelum memberi PJ ISO akses tulis master |
| AM-06 | Duplikasi direktori `pages/MasterData/*` dan `pages/master/*` | Akses UI bisa tidak konsisten | K | Tentukan halaman aktif sebelum merancang dashboard master |
| AM-07 | `roles` table tidak terpakai | Potensi kebingungan model peran | K | Jangan dipakai sebagai dasar rancangan sampai jelas |
| AM-08 | Audit log dapat diubah tanpa terdeteksi | Riwayat master tidak sepenuhnya tepercaya | T | Sertakan sebagai risiko teknis; tidak menambah rantai hash tanpa keputusan |
| AM-09 | Master operasional Brigade (batch, lokasi, aset, status) belum memiliki penanggung jawab master yang jelas | Perubahan lokasi/status tidak dapat ditelusuri | K | Tentukan PJ Brigade sebelum memberi akses tulis |
| AM-10 | Master Laboratorium/ISO (metode, parameter, personel, alat, NCR) sebagian dikelola di grup `role:admin`, sebagian `iso.position` | PJ ISO bisa terhalang atau mendapat akses berlebih | K | Putuskan batas admin vs jabatan sebelum mengubah route |
| AM-11 | Transisi status Brigade/Lab/ISO belum dipetakan per pelaku | Hak mengubah status tidak dapat dibedakan dari hak mengelola master | K | Minta matriks transisi status yang disetujui |

## 7. Kaidah implementasi di masa depan (bukan perubahan sekarang)

1. Gunakan guard yang sudah ada; jangan membuat middleware baru untuk master tanpa kebutuhan yang terbukti.
2. Jika `module:master_data` akan dipakai, tentukan apakah itu: (a) gating navigasi saja, (b) akses baca master untuk petugas, atau (c) akses tulis PJ. Pilihan (c) memerlukan policy dan pengujian.
3. Pemisahan hak: mengelola daftar status/master ≠ menjalankan transisi status transaksi.
4. Setiap perubahan master wajib menghasilkan satu entri audit dengan actor nyata.
5. Akses lintas modul bersifat read-only kecuali administrator.
6. Untuk master ISO, gabungkan `module:iso` dan `iso.position` sesuai posisi yang ditetapkan; jangan melemahkan `role:admin`.

## 8. Persetujuan yang diperlukan

Sebelum implementasi, pemilik aplikasi harus memutuskan:

- Apakah `module:master_data` menjadi guard route master atau tetap hanya label UI.
- Apakah penanggung jawab modul diberi hak tulis master, dan untuk kelompok mana saja.
- Apakah tabel `roles` dipakai, dibiarkan, atau didokumentasikan sebagai legacy.
- Batas admin vs `iso.position` untuk master Laboratorium/Kelembagaan.
- Format alasan perubahan pada `audit_logs`.
- Kebijakan actor dan koreksi untuk DQ-001/DQ-003/DQ-007.
- Penanggung jawab master operasional Brigade dan master Laboratorium/ISO.
- Matriks transisi status beserta pelaku untuk pengadaan, permohonan, BAST, permohonan uji, rekam uji, NCR, dan audit.
