# TAHAP 9.12 — Deployment Readiness Assessment Report

| Item | Nilai |
|---|---|
| Tanggal | 2026-11-26 |
| Workspace | `E:\WEBApp\sim-bpt` (bukan Git repository) |
| Mode | **AUDIT, ASSESSMENT & PLANNING ONLY** |
| Ruang lingkup | Penilaian kesiapan deployment: arsitektur, infrastruktur, database, storage, keamanan, backup, biaya, risiko, workflow, dan rollback |
| Status eksekusi | **SELESAI** |
| Verdict akhir | **CONDITIONAL** |
| Sifat laporan | Penilaian dan perencanaan. **Bukan deployment clearance.** |
| Diff authority | Manifest SHA-256 `%TEMP%\simbpt-912-manifest-before.txt` vs `%TEMP%\simbpt-912-manifest-final.txt` |
| STOP | Dipatuhi: tidak ada deployment, DNS change, hosting purchase, `.env`/config/source/dependency/database change, migrasi, akun server, upload, cleanup, Git change, atau production configuration |

---

## 1. Executive Summary

Assessment 9.12 menyimpulkan bahwa SIM-BPT memiliki arsitektur aplikasi yang jelas dan dapat direncanakan untuk deployment, tetapi **belum memenuhi syarat untuk dinyatakan siap deploy** karena masih ada keputusan pengguna, verifikasi environment target, dan temuan residual yang harus dikelola. Verdict yang dipilih adalah **CONDITIONAL**.

Aplikasi adalah Laravel 13 + Inertia React 19 yang berjalan lokal dengan PHP 8.4.27, SQLite 15.183.872 byte, 86 tabel, 52 migrasi, session/cache/queue berbasis database, serta penyimpanan dokumen privat di `storage/app/private`. Build frontend memakai Vite-plus 1.4.0/Tailwind 4. Dependencies bersih berdasarkan `composer audit` pada 9.11D.5. Gate lokal 9.11D.5 lolos: 303 test PHP (301 passed, 2 skipped), 23/23 test keamanan, 46/46 Vitest, `types:check` EXIT=0, `php -l` 265 file tanpa error, dan 0 advisory.

Rekomendasi arsitektur teknis adalah **single-node VPS atau platform managed Laravel dengan kontrol setara**: Linux LTS, Nginx, PHP-FPM 8.3/8.4, MySQL/PostgreSQL untuk produksi, private file storage di luar document root, queue worker database, cron scheduler, HTTPS dengan proxy terpercaya, log harian dengan rotasi, monitoring ringan, dan backup offsite terenkripsi. Shared hosting tidak direkomendasikan kecuali mendukung SSH, Composer, cron, worker, dan private storage. Cloud enterprise tidak diperlukan untuk skala saat ini.

Yang masih menghalangi clearance:

1. **Environment target belum tersedia atau diverifikasi.** Template produksi ada, tetapi `APP_KEY`, `TRUSTED_PROXIES`, TLS end-to-end, HSTS aktual, header aktual, permission, dan config cache belum diverifikasi di target.
2. **Keputusan pengguna masih OPEN.** Hosting/provider, domain, database produksi, lokasi backup, email/SMTP, monitoring, biaya, pemilik operasional, dan metode deployment harus diputuskan pengguna.
3. **No Git repository.** Workspace bukan Git repo, sehingga versioning, commit hash, artefak rilis, dan rollback berbasis tag belum tersedia. Manifest SHA-256 dipakai sebagai otoritas diff 9.12.
4. **Drift dokumentasi/checklist.** `DEPLOYMENT_CHECKLIST.md` dan `ADMIN_GUIDE.md` menyebut 46 migrasi/84 tabel dan `storage:link`, sedangkan kondisi aktual adalah 52 migrasi/86 tabel dan `public/storage` tidak ada. Ini harus diperbarui pada fase terpisah, bukan pada assessment ini.
5. **Temuan residual keamanan.** D5-01 (`csrf_token` pada Inertia DevTools snapshot) tetap OPEN, D4-02 tetap DEFERRED, CSP `'unsafe-inline'` tetap residual, P2-08/P2-09 tetap sebagaimana dicatat 9.11D.5.
6. **Kesiapan backup/restore belum teruji di produksi.** Mekanisme `app:backup`, `app:verify-backup`, dan `scripts/restore-drill.php` tersedia, tetapi production restore drill belum pernah dijalankan dan tidak ada backup terjadwal.
7. **Konfigurasi email produksi masih `MAIL_MAILER=log`.** Password reset tidak akan terkirim sebagai email nyata sampai pengguna memutuskan dan mengonfigurasi SMTP/email provider.
8. **SSR Inertia perlu keputusan.** `config/inertia.php` mengaktifkan SSR ke `http://127.0.0.1:13714`, tetapi tidak ada bundle `bootstrap/ssr` dan tidak ada proses SSR yang terkonfigurasi di workspace.

Tidak ada deployment atau perubahan aplikasi yang dilakukan. Laporan ini adalah satu-satunya file baru di workspace pada 9.12.

---

## 2. Current application architecture

Inventaris berikut diambil dari konfigurasi dan lockfile aktual, bukan dari perkiraan.

| Komponen | Teknologi/Versi | Kondisi | Catatan |
|---|---|---|---|
| Frontend | React 19.3.1, React DOM 19.3.1, Inertia React 3.11.0, Tailwind CSS 4.3.4, TypeScript 5.9.3 | Aktif | Entry `resources/js/app.tsx` dan CSS `resources/css/app.css` melalui Vite. |
| Backend | PHP 8.4.27 lokal; requirement `php: ^8.3` | Aktif | Composer 2.11.1. CI menggunakan PHP 8.5, jadi target produksi perlu ditetapkan pengguna. |
| Framework | Laravel 13.44.1, Laravel Fortify 1.41.0, Inertia Laravel 3.7.0, Wayfinder 0.1.23 | Aktif | 3 lapis otorisasi: `role`, `module`, `iso.position`, ditambah policy owner. |
| Database | SQLite lokal; konfigurasi mendukung sqlite, mysql, mariadb, pgsql, sqlsrv | Aktif | 86 tabel, 52 migrasi, 159 index, 69 tabel dengan foreign key. Produksi disarankan MySQL/PostgreSQL, menunggu keputusan. |
| Authentication | Laravel Fortify: session guard `web`, Eloquent `User`, reset password, email verification, 2FA, passkeys | Aktif | Limiter login 5/menit, two-factor 5/menit, passkeys 10/menit; user nonaktif ditolak. |
| File storage | Disk `local` root `storage/app/private`; disk `public` dan `s3` tersedia di config | Aktif/privat | 160 file privat, 1.823.313 byte. `public/storage` tidak ada. Tidak ada referensi `disk('public')` di `app/` menurut 9.11D.5. |
| Session | `SESSION_DRIVER=database`, tabel `sessions`, 91 row saat audit | Aktif | `SESSION_ENCRYPT=false` lokal; template produksi `true`. Cookie diatur HttpOnly + SameSite=lax; Secure hanya di template produksi. |
| Queue | `QUEUE_CONNECTION=database`, tabel `jobs`, `job_batches`, `failed_jobs` | Terkonfigurasi | 0 job dan 0 failed job saat audit. Perlu worker di produksi bila queue tetap database. |
| Scheduler | `routes/console.php`: `iso:notify-deadlines`, `stock:notify-thresholds`, `brigade:notify-deadlines` | Terkonfigurasi | Semua `dailyAt('08:00')->withoutOverlapping()`. Perlu cron `schedule:run`. Tidak ada scheduled backup. |
| Logging | `LOG_CHANNEL=stack`, `LOG_STACK=daily` default, `max_files=14`; lokal `LOG_STACK=single` | Aktif | 3 file log, 5.764.176 byte. Template produksi `LOG_LEVEL=warning`. |
| Build system | Vite-plus 1.4.0, Laravel Vite Plugin, Inertia Vite Plugin, Wayfinder plugin, React compiler | Aktif | `public/build` berisi 302 file, 2.752.326 byte; `manifest.json` ada; `hot` tidak ada. `npm run build` tidak dijalankan pada 9.12. |
| Dependency manager | Composer 2.11.1, npm 11.6.2 (Node 24.13.0), `package-lock.json` dan `pnpm-lock.yaml` hadir | Aktif | `.npmrc` = `ignore-scripts=true`. `composer audit` 0 advisory pada 9.11D.5. |

### Kebutuhan runtime yang teridentifikasi

