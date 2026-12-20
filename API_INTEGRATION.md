# API Integration — Tahap 7

Status: **selesai**. Pendekatan yang disetujui: **Inertia-native + JSON internal**. Tidak ada backend baru, Sanctum, CORS, atau library query/client baru yang ditambahkan.

## 1. Hasil audit (ringkas)

| Aspek           | Temuan                                                                                                                                                              |
| --------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Bentuk aplikasi | Monolit Laravel 13 + Inertia React 19 + Vite+ + TypeScript                                                                                                          |
| Route HTTP      | `routes/web.php` (~303 deklarasi) + `routes/settings.php` (10). **`routes/api.php` tidak ada**; `api:` tidak didaftarkan di `bootstrap/app.php:17-22`               |
| Autentikasi     | Guard `web`/`session`, cookie + CSRF, Fortify (reset password, verifikasi, 2FA, passkey). **Sanctum/bearer token tidak ada**                                        |
| Respons         | Dominan `Inertia::render` + flash + redirect. Hanya 4 endpoint JSON nyata                                                                                           |
| Sumber endpoint | Helper Wayfinder di `resources/js/routes/**` (memiliki `.url()`, `.form()`, dan method HTTP)                                                                        |
| Shared props    | `auth.user`, `auth.modules`, `auth.iso_position`, `notifications`, `csrf_token`, `errors`, `sidebarOpen` (`HandleInertiaRequests.php:39-65`)                        |
| State           | Inertia props + hooks Tahap 6; tidak ada TanStack Query/SWR/Redux/Zustand                                                                                           |
| File            | Upload `FormData` + `forceFormData`; validasi backend PDF 10 MB, gambar 2 MB, lampiran kegiatan 10 MB/maks 10 file; download disk `local`/`public` dengan otorisasi |

Konsekuensi: lapisan API yang dibangun adalah **wrapper terpusat** di atas mekanisme yang sudah ada, bukan REST API baru.

## 2. Arsitektur

```
Komponen / Halaman
    └── api/hooks/*            useApiQuery, useApiMutation, useAuthApi, useFileUpload
            └── api/services/* auth, user, brigade, laboratory, iso, opt,
                               documentation, document, reporting, dashboard,
                               master, notification, file
                    └── api/endpoints/*  registry dari helper Wayfinder (bukan string buatan)
                            └── api/client.ts     inertiaRequest | inertiaMutation
                                                  reloadInertiaProps | rawJsonRequest
                                ├── api/config.ts       env: VITE_API_BASE_URL, timeout
                                ├── api/cache.ts        cache JSON ringan + invalidasi
                                ├── api/errors.ts       ApiError + pemetaan status
                                └── api/response.ts     status UI: loading/empty/error/...
```

Prinsip:

- **Semua endpoint berasal dari Wayfinder**. Tidak ada hardcode URL bisnis.
- **Session + CSRF tetap ditangani Inertia/Laravel**. Tidak ada token disimpan di browser.
- **Props Inertia tetap sumber utama server state**. Cache hanya untuk endpoint JSON internal.
- **TanStack Query tidak ditambahkan** karena partial reload Inertia (`router.reload({ only })`) sudah setara untuk kebutuhan ini, sesuai keputusan Tahap 6.
- **Tidak ada mock API**. Endpoint yang belum ada didokumentasikan, bukan dibuat-buat.

## 3. Peta file

### Fondasi

- `resources/js/api/config.ts` — konfigurasi environment dan `resolveApiUrl`.
- `resources/js/api/client.ts` — request/response client; menerima helper Wayfinder langsung.
- `resources/js/api/errors.ts` — `ApiError`, `codeFromStatus`, normalisasi error transport/JSON.
- `resources/js/api/response.ts` — status UI kanonik dan deteksi empty state.
- `resources/js/api/cache.ts` — cache JSON + invalidasi per key/prefix.
- `resources/js/api/types.ts` — kontrak bersama.
- `resources/js/api/index.ts` — barrel publik.

### Endpoints (registry)

`resources/js/api/endpoints/{auth,users,brigade,laboratory,iso,opt,documentation,reporting,dashboard,master,files}.ts`

### Services

`resources/js/api/services/{auth,user,brigade,laboratory,iso,opt,documentation,document,reporting,dashboard,master,notification,file}.service.ts`

### Hooks

- `useApiQuery` — mode props (dari `usePage`) atau mode fetcher (JSON + CSRF + abort + cache).
- `useApiMutation` — loading/error bag, invalidasi cache, partial reload, toast Sonner.
- `useAuthApi` — login/logout/profil/kata sandi; memakai `useAuth()` Tahap 6.
- `useFileUpload` — validasi, multiple file, preview lokal, progress dari Inertia; memakai `useLoading()` Tahap 6.

## 4. Modul terintegrasi

