import { router } from '@inertiajs/react';
import { useEffect, useRef } from 'react';

/**
 * Triggers a debounced Inertia GET visit whenever search or filter values change,
 * giving instant search-as-you-type across every list page without losing input focus.
 */
export function useInstantSearch(
    url: string,
    params: Record<string, string | number | boolean | undefined>,
    delayMs = 250,
): void {
    const isFirstRender = useRef(true);
    const serialized = JSON.stringify(params);

    useEffect(() => {
        if (isFirstRender.current) {
            isFirstRender.current = false;
            return;
        }

        const timer = window.setTimeout(() => {
            const clean: Record<string, string | number | boolean> = {};
            for (const [key, value] of Object.entries(params)) {
                if (value !== '' && value !== undefined) {
                    clean[key] = value;
                }
            }

            router.get(url, clean, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            });
        }, delayMs);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [url, serialized, delayMs]);
}
