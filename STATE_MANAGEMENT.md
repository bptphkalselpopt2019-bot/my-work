# State Management & Hooks SIM-BPT

Dokumen Tahap 6. Frontend tetap memakai **React 19 + Inertia React + Laravel**.
Tidak ada context global baru, tidak ada library state/server-state baru, dan tidak ada
perubahan backend, database, API, atau business logic.

## 1. Hasil audit (snapshot 2026-11-24)

Audit dilakukan terhadap 545 file sumber di `resources/js`.

| Pola                           | Temuan                                                 |
| ------------------------------ | ------------------------------------------------------ |
| `useState`                     | 240 call site di 82 file                               |
| `useEffect`                    | 29 call site di 23 file                                |
| `useMemo`                      | 29 call site di 13 file                                |
| `useCallback`                  | 47 call site di 19 file                                |
| `useRef`                       | 28 call site di 24 file                                |
| `useContext`                   | 4 call site (semua internal komponen)                  |
| `useReducer`                   | 0                                                      |
| `useForm` Inertia              | 64 call site di 37 file                                |
| `useConfirm`                   | 19 file (sudah terpusat)                               |
| `router.get` untuk filter      | 43 file, 63 opsi `preserveState: true, replace: true`  |
| `per_page` state lokal         | 2 file (+1 filter object)                              |
| Sorting UI lokal               | 1 file (`OptReporting/OptAreaRecap/Index.tsx`)         |
| Seleksi baris massal           | 0 (yang ada hanya target dialog tunggal)               |
| `SearchFilter` dengan debounce | 0 dari 13 pemakai (`debounceMs` default 0)             |
| `localStorage`                 | 2 file (tema + sidebar group)                          |
| Library form/state/query       | Tidak ada RHF/Zod/Yup/Redux/Zustand/TanStack Query/SWR |

Kesimpulan audit: duplikasi nyata ada pada **filter + apply/reset**, **search + debounce**,
**`perPage`**, **lifecycle dialog**, dan **loading/error lokal**. Tidak ada kebutuhan yang
membenarkan toko global atau query client baru.

## 2. Strategi organisasi state

| Kategori   | Contoh                                       | Tempat                                                | Aturan                                                          |
| ---------- | -------------------------------------------- | ----------------------------------------------------- | --------------------------------------------------------------- |
| **Local**  | input search, flag dialog, hover, sort kolom | `useState` / hook di `hooks/`                         | Dipakai satu komponen; jangan diangkat ke global                |
| **Shared** | auth user, notifications, flash, theme       | Shared props Inertia + `hooks/` + `components/shared` | Dibaca lewat hook, bukan disalin ke state lokal                 |
| **Server** | tabel, master data, dokumen, laporan         | Props dari controller Laravel + `router.get/post`     | Laravel sumber kebenaran; frontend hanya kirim query dan render |
| **Form**   | nilai input, error, dirty, submitting        | `useForm` Inertia                                     | Jangan buat state form paralel kecuali kebutuhan khusus         |

Prinsip:

1. **Server state tetap di Inertia props.** Tidak ada query client, polling, atau optimistic
   update lintas halaman. Satu-satunya cache tambahan adalah `Map` ringan di
   `resources/js/api/cache.ts`, dipakai `useApiQuery` hanya untuk endpoint JSON internal bila
   fetcher diberikan; halaman produksi tetap memakai props Inertia sebagai sumber utama.
2. **Jangan menaruh seluruh data aplikasi dalam satu store global.** Itu menggandakan props
   Laravel dan berisiko stale.
3. **Hook hanya dibuat bila dipakai minimal dua konteks atau menyimpan logika nontrivial**
   (debounce, cleanup listener, clamp halaman). Hook satu baris tanpa manfaat reuse tidak dibuat.
4. **Path lama kompatibel.** Hook baru bisa diimpor langsung dari `@/hooks/*` atau lewat barrel
   `@/hooks`. Barrel tidak menghapus file lama.