- PHP minimal 8.3 dengan ekstensi: `pdo`, `pdo_sqlite` atau `pdo_mysql`/`pdo_pgsql` sesuai DB, `mbstring`, `intl`, `dom`/`xml`, `curl`, `zip`, `gd`, `bcmath`, `openssl`, `fileinfo`, `ctype`, `iconv`, `tokenizer`. Semua teramati tersedia di environment lokal.
- Web server yang dapat melayani Laravel lewat PHP-FPM, dengan document root `public`.
- Proses cron untuk `php artisan schedule:run`.
- Queue worker bila `QUEUE_CONNECTION=database` dipertahankan.
- Penyimpanan privat yang tidak bisa diakses langsung lewat URL statis.
- HTTPS dan proxy terpercaya bila aplikasi berada di belakang reverse proxy/TLS terminator.
- Email transport nyata bila password reset harus berfungsi; saat ini `MAIL_MAILER=log`.
- Backup dan restore tooling sudah ada di kode, tetapi belum ada penjadwalan dan belum diuji di produksi.

---

## 3. Current environment

| Item | Kondisi aktual 9.12 | Bukti/catatan |
|---|---|---|
| Mode workspace | Lokal, `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://sim-bpt.test` | `.env` hash `FE58C1649B441B78D5B4DB7A16571E0F92CD680989A21B50AD4FA3E026F3C7B6`, tidak berubah. |
| Production template | `.env.production.example` tersedia | `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<domain-resmi>`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`, `HSTS=true`, Boost/DevTools `false`. Masih placeholder. |
| PHP lokal | 8.4.27 CLI, Zend OPcache aktif | `php -v`. |
| Node/npm/Composer | Node 24.13.0, npm 11.6.2, Composer 2.11.1 | Versi CI: Node 22, PHP 8.5; perlu keselarasan target. |
| Database lokal | `database/database.sqlite`, 15.183.872 byte | Hash baseline 9.12 `90616CBB91BD0E304FC46418250AE8D59B2DC003693CEC479D50E5A5B487FC4A`; selama assessment diamati drift ke `11F04C84...`, `6C04301A...`, dan `E1FB9323...`. Nilai akhir mengikuti waktu eksekusi manifest karena aplikasi lokal tetap aktif. |
| Database integrity | `integrity_check=ok`, `foreign_key_check=0` | Probe SQLite3 **read-only**; tidak ada DML/migrasi dari assessment. |
| Data aplikasi | 86 tabel, 52 migrasi, 11 users, 108 audit_logs, 91 sessions, 16 cache rows, 0 jobs, 0 failed jobs | 11 hash password `$2y$12$`, 6 `must_change_password=true`, 0 2FA secret. Jumlah diambil dari salinan DB read-only terakhir. |
| Perubahan DB sejak 9.11D.5 | Hash D5 akhir `DAE0E1C...` -> baseline 9.12 `90616CBB...` -> drift yang diamati `11F04C84...`, `6C04301A...`, `E1FB9323...` | Drift berlanjut akibat aktivitas aplikasi lokal di luar assessment: `audit_logs` id 142-146 pada 05:50-05:55 UTC dari `127.0.0.1` (create/update master data komoditas). Salinan DB tidak berubah hashnya setelah dibuka read-only, sehingga assessment tidak menulis ke DB. |
| Storage | `storage/app/private` 160 file / 1.823.313 byte; `storage/app/public` hanya `.gitignore`; `storage/backups` tidak ada | `public/storage` tidak ada. |
| Log | `laravel.log` `F3116ABF...83AB`, `browser.log` `C75DEBB5...277AE` | Keduanya tidak berubah selama 9.12. |
| Git | Bukan Git repository; `.git` tidak ada | `git status` -> `fatal: not a git repository`. `.gitignore` dan `.github/workflows/tests.yml` ada, tetapi tidak aktif tanpa repo remote. |
| Manifest 9.12 | 1.064 entri SHA-256, delta 0 sebelum penulisan laporan | `%TEMP%\simbpt-912-manifest-before.txt`. Eksklusi: `node_modules`, `vendor`, `public\build`, `storage`, `.git`. |
| Environment target | Tidak tersedia | Semua pemeriksaan target ditandai `REQUIRES TARGET ENVIRONMENT`. |

---

## 4. Runtime requirements

| Kebutuhan | Minimum/standar | Status lokal | Status produksi |
|---|---|---|---|
| PHP | `^8.3` dari `composer.json`; disarankan 8.3/8.4 LTS | 8.4.27 tersedia | `REQUIRES USER DECISION` untuk versi final; CI pakai 8.5. |
| Ekstensi PHP | `pdo`, `pdo_sqlite` atau `pdo_mysql`/`pdo_pgsql`, `mbstring`, `intl`, `dom`, `curl`, `zip`, `gd`, `bcmath`, `openssl`, `fileinfo` | Semua teramati | `REQUIRES TARGET ENVIRONMENT` |
| Web server | Nginx/Apache dengan document root `public` dan PHP-FPM | Herd lokal | `REQUIRES TARGET ENVIRONMENT` |
| Database | SQLite lokal; MySQL 8/PostgreSQL 16 disarankan untuk produksi | SQLite aktif | `REQUIRES USER DECISION` + compatibility test |
| Session/cache/queue | Database driver; tabel `sessions`, `cache`, `jobs`, `failed_jobs` | Hadir | Pastikan ukuran, cleanup, dan worker tersedia. |
| Scheduler | Cron tiap menit menjalankan `schedule:run` | Tidak ada cron produksi | `REQUIRES TARGET ENVIRONMENT` |
| Queue worker | Supervisor/systemd bila queue database dipertahankan | Tidak ada worker produksi | `REQUIRES TARGET ENVIRONMENT` |
| Storage privat | `storage/app/private`, web user writable, di luar document root | Struktur benar | `REQUIRES TARGET ENVIRONMENT` |
| HTTPS | TLS valid + redirect HTTP ke HTTPS | Lokal HTTP | `REQUIRES TARGET ENVIRONMENT` |
| Proxy | `TRUSTED_PROXIES` eksplisit baca `X-Forwarded-Proto` | Template placeholder | `REQUIRES USER DECISION` + target verification |
| Email | SMTP/API mailer untuk reset password | `MAIL_MAILER=log` | `REQUIRES USER DECISION` |
| Monitoring | Error log, uptime, queue failure, disk, backup age | Belum ada sistem eksternal | `REQUIRES USER DECISION` |
| Backup | `app:backup`, `app:verify-backup`, `restore-drill.php` | Tersedia; `storage/backups` kosong/absen | `REQUIRES USER DECISION` untuk lokasi offsite/retensi |

Catatan SSR: `config/inertia.php:18-23` mengaktifkan SSR dengan URL `http://127.0.0.1:13714`, tetapi `bootstrap/ssr` tidak ada dan script build SSR tersedia sebagai `npm run build:ssr`. Status SSR harus diputuskan sebelum target final; assessment ini tidak mengubahnya.

---

## 5. Deployment options

### Option A — Shared hosting

| Aspek | Evaluasi |
|---|---|
| Laravel support | Mungkin bila provider menyediakan PHP 8.3+, Composer, dan document root ke `public`. Tidak bisa diasumsikan. |
| PHP version | Umumnya dapat memenuhi 8.3/8.4, tetapi harus dikonfirmasi provider. |
| Database | MySQL sering tersedia; PostgreSQL tidak selalu. SQLite kurang cocok untuk session/cache/queue bersamaan. |
| Storage | Private storage sulit dijamin bila `storage/` berada di dalam area yang dapat diakses web. `public/storage` harus tetap tidak dibuat. |
| Queue | `QUEUE_CONNECTION=database` memerlukan worker persistente; banyak shared hosting tidak mengizinkan. |
| Scheduler | Cron sering dibatasi atau hanyaavailable via control panel. |
| SSH/Composer | Sering terbatas; `composer install --no-dev`, `config:cache`, `route:cache`, dan `migrate:status` idealnya butuh SSH. |
| SSL | Biasanya tersedia, tetapi detail `TRUSTED_PROXIES` dan HSTS harus diverifikasi. |
| Security limitations | Tidak ada jaminan firewall, process isolation, atau kontrol header/proxy penuh. |
| Deployment workflow | Rentan manual dan sulit diaudit tanpa Git/worker. |
| Kesimpulan | **Tidak direkomendasikan** kecuali provider secara eksplisit mendukung SSH, Composer, cron, worker, PHP-FPM, dan private storage. |

### Option B — VPS

| Aspek | Evaluasi |
|---|---|
| OS | Linux LTS (Ubuntu/Debian atau equivalen) sesuai kebutuhan. |
| Web server | Nginx + PHP-FPM direkomendasikan; Apache memungkinkan dengan konfigurasi yang aman. |
| Database | MySQL 8 atau PostgreSQL 16 dapat dipasang lokal atau terkelola; SQLite tetap memungkinkan untuk beban sangat ringan tetapi kurang disarankan karena session/cache/queue sharing. |
| Firewall | UFW/firewall provider,Only allow SSH dari IP tepercaya, HTTP/HTTPS. |
| SSH security | Key-based auth, disable password login, non-root user, sudo terbatas. |
| SSL | TLS via CA terpercaya; HSTS aktif hanya setelah HTTPS end-to-end terverifikasi. |
| Backup | Snapshot `app:backup` + offsite copy; perlu dijadwalkan setelah verifikasi. |
| Monitoring | Dapat dipasang agent ringan untuk disk/CPU/uptime/log error. |
| Queue/Scheduler | Supervisor/systemd worker + cron `schedule:run` dapat dikonfigurasi penuh. |
| Maintenance | Perlu admin teknis untuk patch OS/PHP, dependency, dan incident. |
| Kesimpulan | **Paling sesuai secara teknis** untuk skala kecil-menengah jika pengguna memiliki atau bersedia mengelola server. |

