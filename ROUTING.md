# Routing & Navigation SIM-BPT

Dokumen Tahap 5. Frontend tetap memakai **Inertia React + Laravel + Wayfinder**.
Tidak ada React Router baru, tidak ada perubahan database/business logic, dan tidak ada
perubahan render-name controller.

## 1. Source of truth

| Lapisan | Source of truth | Catatan |
|---|---|---|
| URL, method, name, middleware | `routes/web.php`, `routes/settings.php`, Fortify | Laravel tetap berkuasa penuh |
| Helper URL TypeScript | `resources/js/routes/**` (generated Wayfinder) | Jangan diedit manual |
| Resolver halaman React | `@inertiajs/vite` + `resources/views/app.blade.php:36` | `import.meta.glob` + dynamic `import()` |
| Layout | `resources/js/app.tsx` | `PublicLayout`, `AuthLayout`, `AppLayout` |
| Menu & breadcrumb | `resources/js/config/navigation.ts` | Satu sumber sidebar, public nav, breadcrumb |
| Metadata route (frontend) | `resources/js/config/route-map.ts` | Jembatan route name/pattern → navigasi & breadcrumb |

`route-map.ts` **bukan** pengganti routing Laravel. File ini hanya berisi pola URL,
grup, layout, hak akses, dan label breadcrumb. Rute baru tetap dibuat lebih dulu di
`routes/*.php`.

## 2. Grup route

`route-map.ts` membagi metadata menjadi:

```ts
publicRoutes   // /, /blog (cadangan), /galeri (cadangan)
authRoutes     // /login, /forgot-password, /reset-password/:token, dll.
adminRoutes    // /dashboard, /dashboard/brigade, /settings/*, /ai-assistant, /log-aktivitas
moduleRoutes   // Brigade, Laboratory, ISO, OPT, Master Data, User Management
```

Helper yang tersedia:

```ts
import {
    routeGroups,
    routeMap,
    publicRoutes,
    authRoutes,
    adminRoutes,
    moduleRoutes,
    getRouteByName,
    getRoutesByGroup,
    matchRouteByPath,
    matchesPathPattern,
    routePath,
    resolveBreadcrumbLabel,
} from '@/config/route-map';

// Empat helper pencocokan juga di-re-export oleh config/navigation.ts
// untuk komponen yang sudah mengimpor menu dari sana.
```

Contoh:

```ts
routePath('iso.audits.show', { isoInternalAudit: 42 });
// '/iso-17025/audit-internal/42'

matchRouteByPath('/permohonan/17');
// { route: <brigade.requests.show>, params: { id: '17' } }
```

Parameter dinamis memakai format `:nama`, misalnya `:id`, `:slug`,
`:isoInternalAudit`. Blog/Gallery sengaja berstatus `enabled: false` karena belum
tersedia sebagai route/page.

## 3. Konvensi URL & kompatibilitas

URL aktif saat ini masih root-level (`/dashboard`, `/layanan-brigade`,
`/iso-17025/...`, `/rekapitulasi-opt`, dll.). **Belum** ada prefix `/admin/*`.

Rencana `/admin/*` tercatat sebagai konvensi untuk route baru, tetapi **tidak** dijadikan
alias massal pada Tahap 5 karena:

- 304 route aplikasi aktif (298 non-vendor + 6 `Route::inertia`); 0 route `/admin/*`.
- Controller dan test memakai route name lama.
- Banyak halaman React memanggil URL lama lewat `router.get('/stok')`, dll.
- Alias global berisiko redirect loop, CSRF, dan breadcrumb `page.url`.

Strategi kompatibilitas yang dipertahankan:

- Semua shim di `resources/js/pages/**` tetap ada (104 file).
- Render-name lama seperti `bridage/*`, `master/*`, `iso-17025/*`, `SeranganOPT/Index` tetap berfungsi.
- Layout deprecated (`app-header-layout`, `auth-card-layout`, `auth-split-layout`)
  tetap berupa re-export.
- Rute lama tidak dihapus; tidak ada perubahan `routes/*.php` pada tahap ini.

## 4. Integrasi layout

Resolver di `resources/js/app.tsx` tetap:

| Halaman | Layout |
|---|---|
| `welcome` | `PublicLayout` |
| `auth/*` | `AuthLayout` |
| `settings/*` | `[AppLayout, SettingsLayout]` |
| lainnya | `AppLayout` |

`AppLayout` sekarang menggabungkan breadcrumb otomatis dengan breadcrumb eksplisit:

```tsx
Page.layout = ({ children }) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Profil Saya', href: '/settings/profile' },
        ]}
    >
        {children}
    </AppLayout>
);
```

Hasilnya: `Dasbor > Settings > Profil Saya`, bukan hanya `Profil Saya`.

## 5. Sidebar & menu

Satu sumber menu: `resources/js/config/navigation.ts`.

- 8 grup: Dashboard, Brigade, Laboratory, ISO Management, OPT Reporting,
  Master Data, User Management, Settings.
- `isNavLinkActive()` kini juga menerima `matchPaths` berpola, sehingga halaman detail
  seperti `/iso-17025/audit-internal/42`, `.../surat-tugas`, dan `.../audit-plan`
  tetap menandai menu **Audit Internal** aktif dan membuka grup induknya.
- Filter `adminOnly` dan `accessModule` tetap mengikuti shared props Laravel
  (`auth.user`, `auth.modules`).
- State buka/tutup grup tetap tersimpan di `localStorage` dengan inisialisasi render
  pertama yang deterministik, sehingga tidak ada hydration mismatch.
