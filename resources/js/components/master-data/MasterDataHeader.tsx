import type { ReactNode } from 'react';
import { PageHeader } from '@/components/shared';

export type MasterDataHeaderProps = {
    title: string;
    description?: string;
    eyebrow?: string;
    actions?: ReactNode;
};

/** Header konsisten untuk halaman dan bagian Master Data. */
export function MasterDataHeader({
    title,
    description,
    eyebrow = 'Master Data',
    actions,
}: MasterDataHeaderProps) {
    return (
        <PageHeader
            title={title}
            description={description}
            eyebrow={eyebrow}
            actions={actions}
        />
    );
}