### Option C — Managed Laravel platform / PaaS

| Aspek | Evaluasi |
|---|---|
| Laravel compatibility | Umumnya baik bila mendukung PHP 8.3+, Composer, artisan, dan env var. |
| Database | Layer DB terkelola tersedia; perlu varian yang didukung dan biaya diverifikasi. |
| Private storage | Wajib memastikan storage privat persisten, bukan public object storage. |
| Persistent storage | Perlu verifikasi karena build artefak dan `storage/app/private` harus bertahan antar deploy. |
| Queue | Worker harus tersedia dan dapat di-restart saat deploy. |
| Scheduler | Harus ada scheduler bawaan atau cron setara. |
| SSL | Biasanya terintegrasi; `TRUSTED_PROXIES` dan forwarded headers tetap harus sesuai. |
| Backup | Platform sering menyediakan backup DB, tetapi backup file privat dan offsite retention tetap harus diverifikasi. |
| Monitoring | Sering tersedia; level dan biaya berbeda. |
| Deployment workflow | Git-based deployment nyaman, tetapi workspace saat ini belum Git repo. |
| Cost | Biasanya lebih tinggi daripada VPS kecil; harga harus diverifikasi pengguna. |
| Kesimpulan | **Layak dipertimbangkan** bila pengguna mengutamakan operasional ringan dan provider memenuhi private storage + worker + scheduler. |

### Option D — Cloud infrastructure

| Aspek | Evaluasi |
|---|---|
| Bentuk | Container, managed DB, object storage, managed queue, load balancer. |
| Kesesuaian | Berlebihan untuk 11 user lokal dan jejak data saat ini. |
| Keuntungan | Skalabilitas, isolasi, multi-region bila diperlukan. |
| Risiko | Kompleksitas deploy, konfigurasi private object storage, secret management, biaya, dan kebutuhan keahlian tinggi. |
| Kesimpulan | **Tidak direkomendasikan untuk tahap awal** kecuali ada requirement compliance/skala yang belum disebutkan pengguna. |

---

## 6. Architecture recommendation

Rekomendasi teknis 9.12 adalah arsitektur **single-node dengan kontrol penuh**, diimplementasikan sebagai VPS Linux atau managed Laravel platform dengan kemampuan setara. Pilihan provider dan pembelian tetap menjadi keputusan pengguna.

| Lapisan | Rekomendasi | Alasan |
|---|---|---|
| Hosting | VPS Linux LTS atau managed Laravel/PaaS dengan SSH/artisan/worker/scheduler | Sesuai kebutuhan Composer, artisan cache, cron, queue worker, dan private storage. |
| OS | Linux LTS | Ekosistem PHP-FPM, Nginx, cron, supervisor matang. |
| Web server | Nginx + PHP-FPM | Document root `public`, header mudah dikontrol, performa baik. |
| PHP runtime | 8.3 atau 8.4 | Sesuai `composer.json`; lokal 8.4.27 telah terverifikasi. |
| Database | MySQL 8 atau PostgreSQL 16; SQLite hanya jika beban sangat rendah dan disetujui | Session/cache/queue berbagi DB; DB server lebih aman untuk konkurensi dan backup. |
| Storage | `storage/app/private` pada disk lokal, di luar document root | Menjaga dokumen sensitif tidak langsung dapat diakses via URL. |
| Domain | Domain resmi instansi, HTTPS wajib | `APP_URL`, cookie, passkeys, dan HSTS bergantung domain final. |
| SSL/TLS | Sertifikat CA terpercaya; HSTS setelah HTTPS end-to-end terverifikasi | Template sudah menyiapkan HSTS, tetapi target belum diverifikasi. |
| CDN | Tidak wajib pada tahap awal | Aset build hanya 2,75 MB; tambahkan bila kebutuhan/geografi menuntut. |
| Queue | Database queue + worker terkelola | Konfigurasi aktif `QUEUE_CONNECTION=database`; pekerjaan saat ini 0. |
| Scheduler | Cron `schedule:run` setiap menit | Tiga command harian perlu dieksekusi. |
| Cache | Database cache sesuai config default | Tidak perlu Redis saat ini; Redis opsional jika beban naik. |
| Monitoring | Log error + uptime + disk + backup age + failed jobs | Cukup untuk skala kecil-menengah. |
| Backup | Database + `storage/app` via `app:backup`, verifikasi, salinan offsite terenkripsi | Sesuai tooling yang sudah ada; production restore drill wajib. |

### Diagram arsitektur sederhana

```text
User
  |
  v
HTTPS / TLS
  |
  v
Nginx (document root = public/)
  |
  v
PHP-FPM + Laravel 13
  |
  +--> MySQL/PostgreSQL (users, transaksi, sessions, cache, jobs)
  |
  +--> Private File Storage (storage/app/private)
  |       akses hanya via route private.file: auth + verified + signed
  |
  +--> Queue Worker (database queue)
  |
  +--> Cron Scheduler (schedule:run, 3 command harian)
  |
  +--> Logs (daily, rotasi 14 hari)

Backup Job
  |
  +--> app:backup -> database snapshot + storage/app + manifest.json
  |
  +--> app:verify-backup
  |
  +--> offsite encrypted storage (keputusan pengguna)
```

Keputusan hosting, provider, domain, dan biaya **tidak** dibuat pada laporan ini.

---

## 7. Database readiness

| Aspek | Kondisi | Penilaian |
|---|---|---|
| Database saat ini | SQLite, 15.183.872 byte, 86 tabel, 52 migrasi | READY sebagai lokal; tidak otomatis READY untuk produksi. |
| Integritas | `integrity_check=ok`, `foreign_key_check=0` | READY |
| Index | 159 index | READY |
| Foreign key | 69 tabel memiliki definisi FK | READY |
| Transaksi | Laravel Eloquent/DB transaction digunakan di modul stok/workflow (bukti di kode dan test) | READY secara umum; beban konkurensi target belum diuji. |
| Ukuran | ~15 MB | Kecil; pertumbuhan bergantung transaksi, audit log, session, cache. |
| Session/cache | Berada di DB; 91 session + 16 cache rows saat audit | Perlu cleanup/monitoring agar tidak tumbuh tanpa batas. |
| Queue | `jobs`, `job_batches`, `failed_jobs` hadir; 0 row | READY; worker target belum diverifikasi. |
| Migration readiness | 52 file migrasi; tabel `migrations` berisi 52 entri | READY secara struktural, tetapi checklist/doc masih menyebut 46. |
| Foreign key saat restore | `app:verify-backup` memeriksa FK | READY |
| Backup | `app:backup` memakai `VACUUM INTO`, bukan copy file mentah | READY |
| Credentials | Tidak ada DB username/password produksi final; template masih `DB_CONNECTION=sqlite` | `REQUIRES USER DECISION` + target verification. |
| Remote access | Config MySQL/PostgreSQL mendukung host/port; MySQL opsional `MYSQL_ATTR_SSL_CA`, pg `DB_SSLMODE` | Tidak direkomendasikan membuka DB publik; `REQUIRES TARGET ENVIRONMENT`. |
| Enkripsi | Tidak ada enkripsi DB aplikasi tingkat kolom yang dikonfigurasi; session encryption bisa diaktifkan via template | `SESSION_ENCRYPT=true` di template produksi; DB disk encryption menjadi keputusan infrastruktur. |

### Rekomendasi database produksi

Gunakan **MySQL 8 atau PostgreSQL 16** pada host yang sama dengan aplikasi untuk deployment awal, dengan pengguna database khusus (least privilege), koneksi localhost/socket atau private network, password/secret terkelola, dan backup otomatis. Tetapkan `DB_CONNECTION` di environment produksi setelah pengguna memilih. Lakukan migration compatibility test pada engine terpilih sebelum deploy; assessment ini hanya membaca konfigurasi dan SQLite, sehingga tidak dapat menyatakan migrasi 52/52 akan berhasil di MySQL/PostgreSQL tanpa uji.

### Migration dan rollback risk

Sebagian `down()` bersifat destruktif atau berpotensi kehilangan data, antara lain:

