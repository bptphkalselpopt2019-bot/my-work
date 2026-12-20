# Deployment Checklist — SIM-BPT (Tahap 9)

Dokumen ini adalah **checklist**, bukan bukti bahwa deploy produksi sudah dilakukan. Bagian yang belum dijalankan diberi tanda `[ ]`.

## 1. Pra-deploy

- [ ] Pastikan perubahan Tahap 9 sudah lolos gate lokal:
    - `php artisan test --compact`
    - `npm test`
    - `npm run types:check`
    - `npm run build`
    - `composer audit --locked` (gagal = jangan deploy; remediasi atau catat residual tertulis)
    - Pint/PHPStan pada file yang diubah
- [ ] Catat commit/artefact version dan waktu deploy.
- [ ] **Jangan jalankan `composer setup` atau `migrate --force` langsung di produksi.** `php artisan key:generate` hanya untuk bootstrap awal; jangan dijalankan ulang pada deploy rutin.
- [ ] Pastikan tidak ada perubahan data produksi dari proses audit.

## 2. Konfigurasi lingkungan produksi

Salin nilai berikut ke `.env` produksi (jangan menimpa `.env` lokal yang dipakai preview):

Template lengkap: `.env.production.example` (jangan salin `.env` lokal).

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL="https://<domain-resmi>"
LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=warning
LOG_DAILY_DAYS=14

SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

TRUSTED_PROXIES=<ip-proxy-1>,<ip-proxy-2>

SECURITY_HEADERS_ENABLED=true
SECURITY_CSP="default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'"
SECURITY_FRAME_OPTIONS=DENY
SECURITY_REFERRER_POLICY=strict-origin-when-cross-origin
SECURITY_PERMISSIONS_POLICY="camera=(), microphone=(), geolocation=(), payment=()"
SECURITY_HSTS_ENABLED=true
SECURITY_HSTS_MAX_AGE=31536000
SECURITY_HSTS_INCLUDE_SUBDOMAINS=true
SECURITY_HSTS_PRELOAD=false

BOOST_ENABLED=false
INERTIA_DEVTOOLS_ENABLED=false
INERTIA_DEVTOOLS_TTL_HOURS=2
INERTIA_DEVTOOLS_LIMIT=25

FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
CACHE_STORE=database

