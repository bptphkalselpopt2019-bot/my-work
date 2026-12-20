import { createContext, useContext, useId, useState } from 'react';
import type {
    HTMLAttributes,
    ButtonHTMLAttributes,
    KeyboardEvent,
    ReactNode,
} from 'react';
import { cn } from '@/lib/utils';

type TabsContextValue = {
    id: string;
    value: string;
    setValue: (value: string) => void;
};

const TabsContext = createContext<TabsContextValue | null>(null);

function useTabsContext() {
    const context = useContext(TabsContext);

    if (!context) {
        throw new Error('Tabs components must be used within Tabs.');
    }

    return context;
}

export function Tabs({
    defaultValue,
    children,
    className,
}: {
    defaultValue: string;
    children: ReactNode;
    className?: string;
}) {
    const [value, setValue] = useState(defaultValue);
    const id = useId();

    return (
        <TabsContext.Provider value={{ id, value, setValue }}>
            <div className={className}>{children}</div>
        </TabsContext.Provider>
    );
}

export function TabsList({ className, ...props }: HTMLAttributes<HTMLDivElement>) {
    return <div role="tablist" className={cn(className)} {...props} />;
}

export function TabsTrigger({
    value,
    className,
    onClick,
    onKeyDown,
    ...props
}: ButtonHTMLAttributes<HTMLButtonElement> & { value: string }) {
    const context = useTabsContext();
    const active = context.value === value;

    const handleKeyDown = (event: KeyboardEvent<HTMLButtonElement>) => {
        onKeyDown?.(event);

        if (
            !['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key) ||
            event.defaultPrevented
        ) {
            return;
        }

        const tabs = Array.from(
            event.currentTarget.parentElement?.querySelectorAll<HTMLButtonElement>(
                '[role="tab"]:not([disabled])',
            ) ?? [],
        );
        const currentIndex = tabs.indexOf(event.currentTarget);

        if (currentIndex === -1 || tabs.length === 0) {
            return;
        }

        event.preventDefault();

        const nextIndex =
            event.key === 'Home'
                ? 0
                : event.key === 'End'
                  ? tabs.length - 1
                  : event.key === 'ArrowRight'
                    ? (currentIndex + 1) % tabs.length
                    : (currentIndex - 1 + tabs.length) % tabs.length;
        const nextTab = tabs[nextIndex];
        const nextValue = nextTab.getAttribute('data-value');

        if (nextValue) {
            context.setValue(nextValue);
        }

        nextTab.focus();
    };

    return (
        <button
            type="button"
            role="tab"
            id={`${context.id}-tab-${value}`}
            aria-selected={active}
            aria-controls={`${context.id}-panel-${value}`}
            data-state={active ? 'active' : 'inactive'}
            data-value={value}
            tabIndex={active ? 0 : -1}
            className={cn(
                'inline-flex items-center justify-center whitespace-nowrap rounded-lg px-3 text-sm font-medium transition-colors hover:bg-background/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:pointer-events-none disabled:opacity-50 data-[state=active]:bg-background data-[state=active]:text-foreground data-[state=active]:shadow-sm',
                className,
            )}
            onClick={(event) => {
                context.setValue(value);
                onClick?.(event);
            }}
            onKeyDown={handleKeyDown}
            {...props}
        />
    );
}

export function TabsContent({
    value,
    className,
    ...props
}: HTMLAttributes<HTMLDivElement> & { value: string }) {
    const context = useTabsContext();

    return (
        <div
            role="tabpanel"
            id={`${context.id}-panel-${value}`}
            aria-labelledby={`${context.id}-tab-${value}`}
            hidden={context.value !== value}
            className={cn('focus-visible:outline-none', className)}
            {...props}
        />
    );
}