## 3. Server state & rekomendasi library

| Kebutuhan      | Kondisi saat ini                                                                                                      | Keputusan                                             |
| -------------- | --------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------- |
| Loading        | `processing` dari `useForm`, state lokal di beberapa halaman                                                          | `useLoading` untuk operasi fetch mandiri              |
| Success/error  | Flash Inertia → Sonner; error `useForm` sudah ada                                                                     | Dipertahankan; `useLoading.error` untuk fetch mandiri |
| Refetch        | `router.get/post/patch` + `router.reload`                                                                             | Dipertahankan                                         |
| Cache/stale    | Props Inertia sumber utama; cache `Map` ringan di `api/cache.ts` untuk `useApiQuery` (belum dipakai halaman produksi) | Dipertahankan; bukan query client                     |
| Invalidasi     | Flash + redirect Inertia sudah menyegarkan props                                                                      | Dipertahankan                                         |
| Failed request | Error page/flash + `useLoading.error`                                                                                 | Dipertahankan                                         |

**Rekomendasi: jangan menambah TanStack Query/SWR pada Tahap 6.** Aplikasi sudah memakai
Inertia sebagai lapisan server state; menambah query client akan membuat dua sumber kebenaran
(cache Inertia vs cache query) tanpa kebutuhan nyata. Evaluasi ulang bila muncul polling
real-time, cache lintas rute, atau optimistic update yang kompleks.

## 4. Katalog hooks

Semua hook reusable tersedia dari:

```ts
import {
    useDebounce,
    useToggle,
    useDisclosure,
    useLocalStorage,
    usePrevious,
    useMediaQuery,
    useSearch,
    useFilters,
    useSorting,
    usePagination,
    useSelection,
    useModal,
    useToast,
    toast,
    useLoading,
    useNotification,
    useConfirm,
    useUnsavedChangesGuard,
    useAuth,
    usePermission,
} from '@/hooks';
```

`toast` adalah re-export langsung dari `sonner`. `useConfirm` tetap tinggal di
`components/shared/feedback/use-confirm.tsx` dan hanya di-re-export barrel; API dan 19
pemakaian lama tidak berubah.

### 4.1 Common

| Hook                              | Kegunaan                | Catatan API                                                                        |
| --------------------------------- | ----------------------- | ---------------------------------------------------------------------------------- |
| `useDebounce(value, delay = 300)` | Menunda pembaruan nilai | `delay <= 0` langsung return `value`; timer dibersihkan saat unmount               |
| `useToggle(initial)`              | Flag boolean            | `[value, toggle, setValue]`                                                        |
| `useDisclosure(initialOpen)`      | Buka/tutup panel        | `{ isOpen, open, close, toggle, setIsOpen }`, callback stabil                      |
| `useLocalStorage(key, initial)`   | State persisten         | `[value, setValue, remove]`; sinkron event `storage` tab lain; aman tanpa `window` |
| `usePrevious(value)`              | Nilai render sebelumnya | `undefined` pada render pertama                                                    |
| `useMediaQuery(query)`            | Media query reaktif     | `useSyncExternalStore`, listener per query dibersihkan otomatis                    |

`useIsMobile()` di `hooks/use-mobile.tsx` sekarang hanya pembungkus `useMediaQuery` dengan
breakpoint 768; tidak ada implementasi `matchMedia` kedua.

### 4.2 Data / tabel

