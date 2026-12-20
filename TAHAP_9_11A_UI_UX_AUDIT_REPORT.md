# TAHAP 9.11A — UI/UX Audit Report

**Tanggal audit:** 2026-11-25/26  
**Lingkup:** Audit UI/UX menyeluruh SIM-BPT pada lingkungan lokal `https://sim-bpt.test`.  
**Sifat:** **AUDIT SAJA.** Tidak ada perubahan kode, CSS, komponen, database, konfigurasi, fitur, permission, media, atau refactor. Satu-satunya artefak workspace yang dibuat adalah laporan ini. Skrip dan bukti sementara berada di `%TEMP%`.  
**Status akhir:** **WARNING** — audit selesai; tidak ada P0, tetapi ada 9 temuan P1 yang harus diselesaikan sebelum penggunaan sehari-hari skala penuh.  
**STOP:** Laporan ini mengakhiri Tahap 9.11A. **9.11B tidak dimulai.**

---

## 1. Executive Summary

Audit dilakukan dengan tiga jalur bukti yang saling melengkapi: (1) inspeksi sumber read-only untuk routing, navigasi, peran, komponen, dan formulir; (2) pengambilan DOM/computed style melalui Chrome DevTools Protocol (CDP) pada viewport yang benar-benar diukur; dan (3) verifikasi ulang temuan lama dari laporan P0.3, 9.10A, dan 9.10C.

Sebanyak **57 pengamatan halaman** berhasil dikumpulkan: 18 halaman terautentikasi di desktop, 15 di tablet, 15 di mobile, serta 3 halaman anonim di masing-masing viewport. Ditambah probe peran dan probe sumber/DB untuk E-01, W-01–W-04, F-05, F-06/F-07/F-08, F-09, dan W-C1–W-C12.

Hasil utama:

| Dimensi | Ringkasan |
|---|---|
| Operasional dasar | Semua halaman yang dibuka merender; tidak ada error frontend/backend baru yang diamati pada sesi audit. `/galeri` memberi 404 yang memang disengaja karena modul Gallery/Blog nonaktif. |
| Akses & peran | **E-01 sudah tertutup**: login petugas ISO kini langsung mengarah ke `/iso-17025/permohonan-pengujian` (200), bukan 403. Namun masih ada menu yang tampil untuk peran yang tidak memiliki route (P1-01) dan footer publik yang tidak difilter peran (P1-09). |
| Konsistensi desain | Kontrak `DESIGN_SYSTEM.md` belum tercermin di implementasi: token tipografi `text-display`/`text-title`/`text-section` nyaris tidak dipakai di JSX, `shadow-card` hanya 1 pemakaian, dan ditemukan **1.141** pasangan kelas palet hard-coded di **100** berkas. |
| Form | Form utama berfungsi, tetapi ada field wajib tanpa label, kontrol dinamis tanpa nama, penanda `*` yang tidak sinkron dengan atribut `required`, dan 6 form aset tanpa guard `processing`. |
| Tabel | Tabel rekap OPT memiliki 45 header dengan scroll internal `3078/1037`; rekap DPI 26 header dengan `2515/1037`. Document-level overflow tidak terjadi, tetapi konteks kolom mudah hilang dan sorting hampir tidak ada. |
| Responsive | Tidak ada horizontal overflow pada dokumen di 390/768/1366. Mobile memakai pola sidebar sheet. Halaman berat tetap sangat panjang (mis. `/dashboard/brigade` 4.199 px di mobile). |
| Aksesibilitas | Skip link **0** di seluruh 57 pengamatan; beberapa kontrol tanpa nama dan field tanpa label. Sampel kontras dari collector **tidak dapat dijadikan kesimpulan** karena konversi OKLCH pada skrip terbukti keliru. |

Tidak ditemukan temuan **P0** yang menghentikan seluruh aplikasi. Namun terdapat **9 P1**, **9 P2**, dan **3 P3**. Karena itu status kesiapan penggunaan sehari-hari adalah **WARNING**, bukan `PASS`. Dimensi aksesibilitas terhadap checklist internal sendiri berstatus **FAIL**.

---

## 2. Metode

### 2.1 Jalur bukti

1. **Inspeksi sumber read-only**
   - `routes/web.php` dipakai sebagai source of truth route dan middleware.
   - `resources/js/config/navigation.ts`, `route-map.ts`, `components/app-sidebar.tsx`, `layouts/**`, dan `pages/**` diperiksa untuk IA, visibility, breadcrumb, dan pola form.
   - `DESIGN_SYSTEM.md` dan `resources/css/app.css` dipakai sebagai kontrak desain.
   - Controller, model, dan DB lokal dibaca untuk memverifikasi peran, status data, dan temuan performa lama.

2. **Pengambilan DOM dan computed style via CDP**
   - Chrome headless versi **157**, port CDP `9223`.
   - Skrip pembuka tab dedicated `/json/new?about:blank`, menerapkan `Emulation.setDeviceMetricsOverride`, menutup tab setelah selesai, dan mendukung flag clear-cookies eksplisit.
   - Sesi autentikasi memakai cookie baru hasil login `admin@admin.com / 123456` (`simbpt-911a-fresh-cookies.txt`), bukan cookie lama.
   - Sesi anonim memakai cookie jar kosong dengan clear-cookies aktif, sehingga `/login` benar-benar terlihat (bukan redirect ke `/dashboard`).
   - Collector mengukur: `innerWidth/innerHeight`, `docScrollWidth`, tinggi dokumen, jumlah elemen/link/button/field/tabel/gambar, atribut ARIA, nama kontrol, label field, duplicate ID, skip link, overflow dokumen/internal, wrapper scrollable, struktur tabel, breadcrumb, heading, dan sampel computed color.

3. **Verifikasi ulang temuan lama**
   - Membandingkan bukti baru dengan `P0_3_FRESH_SMOKE_TEST_REPORT.md`, `TAHAP_9_10A_PERFORMANCE_AUDIT_REPORT.md`, dan `TAHAP_9_10C_PERFORMANCE_VERIFICATION_REPORT.md`.
   - Temuan lama **tidak** dianggap masih aktif hanya karena ada di laporan sebelumnya; status ditentukan ulang pada Bagian 15.

