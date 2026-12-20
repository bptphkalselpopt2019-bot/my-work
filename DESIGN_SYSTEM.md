# Design System SIM-BPT

Dokumen ringkas untuk menjaga konsistensi visual dan interaksi frontend React (Laravel/Inertia).
Prinsip utama: **perbaiki dan satukan yang sudah ada**, bukan redesign total. Backend, database, API,
dan business logic tidak berubah.

## 1. Sumber kebenaran

| Lapisan | Path | Catatan |
|---|---|---|
| Token tema | `resources/css/app.css` | `@theme`, `:root`, `.dark` |
| Permukaan import | `resources/js/components/shared/index.ts` | Gunakan ini di halaman/modul |
| Primitif | `resources/js/components/ui/**` | shadcn/Radix, token-based |
| Komponen aplikasi | `resources/js/components/sim/**`, `components/**` | Kanonik lama yang masih dipakai |
| Layout | `resources/js/layouts/**` | Admin, Public, Auth |
| Navigasi/breadcrumb | `resources/js/config/navigation.ts` | Satu sumber menu & breadcrumb otomatis |

Aturan import:

```tsx
// Disarankan
import {
    Button,
    PageHeader,
    SectionCard,
    DataTable,
    StatusBadge,
    EmptyState,
    Loading,
    ErrorState,
    NativeSelect,
    useConfirm,
} from '@/components/shared';

// Primitif boleh bila memang dibutuhkan (mis. komposisi Dialog/Dropdown)
import { Dialog, DialogContent } from '@/components/shared';
```

Jangan menambah duplikat komponen. Path lama (`@/components/sim/*`, `@/components/ui/*`) tetap
berfungsi untuk kompatibilitas, tetapi halaman baru sebaiknya mengimpor dari `@/components/shared`.

## 2. Design tokens

### Warna

Token didefinisikan sekali di `app.css` dan otomatis menyesuaikan mode terang/gelap.

| Token | Kelas Tailwind | Pemakaian |
|---|---|---|
| `--primary` | `bg-primary`, `text-primary`, `ring-primary` | Aksi utama, fokus, brand hijau |
| `--destructive` | `bg-destructive`, `text-destructive` | Aksi berbahaya, error utama |
| `--success` | `text-success`, `bg-success/10`, `border-success/30` | Status berhasil/aktif/selesai |
| `--warning` | `text-warning`, `bg-warning/10`, `border-warning/30` | Menunggu, mendekati batas, peringatan |
| `--info` | `text-info`, `bg-info/10`, `border-info/30` | Informasi, proses, draft |
| `--danger` | `text-danger`, `bg-danger/10`, `border-danger/30` | Ditolak, gagal, kedaluwarsa |
| `--muted` / `--border` | `bg-muted`, `text-muted-foreground`, `border-border` | Netral, placeholder, status “slate” |
| `--chart-1 … --chart-5` | `bg-chart-1`, `text-chart-2`, `var(--chart-3)` | Grafik & aksen tambahan |
| `--sidebar-*` | `bg-sidebar`, `text-sidebar-foreground` | Shell admin |

**Hindari** palet hard-coded baru seperti `text-emerald-700`, `bg-rose-50`, `border-sky-200`,
kecuali memang tidak ada token yang mewakili. Gunakan helper `tone(value)` + `toneClasses` dari
`@/lib/format` untuk status, dan prop `tone` pada `StatCard`.

Mapping `StatCard`:

| `tone` | Token |
|---|---|
| `emerald` | success |
| `sky` | info |
| `amber` | warning |
| `rose` | danger |
| `violet` | chart-4 |
| `slate` | muted |

### Typography

| Token | Kelas | Pemakaian |
|---|---|---|
| `--text-display` | `text-display` | Angka/statistik besar, judul hero |
| `--text-title` | `text-title` | Judul halaman (`PageHeader`) |
| `--text-section` | `text-section` | Judul kartu/bagian |
| bawaan | `text-sm`, `text-xs`, `text-[11px]` | Isi tabel, label, metadata |

