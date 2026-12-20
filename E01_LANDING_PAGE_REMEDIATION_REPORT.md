# E-01 — Remediasi Landing Page Petugas ISO

**Tanggal:** 2026-11-25  
**Sumber temuan:** `P0_3_FRESH_SMOKE_TEST_REPORT.md`, error aktif E-01 (P1, direproduksi)  
**Status akhir:** **PASS**  
**Perubahan:** 2 file (1 controller, 1 test) + laporan ini. **Tanpa** migrasi, DML, perubahan skema, konfigurasi produksi, endpoint baru, atau deployment.

---

## 1. Akar Masalah — `PASS` (teridentifikasi)

`app/Http/Controllers/DashboardController.php:35-37` mengalihkan **semua** petugas ke `requests.index`:

```php
if ($request->user()->isPetugas()) {
    return redirect()->route('requests.index');
}
```

Rute `requests.index` (`/permohonan`) berada di grup `Route::middleware('module:brigade,reporting')` (`routes/web.php:716,722`). Petugas dengan `access_modules = ["iso"]` sehingga ditolak oleh `EnsureModuleAccess` dengan 403 “Anda tidak memiliki akses ke modul ini.” Padahal petugas ISO memiliki halaman kerja yang valid: `iso-17025.test-requests.index` (`/iso-17025/permohonan-pengujian`), yang hanya memerlukan `iso.position` + jabatan ISO aktif.

---

## 2. Backup dan File yang Diubah — `PASS`

| Item | Nilai |
|---|---|
| Backup sebelum perubahan | `C:\Users\BPTPH_~1\AppData\Local\Temp\simbpt-e01-backup-20261125-181935\` (berisi `DashboardController.php`, `UserModuleAccessTest.php`) |
| `app/Http/Controllers/DashboardController.php` | Ekstraksi `petugasLandingRoute(User $user)`: brigade → `requests.index`; ISO + jabatan aktif → `iso-17025.test-requests.index`; reporting → `opt-report-recap.index`; tanpa modul yang bisa dibuka → 403 dengan pesan eksplisit. Admin tidak tersentuh. |
| `tests/Feature/UserModuleAccessTest.php` | +4 test regression: landing ISO, landing brigade, landing reporting, ISO tanpa jabatan aktif. |
| `E01_LANDING_PAGE_REMEDIATION_REPORT.md` | Laporan ini (artefak baru). |

**Alasan teknis:** mensyaratkan redirect berbasis `canAccessModule()`, bukan asumsi bahwa setiap petugas adalah petugas Brigade. Pemeriksaan `IsoPersonnel` aktif ditambahkan agar petugas ISO tanpa jabatan tidak dilempar ke halaman yang tetap 403. Urutan brigade → ISO → reporting sengaja dipilih untuk mempertahankan perilaku lama bagi petugas brigade.

---

## 3. Hasil Sebelum / Sesudah — `PASS`

| Skenario | Sebelum | Sesudah | Status |
|---|---|---|---|
| Petugas ISO terverifikasi (`iso-pelayanan-konsumen@admin.com`, jabatan aktif) | Login 302 → `/dashboard` → 302 `/permohonan` → **403 “Akses ditolak”** | Login 302 → `/dashboard` → **302 `/iso-17025/permohonan-pengujian`** → **200** | **PASS** |
| Petugas brigade (`access_modules=["brigade"]`) | 302 `/permohonan` | 302 `/permohonan` (perilaku lama dipertahankan) | **PASS** |
| Petugas reporting (`access_modules=["reporting"]`) | 302 `/permohonan` → **403** | **302 `/rekapitulasi-opt`** → 200 via middleware `module:reporting` | **PASS** |
| Petugas ISO tanpa jabatan aktif | 302 `/permohonan` → 403 dengan pesan modul | **403 langsung**, pesan “Akun Anda belum memiliki modul yang dapat dibuka. Hubungi administrator.” | **PASS** |
| Admin (`admin@admin.com`) | `/dashboard` 200 | `/dashboard` 200 | **PASS** |
| Regresi P0.1 — POST legacy `issue-lhu` | 404 | 404 | **PASS** |
| Log backend/frontend | 159 error historis; 0 error hari ini | Tidak berubah: `laravel.log` 3.300.596 byte / 17.345 baris / 159 ERROR; `browser.log` 0 ERROR tanggal 2026-11-25 | **PASS** |

Bukti HTTP segar: `$env:TEMP\simbpt-e01-http-iso.log`, `$env:TEMP\simbpt-e01-http-admin.log`.

---

## 4. Pengujian — `PASS`

| Pengujian | Sebelum | Sesudah | Status |
|---|---|---|---|
| `php artisan test tests/Feature/UserModuleAccessTest.php` | 8 test | **12 test / 12 lolos / 85 assertion** (`simbpt-e01-targeted.log`) | PASS |
| `php artisan test --compact` | 281 test / 279 lolos / 2 skipped / 2955 assertion | **285 test / 283 lolos / 2 skipped / 2963 assertion** (`simbpt-e01-full-php.log`) | PASS |
| `npx vp test run` | 8 file / 46/46 | **8 file / 46/46** (`simbpt-e01-js.log`) | PASS |
| `php -l` dua file yang diubah | — | No syntax errors detected | PASS |
| Login/logout nyata via HTTPS | E-01 direproduksi | Petugas ISO mendarat 200; logout → 302 `/` | PASS |
| `npx tsc --noEmit` / `npm run build` | Exit 0 (P0.2) | Tidak diulang — tidak ada perubahan TypeScript/CSS | NOT APPLICABLE (berlaku) |

---

## 5. Temuan yang Tetap Terbuka — `WARNING`

| ID | Catatan | Status |
|---|---|---|
| W-01 | 6 rute Inertia buatan aplikasi tidak muncul di `route:list --json` | **WARNING**, tidak disentuh |
| W-02 | Unit Kerja Master Data 0 aktif / dual-write E7 | **WARNING**, tidak disentuh |
| W-03 | `/pelaporan-dpi` dan `/serangan-opt` masih bisa dibuka langsung meski UI “Belum tersedia” | **WARNING**, tidak disentuh |
| W-04 | Akun demo brigade/reporting belum verifikasi; `petugas@admin.com` tidak ada di DB lokal | **WARNING**, tidak disentuh |
| E-01-residual | Petugas dengan **hanya** `master_data` tetap mendapat 403 karena seluruh rute Master Data berada di grup `role:admin` (inkonsistensi lama antara `ACCESS_MODULES` dan rute). Kini pesannya eksplisit, bukan misleading. | **WARNING**, di luar lingkup E-01 |

---

## 6. Risiko — `WARNING`

- Perubahan hanya memengaruhi halaman `/dashboard` untuk peran `petugas`; admin dan tamu tidak berubah.
- Tidak ada data historis, skema, atau konfigurasi produksi yang diubah. Belum dilakukan deployment produksi.
- Seluruh bukti berasal dari lingkungan lokal `sim-bpt.test`; status produksi masih belum diverifikasi.

---

## Kesimpulan

**E-01: PASS.** Error aktif yang direproduksi pada P0.3 telah diperbaiki: petugas ISO kini diarahkan ke halaman permohonan pengujian dan mendapat 200, bukan 403. Petugas brigade mempertahankan landing lama; petugas reporting kini mendapat halaman yang sesuai; admin dan regresi P0.1 tidak terpengaruhi. Suite lengkap naik dari 281 menjadi 285 test dan tetap hijau. Empat warning P0.3 (W-01–W-04) sengaja dibiarkan terbuka menunggu evaluasi Anda.
