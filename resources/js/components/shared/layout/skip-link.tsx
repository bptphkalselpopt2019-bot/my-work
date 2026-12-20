import type { ComponentProps, ReactNode } from 'react';

type SkipLinkProps = Omit<ComponentProps<'a'>, 'href'> & {
    href?: string;
    children?: ReactNode;
};

export function SkipLink({
    href = '#main-content',
    children = 'Lewati ke konten utama',
    ...props
}: SkipLinkProps) {
    return (
        <a
            href={href}
            className="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-background focus:px-3 focus:py-2 focus:text-sm focus:font-medium focus:text-foreground focus:shadow-md focus:outline-none focus:ring-2 focus:ring-ring"
            {...props}
        >
            {children}
        </a>
    );
}
