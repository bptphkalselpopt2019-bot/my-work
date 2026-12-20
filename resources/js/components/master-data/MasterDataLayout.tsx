import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { PageHeader } from '@/components/shared';

export type MasterDataLayoutProps = {
    title: string;
    description?: string;
    eyebrow?: string;
    actions?: ReactNode;
    children: ReactNode;
};

/** Kerangka halaman Master Data dengan judul, metadata, dan area konten. */
export function MasterDataLayout({
    title,
    description,
    eyebrow = 'Master Data',
    actions,
    children,
}: MasterDataLayoutProps) {
    return (
        <>
            <Head title={title} />
            <div className="space-y-6 p-4 md:p-6">
                <PageHeader
                    title={title}
                    description={description}
                    eyebrow={eyebrow}
                    actions={actions}
                />
                {children}
            </div>
        </>
    );
}
