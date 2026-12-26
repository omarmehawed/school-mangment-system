import { Head, router } from '@inertiajs/react';
import { Bell, Check, CheckCheck } from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { ChildSwitcherBar } from './components/child-switcher-bar';
import type { ParentPortalBaseProps, PortalNotificationItem } from './types';
import { formatDateTime, pickLocale, withChildQuery } from './types';

type Props = ParentPortalBaseProps & {
    notifications: PortalNotificationItem[];
    unread_count: number;
};

export default function ParentNotificationsPage({
    children,
    selectedChild,
    selected_child_id,
    notifications,
    unread_count,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const [busyId, setBusyId] = useState<string | null>(null);
    const [markingAll, setMarkingAll] = useState(false);

    useBreadcrumbs([
        { title: t('portal.parent.title'), href: withChildQuery('/portal/parent', selected_child_id) },
        {
            title: t('portal.parent.notifications_title'),
            href: withChildQuery('/portal/parent/notifications', selected_child_id),
        },
    ]);

    const resolveTitle = (data: Record<string, unknown>): string => {
        const ar = typeof data.title_ar === 'string' ? data.title_ar : '';
        const en = typeof data.title_en === 'string' ? data.title_en : '';
        const plain = typeof data.title === 'string' ? data.title : '';
        return pickLocale(isAr, en, ar) || plain || t('portal.parent.notifications_title');
    };

    const resolveMessage = (data: Record<string, unknown>): string => {
        const ar = typeof data.message_ar === 'string' ? data.message_ar : '';
        const en = typeof data.message_en === 'string' ? data.message_en : '';
        const plain = typeof data.message === 'string' ? data.message : '';
        return pickLocale(isAr, en, ar) || plain;
    };

    const handleMarkRead = (notificationId: string) => {
        setBusyId(notificationId);
        router.post(
            `/portal/parent/notifications/${notificationId}/read`,
            {},
            {
                preserveScroll: true,
                onFinish: () => setBusyId(null),
            },
        );
    };

    const handleMarkAllRead = () => {
        setMarkingAll(true);
        router.post(
            '/portal/parent/notifications/read-all',
            {},
            {
                preserveScroll: true,
                onFinish: () => setMarkingAll(false),
            },
        );
    };

    return (
        <div className="space-y-6">
            <Head title={t('portal.parent.notifications_title')} />

            <PageHeader
                title={t('portal.parent.notifications_title')}
                description={t('portal.parent.notifications_subtitle')}
                badge={
                    <Badge variant={unread_count > 0 ? 'default' : 'secondary'}>
                        {unread_count} {t('portal.parent.unread_count')}
                    </Badge>
                }
                actions={
                    unread_count > 0 ? (
                        <Button type="button" variant="outline" size="sm" disabled={markingAll} onClick={handleMarkAllRead}>
                            <CheckCheck className="me-1.5 size-4" />
                            {t('portal.parent.mark_all_read')}
                        </Button>
                    ) : undefined
                }
            />

            <ChildSwitcherBar childrenList={children} selectedChild={selectedChild} />

            {notifications.length === 0 ? (
                <EmptyState icon={Bell} title={t('portal.parent.no_notifications')} />
            ) : (
                <div className="space-y-3">
                    {notifications.map((item) => {
                        const isUnread = item.read_at === null;
                        const message = resolveMessage(item.data);

                        return (
                            <Card key={item.id} className={isUnread ? 'border-primary/30 bg-primary/5' : undefined}>
                                <CardContent className="flex flex-col gap-3 p-4 sm:flex-row sm:items-start sm:justify-between">
                                    <div className="min-w-0 space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <p className="font-semibold">{resolveTitle(item.data)}</p>
                                            <Badge variant={isUnread ? 'default' : 'outline'}>
                                                {isUnread
                                                    ? t('portal.parent.unread_badge')
                                                    : t('portal.parent.read_badge')}
                                            </Badge>
                                        </div>
                                        {message && <p className="text-sm text-muted-foreground">{message}</p>}
                                        {item.created_at && (
                                            <p className="text-xs text-muted-foreground">
                                                {formatDateTime(item.created_at, locale)}
                                            </p>
                                        )}
                                    </div>

                                    {isUnread && (
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="ghost"
                                            className="shrink-0"
                                            disabled={busyId === item.id}
                                            onClick={() => handleMarkRead(item.id)}
                                        >
                                            <Check className="me-1 size-3.5" />
                                            {t('portal.parent.mark_read')}
                                        </Button>
                                    )}
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
