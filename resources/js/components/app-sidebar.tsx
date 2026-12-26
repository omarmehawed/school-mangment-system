import { Link, usePage } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import AppLogo from '@/components/app-logo';
import { NavUser } from '@/components/nav-user';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
    SidebarSeparator,
} from '@/components/ui/sidebar';
import type { NavigationGroupId } from '@/config/navigation';
import { getVisibleNavigationGroups } from '@/config/navigation';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useLocale } from '@/lib/i18n';
import { dashboard } from '@/routes';
import type { Auth } from '@/types';

export function AppSidebar() {
    const page = usePage<{
        auth?: Auth;
        enabledModules?: string[] | null;
        sidebarBadges?: Record<string, number>;
    }>();
    const permissions = page.props.auth?.permissions ?? [];
    const isSchoolAdministrator = page.props.auth?.is_school_administrator ?? false;
    const roleType = page.props.auth?.account?.role_type ?? (isSchoolAdministrator ? 'administrator' : 'staff');
    const enabledModules = page.props.enabledModules ?? null;
    const { isRtl, t, formatNumber } = useLocale();
    const sidebarBadges = page.props.sidebarBadges ?? {};
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();

    const groups = useMemo(
        () => getVisibleNavigationGroups(permissions, { isSchoolAdministrator, roleType, enabledModules }),
        [permissions, isSchoolAdministrator, roleType, enabledModules],
    );

    const pinnedGroups = groups.filter((g) => !g.collapsible);
    const collapsibleGroups = groups.filter((g) => g.collapsible);
    const isSinglePortalSidebar = collapsibleGroups.length === 0 && pinnedGroups.length === 1;
    const logoHref = isSinglePortalSidebar && pinnedGroups[0].items[0] ? pinnedGroups[0].items[0].href : dashboard();

    const activeGroupId = useMemo<NavigationGroupId | null>(() => {
        for (const group of collapsibleGroups) {
            const hasActive = group.items.some((item) => isCurrentUrl(item.href) || isCurrentOrParentUrl(item.href));
            if (hasActive) {
                return group.id;
            }
        }
        return null;
    }, [collapsibleGroups, isCurrentUrl, isCurrentOrParentUrl]);

    const [openGroups, setOpenGroups] = useState<Record<string, boolean>>(() =>
        activeGroupId ? { [activeGroupId]: true } : {},
    );

    useEffect(() => {
        if (activeGroupId) {
            setOpenGroups((prev) => (prev[activeGroupId] ? prev : { ...prev, [activeGroupId]: true }));
        }
    }, [activeGroupId]);

    const toggleGroup = (id: NavigationGroupId, open: boolean) => {
        setOpenGroups((prev) => ({ ...prev, [id]: open }));
    };

    return (
        <Sidebar side={isRtl ? 'right' : 'left'} collapsible="icon" variant="inset" className="hidden lg:flex">
            <SidebarHeader className="border-b border-sidebar-border/60 pb-2">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={logoHref} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent className="gap-1 overflow-x-hidden py-2">
                {/* Pinned groups (Dashboard for Admin, or full dedicated sidebar for Student/Teacher/Parent portals) */}
                {pinnedGroups.map((group) => (
                    <SidebarGroup key={group.id} className="px-2 py-0.5">
                        {isSinglePortalSidebar && (
                            <SidebarGroupLabel className="px-2 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                {t(group.labelKey)}
                            </SidebarGroupLabel>
                        )}
                        <SidebarMenu className="gap-0.5">
                            {group.items.map((item) => {
                                const Icon = item.icon;
                                const label = t(item.labelKey);
                                const isPortalRoot =
                                    isSinglePortalSidebar && item.href === group.items[0]?.href;
                                const active = isPortalRoot
                                    ? isCurrentUrl(item.href)
                                    : isCurrentUrl(item.href) || (isSinglePortalSidebar && isCurrentOrParentUrl(item.href));

                                return (
                                    <SidebarMenuItem key={item.id}>
                                        <SidebarMenuButton
                                            asChild
                                            isActive={active}
                                            tooltip={{ children: label }}
                                            className="h-9 rounded-md font-medium"
                                        >
                                            <Link href={item.href} prefetch>
                                                <Icon className="h-4 w-4 shrink-0" />
                                                <span className="truncate">{label}</span>
                                            </Link>
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                );
                            })}
                        </SidebarMenu>
                    </SidebarGroup>
                ))}

                {pinnedGroups.length > 0 && collapsibleGroups.length > 0 && (
                    <SidebarSeparator className="my-1.5 opacity-60" />
                )}

                {/* Collapsible 4 domain sections for Administration & Functional Roles */}
                {collapsibleGroups.length > 0 && (
                    <SidebarGroup className="px-2 py-0">
                        <SidebarMenu className="gap-1">
                            {collapsibleGroups.map((group) => {
                                const GroupIcon = group.icon;
                                const groupLabel = t(group.labelKey);
                                const isGroupActive = group.id === activeGroupId;
                                const isOpen = Boolean(openGroups[group.id]);

                                return (
                                    <Collapsible
                                        key={group.id}
                                        asChild
                                        open={isOpen}
                                        onOpenChange={(open) => toggleGroup(group.id, open)}
                                        className="group/collapsible"
                                    >
                                        <SidebarMenuItem>
                                            <CollapsibleTrigger asChild>
                                                <SidebarMenuButton
                                                    tooltip={{ children: groupLabel }}
                                                    isActive={isGroupActive && !isOpen}
                                                    className="h-9 rounded-md font-medium text-sidebar-foreground/90 transition-colors hover:bg-sidebar-accent hover:text-sidebar-accent-foreground data-[active=true]:bg-sidebar-accent/80 data-[active=true]:font-semibold"
                                                >
                                                    <GroupIcon
                                                        className={`h-4 w-4 shrink-0 ${
                                                            isGroupActive
                                                                ? 'text-primary'
                                                                : 'text-sidebar-foreground/65'
                                                        }`}
                                                    />
                                                    <span className="truncate">{groupLabel}</span>
                                                    <span className="ms-auto flex items-center gap-1.5 group-data-[collapsible=icon]:hidden">
                                                        <span className="rounded-full bg-sidebar-accent px-1.5 py-0.5 text-[10px] leading-none font-medium text-sidebar-foreground/70">
                                                            {formatNumber(group.items.length)}
                                                        </span>
                                                        <ChevronRight className="h-3.5 w-3.5 text-sidebar-foreground/60 transition-transform duration-200 rtl:rotate-180 group-data-[state=open]/collapsible:rotate-90" />
                                                    </span>
                                                </SidebarMenuButton>
                                            </CollapsibleTrigger>

                                            <CollapsibleContent className="overflow-hidden">
                                                <SidebarMenuSub className="mt-1 space-y-0.5 border-sidebar-border/70">
                                                    {group.items.map((item) => {
                                                        const ItemIcon = item.icon;
                                                        const itemLabel = t(item.labelKey);
                                                        const active = isCurrentUrl(item.href);

                                                        return (
                                                            <SidebarMenuSubItem key={item.id}>
                                                                <SidebarMenuSubButton
                                                                    asChild
                                                                    isActive={active}
                                                                    className="h-8 rounded-md text-[13px] transition-colors data-[active=true]:bg-sidebar-accent data-[active=true]:font-semibold data-[active=true]:text-sidebar-accent-foreground"
                                                                >
                                                                    <Link href={item.href} prefetch>
                                                                        <ItemIcon className="h-3.5 w-3.5 shrink-0 opacity-75" />
                                                                        <span className="truncate">{itemLabel}</span>
                                                                        {item.id === 'attendance-hub' && sidebarBadges.attendance ? (
                                                                            <span className="ms-auto rounded-full bg-destructive px-1.5 py-0.5 text-[10px] leading-none font-semibold text-destructive-foreground">
                                                                                {formatNumber(sidebarBadges.attendance)}
                                                                            </span>
                                                                        ) : null}
                                                                        {item.id === 'learning-hub' && sidebarBadges.learning ? (
                                                                            <span className="ms-auto rounded-full bg-amber-600 px-1.5 py-0.5 text-[10px] leading-none font-semibold text-white">
                                                                                {formatNumber(sidebarBadges.learning)}
                                                                            </span>
                                                                        ) : null}
                                                                    </Link>
                                                                </SidebarMenuSubButton>
                                                            </SidebarMenuSubItem>
                                                        );
                                                    })}
                                                </SidebarMenuSub>
                                            </CollapsibleContent>
                                        </SidebarMenuItem>
                                    </Collapsible>
                                );
                            })}
                        </SidebarMenu>
                    </SidebarGroup>
                )}
            </SidebarContent>

            <SidebarFooter className="border-t border-sidebar-border/60 pt-2">
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
