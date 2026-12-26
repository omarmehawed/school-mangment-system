import { Link, usePage } from '@inertiajs/react';
import { ChevronRight, GraduationCap, ShieldCheck, UserCheck, Users } from 'lucide-react';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { useInitials } from '@/hooks/use-initials';
import { useLocale } from '@/lib/i18n';
import { edit as editProfile } from '@/routes/profile';
import type { AccountSummary, Auth } from '@/types';

function roleMeta(account: AccountSummary, t: (key: string) => string) {
    switch (account.role_type) {
        case 'student':
            return {
                icon: GraduationCap,
                badge: t('profile.role_student'),
                badgeClass: 'bg-sky-100 text-sky-800 border-sky-200',
            };
        case 'parent':
            return {
                icon: Users,
                badge: t('profile.role_parent'),
                badgeClass: 'bg-emerald-100 text-emerald-800 border-emerald-200',
            };
        case 'teacher':
            return {
                icon: UserCheck,
                badge: t('profile.role_teacher'),
                badgeClass: 'bg-violet-100 text-violet-800 border-violet-200',
            };
        default:
            return {
                icon: ShieldCheck,
                badge: account.role_label,
                badgeClass: 'bg-amber-100 text-amber-900 border-amber-200',
            };
    }
}

export function NavUser() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const getInitials = useInitials();
    const { t } = useLocale();

    if (!auth?.user) {
        return null;
    }

    const account: AccountSummary = auth.account ?? {
        full_name: auth.user.name,
        email: auth.user.email,
        username: auth.user.username,
        phone: auth.user.phone ?? null,
        status: auth.user.status,
        avatar_url: auth.user.avatar ?? null,
        account_number: auth.user.username,
        role_type: auth.is_school_administrator ? 'administrator' : 'staff',
        role_label: auth.roles?.[0] ?? 'User',
        role_names: auth.roles ?? [],
        grade_name: null,
        class_name: null,
        student_class_label: null,
        job_title: null,
        department_name: null,
        linked_children_count: null,
        last_login_at: auth.user.last_login_at ?? null,
        created_at: auth.user.created_at ?? null,
        profile_url: '/settings/profile',
    };

    const meta = roleMeta(account, t);
    const RoleIcon = meta.icon;

    const primarySubtitle =
        account.role_type === 'student'
            ? account.account_number || account.username
            : account.email || account.username;

    const secondaryLine =
        account.role_type === 'student'
            ? account.student_class_label
            : null;

    return (
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton
                    asChild
                    size="lg"
                    tooltip={{ children: `${account.full_name} — ${t('profile.my_profile')}` }}
                    className="h-auto w-full rounded-xl border border-sidebar-border/80 bg-white/90 p-2.5 shadow-xs transition-all hover:border-primary/30 hover:bg-sidebar-accent/70 group-data-[collapsible=icon]:border-0 group-data-[collapsible=icon]:bg-transparent group-data-[collapsible=icon]:p-0 group-data-[collapsible=icon]:shadow-none"
                    data-test="sidebar-account-card"
                >
                    <Link href={editProfile()} prefetch className="flex w-full items-center gap-3">
                        <Avatar className="h-10 w-10 shrink-0 rounded-full border border-border/70">
                            <AvatarImage src={account.avatar_url ?? undefined} alt={account.full_name} />
                            <AvatarFallback className="bg-primary/10 text-xs font-semibold text-primary">
                                {getInitials(account.full_name)}
                            </AvatarFallback>
                        </Avatar>

                        <div className="min-w-0 flex-1 space-y-0.5 text-start group-data-[collapsible=icon]:hidden">
                            <div className="flex items-center justify-between gap-1.5">
                                <span className="truncate text-sm font-semibold text-foreground">
                                    {account.full_name}
                                </span>
                                <ChevronRight className="h-3.5 w-3.5 shrink-0 text-muted-foreground rtl:rotate-180" />
                            </div>

                            {primarySubtitle ? (
                                <p className="truncate text-xs text-muted-foreground" dir="ltr">
                                    {primarySubtitle}
                                </p>
                            ) : null}

                            <div className="flex flex-wrap items-center gap-1 pt-0.5">
                                <Badge
                                    variant="outline"
                                    className={`inline-flex h-5 items-center gap-1 rounded-md px-1.5 text-[10px] font-medium ${meta.badgeClass}`}
                                >
                                    <RoleIcon className="h-2.5 w-2.5 shrink-0" />
                                    <span className="truncate max-w-[115px]">{meta.badge}</span>
                                </Badge>
                                {secondaryLine ? (
                                    <span className="truncate text-[11px] font-medium text-muted-foreground">
                                        {secondaryLine}
                                    </span>
                                ) : null}
                            </div>
                        </div>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    );
}