4. **Kontrol kualitas bukti**
   - Screenshot visual tidak dapat dibaca oleh model ini (`Cannot read image`), sehingga tidak ada klaim estetika berbasis gambar.
   - Collector melaporkan banyak `contrastFail`, tetapi spot-check manual menunjukkan konversi OKLCH skrip salah: `--muted-foreground` aktual ≈ **5.43** (bukan 2.28) pada `rgb(247,251,249)` dan sidebar foreground aktual ≈ **13.48** (bukan 5.45). Karena itu **jumlah contrastFail tidak dipakai sebagai temuan final**; statusnya `inconclusive` dan dimasukkan sebagai P2-09.
   - Teks `Displays the mobile sidebar.` dan heading `Sidebar` yang tampil di collector berasal dari `SheetHeader` `sr-only` (`components/ui/sidebar.tsx:182-184`), bukan elemen visual yang terlihat pengguna.

### 2.2 Keterbatasan yang dinyatakan

- Tidak ada akses Browser Performance API, React Profiler, Lighthouse, atau axe di tool yang tersedia.
- Tidak ada pengujian keyboard interaktif, urutan tab aktual, zoom 200%, mode gelap, screen reader sungguhan, Firefox, atau Safari.
- Tidak ada penulisan data bisnis. Semua write path hanya dibuktikan oleh laporan/test sebelumnya, bukan oleh aksi audit ini.
- Role petugas brigade/reporting tidak dapat diuji lewat browser karena akun terverifikasi untuk peran tersebut tidak tersedia (W-04); analisis visibility memakai sumber kode dan route middleware.
- Data lokal sangat kecil (mis. Brigade dashboard banyak KPI `0`), sehingga angka `0` diperlakukan sebagai kondisi data, bukan bukti bug kalkulasi.

Bukti sementara: `%TEMP%\simbpt-911a-cdp-*.json`, `%TEMP%\simbpt-911a-summary-all.txt`, `%TEMP%\simbpt-911a-detail-*.txt`, `%TEMP%\simbpt-911a-routelist.json`, `%TEMP%\simbpt-911a-verify-db.txt`, `%TEMP%\simbpt-911a-iso-login.html`, `%TEMP%\simbpt-911a-contrast.js`.

---

## 3. Environment dan Viewport yang Diuji

| Item | Nilai aktual |
|---|---|
| Host | `https://sim-bpt.test` (Herd lokal), **bukan produksi** |
| Laravel env | `APP_ENV=local`, `APP_DEBUG=true` |
| PHP | 8.4.27 |
| Database | SQLite lokal |
| Browser | Chrome headless 157 via CDP, `deviceScaleFactor=1` |
| Akun admin | `admin@admin.com / 123456` |
| Akun ISO uji | `iso-pelayanan-konsumen@admin.com / 123456` |
| Tool tambahan | Tidak ada Debugbar/Clockwork/Telescope/Lighthouse/axe |
| Perubahan workspace | Nol sebelum laporan ini dibuat |

### 3.1 Viewport dan jumlah halaman yang benar-benar diukur

| Sesi | Viewport CSS | Flag mobile | Halaman | Keterangan |
|---|---:|---|---:|---|
| Auth desktop | `1366×768` | tidak | 18 | `/`, `/dashboard`, `/dashboard/brigade`, `/log-aktivitas`, `/permohonan/buat`, `/dokumentasi-kegiatan`, `/galeri`, `/iso-17025/permohonan-pengujian/tambah`, `/master-database`, `/master-data/work-units`, `/komoditas`, `/pestisida/tambah`, `/rekapitulasi-opt`, `/rekapitulasi-dpi/banjir`, `/pelaporan-dpi`, `/serangan-opt`, `/ai-assistant`, `/settings/profile` |
| Auth tablet | `768×1024` | tidak | 15 | Sama tanpa `/galeri`, `/master-database`, `/serangan-opt` |
| Auth mobile | `390×844` | ya | 15 | Sama seperti tablet dengan `mobile=true` |
| Anon desktop | `1366×768` | tidak | 3 | `/`, `/login`, `/forgot-password` |
| Anon tablet | `768×1024` | tidak | 3 | `/`, `/login`, `/forgot-password` |
| Anon mobile | `390×844` | ya | 3 | `/`, `/login`, `/forgot-password` |

`docScrollWidth` mengikuti lebar viewport pada mobile dan tablet (390/390, 753–768/768). Di desktop nilai 1351/1351 muncul karena lebar viewport dikurangi scrollbar; bukan overflow horizontal.

**Tidak diuji:** 375, 414, 1024, 1440, 1920, orientasi landscape mobile, dark mode, touch gesture nyata, dan browser selain Chrome.

---

## 4. Design Consistency

### 4.1 Kontrak vs realita

`DESIGN_SYSTEM.md` menetapkan token `text-display`, `text-title`, `text-section`, `shadow-card`, serta warna status `success/warning/info/danger` dan melarang palet hard-coded baru. Implementasi aktual menunjukkan drift:

| Bukti | Temuan |
|---|---|
| `resources/css/app.css:16-23` | Token tipografi didefinisikan, tetapi pemakaian di JSX: `text-display` **0**, `text-section` **0**, `text-title` hanya 1 di `resources/views/errors/layout.blade.php:20`. |
| `app.css:77-78`, `components/sim/stat-card.tsx:53` | `shadow-card` dipakai 1 kali; `shadow-card-hover` mengikuti di berkas yang sama. |
| Pencarian 100 berkas `.ts/.tsx` di `resources/js` | **1.141** kecocokan palet hard-coded (`emerald-700`, `rose-600`, `amber-50`, `neutral-200`, dll). Contoh: `components/user-menu-content.tsx:33`, `components/input-error.tsx:12`, `components/sim/bast-detail.tsx:197`, `pages/IsoManagement/Dashboard/Index.tsx:52-153`. |
| `components/shared/index.ts:1-30` vs `components/sim/**`, `components/ui/**`, `components/**` | Barrel `shared` sudah ada, tetapi halaman masih bercampur memakai tiga lapisan. Contoh `IsoManagement/Dashboard/Index.tsx:25-27` mengimpor `sim/page-header`, `sim/section-card`, dan `ui/button` secara langsung. |
| CDP computed style | Sidebar memakai `oklab(... / 0.6–0.7)` untuk teks sekunder, bukan token status yang terdokumentasi. Warna ini bukan salah render, tetapi memperkuat pola token yang tidak konsisten. |

### 4.2 Dampak pengguna

- Judul halaman dan judul bagian tidak memiliki skala tipografi yang seragam antar modul.
- Warna status bergantung pada kelas palet lokal, sehingga mode gelap dan nada status bisa berbeda antarhalaman.
- Dokumentasi desain tidak lagi dapat dipakai sebagai panduan implementasi yang akurat tanpa pembaruan.

