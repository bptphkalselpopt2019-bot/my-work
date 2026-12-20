# FASE 10.5 — Security, Backup & Recovery Report

**Tanggal:** 2026-11-26  
**Workspace:** `E:\WEBApp\sim-bpt`  
**Metode:** audit source/konfigurasi + eksekusi backup/verify dengan storage terisolasi di `%TEMP%`  
**Perubahan environment target:** TIDAK ADA

---

## 1. Executive Summary

- Kontrol keamanan inti sudah terpasang di kode: role/module/position gate, active-user revocation, forced password change produksi, throttling reset, security headers, private-file allowlist, dan ISO authorization default-deny.
- Dua residual yang bisa ditutup lokal sudah ditutup: **D5‑01** (`csrf_token` kini diredaksi) dan **D4‑02** (upload arsip ISO terverifikasi per objek).
- Tooling backup/verifikasi **berhasil diuji end-to-end** di direktori temp: `app:backup` exit 0, `app:verify-backup` exit 0 dengan 52 migrasi dan FK bersih.
- Restore produksi, backup terjadwal, RPO/RTO, offsite, retensi, enkripsi, dan verifikasi header/TLS target **tetap NOT READY** karena environment target belum ada.
- `public/storage` tidak ada; hash `.env` tetap `FE58C1…` dan profil lokal masih `local`/debug/`http`/`log`.

**Verdict:** `SECURITY CONTROLS IMPROVED — BACKUP TOOLING VERIFIED — PRODUCTION RECOVERY NOT READY`.

---

## 2. Status Kontrol Keamanan

| Kontrol | Bukti | Status |
|---|---|---|
| Role/admin gate | `EnsureRole.php:11-24`, `bootstrap/app.php:52-56` | READY lokal |
| Module gate | `EnsureModuleAccess.php:11-24` | READY lokal; admin bypass by design |
| Posisi ISO | `EnsureIsoPersonnelPosition.php:12-35` | READY lokal |
| User nonaktif | `EnsureUserIsActive.php:16-40` | READY lokal |
| Password change produksi | `EnsurePasswordChanged.php:11-27` | READY lokal |
| Reset throttle | `ThrottlePasswordReset.php:14-25` | READY lokal |
| Security headers + HSTS opt-in | `AddSecurityHeaders.php:14-47`, `config/security.php:32-35` | READY lokal; target belum diverifikasi |
| Private file | `PrivateFile.php:15-65`, `PrivateFileController.php:16-36`, `routes/web.php:58-62`, `config/filesystems.php:33-39` | READY lokal; `public/storage` absent |
| ISO authorization | `IsoAuthorization.php` default deny + admin bypass | READY lokal; D4‑02 upload ditutup 10.4 |
| D5‑01 redaction | `config/inertia.php:107-115` | CLOSED untuk redaction; snapshot lama belum di-prune |
| CSP | `config/security.php:22` masih `'unsafe-inline'` | OPEN / DEFERRED |
| Admin bypass | Diterima sebagai risiko terdokumentasi | ACCEPTED residual |
| Akun demo/NIP | Data lokal tetap; tidak diubah | ACCEPTED lokal / blocker produksi |

Verifikasi tinker: `in_array('csrf_token', config('inertia.devtools.redact.keys'), true)` → **YES**.

---

## 3. Backup & Restore

### 3.1 Komponen

| Komponen | Sifat | Referensi |
|---|---|---|
| `app:backup` | Menulis snapshot + manifest; bukan read-only | `BackupApplication.php:33-83`, `SQLiteBackup.php:12-27` |
| `app:verify-backup <dir>` | Read-only terhadap artefak | `VerifyBackup.php:15-69`, `SQLiteBackup.php:29-60` |
| `scripts/restore-drill.php` | Menulis tree temp, tidak menyentuh DB produksi | `scripts/restore-drill.php:7,14-44,66-99` |
| `SQLiteBackupTest` | Menulis temp | `tests/Unit/SQLiteBackupTest.php:5-27` |

### 3.2 Eksekusi terverifikasi

Perintah (storage Artisan dialihkan ke temp agar workspace tidak berubah):

```powershell
$env:LARAVEL_STORAGE_PATH='...\opencode\sim-bpt-php-test-storage'
php artisan app:backup --path='...\opencode\sim-bpt-fase105-backup-20261126'
php artisan app:verify-backup '...\opencode\sim-bpt-fase105-backup-20261126'
```

