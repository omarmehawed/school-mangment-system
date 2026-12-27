import { UserAvatar } from '@/components/shared/user-avatar';
import { useLocale } from '@/lib/i18n';

export type AuditActor = {
    id?: number | null;
    name?: string | null;
    avatar_url?: string | null;
} | null;

type Props = {
    actor?: AuditActor;
    timestamp?: string | null;
    action?: 'created' | 'updated' | 'deleted' | 'recorded' | 'verified';
    variant?: 'compact' | 'full';
    creator?: AuditActor;
    createdAt?: string | null;
    updater?: AuditActor;
    updatedAt?: string | null;
    className?: string;
};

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

export function AuditAttribution({
    actor,
    timestamp,
    action = 'updated',
    variant = 'compact',
    creator,
    createdAt,
    updater,
    updatedAt,
    className = '',
}: Props) {
    const { locale, formatDateTime } = useLocale();
    const isAr = locale === 'ar';

    if (variant === 'full' && (creator?.name || updater?.name)) {
        return (
            <div className={`flex flex-wrap items-center gap-3 text-xs ${className}`} data-test="audit-attribution-full">
                {creator?.name && (
                    <div className="inline-flex items-center gap-1.5 rounded-md border bg-slate-50 px-2 py-1">
                        <UserAvatar src={creator.avatar_url} name={creator.name} size="xs" />
                        <span>
                            <span className="font-semibold text-slate-700">{isAr ? 'تم الإنشاء بواسطة:' : 'Created by:'}</span>{' '}
                            <strong className="text-slate-900">{creator.name}</strong>
                            {createdAt ? <span className="ms-1 text-muted-foreground" dir="ltr">({formatDateTime(createdAt)})</span> : null}
                        </span>
                    </div>
                )}
                {updater?.name && (
                    <div className="inline-flex items-center gap-1.5 rounded-md border bg-amber-50/60 px-2 py-1">
                        <UserAvatar src={updater.avatar_url} name={updater.name} size="xs" />
                        <span>
                            <span className="font-semibold text-amber-900">{isAr ? 'تم التعديل بواسطة:' : 'Updated by:'}</span>{' '}
                            <strong className="text-slate-900">{updater.name}</strong>
                            {updatedAt ? <span className="ms-1 text-muted-foreground" dir="ltr">({formatDateTime(updatedAt)})</span> : null}
                        </span>
                    </div>
                )}
            </div>
        );
    }

    if (!actor?.name && !timestamp) {
        return null;
    }

    const actionLabel = (() => {
        if (action === 'created') return isAr ? 'تم الإنشاء بواسطة:' : 'Created by:';
        if (action === 'deleted') return isAr ? 'تم الحذف بواسطة:' : 'Deleted by:';
        if (action === 'recorded') return isAr ? 'سُجل بواسطة:' : 'Recorded by:';
        if (action === 'verified') return isAr ? 'تم التوثيق بواسطة:' : 'Verified by:';
        return isAr ? 'تم التعديل بواسطة:' : 'Updated by:';
    })();

    const displayName = actor?.name || (isAr ? 'النظام' : 'System');
    const relative = timestamp ? formatRelativeTime(timestamp, isAr) : null;
    const exactTitle = timestamp ? formatDateTime(timestamp) : undefined;

    return (
        <div
            className={`inline-flex items-center gap-1.5 text-xs text-slate-700 ${className}`}
            title={exactTitle}
            data-test="audit-attribution"
        >
            <UserAvatar src={actor?.avatar_url} name={displayName} size="xs" />
            <span>
                <span className="font-medium text-muted-foreground">{actionLabel}</span>{' '}
                <strong className="font-semibold text-foreground">{displayName}</strong>
                {relative ? <span className="ms-1 text-[11px] text-muted-foreground">· {relative}</span> : null}
            </span>
        </div>
    );
}