Lihat temuan **P2-03**.

---

## 5. Navigation dan Information Architecture

### 5.1 Struktur yang sudah baik

- `routes/web.php` adalah source of truth. Inventarisasi struktural menunjukkan 102 render target memiliki 102 shim dan 102 implementasi; shim legacy sengaja dipertahankan.
- Breadcrumb otomatis dibangun dari `navigation.ts` (`buildAutoBreadcrumbs`, `mergeBreadcrumbs`) dengan override hanya pada Settings.
- Sidebar mobile memakai `Sheet` dengan `aria-disabled` dan tooltip untuk item `unavailable` (`app-sidebar.tsx:122-136`).
- Logo sidebar sudah memiliki logika landing per peran (`app-sidebar.tsx:192-199`), selaras dengan perbaikan E-01.

### 5.2 Masalah IA/role

| Masalah | Bukti | Dampak |
|---|---|---|
| `Referensi Pengendalian OPT` tampil di grup Brigade untuk petugas brigade, tetapi route-nya `role:admin`. | `navigation.ts:159-164` tidak memiliki `adminOnly`; `routes/web.php:477,633`; `route:list` menunjukkan middleware `web,auth,verified,role:admin`. Probe ISO juga menghasilkan 403. | Petugas melihat menu yang tidak bisa dibuka. |
| Footer publik tidak difilter peran; header sudah difilter. | `public-header.tsx:32` memakai `getVisiblePublicModuleLinks`; `public-footer.tsx:4,41-50` memakai `publicFooterLinks` yang merupakan filter statis di `navigation.ts:653-655`. | Anonim/petugas melihat tautan Master Data, ISO, dan modul lain yang akan mengarah ke login/403. |
| `Pelaporan DPI` dan `Serangan OPT` ditandai “Belum tersedia” di sidebar, tetapi route aktif dan halaman merender 200. | `navigation.ts:295-321`; `app-sidebar.tsx:122-136`; `routes/web.php:170-172,707-708`; CDP: `/pelaporan-dpi` dan `/serangan-opt` 200, `fld=0`, teks “Tidak ada formulir aktif”. | Status ketersediaan tidak dapat dipercaya; bookmark langsung tetap membuka prototipe. |
| Kartu modul Dashboard “Pelaporan POPT” mengarah ke prototipe `/pelaporan-dpi`. | `pages/System/Dashboard/Index.tsx:113-121`. | Pengguna masuk ke jalan buntu padahal rekap DPI aktif tersedia. |
| Grup sidebar memakai satu `accessModule`, sementara beberapa route memakai OR `module:brigade,reporting`. | `navigation.ts:54-59,112,287`; `routes/web.php:174,716,735`. | Visibilitas grup tidak sepenuhnya mencerminkan aturan akses backend. |
| `Serangan OPT` tidak ada di `route-map.ts`, sementara `pelaporan-dpi` ada. | Pencarian `route-map.ts` hanya menemukan `/pelaporan-dpi`; breadcrumb `/serangan-opt` masih terbentuk dari nav config. | Drift peta rute berisiko pada fallback breadcrumb dan generasi route di masa depan. |
| `/galeri` menghasilkan 404 “Halaman tidak ditemukan”. | CDP desktop line 8. | Ini **disengaja**: `route-map.ts:105-113` `enabled=false`, `DESIGN_SYSTEM.md:186-187` menyatakan Gallery/Blog tidak tersedia, dan tidak ada tautan UI ke `/galeri`. Bukan temuan aktif. |

Lihat temuan **P1-01, P1-02, P1-09, P3-01, P3-02, P3-03**.

---

## 6. Dashboard

| Halaman | Bukti CDP | Penilaian |
|---|---|---|
| `/dashboard` | 391 elemen, 11 link, 11 tombol, 1 breadcrumb, 0 field; h1 “Selamat datang, Super Admin”. Teks menunjukkan 11/11 akun aktif, 4 permohonan ISO, 2 laporan OPT + 1 DPI, 106 entri master. | Ringkasan koheren dengan data lokal. Tidak ada indikasi angka salah. |
| `/dashboard/brigade` | Desktop h=2341, tablet h=3918, mobile h=4199. Banyak KPI `0`, recent kosong. | Kondisi data lokal; tidak dijadikan bukti bug. Namun kepadatan mobile perlu perhatian (P2-08). |
| `/iso-17025` (Ringkasan ISO 17025) | Sumber `pages/IsoManagement/Dashboard/Index.tsx:39-155` berisi daftar klausul statis; tidak ada props backend untuk metrik operasional. | Bukan error, tetapi ekspektasi “dashboard” sebagai ringkasan live tidak terpenuhi (P2-07). |
| Kartu “Pelaporan POPT” | `System/Dashboard/Index.tsx:115` href `/pelaporan-dpi`; CDP prototipe 200 tanpa field. | Jalan buntu nyata (P1-02). |

---

## 7. Form

### 7.1 Bukti struktural

| Halaman | Field | Temuan |
|---|---:|---|
| `/permohonan/buat` | 17 | 4 field tanpa label: `select`, `input number`, `input text` jumlah/satuan/catatan pada baris item dinamis. 1 tombol 28×28 tanpa nama. Sumber: `Brigade/Requests/Form.tsx:581-596,628,708,727,740` dan CDP detail desktop line 59/61. |
| `/dokumentasi-kegiatan` | 34 | 2 field tanpa label; `incident_category` bahkan `required=true`. CDP detail desktop line 82. |
| `/iso-17025/permohonan-pengujian/tambah` | 16 | Label `Penanggung Jawab Penerimaan *` tetapi `required=false`. CDP detail desktop line 125. |
| `/ai-assistant` | 1 | Textarea dengan placeholder tetapi tanpa label di desktop dan mobile. CDP detail-extra line 82/167. |
| `/login` (anon) | 2 | Kedua field berlabel, tetapi ada tombol 16×16 tanpa nama. CDP detail-anon line 17/20. |
| `/settings/profile` | 8 | Semua field berlabel; halaman ini menjadi contoh positif. CDP detail desktop line 209. |
| `/pestisida/tambah` | 20 | Tidak ada field tanpa label pada sampel; panjang halaman mobile 3.314 px. |
| `/brigade/inventaris-aset/{id}` | 6 form | Tidak ada token `processing` sama sekali di `pages/Brigade/Assets/Show.tsx`; 6 `<form>` dengan `type="submit"` pada baris 399, 776, 953, 1124, 1368, 1606. |

