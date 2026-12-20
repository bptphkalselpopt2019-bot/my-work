# Tahap 9.10B.5 — Frontend & Assets Optimization

**Tanggal:** 2026-11-25  
**Cakupan:** Audit ulang kondisi terbaru (setelah 9.10B.1–9.10B.4, F-09, F-10) dan optimasi frontend/assets yang terukur, tanpa mengubah fungsi, desain, alur, DB, atau arsitektur besar.  
**Hasil akhir:** **PASS WITH WARNINGS** — satu optimasi media diterapkan dan dipertahankan; item yang memerlukan perubahan arsitektur/persetujuan dicatat sebagai warning dan **tidak** dikerjakan.  
**STOP:** tidak melanjutkan ke 9.10C.

---

## 1. Ringkasan eksekutif

| Area | Temuan utama | Keputusan | Status |
|---|---|---|---|
| Ikon | 131 named import, 154 nama unik, `lucide-react@0.475.0`, `sideEffects:false`, ESM, tree-shaking sudah bekerja | Tidak ada perubahan; ganti library tidak diperlukan | **PASS** |
| Bundle awal | 21–31 tag aset, 283–299 KB gzip; `manualChunks` sudah diuji dan di-rollback karena payload naik | Tidak mengulang eksperimen tanpa bukti baru | **PASS (warning)** |
| Media | Gambar 174.916 B dan 88.598 B disajikan utuh ke pratinjau 144px/40px | Thumbnail JPEG on-demand 320/640px, original utuh | **PASS** |
| Asset usang | 1 PNG 551.986 B (447×447) tidak direferensikan DB/manapun | Tidak dihapus (Butuh persetujuan) | **WARNING** |
| Rendering | Tidak ada bukti render berulang/komponen berat yang boros | Tidak menambah `memo`/`useMemo`/`useCallback` | **PASS** |
| Regresi | Build, TS, 46 JS test, 286 PHP test, preview, navigasi, dokumentasi | Semua lolos | **PASS** |

Dampak terukur pada halaman yang terdampak:

| Halaman | Sebelum | Sesudah | Delta |
|---|---:|---:|---:|
| `/komoditas` (total transfers Including gambar) | 752.766 B | 446.979 B | **−305.787 B (−40,6%)** |
| `/pestisida` (total transfers termasuk gambar) | 377.223 B | 297.862 B | **−79.361 B (−21,0%)** |

---

## 2. Metodologi baseline segar

Semua angka di bawah diukur ulang pada 2026-11-25; **tidak ada angka yang dipakai dari laporan lama tanpa verifikasi**.

- Server uji `https://sim-bpt.test`, login admin, 1 warm-up request, lalu 3 sampel `curl --compressed`.
- Untuk aset build: HTML diambil, semua URL `/build/assets/...` digabung unik, tiap URL di-request dengan `curl --compressed`, `size_download` dijumlahkan.
- Untuk gambar: payload Inertia `<script data-page="app">` di-parse untuk mengambil `image_path`/`photo_path` dan ID, lalu tiap URL gambar di-request dengan metode yang sama.
- Hasil baseline disimpan di `%TEMP%\simbpt-910b5-fresh-baseline.txt` dan `%TEMP%\simbpt-910b5-image-before.txt`; hasil akhir di `%TEMP%\simbpt-910b5-after-baseline.txt` dan `%TEMP%\simbpt-910b5-image-after.txt`.
- Perbandingan dilakukan **production build vs production build**; tidak membandingkan dev server dengan build.

Baseline awal (3 sampel HTTP, aset unik):

| Halaman | HTTP (detik) | Jumlah aset | Total aset (B) |
|---|---|---:|---:|
| `/` | 0,280 / 0,560 / 0,293 | 21 | 286.268 |
| `/dashboard/brigade` | 0,260 / 0,249 / 0,399 | 26 | 290.462 |
| `/log-aktivitas` | 0,421 / 0,459 / 0,450 | 21 | 287.605 |
| `/master-database` | 0,235 / 0,329 / 0,261 | 25 | 292.535 |
| `/dokumentasi-kegiatan` | 0,339 / 0,367 / 0,376 | 31 | 299.402 |
| `/pestisida` | 0,525 / 0,661 / 0,585 | 23 | 288.625 |
| `/komoditas` | 0,180 / 0,173 / 0,228 | 25 | 287.379 |
| `/serangan-opt` | 0,164 / 0,170 / 0,173 | 19 | 283.342 |

Baseline gambar (sebelum optimasi):

