import { Link } from '@inertiajs/react';
import { Database, History } from 'lucide-react';

export type MasterDataLink = {
    key: string;
    label: string;
    href: string;
    auditHref: string;
};

export type MasterDataReferenceBarProps = {
    /** Daftar master yang dipakai form modul ini. */
    links: MasterDataLink[];
    /** Tampilkan tautan hanya bila pengguna boleh mengelola master data. */
    canManage?: boolean;
    title?: string;
};

/** Ringkasan referensi aktif yang dipakai sebuah modul, lengkap dengan audit. */
export function MasterDataReferenceBar({
    links,
    canManage = false,
    title = 'Master pendukung',
}: MasterDataReferenceBarProps) {
    if (!canManage || links.length === 0) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center gap-2 rounded-lg border border-border bg-muted/30 px-3 py-2 text-xs">
            <span className="inline-flex items-center gap-1.5 font-semibold text-muted-foreground">
                <Database className="size-3.5" />
                {title}
            </span>
            {links.map((link) => (
                <span
                    key={link.key}
                    className="inline-flex items-center gap-1 rounded-full border border-border bg-background px-2.5 py-0.5"
                >
                    <Link
                        href={link.href}
                        className="font-medium text-emerald-700 hover:underline dark:text-emerald-400"
                    >
                        {link.label}
                    </Link>
                    <Link
                        href={link.auditHref}
                        className="text-muted-foreground hover:text-foreground"
                        title={`Riwayat ${link.label}`}
                        aria-label={`Riwayat ${link.label}`}
                    >
                        <History className="size-3" />
                    </Link>
                </span>
            ))}
        </div>
    );
}