| Modul yang diminta           | Service                                      | Endpoint nyata yang dipakai                                                                                               |
| ---------------------------- | -------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------- |
| Auth & user management       | `authService`, `userService`, `useAuthApi`   | Fortify `login`, `logout`, `profile.*`, `password.*`, `users.*`                                                           |
| Brigade                      | `brigadeService`                             | `brigade.assets.*`, `brigade.reports.*`, `brigade-services.*`, `assistance.*`, `bast.*`                                   |
| Laboratorium                 | `laboratoryService`                          | `iso-17025.samples.*`, `test-requests.*`, `test-parameters.*`, `test-records.*`, `quality-control.*`, `record-archives.*` |
| ISO/IEC 17025:2017           | `isoService`                                 | `documents.*`, `internal-audits.*`, `nonconformities.*`, `equipment.*`, `personnel.*`, `test-catalog.*`                   |
| Pelaporan OPT                | `optService.report`, `optService.dpi`        | `opt-report-recap.*`, `dpi-report-recap.*`                                                                                |
| Serangan & luas serangan OPT | `optService.area`, `optService.serangan`     | `opt-area-recap.*`, `serangan-opt.index`                                                                                  |
| Pengamatan/pemantauan OPT    | `optService.area.recap`, `optService.period` | `opt-area-recap.recap`, `period-reporting.index`                                                                          |
| Dokumentasi/Gallery          | `documentationService` / `galleryService`    | `activity-documentation.*` (Gallery tidak punya route aktif)                                                              |
| Pengelolaan dokumen          | `documentService`                            | `iso-17025.documents.*`, `external-documents.*`, `document-management.index`                                              |
| Pelaporan kegiatan           | `reportingService`, `documentationService`   | `reports.*`, `audit.index`, `assistant.*`, `activity-documentation.*`                                                     |
| Dashboard/statistik          | `dashboardService`                           | `dashboard`, `dashboard.brigade`, `master-database`, `iso-17025.index`                                                    |
| Master data/konfigurasi      | `masterService`                              | `commodities.*`, `pesticides.*`, `active-ingredients.*`, `categories.*`, `opt-targets.*`, `regions.*`, `reference.index`  |
| File handling                | `fileService`, `useFileUpload`               | endpoint foto/dokumen/arsip/BAST/LHU dari `fileEndpoints`                                                                 |
| Notifikasi                   | `notificationService`                        | `notifications.read`, `notifications.readAll`                                                                             |

## 5. Endpoint JSON yang benar-benar ada

| Method | URL                                    | Pemetaan service                                         |
| ------ | -------------------------------------- | -------------------------------------------------------- |
| GET    | `/rekapitulasi-opt/keadaan-sebelumnya` | `optService.report.previousState(params)`                |
| GET    | `/rekapitulasi-dpi/keadaan-sebelumnya` | `optService.dpi.previousState(params)`                   |
| POST   | `/pendataan-opt/cek-duplikat`          | `optService.area.duplicateCheck(payload, { csrfToken })` |
| GET    | `/.well-known/passkey-endpoints`       | `authService.wellKnown.passkeys()`                       |

Endpoint lain memakai Inertia (props/redirect). `rawJsonRequest` hanya dipakai untuk endpoint di atas dan endpoint passkey yang memang mengembalikan JSON.

## 6. Authentication & session

- Login: `authService.login({ email, password, remember })` → `POST /login` via Inertia.
- Logout: `authService.logout()` → `POST /logout`.
- Profil: dibaca dari shared props `auth.user` lewat `useAuth()`; tidak disalin ke localStorage.
- CSRF: `csrf_token` dari shared props disuntikkan otomatis oleh hook ke service JSON.
- Sesi 419: sudah ditangani `bootstrap/app.php:44-61` (flash toast + redirect login untuk Inertia; JSON 419 untuk request non-Inertia). `codeFromStatus(419) → session_expired`.
- Otorisasi tetap Laravel (middleware `role`, `module`, `iso.position`); `useAuth` hanya untuk tampilan.

## 7. File handling

- Validasi mengikuti backend: `FILE_RULES.image` (2 MB), `document` (PDF 10 MB), `activityAttachment` (10 MB, maks 10), `spreadsheet` (10 MB).
- `validateFiles()` mengembalikan `{ valid, errors }`.
- `createUploadFormData()` menambahkan file sebagai `fieldName[]`.
- `uploadFiles()` memakai `forceFormData: true`; progress tersedia lewat `options.onProgress` (Inertia/XHR).
- `downloadFile()` / `previewFile()` memakai URL dari `fileEndpoints`, bukan string buatan.
- Preview lokal: `createLocalPreview()` + `revokeLocalPreview()` (wajib dibersihkan; `useFileUpload` melakukannya otomatis).

## 8. Response & error handling

Status UI: `idle | loading | success | empty | validation | unauthorized | forbidden | not_found | server_error | network_error | error`.

| Kondisi                 | Kode `ApiError`                    | Status UI       |
| ----------------------- | ---------------------------------- | --------------- |
| 422 / error bag Inertia | `validation`                       | `validation`    |
| 401 / 419               | `unauthorized` / `session_expired` | `unauthorized`  |
| 403                     | `forbidden`                        | `forbidden`     |
| 404                     | `not_found`                        | `not_found`     |
| 429                     | `rate_limited`                     | `error`         |
| 5xx                     | `server_error`                     | `server_error`  |
| Fetch gagal / timeout   | `network_error` / `timeout`        | `network_error` |

