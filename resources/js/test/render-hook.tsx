import { StrictMode, act, type ReactNode } from 'react';
import { createRoot, type Root } from 'react-dom/client';

type RenderHookOptions = { strict?: boolean };

type RenderHookResult<TResult, TProps> = {
    result: { current: TResult };
    rerender: (props?: TProps) => void;
    unmount: () => void;
};

/** Renderer hook minimal berbasis react-dom/client untuk Vitest + jsdom. */
export function renderHook<TResult, TProps = undefined>(
    render: (props: TProps) => TResult,
    initialProps?: TProps,
    { strict = false }: RenderHookOptions = {},
): RenderHookResult<TResult, TProps> {
    let props = initialProps as TProps;
    const result = { current: undefined as TResult };

    function TestComponent(): ReactNode {
        result.current = render(props);

        return null;
    }

    const tree = () =>
        strict ? (
            <StrictMode>
                <TestComponent />
            </StrictMode>
        ) : (
            <TestComponent />
        );

    const container = document.createElement('div');
    document.body.appendChild(container);
    let root: Root;

    act(() => {
        root = createRoot(container);
        root.render(tree());
    });

    return {
        result,
        rerender(nextProps?: TProps) {
            if (arguments.length > 0) {
                props = nextProps as TProps;
            }

            act(() => {
                root.render(tree());
            });
        },
        unmount() {
            act(() => root.unmount());
            container.remove();
        },
    };
}
