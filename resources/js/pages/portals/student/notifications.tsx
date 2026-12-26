import { Head } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import type { StudentProfile } from './types';
import { formatDateTime } from './types';

type NotificationItem = {
    id: string;
    type: string;
    data: Record<string, unknown>;
    read_at: string | null;
    created_at: string | null;
};

type Props = {
    student: StudentProfile;
    notifications: NotificationItem[];
    unread_count: number;
};

export default function StudentNotificationsPage({ notifications, unread_count }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('student_portal.title'), href: '/portal/student' },
        { title: t('student_portal.notifications_title'), href: '/portal/student/notifications' },
    ]);

    const resolveTitle = (data: Record<string, unknown>): string => {
        const ar = typeof data.title_ar === 'string' ? data.title_ar : '';
        const en = typeof data.title_en === 'string' ? data.title_en : '';
        const plain = typeof data.title === 'string' ? data.title : '';
        return (isAr ? ar || en : en || ar) || plain || t('student_portal.notifications_title');
    };

    const resolveMessage = (data: Record<string, unknown>): string => {
        const ar = typeof data.message_ar === 'string' ? data.message_ar : '';
        const en = typeof data.message_en === 'string' ? data.message_en : '';
        const plain = typeof data.message === 'string' ? data.message : '';
        return (isAr ? ar || en : en || ar) || plain;
    };

    return (
        <div className="space-y-6">
            <Head title={t('student_portal.notifications_title')} />

            <PageHeader
                title={t('student_portal.notifications_title')}
                description={t('student_portal.notifications_subtitle')}
                badge={
                    <Badge variant={unread_count > 0 ? 'default' : 'secondary'}>
                        {unread_count} {t('student_portal.unread_count')}
                    </Badge>
                }
            />

            {notifications.length === 0 ? (
                <Card>
                    <CardContent className="flex flex-col items-center justify-center gap-2 py-12 text-center text-sm text-muted-foreground">
                        <Bell className="size-8 text-muted-foreground/60" />
                        <p>{t('student_portal.no_notifications')}</p>
                    </CardContent>
                </Card>
            ) : (
                <div className="space-y-3">
                    {notifications.map((item) => {
                        const isUnread = item.read_at === null;
                        const message = resolveMessage(item.data);

                        return (
                            <Card key={item.id} className={isUnread ? 'border-primary/30 bg-primary/5' : undefined}>
                                <CardContent className="flex flex-col gap-2 p-4 sm:flex-row sm:items-start sm:justify-between">
                                    <div className="space-y-1">
                                        <div className="flex items-center gap-2">
                                            <p className="font-semibold">{resolveTitle(item.data)}</p>
                                            <Badge variant={isUnread ? 'default' : 'outline'}>
                                                {isUnread
                                                    ? t('student_portal.unread_badge')
                                                    : t('student_portal.read_badge')}
                                            </Badge>
                                        </div>
                                        {message && <p className="text-sm text-muted-foreground">{message}</p>}
                                    </div>
                                    {item.created_at && (
                                        <span className="shrink-0 text-xs text-muted-foreground">
                                            {formatDateTime(item.created_at, locale)}
                                        </span>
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