Loading, success, empty, dan error juga tersedia dari `useApiQuery` (`isLoading`, `isEmpty`, `status`, `error`).

## 9. Search, filter, pagination, refetch, invalidation

- Query hook menerima `params` dan menjadikannya cache key; perubahan `params` memicu fetch ulang.
- Untuk halaman Inertia, gunakan `propsKey` + `reloadOnly`, lalu `refetch()` memanggil `router.reload({ only })`.
- `invalidateApiCache(keyOrPrefix)` membersihkan cache JSON (prefix didukung).
- `useApiMutation({ invalidateKeys, reloadOnly })` menggabungkan keduanya setelah mutation sukses.
- Hook Tahap 6 (`useFilters`, `usePagination`, `useSearch`, `useDebounce`, `useSorting`) tetap dipakai di halaman; hasilnya tinggal diteruskan sebagai `params` ke `useApiQuery`.

Contoh:

```tsx
const { filters } = useFilters({ status: 'all' });
const { page, perPage } = usePagination();
const { data, refetch } = useApiQuery({
    key: 'master.commodities',
    propsKey: 'paginator',
    reloadOnly: ['paginator', 'filters'],
    params: { ...filters, page, per_page: perPage },
});
```

## 10. Environment

Ditambahkan di `.env.example` (tanpa kredensial):

```dotenv
VITE_API_BASE_URL=
VITE_API_TIMEOUT_MS=15000
```

- Kosong → same-origin (default dan dianjurkan untuk aplikasi ini).
- Request Inertia **tidak** memakai base URL ini; hanya `rawJsonRequest` yang memakainya untuk kebutuhan API eksternal di masa depan.
- `APP_URL` tetap `http://sim-bpt.test`.

## 11. Endpoint yang belum tersedia / sengaja tidak dibuat

| Kebutuhan                                         | Status                                                                                      |
| ------------------------------------------------- | ------------------------------------------------------------------------------------------- |
| `routes/api.php` / REST publik                    | Tidak ada; tidak dibuat                                                                     |
| Sanctum / bearer token / `personal_access_tokens` | Tidak ada; tidak dibuat                                                                     |
| `config/cors.php` / stateful domains              | Tidak ada; tidak perlu (satu origin)                                                        |
| Modul Gallery terpisah                            | Tidak ada route/page aktif; hanya facade `galleryService` ke dokumentasi kegiatan           |
| Upload generik `/api/upload`                      | Tidak ada; upload memakai endpoint modul terkait                                            |
| Signed URL untuk file sensitif                    | Tidak ada mekanisme di backend; tidak dibuat                                                |
| Response envelope JSON standar                    | Tidak ada di backend; 4 endpoint JSON memakai bentuk masing-masing, dinormalisasi di client |

Catatan audit tambahan: path ganda `E://WEBApp//...` hanya muncul di artifact log compile view, bukan di source controller.

## 12. Dampak ke Tahap 1–6

- **File baru**: seluruh `resources/js/api/**`, `API_INTEGRATION.md`, 2 file test.
- **File dimodifikasi**: `.env.example` (hanya 3 baris konfigurasi opsional).
- Tidak ada perubahan pada `pages/`, `layouts/`, `routing/`, `components/`, `hooks/`, design system, backend, migration, atau composer.
- Tidak ada dependensi npm/composer baru.
- Tidak ada mock API.

## 13. Verifikasi

| Perintah                                                                                     | Hasil                                                           |
| -------------------------------------------------------------------------------------------- | --------------------------------------------------------------- |
| `npm run types:check`                                                                        | Lolos                                                           |
| `.\node_modules\.bin\vp.cmd test run`                                                        | 6 file / 35 test lolos (23 Tahap 6 + 12 Tahap 7)                |
| `.\node_modules\.bin\vp.cmd fmt --check "resources/js/api/**/*.{ts,tsx}" API_INTEGRATION.md` | Lolos (42 file)                                                 |
| `.\node_modules\.bin\vp.cmd lint resources/js/api`                                           | Lolos, 0 warning                                                |
| `npm run build`                                                                              | Lolos; hanya warning opsional `fontaine` (sudah ada sebelumnya) |
| `php artisan test --compact`                                                                 | 202 test, 200 lolos, 2 skipped, 2130 assertions                 |

Catatan: `vp check` seluruh workspace saat ini melaporkan formatting issues pada 118 file yang sudah ada (termasuk `DESIGN_SYSTEM.md`, `ROUTING.md`, dan banyak page lama). File-file tersebut **tidak diubah** pada Tahap 7; pemeriksaan difokuskan pada file baru melalui `fmt --check` + `lint` + `types:check` di atas.

## 14. Status

**Tahap 7 selesai.** Arsitektur API terpusat tersedia untuk seluruh modul, memakai endpoint nyata Laravel/Wayfinder, terhubung ke hook Tahap 6, dan tidak mengubah perilaku halaman yang sudah ada.