- `2026_11_14_000010_add_stock_locations_and_reconcile_ledger.php` melakukan `delete()` pada baris yang direkonsiliasi.
- `2026_11_25_000001_canonicalize_and_link_measurement_units.php` menghapus baris measurement unit legacy.
- Migrasi dengan `dropColumn()`, `dropForeign()`, dan canonicalisasi teks lain dapat menghilangkan kolom/data lama bila di-rollback setelah data produksi masuk.

Karena itu, rollback database **tidak boleh** mengandalkan `migrate:rollback` sebagai strategi utama. Gunakan restore dari backup konsisten yang diverifikasi, dengan versi kode yang cocok.

---

## 8. Storage readiness

| Aspek | Kondisi | Penilaian |
|---|---|---|
| Public storage | `storage/app/public` hanya berisi `.gitignore`; `public/storage` tidak ada | READY / aman |
| Private storage | `storage/app/private`: 160 file, 1.823.313 byte | READY |
| Disk default | `FILESYSTEM_DISK=local`, root `storage/app/private` | READY |
| Dokumen ISO | Disimpan pada disk lokal privat; akses unduh/lihat lewat `private.file` dan otorisasi per-objek untuk D4-01 | READY dengan catatan D4-02 |
| Upload | `SecureUpload::store()` terpusat, hasil gagal melempar exception; validasi mime/ukuran di controller | READY |
| Download/preview | Route `private.file`: `web -> auth -> verified -> signed`; `PrivateFile` allowlist 11 prefix, menolak traversal/path absolut/drive-qualified | READY |
| Direct public URL | Tidak ada symlink `public/storage`; web server target harus memblokir `/storage` bila symlink lama ada | READY lokal; target perlu verifikasi |
| Backup file | `storage/backups` tidak ada saat ini | Belum disiapkan; lokasi/target backup harus diputuskan pengguna |
| Permission | Belum diverifikasi di target; rekomendasi: direktori writable oleh web user, file sensitif tidak world-readable | `REQUIRES TARGET ENVIRONMENT` |
| Kapasitas | Jejak privat ~1,8 MB; DB ~15 MB; build ~2,75 MB; log ~5,76 MB | Kecil saat ini |
| Growth projection | Tidak dapat diprediksi tanpa volume upload; rumus: `storage_growth = jumlah_upload_per_bulan x rata-rata_ukuran_file + log + DB` | Perlu monitoring disk |
| Orphan file | Indikasi historis 66; checklist melarang penghapusan langsung di produksi | Rekonsiliasi hanya pada salinan |
| Recovery | `app:backup` menyalin `storage/app`; `restore-drill.php` memverifikasi jumlah file | READY pada tooling; produksi belum diuji |

Desain deployment harus mempertahankan private document storage. Jangan membuat `public/storage`, jangan mempublikasikan symlink, dan jangan memindahkan dokumen sensitif ke disk `public`.

---

## 9. Security readiness

Berdasarkan `TAHAP_9_11D_5_FINAL_SECURITY_REVERIFICATION_REPORT.md` (SHA-256 `7D2912D2F4C86DFAAC2B295BB47741E366A65ED3FF0C64D141FB6BE551A5B200`) dan inspeksi configuration 9.12.

| Kontrol | Status | Catatan deployment |
|---|---|---|
| Dependency | READY | `composer audit` 0 advisory pada 9.11D.5. Jangan update dependency saat deploy. |
| HTTPS/SSL | NOT VERIFIED | Template HSTS `true`, tetapi TLS end-to-end target belum diverifikasi. |
| Security headers | READY di kode; NOT VERIFIED di target | `AddSecurityHeaders` mengirim `nosniff`, `DENY`, `Referrer-Policy`, `Permissions-Policy`, CSP. |
| CSP | ACCEPTED RESIDUAL RISK | Default mengizinkan `'unsafe-inline'` untuk script/style karena Inertia/Vite. |
| `.env` | READY sebagai template; NOT VERIFIED di target | `.env` lokal tidak diubah. Produksi harus dari `.env.production.example`. |
| Debug mode | READY sebagai template | `APP_DEBUG=false` di template produksi; lokal `true`. |
| Secret management | REQUIRES USER DECISION | `APP_KEY`, DB password, mail credentials, dan secret lain harus dikelola pengguna. |
| Session/cookie | READY sebagai template | `SESSION_SECURE_COOKIE=true`, `HTTP_ONLY=true`, `SAME_SITE=lax` di template. |
| Authentication | READY | Fortify + limiter + active-user check + password reset uniform. |
| Authorization | READY dengan catatan | D4-01 ditutup; D4-02 tetap DEFERRED. |
| Private storage | READY | Signed route + allowlist + auth/verified. |
| Rate limiting | READY | Login 5/menit, forgot-password 5/menit, two-factor 5/menit, passkeys 10/menit. |
| Firewall/SSH | NOT VERIFIED | Tidak ada server target; rekomendasi key-based SSH dan firewall minimal. |
| Server permissions | NOT VERIFIED | Harus diverifikasi saat provisioning. |
| Database exposure | NOT VERIFIED | Jangan ekspos DB ke publik; gunakan localhost/private network. |
| Logging | READY parsial | Daily rotation 14 hari tersedia; monitoring terpusat belum ada. |
| Monitoring | NOT VERIFIED | Belum ada error tracking/uptime eksternal. |
| D5-01 | OPEN | 19 snapshot DevTools memuat 36 `csrf_token` tidak ter-redact. Tidak diperbaiki di 9.12. |
| D4-02 | DEFERRED | Upload arsip ke permohonan/rekaman asing masih diterima menunggu keputusan workflow. |
| P2-08 | ACCEPTED RISK | Tabel panjang adalah keputusan desain. |
| P2-09 | PARTIAL | 30/30 token contrast lolos; axe/Lighthouse/screen-reader belum. |

Secara lokal postur keamanan tetap **PASS WITH WARNINGS**. Kesiapan produksi tetap **CONDITIONAL** karena gate target belum dijalankan.

---

## 10. Domain and HTTPS

| Item | Assessmen | Status |
|---|---|---|
| Domain resmi | Belum diputuskan pengguna; template memakai `https://<domain-resmi>` | `REQUIRES USER DECISION` |
| DNS | Tidak diubah pada 9.12 | STOP dipatuhi |
| HTTPS | Wajib. HTTP harus redirect ke HTTPS. | `REQUIRES TARGET ENVIRONMENT` |
| Sertifikat TLS | Harus valid dan otomatis diperbarui; mekanisme penyedia belum dipilih | `REQUIRES USER DECISION` |
| HSTS | `SECURITY_HSTS_ENABLED=true` hanya di template; aktif hanya bila request aman dan proxy terpercaya benar | `REQUIRES TARGET ENVIRONMENT` |
| Proxy headers | `TRUSTED_PROXIES` harus berisi IP proxy/TLS terminator, bukan `*` | `REQUIRES USER DECISION` + target verification |
| Cookie Secure | Template `SESSION_SECURE_COOKIE=true` | READY sebagai template, target belum diverifikasi |
| APP_URL | Harus final sebelum deploy karena memengaruhi URL, cookie, dan passkeys | `REQUIRES USER DECISION` |
| Passkeys | `relying_party_id` dan `allowed_origins` berasal dari `APP_URL` | Perlu uji setelah domain final |
| VITE_API_BASE_URL | Template kosong; tidak ada konsumsi API eksternal nyata yang terdokumentasi | READY sebagai template |
| CDN | Tidak diperlukan untuk deployment awal; dapat diputuskan kemudian | `REQUIRES USER DECISION` |

Jangan mengubah DNS atau membeli domain pada fase ini. Domain menjadi prasyarat untuk mengisi `APP_URL`, `MAIL_FROM_ADDRESS`, passkeys, dan HSTS.

---

## 11. Backup and recovery

### Kemampuan yang sudah ada

| Komponen | Fungsi | Status |
|---|---|---|
| `php artisan app:backup --path=<dir>` | Snapshot SQLite via `VACUUM INTO`, menyalin `storage/app`, menulis `manifest.json` | Tersedia di kode |
| `php artisan app:verify-backup <dir>` | Verifikasi checksum, `integrity_check`, `foreign_key_check`, daftar migrasi | Tersedia di kode |
| `scripts/restore-drill.php <backup> <temp>` | Simulasi restore ke direktori temp; tidak menyentuh DB produksi | Tersedia di kode |
| `SQLiteBackupTest` | Unit test snapshot SQLite | Tersedia di test |
| `storage/backups` | Belum ada saat audit | Tidak aktif |

### Rekomendasi desain

