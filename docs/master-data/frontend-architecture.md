# Frontend Architecture — Master Data

Dokumen ini mendeskripsikan halaman dan komponen frontend Master Data yang benar-benar ada, bukan rancangan. Sumber: `resources/js/pages/MasterData/**`, `resources/js/components/master-data/**`, `resources/js/config/master-data.ts`, `resources/js/api/services/masterDataApi.service.ts`, dan controller Inertia terkait.

## 1. Struktur halaman

| Halaman Inertia | Komponen | Dari controller | Fungsi |
|---|---|---|---|
| `master/index` | `pages/MasterData/Dashboard/Index.tsx` | `MasterData\DashboardController@index` via rute `master-database.index` | Dashboard 9 resource + ringkasan + aktivitas terbaru |
| `master-data/resources/index` | `pages/MasterData/Resources/Index.tsx` | `MasterData\ResourcePageController@index` via `master-data/{resource}` | Satu halaman generik untuk ke-9 resource |
| Halaman legacy | `pages/MasterData/{Commodities,OptTargets,Pesticides,...}` | Controller legacy (`PesticideController`, `CommodityController`, `OptTargetController`, dll.) | Form/table lama yang masih dipakai modul lain |

Rute `master-data/{resource}` dibatasi `whereIn('resource', MasterResource::keys())`; resource di luar daftar menghasilkan 404 (`MasterDataResourcePageTest.php:44-49`). Halaman generik menerima props `resource`, `resourceLabel`, dan `auditHref`.

## 2. Komponen bersama

Direktori `resources/js/components/master-data/` berisi:

| Komponen | Peran |
|---|---|
| `MasterDataLayout.tsx` | Kerangka halaman |
| `MasterDataHeader.tsx` | Judul dan aksi utama |
| `MasterDataStats.tsx` | Ringkasan statistik |
| `MasterDataFilters.tsx` | Filter search/status/level/group_name/type/role/dimension |
| `MasterDataDataTable.tsx` | Tabel dengan kolom dari konfigurasi per resource |
| `MasterDataForm.tsx` | Form create/update generik berdasarkan definisi field |
| `MasterDataDetail.tsx` | Detail record |
| `MasterDataHistory.tsx` | Riwayat audit per record |
| `MasterDataReferenceBar.tsx` | Tautan referensi/audit |

Tidak ada komponen duplikat baru; komponen shared (`Button`, `EmptyState`, `ErrorState`, `Loading`, `NativeSelect`, `SectionCard`, `StatusBadge`, `toast`, `useConfirm`) dipakai ulang dari `resources/js/components/shared`.

## 3. Konfigurasi deklaratif

`resources/js/config/master-data.ts` mendefinisikan `masterDataResources: Record<MasterDataResource, MasterDataResourceConfig>` untuk ke-9 resource. Tiap entri memuat:

- `key`, `label`, `singular`, `description`
- `collectionKey`, `itemKey`, `modelType`
- `filters` yang tersedia
- `fields` dengan `name`, `label`, `required`, `type` (`text`, `textarea`, `select`, `checkbox`), `optionsFrom`, `placeholder`, `hint`
- `columns` untuk tabel (`*_count`, `is_active`, `actions`)

Ini adalah satu-satunya sumber konfigurasi UI; `MasterResource.php` tetap menjadi sumber validasi server-side. Keduanya harus selaras; `MasterDataParityTest` menguji paritasnya.

## 4. Data fetching dan state

- `resources/js/api/services/masterDataApi.service.ts` membungkus 7 endpoint dengan `rawJsonRequest`, menerima `ApiRequestContext` berisi `signal` (cancel) dan `csrfToken`.
- Tipe `MasterDataResource`, `MasterDataFilters`, `MasterDataListResponse`, `MasterDataItemResponse`, `MasterDataHistoryResponse` didefinisikan eksplisit.
- Halaman `Resources/Index.tsx` memakai `useApiQuery`/`useApiMutation` dari `@/api/hooks` dengan cache key `master-data.list.<resource>`.
- Pagination server-side: state `page` dan `perPage` (default 15), dikirim bersama filter; halaman otomatis dikoreksi bila `page > last_page`.
- Opsi valor dipuat dari endpoint yang sama dengan `status: 'aktif', per_page: 100` untuk `regions`, `pesticide-categories`, `work-units`, `measurement-units`, dan sumber lain sesuai `optionsFrom`.
- Tidak ada global store baru; Inertia props tetap menjadi source of truth untuk data awal (`STATE_MANAGEMENT.md:43-70`).

