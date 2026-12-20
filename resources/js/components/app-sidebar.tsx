import { Link, usePage } from '@inertiajs/react';
import AppLogo from '@/components/app-logo';
import { NavUser } from '@/components/nav-user';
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
} from '@/components/ui/sidebar';
import { getVisibleNavigationGroups } from '@/config/navigation';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useLocale } from '@/lib/i18n';
import { dashboard } from '@/routes';
import type { Auth } from '@/types';

export function AppSidebar() {
    const page = usePage<{ auth?: Auth }>();
    const permissions = page.props.auth?.permissions ?? [];
    const { isRtl, t } = useLocale();
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const groups = getVisibleNavigationGroups(permissions);

    return (
        <Sidebar side={isRtl ? 'right' : 'left'} collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                {groups.map((group) => (
                    <SidebarGroup key={group.id} className="px-2 py-0">
                        <SidebarGroupLabel>{t(group.labelKey)}</SidebarGroupLabel>
                        <SidebarMenu>
                            {group.items.map((item) => {
                                const Icon = item.icon;
                                const label = t(item.labelKey);
                                return (
                                    <SidebarMenuItem key={item.id}>
                                        <SidebarMenuButton
                                            asChild
                                            isActive={isCurrentOrParentUrl(item.href)}
                                            tooltip={{ children: label }}
                                        >
                                            <Link href={item.href} prefetch>
                                                <Icon />
                                                <span>{label}</span>
                                            </Link>
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                );
                            })}
                        </SidebarMenu>
                    </SidebarGroup>
                ))}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