| Aspek | Rekomendasi | Status |
|---|---|---|
| Database backup | `app:backup` sebelum deploy dan terjadwal harian | `REQUIRES USER DECISION` untuk jadwal |
| File backup | Sertakan seluruh `storage/app`, terutama `private` | READY di tooling |
| Frequency | Minimal: harian + setiap kali sebelum deploy. Disarankan: harian + pre-deploy + weekly offsite copy. | Proposed; butuh persetujuan |
| Retention | Minimal 14 hari; disarankan 30 hari lokal + 90 hari offsite bila regulasi mengizinkan | `REQUIRES USER DECISION` |
| Offsite | Backup harus disimpan di lokasi berbeda dari server aplikasi | `REQUIRES USER DECISION` |
| Encryption | Enkripsi backup saat transit dan at rest; kunci terpisah dari server aplikasi | `REQUIRES USER DECISION` |
| Backup monitoring | Alert bila backup gagal, checksum mismatch, atau backup age melebihi RPO | `REQUIRES TARGET ENVIRONMENT` |
| Verification | `app:verify-backup` setiap backup; restore drill pada salinan sebelum produksi | READY parsial; produksi belum diuji |
| RPO usulan | Minimal 24 jam; disarankan 1 jam bila backup berhasil dijadwalkan | Proposed; butuh persetujuan |
| RTO usulan | Minimal 4 jam; disarankan 1-2 jam dengan runbook dan drill | Proposed; butuh persetujuan |

### Restore process yang disarankan

1. Stop web worker, queue worker, dan scheduler.
2. Ambil backup terakhir yang sudah diverifikasi.
3. Jalankan `restore-drill.php` ke direktori temp.
4. Verifikasi `RESTORE_DRILL_OK`, integritas SQLite, FK bersih, daftar migrasi sesuai versi kode, dan jumlah file sesuai manifest.
5. Baru setelah drill lolos, timpa DB dan `storage/app` produksi dari backup yang sama.
6. Pastikan kode yang dipulihkan sesuai dengan skema backup.
7. Jalankan `migrate:status`, cek `public/storage` tetap tidak ada, clear/cache ulang bila perlu, lalu smoke test.

Tidak ada backup produksi yang dibuat, tidak ada file backup yang diubah, dan tidak ada restore drill yang dijalankan pada 9.12.

---

## 12. Deployment workflow

Workflow yang disarankan (belum dibuat pipeline-nya):

1. **Local development** — perubahan hanya di workspace lokal, dengan gate PHP/JS.
2. **Git commit/tag** — prasyarat baru karena workspace saat ini bukan Git repo. Catat commit hash dan waktu deploy.
3. **Testing** — `php artisan test --compact`, test keamanan, `npm test`, `npm run types:check`, `composer audit`.
4. **Build** — hasil `npm run build` menjadi artefak `public/build`; jangan regenerate di server produksi bila tidak perlu.
5. **Backup target** — jalankan `app:backup` dan `app:verify-backup` sebelum perubahan.
6. **Deploy artefak** — kirim kode/build ke target; gunakan release directory/symlink bila memungkinkan.
7. **Dependencies** — `composer install --no-dev --optimize-autoloader`; jangan `composer setup`.
8. **Cache** — `config:clear && config:cache`, `route:clear && route:cache`, `view:clear && view:cache`.
9. **Migration review** — `migrate:status`; jalankan migrasi hanya bila ada pending dan backup terverifikasi.
10. **Process restart** — restart PHP-FPM, queue worker, dan pastikan cron scheduler aktif.
11. **Smoke test** — login, dashboard, 403 petugas, privat file, HTTPS/header, password change, export CSV.
12. **Monitoring** — pantau 5xx, 419, failed jobs, disk, log error, backup age.
13. **Rollback readiness** — release sebelumnya dan backup tetap tersedia sampai masa observasi selesai.

### Manual vs CI/CD

| Mode | Penilaian |
|---|---|
| Manual | Cocok untuk deploy awal karena environment target belum ada dan keputusan pengguna masih OPEN. Perlu checklist tertulis dan bukti backup. |
| CI/CD | Cocok setelah Git repo/remote tersedia. `.github/workflows/tests.yml` sudah ada, tetapi menjalankan `composer setup` di CI; ini boleh untuk environment ephemeral, bukan untuk produksi. Perlu pipeline deploy terpisah yang tidak menjalankan `key:generate`/`migrate --force`. |
| Keputusan | `REQUIRES USER DECISION` untuk manual atau CI/CD, ownership, dan approval gate. |

Tidak ada pipeline, workflow deploy, atau konfigurasi CI baru yang dibuat pada 9.12.

---

## 13. Rollback plan

| Area | Rencana | Risiko/catatan |
|---|---|---|
| Application rollback | Simpan release sebelumnya; alihkan symlink/path ke release lama; restart PHP-FPM/worker | Pastikan kode lama kompatibel dengan DB yang dipulihkan. |
| Database rollback | Restorasi dari backup `app:backup` yang terverifikasi, bukan `migrate:rollback` sebagai strategi utama | `migrate:rollback` berisiko karena `down()` destruktif pada beberapa migrasi. |
| Migration risks | Sebelum deploy: `migrate:status`, comparison migration 52 file, backup. Sesudah gagal: restore snapshot penuh | Jangan anggap rollback migrasi aman setelah data produksi masuk. |
| File storage | Pulihkan `storage/app` dari backup yang sama dengan DB | Jangan hapus file baru sebelum backup terverifikasi; bedakan file historis vs orphan. |
| Environment variables | Simpan salinan `.env` produksi versi sebelumnya di lokasi aman; gunakan hanya untuk rollback | Jangan regenerate `APP_KEY` saat rollback. |
| DNS | Hindari perubahan DNS saat deploy bila tidak perlu; TTL rendah hanya bila cutover direncanakan | DNS propagation memperlambat rollback. Tidak ada perubahan DNS di 9.12. |
| Cache | Clear/cache ulang setelah rollback bila config/route/view berubah | `APP_MAINTENANCE_DRIVER=file`; pastikan status maintenance tidak tertinggal. |
| Session | Session disimpan di DB; schema rollback bisa membuat data session tidak kompatibel | Usahakan maintenance window dan informasikan user. |
| Queue worker | Stop worker sebelum restore; restart setelah kode/DB konsisten | Failed jobs dari versi baru perlu ditinjau. |
| Deployment failure | Jika smoke test gagal sebelum migrasi: alihkan ke release lama tanpa restore DB. Jika sesudah migrasi: restore backup penuh. | Tentukan titik keputusan sebelum deploy. |
| Recovery verification | `RESTORE_DRILL_OK`, `integrity_check=ok`, FK 0, 52 migrasi sesuai, smoke test lolos | Checklist lama masih 46/46; harus diperbarui. |

Rollback produksi **belum pernah diuji**. Ini menjadi gate sebelum deploy pertama.

---

## 14. Monitoring

| Area | Yang dipantau | Rekomendasi | Status |
|---|---|---|---|
| Uptime | HTTP 200 pada `/up` dan halaman login | Uptime check eksternal dengan alert | `REQUIRES USER DECISION` |
| Error rate | 5xx, 419 CSRF, exception Laravel | Log harian + error tracking bila disetujui | Parsial |
| Security | Header tambahan, auth failures, throttle 429 | Audit berkala dan alert anomali | `REQUIRES TARGET ENVIRONMENT` |
| Queue | Failed jobs, panjang antrean, worker mati | Alert bila `failed_jobs` bertambah atau worker down | `REQUIRES TARGET ENVIRONMENT` |
| Scheduler | `schedule:run` terakhir berjalan | Cron heartbeat/log | `REQUIRES TARGET ENVIRONMENT` |
| Disk | DB, `storage/app/private`, log, backup | Threshold warning sebelum penuh | `REQUIRES TARGET ENVIRONMENT` |
| Database | Integritas, ukuran, session/cache growth | `app:verify-backup` + ukuran harian | `REQUIRES TARGET ENVIRONMENT` |
| Backup | Backup age, checksum, offsite copy | Alert bila tidak sesuai RPO | `REQUIRES USER DECISION` |
| TLS | Sertifikat expired | Alert sebelum expiry | `REQUIRES TARGET ENVIRONMENT` |
| Dependency | Advisory Composer/npm | `composer audit` berkala dalam pipeline/test | READY sebagai proses; belum terjadwal |

Monitoring saat ini hanya berupa log lokal. Tidak ada sistem alert eksternal yang terkonfigurasi.

---

## 15. Operational readiness

