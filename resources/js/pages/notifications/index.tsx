import { Head, Link, router } from '@inertiajs/react';
import { Bell, CheckCheck, ExternalLink, Search } from 'lucide-react';
import { useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useLocale } from '@/lib/i18n';

type NotificationItem = {
    id: string;
    title_en: string;
    title_ar: string;
    body_en: string;
    body_ar: string;
    category: string;
    priority: string;
    action_url: string | null;
    read_at: string | null;
    created_at: string | null;
};

type Props = {
    notifications: NotificationItem[];
    unreadCount: number;
    filters: { category: string; search: string };
};

export default function NotificationsIndex({ notifications, unreadCount, filters }: Props) {
    const { locale, formatDateTime } = useLocale();
    const isAr = locale === 'ar';
    const [search, setSearch] = useState(filters.search ?? '');

    const applyFilter = (patch: { category?: string; search?: string }) => {
        router.get('/notifications', { ...filters, search, ...patch }, { preserveState: true, preserveScroll: true });
    };

    return (
        <div className="space-y-6">
            <Head title={isAr ? 'مركز الإشعارات' : 'Notification Center'} />

            <PageHeader
                title={isAr ? 'مركز الإشعارات' : 'Notification Center'}
                description={
                    isAr
                        ? 'جميع التنبيهات والإعلانات الداخلية الخاصة بحسابك.'
                        : 'All in-app notifications and school announcements for your account.'
                }
                actions={
                    unreadCount > 0 ? (
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => router.post('/notifications/read-all', {}, { preserveScroll: true })}
                        >
                            <CheckCheck className="me-1.5 size-4" />
                            {isAr ? 'تحديد الكل كمقروء' : 'Mark All as Read'}
                        </Button>
                    ) : null
                }
            />

            <div className="flex flex-wrap items-center gap-2">
                <div className="relative flex-1 min-w-[200px]">
                    <Search className="pointer-events-none absolute top-2.5 start-2.5 size-4 text-muted-foreground" />
                    <Input
                        className="ps-8"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        onKeyDown={(e) => e.key === 'Enter' && applyFilter({ search })}
                        placeholder={isAr ? 'ابحث في الإشعارات...' : 'Search notifications...'}
                    />
                </div>
                {(['all', 'announcement', 'finance', 'platform_suspension', 'missing_documents'] as const).map((cat) => (
                    <Button
                        key={cat}
                        size="sm"
                        variant={filters.category === cat ? 'default' : 'outline'}
                        onClick={() => applyFilter({ category: cat })}
                    >
                        {cat === 'all'
                            ? isAr ? 'الكل' : 'All'
                            : cat === 'announcement'
                              ? isAr ? 'الإعلانات' : 'Announcements'
                              : cat === 'finance'
                                ? isAr ? 'المالية' : 'Finance'
                                : cat === 'platform_suspension'
                                  ? isAr ? 'إيقاف المنصة' : 'Suspension'
                                  : isAr ? 'المستندات' : 'Documents'}
                    </Button>
                ))}
            </div>

            {notifications.length === 0 ? (
                <Card>
                    <CardContent className="flex flex-col items-center gap-2 py-12 text-center">
                        <Bell className="size-8 text-muted-foreground/40" />
                        <p className="text-sm font-medium">{isAr ? 'لا توجد إشعارات حالياً.' : 'No notifications found.'}</p>
                    </CardContent>
                </Card>
            ) : (
                <div className="space-y-2.5">
                    {notifications.map((n) => (
                        <Card
                            key={n.id}
                            className={n.read_at ? 'bg-background' : 'border-primary/30 bg-primary/5'}
                        >
                            <CardContent className="flex flex-col gap-2 p-4 sm:flex-row sm:items-start sm:justify-between">
                                <div className="space-y-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        {!n.read_at && <span className="size-2 rounded-full bg-primary" />}
                                        <p className="font-semibold text-sm">{isAr ? n.title_ar : n.title_en}</p>
                                        <Badge variant={n.priority === 'urgent' ? 'destructive' : 'outline'} className="text-[10px]">
                                            {n.category}
                                        </Badge>
                                    </div>
                                    <p className="text-xs text-muted-foreground">{isAr ? n.body_ar : n.body_en}</p>
                                    {n.created_at && (
                                        <p className="text-[11px] text-muted-foreground">{formatDateTime(n.created_at)}</p>
                                    )}
                                </div>
                                <div className="flex shrink-0 items-center gap-2">
                                    {n.action_url && (
                                        <Button size="sm" variant="outline" asChild>
                                            <Link href={n.action_url}>
                                                <ExternalLink className="me-1 size-3.5" />
                                                {isAr ? 'عرض' : 'Open'}
                                            </Link>
                                        </Button>
                                    )}
                                    {!n.read_at && (
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() => router.post(`/notifications/${n.id}/read`, {}, { preserveScroll: true })}
                                        >
                                            {isAr ? 'مقروء' : 'Read'}
                                        </Button>
                                    )}
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            )}
        </div>
    );
}
