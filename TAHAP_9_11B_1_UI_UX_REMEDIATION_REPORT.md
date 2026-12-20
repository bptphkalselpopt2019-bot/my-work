# Tahap 9.11B.1 — Laporan Remediasi UI/UX (Batch 1)

**Tanggal:** 26 November 2026  
**Ru lingkup:** Maksimal 3 temuan P1 dari `TAHAP_9_11A_UI_UX_AUDIT_REPORT.md`; tanpa perubahan bisnis, peran/izin, database, migrasi, rute, atau refactor besar.  
**Lingkungan uji:** `https://sim-bpt.test` (lokal, `APP_ENV=local`, `APP_DEBUG=true`), PHP 8.4.27, SQLite, Chrome headless 157 melalui CDP port 9223. Akun uji: `admin@admin.com / 123456`. Cookie autentik disimpan di `%TEMP%\simbpt-911a-fresh-cookies.txt`.  
**Status batch:** 3 dari 3 temuan yang dipilih berhasil diperbaiki dan diverifikasi dengan DOM/CDP. Status keseluruhan audit tetap **WARNING**; 6 P1 lain sengaja tidak dikerjakan. Aksesibilitas global belum dinyatakan PASS.

---

## 1. Temuan yang dievaluasi

| Temuan | Ringkasan dari audit 9.11A | Keputusan |
|---|---|---|
| **P1-01** | Menu `Referensi Pengendalian OPT` tampil untuk petugas brigade, tetapi rutenya `role:admin`. | **Tidak dipilih.** Membutuhkan keputusan kebijakan: sembunyikan menu atau buka akses baca. Akun brigade terverifikasi juga tidak tersedia untuk uji browser. |
| **P1-02** | Kartu Dashboard “Pelaporan POPT” menunjuk ke prototipe `/pelaporan-dpi` yang bertanda “Belum tersedia”. | **Dipilih.** Perbaikan satu `href` ke modul rekap aktif. |
| **P1-03** | Empat field dinamis pada `/permohonan/buat` hanya mengandalkan header tabel visual. | **Tidak dipilih sebagai temuan utuh.** Risiko pada mapping error `items.{index}.*` dan state baris dinamis. Satu kontrol ikon ikut diberi nama melalui ruang lingkup P1-07; keempat field tetap belum berlabel. |
| **P1-04** | Field wajib `incident_category` dan `participants` pada `/dokumentasi-kegiatan` tanpa label; 34 field padat. | **Tidak dipilih.** Perlu penyesuaian grid 34 field dan uji ulang tiga viewport. |
| **P1-05** | Enam form aksi pada detail inventaris brigade tidak memiliki guard `processing`. | **Tidak dipilih.** Enam state submit lokal berisiko race/state mismatch jika diubah sekaligus. |
| **P1-06** | Tidak ada skip link pada 57 halaman. | **Dipilih.** Komponen bersama ditambahkan ke layout app, publik, dan auth. |
| **P1-07** | Tombol/link pagination, textarea AI, dan tombol hapus baris tidak memiliki nama programatik. | **Dipilih.** Atribut `aria-label` ditambahkan pada kontrol yang memang tidak memiliki nama. |
| **P1-08** | Penanda `*` pada field laboratorium tidak sinkron dengan atribut `required`. | **Tidak dipilih.** Mengubah `required` dapat mengubah alur validasi dan submit. |
| **P1-09** | Footer publik tidak memfilter tautan modul peran. | **Tidak dipilih.** Membutuhkan keputusan produk apakah tautan publik tetap ditampilkan. |

Catatan: temuan kecil `/login` berupa tombol 16×16 pada hasil CDP telah diselidiki dan diklasifikasikan sebagai **false positive**. Tombol tersebut adalah `<button role="checkbox" id="remember">` dengan `<Label htmlFor="remember">Ingat saya di perangkat ini</Label>` yang valid. Tidak diubah.

---

## 2. Alasan pemilihan