| Kebutuhan | Kondisi | Rekomendasi |
|---|---|---|
| Documentation | Tidak ada `README.md`; tersedia `ADMIN_GUIDE.md`, `USER_GUIDE.md`, `DEPLOYMENT_CHECKLIST.md`, `ROUTING.md`, `docs/master-data/*` | Buat indeks dokumentasi pada fase terpisah; jangan ubah di 9.12. |
| Admin responsibilities | `ADMIN_GUIDE.md` dan `USER_RESPONSIBILITY_MATRIX.md` menjelaskan admin/petugas/modul/posisi ISO | Tetapkan admin teknis dan admin aplikasi sebelum deploy. |
| User support | `USER_GUIDE.md` tersedia untuk petugas | Sosialisasi alur login, ganti password, upload, dan lapor error. |
| Maintenance window | Belum diputuskan | `REQUIRES USER DECISION` |
| Patch OS/PHP | Belum ada target/server | Jadwalkan patch rutin setelah provisioning. |
| Dependency update | `composer audit` bersih pada 9.11D.5 | Lakukan update pada fase terpisah dengan test, bukan saat deploy. |
| Log retention | `daily`, `max_files=14` di config | Pastikan target menjalankan rotasi dan tidak menyimpan log di document root. |
| Incident response | Belum ada runbook insiden produksi | Susun kontak, eskalasi, dan langkah isolasi. |
| Backup ownership | Belum diputuskan | `REQUIRES USER DECISION` |
| Git/repo ownership | Workspace bukan Git repo | `REQUIRES USER DECISION` |
| Documentation drift | `ADMIN_GUIDE.md` masih menyebut `storage:link`, 84 tabel/46 migrasi, dan beberapa modul `public`; checklist menyebut 46/46; aktual 86 tabel/52 migrasi dan private storage | Koreksi pada fase dokumentasi terpisah. |
| CI drift | Workflow CI PHP 8.5/Node 22; lokal PHP 8.4/Node 24 | Tetapkan versi target dan selaraskan CI bila dipakai. |

Secara fungsional aplikasi memiliki dokumentasi operasional dasar, tetapi belum ada ownership produksi, runbook insiden, Git remote, atau jadwal maintenance yang disetujui.

---

## 16. Cost estimate

Tidak ada harga provider aktual yang diverifikasi pada assessment ini. Sesuai batas instruksi, tidak ada penawaran vendor yang dijadikan dasar dan tidak ada pembelian. Angka berikut sengaja tidak dicantumkan; gunakan kategori relatif dan formula sebagai budget placeholder yang harus diganti dengan penawaran aktual.

| Komponen | Minimal | Recommended | Growth | Status |
|---|---|---|---|---|
| Hosting | Rendah | Sedang | Sedang-Tinggi | Belum terverifikasi |
| Domain | Rendah, umumnya tahunan | Rendah, tahunan | Rendah, tahunan | Belum terverifikasi |
| SSL | Rendah/Nol bila diplatform | Rendah/Nol bila terkelola | Rendah/Nol bila terkelola | Belum terverifikasi |
| Database | Termasuk hosting/VPS | Sedang bila terkelola | Sedang-Tinggi | Belum terverifikasi |
| Storage privat | Termasuk VPS | Termasuk VPS/platform | Sedang bila object storage | Belum terverifikasi |
| Backup/offsite | Rendah | Sedang | Sedang-Tinggi | Belum terverifikasi |
| Email | Rendah bila SMTP basic | Rendah-Sedang | Sedang | Belum terverifikasi |
| Monitoring | Nol/Rendah dengan tool ringan | Rendah-Sedang | Sedang | Belum terverifikasi |
| CDN | Tidak diperlukan awal | Tidak wajib | Sedang bila dipakai | Belum terverifikasi |
| Maintenance | Internal/local | Internal + vendor/support | Tim/ops lebih besar | Belum terverifikasi |

### Formula estimasi

```text
Biaya_bulanan = hosting + database + storage + backup + email + monitoring + maintenance + (CDN bila dipakai)
Biaya_tahunan = 12 x Biaya_bulanan + domain_tahunan + SSL_tahunan_bila_terpisah
```

Skenario:

| Skenario | Definisi | Status |
|---|---|---|
| Minimal | Shared/VPS entry, DB lokal, backup manual offsite, monitoring minimal, email basic | Cocok hanya bila provider mendukung SSH/cron/worker/private storage; belum terverifikasi. |
| Recommended | VPS/managed Laravel single-node, DB terkelola atau lokal, queue worker, scheduler, backup harian offsite, monitoring dasar | Rekomendasi teknis; biaya belum terverifikasi. |
| Growth | Kapasitas lebih besar, backup retention lebih lama, monitoring penuh, possibly CDN/DB terkelola | `REQUIRES USER DECISION` dan penawaran aktual. |

Biaya akhir tidak dapat ditetapkan tanpa pilihan provider, domain, database, backup lokasi, email, dan model maintenance.

---

## 17. User decisions

Keputusan berikut harus diambil pengguna. Rekomendasi teknis diberikan, tetapi tidak menggantikan keputusan pengguna terkait biaya atau kepemilikan.

| Keputusan | Pilihan | Rekomendasi teknis | Status |
|---|---|---|---|
| Hosting | Shared / VPS / Managed Laravel / Cloud | VPS atau managed Laravel dengan worker + scheduler + private storage | `REQUIRES USER DECISION` |
| Provider | Berbagai provider; tidak disebutkan dalam assessment | Bandingkan harga aktual, dukungan PHP 8.3+, SSH, cron, worker, backup | `REQUIRES USER DECISION` |
| OS | Linux LTS / lain | Linux LTS | `REQUIRES USER DECISION` |
| Web server | Nginx / Apache | Nginx + PHP-FPM | `REQUIRES USER DECISION` |
| PHP runtime | 8.3 / 8.4 / 8.5 | 8.3 atau 8.4 | `REQUIRES USER DECISION` |
| Database | SQLite / MySQL / PostgreSQL | MySQL 8 atau PostgreSQL 16; uji kompatibilitas migrasi | `REQUIRES USER DECISION` |
| Domain | Domain resmi instansi | Domain final sebelum `APP_URL` dan passkeys | `REQUIRES USER DECISION` |
| SSL/TLS | Platform-managed / sertifikat sendiri | CA terpercaya + auto renewal + HSTS setelah verifikasi | `REQUIRES USER DECISION` |
| Storage | Lokal VPS / managed persistent / object storage privat | `storage/app/private` persisten, bukan public URL | `REQUIRES USER DECISION` |
| Backup location | Same host / offsite / cloud backup | Offsite terenkripsi, terpisah dari server aplikasi | `REQUIRES USER DECISION` |
| Retention & RPO/RTO | 14/30/90 hari; RPO 24h/1h; RTO 4h/1-2h | Tetapkan tertulis; proposal ada di Bagian 11 | `REQUIRES USER DECISION` |
| Deployment method | Manual / CI/CD | Manual untuk awal, CI/CD setelah Git remote siap | `REQUIRES USER DECISION` |
| Git repository | Buat remote / tidak | Perlu versioning untuk artefak dan rollback | `REQUIRES USER DECISION` |
| Email | Log / SMTP internal / email provider | SMTP/API nyata bila reset password wajib | `REQUIRES USER DECISION` |
| Monitoring | Log lokal / uptime / error tracking / full stack | Minimal uptime + error + disk + backup age | `REQUIRES USER DECISION` |
| Maintenance window | Jam kerja / luar jam kerja | Luar jam kerja dengan backup + smoke test | `REQUIRES USER DECISION` |
| Budget | Minimal / recommended / growth | Recommended architecture; angka harus diverifikasi | `REQUIRES USER DECISION` |
| D4-02 workflow rule | Perketat/upload per objek atau terima risk | Putuskan aturan kepemilikan upload arsip | `REQUIRES USER DECISION` |
| D5-01 remediation | Remediasi sebelum deploy atau residual | Remediasi terpisah disarankan | `REQUIRES USER DECISION` |
| SSR Inertia | Aktifkan SSR / nonaktifkan / tunda | Putuskan sebelum target final karena config aktif tanpa bundle | `REQUIRES USER DECISION` |
| Residual risk acceptance | Terima atau remediasi | Tandatangani residual yang diterima | `REQUIRES USER DECISION` |

Jika keputusan di atas belum diambil, proses harus berhenti pada tahap perencanaan. Tidak ada keputusan atas nama pengguna yang dibuat pada 9.12.

---

## 18. Deployment checklist assessment

Status digunakan sesuai instruksi: READY, NOT READY, NOT VERIFIED, NOT APPLICABLE, REQUIRES USER DECISION, REQUIRES TARGET ENVIRONMENT.

