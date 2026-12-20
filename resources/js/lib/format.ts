export function toNumber(value: unknown): number {
    const parsed =
        typeof value === 'number' ? value : parseFloat(String(value ?? 0));

    return Number.isFinite(parsed) ? parsed : 0;
}

export function num(value: unknown, digits = 2): string {
    return toNumber(value).toLocaleString('id-ID', {
        minimumFractionDigits: digits,
        maximumFractionDigits: digits,
    });
}

export function int(value: unknown): string {
    return toNumber(value).toLocaleString('id-ID', {
        maximumFractionDigits: 0,
    });
}

export function currency(value: unknown): string {
    return `Rp ${int(value)}`;
}

export function date(value?: string | null): string {
    if (!value) {
        return '-';
    }

    const parsed = new Date(value);
    if (Number.isNaN(parsed.getTime())) {
        return '-';
    }

    return parsed.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    });
}

export function dateTime(value?: string | null): string {
    if (!value) {
        return '-';
    }

    const parsed = new Date(value);
    if (Number.isNaN(parsed.getTime())) {
        return '-';
    }

    return `${date(value)} ${parsed.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })}`;
}

export function today(): string {
    return new Date().toISOString().slice(0, 10);
}

export function daysUntilDate(value: string): number {
    const [year, month, day] = value.slice(0, 10).split('-').map(Number);
    const now = new Date();
    const todayStart = new Date(
        now.getFullYear(),
        now.getMonth(),
        now.getDate(),
    );
    const targetDate = new Date(year, month - 1, day);

    return Math.round(
        (targetDate.getTime() - todayStart.getTime()) / 86_400_000,
    );
}

export function batchStatus(
    batch: {
        quantity: string | number;
        expiry_date: string;
    },
    minStock: unknown = 0,
    productStock?: unknown,
): { value: string; label: string } {
    const quantity = toNumber(batch.quantity);
    const minimum = toNumber(minStock);
    const stock =
        productStock === undefined ? quantity : toNumber(productStock);
    const daysUntilExpiry = daysUntilDate(batch.expiry_date);

    if (quantity <= 0) {
        return { value: 'habis', label: 'Habis' };
    }

    if (daysUntilExpiry < 0) {
        return { value: 'kedaluwarsa', label: 'Kedaluwarsa' };
    }

    if (stock <= minimum) {
        return { value: 'menipis', label: 'Menipis' };
    }

    if (daysUntilExpiry <= 90) {
        return { value: 'menipis', label: 'Segera Kedaluwarsa' };
    }

    return { value: 'tersedia', label: 'Tersedia' };
}

const humanizedLabels: Record<string, string> = {
    received: 'Diterima',
    draft: 'Draft',
    cancelled: 'Dibatalkan',
    issued: 'Dikeluarkan',
    in: 'Masuk',
    out: 'Keluar',
    adjustment: 'Penyesuaian',
    reversal: 'Pembatalan',
    active: 'Aktif',
    inactive: 'Nonaktif',
};

export function humanize(value?: string | null): string {
    if (!value) {
        return '-';
    }

    const known = humanizedLabels[value.toLowerCase()];
    if (known) {
        return known;
    }

    return value
        .replace(/[_-]+/g, ' ')
        .replace(/\b\w/g, (character) => character.toUpperCase());
}

export type Tone = 'green' | 'amber' | 'red' | 'slate' | 'blue' | 'emerald';

const statusTones: Record<string, Tone> = {
    aman: 'green',
    aktif: 'green',
    disetujui: 'green',
    selesai: 'green',
    terverifikasi: 'green',
    diterima: 'green',
    received: 'green',
    terpenuhi: 'green',
    tersedia: 'green',
    menipis: 'amber',
    menunggu: 'amber',
    menunggu_upload: 'amber',
    menunggu_verifikasi: 'amber',
    perlu_perbaikan: 'amber',
    dalam_verifikasi: 'amber',
    dalam_proses: 'amber',
    terpenuhi_sebagian: 'amber',
    sedang: 'amber',
    diajukan: 'blue',
    diproses: 'blue',
    issued: 'blue',
    draft: 'slate',
    nonaktif: 'slate',
    dibatalkan: 'slate',
    ditolak: 'red',
    habis: 'red',
    kedaluwarsa: 'red',
    expired: 'red',
    tinggi: 'red',
    rendah: 'slate',
};

export function tone(value?: string | null): Tone {
    return statusTones[String(value ?? '').toLowerCase()] ?? 'slate';
}

// Menggunakan token status semantik dari app.css agar light/dark otomatis konsisten.
export const toneClasses: Record<Tone, string> = {
    green: 'border-success/30 bg-success/10 text-success',
    emerald: 'border-success/30 bg-success/10 text-success',
    amber: 'border-warning/30 bg-warning/10 text-warning',
    red: 'border-danger/30 bg-danger/10 text-danger',
    blue: 'border-info/30 bg-info/10 text-info',
    slate: 'border-border bg-muted text-muted-foreground',
};

export function percent(part: number, total: number): number {
    if (total <= 0) {
        return 0;
    }

    return Math.round((part / total) * 100);
}