- Ikon memakai `lucide-react` melalui field `icon`.

Menu publik juga berasal dari file yang sama:

- `publicSectionLinks` → header & footer public.
- `publicModuleLinks` → dropdown “Modul Sistem”.
- `getVisiblePublicModuleLinks(user, modules)` → menyembunyikan modul yang tidak
  diakses user (User Management hanya untuk admin).
- `publicFooterLinks` → ringkasan modul di footer.

Menu Settings juga memakai `settingsLinks` dari config, bukan array lokal di
`layouts/settings/layout.tsx`.

## 6. Breadcrumb dinamis

Alur:

1. `AppLayout` membaca `page.url` dan membuang query string.
2. `getNavigationTrail()` mencocokkan path dengan menu yang terlihat.
3. `matchRouteByPath()` mencari definisi rute paling spesifik, termasuk `:parameter`.
4. `resolveBreadcrumbLabel()` mengambil label dari props Inertia bila tersedia.

Contoh definisi:

```ts
{
    name: 'iso.audits.show',
    pattern: '/iso-17025/audit-internal/:isoInternalAudit',
    label: 'Detail Audit Internal',
    navGroup: 'ISO Management',
    crumbProps: ['audit', 'internalAudit', 'record'],
}
```

Jika props `audit.audit_code = 'IA-2026-0001'`, breadcrumb akhir menjadi
`Dasbor > ISO Management > IA-2026-0001`. Kunci label yang dikenali antara lain
`title`, `number`, `audit_code`, `request_number`, `report_number`, `letter_number`,
`name`, `label`, `code`, `nomor`, dan `kode`.

Untuk menambah label khusus pada satu halaman, kirim `breadcrumbs` eksplisit;
prefix otomatis tetap dipertahankan oleh `mergeBreadcrumbs()` di `config/navigation.ts`
dan dipanggil oleh `app-layout.tsx`.

## 7. Access control

Proteksi tetap berada di backend Laravel:

- `auth`, `verified`
- `role:admin` (`EnsureRole`, dengan fallback modul yang sudah ada)
- `module:brigade`, `module:iso`, `module:reporting`, `module:master_data`
  (`EnsureModuleAccess`)
- `iso.position` / `iso.position:<jabatan>` (`EnsureIsoPersonnelPosition`)
- `RequirePassword`, `throttle`, serta `abort_unless(...)` di controller

Frontend hanya menyaring tampilan menu. Menyembunyikan menu **tidak** dianggap
sebagai pengamanan. Metadata `access` di `route-map.ts` dipakai untuk dokumentasi
dan filter tampilan publik.

## 8. Halaman error

Override Blade tokenized tersedia di:

```text
resources/views/errors/layout.blade.php
resources/views/errors/401.blade.php
resources/views/errors/403.blade.php
resources/views/errors/404.blade.php
resources/views/errors/419.blade.php
resources/views/errors/500.blade.php
```

Laravel otomatis memakai view ini. Tidak ada `Route::fallback()` baru karena
default Laravel sudah mengembalikan 404 untuk route tidak dikenal. Handler 419 di
`bootstrap/app.php` sengaja tidak diubah.

## 9. Lazy loading

Tidak ditambahkan `React.lazy`/`Suspense`. `@inertiajs/vite` sudah melakukan
code-split per halaman lewat `import.meta.glob` + dynamic `import()`. Menambahkan
`React.lazy` berisiko menghilangkan static property `Component.layout` yang dipakai
Inertia untuk layout dan breadcrumb.

Navigasi antarhalaman tetap memakai `<Link>` Inertia, sehingga tidak reload penuh.
Direct URL access dan refresh browser tetap bekerja karena Laravel merender root
Blade dan Vite memuat entry page yang sesuai.

## 10. Cara menambah halaman baru

1. Tambah route di `routes/web.php` atau `routes/settings.php` dengan `->name(...)`.
2. Pastikan middleware akses ditaruh di grup yang benar (backend).
3. Buat halaman React di modul yang sesuai, mis.
   `resources/js/pages/Brigade/Contoh/Index.tsx`.
4. Bila controller/test masih memakai nama lama, buat shim 1 baris; jangan hapus shim lama.
5. Tambah/perbarui entri di `config/route-map.ts` bila halaman perlu breadcrumb dinamis.
6. Tambah item di `config/navigation.ts` bila halaman perlu muncul di sidebar/menu publik.
7. Jalankan:

```bash
npm run types:check
npm run build
php artisan test --compact
php artisan route:list --except-vendor
```

## 11. Ringkasan file Tahap 5

**Dibuat**

- `resources/js/config/route-map.ts`
- `resources/views/errors/layout.blade.php`
- `resources/views/errors/401.blade.php`
- `resources/views/errors/403.blade.php`
- `resources/views/errors/404.blade.php`
- `resources/views/errors/419.blade.php`
- `resources/views/errors/500.blade.php`
- `ROUTING.md`

**Diubah**

- `resources/js/config/navigation.ts`
- `resources/js/layouts/app-layout.tsx`
- `resources/js/layouts/public/public-header.tsx`
- `resources/js/layouts/public/public-footer.tsx`
- `resources/js/layouts/settings/layout.tsx`

**Dipertahankan**

- `routes/*.php`, `bootstrap/app.php`, controller & middleware
- `resources/js/app.tsx`, `vite.config.ts`, `resources/views/app.blade.php`
- `resources/js/routes/**` (generated Wayfinder)
- seluruh shim `resources/js/pages/**`
- layout deprecated yang masih jadi re-export