| Checklist | Status | Alasan ringkas |
|---|---|---|
| 1. Gate lokal `php artisan test --compact` | READY | 301 passed / 2 skipped pada 9.11D.5; tidak diulang di 9.12. |
| 1. Gate lokal `npm test` | READY | 46/46 pada 9.11D.5; tidak diulang karena efek regenerasi Wayfinder. |
| 1. Gate lokal `npm run types:check` | READY | EXIT=0 pada 9.11D.5. |
| 1. Gate lokal `npm run build` | READY dengan catatan | EXIT=0 pada 9.11D.4 artefak build; tidak diulang di 9.12. |
| 1. `composer audit --locked` | READY | 0 advisory pada 9.11D.5. |
| 1. Pint/PHPStan pada file yang diubah | NOT VERIFIED | 9.11D.5 memakai `php -l` dan `types:check` JS; bukti Pint/PHPStan tidak termasuk artefak 9.12. |
| 1. Catat commit/artefact version | NOT READY | Workspace bukan Git repository. |
| 1. Jangan `composer setup` / `migrate --force` di produksi | READY | Prosedur tercantum; tidak dijalankan. |
| 1. Tidak ada perubahan data produksi dari audit | READY | Tidak ada environment produksi; 9.12 read-only. |
| 2. Salin konfigurasi dari `.env.production.example` | REQUIRES TARGET ENVIRONMENT | Template ada, target belum ada. |
| 2. `APP_KEY` dibuat sekali saat bootstrap | REQUIRES TARGET ENVIRONMENT | Tidak ada rotasi/generate di 9.12. |
| 2. HTTPS aktif + redirect | REQUIRES TARGET ENVIRONMENT | Domain/TLS belum ditentukan. |
| 2. Cookie aman | READY sebagai template | `Secure/HttpOnly/SameSite=lax` ada di template; target belum diverifikasi. |
| 2. Akses `.env`, `storage`, `database`, `backups` tidak publik | REQUIRES TARGET ENVIRONMENT | Struktur lokal benar; web server target belum ada. |
| 2. `VITE_API_BASE_URL` kosong | READY | Template kosong. |
| 2. `OPENAI_API_KEY` kosong | READY | Template kosong; kebijakan AI tercatat. |
| 2A. `APP_ENV/APP_DEBUG/APP_URL/LOG_LEVEL` setelah config cache | REQUIRES TARGET ENVIRONMENT | Baru dapat diverifikasi di target. |
| 2A. `TRUSTED_PROXIES` eksplisit | REQUIRES USER DECISION | Perlu IP proxy/TLS terminator; jangan `*`. |
| 2A. HSTS end-to-end | REQUIRES TARGET ENVIRONMENT | HSTS template true; HTTPS/proxy belum diverifikasi. |
| 2A. Header keamanan aktif | READY di kode | Verifikasi respons target masih diperlukan. |
| 2A. Boost/DevTools false | READY di template | Verifikasi target masih diperlukan. |
| 2A. Log daily/14 hari | READY di config/template | Lokal `.env` memakai `single`; produksi harus memakai template. |
| 3. Backup sebelum deploy | REQUIRES TARGET ENVIRONMENT | Tidak ada produksi; tidak dibuat. |
| 3. Backup berisi DB + storage-app + manifest | READY di tooling | `app:backup` menyediakan. |
| 3. Verifikasi backup lolos | READY di tooling lokal | `app:verify-backup` tersedia; target belum dijalankan. |
| 3. Backup offsite | REQUIRES USER DECISION | Lokasi belum dipilih. |
| 3. Retensi dan enkripsi backup | REQUIRES USER DECISION | Belum ditetapkan. |
| 3. Gunakan `VACUUM INTO` | READY | Diimplementasikan di `SQLiteBackup`. |
| 4. Deploy tanpa `composer setup` | READY sebagai prosedur | Tidak dijalankan. |
| 4. `composer install --no-dev --optimize-autoloader` | REQUIRES TARGET ENVIRONMENT | Belum ada target. |
| 4. `npm ci`/artefak build terverifikasi | REQUIRES TARGET ENVIRONMENT | Build lokal tersedia; target belum. |
| 4. Config/route/view cache | REQUIRES TARGET ENVIRONMENT | Belum dijalankan. |
| 4. `migrate:status` 46/46 Ran | NOT READY | Drift: aktual 52 migrasi, dokumentasi/checklist masih 46. |
| 4. Migrasi hanya setelah backup | READY sebagai prosedur | Tidak ada migrasi di 9.12. |
| 4. Jangan `storage:link` / `public/storage` | READY | Tidak ada symlink; target harus diverifikasi. |
| 4. `optimize:clear` hanya troubleshooting | READY sebagai prosedur | Tidak dijalankan. |
| 5. Direktori storage writable | REQUIRES TARGET ENVIRONMENT | Permission target belum diverifikasi. |
| 5. `storage/backups` di luar document root | REQUIRES TARGET ENVIRONMENT | Lokasi backup belum diputuskan. |
| 5. Rekonsiliasi orphan pada salinan | REQUIRES TARGET ENVIRONMENT | Tidak boleh cleanup di produksi; belum dilakukan. |
| 5. Upload sensitif di disk privat | READY | `FILESYSTEM_DISK=local`, root privat. |
| 5. Akses privat via `private.file` | READY dengan catatan | D4-01 tertutup; D4-02 masih DEFERRED. |
| 5. Disk public tidak diekspos | READY lokal | `public/storage` absent; target perlu verifikasi. |
| 6. Cron scheduler aktif | REQUIRES TARGET ENVIRONMENT | Command tersedia; cron belum ada. |
| 6. Queue worker aktif | REQUIRES TARGET ENVIRONMENT | Konfigurasi ada; worker belum ada. |
| 6. Command terjadwal tersedia | READY | 3 command di `routes/console.php`. |
| 6. Belum ada scheduled backup | READY | Sesuai kondisi aktual; penambahan但 setelah keputusan. |
| 7. Smoke login admin | REQUIRES TARGET ENVIRONMENT | Tidak ada target. |
| 7. Smoke 403 petugas | REQUIRES TARGET ENVIRONMENT | Tidak ada target. |
| 7. Smoke sidebar master_data | REQUIRES TARGET ENVIRONMENT | Tidak ada target. |
| 7. Smoke riwayat own record | REQUIRES TARGET ENVIRONMENT | Tidak ada target. |
| 7. Buat/edit data uji di lingkungan uji | NOT APPLICABLE | Tidak ada lingkungan uji/target pada 9.12. |
| 7. Smoke export CSV | REQUIRES TARGET ENVIRONMENT | Tidak ada target. |
| 7. Smoke ganti password | REQUIRES TARGET ENVIRONMENT | Tidak ada target. |
| 7. Smoke upload/download privat | REQUIRES TARGET ENVIRONMENT | Tidak ada target. |
| 7. Smoke `APP_DEBUG=false` | REQUIRES TARGET ENVIRONMENT | Lokal `true`; target belum. |
| 7. Smoke HTTPS + header + Boost/DevTools | REQUIRES TARGET ENVIRONMENT | Tidak ada target. |
| 8. Stop worker/web/scheduler untuk rollback | REQUIRES TARGET ENVIRONMENT | Prosedur tercatat; target belum. |
| 8. Restore ke direktori temp | READY di tooling | `restore-drill.php` tersedia. |
| 8. Verifikasi drill 46/46 | NOT READY | Drift ke 52 migrasi; prosedur perlu update. |
| 8. Timpa DB/storage dari backup | REQUIRES TARGET ENVIRONMENT | Tidak dilakukan. |
| 8. Cek migrate:status + symlink + smoke | REQUIRES TARGET ENVIRONMENT | Tidak ada target. |
| 8. Restore produksi belum diuji | NOT READY | Sesuai catatan checklist; drill produksi wajib. |
| 9. Checklist lengkap & ditandatangani | NOT READY | Belum ada target dan owner. |
| 9. Residual dicatat bila tidak dipenuhi | READY | Laporan ini mendokumentasikan residual. |

Ringkasan: sebagian besar item **READY di kode/template**, tetapi hampir semua item yang bergantung environment target berstatus `REQUIRES TARGET ENVIRONMENT`. Tiga item secara eksplisit `NOT READY`: versioning Git, angka migrasi 46/46 yang drift, dan restore produksi yang belum diuji.

---

## 19. Residual findings

### Deployment blocker

| Finding | Status | Alasan |
|---|---|---|
| Environment target belum tersedia | OPEN | Tidak ada hosting, domain, TLS, config cache, atau header aktual untuk diverifikasi. |
| Keputusan pengguna OPEN | OPEN | Hosting, domain, DB, email, backup, monitoring, budget, ownership belum diputuskan. |
| Workspace bukan Git repo | OPEN | Tidak ada commit hash/artefak rilis untuk audit dan rollback. |
| Production restore drill belum diuji | OPEN | Checklist sendiri menyatakan belum pernah diuji. |
| Drift migrasi 46 vs 52 | OPEN | Checklist dan ADMIN_GUIDE perlu diselaraskan sebelum gate produksi. |
| Email produksi `MAIL_MAILER=log` | OPEN | Reset password tidak terkirim sebagai email nyata. |
| SSR Inertia aktif tanpa bundle/process | OPEN | Perlu keputusan sebelum target final. |

### Recommended before deployment

