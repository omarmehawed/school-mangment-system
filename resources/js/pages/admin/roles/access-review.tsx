import { Head, Link } from '@inertiajs/react';
import { AlertTriangle, ShieldCheck, Users } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type RoleReviewRow = {
    id: number;
    name: string;
    display_name_en: string | null;
    display_name_ar: string | null;
    family: string;
    scope: string;
    is_system: boolean;
    is_active: boolean;
    users_count: number;
    permissions_count: number;
};

type UserReviewRow = {
    id: number;
    name: string;
    email: string | null;
    username: string;
    roles: string[];
    status?: string;
    effective_scope?: string;
};

type Props = {
    summary: {
        total_roles: number;
        privileged_users: number;
        unassigned_branch_scoped: number;
        multi_role_users: number;
    };
    roles: RoleReviewRow[];
    privilegedUsers: UserReviewRow[];
    unassignedBranchScopedUsers: UserReviewRow[];
    multiRoleUsers: UserReviewRow[];
};

export default function RoleAccessReviewPage({
    summary,
    roles,
    privilegedUsers,
    unassignedBranchScopedUsers,
    multiRoleUsers,
}: Props) {
    const { locale, localized } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'الأدوار والصلاحيات' : 'Roles & Permissions', href: '/admin/roles' },
        { title: isAr ? 'تقرير مراجعة الصلاحيات' : 'Role Access Review', href: '/admin/roles/access-review' },
    ]);

    return (
        <div className="space-y-6">
            <Head title={isAr ? 'مراجعة الصلاحيات والنطاقات' : 'Role Access Review'} />

            <PageHeader
                title={isAr ? 'تقرير مراجعة الأدوار والصلاحيات' : 'Role & Access Review Report'}
                description={
                    isAr
                        ? 'أداة مراجعة للقراءة فقط لكشف الحسابات ذات الصلاحيات الواسعة والمستخدمين بدون فرع معين وتعدد الأدوار.'
                        : 'Read-only governance report highlighting privileged accounts, branch-scoped users without branch assignments, and multi-role accounts.'
                }
                actions={
                    <Button variant="outline" asChild>
                        <Link href="/admin/roles">{isAr ? 'إدارة الأدوار' : 'Manage Roles'}</Link>
                    </Button>
                }
            />

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {[
                    { label: isAr ? 'إجمالي الأدوار' : 'Total Roles', val: summary.total_roles },
                    { label: isAr ? 'حسابات شاملة (School-Wide)' : 'School-Wide Accounts', val: summary.privileged_users },
                    { label: isAr ? 'مستخدمو فروع بدون فرع' : 'Unassigned Branch-Scoped', val: summary.unassigned_branch_scoped },
                    { label: isAr ? 'حسابات متعددة الأدوار' : 'Multi-Role Accounts', val: summary.multi_role_users },
                ].map((k) => (
                    <Card key={k.label} className="bg-white">
                        <CardContent className="pt-5">
                            <p className="text-xs font-medium text-muted-foreground">{k.label}</p>
                            <p className="mt-1.5 text-2xl font-bold">{k.val}</p>
                        </CardContent>
                    </Card>
                ))}
            </div>

            {unassignedBranchScopedUsers.length > 0 && (
                <Card className="border-amber-200 bg-amber-50/40">
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base text-amber-900">
                            <AlertTriangle className="h-4 w-4 text-amber-600" />
                            {isAr
                                ? 'حسابات نطاق الفرع بدون فروع مسندة (مغلقة تلقائياً)'
                                : 'Branch-Scoped Users Without Assigned Branches (Fail-Closed)'}
                        </CardTitle>
                        <CardDescription>
                            {isAr
                                ? 'هذه الحسابات لن ترى أي بيانات طلابية حتى يتم إسناد فرع واحد على الأقل لها.'
                                : 'These accounts currently see zero scoped records until assigned at least one branch.'}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{isAr ? 'المستخدم' : 'User'}</TableHead>
                                    <TableHead>{isAr ? 'الأدوار' : 'Roles'}</TableHead>
                                    <TableHead className="text-end">{isAr ? 'إجراء' : 'Action'}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {unassignedBranchScopedUsers.map((u) => (
                                    <TableRow key={u.id}>
                                        <TableCell className="font-medium">{u.name} ({u.username})</TableCell>
                                        <TableCell>{u.roles.join(', ')}</TableCell>
                                        <TableCell className="text-end">
                                            <Button size="sm" variant="outline" asChild>
                                                <Link href={`/admin/users/${u.id}`}>{isAr ? 'مراجعة' : 'Inspect'}</Link>
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            )}

            <div className="grid gap-6 lg:grid-cols-2">
                <Card className="bg-white">
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <ShieldCheck className="h-4 w-4 text-primary" />
                            {isAr ? 'عائلات الأدوار والنطاقات' : 'Role Families & Scopes'}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{isAr ? 'الدور' : 'Role'}</TableHead>
                                    <TableHead>{isAr ? 'العائلة' : 'Family'}</TableHead>
                                    <TableHead>{isAr ? 'النطاق' : 'Scope'}</TableHead>
                                    <TableHead className="text-end">{isAr ? 'المستخدمون / الصلاحيات' : 'Users / Perms'}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {roles.map((r) => (
                                    <TableRow key={r.id}>
                                        <TableCell className="font-medium">{localized(r, 'display_name') || r.name}</TableCell>
                                        <TableCell className="text-xs text-muted-foreground">{r.family}</TableCell>
                                        <TableCell><Badge variant="outline">{r.scope}</Badge></TableCell>
                                        <TableCell className="text-end text-xs">
                                            {r.users_count} / {r.permissions_count}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                <Card className="bg-white">
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Users className="h-4 w-4 text-primary" />
                            {isAr ? 'الحسابات ذات النطاق الشامل' : 'Privileged (School-Wide) Accounts'}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{isAr ? 'المستخدم' : 'User'}</TableHead>
                                    <TableHead>{isAr ? 'الأدوار' : 'Roles'}</TableHead>
                                    <TableHead className="text-end">{isAr ? 'الحساب' : 'Account'}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {privilegedUsers.map((u) => (
                                    <TableRow key={u.id}>
                                        <TableCell className="font-medium">{u.name}</TableCell>
                                        <TableCell className="text-xs">{u.roles.join(', ')}</TableCell>
                                        <TableCell className="text-end">
                                            <Button size="sm" variant="ghost" asChild>
                                                <Link href={`/admin/users/${u.id}`}>{isAr ? 'عرض' : 'View'}</Link>
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>

            {multiRoleUsers.length > 0 && (
                <Card className="bg-white">
                    <CardHeader className="pb-3">
                        <CardTitle className="text-base">{isAr ? 'المستخدمون متعددو الأدوار' : 'Multi-Role Accounts'}</CardTitle>
                    </CardHeader>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{isAr ? 'المستخدم' : 'User'}</TableHead>
                                    <TableHead>{isAr ? 'الأدوار المسندة' : 'Assigned Roles'}</TableHead>
                                    <TableHead>{isAr ? 'النطاق الفعلي' : 'Effective Scope'}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {multiRoleUsers.map((u) => (
                                    <TableRow key={u.id}>
                                        <TableCell className="font-medium">{u.name}</TableCell>
                                        <TableCell>{u.roles.join(', ')}</TableCell>
                                        <TableCell><Badge variant="secondary">{u.effective_scope}</Badge></TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            )}
        </div>
    );
}