| Halaman | Jumlah gambar | Total gambar (B) |
|---|---:|---:|
| `/komoditas` | 7 | 465.387 |
| `/pestisida` | 1 | 88.598 |

---

## 3. Audit struktur frontend & konfigurasi build

- Entry: `resources/js/app.tsx` — `createInertiaApp` dengan resolver layout statis (`PublicLayout`, `AuthLayout`, `AppLayout` + `SettingsLayout`).
- Build: Vite/Rolldown via `vite-plus@1.4.0`, plugin Laravel, Inertia, React + `reactCompilerPreset`, Tailwind 4, Wayfinder, Bunny font (Instrument Sans 400/500/600).
- `vite.config.ts` **tidak diubah** dan masih identik dengan kondisi pasca-rollback F-05 (SHA-256 `5CF1B7BAAE7F7AAFB481D96F6011D5EA9E086D073CB3B938696789E564A90CC2`).
- Jumlah file di `public/build/assets`: 300. Sebagian besar adalah chunk halaman hasil dynamic import Inertia (banyak file 0,04–0,06 kB sebagai preload marker).
- Tidak ada perubahan dependency di `package.json`; library utama (React, Inertia, Radix, Tailwind, lucide) dipertahankan.

Chunk utama hasil build terbaru:

| Aset | Raw | Transfer/gzip |
|---|---:|---:|
| `createLucideIcon-BlLMfp9t.js` | 360,75 kB | 112,43 kB |
| `hooks-bou62PiR.js` | 312,46 kB | 57,01 kB |
| `app-DyCWX7V3.js` | 277,36 kB | 79,47 kB |
| `app-gIFQW-Zl.css` | 141,47 kB | 21,57 kB |
| 3 font woff2 | 51,50 kB | 51,50 kB |

Catatan: hash `app`/`hooks` berubah karena perubahan string URL pada 6 file page, tetapi ukuran byte praktis identik dengan baseline segar.

---

## 4. Audit library ikon dan tree-shaking

| Pemeriksaan | Hasil |
|---|---|
| Versi `lucide-react` | `0.475.0` (terverifikasi dari `node_modules/lucide-react/package.json`) |
| `sideEffects` | `false` |
| Format | ESM |
| File sumber dipindai | 595 |
| Statement import lucide | 131, semuanya **named import** |
| Nama ikon unik | 154 |
| `import * as ... from 'lucide-react'` | 0 |
| `icons[...]`, `lucide-react/dynamic`, `dynamicIconImports` | 0 |
| Duplikat alias | Ada (mis. `AlertCircle`/`CircleAlert`, `Check`/`CheckIcon`, `Image`/`ImageIcon`), tetapi keduanya adalah alias dari komponen yang sama; tidak menambah byte setelah tree-shaking |

Chunk `createLucideIcon-BlLMfp9t.js` **bukan** kumpulan 154 ikon penuh. Isinya juga mencakup runtime Inertia, `nprogress`, `axios`, dialog error Inertia, dan `XSRF-TOKEN`. Memisahkan ikon ke chunk tersendiri sudah diuji pada eksperimen lama dan menaikkan total transfer 2,4–5,3 KB.

**Keputusan:** tidak ada optimasi ikon yang aman dan menguntungkan. Mengganti library ikon tidak diperlukan dan tidak dilakukan. **Status: PASS.**

---

## 5. Audit initial assets, import statis/dinamis, dan lazy components

- Tag aset awal per halaman tetap 19–31; request count tidak berubah setelah optimasi.
- Page components sudah dikode-split melalui Inertia/`React.lazy`—terlihat dari ratusan chunk halaman di `manifest.json` dan pola `modulepreload` per halaman.
- Layout di `app.tsx` masih di-import statis. Memindahkannya keluar dari entry memerlukan perubahan perilaku resolusi layout Inertia + `Suspense`, yang termasuk perubahan arsitektur dan sudah dicatat sebagai out-of-scope pada laporan F-05. **Tidak dilakukan.**
- Tidak ada komponen besar tambahan yang perlu di-lazy: chunk terbesar setelah ikon adalah page `Show`/`Form` (≤45 kB raw) yang sudah dimuat hanya pada rute terkait.
- Eksperimen `manualChunks` tidak diulang karena baseline terbaru menunjukkan kondisi identik dan eksperimen sebelumnya terbukti menaikkan payload.

Setelah optimasi, total aset build per halaman berubah hanya **+17 sampai +27 byte** (≈0,01%, Noise dari perubahan nama hash). Initial JS tidak bertambah. **Status: PASS (warning: tidak ada penurunan initial JS tanpa perubahan arsitektur).**