| Hook                                                       | Kegunaan                      | Catatan API                                                                                                                       |
| ---------------------------------------------------------- | ----------------------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| `useSearch({ initialValue, debounceMs, onChange })`        | Input search + nilai debounce | `query`, `setQuery`, `clear`, `debouncedQuery`, `isDebouncing`; `clear` langsung memanggil `onChange('')`                         |
| `useFilters(initial)`                                      | Objek filter + reset          | `setFilter(key, value)`, `setAll`, `reset`, `activeCount`; `''`, `'all'`, `'semua'`, `null`, `undefined`, `false` dihitung kosong |
| `useSorting({ column, direction })`                        | Sort kolom tabel              | `sortBy`, `direction`, `setSort`, `toggle`, `reset`; klik kolom sama membalik arah                                                |
| `usePagination({ initialPage, initialPerPage, lastPage })` | Halaman + per page            | `setPerPage` mereset ke halaman 1; halaman di-clamp oleh `lastPage`; `reset()` memulihkan nilai awal                              |
| `useSelection({ initialSelected, availableKeys })`         | Seleksi baris                 | Berbasis `Set<TKey>`; kunci yang tidak ada di `availableKeys` dibuang otomatis                                                    |

Contoh filter server (tetap pakai `router.get`):

```tsx
const { filters, setFilter } = useFilters({
    search: serverFilters.search,
    status: serverFilters.status,
});

const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    router.get(
        '/iso-17025/sampel',
        {
            search: filters.search || undefined,
            status: filters.status || undefined,
        },
        { preserveState: true, replace: true },
    );
};
```

Contoh search client-side:

```tsx
const { query, setQuery, clear, debouncedQuery } = useSearch({
    debounceMs: 250,
});
const rows = useMemo(
    () => documents.filter((item) => item.title.includes(debouncedQuery)),
    [documents, debouncedQuery],
);
```

### 4.3 UI / feedback

| Hook                    | Kegunaan                | Catatan API                                                                                                         |
| ----------------------- | ----------------------- | ------------------------------------------------------------------------------------------------------------------- |
| `useModal(initialOpen)` | Dialog/sheet            | `{ ...useDisclosure, modalProps }`; `modalProps` bisa disebar ke `Dialog`; auto-close saat Inertia `before`         |
| `useToast()`            | Akses toast             | Re-export `toast` dari `sonner`; tidak ada sistem toast baru                                                        |
| `useLoading()`          | Operasi async mandiri   | `{ loading, error, run, reset }`; `run` mengembalikan `undefined` saat gagal dan tidak update state setelah unmount |
| `useNotification()`     | Notifikasi shared props | `{ items, unread, markAllRead, markRead }`; aksi memakai `router.post` dengan `preserveScroll`                      |
| `useConfirm()`          | Konfirmasi async        | `{ confirm, dialog }`; render `{dialog}` dan `await confirm({ title, message })`                                    |

Toast flash server tetap ditangani `useFlashToast` + `<Toaster />` di `app.tsx`. `useToast`
hanya memudahkan import; jangan membuat reducer notifikasi baru.

### 4.4 Form & navigasi

`useForm` Inertia tetap menjadi pengelola form: value, error, `processing`, `progress`, dan
`isDirty`. Tidak ada state form paralel.

```tsx
const form = useForm({ name: '' });
const { allowNext } = useUnsavedChangesGuard(form.isDirty);

const submit = (event: FormEvent) => {
    event.preventDefault();
    allowNext(); // navigasi penyimpanan tidak perlu konfirmasi
    form.post('/master/komoditas');
};
```

`useUnsavedChangesGuard` memasang `router.on('before', ...)` dan `beforeunload`, keduanya
dibersihkan saat unmount. Guard hanya aktif secara efektif saat `isDirty` true.

### 4.5 Auth & permission

```tsx
const { user, modules, isoPosition, isAuthenticated, isAdmin, isPetugas } =
    useAuth();
const { hasRole, hasModule, canVerifyReports, hasIsoPosition } =
    usePermission();
```

- Sumber: shared props `auth.user`, `auth.modules`, `auth.iso_position` dari
  `HandleInertiaRequests`.
- `user` bisa `null` pada halaman publik; hook defensif terhadap hal itu.
- `isAdmin` otomatis lolos `hasModule` dan `canVerifyReports`, mengikuti
  `User::canAccessModule()` / `User::canVerifyReports()`.
