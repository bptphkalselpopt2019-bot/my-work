# Tahap 9.10B.5 — Optimasi Payload Awal Frontend

**Tanggal:** 2026-11-25  
**Cakupan:** F-05 dari audit 9.10A — payload awal frontend konstan 286–299 KB gzip pada semua halaman.  
**Keputusan user:** setuju melakukan eksperimen `manualChunks` pada konfigurasi build Vite/Rolldown sebagai pengecualian terkontrol.  
**Hasil akhir:** **STOP — tidak ada konfigurasi permanen yang dipertahankan**. Semua eksperimen menaikkan total transfer atau tidak menurunkan payload; `vite.config.ts` dikembalikan persis ke kondisi awal.

---

## 1. Baseline segar (sebelum eksperimen)

Protokol: login admin, warm-up 1 request, lalu 3 sampel `curl --compressed`; langsung dihitung dari tag aset di HTML yang digabungkan unik.

| Halaman | Sampel HTTP (detik) | HTML (B) | Jumlah aset | Total aset ter-transfer (B) |
|---|---:|---:|---:|---:|
| `/` | 0,2235 / 0,2809 / 0,2115 | 3.958–3.962 | 21 | 286.254 |
| `/dashboard` | 0,6342 / 0,3061 / 0,2747 | 4.112–4.114 | 18 | 285.993 |
| `/master-database` | 0,2003 / 0,3350 / 0,2649 | 4.744–4.745 | 25 | 292.520 |
| `/log-aktivitas` | 0,3252 / 0,4143 / 0,4768 | 5.776–5.777 | 21 | 287.590 |
| `/dokumentasi-kegiatan` | 0,3478 / 0,3887 / 0,3789 | 5.614–5.616 | 31 | 299.387 |

Chunk terbesar pada baseline:

| Aset | Raw | Transfer/gzip |
|---|---:|---:|
| `createLucideIcon-BlLMfp9t.js` | 360.757 B | 112.301 B |
| `app-Bm3aEmZb.js` | 277.363 B | 79.448 B |
| `app-gIFQW-Zl.css` | 141.471 B | 21.794 B |
| 3 font woff2 | 51.500 B | 51.500 B |
| `utils--7BylfQp.js` | 28.889 B | 9.037 B |

Catatan audit: nama `createLucideIcon` menyesatkan. Isi chunk ini juga mencakup runtime Inertia/progress/axios/dialog error (`inertia`, `nprogress`, `dialog#inertia-error-dialog`, `axios`, `XSRF-TOKEN`), bukan kumpulan ikon penuh. Tidak ada `import * as`, `icons[...]`, `lucide-react/dynamic`, atau `dynamicIconImports` di `resources`; 131 import semuanya named import (154 nama unik).

---

## 2. Eksperimen konfigurasi build

Semua eksperimen hanya menyentuh `vite.config.ts` dengan menambah `build.rollupOptions.output.manualChunks`. Tidak ada file aplikasi, UI, logika bisnis, permission, migrasi, indeks, cache, atau data DB yang diubah.

### Eksperimen A — vendor chunk penuh

Memisahkan `vendor-icons`, `vendor-inertia`, `vendor-react`, dan `vendor-radix`.

| Halaman | Jumlah aset | Total aset (B) | Delta vs baseline |
|---|---:|---:|---:|
| `/` | 13 | 320.140 | +33.886 |
| `/dashboard` | 13 | 320.708 | +34.715 |
| `/master-database` | 14 | 325.927 | +33.407 |
| `/log-aktivitas` | 13 | 321.595 | +34.005 |
| `/dokumentasi-kegiatan` | 14 | 331.221 | +31.834 |

Jumlah tag aset turun, tetapi total byte naik ±32–35 KB karena pemisahan memaksa duplikasi/pewarisan dependensi lintas chunk (`vendor-inertia` menjadi 446,88 KB raw / 137,31 KB gzip). **Ditolak.**

### Eksperimen B — hanya `vendor-react`