1. **Dampak luas, perubahan terkendali (P1-06).** Skip link menyentuh hampir seluruh aplikasi, tetapi implementasinya hanya berupa komponen presentasional baru dan tiga layout. Tidak ada logika bisnis yang diubah.
2. **Biaya rendah dan risiko rendah (P1-07).** Nama programatik dapat ditambahkan dengan `aria-label` lokal. P1-03 tidak diambil utuh karena perbaikan field dinamis berpotensi mengubah state dan mapping error; hanya tombol hapus ikon yang disertakan di sini.
3. **Jalan buntu nyata, diff minimal (P1-02).** Satu nilai `href` diganti dari prototipe ke halaman rekap yang aktif. Kedua URL return 200, sehingga ini murni koreksi tujuan, bukan perubahan izin atau rute.
4. **Batas aman batch.** P1-01 dan P1-09 memerlukan keputusan kebijakan; P1-04, P1-05, dan P1-08 memiliki risiko perubahan state/validasi. P1-03/P1-04 juga memerlukan penyesuaian tata letak form yang lebih luas.

---

## 3. Temuan yang diperbaiki

| Temuan | Status | Hasil ringkas |
|---|---|---|
| **P1-06 — skip link global** | **Fixed & verified** | `skip=[]` menjadi `skip=["Lewati ke konten utama"]` pada halaman app, auth, dan publik yang diuji. Saat fokus, tautan tampil 177×36 di kiri atas; aktivasi memindahkan fokus ke `MAIN#main-content` dengan `tabindex="-1"`. |
| **P1-07 — kontrol tanpa nama** | **Fixed & verified untuk kontrol yang dipilih** | `/log-aktivitas`: `buttonMissingName` 1→0 dan `linkMissingName` 1→0. `/ai-assistant`: `fieldMissingLabel` 1→0. `/permohonan/buat`: `buttonMissingName` 1→0. Empat field dinamis pada halaman yang sama tetap 4→4 karena P1-03 tidak termasuk batch ini. |
| **P1-02 — kartu Dashboard** | **Fixed & verified** | `href` kartu berubah dari `/pelaporan-dpi` ke `/rekapitulasi-dpi/banjir`. Klik kartu mengarah ke halaman `Rekap Banjir - SIM-BPT` dengan `<h1>Rekap Laporan Banjir</h1>`. |

---

## 4. Root cause

1. **P1-06:** Tidak ada komponen skip-to-content bersama. Elemen pertama yang menerima fokus adalah tautan logo/header, sehingga pengguna keyboard dan pembaca layar harus melewati header/sidebar terlebih dahulu. Tidak ada satu pun target `id="main-content"` yang dapat dituju.
2. **P1-07:** Kontrol ikon memakai konteks visual sekitarnya sebagai satu-satunya “nama”. Komponen `Pagination` bersama tidak menyediakan nama untuk tombol prev/next. Textarea AI hanya memiliki `placeholder`, yang tidak digunakan sebagai label programatik. Tombol hapus baris pada tabel dinamis tidak memiliki teks atau `aria-label`.
3. **P1-02:** `System/Dashboard/Index.tsx` menyimpan URL prototipe secara hardcoded. Status prototipe di sidebar/route dan modul rekap yang aktif tidak diselaraskan dengan kartu Dashboard.

False positive `/login` terjadi karena collector menghitung tombol berbasis ukuran/teks kosong tanpa mengikuti asosiasi `<label htmlFor>` yang sudah benar.

---

## 5. File yang diubah

### File sumber baru

- `resources/js/components/shared/layout/skip-link.tsx`

### File sumber yang dimodifikasi

- `resources/js/components/shared/index.ts`
- `resources/js/layouts/app/app-sidebar-layout.tsx`
- `resources/js/layouts/public/public-site-layout.tsx`
- `resources/js/layouts/auth/auth-simple-layout.tsx`
- `resources/js/components/sim/pagination.tsx`
- `resources/js/pages/System/Assistant/Index.tsx`
- `resources/js/pages/Brigade/Requests/Form.tsx`
- `resources/js/pages/System/Dashboard/Index.tsx`

### Artefak turunan

