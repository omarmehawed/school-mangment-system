import { Head, Link, usePage } from '@inertiajs/react';
import { KeyRound, ShieldCheck, UserCheck, Users } from 'lucide-react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { StatusBadge } from '@/components/shared/status-badge';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useLocale } from '@/lib/i18n';
import { dashboard } from '@/routes';
import type { Auth } from '@/types';

export default function Dashboard() {
    const page = usePage<{ auth: Auth }>();
    const user = page.props.auth.user;
    const roles = page.props.auth.roles ?? [];
    const permissions = page.props.auth.permissions ?? [];
    const { locale, t } = useLocale();

    return (
        <>
            <Head title={t('navigation.dashboard')} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={`${t('dashboard.welcome')}, ${user.name}`}
                    description={locale === 'ar' ? 'ملخص مساحة العمل والحساب الحالي' : 'Current account & workspace overview'}
                    badge={<StatusBadge status={user.status ?? 'active'} />}
                />

                {/* Authentic Account-Backed Metrics (No Fabricated Business Stats) */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label={locale === 'ar' ? 'الأدوار المعينة' : 'Assigned Roles'}
                        value={roles.length}
                        icon={ShieldCheck}
                    />
                    <StatCard
                        label={locale === 'ar' ? 'الصلاحيات الفعّالة' : 'Active Permissions'}
                        value={permissions.length}
                        icon={KeyRound}
                    />
                    <StatCard
                        label={locale === 'ar' ? 'اللغة الحالية' : 'Active Language'}
                        value={locale === 'ar' ? 'العربية (RTL)' : 'English (LTR)'}
                        icon={UserCheck}
                    />
                    <StatCard
                        label={locale === 'ar' ? 'حالة الحساب' : 'Account Status'}
                        value={t(`status.${user.status ?? 'active'}`)}
                        icon={Users}
                    />
                </div>

                {/* Foundation Notice */}
                <Alert>
                    <AlertTitle>{t('common.school_name_placeholder')}</AlertTitle>
                    <AlertDescription>{t('dashboard.foundation_notice')}</AlertDescription>
                </Alert>

                {/* Quick Actions & Activity Foundation */}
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
                            <EmptyState
                                title={t('common.no_data')}
                                description={
                                    locale === 'ar'
                                        ? 'ستظهر الأنشطة المدرسية هنا عند تفعيل الوحدات الأكاديمية.'
                                        : 'Module activity feed will populate once school modules are enabled.'
                                }
                            />
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
