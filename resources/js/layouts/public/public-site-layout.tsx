import type { ReactNode } from 'react';
import { SkipLink } from '@/components/shared';
import { PublicFooter } from '@/layouts/public/public-footer';
import { PublicHeader } from '@/layouts/public/public-header';

export default function PublicSiteLayout({
    children,
}: {
    children: ReactNode;
}) {
    return (
        <div className="flex min-h-svh flex-col bg-background">
            <SkipLink />
            <PublicHeader />
            <main id="main-content" tabIndex={-1} className="flex-1">
                {children}
            </main>
            <PublicFooter />
        </div>
    );
}