| Finding | Status | Rekomendasi |
|---|---|---|
| D5-01 CSRF token redaction | OPEN | Tambah `csrf_token` ke redact keys dan prune snapshot pada fase remediasi terpisah. |
| D4-02 upload authorization | DEFERRED | Putuskan aturan workflow, lalu terapkan otorisasi per-objek dan negative test. |
| CSP `'unsafe-inline'` | DEFERRED | Evaluasi nonce/hash lintas Inertia/Vite. |
| P2-09 accessibility tooling | DEFERRED | Jalankan axe/Lighthouse/screen-reader audit terpisah. |
| Cross-browser testing | OPEN | Uji browser target sebelum sign-off. |
| Penetration testing | OPEN | Jadwalkan pengujian eksternal. |
| Scheduled backup | OPEN | Tambahkan hanya setelah backup manual dan drill produksi terverifikasi. |

### Acceptable residual risk

| Finding | Status | Catatan |
|---|---|---|
| P2-08 | ACCEPTED RISK | Keputusan desain tabel panjang. |
| Admin bypass | ACCEPTED RISK | Konsisten dengan model ancaman D.2.1. |
| Nilai master nonaktif historis | ACCEPTED RISK | F-4/F-5 dari audit sebelumnya. |
| Akun demo lokal | ACCEPTED RISK | Tidak diubah sesuai instruksi; UI/seeder sudah dibersihkan. |
| D5-02 generated TS churn | ACCEPTED RISK | Efek samping tooling, bukan perubahan logika. |

### Post-deployment improvement

| Finding | Rekomendasi |
|---|---|
| Monitoring terpusat | Tambahkan error tracking/uptime agent setelah deployment stabil. |
| CSP hardening | Implementasikan nonce/hash setelah regresi UI teruji. |
| Accessibility penuh | Audit axe/Lighthouse/screen reader berkala. |
| SSR | Putuskan dan uji setelah artefak produksi stabil. |
| Dependency lifecycle | Jadwalkan audit/update rutin dengan test gate. |
| Documentation refresh | Perbarui 84/46 menjadi 86/52 dan hapus instruksi `storage:link`. |

---

## 20. Deployment risks

| Risiko | Likelihood | Impact | Mitigasi |
|---|---|---|---|
| DB migration gagal/kehilangan data saat pindah engine | Sedang | Tinggi | Uji migrasi di engine target; backup terverifikasi; jangan `migrate --force`. |
| Rollback `migrate:rollback` merusak data | Sedang | Tinggi | Restorasi backup penuh; identifikasi `down()` destruktif. |
| Dokumen privat terekspos | Rendah | Tinggi | Tidak buat `public/storage`; web server blokir `/storage`; uji `private.file` 403/404. |
| D4-02 disalahgunakan | Sedang | Sedang | Keputusan workflow + otorisasi per objek sebelum produksi bila diperlukan. |
| D5-01 token lokal bocor | Rendah | Rendah-Sedang | DevTools false di produksi; remediasi snapshot lokal terpisah. |
| TLS/proxy salah dikonfigurasi | Sedang | Tinggi | `TRUSTED_PROXIES` eksplisit; uji HSTS hanya setelah HTTPS end-to-end. |
| Cookie tidak Secure di produksi | Sedang | Tinggi | Verifikasi template target; smoke test cookie flag. |
| Queue worker/scheduler tidak jalan | Sedang | Sedang | Supervisor/systemd + cron; monitoring failed jobs. |
| Session/cache DB tumbuh | Sedang | Rendah-Sedang | Monitoring ukuran tabel, cleanup session expired. |
| Email reset tidak terkirim | Tinggi | Sedang | Putuskan SMTP/email provider; smoke test forgot-password. |
| Backup tidak tersedia saat insiden | Sedang | Tinggi | Backup harian + offsite + `app:verify-backup` + alert backup age. |
| Restore drill lolos di lokal tetapi beda di target | Sedang | Tinggi | Lakukan drill pada salinan environment target sebelum deploy. |
| Tidak ada Git version | Tinggi | Sedang | Buat remote/tag sebelum deployment; simpan artefak rilis. |
| Docs drift menyesatkan operator | Tinggi | Sedang | Perbarui checklist/ADMIN_GUIDE pada fase terpisah. |
| SSR aktif tanpa proses | Sedang | Sedang | Putuskan SSR; uji halaman pertama di target. |
| Biaya di luar perkiraan | Sedang | Sedang | Validasi penawaran aktual sebelum pembelian. |
| Perubahan `.env` produksi tidak tersinkron | Sedang | Tinggi | Simpan env versioned; jangan regenerate `APP_KEY`; review per deploy. |

---

## 21. Recommended next stages

Tahap-tahap berikut adalah rekomendasi saja dan **belum dimulai**:

1. **Stage A — User decisions.** Putuskan hosting, provider, domain, database, backup, email, monitoring, budget, ownership, dan residual acceptance. STOP bila belum lengkap.
2. **Stage B — Repository & artefak.** Inisialisasi Git remote/versioning dan tetapkan strategi tag release. Ini bukan perubahan pada 9.12.
3. **Stage C — Environment target provisioning.** Setelah keputusan pengguna, siapkan OS, web server, PHP-FPM, DB, worker, cron, TLS, dan private storage.
4. **Stage D — Production profile verification.** Isi `.env` produksi dari template, cache config/route/view, verifikasi header, HSTS, proxy, cookie, Boost/DevTools false.
5. **Stage E — Migration compatibility test.** Uji 52 migrasi pada engine produksi; perbarui angka 46/46 di checklist dan ADMIN_GUIDE.
6. **Stage F — Remediation decisions.** Tangani D5-01, D4-02, CSP unsafe-inline, SSR, dan email sesuai keputusan pengguna.
7. **Stage G — Backup/restore rehearsal.** Jalankan `app:backup`, `app:verify-backup`, dan `restore-drill.php` pada salinan target; tentukan RPO/RTO final.
8. **Stage H — Deployment rehearsal & go/no-go.** Jalankan smoke test target dan tandatangani `DEPLOYMENT_CHECKLIST.md`.
9. **Stage I — Controlled deployment.** Hanya setelah Stage H lolos, dengan backup dan rollback plan aktif.

9.13 tidak dimulai pada laporan ini.

---

## 22. Final verdict

**VERDICT: CONDITIONAL**

Alasan:

- Arsitektur dan kebutuhan infrastruktur sudah cukup teridentifikasi untuk perencanaan, sehingga assessment tidak berujung pada `NOT READY`.
- Namun masih ada keputusan pengguna yang bersifat fundamental (hosting, domain, database, email, backup, monitoring, biaya, ownership), environment target belum tersedia, Git versioning belum ada, restore produksi belum diuji, dan terdapat residual findings yang perlu disetujui atau diremediasi. Karena itu verdict tidak `READY FOR DEPLOYMENT PLANNING` dalam arti clearance penuh.
- Assessment ini **bukan deployment clearance**. Tidak ada izin untuk membuat production environment, membeli hosting, mengubah DNS, menjalankan migrasi, atau melakukan deploy.

### Integritas akhir 9.12

| Artefak | Nilai |
|---|---|
| Manifest baseline | `%TEMP%\simbpt-912-manifest-before.txt`, 1.064 entri |
| Manifest akhir | `%TEMP%\simbpt-912-manifest-final.txt`, 1.065 entri |
| Delta manifest | 3 entri `Compare-Object` = 1 `PREV` hash DB lama, 1 `NEW` hash DB baru, 1 `NEW` laporan; jumlah berkas bertambah 1 |
| DB baseline | `90616CBB91BD0E304FC46418250AE8D59B2DC003693CEC479D50E5A5B487FC4A` |
| DB selama assessment | Bukan hash statis. Drift yang diamati: `11F04C84...`, `6C04301A...`, `E1FB9323...`; manifest akhir mencatat nilai pada saat dijalankan. |
| Penyebab drift DB | Aktivitas aplikasi lokal di luar assessment (`audit_logs` id 142-146, IP `127.0.0.1`), bukan write dari 9.12. Salinan DB read-only tidak berubah hashnya. |
| `.env` | `FE58C1649B441B78D5B4DB7A16571E0F92CD680989A21B50AD4FA3E026F3C7B6`, tidak berubah |
| `laravel.log` | `F3116ABF3467CA8A1FB07F89F7BA47D05CAA547716FA819DE2DE3141551D83AB`, tidak berubah |
| `browser.log` | `C75DEBB5FD3951F34A9766DE3DDC76C847599FAE890434CFCBF2F4FD482277AE`, tidak berubah |
| Git | Tidak tersedia; manifest SHA-256 menjadi otoritas diff |
| Perubahan workspace oleh 9.12 | Hanya `TAHAP_9_12_DEPLOYMENT_READINESS_ASSESSMENT_REPORT.md`; drift DB berasal dari aktivitas lokal di luar assessment |

### STOP

**STOP — 9.12 ditutup di sini.** Tidak ada 9.13, production environment, DNS change, hosting purchase, deployment, migrasi, perubahan source/config/`.env`/dependency/database/storage, cleanup, Git change, rotasi secret, atau perbaikan D5-01/D4-02/CSP/SSR yang dilakukan.