### 7.2 Pola yang perlu diperbaiki

- Field pada tabel item dinamis hanya mengandalkan `<th>` visual; tidak ada `htmlFor`, `aria-labelledby`, atau `aria-label`.
- Penanda wajib `*` tidak selalu sinkron dengan atribut `required` maupun validasi backend.
- Form aset tidak mencegah double submit; pengguna dapat menekan tombol berkali-kali sebelum navigasi selesai.
- Tidak ada pengujian write browser yang dilakukan, sehingga perilaku sukses/gagal setelah submit tidak dinilai langsung dalam audit ini.

Lihat temuan **P1-03, P1-04, P1-05, P1-08, P2-08**.

---

## 8. Table

| Halaman | Header | Baris | Wrapper | Catatan |
|---|---:|---:|---|---|
| `/rekapitulasi-opt` | 45 | 2 | `div.max-w-full.overflow-x-auto`, scroll `3078/1037` | `table` sampai `x=3359`; group header “IDENTITAS PERIODE & WILAYAH”, “LUAS PENGENDALIAN”, dll. Filter 7 field tersedia. |
| `/rekapitulasi-dpi/banjir` | 26 | 1 | scroll `2515/1037` | `table` sampai `x=2796`. |
| `/log-aktivitas` | 7 | 20 | `w-full overflow-x-auto`, desktop `scrollable=false`, mobile `scrollable=true` | 8 filter; 34 tombol; 21 small target di desktop, sebagian pagination/ikon. |
| `/permohonan/buat` | 6 | 1 | Tabel item form | Header memberi konteks visual, tetapi kontrol tidak berlabel secara programatik. |
| `/dokumentasi-kegiatan` | 8 | 1 | scroll pada tablet/mobile | Juga memuat 34 field form. |

Sorting hanya ditemukan di `pages/OptReporting/OptAreaRecap/Index.tsx:232,690-702`. Tabel rekap OPT/DPI dan log aktivitas tidak memiliki kontrol sortasi. Tidak ada caption tabel pada sampel CDP.

Lihat temuan **P2-01, P2-02**.

---

## 9. Responsive

| Viewport | Hasil yang benar-benar diukur |
|---|---|
| `1366×768` | `docScrollWidth=1351/1351`; tidak ada overflow dokumen. Breadcrumb rata (`/rekapitulasi-opt` 375×20). |
| `768×1024` | `docScrollWidth=753–768`; sidebar masih mode desktop. Breadcrumb mulai melapis (`/dokumentasi-kegiatan` 86×144). `/rekapitulasi-opt` tetap 45 header dengan scroll internal `3078/439`. |
| `390×844` | `docScrollWidth=390/390`; tidak ada overflow dokumen. Sidebar berubah ke pola sheet mobile. Breadcrumb melapis 2–3 baris (mis. `/rekapitulasi-opt` 154×92). Tinggi dokumen: `/dashboard/brigade` 4.199 px, `/dokumentasi-kegiatan` 4.130 px, `/pestisida/tambah` 3.314 px, `/iso-17025/permohonan-pengujian/tambah` 2.501 px. |

Penilaian: layout dasar responsif dan tidak ada horizontal scroll pada level dokumen. Masalahnya adalah **scroll internal tabel tanpa penanda yang jelas** serta form/tabel sangat panjang di mobile. Tidak ada klaim tentang viewport lain.

Lihat temuan **P2-01, P2-08**.

---

## 10. Accessibility

### 10.1 Positif

- Tidak ada ID duplikat pada 57 pengamatan.
- Gambar yang ditemukan (`/komoditas`, 7 gambar) memiliki atribut alt; `imgMissingAlt=0`.
- Breadcrumb memakai `aria="breadcrumb"`; Settings memiliki nav sekunder berlabel.
- Item sidebar “Belum tersedia” memakai `aria-disabled="true"` dan tooltip penjelas.
- Field pada `/settings/profile` dan `/login` sebagian besar sudah berlabel dengan benar.

### 10.2 Kekurangan objektif

| Temuan | Bukti |
|---|---|
| Skip link tidak ada | `skip=0` di seluruh halaman auth dan anon; pencarian `Skip to`/`skip-link` di `resources/js` tidak menemukan implementasi. |
| Kontrol tanpa nama | `/login` tombol 16×16; `/log-aktivitas` 1 tombol dan 1 link pagination tanpa nama; `/permohonan/buat` tombol 28×28; `/ai-assistant` textarea tanpa label. |
| Field wajib tanpa label | `/dokumentasi-kegiatan`: `incident_category` required=true namun label kosong. |
| Penanda required tidak sinkron | `/iso-17025/permohonan-pengujian/tambah`: label `*` tetapi `required=false`. |
| Target kecil | `/log-aktivitas` 21 small target desktop / 21 mobile; `/permohonan/buat` 4–5; `/iso.../tambah` 11–12. Sebagian adalah ikon/pagination non-kritis, tetapi tetap perlu tinjauan WCAG 2.5.8. |
| Audit kontras belum valid | Collector melaporkan 11–37 `contrastFail` per halaman, namun konversi warnanya terbukti salah pada spot-check. Tidak ada axe/Lighthouse/manual WCAG. |

Status dimensi aksesibilitas: **FAIL** terhadap checklist internal `DESIGN_SYSTEM.md:204-206` (“Setiap input wajib punya label”, “Tombol ikon saja wajib aria-label”) dan praktik skip link dasar. Status ini tidak diubah oleh ketidakpastian sampel kontras.

Lihat temuan **P1-06, P1-07, P2-09**.

---

## 11. Temuan per Modul

