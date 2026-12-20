# Daftar Prioritas Perbaikan Tahap 9.6

Tanggal: 24 November 2026  
Status: **Rekomendasi urutan perbaikan berdasarkan dampak terhadap kegiatan operasional BPTPH/LPHP. Dokumen ini tidak memerintahkan perubahan dalam audit ini.**

Sumber: `SYSTEM_AUDIT_REPORT.md`, `FEATURE_GAP_ANALYSIS.md`, `MODULE_COMPLETION_MATRIX.md`.

---

## Prinsip urutan

1. **Hilangkan hal yang menyesatkan pengguna** sebelum menambah verifikasi.
2. **Perbaiki integritas data** sebelum menambah fitur.
3. **Tutup celah alur operasional inti** sebelum perapian UX.
4. **Cakupan test dan gate kualitas** mengikuti perubahan, bukan menggantikannya.
5. Tidak ada perbaikan yang boleh menghapus data pengguna, upload, `.env`, konfigurasi aktif, atau migrasi destruktif tanpa keputusan terpisah.

---

## P0 — Hentikan risiko langsung

| Urutan | Tindakan | Modul / fitur | Alasan operasional | Ketergantungan | Gate sebelum selesai |
| ---: | --- | --- | --- | --- | --- |
| 1 | Putuskan status `Pelaporan DPI` dan `Serangan OPT`: hubungkan ke backend produksi atau sembunyikan dari menu/rute dengan penanda jelas. | Pelaporan OPT | Kedua halaman terlihat produksi tetapi tidak menyimpan data. Petugas dapat kehilangan laporan. | Keputusan produk. Jangan hapus file dulu. | Test alur simpan jika diaktifkan; atau test bahwa menu tidak menampilkan fitur. |
| 2 | Audit dan koreksi 2 laporan OPT terverifikasi dengan `plant_age`, koordinat, foto kosong serta selisih hitungan. | Pelaporan OPT / kualitas data | Status “terverifikasi” memberi kesan angka sudah sah. | Akses data terkontrol; jangan hapus record. | Rekonsiliasi ulang + test validasi kelengkapan saat verifikasi. |
| 3 | Tegakkan keunikan/kejelasan NIP dan bersihkan akun demo melalui prosedur data, bukan penghapusan langsung. | User Management / kualitas data | 6 akun memakai NIP sama, termasuk admin dan demo. | Keputusan admin/data. | Test validasi NIP + verifikasi audit trail setelah perubahan. |

**Mengapa P0:** ketiga item langsung memengaruhi kepercayaan petugas dan validitas laporan. Perbaikan lain tidak berguna jika pengguna menginput ke halaman yang tidak menyimpan atau angka terverifikasi salah.

---

## P1 — Tutup celah alur operasional inti

| Urutan | Tindakan | Modul / fitur | Alasan operasional | Gate sebelum selesai |
| ---: | --- | --- | --- | --- |
| 4 | Tambahkan kemampuan koreksi `ActivityDocumentation` dengan audit trail. | Pelaporan OPT | Kesalahan input tidak bisa diperbaiki tanpa intervensi DB. | Test update + audit. |
| 5 | Tambahkan test HTTP untuk seluruh jenis laporan umum: filter, isi, CSV, cetak, dan validasi tanggal. | Reporting | Laporan dipakai untuk koordinasi/pelaporan atasan, tetapi tidak punya bukti fungsional. | Test lolos untuk tiap jenis laporan. |
| 6 | Tambahkan test `StockRequests`: create, update draft, hapus draft, perubahan status, cetak. | Brigade | Permohonan stok SR-wise tidak punya test sama sekali. | Test lolos + batas status teruji. |
| 7 | Verifikasi `AuditLogger` pada semua mutasi kritis dengan minimal dua akun berbeda. | Audit trail | Data aktual hanya mencatat satu user. | Test lintas user. |
| 8 | Dokumentasikan sumber kebenaran master (`opt_targets` vs `komoditas_opt`, dll.) dan rencana arbitrasinya. | Master Data | Duplikasi konseptual menyebabkan rekomendasi bisa berbeda. | Tidak ada penghapusan tabel; cukup keputusan + dokumentasi. |
| 9 | Selaraskan status registrasi: konfigurasi Fortify, view, menu, dan test skipped. | Auth | 2 test skipped menutup celah nyata. | Test registrasi aktif/sesuai keputusan. |

---

## P2 — Konsistensi, aksesibilitas, dan metadata

| Urutan | Tindakan | Modul / fitur | Gate |
| ---: | --- | --- | --- |
| 10 | Perbaiki path typo `1bridage` dan target kartu `BrigadeServices` setelah P0 selesai. | Brigade | Route dan shim tetap konsisten; test menu/layanan. |
| 11 | Standarisasi loading/error state dan pencegahan double-submit pada aksi tulis. | Lintas modul | Test state pada halaman kritis. |
| 12 | Ganti 6 `window.confirm` dengan `useConfirm()` tanpa mengubah API `{ confirm, dialog }`. | Lintas modul | Test interaksi konfirmasi. |
| 13 | Tambahkan `aria-label` pada 7 tombol ikon. | Lintas modul | Pemeriksaan aksesibilitas manual/test render. |
| 14 | Selaraskan `route-map.ts` dengan gate runtime dan hapus/tandai helper `routePath` yang mati. | Navigasi | Test navigasi tetap lolos. |
| 15 | Tambahkan test master yang belum teruji: OPT target, kategori, bahan aktif, referensi, komoditas CRUD/import. | Master Data | Feature test minimal per master. |
| 16 | Verifikasi konfigurasi runtime 2FA/passkey dan endpoint notifikasi/AI. | Settings / Notifikasi | Test dengan flag produksi. |
| 17 | Tambahkan test render halaman kritis dan/atau smoke E2E terbatas. | Frontend | Test tidak menggantikan test backend. |

---

## P3 — Utang teknis terpisah

| Urutan | Tindakan | Catatan |
| ---: | --- | --- |
| 18 | Turunkan 95 file formatting `npm run check`, perbaiki Pint, dan evaluasi 1199 findings PHPStan. | Program terpisah; jangan dicampur dengan perbaikan fitur. |
| 19 | Investigasi error preview `innerText`/`ownerDocument`. | Tooling, bukan regresi aplikasi. |
| 20 | Tandai Gallery/Blog sebagai tidak tersedia di dokumentasi pengguna. | Hindari ekspektasi yang salah. |
| 21 | Tegaskan API layer Tahap 7 sebagai kontrak additif, bukan jalur produksi, sampai dipakai halaman. | Hindari klaim berlebih. |

---

## Urutan ringkas berdasarkan dampak

```text
P0: prototipe → akurasi data terverifikasi → NIP
P1: koreksi dokumentasi → test laporan → test stok requests → audit trail → master canonical → registrasi
P2: typo/layanan → UX state → konfirmasi → aria-label → metadata → test master → runtime flags → render test
P3: gate statis → preview tooling → dokumentasi → narasi API
```

## Yang tidak boleh dilakukan sebagai “perbaikan cepat”

- Menghapus file prototipe sebelum keputusan produk; shim page aktif melalui `@vite` dinamis.
- Menghapus 70 indikasi upload orphan tanpa konfirmasi pemilik.
- Menjalankan seeder yang dapat menimpa upload.
- Mengubah `.env`, konfigurasi server, lockfile, atau migrasi tanpa prosedur perubahan tersendiri.
- Menyatakan aplikasi production-ready sebelum P0 dan P1 selesai serta gate regresi tetap stabil.
