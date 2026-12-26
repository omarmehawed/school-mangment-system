import { useLocale } from '@/lib/i18n';

export type AuditActor = {
    id?: number | null;
    name?: string | null;
    avatar_url?: string | null;
} | null;

type Props = {
    actor?: AuditActor;
    timestamp?: string | null;
    action?: 'created' | 'updated' | 'recorded' | 'verified';
    className?: string;
};

function getInitials(name: string): string {
    const parts = name.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) return '?';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase();
}

function formatRelativeTime(iso: string, isAr: boolean): string {
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) return iso;
    const diffSec = Math.floor((Date.now() - date.getTime()) / 1000);
    if (diffSec < 60) return isAr ? 'الآن' : 'just now';
    const diffMin = Math.floor(diffSec / 60);
    if (diffMin < 60) return isAr ? `منذ ${diffMin} دقيقة` : `${diffMin}m ago`;
    const diffHr = Math.floor(diffMin / 60);
    if (diffHr < 24) return isAr ? `منذ ${diffHr} ساعة` : `${diffHr}h ago`;
    const diffDay = Math.floor(diffHr / 24);
    if (diffDay < 30) return isAr ? `منذ ${diffDay} يوم` : `${diffDay}d ago`;
    return date.toLocaleDateString(isAr ? 'ar-EG' : 'en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

export function AuditAttribution({ actor, timestamp, action = 'updated', className = '' }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    if (!actor?.name && !timestamp) {
        return null;
    }

    const actionLabel = (() => {
        if (action === 'created') return isAr ? 'تم الإنشاء بواسطة' : 'Created by';
        if (action === 'recorded') return isAr ? 'سُجل بواسطة' : 'Recorded by';
        if (action === 'verified') return isAr ? 'تم التوثيق بواسطة' : 'Verified by';
        return isAr ? 'تم التعديل بواسطة' : 'Updated by';
    })();

    const displayName = actor?.name || (isAr ? 'النظام' : 'System');
    const initials = getInitials(displayName);
    const relative = timestamp ? formatRelativeTime(timestamp, isAr) : null;

    return (
        <div
            className={`inline-flex items-center gap-1.5 text-[11px] text-muted-foreground ${className}`}
            data-test="audit-attribution"
        >
            {actor?.avatar_url ? (
                <img
                    src={actor.avatar_url}
                    alt={displayName}
                    className="size-4 rounded-full object-cover ring-1 ring-border"
                />
            ) : (
                <span className="inline-flex size-4 shrink-0 items-center justify-center rounded-full bg-primary/10 text-[9px] font-bold text-primary">
                    {initials}
                </span>
            )}
            <span>
                {actionLabel} <span className="font-medium text-foreground/80">{displayName}</span>
                {relative ? ` · ${relative}` : ''}
            </span>
        </div>
    );
}