| Modul | Halaman yang diwakili | ID temuan | Ringkasan dampak |
|---|---|---|---|
| Dashboard / Sistem | `/dashboard`, `/dashboard/brigade` | P1-02, P2-07, P3-01 | Kartu mengarah ke prototipe; ringkasan ISO statis; breadcrumb ganda. |
| Brigade | `/permohonan/buat`, sidebar, `/brigade/inventaris-aset/{id}` | P1-01, P1-03, P1-05, P2-08 | Menu 403, field dinamis tanpa label, form tanpa processing guard, form panjang di mobile. |
| Laboratorium / ISO 17025 | `/iso-17025/permohonan-pengujian/tambah`, `/iso-17025` | P1-08, P2-07 | Penanda required tidak sinkron; dashboard berisi klausul statis. |
| Pelaporan OPT / DPI | `/rekapitulasi-opt`, `/rekapitulasi-dpi/banjir`, `/pelaporan-dpi`, `/serangan-opt`, `/dokumentasi-kegiatan` | P1-02, P1-04, P2-01, P2-02 | Tabel sangat lebar tanpa sorting; field wajib tanpa label; prototipe aktif tetapi ditandai “Belum tersedia”. |
| Master Data / Komoditas / Pestisida | `/master-database`, `/master-data/work-units`, `/komoditas`, `/pestisida/tambah` | P2-03, P2-04, P2-08 | Drift token; Unit Kerja 0 aktif tapi menu “API”; form panjang. |
| Dokumentasi Kegiatan | `/dokumentasi-kegiatan` | P1-04, P2-08 | 34 field padat dengan field wajib tanpa label. |
| Gallery / Blog | `/galeri` | P3-03 | Modul sengaja nonaktif; 404 tanpa tautan UI. |
| Publik / Auth | `/`, `/login`, `/forgot-password` | P1-06, P1-07, P1-09, P2-05, P2-09 | Footer tidak difilter, tombol tanpa nama, kredensial demo kedaluwarsa, skip link absen, kontras belum terverifikasi. |
| AI Assistant | `/ai-assistant` | P1-07 | Textarea satu-satunya field tidak memiliki label, hanya placeholder. |
| Log Aktivitas | `/log-aktivitas` | P1-07, P2-02 | Link/tombol pagination tanpa nama; tidak ada sortasi; 21 target kecil. |
| Settings / User Management | `/settings/profile`, `/log-aktivitas` | — | `/settings/profile` menjadi contoh positif field berlabel; tidak ada temuan baru pada sampel. |
| Global komponen/layout | Seluruh halaman | P1-06, P2-03, P3-02 | Tiga lapisan komponen, token tidak teradopsi, nama path legacy. |

Catatan: status “Belum tersedia” diambil dari teks UI yang teramati; tidak ada perubahan kode yang dilakukan.

---

## 12. Daftar Temuan P0–P3

**Kriteria:** P0 = menghambat kritis operasional; P1 = usability signifikan / salah arah bagi pengguna; P2 = perlu diperbaiki untuk kenyamanan dan konsistensi; P3 = minor/dokumentasi.

### 12.1 P0 — Tidak ada

Tidak ditemukan temuan yang menghentikan login, navigasi inti, atau seluruh alur transaksi. E-01 sudah diremediasi dan diverifikasi ulang (Bagian 15). Prototipe DPI/Serangan OPT tidak lagi menampilkan form palsu (P0.2 residual tertutup).

### 12.2 P1 — Usability signifikan

| ID | Modul | Halaman | Bukti | Masalah | Dampak pengguna | Rekomendasi | Kompleksitas | Risiko perbaikan |
|---|---|---|---|---|---|---|---|---|
| P1-01 | Navigasi / Brigade | Sidebar admin petugas brigade | `navigation.ts:159-164` tanpa `adminOnly`; `routes/web.php:477,633`; `route:list` = `role:admin`; CDP sidebar admin memuat item. | `Referensi Pengendalian OPT` tampil untuk petugas brigade tetapi route admin-only. | Petugas mengklik menu lalu mendapat 403 “Akses ditolak”. | Tambahkan `adminOnly: true`, atau buka route read-only untuk petugas bila memang diperlukan. | Rendah | Perlu keputusan kebijakan: menyembunyikan referensi atau membuka akses baca. |
| P1-02 | Dashboard / Pelaporan OPT | `/dashboard`, `/pelaporan-dpi`, `/serangan-opt` | `System/Dashboard/Index.tsx:115` href `/pelaporan-dpi`; `navigation.ts:295-321`; CDP prototipe 200/`fld=0`/“Belum tersedia”. | Kartu modul aktif mengarah ke halaman prototipe yang ditandai tidak tersedia, sementara rekap DPI aktif. | Pengguna masuk jalan buntu dan harus kembali mencari rekap yang benar. | Arahkan kartu ke `/rekapitulasi-dpi/banjir` atau `/rekapitulasi-opt`; samakan status sidebar dan route. | Rendah | Bookmark/test lama yang mengharapkan URL prototipe perlu diperbarui. |
| P1-03 | Brigade | `/permohonan/buat` | CDP detail desktop line 59/61: 4 kontrol label kosong + tombol 28×28 tanpa nama; sumber `Brigade/Requests/Form.tsx:581-596,628,708,727,740`. | Kontrol item dinamis hanya bermakna lewat header tabel visual. | Screen reader tidak dapat membedakan produk, jumlah, satuan, dan catatan; error tidak terasosiasi. | Bungkus dengan `Field`/`label htmlFor` atau `aria-labelledby` ke `<th>`; beri `aria-label` pada tombol hapus baris. | Sedang | Perlu menjaga mapping error `items.{index}.*` dan state baris dinamis. |
| P1-04 | Dokumentasi Kegiatan | `/dokumentasi-kegiatan` | CDP detail desktop line 82: `incident_category` required=true tanpa label; `participants` tanpa label; total 34 field. | Field wajib tidak memiliki nama programatik. | Pengguna pembaca layar tidak mengetahui field mana yang harus diisi; form dapat gagal tanpa sebab yang jelas. | Tambahkan `Field`/label untuk kedua kontrol dan kaitkan error/required. | Sedang | Grid 34 field padat dapat bergeser; perlu cek ulang 3 viewport. |
| P1-05 | Brigade Aset | `/brigade/inventaris-aset/{id}` | `pages/Brigade/Assets/Show.tsx` tidak mengandung `processing`; 6 form submit pada baris 399, 776, 953, 1124, 1368, 1606. | Tidak ada guard `processing`/disabled saat request berjalan. | Klik berulang dapat mengirim pinjam, kerusakan, perawatan, pengembalian, atau penyelesaian ganda. | Tambahkan state `processing` per aksi atau pakai `useForm`; nonaktifkan semua submit saat request aktif. | Sedang | Enam form bersifat lokal dan saling lepas; risiko race/state mismatch bila digabung besar-besaran. |
| P1-06 | Global / Aksesibilitas | Semua 57 halaman | `skip=0` di `simbpt-911a-summary-all.txt`; pencarian skip link di `resources/js` kosong. | Tidak ada skip-to-content link. | Keyboard/screen reader pengguna harus melewati sidebar/header sebelum mencapai konten utama. | Tambahkan skip link tersembunyi dengan fokus terlihat di layout app, public, dan auth. | Rendah | Perlu uji urutan fokus agar tidak mengubah tab order existing. |
| P1-07 | Auth / Log / AI / Brigade | `/login`, `/log-aktivitas`, `/ai-assistant`, `/permohonan/buat` | `detail-anon` line 17 (tombol 16×16); `detail-desktop` line 38-39; `detail-extra` line 82/167; `detail-desktop` line 59. | Tombol/link/textarea tanpa nama yang dapat diakses. | Kontrol tidak dapat diidentifikasi oleh pembaca layar atau tooltip. | Tambahkan `aria-label`/`aria-labelledby`; untuk textarea AI, gunakan label visual atau label sr-only. | Rendah | Risiko kecil; pastikan ikon dekoratif tetap `aria-hidden`. |
| P1-08 | Laboratorium | `/iso-17025/permohonan-pengujian/tambah` | CDP detail desktop line 125: `Penanggung Jawab Penerimaan *` dengan `required=false`. | Penanda wajib visual tidak sinkron dengan atribut/validasi. | Pengguna ragu apakah field wajib diisi; potensi data tidak lengkap. | Selaraskan label `*` dengan `required` dan aturan backend; terapkan juga pada field lain yang serupa. | Rendah | Mengubah `required` dapat mengubah alur submit; perlu test validasi. |
| P1-09 | Publik / Navigasi | `/`, `/login`, `/forgot-password`, footer semua halaman publik | `navigation.ts:653-655,657-669`; `public-header.tsx:32` sudah filter, `public-footer.tsx:4,41-50` belum. | Footer menampilkan tautan modul tanpa filter peran. | Anonim dan petugas melihat tautan yang berujung login/403. | Pakai `getVisiblePublicModuleLinks(user, modules)` di footer. | Rendah | Footer menjadi lebih pendek untuk pengguna tanpa akses; perlu keputusan apakah tautan publik tetap ditampilkan. |

