import { Link, router } from '@inertiajs/react';
import { Globe, LogOut, X } from 'lucide-react';
import { useEffect } from 'react';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Button } from '@/components/ui/button';
import type { NavigationGroupConfig, NavigationItemConfig } from '@/config/navigation';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { loadLocaleMessages } from '@/i18n/messages';
import { useLocale } from '@/lib/i18n';
import { logout } from '@/routes';
import { edit as editProfile } from '@/routes/profile';
import type { Auth } from '@/types';

type Props = {
    open: boolean;
    onClose: () => void;
    groups: NavigationGroupConfig[];
    auth?: Auth;
    sidebarBadges: Record<string, number>;
};

export function MobileMoreSheet({ open, onClose, groups, auth, sidebarBadges }: Props) {
    const { locale, t, formatNumber } = useLocale();
    const isAr = locale === 'ar';
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();

    useEffect(() => {
        if (!open) return;
        const onKeyDown = (e: KeyboardEvent) => {
            if (e.key === 'Escape') onClose();
        };
        document.body.style.overflow = 'hidden';
        window.addEventListener('keydown', onKeyDown);
        return () => {
            document.body.style.overflow = '';
            window.removeEventListener('keydown', onKeyDown);
        };
    }, [open, onClose]);

    if (!open) {
        return null;
    }

    const user = auth?.user;
    const account = auth?.account;
    const displayName = account?.full_name ?? user?.name ?? '';
    const avatarUrl = account?.avatar_url ?? user?.avatar ?? null;
    const secondaryMeta = [account?.account_number || account?.role_label, account?.email ?? user?.email]
        .filter(Boolean)
        .join(' · ');

    const isItemActive = (item: NavigationItemConfig, isFirstInGroup: boolean) => {
        const isRoot =
            item.href === '/dashboard' ||
            item.href === '/portal/student' ||
            item.href === '/portal/parent' ||
            item.href === '/teacher';
        if (isRoot || isFirstInGroup) {
            return isCurrentUrl(item.href);
        }
        return isCurrentUrl(item.href) || isCurrentOrParentUrl(item.href);
    };

    const handleToggleLanguage = async () => {
        const nextLocale = isAr ? 'en' : 'ar';
        await loadLocaleMessages(nextLocale);
        router.post('/locale', { locale: nextLocale }, { preserveScroll: true });
        onClose();
    };

    const handleLogout = () => {
        onClose();
        router.flushAll();
    };

    return (
        <div
            className="fixed inset-0 z-50 flex flex-col justify-end lg:hidden"
            role="dialog"
            aria-modal="true"
            aria-label={isAr ? 'القائمة الكاملة' : 'More navigation'}
            data-test="mobile-more-sheet"
        >
            {/* Blurred Backdrop */}
            <div
                className="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity"
                onClick={onClose}
                aria-hidden="true"
            />

            {/* Slide-Up Sheet */}
            <div className="relative z-10 flex max-h-[85dvh] flex-col rounded-t-3xl bg-white shadow-2xl animate-in slide-in-from-bottom duration-200 pb-[env(safe-area-inset-bottom)]">
                {/* Drag Handle */}
                <div className="flex justify-center pt-3 pb-1.5">
                    <span className="h-1.5 w-10 rounded-full bg-slate-200" />
                </div>

                {/* Pinned User Profile Header */}
                <div className="flex items-center justify-between gap-3 border-b px-4 pb-3.5 pt-1">
                    <Link
                        href={editProfile()}
                        onClick={onClose}
                        className="flex min-w-0 flex-1 items-center gap-3 rounded-xl p-1 transition-colors hover:bg-muted/40"
                    >
                        <UserAvatar src={avatarUrl} name={displayName} size="lg" />
                        <div className="min-w-0 text-start">
                            <p className="truncate text-sm font-semibold text-foreground">{displayName}</p>
                            {secondaryMeta && (
                                <p className="truncate text-xs text-muted-foreground">{secondaryMeta}</p>
                            )}
                        </div>
                    </Link>

                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        onClick={onClose}
                        className="size-9 shrink-0 rounded-xl bg-muted/60 hover:bg-muted"
                        aria-label={isAr ? 'إغلاق' : 'Close'}
                        data-test="mobile-more-sheet-close"
                    >
                        <X className="size-4" />
                    </Button>
                </div>

                {/* Scrollable Grouped 3-Column Tile Grid */}
                <div className="flex-1 space-y-5 overflow-y-auto px-4 py-4">
                    {groups.map((group) => (
                        <div key={group.id} className="space-y-2.5">
                            <p className="px-1 text-[11px] font-bold uppercase tracking-wider text-muted-foreground">
                                {t(group.labelKey)}
                            </p>
                            <div className="grid grid-cols-3 gap-2.5 sm:gap-3">
                                {group.items.map((item, idx) => {
                                    const Icon = item.icon;
                                    const label = t(item.labelKey);
                                    const active = isItemActive(item, idx === 0 && group.id === 'overview');
                                    const badgeCount = sidebarBadges[item.id] ?? 0;

                                    return (
                                        <Link
                                            key={item.id}
                                            href={item.href}
                                            onClick={onClose}
                                            className={`relative flex flex-col items-center justify-center gap-2 rounded-2xl border p-3 text-center transition-all active:scale-95 ${
                                                active
                                                    ? 'border-primary/40 bg-primary/10 text-primary shadow-xs'
                                                    : 'border-border/70 bg-white text-foreground hover:border-primary/20 hover:bg-muted/30'
                                            }`}
                                            data-test={`mobile-tile-${item.id}`}
                                        >
                                            {badgeCount > 0 && (
                                                <span className="absolute end-2 top-2 inline-flex min-w-5 items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white shadow-xs">
                                                    {formatNumber(badgeCount)}
                                                </span>
                                            )}
                                            <Icon className={`size-5 shrink-0 ${active ? 'text-primary' : 'text-muted-foreground'}`} />
                                            <span className="line-clamp-2 text-xs font-medium leading-tight">
                                                {label}
                                            </span>
                                        </Link>
                                    );
                                })}
                            </div>
                        </div>
                    ))}
                </div>

                {/* Sheet Footer: Language Switcher & Logout */}
                <div className="flex items-center justify-between gap-2 border-t bg-muted/20 px-4 py-3">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        className="flex-1 rounded-xl"
                        onClick={handleToggleLanguage}
                        data-test="mobile-sheet-language-toggle"
                    >
                        <Globe className="me-1.5 size-4" />
                        {isAr ? 'Switch to English' : 'التبديل للعربية'}
                    </Button>

                    <Button
                        variant="outline"
                        size="sm"
                        className="flex-1 rounded-xl border-rose-200 text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                        asChild
                    >
                        <Link
                            href={logout()}
                            method="post"
                            as="button"
                            onClick={handleLogout}
                            data-test="mobile-sheet-logout"
                        >
                            <LogOut className="me-1.5 size-4" />
                            {t('profile.sign_out')}
                        </Link>
                    </Button>
                </div>
            </div>
        </div>
    );
}
