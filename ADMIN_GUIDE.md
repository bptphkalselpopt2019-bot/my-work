# Panduan Administrator — SIM-BPT

Panduan ini menjelaskan operasi harian dan prosedur aman untuk administrator teknis maupun administrator aplikasi. Tidak ada perubahan data produksi yang dilakukan selama Tahap 9.

## 1. Peran dan batas akses

| Peran      | Akses                                                                                          |
| ---------- | ---------------------------------------------------------------------------------------------- |
| `admin`    | Seluruh modul, termasuk user management, pengeluaran/pencatatan distribusi, laporan, audit log |
| `petugas`  | Modul yang diberikan lewat `access_modules` (`iso`, `brigade`, `reporting`, `master_data`)     |
| Posisi ISO | Memberi hak tambahan pada tahap workflow laboratorium tertentu                                 |

Aturan penting:

- `role:admin` **tidak lagi** bisa dilewati hanya karena petugas memiliki akses modul.
- Petugas dapat **melihat riwayat** pengeluaran/permohonannya, tetapi **tidak dapat mencatat pengeluaran baru**.
- Jika petugas memang perlu akses ke halaman admin, pindahkan rute ke grup `module:`, jangan melemahkan `role:admin`.
- Grup menu **Master Data** sekarang admin-only. Memberi grant modul `master_data` kepada petugas tidak lagi menampilkan menu yang akan ditolak backend dengan 403.

## 2. User management

- Buat user baru lewat **User Management → Pengguna**.
- Set `role` (`admin`/`petugas`), `access_modules`, dan status aktif.
- Pastikan `is_active = true`; user nonaktif ditolak middleware.
- Setelah reset password oleh admin, user akan diminta mengganti password (`must_change_password`). Flag ini otomatis hilang setelah user berhasil mengganti password.
- Hindari memberi `master_data` hanya untuk melihat dashboard; gunakan modul yang memang dibutuhkan.

## 3. Backup

Backup manual:

```powershell
php artisan app:backup --path="D:\backup\sim-bpt\YYYYMMDD_HHMM"
php artisan app:verify-backup "D:\backup\sim-bpt\YYYYMMDD_HHMM"
```

Backup mencakup:

- `database.sqlite` (snapshot konsisten via `VACUUM INTO`)
- seluruh `storage/app`
- `manifest.json` berisi checksum SHA-256, daftar migrasi, hasil inspeksi FK

Simpan backup di lokasi berbeda dari server aplikasi. Jangan menyimpan backup di folder yang bisa diunduh publik.

## 4. Restore drill (wajib pada salinan)

```powershell
php scripts/restore-drill.php "D:\backup\sim-bpt\YYYYMMDD_HHMM" "D:\restore-work"
```

Keberhasilan ditandai `RESTORE_DRILL_OK`. Verifikasi:

- 86 tabel
- 52 migrasi, semua `Ran`
- FK bersih
- jumlah berkas sesuai manifest

Script ini **hanya menulis ke direktori kerja temp**. Jangan mengarahkannya ke DB produksi.

## 5. Migrasi

```powershell
php artisan migrate:status
```

Keadaan terkini: 52/52 `Ran`, pending 0, stale 0.

- Jalankan `php artisan migrate` hanya setelah backup terverifikasi.
- Jangan menjalankan `composer setup` di produksi: perintah itu dapat mengubah `APP_KEY` dan menjalankan migrasi otomatis.

## 6. Upload dan storage

- Upload sensitif berada di disk privat `local` (`storage/app/private`), bukan `public`.
- **Jangan jalankan `php artisan storage:link`** dan jangan buat/publikasikan symlink `public/storage`. Ikuti `DEPLOYMENT_CHECKLIST.md` bagian 4–5 sebagai acuan.
- Akses berkas hanya melalui route `private.file` yang terautentikasi dan bertanda tangan; tidak ada URL statis `/storage/...`.
- Web server memblokir `/storage` bila masih ada symlink lama.
- Jika ada indikasi file orphan, lakukan rekonsiliasi path DB vs file pada salinan. **Jangan hapus file langsung di produksi.**

## 7. Laporan dan ekspor

- Export laporan CSV sudah dinetralisasi terhadap rumus spreadsheet (nilai diawali `=`, `+`, `-`, `@`, Tab, CR diberi prefix `'`).
- Angka tetap diekspor sebagai angka agar perhitungan tidak berubah.
- Jika menerima file CSV dari aplikasi, buka dengan spreadsheet dan pastikan tidak ada rumus aktif yang tidak sengaja dijalankan.

## 8. Audit log dan keamanan

- Perubahan lintas modul tercatat di `audit_logs` dengan nilai lama/baru.
- Periksa `Audit Log` setelah perubahan konfigurasi akses atau workflow penting.
- Konfigurasi produksi wajib: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`.
- Jangan membagikan `.env`, backup, atau file log.

## 9. Kendala yang masih ada

- Belum ada backup otomatis terjadwal.
- Restore produksi belum pernah dilakukan; hanya drill pada salinan.
- Tidak ada soft delete/restore aplikasi; penghapusan permanen hanya bisa dipulihkan dari backup.
- Beberapa gate kode global masih gagal karena utang teknis lama (lihat `TAHAP9_TEST_REPORT.md`).
