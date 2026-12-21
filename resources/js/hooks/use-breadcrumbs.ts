import { setLayoutProps } from '@inertiajs/react';
import { useEffect } from 'react';
import type { BreadcrumbItem } from '@/types';

/**
 * Sets breadcrumbs on the single persistent AppLayout header.
 * Reactive to locale changes and safe under React 19 StrictMode.
 */
export function useBreadcrumbs(breadcrumbs: BreadcrumbItem[]): void {
    const key = JSON.stringify(breadcrumbs);

    useEffect(() => {
        setLayoutProps({ breadcrumbs });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [key]);
}
