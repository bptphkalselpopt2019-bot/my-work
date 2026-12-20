# P0.2 — DPI & Serangan OPT: Remediation Report

**Tanggal:** 2026-11-25  
**Lingkup:** P0.2 dari TAHAP 9.9 — menghilangkan interaksi yang memberi kesan data tersimpan pada prototipe Pelaporan DPI dan Serangan OPT, serta menyelaraskan sidebar dan kartu Layanan Brigade.  
**Status akhir P0.2:** **PASS (dengan risiko minor `WARNING`)**  
**Tidak dikerjakan:** P0.3 menunggu konfirmasi Anda.

---

## 1. Temuan Awal — `PASS`

Bukti dari `TAHAP_9_9_ROUND1_SYSTEM_AUDIT_REPORT.md` G-01/G-02, INT-18 dan `FEATURE_GAP_ANALYSIS.md`:

- `/pelaporan-dpi` dan `/serangan-opt` terdaftar sebagai rute Inertia aktif (`Route::inertia`) dan tampil sebagai menu OPERATIONAL di sidebar grup **OPT Reporting**.
- Keduanya merender formulir lengkap dengan tombol **“Simpan Laporan DPI”** / **“Simpan Data”**.
- `handleSubmit()` hanya `preventDefault()` + notifikasi lokal (`DpiReporting`) atau `setNotice()` (`SeranganOpt`). Tidak ada POST, controller store, atau tabel basis data untuk input tersebut.
- Kartu di `BrigadeServices/Index.tsx` mengarah ke kedua prototipe tanpa penanda bahwa tidak ada penyimpanan.
- Teks peringatan di dalam halaman memang sudah menyatakan “belum dikirim/disimpan”, tetapi tombol bertanda produksi tetap mengarahkan pengguna untuk mengisi dan menekan simpan.
- Penelusuran ulang: **tidak ada** rute POST/PUT/DELETE untuk kedua path; backend DPI/Serangan yang nyata ada di `DpiReportRecap` / `OptReportRecap`, bukan di halaman prototipe. Tidak ada endpoint atau tabel baru yang dibuat pada putaran ini.

---

## 2. Penyebab Masalah — `PASS`

1. **Prototipe diekspos sebagai fitur produksi.** Flag rancangan hanya berupa komentar source dan notice, bukan gate render.
2. **Label tombol menyesatkan.** Tombol “Simpan …” tetap aktif dan terlihat seperti aksi persistensi.
3. **Status menu tidak dinyatakan.** `NavigationLink` sudah mendukung `status: 'unavailable'`, tetapi kedua menu tidak memakainya, sehingga sidebar menampilkan keduanya sebagai menu aktif.
4. **Kartu Layanan Brigade tidak konsisten.** Kartu prototipe tampil identik dengan kartu layanan yang benar-benar tersedia (berupa `<Link>` yang bisa diklik).

---

## 3. Solusi yang Diterapkan — `PASS`