- `public/build/**` dan wayfinder types dibangun ulang oleh `npm run build`. Ini bukan perubahan sumber yang direncanakan.
- Backup delapan file sumber sebelum perubahan: `C:\Users\bptph_3f2bly8\AppData\Local\Temp\simbpt-911b1-backup`.
- Diff lengkap terhadap backup: `%TEMP%\simbpt-911b1-source-diff.txt`.

Tidak ada perubahan pada database, migrasi, rute, pengontrol, model, kebijakan peran, atau modul di luar daftar di atas.

---

## 6. Deskripsi perubahan

1. **Skip link bersama (P1-06)**
   - `SkipLink` adalah `<a href="#main-content">Lewati ke konten utama</a>` dengan kelas `sr-only` saat tidak fokus dan `focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50` saat fokus. Komponen menerima `href`, `children`, dan props `<a>` lain agar dapat dipakai ulang.
   - Komponen diekspor dari `components/shared/index.ts`.
   - Layout app menempatkan `<SkipLink />` sebelum sidebar dan memberi `id="main-content" tabIndex={-1}` pada `AppContent`.
   - Layout publik menempatkan `<SkipLink />` sebelum header dan memberi id/target pada `<main>`.
   - Layout auth menempatkan `<SkipLink />` di awal container dan mengganti `<div>` pembungkus konten menjadi `<main id="main-content" tabIndex={-1}>`.
   - Urutan tab existing tidak diubah; tautan baru menjadi elemen pertama dan targetnya dapat menerima fokus programatik.

2. **Nama kontrol programatik (P1-07)**
   - `Pagination`: `aria-label="Halaman sebelumnya"` pada tombol prev dan `aria-label="Halaman berikutnya"` pada tautan next.
   - `System/Assistant/Index`: `aria-label="Pertanyaan untuk asisten"` pada textarea; placeholder tetap dipertahankan sebagai petunjuk visual.
   - `Brigade/Requests/Form`: `aria-label={`Hapus item ${index + 1}`}` pada tombol hapus baris dinamis.
   - Tidak ada label visual baru yang ditambahkan pada empat field dinamis P1-03.

3. **Tujuan kartu Dashboard (P1-02)**
   - Nilai `href` kartu “Pelaporan POPT” diubah dari `/pelaporan-dpi` menjadi `/rekapitulasi-dpi/banjir`. Judul, deskripsi, ikon, dan statistik kartu tidak diubah.

---

## 7. Bukti pengujian sebelum/sesudah

### 7.1 Metode dan cakupan

- Collector CDP: `%TEMP%\simbpt-911a-cdp.js` dan salinan dengan perbaikan cookie `%TEMP%\simbpt-911b1-cdp.js`.
- Ringkasan mentah: `%TEMP%\simbpt-911b1-before-summary.txt`, `%TEMP%\simbpt-911b1-after-summary.txt`, `%TEMP%\simbpt-911b1-extra-summary.txt`.
- Viewport yang diuji: **1366×768** (auth/anon, sebelum dan sesudah), **390×844** (auth, sebelum dan sesudah), **768×1024** (auth, sesudah; termasuk regresi komponen bersama). Tidak ada klaim untuk viewport lain.
- Halaman auth yang diuji: `/dashboard`, `/log-aktivitas`, `/ai-assistant`, `/permohonan/buat`, `/iso-17025/dokumen`, `/pestisida`, `/rekapitulasi-dpi/banjir`.
- Halaman anon/publik: `/login`, `/`, `/forgot-password`.
- Bukti fokus: `%TEMP%\simbpt-911b1-skipcheck-auth.json`, `%TEMP%\simbpt-911b1-skipcheck-anon.json`.
- Bukti interaksi: `%TEMP%\simbpt-911b1-cardclick.json`, `%TEMP%\simbpt-911b1-paginationclick.json`.

### 7.2 P1-06 — skip link