Memisahkan hanya `react`/`react-dom`. Chunk `createLucideIcon` turun menjadi 0,95 KB, tetapi `vendor-react` tumbuh 392,76 KB raw / 124,04 KB gzip.

| Halaman | Jumlah aset | Total aset (B) | Delta vs baseline |
|---|---:|---:|---:|
| `/` | 15 | 288.420 | +2.166 |
| `/dashboard` | 12 | 288.125 | +132 |
| `/master-database` | 19 | 294.663 | +2.143 |
| `/log-aktivitas` | 15 | 289.708 | +2.118 |
| `/dokumentasi-kegiatan` | 25 | 301.543 | +2.156 |

Tidak ada penurunan payload awal; sebagian halaman sedikit naik. **Ditolak.**

### Eksperimen C — hanya `vendor-icons`

Memisahkan hanya `lucide-react` menjadi `vendor-icons` (42,59 KB raw / 14,06 KB gzip).

| Halaman | Jumlah aset | Total aset (B) | Delta vs baseline |
|---|---:|---:|---:|
| `/` | 17 | 290.720 | +4.466 |
| `/dashboard` | 17 | 291.323 | +5.330 |
| `/master-database` | 18 | 296.515 | +3.995 |
| `/log-aktivitas` | 17 | 292.202 | +4.612 |
| `/dokumentasi-kegiatan` | 18 | 301.839 | +2.452 |

Total byte naik 2,4–5,3 KB. Tree-shaking memang sudah bekerja; memisahkan ikon tidak menghilangkan runtime Inertia yang ikut dalam chunk bersama. **Ditolak.**

---

## 3. Kondisi akhir / rollback

`vite.config.ts` dikembalikan dari backup dan diverifikasi identik (SHA-256 `5CF1B7BAAE7F7AAFB481D96F6011D5EA9E086D073CB3B938696789E564A90CC2`). Build ulang menghasilkan hash aset utama yang sama dengan baseline:

- `app-Bm3aEmZb.js` — 277,36 kB / gzip 79,46 kB
- `hooks-BIvFvTQK.js` — 312,46 kB / gzip 57,01 kB
- `createLucideIcon-BlLMfp9t.js` — 360,75 kB / gzip 112,43 kB
- `app-gIFQW-Zl.css` — 141,47 kB / gzip 21,57 kB

Backup: `C:\Users\bptph_3f2bly8\AppData\Local\Temp\simbpt-910b5-backup-20261125-204924`

---

## 4. Verifikasi regresi

| Pemeriksaan | Hasil |
|---|---|
| `npm run build` | Lolos; warning bawaan `fontaine` dan `PLUGIN_TIMINGS` tetap ada |
| `npx tsc --noEmit` | Lolos, tanpa output |
| `npm test` | 8 file / 46 test lolos |
| Preview `/` setelah refresh | Konten halaman welcome tampil normal |
| Console preview | Tidak ada error/warning yang tertangkap |
| Perubahan file aplikasi | Tidak ada |
| Migrasi/struktur DB, cache, indeks, permission, UI, logika | Tidak diubah |

---

## 5. Status

| Item | Status |
|---|---|
| F-05 payload awal | **NOT APPLICABLE** untuk perbaikan permanen dalam batas aman |
| Eksperimen chunking | **FAIL** (payload naik / tidak turun); sudah di-rollback |
| Rollback & regresi | **PASS** |
| F-05 ditutup | **STOP** |

## 6. Kesimpulan

Optimasi F-05 tidak dapat dicapai hanya dengan `manualChunks`. Penurunan jumlah tag aset tidak sebanding dengan kenaikan total byte dan risiko perilaku build. Menurunkan payload secara nyata memerlukan perubahan arsitektur frontend yang lebih besar (misalnya memindahkan layout statically-imported keluar dari entry, merefactor dependency graph Inertia/lucide, atau mengubah strategi font), yang berada di luar batas aman tahap ini dan belum disetujui.

Tidak ada perubahan permanen yang disimpan. Tahap 9.10B selesai sampai 9.10B.5 dengan semua optimasi yang terbukti aman (9.10B.1–9.10B.4) tetap dipertahankan.
