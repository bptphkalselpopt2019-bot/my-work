# Analisis Kesenjangan Fitur Tahap 9.6

Tanggal: 24 November 2026  
Status: **Analisis berdasarkan bukti source code, backend, snapshot database, dan inventarisasi test. Tidak ada perubahan diimplementasikan.**

Dokumen terkait: `SYSTEM_AUDIT_REPORT.md`, `MODULE_COMPLETION_MATRIX.md`, `PRIORITY_IMPROVEMENT_LIST.md`.

## Cara membaca

- **Kondisi saat ini** hanya menyatakan fakta yang dapat ditunjukkan dari source/DB/test.
- **Kondisi diharapkan** adalah kondisi operasional minimal, bukan usulan fitur baru.
- **Prioritas**:
  - **Critical** — menyesatkan pengguna atau merusak integritas data/keputusan operasional.
  - **High** — menghambat pekerjaan nyata BPTPH/LPHP atau menyisakan risiko besar.
  - **Medium** — kualitas, konsistensi, atau verifikasi yang belum memadai.
  - **Low** — perapian teknis tanpa dampak operasional langsung.

---

## 1. Critical

| No | Modul | Fitur | Kondisi saat ini | Kondisi diharapkan | Permasalahan | Dampak operasional | Rekomendasi | Prioritas |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| G-01 | Pelaporan OPT | Pelaporan DPI | `/pelaporan-dpi` aktif di menu dan route; tombol “Simpan Laporan DPI” hanya `preventDefault()` + notice. Teks halaman sendiri menyatakan data belum dikirim/disimpan. | Form yang tersedia harus menyimpan ke backend, atau ditandai secara eksplisit sebagai demo dan tidak tersedia di menu operasional. | UI menyerupai fitur produksi tanpa persistensi. Tidak ada test. | Petugas dapat mengira laporan bencana sudah masuk; data hilang tanpa peringatan bermakna. | Putuskan status produk: hubungkan ke `DpiReportRecap` atau sembunyikan dari menu/rute. Jangan hapus kode sebelum keputusan. | **Critical** |
| G-02 | Pelaporan OPT | Serangan OPT | `/serangan-opt` aktif; tombol “Simpan Data” hanya lokal; komentar source eksplisit mode prototipe. Route berada di grup `role:admin`. | Sama seperti G-01. | Prototipe diekspos dengan label tombol produksi. | Admin/petugas dapat mengira data serangan tersimpan; rekap tidak mencerminkan input lapangan. | Samakan dengan keputusan G-01; pastikan kartu layanan brigade tidak mengarah ke prototipe. | **Critical** |
| G-03 | Kualitas data | NIP pengguna | 6 akun memakai NIP `199206042019031009`, termasuk Super Admin dan 5 akun demo. | NIP unik per orang atau kosong/terpisah dari identitas akun demo. | Identitas petugas tidak dapat dibedakan berdasarkan NIP. | Tanda tangan, penanggung jawab, dan audit menjadi ambigu; berisiko pada administrasi LPHP. | Validasi keunikan NIP (bila wajib), bersihkan akun demo melalui prosedur data terkontrol, bukan penghapusan langsung. | **Critical** |
| G-04 | Pelaporan OPT | Akurasi rekap terverifikasi | 2 laporan OPT terverifikasi; keduanya kosong `plant_age`, `coordinates`, `photo_paths`; id=2 memiliki selisih `current_light_area` dan `controlled_area`. | Status terverifikasi hanya diberikan pada record yang lengkap dan rekonsiliasinya benar. | Validasi backend kuat, tetapi record lama sudah terverifikasi dengan data tidak konsisten. | Angka luasan dan keputusan pengendalian dapat salah; kepercayaan laporan turun. | Audit manual 2 record, koreksi melalui alur yang tersedia, dan tambahkan pemeriksaan kelengkapan saat verifikasi. | **Critical** |

---

## 2. High