| Halaman | Sebelum | Sesudah |
|---|---|---|
| `/dashboard`, `/log-aktivitas`, `/ai-assistant`, `/permohonan/buat` (1366×768) | `skip=[]`, fokus awal ada di tautan logo `SIM-BPT BRIGADE PERLINDUNGAN TANAMAN` | `skip=["Lewati ke konten utama"]`, fokus awal ada di skip link |
| `/login` (1366×768) | `skip=[]` | `skip=["Lewati ke konten utama"]` |
| `/` dan `/forgot-password` (1366×768) | Audit 9.11A: tidak ada skip link pada 57 halaman | `skip=["Lewati ke konten utama"]` |
| `/dashboard`, `/permohonan/buat` (390×844) | `skip=[]` | `skip=["Lewati ke konten utama"]` |
| Tujuh halaman auth di atas (768×1024) | Tidak diukur sebelum | `skip=["Lewati ke konten utama"]` pada semuanya |

Uji fokus/aktivasi dengan CDP:

- Tidak fokus: kotak **1×1**, `position: absolute`, `clip-path: inset(50%)`.
- Saat fokus: kotak **177×36** pada `x=12, y=12`, `position: fixed`, `clip-path: none`, `z-index=50`, latar terang `oklch(0.984 0.005 160)`.
- `hash="#main-content"`, target `MAIN`, `tabIndex="-1"`.
- Setelah aktivasi, `document.activeElement` = `MAIN#main-content`.
- Hasil identik pada auth `/dashboard` serta anon `/login`, `/`, dan `/forgot-password`.

Catatan: collector menghitung kontras skip link saat masih tersembunyi sebagai `1.13` karena warna teks diukur terhadap latar header. Pengukuran fokus di atas menunjukkan tautan tampil dengan latar terang dan tidak tersembunyi; kontras teks terfokus tidak dihitung ulang oleh collector.

### 7.3 P1-07 — nama kontrol

| Halaman | Metrik | Sebelum (1366×768) | Sesudah (1366×768) | Nama sesudah |
|---|---|---:|---:|---|
| `/log-aktivitas` | `buttonMissingName` | 1 | 0 | `Halaman sebelumnya` |
| `/log-aktivitas` | `linkMissingName` | 1 | 0 | `Halaman berikutnya` |
| `/ai-assistant` | `fieldMissingLabel` | 1 | 0 | Textarea: `Pertanyaan untuk asisten` |
| `/permohonan/buat` | `buttonMissingName` | 1 | 0 | `Hapus item 1` |
| `/permohonan/buat` | `fieldMissingLabel` | 4 | 4 | Tidak diubah — P1-03 di luar batch |
| `/login` | `buttonMissingName` | 1 | 1 | False positive; label `Ingat saya di perangkat ini` sudah terasosiasi |

Pada 768×1024 setelah perubahan, `/log-aktivitas` memperlihatkan `btnMissing=0`, `lnkMissing=0`, dengan aria `Halaman sebelumnya` dan `Halaman berikutnya`; `/permohonan/buat` memperlihatkan `btnMissing=0` dan aria `Hapus item 1`.

### 7.4 P1-02 — kartu Dashboard

- DOM sebelum: `<a>` kartu “Buka modul” pada kartu “Pelaporan POPT” memiliki `href="/pelaporan-dpi"`.
- DOM sesudah: `href="/rekapitulasi-dpi/banjir"`.
- Uji klik kartu pada 1366×768: tautan ditemukan, diklik, dan browser berakhir di `https://sim-bpt.test/rekapitulasi-dpi/banjir`; judul `Rekap Banjir - SIM-BPT`; `<h1>Rekap Laporan Banjir</h1>`.
- Perbandingan konten:
  - `/pelaporan-dpi`: judul `Pelaporan DPI — Belum Tersedia - SIM-BPT`, `fields=0`, `tables=0`.
  - `/rekapitulasi-dpi/banjir`: judul `Rekap Banjir - SIM-BPT`, `fields=7`, `tables=1`.
- Kedua URL mengembalikan HTTP 200 dengan cookie admin; perubahan tidak menambah/mengurangi akses.

### 7.5 Interaksi dan regresi komponen bersama

