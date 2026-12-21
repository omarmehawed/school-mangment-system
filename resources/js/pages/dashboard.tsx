import { Head, Link, usePage } from '@inertiajs/react';
import { KeyRound, ShieldCheck, UserCheck, Users } from 'lucide-react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { StatusBadge } from '@/components/shared/status-badge';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { dashboard } from '@/routes';
import type { Auth } from '@/types';

export default function Dashboard() {
    const page = usePage<{ auth: Auth; school?: { name_en?: string; name_ar?: string } | null }>();
    const user = page.props.auth.user;
    const roles = page.props.auth.roles ?? [];
    const permissions = page.props.auth.permissions ?? [];
    const { locale, t, localized, enumLabel, formatNumber } = useLocale();
    const schoolName = localized(page.props.school ?? undefined, 'name') || t('common.school_name_placeholder');

    useBreadcrumbs([{ title: t('navigation.dashboard'), href: dashboard() }]);

    return (
        <>
            <Head title={t('navigation.dashboard')} />
            <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={t('dashboard.welcome', { name: user.name })}
                    description={t('dashboard.subtitle')}
                    badge={<StatusBadge status={user.status ?? 'active'} />}
                />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard label={t('dashboard.assigned_roles')} value={formatNumber(roles.length)} icon={ShieldCheck} />
                    <StatCard label={t('dashboard.active_permissions')} value={formatNumber(permissions.length)} icon={KeyRound} />
                    <StatCard
                        label={t('dashboard.active_language')}
                        value={locale === 'ar' ? t('dashboard.lang_ar') : t('dashboard.lang_en')}
                        icon={UserCheck}
                    />
                    <StatCard
                        label={t('dashboard.account_status')}
                        value={enumLabel('status', user.status ?? 'active')}
                        icon={Users}
                    />
                </div>

                <Alert>
                    <AlertTitle>{schoolName}</AlertTitle>
                    <AlertDescription>{t('dashboard.foundation_notice')}</AlertDescription>
                </Alert>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">{t('dashboard.quick_actions')}</CardTitle>
                        </CardHeader>
                        <CardContent className="flex flex-wrap gap-2">
                            {permissions.includes('users.view') && (
                                <Button asChild variant="outline">
                                    <Link href="/admin/users">{t('navigation.users')}</Link>
                                </Button>
                            )}
                            {permissions.includes('roles.view') && (
                                <Button asChild variant="outline">
                                    <Link href="/admin/roles">{t('navigation.roles')}</Link>
                                </Button>
                            )}
                            <Button asChild variant="outline">
                                <Link href="/settings/profile">{t('navigation.settings')}</Link>
                            </Button>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">{t('dashboard.recent_activity')}</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <EmptyState title={t('common.no_data')} description={t('dashboard.recent_activity_empty')} />
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}
