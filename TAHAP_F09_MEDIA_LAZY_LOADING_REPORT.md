# Tahap F-09 — Media: lazy loading gambar non-above-the-fold

**Tanggal:** 2026-11-25  
**Cakupan:** bagian aman dari F-09 (audit 9.10A): `loading="lazy"` + `decoding="async"` pada gambar daftar/galeri/preview.  
**Di luar cakupan:** konversi PNG→WebP, pembuatan thumbnail, perubahan URL/format/file media, dan perubahan gambar detail yang berada di area awal halaman.

---

## 1. Baseline

### Statis (9 tag `<img>` pada 7 file yang diperiksa)

| File | `<img>` | `loading="lazy"` | `decoding="async"` |
|---|---:|---:|---:|
| `Pesticides/Index.tsx` | 1 | 0 | 0 |
| `Commodities/Index.tsx` | 1 | 1 | 1 |
| `Pesticides/Form.tsx` | 2 | 0 | 0 |
| `Commodities/Form.tsx` | 2 | 0 | 2 |
| `Pesticides/Show.tsx` | 1 | 0 | 0 |
| `Commodities/Show.tsx` | 1 | 0 | 0 |
| `SeranganOpt/Index.tsx` | 1 | 0 | 0 |
| **Total** | **9** | **1** | **3** |

### HTTP + potensi byte gambar (warm-up + 3 sampel)

| Halaman | Sampel HTTP (dtk) | Baris gambar | Total byte endpoint gambar |
|---|---:|---:|---:|
| `/pestisida` | 0,4062 / 0,4055 / 0,4728 | 1 | 88.598 B |
| `/komoditas` | 0,1857 / 0,1837 / 0,1911 | 7 | 465.387 B |
| `/serangan-opt` | 0,3299 / 0,2311 / 0,2459 | 0 | 0 B |

Catatan: `/komoditas` sudah memakai `loading="lazy"` sebelum perubahan, sehingga 465.387 B adalah potensi total gambar, bukan tambahan yang dihapus. `/serangan-opt` hanya memuat gambar dari preview upload lokal (`blob:`), bukan request jaringan awal.

---

## 2. Perubahan

| File | Perubahan | Alasan teknis |
|---|---|---|
| `resources/js/pages/MasterData/Pesticides/Index.tsx` | tambah `loading="lazy"`, `decoding="async"` pada thumbnail tabel | thumbnail berada di baris daftar; menunda request gambar di bawah lipatan |
| `resources/js/pages/OptReporting/SeranganOpt/Index.tsx` | tambah `loading="lazy"`, `decoding="async"` pada galeri pratinjau foto | galeri dapat berisi banyak pratinjau; konsisten dengan daftar |
| `resources/js/pages/MasterData/Pesticides/Form.tsx` | tambah atribut pada 2 pratinjau (foto tersimpan + `blob:` baru) | pratinjau tidak lebih penting dari konten formulir; decode async mengurangi blocking |
| `resources/js/pages/MasterData/Commodities/Form.tsx` | tambah `loading="lazy"` pada pratinjau `blob:` | konsistensi; `decoding="async"` sudah ada |
| `resources/js/pages/MasterData/Commodities/Index.tsx` | **tidak diubah** | sudah `loading="lazy"` + `decoding="async"` |
| `Pesticides/Show.tsx`, `Commodities/Show.tsx` | **tidak diubah** | gambar detail berada di area atas halaman; lazy-load bisa menunda tampilan |

Tidak ada perubahan pada logika, props, URL, format file, DB, migrasi, indeks, cache, permission, atau alur.

Backup: `C:\Users\bptph_3f2bly8\AppData\Local\Temp\simbpt-f09-backup-20261125-210516`

---

## 3. After measurement

### Statis

| File | `<img>` | `loading="lazy"` | `decoding="async"` |
|---|---:|---:|---:|
| `Pesticides/Index.tsx` | 1 | 1 | 1 |
| `Commodities/Index.tsx` | 1 | 1 | 1 |
| `Pesticides/Form.tsx` | 2 | 2 | 2 |
| `Commodities/Form.tsx` | 2 | 1 | 2 |
| `Pesticides/Show.tsx` | 1 | 0 | 0 |
| `Commodities/Show.tsx` | 1 | 0 | 0 |
| `SeranganOpt/Index.tsx` | 1 | 1 | 1 |
| **Total** | **9** | **6** | **7** |

- `lazy`: **1 → 6** dari 9 tag; 3 tag yang tersisa adalah gambar detail/form edit yang sengaja `eager`.
- `decoding="async"`: **3 → 7**.

### HTTP + endpoint gambar

| Halaman | Sampel HTTP (dtk) | HTML (B) | Baris gambar | Total byte endpoint gambar |
|---|---:|---:|---:|---:|
| `/pestisida` | 0,7153 / 0,6247 / 0,7623 | 6.919–6.920 | 1 | 88.598 B |
| `/komoditas` | 0,4524 / 0,2323 / 0,1953 | 5.046–5.047 | 7 | 465.387 B |
| `/serangan-opt` | 0,1960 / 0,1615 / 0,1744 | 3.940–3.941 | 0 | 0 B |

Waktu HTTP berfluktuasi pada lingkungan lokal dan tidak berubah secara struktural; perubahan ini memengaruhi **perilaku unduhan gambar di browser**, bukan waktu generate HTML server.

---

## 4. Verifikasi regresi

| Pemeriksaan | Hasil |
|---|---|
| `npm run build` | Lolos, 44,63 dtk; warning bawaan `fontaine` / `PLUGIN_TIMINGS` tetap ada |
| `npx tsc --noEmit` | Lolos, tanpa output |
| `npm test` | 8 file / 46 test lolos |
| Preview `/pestisida`, `/komoditas`, `/serangan-opt` | Navigasi berhasil |
| Console preview | Tidak ada error/warning yang tertangkap |
| Props/Inertia | Tidak diubah |
| UI statistic/angka | Tidak diubah |

---

## 5. Status

| Item | Status |
|---|---|
| Lazy loading gambar non-above-the-fold | **PASS** |
| Konversi/thumbnail media | **NOT APPLICABLE** (butuh perubahan aset/URL) |
| Regresi build/test/type | **PASS** |
| Dampak server-side | **NOT APPLICABLE** (perubahan hanya atribut DOM) |

**Catatan dampak:** penurunan request gambar aktual hanya terjadi di browser saat gambar berada di bawah lipatan. Data lokal hanya memiliki 1 gambar pestisida (88.598 B) dan 7 gambar komoditas (465.387 B, sudah lazy sebelumnya), sehingga penghematan terbesar secara teoretis berada pada galeri/daftar dengan banyak gambar, bukan pada angka HTTP lokal di atas.
