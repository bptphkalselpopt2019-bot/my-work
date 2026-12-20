# Laporan Implementasi Master Data — Tahap 9.8C

Tahap 9.8C menyelesaikan **antarmuka Master Data** di atas backend/JSON API yang sudah dibuat pada 9.8B. Lingkup dibatasi pada 9.8C: tidak ada integrasi lintas modul Brigade, Laboratorium, ISO 17025, atau Pelaporan OPT (ditunda ke 9.8D), tidak ada tabel/migrasi baru, endpoint duplikat, bearer/CORS/mock, permission system baru, dan tidak ada perubahan data produksi.

## 1. Halaman yang dibuat

Navigasi Master Data kini tepat sembilan item dengan status yang terlihat:

| # | Item | Tujuan | Status |
|---|---|---|---|
| 1 | Dashboard Master Data | `/master-database` | Aktif — statistik dari controller backend |
| 2 | Wilayah Administrasi | `/master-data/regions` | Aktif — JSON API 9.8B |
| 3 | Pegawai dan Petugas | `/pengguna` | Legacy — halaman/API existing |
| 4 | Unit Kerja | — | Belum tersedia — menu non-klik, tanpa dummy data |
| 5 | Komoditas Pertanian | `/komoditas` | Legacy — halaman/API existing |
| 6 | Jenis OPT | `/opt-sasaran` | Legacy — halaman/API existing |
| 7 | Satuan Pengukuran | — | Belum tersedia — menu non-klik, tanpa dummy data |
| 8 | Kategori dan Referensi | `/master-data/pesticide-categories` | Aktif — JSON API 9.8B |
| 9 | Riwayat Perubahan | `/log-aktivitas?search=master_data.` | Aktif — audit log existing |

Halaman generik baru: `resources/js/pages/MasterData/Resources/Index.tsx` (+ shim Inertia `resources/js/pages/master-data/resources/index.tsx`) dipakai untuk tiga resource 9.8B: `pesticide-categories`, `active-ingredients`, dan `regions`. Resource di luar registry 9.8B mendapat 404. Dashboard lama ditulis ulang agar memakai props `masterStats` dari controller.

## 2. Komponen reusable

Semua berada di `resources/js/components/master-data/` dan diekspor lewat `index.ts`:

- `MasterDataLayout`
- `MasterDataHeader`
- `MasterDataStats`
- `MasterDataDataTable`
- `MasterDataForm`
- `MasterDataDetail`
- `MasterDataFilters`
- `MasterDataHistory`

Pendukung: `types.ts` dan konfigurasi `resources/js/config/master-data.ts` (`masterDataResources`, `regionLevels`, `parentLevel`, `levelLabel`, `textValue`). Komponen memakai primitive kanonik existing (`DataTable`, `ActionMenu`, `Modal`, `NativeSelect`, `SearchFilter`, `StatusBadge`, `SectionCard`, `useConfirm`, `toast` dari `sonner`).

## 3. API yang diintegrasikan

- Route Inertia baru `GET /master-data/{resource}` (`master-data.resources.index`) membatasi resource ke `MasterResource::keys()`; ini bukan endpoint API duplikat.
- Dashboard diubah dari `Route::inertia` menjadi `MasterDataDashboardController@index`, menghasilkan props `summary`, `resources`, `recentActivity`, `recentDays`, dan `auditHref` langsung dari database/audit log.
- Halaman resource memanggil JSON API 9.8B existing via `masterDataApiService` + `useApiQuery`/`useApiMutation` (session + CSRF same-origin), bukan fetch langsung baru.
- Riwayat memakai `AuditController` existing di `/log-aktivitas` dengan pencarian `master_data.`; tidak ada endpoint audit baru.

## 4. Fitur yang berfungsi