---

## 6. Audit media: ukuran file vs tampilan, gallery, dan dokumentasi

Semua file di `storage/app/public/{commodities,pesticides}`:

| Bytes | Dimensi | MIME | File |
|---:|---:|---|---|
| 551.986 | 447×447 | image/png | `commodities/UyC12TTDta8XXiwtu9Xr3C15zGXWJBnzEQfKQtwp.png` |
| 174.916 | 1200×800 | image/jpeg | `commodities/KVZiBj7O2pcKmLjH3DwUhZCuAxnvtPrB6M5lr7Ff.jpg` |
| 88.598 | 899×1599 | image/jpeg | `pesticides/716UWX7e9mVfGr2BO3eyQqWMOlYkEL8chvwqtevz.jpg` |
| 64.717 | 554×554 | image/jpeg | `commodities/KDjusU6T924MUWExwVvwoAtTfNKUCIB9zYhmp8zn.jpg` |
| 64.616 | 590×412 | image/jpeg | `commodities/EPLEsu2MPeb9b10kcFJkQwgKdU5EcbEwKz5f4WZ5.jpg` |
| 51.562 | 638×480 | image/jpeg | `commodities/yDrPlfMPC2iXPP7tIQqO8fh7x9W2wsPcfI6NK1o4.jpg` |
| 42.138 | 596×335 | image/jpeg | `commodities/VbbQBLaPaXQyqySaGOf4U5DPFEUS0s54pERr5RET.jpg` |
| 38.320 | 447×447 | image/jpeg | `commodities/QdJVmtQX3fHoQr35mDiIca7F6ORKApXkssYsLNfy.jpg` |
| 29.118 | 548×364 | image/jpeg | `commodities/YvU2imLpbGlKDmFdI1KT8UQf7i1LOnUrSVfXbmDD.jpg` |

Temuan penting:

1. **`UyC12...png` (551.986 B) adalah asset usang.** Tidak ada baris `commodities` yang mereferensikannya dan tidak ada kecocokan string pada file database. File **tidak dihapus** karena batasan "jangan ubah media original"; diperlukan persetujuan terpisah. **WARNING.**
2. `KVZiBj7...jpg` (174.916 B, 1200×800) ditampilkan pada kartu `h-36` (144px) di `/komoditas` dan kotak `size-28`/`size-36` (112–144px) di detail → rasio file:tampilan ≈8×.
3. Foto pestisida (88.598 B, 899×1599) ditampilkan pada `size-10` (40px) di list dan pratinjau form/detail → rasio ≈15–22×.
4. Atribut `loading="lazy"` + `decoding="async"` dari F-09 tetap ada pada list komoditas, list pestisida, pratinjau pestisida, dan galeri `/serangan-opt`. Gambar detail/form edit sengaja tetap eager sesuai keputusan F-09.
5. Halaman galeri/dokumentasi (`/dokumentasi-kegiatan`, `/serangan-opt`) tidak diubah dan diverifikasi tetap render normal.

---

## 7. Optimasi yang diterapkan

### 7.1 Backup

Sebelum perubahan: `C:\Users\bptph_3f2bly8\AppData\Local\Temp\simbpt-910b5b-backup-20261125-213103` (10 file: 2 controller, 6 page TSX, `vite.config.ts`, `package.json`).

### 7.2 File baru

`app/Support/ImageThumbnail.php` — helper GD yang:

- menerima path penyimpanan dan batas ukuran `320` atau `640` (whitelist);
- membaca gambar JPEG/PNG asli, membuat salinan JPEG kualitas 82 dengan latar putih untuk transparansi;
- hanya membuat thumbnail jika original lebih besar dari batas;
- menyimpan hasil ke `derived/thumbs/{sha1(path|ukuran|limit|mtime)}.jpg` di disk `public` dan cache ke file (dibuat sekali);
- mengembalikan `null` jika file tidak ada, MIME tidak didukung, atau GD gagal — sehingga pemanggil fallback ke original.

### 7.3 Controller (perubahan minimal, backward-compatible)

`CommodityController::photo()` dan `PesticideController::photo()` kini menerima `Request $request`. Tanpa parameter `thumb`, keduanya **masih menyajikan file original persis seperti sebelumnya** (termasuk header Cache-Control komoditas). Dengan `?thumb=320` atau `?thumb=640`, keduanya menyajikan derivatif cache bila tersedia. Tidak ada route baru, tidak ada migrasi, tidak ada kolom DB baru.