| No | Modul | Fitur | Kondisi saat ini | Kondisi diharapkan | Permasalahan | Dampak operasional | Rekomendasi | Prioritas |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| G-05 | Pelaporan OPT | ActivityDocumentation | Bisa menyimpan dokumentasi + lampiran + monitoring; belum ada edit/update/delete/detail. | Petugas dapat mengoreksi dokumentasi yang salah input. | Alur bersifat create-only. | Kesalahan tanggal, wilayah, atau lampiran tidak bisa diperbaiki; perlu admin DB. | Tambahkan koreksi terkontrol dengan audit (masuk tahap pengembangan terpisah). | **High** |
| G-06 | Reporting | Laporan umum | 10 jenis laporan tersedia; hanya teruji batas `role:admin`. Filter tidak divalidasi eksplisit; tidak ada test konten/ekspor/cetak. | Filter dan keluapan laporan terverifikasi otomatis. | Tidak ada bukti kebenaran hasil. | Laporan untuk rapat/pelaporan atasan bisa salah tanpa terdeteksi. | Tambahkan test HTTP untuk tiap jenis laporan, filter tanggal, CSV, dan cetak. | **High** |
| G-07 | Brigade | StockRequests | CRUD + status + cetak tersedia; tidak ada test sama sekali. | Alur permohonan stok memiliki test create/update/delete/status. | Modul hanya diketahui dari source. | Permohonan stok bisa gagal tanpa terdeteksi sebelum dipakai lapangan. | Tambahkan feature test untuk batas status draft/ditolak dan alur admin. | **High** |
| G-08 | Audit trail | Ketertelusuran | 72 entri `audit_logs`, semuanya dari `user_id = 1`, 12–23 Nov 2026. | Perubahan penting tercatat dengan identitas pelaku. | Tidak ada bukti multi-user trace di data aktual. | Sulit membuktikan siapa mengubah data saat ada sengketa/audit ISO. | Verifikasi pemasangan `AuditLogger` pada semua mutasi kritis dan uji dengan dua akun berbeda. | **High** |
| G-09 | Kualitas data | 45 tabel kosong | 45 dari 83 tabel non-migrasi kosong pada snapshot, termasuk hampir seluruh tabel Brigade, NCR ISO, QC, arsip, LHU amendment, dan passkey. | Tabel kosong boleh, tetapi harus dibedakan antara “belum dipakai” dan “tidak berfungsi”. | Status kosong tidak bisa dibedakan hanya dari DB. | Salah menilai kesiapan modul; rencana pelatihan bisa meleset. | Lakukan verifikasi operasional bersama pengguna (bukan test otomatis) sebelum menetapkan status produksi. | **High** |
| G-10 | Kualitas data | Master ganda | `komoditas_opt`, `pestisida_opt`, `pestisida_bahan_aktif` bersama tabel baru `opt_targets`, `pesticides`, `active_ingredients`, `commodity_pesticide`, `opt_target_pesticide`, `pesticide_active_ingredients`. | Satu sumber kebenaran yang jelas per entitas master. | Duplikasi konseptual berisiko tidak sinkron. | Rekomendasi pestisida/OPT bisa berbeda antar halaman. | Dokumentasikan sumber kebenaran dan arbitrasi; jangan hapus tabel lama sebelum migrasi data disetujui. | **High** |
| G-11 | Brigade | BrigadeServices | Hub kartu memakai path typo `1bridage`; kartu mengarah ke prototipe DPI/Serangan OPT. | Path dan target kartu mengarah ke fitur yang jelas statusnya. | Typo aktif dan navigasi menyesatkan. | Petugas masuk ke halaman yang tidak menyimpan data. | Perbaikan menyeluruh menyentuh route dan shim; jangan diubah dalam audit ini. | **High** |
| G-12 | Auth | Registrasi | `Features::registration()` nonaktif; 2 test skipped; Fortify merender `auth/register` yang tidak ada. | Status registrasi konsisten antara konfigurasi, route, UI, dan test. | Konfigurasi dan aset tidak selaras. | Error saat pengguna mengakses URL registrasi; test skip menyembunyikan celah. | Putuskan aktifkan registrasi atau hapus/sesuaikan view dan beri alasan skip yang jelas. | **High** |

---

## 3. Medium