### 12.3 P2 — Perlu diperbaiki

| ID | Modul | Halaman | Bukti | Masalah | Dampak pengguna | Rekomendasi | Kompleksitas | Risiko perbaikan |
|---|---|---|---|---|---|---|---|---|
| P2-01 | Pelaporan OPT / DPI | `/rekapitulasi-opt`, `/rekapitulasi-dpi/banjir` | CDP: 45 header/2 baris, scroll internal `3078/1037`; 26 header/1 baris, `2515/1037`; elemen sampai `x=3359`. | Tabel sangat lebar; tidak ada sticky identity column atau petunjuk scroll. | Pengguna kehilangan konteks kabupaten/periode saat menggeser ke kanan. | Tambahkan sticky kolom identitas, petunjuk “geser horizontal”, dan opsi tampilan ringkas; pertahankan ekspor. | Sedang | Sticky header/column dapat konflik dengan `thead.sticky`; uji 3 viewport. |
| P2-02 | Tabel lintas modul | Rekap OPT/DPI, `/log-aktivitas` | Pencarian sort hanya di `OptAreaRecap/Index.tsx:232,690-702`. | Sorting nyaris tidak ada pada tabel utama. | Pengguna sulit mengurutkan berdasarkan tanggal, wilayah, atau nilai tanpa filter/ekspor. | Tambahkan sorting server-side dengan state URL dan indikator arah. | Sedang–Tinggi | Perubahan query/URL state; perlu regresi filter dan pagination. |
| P2-03 | Global / Design system | Seluruh aplikasi | `DESIGN_SYSTEM.md:42-95`; `app.css:16-23`; 1.141 palet hard-coded di 100 berkas; `text-display`/`text-section` 0, `shadow-card` 1. | Token tidak teradopsi; tiga lapisan komponen dipakai campuran. | Tipografi, warna status, dan elevasi tidak konsisten antar modul serta berisiko pada mode gelap. | Migrasi bertahap per modul ke token/`shared`; perbarui DESIGN_SYSTEM.md agar sesuai realita. | Tinggi | Perubahan kelas massal berisiko regresi visual; wajib visual diff dan uji dark mode. |
| P2-04 | Master Data | `/master-database`, `/master-data/work-units` | CDP text: “Unit Kerja 0 aktif · 0 nonaktif 0”; sumber `MasterData/Dashboard/Index.tsx:40-45` menyatakan belum operasional; menu `navigation.ts:375-381` berlabel `API`. | Status menu “API/active” bertentangan dengan kondisi data. | Pengguna mengira Unit Kerja siap dipakai transaksi. | Tampilkan status “Belum operasional” pada menu/kartu atau ubah label status mengikuti kondisi nyata. | Rendah | Perlu sinkron dengan rencana adopsi `work_unit_id`. |
| P2-05 | Auth | `/login` | CDP anon line 22 menampilkan `petugas@admin.com`; DB query: akun itu tidak ada, 5 akun demo lain `email_verified_at=null`. | Kredensial demo kedaluwarsa. | Demo/support login gagal; pengguna mengira akun rusak. | Perbarui daftar akun demo atau hapus blok tersebut; pastikan akun yang diiklankan terverifikasi. | Rendah | Perubahan teks login; tidak boleh membocorkan akun produksi. |
| P2-06 | Routing / tooling | `route:list`, `/pelaporan-dpi`, `/serangan-opt` | `route:list --except-vendor --json` tidak memuat kedua path; sumber `routes/web.php:170-172,707-708` ada; CDP keduanya 200. | Dua route Inertia buatan aplikasi tidak tampil di daftar route. | Diagnostik, test, dan generasi route tidak melihat halaman yang sebenarnya aktif. | Siasati dengan pendekatan eksplisit/serialize atau dokumentasikan pengecualian; jangan mengubah rute hanya untuk tooling tanpa alasan. | Sedang | Perubahan bentuk rute dapat memutus named route/bookmark. |
| P2-07 | ISO 17025 | `/iso-17025` | `pages/IsoManagement/Dashboard/Index.tsx:39-155` berisi klausul statis tanpa props data. | Halaman bernama “Ringkasan ISO 17025” tidak menampilkan metrik operasional. | Pengguna mengira ringkasan tidak update atau tidak tahu ini panduan klausul. | Ganti judul/deskripsi menjadi “Panduan Klausul” atau tambahkan ringkasan nyata dari backend. | Sedang | Menambah query metrik perlu regresi props dan izin peran. |
| P2-08 | Responsive / form | `/permohonan/buat`, `/dokumentasi-kegiatan`, `/pestisida/tambah`, `/dashboard/brigade` | Tinggi mobile masing-masing 2.618/4.130/3.314/4.199 px; breadcrumb 154×46–154×92. | Form dan dashboard sangat panjang di 390 px. | Pengguna harus scroll jauh untuk mencapai aksi atau konteks. | Gunakan accordion/stepper untuk bagian opsional, sticky action bar di mobile, dan ringkas breadcrumb. | Sedang | Perubahan struktur dapat memengaruhi label/field yang baru diperbaiki; uji berurutan. |
| P2-09 | Aksesibilitas / tooling | Seluruh aplikasi | Collector melaporkan 11–37 `contrastFail`/halaman, namun spot-check manual membuktikan konversi OKLCH salah; tidak ada axe/Lighthouse. | Audit kontras belum valid; sampel button login ≈3.56 pada hijau non-token perlu konfirmasi state. | Keputusan warna berisiko salah; teks kecil mungkin tidak memenuhi WCAG AA. | Jalankan axe/Lighthouse dan pemeriksaan manual pada 3 viewport + dark mode; perbaiki hanya temuan terverifikasi. | Rendah (tooling) / Sedang (fix) | False positive/negative bila tetap memakai skrip lama; jangan klaim PASS sebelum diukur ulang. |

