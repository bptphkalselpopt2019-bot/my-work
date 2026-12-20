# API Reference — Master Data

API Master Data bersifat **additif**: memakai tabel, model, validasi, dan `AuditLogger` yang sudah ada. Tidak ada tabel duplikat, endpoint duplikat, atau RBAC baru. Sumber: `app/Http/Controllers/MasterData/ApiController.php`, `routes/web.php:598-626`, `app/Support/MasterData/MasterResource.php`, dan `resources/js/api/services/masterDataApi.service.ts`.

## 1. Autentikasi dan konvensi

- Berada di grup route admin (`routes/web.php:473`) dan divalidasi ulang di `MasterDataRequest.php:10-13` untuk mutation. Hanya `role:admin` yang dapat mengakses. Petugas dengan `access_modules:['master_data']` tetap 403 pada halaman resource.
- Resource tidak dikenal ditolak 404 dengan `whereIn` pada route dan `abort_unless` di `MasterDataRequest.php:25-30` serta `ResourcePageController.php:15`.
- `UpdateMasterStatusRequest.php:7-22` sengaja melewati normalisasi penuh; endpoint status hanya mengubah `is_active` dan mencatat audit.
- Menggunakan session dan CSRF yang sama dengan aplikasi Inertia (`X-CSRF-TOKEN`, `same-origin`). **Tidak ada** bearer token, Sanctum, base URL eksternal, atau CORS khusus (`API_INTEGRATION.md:170-180`).
- Semua response berformat JSON. `{resource}` harus salah satu dari 9 key di `MasterResource::keys()`; nilai lain ditolak oleh `whereIn` → 404. `{record}` harus angka (`whereNumber`).
- Request mutation mengirim header CSRF; klien memakai `rawJsonRequest` dengan `csrfToken`.

## 2. Endpoint

| Method | Path | Nama route | Fungsi |
|---|---|---|---|
| `GET` | `/master-data/api/{resource}` | `master-data.api.index` | Daftar + filter + pagination server-side |
| `POST` | `/master-data/api/{resource}` | `master-data.api.store` | Buat record |
| `GET` | `/master-data/api/{resource}/{record}` | `master-data.api.show` | Detail + `dependencies` |
| `PUT` | `/master-data/api/{resource}/{record}` | `master-data.api.update` | Perbarui record |
| `PATCH` | `/master-data/api/{resource}/{record}/status` | `master-data.api.status` | Aktif/nonaktif |
| `DELETE` | `/master-data/api/{resource}/{record}` | `master-data.api.destroy` | Hapus bila tidak ada blocker |
| `GET` | `/master-data/api/{resource}/{record}/history` | `master-data.api.history` | Riwayat audit per record |

## 3. `GET index`

Query parameter:

| Parameter | Tipe | Batas | Keterangan |
|---|---|---|---|
| `page` | integer | min 1 | Halaman |
| `per_page` | integer | 5–100, default 15 | Jumlah per halaman |
| `search` | string | — | LIKE pada kolom per resource |
| `status` | `aktif`/`nonaktif` | — | Filter `is_active` |
| `level` | string | — | Hanya `regions` |
| `group_name` | string | — | Hanya `commodities` |
| `type` | string | — | Hanya `opt-targets` |
| `role` | string | — | Hanya `users` |
| `dimension` | string | — | Hanya `measurement-units` |

Response:

```json
{
  "categories": [ ... ],
  "pagination": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 2
  },
  "filters": { "search": null, "status": "aktif" }
}
```

Collection key berganti per resource: `categories`, `ingredients`, `regions`, `users`, `commodities`, `targets`, `pesticides`, `workUnits`, `measurementUnits`. Setiap item menyertakan `*_count` dari `MasterResource::countRelations()`. Urutan default dari `orderColumn()` (`name` untuk active-ingredients/users/commodities/opt-targets; `code` untuk lainnya).

## 4. `POST store` dan `PUT update`

Body mengikuti `fields()` dan `rules()` per resource. Aturan penting:

- `code` di-uppercase oleh `normalize()` sebelum disimpan (bukti test: `' aca '` → `'ACA'`).
- Unik divalidasi dengan `Rule::unique(...)->ignore($ignoreId)`.
- `users`: `password` wajib saat store (min 6), opsional saat update; `role` harus `admin`/`petugas`; `access_modules` wajib minimal satu untuk petugas dan harus termasuk `User::ACCESS_MODULES`.
- `regions`: `level` harus salah satu `Region::LEVELS`; `parent_id` harus ada di `regions`; hierarki divalidasi lintas field.
- `commodities`: `group_name` harus `Commodity::GROUPS`; `name` dan `code` unik.
- `opt-targets`: `type` harus `OptTarget::TYPES`; `commodity_ids` harus exists di `commodities`. **`name` unik hanya di aplikasi**, bukan di DB.
- `pesticides`: `category_id` wajib exists; `inventory_type` dan `registration_status` dari konstanta model; `unit` wajib; `measurement_unit_id` opsional dan harus exists di `measurement_units`; `opt_relations.*.verification_status` wajib dan dari `PestisidaOpt::VERIFICATION_STATUSES`.
- `work-units` dan `measurement-units`: `code` dan `name` unik; `dimension` dari `MeasurementUnit::DIMENSIONS`; hierarki `work_units` divalidasi.

Response store: HTTP 201 dengan item key dan `message`. Response update: HTTP 200 dengan item key dan `message`.

Validasi lintas field ada di `MasterResource::afterValidate()` untuk `regions`, `users`, `pesticides`, dan `work-units`.

## 5. `PATCH status`

Body: `{ "is_active": true|false }`.

- Khusus `users`, menonaktifkan akun sendiri ditolak HTTP 409 dengan pesan "Akun sendiri tidak dapat dinonaktifkan."
- Status dicatat ke `audit_logs` dengan aksi `master_data.<singular>.status_updated`.

## 6. `DELETE destroy`

- `MasterResource::blockers($model, $userId)` memeriksa dependensi. Jika ada, response HTTP 409 dengan `dependencies` dan pesan agar master dinonaktifkan.
- Jika tidak ada blocker, record dihapus dan dicatat ke `audit_logs` dengan aksi `master_data.<singular>.deleted`.
- Ini satu-satunya jalur penghapusan master; tidak ada soft delete.

## 7. `GET show`

Response:

```json
{
  "region": { ... },
  "dependencies": [ ... ]
}
```

`dependencies` adalah hasil `MasterResource::blockers()` dan dipakai UI untuk menampilkan alasan penghapusan ditolak.

## 8. `GET history`

Query parameter: `action` (prefix LIKE), `user_id`, `from`, `to`, `per_page` (5–100), `page`.

Response:

```json
{
  "data": [
    {
      "id": 1,
      "action": "master_data.region.updated",
      "description": "...",
      "actor": "Nama atau Sistem",
      "created_at": "2026-11-25T...Z",
      "old_values": { ... },
      "new_values": { ... }
    }
  ],
  "current_page": 1,
  "last_page": 1,
  "per_page": 15,
  "total": 1,
  "filters": { "action": "...", "user_id": 1 }
}
```

Sumber data adalah `audit_logs` dengan filter `model_type = $model::class` dan `model_id = primary key`. Tidak ada tabel riwayat baru.

## 9. Status code

| Kode | Makna |
|---:|---|
| 200 | show/update/status/delete/history/index berhasil |
| 201 | store berhasil |
| 404 | resource tidak dikenal atau record tidak ditemukan (`findOrFail`) |
| 409 | blocker dependensi pada delete, atau self-deactivation pada users |
| 422 | validasi gagal (`assertJsonValidationErrors` di test) |

## 10. Bukti pengujian

| Test | Cakupan |
|---|---|
| `tests/Feature/MasterDataApiTest.php` | filter/status/search/level, unique code index + rollback, create/update + audit trail, validasi duplikat |
| `tests/Feature/MasterDataHistoryTest.php` | riwayat per record |
| `tests/Feature/MasterDataUnitMastersTest.php` | resource work-units/measurement-units |
| `tests/Feature/MasterDataParityTest.php` | paritas API vs controller legacy |
| `tests/Feature/MasterDataCompatibilityTest.php` | kompatibilitas skema/validasi |
| `tests/Feature/MasterDataActiveReferenceTest.php` | active-only/active-or-current pada konsumen |

Gate E6: PHP 278 test / 276 lolos / 2 skipped / 2920 assertions; JS 44/44; TypeScript lolos.

## 11. Keterbatasan API

- Tidak ada REST token/Sanctum; API hanya untuk aplikasi yang sama (session + CSRF).
- Tidak ada endpoint bulk/upsert selain array relasi pada `pesticides`.
- Tidak ada server-side sorting selain `orderColumn()` tetap.
- `opt_targets.name` tidak unik di DB, sehingga tulisan langsung ke database bisa melewati validasi aplikasi.
- `page`/`per_page` divalidasi, tetapi filter lain tidak dibatasi panjangnya secara eksplisit selain aturan masing-masing resource.
