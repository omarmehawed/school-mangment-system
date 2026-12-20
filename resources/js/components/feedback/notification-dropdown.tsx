import { Bell, CheckCheck } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useLocale } from '@/lib/i18n';

export type NotificationCategory =
    | 'academic'
    | 'attendance'
    | 'homework'
    | 'examinations'
    | 'student_affairs'
    | 'parent_summons'
    | 'finance'
    | 'announcement';

export type NotificationItem = {
    id: string;
    title: string;
    description: string;
    timestamp: string;
    read: boolean;
    category: NotificationCategory;
    href?: string;
};

type Props = {
    items?: NotificationItem[];
    onMarkRead?: (id: string) => void;
    onMarkAllRead?: () => void;
};

export function NotificationDropdown({ items = [], onMarkRead, onMarkAllRead }: Props) {
    const { t } = useLocale();
    const [filter, setFilter] = useState<'all' | 'unread' | 'read'>('all');
    const unreadCount = items.filter((n) => !n.read).length;

    const filtered = items.filter((n) => {
        if (filter === 'unread') return !n.read;
        if (filter === 'read') return n.read;
        return true;
    });

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    className="relative size-8"
                    aria-label={t('notifications.title')}
                    data-test="notifications-trigger"
                >
                    <Bell className="size-4" />
                    {unreadCount > 0 && (
                        <span className="absolute -end-1 -top-1 flex size-4 items-center justify-center rounded-full bg-destructive text-[10px] font-bold text-white">
                            {unreadCount > 9 ? '9+' : unreadCount}
                        </span>
                    )}
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-80 p-0">
                <div className="flex items-center justify-between px-3 py-2.5">
                    <span className="text-sm font-semibold">{t('notifications.title')}</span>
                    {unreadCount > 0 && onMarkAllRead && (
                        <button
                            type="button"
                            onClick={onMarkAllRead}
                            className="inline-flex items-center gap-1 text-xs text-primary hover:underline"
                        >
                            <CheckCheck className="size-3.5" />
                            {t('notifications.mark_all_read')}
                        </button>
                    )}
                </div>
                <DropdownMenuSeparator className="my-0" />
                <div className="flex gap-1 border-b px-3 py-1.5">
                    {(['all', 'unread', 'read'] as const).map((tab) => (
                        <button
                            key={tab}
                            type="button"
                            onClick={() => setFilter(tab)}
                            className={`rounded px-2 py-0.5 text-xs ${
                                filter === tab ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-muted'
                            }`}
                        >
                            {t(`notifications.${tab}`)}
                        </button>
                    ))}
                </div>
                <div className="max-h-72 overflow-y-auto">
                    {filtered.length === 0 ? (
                        <p className="px-3 py-6 text-center text-xs text-muted-foreground">{t('notifications.empty')}</p>
                    ) : (
                        filtered.map((item) => (
                            <div
                                key={item.id}
                                onClick={() => !item.read && onMarkRead?.(item.id)}
                                className={`cursor-pointer border-b px-3 py-2.5 text-sm last:border-0 hover:bg-muted/50 ${
                                    !item.read ? 'bg-muted/30' : ''
                                }`}
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <span className="font-medium">{item.title}</span>
                                    <Badge variant="outline" className="text-[10px]">
                                        {item.category}
                                    </Badge>
                                </div>
                                <p className="mt-0.5 text-xs text-muted-foreground">{item.description}</p>
                                <span className="mt-1 block text-[10px] text-muted-foreground">{item.timestamp}</span>
                            </div>
                        ))
                    )}
                </div>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