### 12.4 P3 — Minor

| ID | Modul | Halaman | Bukti | Masalah | Dampak pengguna | Rekomendasi | Kompleksitas | Risiko perbaikan |
|---|---|---|---|---|---|---|---|---|
| P3-01 | Breadcrumb | `/dashboard/brigade`, `/master-database` | Ringkasan desktop line 4/10: “Dasbor Brigade Dasbor Brigade”, “Dasbor Master Data Dashboard Master Data”. | Label grup dan halaman banyak yang identik. | Breadcrumb tampak berulang dan kurang informatif. | Hilangkan segmen grup bila labelnya sama dengan leaf. | Rendah | Test breadcrumb yang mengharapkan 3 segmen perlu disesuaikan. |
| P3-02 | Struktur kode | Shim dan implementasi lama | `routes/web.php` merender `bridage/**`; direktori `1bridage`, `SeranganOPT/Index` masih ada; `DESIGN_SYSTEM.md:212-215` menjelaskan alasan kompatibilitas. | Nama legacy bertahan di sebelah konvensi baru. | Tidak langsung terlihat pengguna, tetapi menambah beban pemeliharaan dan inkonsistensi dokumentasi. | Dokumentasikan peta alias dan rencanakan deprecasi bertahap; jangan hapus shim tanpa audit controller/test. | Rendah | Penghapusan shim dapat memutus controller/test lama. |
| P3-03 | Gallery / Blog | `/galeri` | CDP: 404 “Halaman tidak ditemukan”; `route-map.ts:105-113` `enabled=false`; tidak ada tautan UI. | Entri peta route untuk modul nonaktif tetap ada. | Hampir tidak berdampak; hanya membingungkan bila URL dibuka manual. | Pertahankan status nonaktif atau hapus entri setelah keputusan produk. | Rendah | Jika Gallery direncanakan aktif, entri ini justru berguna. |

---

## 13. Rekomendasi Berurutan

1. **Tutup salah arah peran dan status (P1-01, P1-02, P1-09).** Ini perubahan kecil dengan dampak langsung: tidak ada menu/kartu/footer yang mengarah ke 403 atau prototipe. Ulangi matriks admin/ISO/brigade/reporting/anon setelah perubahan.
2. **Perbaiki kewajiban aksesibilitas dasar (P1-03, P1-04, P1-06, P1-07, P1-08).** Target penerimaan: `fieldMissingLabel=0`, `buttonMissingName=0`, `linkMissingName=0`, `skip=1` pada CDP ulang; required visual = required atribut.
3. **Tambah processing guard (P1-05).** Lakukan sebelum mengubah struktur form lain agar tidak ada double submit saat pengguna menguji alur aset.
4. **Quick win tabel (P2-01):** sticky identity column + petunjuk scroll. Setelah itu baru evaluasi sorting server-side (P2-02) dengan baseline query yang sama seperti protokol 9.10A.
5. **Rapikan ekspektasi halaman (P2-07) dan data/status master (P2-04, P2-05, P2-06).** Ini mengurangi kebingungan tanpa menyentuh logika bisnis.
6. **Perbaiki kepadatan mobile (P2-08)** hanya setelah label dan required selesai, agar perubahan layout tidak mengulang bug aksesibilitas.
7. **Jalankan audit kontras yang valid (P2-09)** dengan axe/Lighthouse/manual WCAG, termasuk dark mode dan state hover/focus. Jangan pakai rasio dari skrip CDP saat ini.
8. **Migrasi design token (P2-03) per modul**, bukan big-bang. Setiap modul wajib memiliki visual diff desktop/tablet/mobile sebelum dan sesudah.
9. **Bersihkan item minor (P3-01–P3-03)** terakhir, bersama pembaruan dokumentasi alias.

---

## 14. Readiness untuk Penggunaan Sehari-hari

| Skenario | Penilaian | Alasan |
|---|---|---|
| Admin menjalankan alur utama Brigade, ISO, Master Data, OPT/DPI | **WARNING — dapat dipakai dengan hati-hati** | Halaman merender dan data tampil, tetapi ada field tanpa label, required mismatch, dan form tanpa processing guard. |
| Petugas ISO | **WARNING — lebih baik dari sebelumnya** | E-01 tertutup; login langsung ke halaman ISO yang diizinkan. Masih ada menu lintas peran di grup lain bila akun memiliki modul tambahan. |
| Petugas Brigade / Reporting | **TIDAK DAPAT DIVERIFIKASI PENUH** | Akun terverifikasi untuk peran ini tidak tersedia (W-04). Visibilitas `Referensi Pengendalian OPT` sudah terbukti salah secara struktural (P1-01). |
| Pengguna publik / login | **WARNING** | Login berfungsi, tetapi footer tidak difilter dan kredensial demo menyesatkan. |
| Aksesibilitas pembaca layar/keyboard | **FAIL** | Skip link 0, field wajib tanpa label, kontrol tanpa nama, penanda required tidak sinkron. |
| Produksi | **TIDAK DIVERIFIKASI** | Seluruh bukti berasal dari `sim-bpt.test` dengan `APP_DEBUG=true` dan data lokal kecil. |

**Kesimpulan readiness:** **WARNING — belum disarankan untuk roll-out harian skala penuh** sampai sembilan temuan P1 selesai dan diverifikasi ulang. Tidak ada alasan untuk STOP darurat, karena tidak ada P0.