VITE_API_BASE_URL=
VITE_API_TIMEOUT_MS=15000
OPENAI_API_KEY=
```

- [ ] Profil produksi berasal dari `.env.production.example`; `.env` lokal tidak dipakai.
- [ ] `APP_KEY` dibuat sekali saat bootstrap produksi dan **tidak di-regenerate** saat deploy; tidak memakai nilai lokal.
- [ ] HTTPS aktif dan redirect HTTP → HTTPS.
- [ ] Cookie aman: `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`.
- [ ] Akses ke `.env`, `storage/`, `database/`, dan `storage/backups/` tidak bisa diakses publik.
- [ ] `VITE_API_BASE_URL` dikosongkan kecuali ada konsumsi API eksternal nyata.
- [ ] `OPENAI_API_KEY` kosong; tidak ada kunci AI produksi yang diizinkan saat ini (lihat `AI_THIRD_PARTY_DATA_POLICY.md`).

## 2A. Verifikasi profil produksi

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, dan `LOG_LEVEL=warning` terbaca benar setelah config di-cache.
- [ ] `TRUSTED_PROXIES` berisi hanya IP reverse proxy / TLS terminator yang dipercaya (dipisah koma); jangan memakai `*` di produksi.
- [ ] HSTS aktif hanya bila HTTPS benar-benar end-to-end dan `X-Forwarded-Proto` berasal dari proxy terpercaya. `SECURITY_HSTS_PRELOAD=true` hanya setelah siap mengajukan domain ke daftar preload browser.
- [ ] Header keamanan aktif: CSP, `X-Frame-Options: DENY`, `Referrer-Policy`, dan `Permissions-Policy`.
- [ ] `BOOST_ENABLED=false` dan `INERTIA_DEVTOOLS_ENABLED=false`; endpoint browser-log/DevTools tidak tersedia untuk publik.
- [ ] Log memakai stack `daily` dengan `LOG_DAILY_DAYS` (default 14); verifikasi berkas lama terhapus dan `single` bukan default.

## 3. Backup sebelum deploy

```powershell
php artisan app:backup --path="D:\backup\sim-bpt\YYYYMMDD_HHMM"
php artisan app:verify-backup "D:\backup\sim-bpt\YYYYMMDD_HHMM"
```

- [ ] Backup berisi `database.sqlite`, `storage-app/`, dan `manifest.json`.
- [ ] Verifikasi lolos: checksum cocok, FK bersih, daftar migrasi sesuai.
- [ ] Backup disalin ke lokasi berbeda dari server aplikasi (offsite).
- [ ] Retensi dan enkripsi backup ditetapkan.

> Gunakan `VACUUM INTO` lewat `app:backup`; jangan menyalin `database.sqlite` mentah saat aplikasi sedang menulis.

## 4. Deploy aplikasi

- [ ] Deploy kode baru (tanpa `composer setup`).
- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `npm ci` bila diperlukan untuk build; gunakan artefact `public/build` dari build terverifikasi.
- [ ] `php artisan config:clear && php artisan config:cache`
- [ ] `php artisan route:clear && php artisan route:cache`
- [ ] `php artisan view:clear && php artisan view:cache`
- [ ] `php artisan migrate:status` → pastikan 52/52 `Ran`, tidak ada `Pending`.
- [ ] Jalankan migrasi hanya bila ada perubahan migrasi baru, setelah backup terverifikasi.
- [ ] **Jangan jalankan `php artisan storage:link`** dan jangan publikasikan symlink `public/storage`. Pastikan symlink lama (bila ada) tidak lagi diekspos web server.
- [ ] `php artisan optimize:clear` hanya bila diperlukan saat troubleshooting.

## 5. Storage

- [ ] Direktori `storage/framework/{cache,sessions,views}`, `storage/logs`, dan `storage/app` writable oleh web user.
- [ ] `storage/backups` **tidak** berada di document root yang bisa diunduh publik.
- [ ] Rekonsiliasi file orphan (66 indikasi pada audit) dilakukan pada salinan; **jangan hapus langsung di produksi**.
- [ ] Upload sensitif berada pada disk privat `local` (`storage/app/private`), bukan disk `public`.
- [ ] Akses berkas privat hanya melalui route `private.file` yang terautentikasi dan terotorisasi; tidak ada URL statis `/storage/...`.
- [ ] Disk `public` tidak di-link dan tidak diekspos; web server memblokir `/storage` bila symlink lama masih ada.

## 6. Scheduler dan queue

- [ ] Cron scheduler aktif:

```cron
* * * * * cd /path/ke/sim-bpt && php artisan schedule:run >> /dev/null 2>&1
```

- [ ] Queue worker aktif bila `QUEUE_CONNECTION=database`.
- [ ] Command terjadwal yang ada: `iso:notify-deadlines`, `stock:notify-thresholds`, `brigade:notify-deadlines`.
- [ ] **Belum ada** scheduled backup; tambahkan hanya setelah backup manual terverifikasi di lingkungan produksi.

## 7. Smoke test pasca-deploy

- [ ] Login sebagai admin, verifikasi dashboard tampil.
- [ ] Login sebagai petugas, verifikasi rute admin mengembalikan 403.
- [ ] Petugas dengan grant `master_data` **tidak melihat** menu Master Data di sidebar.
- [ ] Petugas dapat membaca riwayat pengeluaran/permohonannya sendiri.
- [ ] Buat/edit data uji di lingkungan uji, bukan produksi.
- [ ] Cek export laporan CSV: nilai diawali `=` tidak menjadi rumus saat dibuka spreadsheet.
- [ ] Cek ganti password: flag forced-reset hilang setelah password diperbarui.
- [ ] Cek upload + unduh satu lampiran melalui `private.file`: pengguna tanpa izin mendapat 403/404, bukan berkas.
- [ ] Cek `APP_DEBUG=false`: halaman error tidak membocorkan stack trace.
- [ ] Cek respons HTTPS memiliki header keamanan + HSTS, dan endpoint Boost/Inertia DevTools tidak dapat diakses.

## 8. Rollback

1. Hentikan web worker, queue worker, dan scheduler.
2. Pulihkan backup ke direktori kerja temp:

```powershell
php scripts/restore-drill.php "D:\backup\sim-bpt\YYYYMMDD_HHMM" "D:\restore-work"
```

3. Verifikasi hasil drill (`RESTORE_DRILL_OK`, 52/52 migrasi, FK bersih).
4. Baru setelah verifikasi, timpa DB/storage produksi dari backup yang sama.
5. Jalankan `php artisan migrate:status`, pastikan tidak ada symlink `public/storage`, lalu smoke test (termasuk unduh via `private.file`).

> Restore produksi **belum pernah diuji** pada Tahap 9; lakukan latihan terlebih dahulu pada salinan.

## 9. Status

- [ ] Checklist lengkap dan ditandatangani admin teknis.
- [ ] Jika ada item yang tidak bisa dipenuhi, catat sebagai residual dan jangan nyatakan production-ready.