### 7.4 Frontend (6 lokasi, hanya URL)

| File | Perubahan |
|---|---|
| `resources/js/pages/MasterData/Commodities/Index.tsx` | `?thumb=320&v=...` |
| `resources/js/pages/MasterData/Commodities/Show.tsx` | `?thumb=320&v=...` |
| `resources/js/pages/MasterData/Commodities/Form.tsx` | `?thumb=320&v=...` |
| `resources/js/pages/MasterData/Pesticides/Index.tsx` | `?thumb=320` |
| `resources/js/pages/MasterData/Pesticides/Show.tsx` | `?thumb=640` |
| `resources/js/pages/MasterData/Pesticides/Form.tsx` | `?thumb=640` |

Tidak ada atribut `className`, `alt`, `loading`, `decoding`, state, atau handler yang diubah. Tidak ada `React.memo`/`useMemo`/`useCallback` yang ditambahkan.

---

## 8. Dampak terukur

### 8.1 Transfer gambar (metode identik dengan baseline)

| Halaman | Sebelum | Sesudah | Delta | Persentase |
|---|---:|---:|---:|---:|
| `/komoditas` (7 gambar) | 465.387 B | 159.573 B | −305.814 B | **−65,7%** |
| `/pestisida` (1 gambar) | 88.598 B | 9.210 B | −79.388 B | **−89,6%** |

Per gambar komoditas: 64.717→35.650, 174.916→25.176, 29.118→16.954, 51.562→18.520, 42.138→19.744, 64.616→16.045, 38.320→27.484 byte.

### 8.2 Total transfer per halaman (aset build + gambar)

| Halaman | Sebelum | Sesudah | Delta |
|---|---:|---:|---:|
| `/komoditas` | 752.766 B | 446.979 B | **−305.787 B (−40,6%)** |
| `/pestisida` | 377.223 B | 297.862 B | **−79.361 B (−21,0%)** |

### 8.3 Aset build & request count

| Halaman | Aset sebelum | Aset sesudah | Byte sebelum | Byte sesudah | Delta |
|---|---:|---:|---:|---:|---:|
| `/` | 21 | 21 | 286.268 | 286.287 | +19 |
| `/dashboard/brigade` | 26 | 26 | 290.462 | 290.482 | +20 |
| `/log-aktivitas` | 21 | 21 | 287.605 | 287.624 | +19 |
| `/master-database` | 25 | 25 | 292.535 | 292.552 | +17 |
| `/dokumentasi-kegiatan` | 31 | 31 | 299.402 | 299.419 | +17 |
| `/pestisida` | 23 | 23 | 288.625 | 288.652 | +27 |
| `/komoditas` | 25 | 25 | 287.379 | 287.406 | +27 |
| `/serangan-opt` | 19 | 19 | 283.342 | 283.362 | +20 |

Jumlah request gambar juga tidak berubah (7 dan 1). Initial chunk ikon (`createLucideIcon-BlLMfp9t.js`) tetap 360,75 kB / 112,43 kB gzip.

### 8.4 Waktu loading

Median HTTP (3 sampel, `--compressed`) untuk halaman yang terdampak:

| Halaman | Sebelum | Sesudah |
|---|---:|---:|
| `/komoditas` | 0,180 / 0,173 / 0,228 | 0,398 / 0,301 / 0,370 |
| `/pestisida` | 0,525 / 0,661 / 0,585 | 0,557 / 0,612 / 0,521 |

Angka waktu **tidak menurun** dan masih berada dalam rentang noise lokal (warm-up, PHP-FPM, SQLite). Penurunan yang dapat dibuktikan secara andal adalah **byte transfer**, bukan latency; klaim "lebih cepat X detik" tidak dibuat.

### 8.5 Integritas file

- SHA-256 ke-9 file original sebelum dan sesudah identik (termasuk `UyC12...png` = `4457CCE0...`).
- 9 thumbnail tervalidasi sebagai `image/jpeg` melalui `getimagesize`: 320×320, 320×213, 320×223, 320×180, 320×241, 180×320, 360×640; total 198.111 B di disk.
- Contoh header respons: `HTTP/1.1 200 OK`, `Content-Type: image/jpeg`, `Cache-Control: immutable, max-age=86400, private`.

---

## 9. Pengujian dan regresi