| # | Perubahan | Alasan teknis |
|---|---|---|
| 1 | Kedua halaman dibungkus gate render: `DPI_PROTOTYPE_ENABLED = false` dan `SERANGAN_OPT_PROTOTYPE_ENABLED = false`. Komponen prototipe **dipertahankan utuh** (`DpiPrototype`, `SeranganOptPrototype`) dan dipanggil hanya jika flag diubah ke `true`. | Menghilangkan formulir dan tombol simpan dari DOM tanpa menghapus rancangan/kode. |
| 2 | Halaman pengganti menampilkan judul “Belum tersedia”, penjelasan “tidak ada formulir aktif dan tidak ada data yang dikirim atau disimpan”, serta tautan ke rekap yang benar (`/rekapitulasi-dpi/banjir`, `/rekapitulasi-opt`). | Pengguna mendapat status eksplisit dan jalur data resmi, bukan jalan buntu. |
| 3 | Menu sidebar `Pelaporan DPI` dan `Serangan OPT` diberi `status: 'unavailable'` + `statusLabel: 'Belum tersedia'`. | `app-sidebar.tsx` otomatis merender keduanya tanpa `<Link>`, `aria-disabled="true"`, dan label. Tidak ada klik yang masuk ke prototipe. |
| 4 | `Service` pada `BrigadeServices` diberi field opsional `unavailable`; kartu DPI dan Serangan OPT dirender sebagai `<div aria-disabled="true">`, bukan `<Link>`, dengan label “Belum tersedia” dan catatan “Rancangan antarmuka — belum ada penyimpanan data.” | Menyelaraskan kartu dengan sidebar; filter akses berdasarkan `href` tetap berfungsi. |
| 5 | 2 test baru di `navigation.test.ts`: status unavailable untuk kedua menu dan tetap tersedianya menu rekap aktif. | Mencegah regresi status menu pada perubahan navigasi berikutnya. |
| 6 | **Tindak lanjut P0.1 (ditemukan saat regression):** menghapus 2 referensi frontend usang `issueLhu` (`laboratoryEndpoints.requests.issueLhu` dan `laboratoryService.requests.issueLhu`) yang sudah tidak ada pada generated Wayfinder route setelah rute legacy dinonaktifkan. | `tsc --noEmit` gagal dengan `TS2339`. Tidak ada caller mana pun; penghapusan ini memulihkan kompilasi tanpa menyentuh controller fail-closed atau data historis. Baris asli tercatat di bagian 4. |

Tidak ada endpoint, controller, migrasi, DML, perubahan schema, atau konfigurasi produksi baru. Kode prototipe tidak dihapus — hanya tidak dirender.

---

## 4. File yang Berubah — `PASS`

| File | Perubahan |
|---|---|
| `E:\WEBApp\sim-bpt\resources\js\pages\OptReporting\DpiReporting\Index.tsx` | `DpiReportingIndex` menjadi wrapper gate; `DpiPrototype` dipertahankan; halaman “Belum tersedia” + tautan rekap. |
| `E:\WEBApp\sim-bpt\resources\js\pages\OptReporting\SeranganOpt\Index.tsx` | `Index` menjadi wrapper gate; `SeranganOptPrototype` dipertahankan; halaman “Belum tersedia” + tautan rekap. |
| `E:\WEBApp\sim-bpt\resources\js\config\navigation.ts` | Dua menu diberi `status: 'unavailable'` dan `statusLabel: 'Belum tersedia'`. |
| `E:\WEBApp\sim-bpt\resources\js\pages\Brigade\BrigadeServices\Index.tsx` | Field `unavailable?`; kartu DPI dan Serangan OPT dirender non-klik. |
| `E:\WEBApp\sim-bpt\resources\js\config\navigation.test.ts` | 2 test baru (44 → 46 test JS). |
| `E:\WEBApp\sim-bpt\resources\js\api\endpoints\laboratory.ts` | Baris usang dihapus: `        issueLhu: requests.issueLhu,`. |
| `E:\WEBApp\sim-bpt\resources\js\api\services\laboratory.service.ts` | Blok usang dihapus: `issueLhu: (id, payload, options) => apiMutate(laboratoryEndpoints.requests.issueLhu(id), payload, options),`. |
| `E:\WEBApp\sim-bpt\public\build\**` | Artefak build yang diregenerasi (`npm run build`), termasuk manifest. Bukan edit manual. |