| No | Modul | Fitur | Kondisi saat ini | Kondisi diharapkan | Permasalahan | Dampak operasional | Rekomendasi | Prioritas |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| G-13 | Lintas modul | Loading/error state | Dashboard dan laporan umum tidak punya loading/error eksplisit; sebagian index Master Data tidak mendisable aksi saat request. | Setiap aksi yang menulis data memberi umpan balik dan mencegah double-submit. | Inkonsistensi UX. | Petugas mengklik berulang atau mengira aksi gagal. | Standarisasi state pada komponen aksi; gunakan pola yang sudah ada (`useForm`, `useConfirm`). | **Medium** |
| G-14 | Lintas modul | `window.confirm` | 6 lokasi masih memakai konfirmasi bawaan browser, termasuk BAST dan Master Data. | Memakai `useConfirm()` yang sudah kanonik. | Inkonsistensi UX/a11y. | Konfirmasi tidak seragam dan sulit diuji. | Ganti bertahap; pastikan API `useConfirm()` tetap `{ confirm, dialog }`. | **Medium** |
| G-15 | Lintas modul | Tombol ikon | 7 tombol ikon tanpa `aria-label` dari audit sebelumnya; sebagian halaman sudah punya. | Semua tombol ikon memiliki nama aksesibel. | Aksesibilitas tidak merata. | Pembaca layar tidak dapat mengidentifikasi aksi. | Tambahkan `aria-label` sesuai aksi. | **Medium** |
| G-16 | Navigasi | Metadata routing | `route-map.ts:534-541` menyebut `master.dashboard` `module:master_data`; runtime adalah `role:admin`. Helper `routePath` diekspor tetapi tidak dipanggil. | Metadata mencerminkan gate runtime atau dihapus jika mati. | Drift metadata. | Dokumentasi/developer dapat salah memahami aturan akses. | Selaraskan metadata; jangan jadikan `routePath` bukti routing aktif. | **Medium** |
| G-17 | Master Data | Cakupan test | OPT target, kategori, bahan aktif, referensi teknis tanpa test; komoditas tanpa test CRUD/import aktual. | Each master punya test CRUD minimal. | Test tidak merata. | Perubahan master bisa merusak relasi tanpa terdeteksi. | Tambahkan feature test bertahap sesuai urutan ketergantungan master. | **Medium** |
| G-18 | Frontend | Test render/E2E | 40 test JS hanya hook, API helper, dan konfigurasi; tidak ada render halaman/browser test. | Ada sekumpulan smoke test untuk halaman kritis. | UI tidak terverifikasi otomatis. | Bug alur klik/submit tidak tertangkap CI. | Tambahkan test render untuk halaman kritis, bukan mengganti test backend. | **Medium** |
| G-19 | Settings | 2FA & passkey | Render bergantung fitur Fortify; sebagian test bersifat kondisional; 0 baris `passkeys` di DB. | Status fitur dan pengujian sesuai konfigurasi produksi. | Perilaku runtime belum dipastikan. | Akun bisa salah mengira 2FA aktif. | Verifikasi konfigurasi dan jalankan test dengan flag produksi. | **Medium** |
| G-20 | Notifikasi & AI | Endpoint notifikasi, asisten | Controller ada; tidak ada test PHP langsung. JS hanya mock `router.post`. | Endpoint memiliki test HTTP. | Kontrak tidak terverifikasi. | Notifikasi gagal tidak terdeteksi. | Tambahkan test read/update notifikasi dan endpoint asisten. | **Medium** |
| G-21 | ISO | Pusat dokumen, master peralatan, arsip | `IsoDocumentHubController` tanpa test; master peralatan tanpa test; tabel arsip/amandemen kosong. | Endpoint dan alur arsip teruji. | Cakupan tidak merata pada modul kepatuhan. | Risiko saat audit ISO 17025. | Tambahkan test fokus pada endpoint yang belum teruji. | **Medium** |
| G-22 | API layer | Hook API produksi | `useApiQuery`/`useApiMutation` hanya dipakai test; `brigadeService` baru registry; halaman produksi memakai Inertia forms. | API layer tetap additif dan tidak menimbulkan duplicated source of truth. | Kontrak ada tetapi tidak terpakai produksi. | Perawatan dua jalur data; risiko drift. | Pertahankan sebagai kontrak, tapi jangan klaim sebagai jalur produksi. | **Medium** |

---

## 4. Low

| No | Modul | Fitur | Kondisi saat ini | Kondisi diharapkan | Permasalahan | Dampak operasional | Rekomendasi | Prioritas |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| G-23 | Dokumentasi | Gallery/Blog | Entri sengaja `enabled: false`; `galleryService` alias `documentationService`. | Jika tidak dipakai, statusnya jelas di dokumentasi. | Fitur tidak tersedia. | Tidak ada dampak langsung; potensi ekspektasi pengguna. | Tandakan sebagai tidak tersedia dalam USER_GUIDE. | **Low** |
| G-24 | Kualitas | Gate statis | 95 file `npm run check`, Pint gagal, PHPStan 1199 findings (baseline pre-existing). | Gate hijau atau diketahui dan dikelola sebagai utang. | Utang kualitas lama. | Menyembunyikan error baru di masa depan. | Tangani sebagai program terpisah; jangan campur dengan perbaikan fitur. | **Low** |
| G-25 | Tooling | Preview | Error `innerText`/`ownerDocument` muncul sebelum dan sesudah cleanup. | Preview visual dapat dipakai untuk verifikasi UI. | Tooling error, bukan regresi aplikasi. | Verifikasi visual terhambat. | Investigasi terpisah dari audit fitur. | **Low** |

---

## 5. Ringkasan prioritas

| Prioritas | Jumlah gap | Fokus utama |
| --- | ---: | --- |
| Critical | 4 | Prototipe aktif, identitas NIP, akurasi data terverifikasi |
| High | 8 | Koreksi data, test laporan/stok, audit trail, master ganda, registrasi |
| Medium | 10 | UX/a11y, metadata, cakupan test, konfigurasi runtime |
| Low | 3 | Dokumentasi, gate statis, tooling preview |

**Rekomendasi urutan**: G-01/G-02 → G-04/G-03 → G-05/G-06/G-07 → G-08/G-09/G-10 → G-11/G-12 → sisanya sesuai kapasitas. Detail alasan urutan ada di `PRIORITY_IMPROVEMENT_LIST.md`.
