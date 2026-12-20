import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/**
 * Isolates LTR values (emails, usernames, phone numbers, IDs) cleanly inside Arabic RTL layouts.
 */
export function LtrText({ children, className }: { children: ReactNode; className?: string }) {
    return (
        <span dir="ltr" className={cn('inline-block tabular-nums [unicode-bidi:isolate]', className)}>
            {children}
        </span>
    );
}