- **Ini hanya untuk menyembunyikan UI.** Middleware/Gate Laravel tetap pengambil keputusan.
- **Sesi berakhir (419):** sudah ditangani `bootstrap/app.php:44-61` — flash toast
  `Sesi Anda telah berakhir. Silakan masuk kembali.` + redirect ke login. Toast muncul lewat
  `useFlashToast`; tidak perlu hook baru.
- **Akses ditolak (403):** ditangani middleware/Gate Laravel dan
  `resources/views/errors/403.blade.php`. `usePermission` hanya mencegah UI yang tidak
  relevan tampil, bukan menggantikan respons server.

## 5. Integrasi representatif

| Halaman                                      | Hook yang dipakai          | Alasan                                          |
| -------------------------------------------- | -------------------------- | ----------------------------------------------- |
| `hooks/use-mobile.tsx`                       | `useMediaQuery`            | Menghilangkan duplikasi subscriber `matchMedia` |
| `components/sim/notification-bell.tsx`       | `useNotification`          | Mengganti akses props + `router.post` lokal     |
| `IsoManagement/DocumentManagement/Index.tsx` | `useFilters`, `useSearch`  | Filter/status/search client-side                |
| `Laboratory/Samples/Index.tsx`               | `useFilters`               | 6 field filter server, mengganti 6 `useState`   |
| `OptReporting/OptReportRecap/Index.tsx`      | `useAuth`, `usePagination` | Admin check + `per_page` tanpa state ganda      |
| `OptReporting/OptAreaRecap/Create.tsx`       | `useLoading`               | Pemeriksaan duplikat async dengan cleanup       |
| `IsoManagement/Documents/Index.tsx`          | `useModal`                 | Lifecycle dialog create/edit                    |
| `MasterData/Commodities/Form.tsx`            | `useUnsavedChangesGuard`   | `form.isDirty` + konfirmasi keluar halaman      |

Tidak ada halaman baru dibuat. Data Anggota Brigade dan Gallery tidak memiliki route/page
aktif, sehingga tidak dijadikan target integrasi.

## 6. Testing

Infrastruktur:

- `jsdom@26.1.0` sebagai devDependency (jsdom 31 tidak kompatibel dengan Node 24.13.0).
- Blok `test` di `vite.config.ts`: `environment: 'jsdom'`, `setupFiles` +
  `resources/js/test/setup.ts`, `clearMocks: true`.
- `resources/js/test/render-hook.tsx`: renderer minimal berbasis `createRoot` + `act`,
  mendukung opsi `strict` untuk menguji siklus StrictMode.

Cakupan 23 test:

| File                 | Cakupan                                                                                                            |
| -------------------- | ------------------------------------------------------------------------------------------------------------------ |
| `common.test.tsx`    | debounce (termasuk delay 0), toggle/disclosure, localStorage + event tab, previous, media query + cleanup listener |
| `data.test.tsx`      | search debounce + clear, filter/reset/activeCount, sorting toggle, pagination clamp/reset, selection               |
| `ui.test.tsx`        | loading/error/reset, after-unmount safety, StrictMode, modal auto-close, notification actions, toast export        |
| `form-auth.test.tsx` | auth admin/petugas/publik, permission, unsaved guard (dirty, bypass submit, beforeunload, cleanup)                 |

Perintah: `vp test run`.

## 7. File

### Dibuat