- pagination: tombol `aria-label="Halaman berikutnya"` dengan `href=https://sim-bpt.test/log-aktivitas?page=2` diklik; browser berpindah ke halaman 2 dan tombol prev tetap bernama `Halaman sebelumnya`.
- Layout bersama: skip link dan `buttonMissingName=0`/`linkMissingName=0` terverifikasi pada `/dashboard`, `/log-aktivitas`, `/ai-assistant`, `/permohonan/buat`, `/iso-17025/dokumen`, `/pestisida`, dan `/rekapitulasi-dpi/banjir` pada 768×1024.
- Probe konsumen `Pagination` lain (`/dokumentasi-kegiatan`, `/iso-17025/parameter-pengujian`, `/iso-17025/ketidaksesuaian`, `/iso-17025/audit-internal`, `/rekapitulasi-opt`) tidak menampilkan kontrol pagination karena dataset lokal tidak melebihi batas halaman; ini bukan kegagalan. Satu-satunya kontrol pagination aktif yang berhasil diuji adalah `/log-aktivitas` dan `/log-aktivitas?page=2`.
- `dupIds=[]` dan `overflow=[]` pada halaman auth 1366×768 sebelum dan sesudah. Pada 768×1024, beberapa halaman memiliki entri `internalOverflow` (tabel wrapper) yang sudah ada dan tidak diubah oleh batch ini.

### 7.6 Test dan build

| Pemeriksaan | Hasil |
|---|---|
| `npm run types:check` | PASS (`tsc --noEmit`, tanpa error) |
| `npm run build` | PASS, `✓ built in 45.39s`. Hanya peringatan opsional `fontaine` dari plugin font, bukan error. |
| `npm run test` | PASS — 8 file, 46 test |
| `php artisan test tests/Feature/DashboardTest.php tests/Feature/MasterDataDashboardTest.php tests/Feature/Auth/AuthenticationTest.php tests/Feature/RoleBoundaryTest.php` | PASS — 14 test, 64 assertion |
| Per-file PHP | `DashboardTest` 4/4, `MasterDataDashboardTest` 2/2, `AuthenticationTest` 6/6, `RoleBoundaryTest` 2/2 |

Log: `%TEMP%\simbpt-911b1-types.log`, `%TEMP%\simbpt-911b1-build.log`, `%TEMP%\simbpt-911b1-test.log`, `%TEMP%\simbpt-911b1-php-combined.log`. PHP test memakai `DB_DATABASE=:memory:` sesuai `phpunit.xml`, sehingga database lokal tidak dimutasi oleh test.

### 7.7 Console browser dan log backend

- Console auth: `%TEMP%\simbpt-911b1-console-auth.json` — 10 event, 0 error/warning/exception.
- Console anon: `%TEMP%\simbpt-911b1-console-anon.json` — 6 event, 0 error/warning/exception. Isi hanya log info Browser logger/Herd Studio.
- `storage/logs/laravel.log`: entri error terakhir adalah `[2026-11-25 22:03:55] local.ERROR: The "--columns" option does not exist.` dari perintah CLI sebelumnya, bukan permintaan browser batch ini. Stack trace lama `ProfileUpdateTest` juga berasal dari test run lama.
- Setelah test PHP gabungan selesai sekitar 06:12 waktu lokal, `LastWriteTime` log tetap `11/26/2026 6:03:55 AM`; tidak ada entri error baru yang dihasilkan oleh halaman uji maupun test yang dijalankan.

### 7.8 Keterbatasan bukti

- Pengujian visual hanya berupa DOM, computed style, dan geometri CDP. Screenshot tidak diinterpretasikan secara visual oleh pelapor, sehingga pernyataan “terlihat benar” tidak dibuat.
- Produksi tidak diverifikasi. Seluruh bukti berasal dari lokal dengan dataset kecil dan akun admin; tidak ada uji peran brigade/ISO khusus untuk perubahan ini.
- 57 halaman tidak diuji satu per satu. Cakupan hanya halaman dan viewport yang tercantum di §7.1.
- 768×1024 hanya memiliki data sesudah; perbandingan sebelum/sesudah dilakukan pada 1366×768 dan 390×844.
- `fieldMissingLabel=4` pada `/permohonan/buat` dan status audit keseluruhan tetap terbuka. Enam P1 lainnya belum diperbaiki, sehingga status akhir tetap **WARNING**, bukan PASS keseluruhan.

**STOP — Tahap 9.11B.2 tidak dimulai.**