| Pemeriksaan | Hasil |
|---|---|
| `php -l` pada 3 file PHP | Lolos, tanpa syntax error |
| `npm run build` | Lolos; warning bawaan `fontaine` dan `PLUGIN_TIMINGS` tetap ada |
| `npx tsc --noEmit` | Lolos, tanpa output |
| `npm test` | 8 file / **46/46 test lolos** |
| `php artisan test --compact` | **286 test / 284 lolos / 2 skipped / 2967 assertion** |
| Preview `/`, `/komoditas`, `/komoditas/1`, `/pestisida`, `/dokumentasi-kegiatan` | Render normal, konten sesuai, console 0 error/warning |
| HTTP status rute terdampak | `/komoditas/1`, `/komoditas/1/edit`, `/pestisida/5`, `/pestisida/5/edit`, `/dokumentasi-kegiatan`, `/serangan-opt` → semua **200** |
| Endpoint thumbnail | 200 + `image/jpeg` valid untuk 320 dan 640 |
| Navigasi Inertia | Klik/komoditas detail dan perpindahan halaman berhasil tanpa error console |
| Log aplikasi | 105 `local.ERROR` + 54 `testing.ERROR` = 159 historis, **tidak bertambah** |
| Ukuran DB | 15.183.872 byte, **tidak berubah** |
| UI, alur bisnis, permission, migrasi, indeks, cache, media original | Tidak diubah |

---

## 10. Batasan, risiko, dan item yang tidak dilakukan

| Item | Alasan | Status |
|---|---|---|
| Hapus PNG orphan 551.986 B | Butuh persetujuan penghapusan media original | **WARNING** (open) |
| `manualChunks` / vendor splitting | Sudah di-rollback karena payload naik; tidak ada bukti baru | Tidak dilakukan |
| Lazy-load layout di `app.tsx` | Perubahan arsitektur resolusi Inertia + `Suspense`; di luar batas aman | Tidak dilakukan |
| Ganti library ikon | Tree-shaking sudah bekerja; tidak ada manfaat terukur | Tidak dilakukan |
| WebP / AVIF | Kompatibilitas browser dan tooling belum disetujui; JPEG dipilih sebagai format aman | Tidak dilakukan |
| Kompresi batch seluruh gambar | Dilarang tanpa analisis per file; hanya derivatif yang dibuat | Tidak dilakukan |
| `React.memo` / `useMemo` / `useCallback` masif | Tidak ada bukti render berulang/komponen berat yang boros | Tidak dilakukan |
| F-06 indeks, F-07 cache aplikasi, F-08 VACUUM | Di luar cakupan tahap ini | Tidak dilakukan |
| 9.10C | Instruksi eksplisit: STOP di 9.10B.5 | **STOP** |

Risiko residual: thumbnail dibuat pada request pertama (biaya GD sekali per kombinasi path/ukuran/mtime) dan cache disimpan di storage. Jika original diubah pada path yang sama, `mtime`/`filesize` berubah sehingga cache key otomatis baru. Tidak ada invalide manual yang diperlukan.

---

## 11. Kesimpulan dan status akhir

Audit ulang membuktikan bahwa dua area yang sering dianggap bermasalah — ikon dan initial bundle — **sudah berada dalam kondisi optimal aman**: tree-shaking lucide bekerja dan eksperimen pemisahan chunk sudah terbukti kontraproduktif. Satu-satunya pemborosan nyata yang ditemukan adalah ukuran file gambar yang jauh lebih besar dari ukuran tampilannya.

Optimasi yang diterapkan secara sempit dan terukur: thumbnail JPEG 320/640px on-demand untuk 6 lokasi pratinjau gambar, tanpa menyentuh original, DB, route, desain, atau alur. Transfer gambar turun 65,7% di `/komoditas` dan 89,6% di `/pestisida`, dengan total transfer halaman turun 40,6% dan 21,0%. Initial bundle dan request count tidak berubah; seluruh build, TypeScript, 46 JS test, 286 PHP test, dan regresi halaman/navigasi/galeri lolos.

Status akhir:

| Item | Status |
|---|---|
| 9.10B.1–9.10B.4 | **PASS** (dipertahankan) |
| Ikon & tree-shaking | **PASS** |
| Initial bundle | **PASS WITH WARNING** (tidak ada penurunan aman) |
| Media/thumbnail | **PASS** |
| Asset usang | **WARNING** (open, butuh persetujuan) |
| Rendering | **PASS** (tanpa perubahan) |
| Regresi & pengujian | **PASS** |
| Tahap 9.10B.5 | **COMPLETED WITH WARNINGS** |
| Lanjut ke 9.10C | **STOP — tidak dilakukan** |