**Backup sebelum perubahan utama:**  
`C:\Users\BPTPH_~1\AppData\Local\Temp\simbpt-p02-backup-20261125-155413\`  
(6 file: dua halaman, `navigation.ts`, `BrigadeServices/Index.tsx`, `Dashboard/Index.tsx`, `navigation.test.ts`)

Catatan backup: dua file tindak lanjut P0.1 diedit setelah regression ditemukan; keduanya bukan perubahan berisiko dan baris aslinya dicatat persis di atas sehingga dapat dikembalikan secara trivial. `Dashboard/Index.tsx` ikut dibackup tetapi **tidak diubah** — kartu “Pelaporan POPT” tetap menampilkan data rekap nyata dan kini mengarah ke halaman yang menampilkan status “Belum tersedia” (bukan tombol simpan).

Tidak ada data historis yang dihapus atau dimodifikasi.

---

## 5. Pengujian yang Dilakukan — `PASS`

| Pengujian | Sebelum | Sesudah | Status |
|---|---|---|---|
| `npx vp test run` — JS | 8 file / **44/44** lolos | 8 file / **46/46** lolos | PASS |
| `php artisan test --compact` — seluruh PHP | Baseline P0.1: 281 test / 279 lolos / 2 skipped / 2955 assertion | **281 test / 279 lolos / 2 skipped / 2955 assertion** | PASS |
| `npx tsc --noEmit` | **Gagal, exit 2** — `TS2339: Property 'issueLhu' does not exist` (sisa P0.1) | **Exit 0** (setelah 2 referensi usang dihapus) | PASS |
| `npm run build` | — | Exit 0, 3288 module, `✓ built in 1m 20s` | PASS (W: fontaine) |
| `php artisan route:list --except-vendor --json` filter kedua path | 0 baris (keterbatasan BE-05) | 0 baris — source `routes/web.php:170-172` dan `:705-708` tetap menjadi acuan: keduanya **hanya** `Route::inertia`, tanpa POST | PASS / NOT APPLICABLE untuk route:list |
| Browser terautentikasi `/pelaporan-dpi` | Formulir + tombol “Simpan Laporan DPI” | Teks halaman: “Belum tersedia … tidak ada formulir aktif dan tidak ada data yang dikirim atau disimpan”; sidebar berlabel “Belum tersedia”; **tidak ada tombol simpan** di DOM | PASS |
| Browser terautentikasi `/serangan-opt` | Formulir + tombol “Simpan Data” | Teks halaman: “Serangan OPT — Belum tersedia …”; tidak ada formulir/tombol simpan di DOM | PASS |
| Browser terautentikasi `/layanan-brigade` | Kartu prototipe tampil sebagai tautan aktif | Kedua kartu menampilkan “Belum tersedia” + “Rancangan antarmuka — belum ada penyimpanan data.”; kartu lain tetap normal | PASS |
| Console browser pada 3 halaman di atas | — | “No console output captured” (tanpa error/warning) | PASS |
| Inspeksi visual screenshot | — | Tidak dapat dibaca oleh model ini (batas kemampuan input gambar); bukti DOM/teks dan console tersedia, screenshot tetap tampil di studio | NOT APPLICABLE |

Skenario yang terbukti:

1. Mengunjungi langsung kedua URL prototipe → tidak ada `<form>`, tidak ada tombol “Simpan”.
2. Sidebar menampilkan label “Belum tersedia” untuk kedua menu dan tidak ada tautan aktif yang mengarah ke prototipe.
3. Kartu Layanan Brigade untuk kedua layanan tidak lagi berupa `<Link>`; kartu rekap/periode yang benar tetap dapat diklik.
4. Tautan pengganti mengarah ke halaman rekap yang benar-benar memiliki backend.
5. Tidak ada permintaan POST baru: sumber rute hanya `Route::inertia`.
6. Regression PHP 281 test tidak berubah; tidak ada modul lain yang terdampak.

Log bukti:

- `$env:TEMP\simbpt-p02-baseline-js.log`
- `$env:TEMP\simbpt-p02-after-js.log`
- `$env:TEMP\simbpt-p02-final-js.log`
- `$env:TEMP\simbpt-p02-after-php.log`
- `$env:TEMP\simbpt-p02-tsc.log` (gagal, sebelum perbaikan lanjutan)
- `$env:TEMP\simbpt-p02-tsc-after.log`
- `$env:TEMP\simbpt-p02-tsc-final.log`
- `$env:TEMP\simbpt-p02-build.log`

---

## 6. Hasil Pengujian — `PASS`

| Requirement P0.2 | Hasil |
|---|---|
| Tidak ada tombol/aksi yang memberi kesan data tersimpan | PASS — gate render menghilangkan formulir dan tombol dari kedua halaman |
| Akses dinonaktifkan atau status belum tersedia ditampilkan | PASS — halaman, sidebar, dan kartu semuanya menampilkan “Belum tersedia” |
| Sidebar dan kartu Layanan Brigade konsisten | PASS — keduanya memakai penanda yang sama; kartu tidak lagi mengarah ke prototipe |
| Rancangan/kode/data tidak dihapus | PASS — komponen prototipe utuh di source; hanya 2 referensi frontend mati (P0.1) yang dibersihkan |
| Tidak membuat endpoint/DB baru untuk menutupi prototipe | PASS — tidak ada rute POST, controller, migrasi, atau DML baru |
| Pengujian fungsi yang diubah | PASS — 2 test navigasi baru, 46/46 JS lolos |
| Regression modul terdampak | PASS — 281/279/2 PHP, 2955 assertion, tanpa perubahan |
| Sebelum/sesudah dan status PASS/WARNING/FAIL/NOT APPLICABLE | PASS — tercatat seluruhnya pada bagian 5 |

---

## 7. Risiko yang Masih Tersisa — `WARNING`

1. **Rute prototipe tetap terdaftar** (`/pelaporan-dpi`, `/serangan-opt`) dan dapat dikunjungi langsung dengan URL. Ini disengaja: rute tidak dihapus dan kode prototipe dipertahankan; status “Belum tersedia” menjadi pelindung utama. (`P2`)
2. **Flag prototype berupa konstanta compile-time.** Mengaktifkannya kembali memerlukan perubahan kode + build; tidak ada panel admin untuk mengaktifkan fitur ini. Sesuai batasan “jangan menambahkan fitur baru”. (`P3`)
3. **Kartu “Pelaporan POPT” di Dasbor masih mengarah ke `/pelaporan-dpi`.** Kartu menampilkan data rekap yang nyata, dan tujuannya kini menampilkan status “Belum tersedia”; tidak ada aksi simpan yang menyesatkan. Penyesuaian lebih lanjut memerlukan keputusan produk. (`P3`)
4. **Verifikasi peran petugas belum dilakukan di browser** pada putaran ini (hanya admin yang diverifikasi). Rencana masuk ke P0.3 — smoke test lintas peran. (`P2`)
5. **Warning build `fontaine`** (paket opsional untuk font fallback) sudah muncul sebelumnya dan tidak memengaruhi keberhasilan build. (`P3`)
6. **Belum ada smoke browser terautentikasi pasca-build untuk kartu LHU historis (P0.1)** — masih tertunda dan akan diselesaikan di P0.3. (`P2`)

---

## Kesimpulan

**P0.2: PASS.** Formulir dan tombol simpan prototipe tidak lagi dirender, status “Belum tersedia” konsisten di halaman, sidebar, dan kartu Layanan Brigade, tautan diganti ke rekap yang benar, dan tidak ada endpoint/DB baru. Satu temuan regresi P0.1 berupa referensi `issueLhu` yang menggagalkan `tsc` juga sudah dibersihkan pada putaran ini. Seluruh pengujian JS (46/46), PHP (281 test / 279 lolos / 2 skipped / 2955 assertion), `tsc`, dan build lolos; browser terautentikasi menunjukkan tidak ada formulir, tombol simpan, atau error console.

Saya berhenti di sini sesuai instruksi **satu per satu**. Silakan beri konfirmasi untuk melanjutkan ke **P0.3 — Fresh Smoke Test**.
