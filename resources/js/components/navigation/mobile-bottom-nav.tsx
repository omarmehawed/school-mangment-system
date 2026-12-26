import { Link, usePage } from '@inertiajs/react';
import { LayoutGrid } from 'lucide-react';
import { useMemo, useState } from 'react';
import { getMobileBottomPrimaryItems, getVisibleNavigationGroups } from '@/config/navigation';
import type { NavigationItemConfig } from '@/config/navigation';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useLocale } from '@/lib/i18n';
import type { Auth } from '@/types';
import { MobileMoreSheet } from './mobile-more-sheet';

const PARENT_SUSPENDED_ALLOWED_IDS = new Set([
    'parent-fees',
    'parent-payments',
    'parent-children',
    'parent-notifications',
    'parent-profile',
]);

export function MobileBottomNav() {
    const page = usePage<{
        auth?: Auth;
        enabledModules?: string[] | null;
        sidebarBadges?: Record<string, number>;
        selectedChild?: { is_platform_suspended?: boolean } | null;
    }>();
    const { locale, t, formatNumber } = useLocale();
    const isAr = locale === 'ar';
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
    const [moreOpen, setMoreOpen] = useState(false);

    const permissions = page.props.auth?.permissions ?? [];
    const isSchoolAdministrator = page.props.auth?.is_school_administrator ?? false;
    const roleType = page.props.auth?.account?.role_type ?? (isSchoolAdministrator ? 'administrator' : 'staff');
    const enabledModules = page.props.enabledModules ?? null;
    const sidebarBadges = page.props.sidebarBadges ?? {};
    const currentPath = page.url.split('?')[0] ?? '';

    // Hide completely on the Student Platform Lock Screen
    const isStudentLockScreen = currentPath.startsWith('/portal/student/suspended');
    const isParentViewingSuspendedChild =
        roleType === 'parent' && Boolean(page.props.selectedChild?.is_platform_suspended);

    const groups = useMemo(() => {
        const raw = getVisibleNavigationGroups(permissions, {
            isSchoolAdministrator,
            roleType,
            enabledModules,
        });

        if (!isParentViewingSuspendedChild) {
            return raw;
        }

        return raw
            .map((g) => ({
                ...g,
                items: g.items.filter((item) => PARENT_SUSPENDED_ALLOWED_IDS.has(item.id)),
            }))
            .filter((g) => g.items.length > 0);
    }, [permissions, isSchoolAdministrator, roleType, enabledModules, isParentViewingSuspendedChild]);

    const primaryItems = useMemo(
        () => getMobileBottomPrimaryItems(groups, roleType),
        [groups, roleType],
    );

    if (isStudentLockScreen || primaryItems.length === 0) {
        return null;
    }

    const isItemActive = (item: NavigationItemConfig): boolean => {
        const isRoot =
            item.href === '/dashboard' ||
            item.href === '/portal/student' ||
            item.href === '/portal/parent' ||
            item.href === '/teacher';
        if (isRoot) {
            return isCurrentUrl(item.href);
        }
        return isCurrentUrl(item.href) || isCurrentOrParentUrl(item.href);
    };

    const isAnyPrimaryActive = primaryItems.some((item) => isItemActive(item));
    const totalOverflowBadges = groups
        .flatMap((g) => g.items)
        .filter((item) => !primaryItems.some((p) => p.id === item.id))
        .reduce((sum, item) => sum + (sidebarBadges[item.id] ?? 0), 0);

    return (
        <>
            <nav
                className="fixed inset-x-0 bottom-0 z-40 border-t border-border/80 bg-white/95 shadow-[0_-4px_20px_-6px_rgba(15,23,42,0.08)] backdrop-blur-md pb-[env(safe-area-inset-bottom)] lg:hidden print:hidden"
                aria-label={isAr ? 'التنقل السفلي' : 'Bottom navigation'}
                data-test="mobile-bottom-nav"
            >
                <div className="mx-auto grid max-w-2xl grid-cols-5 items-stretch px-1 py-1.5">
                    {primaryItems.map((item) => {
                        const Icon = item.icon;
                        const active = isItemActive(item);
                        const label = t(item.labelKey);
                        const badgeCount = sidebarBadges[item.id] ?? 0;

                        return (
                            <Link
                                key={item.id}
                                href={item.href}
                                className={`relative flex flex-col items-center justify-center gap-1 rounded-xl px-1 py-1.5 text-center transition-colors ${
                                    active
                                        ? 'text-primary'
                                        : 'text-muted-foreground hover:text-foreground'
                                }`}
                                data-test={`mobile-bottom-item-${item.id}`}
                            >
                                {active && (
                                    <span className="absolute top-0 h-0.5 w-8 rounded-full bg-primary" />
                                )}
                                <span
                                    className={`relative flex size-8 items-center justify-center rounded-xl transition-colors ${
                                        active ? 'bg-primary/12 text-primary' : ''
                                    }`}
                                >
                                    <Icon className="size-[19px]" />
                                    {badgeCount > 0 && (
                                        <span className="absolute -end-1.5 -top-1 inline-flex min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 py-0.5 text-[9px] font-bold leading-none text-white">
                                            {formatNumber(badgeCount)}
                                        </span>
                                    )}
                                </span>
                                <span className="max-w-full truncate text-[10px] font-semibold leading-tight">
                                    {label}
                                </span>
                            </Link>
                        );
                    })}

                    {/* 5th Slot: "More" Launcher Button */}
                    <button
                        type="button"
                        onClick={() => setMoreOpen(true)}
                        className={`relative flex flex-col items-center justify-center gap-1 rounded-xl px-1 py-1.5 text-center transition-colors ${
                            moreOpen || !isAnyPrimaryActive
                                ? 'text-primary'
                                : 'text-muted-foreground hover:text-foreground'
                        }`}
                        data-test="mobile-bottom-more-btn"
                    >
                        {(moreOpen || !isAnyPrimaryActive) && (
                            <span className="absolute top-0 h-0.5 w-8 rounded-full bg-primary" />
                        )}
                        <span
                            className={`relative flex size-8 items-center justify-center rounded-xl transition-colors ${
                                moreOpen || !isAnyPrimaryActive ? 'bg-primary/12 text-primary' : ''
                            }`}
                        >
                            <LayoutGrid className="size-[19px]" />
                            {totalOverflowBadges > 0 && (
                                <span className="absolute -end-1.5 -top-1 inline-flex min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 py-0.5 text-[9px] font-bold leading-none text-white">
                                    {formatNumber(totalOverflowBadges)}
                                </span>
                            )}
                        </span>
                        <span className="max-w-full truncate text-[10px] font-semibold leading-tight">
                            {isAr ? 'المزيد' : 'More'}
                        </span>
                    </button>
                </div>
            </nav>

            <MobileMoreSheet
                open={moreOpen}
                onClose={() => setMoreOpen(false)}
                groups={groups}
                auth={page.props.auth}
                sidebarBadges={sidebarBadges}
            />
        </>
    );
}