Font: `Instrument Sans` via `--font-sans`. Hierarki: `text-title` → `text-section` → `text-sm` →
`text-xs`/`text-[11px]` untuk keterangan.

### Spacing, radius, shadow, ikon

- Padding halaman: `p-4 md:p-6` (setara token `--spacing-page-x` → `1rem`).
- Jarak antar bagian: `space-y-6` (setara `--spacing-section` → `1.5rem`).
- Jarak dalam kartu: `gap-3`/`gap-4`; label form: `space-y-1.5`.
- Radius: `rounded-md` untuk input/button, `rounded-lg` untuk kartu, `rounded-xl` untuk `StatCard`.
- Shadow: `shadow-card`, `shadow-card-hover` (StatCard); `shadow-xs` untuk input.
- Ukuran ikon: `size-3.5` (inline kecil), `size-4` (default button/tabel), `size-5` (header/kartu),
  `size-6` (hero). Gunakan `size-*` konsisten, jangan campur `w-4 h-4` dan `size-4` di satu area.

### Breakpoint responsive

| Prefix | Lebar | Pola umum |
|---|---|---|
| default | < 640px | Satu kolom, tabel di dalam `overflow-x-auto`, menu hamburger |
| `sm:` | ≥ 640px | Kartu dua kolom, toolbar mulai sejajar |
| `md:` | ≥ 768px | Padding `md:p-6`, filter 2–3 kolom |
| `lg:` | ≥ 1024px | Sidebar penuh, grid 3–4 kolom |
| `xl:` | ≥ 1280px | Konten dibatasi `max-w-7xl` |

## 3. Komponen kanonik & alias

| Konsep | Kanonik | Alias / catatan |
|---|---|---|
| Button | `Button`, `buttonVariants` | Prop `variant`, `size`, `asChild` |
| Input/Textarea | `Input`, `NativeTextarea`, `inputClass`, `textareaClass` | `inputClass` kini memakai `ring-ring` + `aria-invalid:ring-danger` |
| Select | `NativeSelect` | `Select` = alias; `ui/select` tidak masuk barrel |
| Field | `Field` | `FormField` = alias. Label otomatis terhubung ke input, `aria-describedby`/`aria-invalid` otomatis |
| Checkbox/Radio/Switch | `Checkbox`, `RadioGroup`, `Switch` | Dari primitif Radix di barrel |
| Badge/status | `Badge`, `StatusBadge`, `badgeVariants` | `StatusIndicator` = alias; warna dari `toneClasses` |
| Card | `SectionCard`, `StatCard` | `Card` primitif tersedia untuk komposisi khusus |
| Table | `DataTable` | Sudah `overflow-x-auto`; hindari `<table>` mentah |
| Pagination | `Pagination` | Terima `Paginator` dari Inertia |
| Empty | `EmptyState` | Digunakan saat tidak ada baris/data |
| Loading | `Loading` | `role="status"` + `aria-live`; `Spinner` hanya untuk inline |
| Error validasi | `AlertError` | Daftar error form |
| Error section/halaman | `ErrorState` | Judul + pesan + tombol `Coba lagi` opsional |
| Modal | `Modal` | `Dialog*` primitif tetap tersedia untuk kasus lanjutan |
| Konfirmasi | `useConfirm()` | Kembalikan `{ confirm, dialog }`; render `{dialog}` |
| Dropdown/Tooltip | `DropdownMenu*`, `Tooltip*` | Dari primitif; keyboard didukung Radix |
| Toast | `toast` | Re-export dari `sonner`; jangan buat sistem toast baru |
| Alert | `Alert`, `AlertTitle`, `AlertDescription` | `variant="destructive"` untuk error |

State interaktif standar: `hover`, `focus-visible:ring-ring/50`, `active`, `disabled:opacity-60`,
dan `loading` via `Loading`/`Spinner`. Button dengan ikon saja wajib punya `aria-label`.

## 4. Pola halaman

Gunakan urutan ini agar seluruh modul terasa sama:

```tsx
<Head title="Judul Halaman" />

<div className="space-y-6 p-4 md:p-6">
    <PageHeader
        title="Judul Halaman"
        description="Penjelasan singkat."
        breadcrumbs={[{ title: 'Modul', url: '/modul' }]} // opsional; auto dari config
        actions={<Button ...>Tambah</Button>}
    />

    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Total" value={num(total)} icon={Icon} tone="emerald" />
    </div>

    <SectionCard title="Daftar Data" subtitle="Filter dan tabel data.">
        <SearchFilter search={search} onSearch={setSearch} /* ... */ />

        <DataTable
            columns={columns}
            rows={rows}
            rowKey={(row) => row.id}
            empty={<EmptyState title="Belum ada data." />}
        />

        <Pagination links={records.links} />
    </SectionCard>

    {dialog}
</div>
```

Bagian lain:

- **Form section**: `SectionCard` + `Field` + `Input`/`NativeSelect`/`NativeTextarea`; error ringkas
  memakai `AlertError`.
- **Detail information**: `InfoRow` dari `@/components/domain`, `SummaryRow` untuk ringkasan kecil.
- **Dashboard widget**: `StatCard`, `BarChart`/`LineChart`/`DonutChart`, `RankingList`.
- **Breadcrumb**: otomatis dari `config/navigation.ts` bila halaman tidak mengirim `breadcrumbs`.
- **Page action**: kumpulkan tombol di `PageHeader.actions`; jangan menyebar tombol aksi ke dalam tabel.

Contoh penerapan-existing:

- Brigade: `pages/Brigade/Procurements/Index.tsx`
- Master Data: `pages/MasterData/Pesticides/Index.tsx`
- User Management: `pages/UserManagement/Users/Index.tsx`
- ISO: `pages/IsoManagement/Dashboard/Index.tsx`
- OPT: `pages/OptReporting/OptReportRecap/Index.tsx`

> Catatan: halaman Blog dan Gallery **tidak tersedia** sebagai route/page. Label “Galeri dokumentasi”
> di form OPT hanya preview lampiran, bukan modul tersendiri.

## 5. Aksesibilitas

Checklist yang berlaku untuk komponen bersama:

- [x] `Field` menghasilkan `id` unik, menghubungkan `<label>`, `hint`, dan `error`.
- [x] Input error mendapat `aria-invalid` + `aria-describedby` otomatis via `Field`.
- [x] Toggle kata sandi bisa dijangkau keyboard dan memakai label Bahasa Indonesia.
- [x] Tombol menu mobile memiliki `aria-label`.
- [x] `Loading` memakai `role="status"`/`aria-live`; `Alert` memakai `role="alert"`.
- [x] `FileUpload` memakai `sr-only` dan tombol hapus ber-`aria-label`.
- [ ] Audit kontras dark mode dilakukan berkala saat menambah warna baru.
- [ ] Pastikan warna status tidak menjadi satu-satunya penanda; sertakan teks/status label.

Panduan:

- Setiap input wajib punya label (`Field` atau `<Label htmlFor>`).
- Tombol ikon saja wajib `aria-label`.
- Jangan hapus `focus-visible` ring; gunakan token `ring-ring`.
- Modal/Dropdown dari Radix sudah menangani fokus dan Escape; jangan membangun pengganti manual.
- Urutan tab mengikuti urutan DOM; hindari `tabIndex={-1}` pada kontrol yang perlu dijangkau.

## 6. Kompatibilitas

- Shim (`pages/dashboard.tsx`, `bridage/**`, `master/**`, `iso-17025/**`, `.layout` Auth/Settings)
  sengaja dipertahankan karena controller/test masih merender nama lama.
- Layout tidak aktif (`app-header-layout`, `auth-card-layout`, `auth-split-layout`) adalah re-export
  deprecated ke layout kanonik.
- Fase 4 tidak mengubah database, backend, API, routing, atau business logic.

## 7. Verifikasi

```bash
npm run types:check
npm run build
php artisan test --compact
```

Terakhir dicek: 202 tests, 200 passed, 2 skipped, 2130 assertions; build dan type-check lolos;
console preview bersih di `/`, `/dashboard`, dan `/login` (desktop + 375px).