Hasil:

| Item | Nilai |
|---|---|
| `app:backup` exit | 0 — “Tabel: 86 | Migrasi: 52” |
| `app:verify-backup` exit | 0 — “Backup terverifikasi: 1 berkas, 52 migrasi, FK bersih” |
| Artefak | `%TEMP%\opencode\sim-bpt-fase105-backup-20261126` |
| `database.sqlite` | SHA-256 `A909DEC7661D32BD40C1C25F8B1706BCF9551A89337FAD50AF5589156EA4E102`, 1.196.032 byte (VACUUM padat) |
| `manifest.json` | SHA-256 `A1C150A96484809AB6E7780DE267F9BE8A1C3AC42A73FDE965E43D80020C5E30` |

Catatan: karena `LARAVEL_STORAGE_PATH` dialihkan, `storage-app` pada artefak berasal dari skeleton temp, bukan isi `storage/app` workspace. Ini membuktikan mekanisme backup/verifikasi, bukan backup operasional penuh.

### 3.3 Artefak historis (read-only)

| Artefak | Hasil |
|---|---|
| `sim_bpt_9e3_backup.sqlite` | integrity `ok`, FK 0, 84 tabel, SHA-256 `a6bca173…a3367d` |
| `sim_bpt_9e3_restore_test.sqlite` | identik dengan backup 9.8E.3 |
| `sim_bpt_9e4_pre_fix_backup.sqlite` | integrity `ok`, FK 0, 86 tabel, SHA-256 `e1852cc8…046f96` |

`app:verify-backup` terhadap folder lama yang hanya berisi `resources/` gagal karena tidak ada `manifest.json`; ini sesuai kontrak command dan dicatat sebagai keterbatasan artefak lama, bukan kegagalan tooling.

### 3.4 Kesiapan produksi

| Aspek | Status |
|---|---|
| Tooling backup + verify | READY dengan warning cakupan storage di atas |
| Restore drill mekanis historis | READY sebagai bukti mekanisme (`RESTORE_DRILL_OK`) |
| Restore produksi / salinan target | NOT READY — target belum ada |
| Backup terjadwal, offsite, RPO/RTO, retensi, enkripsi | NOT READY — keputusan user belum ada |
| `storage/backups/` workspace | Tidak dibuat/diisi |
| Driver DB target | Belum diputuskan; dukungan SQLite hanya terverifikasi lokal |

---

## 4. Konfigurasi & Eksposur

| Pemeriksaan | Hasil |
|---|---|
| `public/storage` | TIDAK ADA |
| `.env` SHA-256 | `FE58C1649B441B78D5B4DB7A16571E0F92CD680989A21B50AD4FA3E026F3C7B6` (tidak berubah) |
| Profil lokal | `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://sim-bpt.test`, `SESSION_DRIVER=database`, `FILESYSTEM_DISK=local`, `CACHE_STORE=database`, `MAIL_MAILER=log` |
| Template produksi | `.env.production.example` ada; tetap perlu provisioning dan verifikasi target |
| CSP | `script-src/style-src 'self' 'unsafe-inline'` — perlu nonce/hash + regresi UI |

---

## 5. Item yang Masih Open

1. Prune 19 snapshot DevTools lama agar 0 token-shaped value (redact sudah aktif untuk snapshot baru).
2. CSP nonce/hash lintas Inertia/Vite.
3. Verifikasi HSTS, TLS end-to-end, `TRUSTED_PROXIES`, `APP_KEY`, cookie aman, dan header aktif di target.
4. Pastikan DevTools/Boost nonaktif di produksi.
5. Keputusan SSR, email/SMTP, queue worker, scheduler, monitoring, dan incident runbook.
6. Akun demo dan NIP duplikat tidak boleh dibawa ke produksi tanpa keputusan owner.

---

## 6. Kesimpulan

Kontrol keamanan lokal menguat dan tooling backup terverifikasi, tetapi ini bukan security clearance produksi. Verdict akhir tetap **NOT READY** sampai environment target, backup terjadwal/offsite, restore drill target, dan verifikasi header/TLS selesai.

**Verdict:** `SECURITY CONTROLS IMPROVED — BACKUP TOOLING VERIFIED — PRODUCTION RECOVERY NOT READY`. Tidak ada deployment.