---

## 15. Verifikasi Ulang Temuan Lama

| Sumber / ID | Status laporan sebelumnya | Bukti verifikasi 9.11A | Status sekarang |
|---|---|---|---|
| P0.3 E-01 | Error aktif: petugas ISO login → `/permohonan` → 403. | Login ISO baru: 302 → `/iso-17025/permohonan-pengujian`; `/dashboard` 302 → halaman sama; target 200; `/permohonan`, `/master-database`, `/referensi-pengendalian`, `/pelaporan-dpi`, `/serangan-opt` semuanya 403. Sumber `DashboardController.php:229-254` memakai `petugasLandingRoute()`. | **CLOSED / REMEDIATED** |
| P0.3 W-01 | `route:list` tidak menampilkan 6 rute Inertia, termasuk `/pelaporan-dpi`, `/serangan-opt`. | `route:list --except-vendor --json` hanya menemukan `referensi-pengendalian`; kedua path tidak ada. CDP keduanya 200. | **OPEN (P2-06)** |
| P0.3 W-02 | Unit Kerja 0 aktif / belum operasional. | DB `work_units=0`; CDP `/master-database` menampilkan “Unit Kerja 0 aktif · 0 nonaktif”; sumber dashboard menyatakan belum operasional. | **OPEN (P2-04)** |
| P0.3 W-03 | Prototype langsung dibuka 200; kartu Dashboard masih ke `/pelaporan-dpi`. | CDP 200 dengan h1 “Belum tersedia” dan `fld=0`; sumber `System/Dashboard/Index.tsx:115` masih href `/pelaporan-dpi`; sidebar `aria-disabled`. | **OPEN (P1-02)** |
| P0.3 W-04 | Akun demo tidak terverifikasi; `petugas@admin.com` tidak ada. | Query DB: 5 akun demo `email_verified_at=null`, `petugas@admin.com` tidak ada; teks `/login` masih menampilkan akun tersebut. | **OPEN (P2-05)** |
| P0.2 residual G-01/G-02 | Ilusi penyimpanan DPI/Serangan OPT sudah dihapus. | CDP `/pelaporan-dpi` dan `/serangan-opt`: `fld=0`, teks “Tidak ada formulir aktif dan tidak ada data yang dikirim atau disimpan.” | **CLOSED** |
| SEC-01 LHU bypass | POST legacy `issue-lhu` 404. | Tidak diuji ulang dengan write; laporan P0.3 tetap berlaku dan tidak ada bukti baru yang membantah. | **TIDAK DIBUKA KEMBALI** |
| F-05 `manualChunks` | Permanen di-rollback. | SHA-256 `vite.config.ts` = `5CF1B7BAAE7F7AAFB481D96F6011D5EA9E086D073CB3B938696789E564A90CC2`. | **CLOSED** |
| F-06 indeks | Indeks absen pada tabel panas. | `PRAGMA index_list`: `audit_logs=[]`, `app_notifications=[]`; tabel lain hanya indeks `number` unik. | **OPEN, di luar cakupan UI/UX** |
| F-07 cache | `CACHE_STORE=database` tetapi 0 pemakaian `Cache::`. | Pencarian `Cache::` di `app/` tidak menemukan hasil. | **OPEN, di luar cakupan UI/UX** |
| F-08 freelist SQLite | 3416/3707 halaman kosong (~92%). | Pengukuran baru: 3414/3707 (~92,1%). Selisih 2 halaman adalah efek sesi normal, bukan VACUUM. | **OPEN, maintenance** |
| F-09 lazy loading | Hanya sebagian gambar lazy. | Atribut `loading="lazy"` + `decoding="async"` ada pada index/Form non-above-the-fold; detail/form edit sengaja eager. | **PARTIAL / SESUAI KEPUTUSAN** |
| F-10 config produksi | `APP_DEBUG=true`, driver DB lokal. | Tidak diubah; lingkungan audit tetap lokal. | **OPEN, di luar cakupan UI/UX** |
| W-C1–W-C12 | 12 warning terbuka pasca-9.10C. | Subset yang dapat diverifikasi dari sumber masih sesuai: W-C3/C4/C5/C8/C9/C10/C11/C12. W-C1/C2/C6/C7 tetap mengandalkan bukti 9.10C karena tidak ada pengukuran ulang dalam audit UI/UX ini. | **OPEN sebagai backlog terpisah** |
| Gallery / Blog | Modul tidak aktif. | `/galeri` 404, tidak ada tautan UI, `route-map.ts` `enabled=false`. | **BY DESIGN — bukan temuan aktif** |

Catatan: verifikasi di atas memakai bukti sumber/sistem yang masih sesuai; tidak ada perubahan kode yang dilakukan untuk memverifikasi.

---

## 16. Status PASS / WARNING / FAIL

| Dimensi | Status | Penjelasan ringkas |
|---|---|---|
| Eksekusi audit 9.11A | **PASS** | Seluruh bagian yang diminta selesai; bukti baru dikumpulkan; laporan dibuat. |
| Cakupan modul dan viewport | **PASS** | Semua modul aktif terwakili; hanya 3 viewport yang diminta yang diukur. |
| Konsistensi desain | **WARNING** | Token tersedia tetapi tidak teradopsi; 1.141 palet hard-coded. |
| Navigasi / IA | **WARNING** | Menu 403, footer tidak difilter, status prototipe tidak konsisten. |
| Dashboard | **WARNING** | Kartu ke prototipe; ringkasan ISO statis; angka lokal koheren. |
| Form | **WARNING** | Field tanpa label, required mismatch, 6 form tanpa processing guard. |
| Tabel | **WARNING** | 45/26 header dengan scroll internal; sorting hampir tidak ada. |
| Responsive | **WARNING** | Tidak ada overflow dokumen, tetapi form/tabel sangat panjang di mobile. |
| Aksesibilitas | **FAIL** | Skip link 0; field wajib tanpa label; beberapa kontrol tanpa nama. Audit kontras belum valid. |
| Kesiapan penggunaan sehari-hari | **WARNING** | Tidak ada P0, tetapi 9 P1 harus selesai sebelum roll-out penuh. |
| **Status akhir Tahap 9.11A** | **WARNING** | Audit selesai, temuan terdokumentasi, perbaikan belum dilakukan. |

**STOP 9.11A.** Tidak ada implementasi, refactor, atau perbaikan yang dilakukan. **Tahap 9.11B tidak dimulai.**