## 5. Form, validasi, dan aksi

- `MasterDataForm.tsx` merender field berdasarkan konfigurasi dan menerima `errors: Record<string, string>` dari server. Atribut `required` pada input mengikuti `field.required`.
- Validasi utama tetap di server (`MasterResource::rules()` + `afterValidate()`). Error 422 ditampilkan per field.
- Aksi yang tersedia: lihat detail, edit, tambah, aktif/nonaktif (`Power`), refresh, hapus (`Trash2`), buka riwayat.
- Konfirmasi hapus memakai `useConfirm()`. Jika server mengembalikan 409 karena blocker, UI menampilkan `dependencies` dan pesan "Nonaktifkan sebagai gantinya."
- Riwayat dapat difilter per `action`, `user_id`, `from`, `to` dan pagination.

## 6. Hak akses

- Halaman dan API berada di bawah `role:admin`.
- `MasterDataResourcePageTest.php:31-42` membuktikan petugas dengan `access_modules:['master_data']` tetap mendapat 403.
- `UserController`/`MasterResource` mengelola `access_modules`, tetapi modul `master_data` belum memberi izin tulis Master Data (`MASTER_DATA_ACCESS_MATRIX.md:3` masih usulan).

## 7. Dashboard Master Data

`MasterData\DashboardController` menghitung per resource: `total`, `active`, `inactive`, `new` (7 hari terakhir), serta `summary` (`total`, `active`, `inactive`, `categories`, `new`, `groups`) dan `recentActivity` (8 log terbaru dengan pola aksi `master_data.%`, `commodity.%`, `opt.%`, dll.).

Ke-9 resource muncul di dashboard (`DashboardController.php:31-41`); `work-units` dan `measurement-units` diarahkan ke halaman generik.

## 8. Status pengujian frontend

| Gate | Hasil | Bukti |
|---|---|---|
| JavaScript tests | 44/44 | `sim_bpt_9e6_evidence\js_tests.log` |
| TypeScript | Lolos | `sim_bpt_9e6_evidence\tsc.log` |
| Build | Berhasil (warning `fontaine` pada baseline lama) | `TAHAP9_TEST_REPORT.md` |
| Feature test Master Data | `MasterDataApiTest`, `MasterDataHistoryTest`, `MasterDataDashboardTest`, `MasterDataResourcePageTest`, `MasterDataParityTest`, `MasterDataCompatibilityTest`, `MasterDataUnitMastersTest`, `MasterDataActiveReferenceTest` | Gate E6 278/276/2 |

## 9. Keterbatasan frontend

1. Halaman generik satu untuk 9 resource; tidak ada halaman khusus untuk `work-units` dan `measurement-units`.
2. `work-units` tidak punya data operasional, sehingga opsi valor kosong di form yang memakainya.
3. Validasi sisi klien hanya bersifat bantuan; keputusan ada di server.
4. F-4/F-5: master nonaktif sengaja masih muncul di lookup/filter historis; UI belum memberi label khusus.
5. Tidak ada identically-styled halaman terpisah untuk form legacy pestisida/komoditas/OPT; keduanya masih coexist.
6. Klaim lama "Gallery/Blog terintegrasi" tidak aktif; `gallery.index` dinonaktifkan di `resources/js/config/route-map.ts:105-113`.
7. **Celah API vs form generik**: API menerima field pestisida tambahan (`registration_holder`, `origin_country`, `registration_date`, `registration_expiry_date`, `reference_source`, `measurement_unit_id`) dan array relasi (`active_ingredients`, `commodity_ids`, `opt_target_ids`, `opt_relations`) sesuai `MasterResource.php:306-336`, tetapi konfigurasi form generik hanya menampilkan field dasar (`config/master-data.ts:402-455`). Data tersebut masih dapat diisi lewat form legacy atau API langsung.
8. Halaman `resources/js/pages/master/*` adalah re-export shim ke direktori `MasterData`; bukan implementasi terpisah.
9. `OptTarget` memiliki relasi `pesticides()`, tetapi backend menghitung `pesticideRelations`/`commodityLinks` dan frontend hanya menampilkan `commodityLinks_count`; perbedaan ini kosmetik pada tampilan, bukan FAIL data.