```
STATE_MANAGEMENT.md
vite.config.ts (blok test)
resources/js/test/setup.ts
resources/js/test/render-hook.tsx
resources/js/hooks/index.ts
resources/js/hooks/use-debounce.ts
resources/js/hooks/use-toggle.ts
resources/js/hooks/use-disclosure.ts
resources/js/hooks/use-local-storage.ts
resources/js/hooks/use-previous.ts
resources/js/hooks/use-media-query.ts
resources/js/hooks/use-search.ts
resources/js/hooks/use-filters.ts
resources/js/hooks/use-sorting.ts
resources/js/hooks/use-pagination.ts
resources/js/hooks/use-selection.ts
resources/js/hooks/use-modal.ts
resources/js/hooks/use-toast.ts
resources/js/hooks/use-loading.ts
resources/js/hooks/use-notification.ts
resources/js/hooks/use-auth.ts
resources/js/hooks/use-permission.ts
resources/js/hooks/use-unsaved-changes-guard.ts
resources/js/hooks/common.test.tsx
resources/js/hooks/data.test.tsx
resources/js/hooks/ui.test.tsx
resources/js/hooks/form-auth.test.tsx
```

### Diubah

```
package.json, pnpm-lock.yaml            # jsdom@26.1.0 (test-only)
resources/js/hooks/use-mobile.tsx        # delegasi ke useMediaQuery
resources/js/hooks/use-loading.ts        # mounted.current di-reset saat setup effect
resources/js/hooks/use-pagination.ts     # reset() memulihkan page + perPage
resources/js/hooks/use-sorting.ts        # column boleh null
resources/js/components/sim/notification-bell.tsx
resources/js/pages/IsoManagement/DocumentManagement/Index.tsx
resources/js/pages/IsoManagement/Documents/Index.tsx
resources/js/pages/Laboratory/Samples/Index.tsx
resources/js/pages/OptReporting/OptAreaRecap/Create.tsx
resources/js/pages/OptReporting/OptReportRecap/Index.tsx
resources/js/pages/MasterData/Commodities/Form.tsx
```

### Dipertahankan

- `components/shared/feedback/use-confirm.tsx`, `components/shared/feedback/toast.ts`,
  `hooks/use-flash-toast.ts`, dan `components/ui/sonner.tsx` (API lama tidak berubah).
- `Inertia useForm` sebagai pengelola form; `isDirty` tidak diduplikasi.
- `NativeSelect`/`Select` sebagai select kanonik; `ui/select` tidak masuk barrel.
- `route-map.ts`, shim huruf kecil, dan seluruh halaman Tahap 1–5.
- Pemakaian `window.confirm` lama (termasuk `lib/confirm.ts` dan beberapa halaman) yang tidak
  dimigrasikan massal; `useConfirm` sudah tersedia bila diperlukan.
- Backend Laravel, database, definisi route, dan business logic.

## 8. Verifikasi & catatan

- `vp test run`: 4 file, 23 test lolos.
- `npm run types:check`: lolos.
- `vp check` pada 41 file yang disentuh: format, lint, dan tipe lolos tanpa warning.
- `npm run build`: lolos (2584 modules, warning opsional `fontaine` untuk fallback font).
- `php artisan test --compact`: 202 test, 200 lolos, 2 dilewati, 2130 assertion.

Masalah tersisa (sengaja tidak diubah pada Tahap 6):

1. 41 file filter masih memakai pola lama; `useFilters` baru dipakai di 2 halaman representatif.
   Migrasi massal tidak dilakukan untuk menghindari risiko pada halaman yang sudah stabil.
2. `window.confirm` masih ada di beberapa file lama; `useConfirm` sudah tersedia bila ingin
   dimigrasikan.
3. Beberapa `useEffect` lama memiliki dependency array yang tidak lengkap
   (mis. `System/Assistant/Index.tsx`) dan `setTimeout` tanpa cleanup di dua komponen 2FA;
   tidak disentuh karena di luar ruang lingkup hooks baru.
4. `auth.user` dinyatakan non-null di tipe global, tetapi bisa `null` pada halaman publik;
   `useAuth` sudah defensif, perbaikan tipe global menyusul bila aman.
5. Vitest menyarankan `pool: 'vmThreads'` atau `isolate: false` untuk mengurangi waktu
   pembuatan environment jsdom; tidak diterapkan agar isolasi test tetap penuh.