- Daftar, pencarian kode/nama, filter status, filter tingkat wilayah, dan filter kelompok bahan aktif; pagination client-side karena API 9.8B mengembalikan seluruh baris.
- Tambah dan ubah lewat modal, validasi field dari konfigurasi, error 422 per field, dan toast hasil operasi.
- Detail per record menampilkan field, informasi ketergantungan lintas modul bila tersedia, serta tautan ke log aktivitas.
- Aktif/nonaktif lewat konfirmasi; hapus dengan konfirmasi dan penanganan 409 — bila data masih direferensikan, pesan API mengarahkan ke nonaktif, bukan penghapusan permanen.
- Dashboard menampilkan total master, aktif, nonaktif, jumlah kategori, data baru 7 hari, dan aktivitas perubahan terbaru dari backend.
- State loading, error, empty, retry, serta tampilan responsif mengikuti tata letak existing.

## 5. Hak akses

- Dashboard dan halaman resource berada di grup `role:admin`; petugas mendapat 403 (diuji).
- Sidebar Master Data hanya terlihat untuk admin; item tanpa backend (`Unit Kerja`, `Satuan Pengukuran`) dirender non-klik dan berpenanda “Belum tersedia”.
- Mutasi API tetap memakai autentikasi sesi, CSRF, dan audit actor dari pengguna login yang sudah ada di 9.8B; tidak ada RBAC baru.

## 6. Pengujian

Gate yang dijalankan pada tahap ini:

- `php artisan test --compact`: **223 test, 221 lolos, 2 skipped, 2259 assertions**.
- Fokus 9.8C: `MasterDataDashboardTest` (2 test), `MasterDataResourcePageTest` (3 test: admin, petugas 403, unknown 404), `MasterDataApiTest`, `RoleBoundaryTest` — 17 test / 118 assertions lolos.
- `npm test`: **44/44 test** (8 file) — termasuk test konfigurasi 9 resource/navigasi 9 item.
- `npm run types:check`: lolos.
- `npm run build`: sukses, 3287 modul.
- `npx vp check --fix --deny-warnings` pada file 9.8C yang diubah: 0 error, 0 warning.
- `vendor/bin/pint --test` pada controller/test/route yang diubah: lolos.
- `vendor/bin/phpstan analyse` pada controller/route yang diubah: 0 error.
- `php artisan route:list --name=master-data`: 8 route (6 API 9.8B + dashboard + halaman resource).

Gate pre-existing yang masih merah dan di luar lingkup 9.8C: `npm run check` global (formatting), Pint global, PHPStan global (~1199 findings). Tidak diperbaiki di tahap ini agar diff tetap terbatas.

## 7. Kendala

- Hanya tiga resource yang benar-benar punya JSON API 9.8B; resource lain sengaja tidak diaktifkan atau tetap memakai halaman legacy.
- API 9.8B belum punya pagination server-side dan filter `model_type`/`model_id`; pagination serta filter kategori bahan aktif dikerjakan di klien, tautan riwayat mengarah ke pencarian audit global.
- Tidak ada master mandiri untuk Unit Kerja dan Satuan Pengukuran; keduanya tetap berstatus “Belum tersedia”.
- Temuan lama 9.6/9.7/9.8 (master ganda, kode non-seragam, actor audit historis, NIP duplikat, field teks bebas, dll.) masih terbuka dan bukan bagian 9.8C.
- Aplikasi **belum production-ready** sampai P0/P1 dan gate regresi stabil terselesaikan.

## 8. Fitur belum selesai (ditunda ke 9.8D)

- Integrasi nyata dan paritas API untuk Pegawai/Petugas, Komoditas, Jenis OPT, Golongan Pestisida, dan Bahan Aktif pada halaman Master Data terpadu.
- Master Unit Kerja dan Satuan Pengukuran baru setelah sumber/kepemilikan data dan skema disetujui.
- Riwayat per-record dengan filter audit `model_type`, `model_id`, `action`, `user_id` (butuh dukungan backend baru).
- Pagination/filter server-side bila API 9.8B diperluas.
- Perbaikan gate global (formatting, Pint, PHPStan) dan temuan kualitas data lintas modul.
