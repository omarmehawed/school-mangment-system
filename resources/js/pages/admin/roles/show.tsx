import { Head, Link, router } from '@inertiajs/react';
import { Loader2, Search, ShieldAlert } from 'lucide-react';
import { useMemo, useState } from 'react';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type RoleModel = {
    id: number;
    name: string;
    display_name_en: string | null;
    display_name_ar: string | null;
    description_en: string | null;
    description_ar: string | null;
    scope: string;
    is_system: boolean;
    is_protected: boolean;
    is_active: boolean;
};

type PermissionItem = {
    id: number;
    name: string;
    module: string;
    display_name_en: string | null;
    display_name_ar: string | null;
};

type AssignedUser = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    status: string;
};

type Props = {
    role: RoleModel;
    assignedPermissions: string[];
    permissionsByModule: Record<string, PermissionItem[]>;
    users: { data: AssignedUser[]; total: number };
};

/**
 * AD-4: Sensitive governance permissions (D1, D3, D9, D10, D11) highlighted with explicit descriptions.
 */
const SENSITIVE_PERMISSION_HINTS: Record<string, { en: string; ar: string }> = {
    'finance.expenses.void': {
        en: 'D9: Void paid expenses with reason & audit trail (replaces hard delete).',
        ar: 'D9: إلغاء/عكس المصروفات المدفوعة مع سبب وسجل تدقيق (بدلاً من الحذف).',
    },
    'finance.payments.reconcile': {
        en: 'D10: Verify and manually confirm lost-callback online payment attempts with evidence.',
        ar: 'D10: التحقق والتأكيد اليدوي لمحاولات الدفع الإلكتروني المعلقة مع إرفاق الدليل.',
    },
    'finance.scope.all_branches': {
        en: 'D1: Opt-in school-wide financial visibility across all branches.',
        ar: 'D1: صلاحية اختيارية لعرض وإدارة المالية على مستوى جميع فروع المدرسة.',
    },
    'finance.refunds.manage': {
        en: 'F-10: Record manual external refunds (InstaPay, wallet, bank transfer, cash).',
        ar: 'F-10: تسجيل المبالغ المستردة يدوياً (إنستاباي، محفظة، تحويل بنكي، نقدي).',
    },
    'finance.discounts.approve': {
        en: 'D3: Approve custom student fee discounts within configured policy thresholds.',
        ar: 'D3: اعتماد خصومات المصروفات المخصصة وفق حدود الصلاحية المعتمدة.',
    },
    'attendance.gate.record': {
        en: 'D11: Record manual school gate entry/exit fallback movements with mandatory reason.',
        ar: 'D11: تسجيل حركة دخول وخروج البوابة المدرسية يدوياً مع سبب إلزامي.',
    },
    'attendance.gate.view': {
        en: 'D11: View physical school gate movement logs and daily exceptions.',
        ar: 'D11: عرض سجل حركة البوابة المدرسية وتقارير الاستثناءات اليومية.',
    },
};

export default function RolesShow({ role, assignedPermissions, permissionsByModule, users }: Props) {
    const { locale, t, localized, enumLabel, formatNumber } = useLocale();
    const isAr = locale === 'ar';
    const [selected, setSelected] = useState<string[]>(assignedPermissions);
    const [permSearch, setPermSearch] = useState('');
    const [saving, setSaving] = useState(false);

    const roleLabel = localized(role, 'display_name') || role.name;
    const roleDescription = localized(role, 'description') || t('roles.show_description');

    const togglePerm = (name: string) => {
        if (role.is_protected) return;
        setSelected((prev) => (prev.includes(name) ? prev.filter((p) => p !== name) : [...prev, name]));
    };

    const toggleModule = (perms: PermissionItem[], enable: boolean) => {
        if (role.is_protected) return;
        const names = perms.map((p) => p.name);
        setSelected((prev) =>
            enable ? Array.from(new Set([...prev, ...names])) : prev.filter((p) => !names.includes(p)),
        );
    };

    const savePermissions = () => {
        setSaving(true);
        router.put(
            `/admin/roles/${role.id}/permissions`,
            { permissions: selected },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
            },
        );
    };

    const filteredModules = useMemo(() => {
        const q = permSearch.trim().toLowerCase();
        if (!q) return Object.entries(permissionsByModule);

        return Object.entries(permissionsByModule)
            .map(([module, perms]): [string, PermissionItem[]] => [
                module,
                perms.filter((p) => {
                    const haystack = [
                        module,
                        p.name,
                        p.display_name_en ?? '',
                        p.display_name_ar ?? '',
                        SENSITIVE_PERMISSION_HINTS[p.name]?.en ?? '',
                        SENSITIVE_PERMISSION_HINTS[p.name]?.ar ?? '',
                    ]
                        .join(' ')
                        .toLowerCase();
                    return haystack.includes(q);
                }),
            ])
            .filter(([, perms]) => perms.length > 0);
    }, [permissionsByModule, permSearch]);

    useBreadcrumbs([
        { title: t('navigation.roles'), href: '/admin/roles' },
        { title: roleLabel, href: `/admin/roles/${role.id}` },
    ]);

    return (
        <div className="space-y-6">
            <Head title={roleLabel} />

            <PageHeader
                title={roleLabel}
                description={roleDescription}
                badge={<Badge variant="outline">{enumLabel('scope', role.scope)}</Badge>}
                actions={
                    <>
                        <Button asChild variant="outline">
                            <Link href={`/admin/roles/${role.id}/edit`}>{t('actions.edit')}</Link>
                        </Button>
                        <Button variant="outline" onClick={() => router.post(`/admin/roles/${role.id}/duplicate`)}>
                            {t('actions.duplicate')}
                        </Button>
                    </>
                }
            />

            <Card className="bg-white">
                <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <CardTitle>{t('roles.permission_matrix', { count: formatNumber(selected.length) })}</CardTitle>
                    <div className="flex flex-wrap items-center gap-2">
                        <div className="relative">
                            <Search className="pointer-events-none absolute start-2.5 top-2.5 h-4 w-4 text-muted-foreground" />
                            <Input
                                value={permSearch}
                                onChange={(e) => setPermSearch(e.target.value)}
                                placeholder={isAr ? 'ابحث في الصلاحيات...' : 'Filter permissions...'}
                                className="h-9 w-56 ps-8 text-sm"
                                data-test="role-permissions-search"
                            />
                        </div>
                        {!role.is_protected && (
                            <Button onClick={savePermissions} disabled={saving}>
                                {saving && <Loader2 className="me-1.5 h-4 w-4 animate-spin" />}
                                {t('actions.save')}
                            </Button>
                        )}
                    </div>
                </CardHeader>
                <CardContent className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    {filteredModules.map(([module, perms]) => {
                        const allChecked = perms.every((p) => selected.includes(p.name));
                        return (
                            <div key={module} className="rounded-lg border p-3.5">
                                <div className="mb-2.5 flex items-center justify-between gap-2 border-b pb-2">
                                    <div className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                        {module.replace(/_/g, ' ')} ({perms.length})
                                    </div>
                                    {!role.is_protected && (
                                        <button
                                            type="button"
                                            onClick={() => toggleModule(perms, !allChecked)}
                                            className="text-[11px] font-medium text-primary hover:underline"
                                        >
                                            {allChecked
                                                ? isAr
                                                    ? 'إلغاء الكل'
                                                    : 'Clear'
                                                : isAr
                                                  ? 'تحديد الكل'
                                                  : 'Select all'}
                                        </button>
                                    )}
                                </div>
                                <div className="space-y-2">
                                    {perms.map((p) => {
                                        const sensitiveHint = SENSITIVE_PERMISSION_HINTS[p.name];
                                        return (
                                            <label key={p.id} className="flex items-start gap-2 text-sm">
                                                <input
                                                    type="checkbox"
                                                    className="mt-1"
                                                    checked={selected.includes(p.name)}
                                                    disabled={role.is_protected}
                                                    onChange={() => togglePerm(p.name)}
                                                />
                                                <div className="min-w-0 flex-1">
                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                        <span>{localized(p, 'display_name') || p.name}</span>
                                                        {sensitiveHint && (
                                                            <Badge
                                                                variant="outline"
                                                                className="border-amber-300 bg-amber-50 px-1.5 py-0 text-[10px] text-amber-900"
                                                            >
                                                                <ShieldAlert className="me-0.5 h-2.5 w-2.5" />
                                                                {isAr ? 'حساسة' : 'Sensitive'}
                                                            </Badge>
                                                        )}
                                                    </div>
                                                    {sensitiveHint && (
                                                        <p className="mt-0.5 text-[11px] text-muted-foreground">
                                                            {isAr ? sensitiveHint.ar : sensitiveHint.en}
                                                        </p>
                                                    )}
                                                </div>
                                            </label>
                                        );
                                    })}
                                </div>
                            </div>
                        );
                    })}
                </CardContent>
            </Card>

            <Card className="bg-white">
                <CardHeader>
                    <CardTitle>{t('roles.assigned_users', { count: formatNumber(users.total) })}</CardTitle>
                </CardHeader>
                <CardContent>
                    {users.data.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('roles.no_users_assigned')}</p>
                    ) : (
                        <div className="space-y-2">
                            {users.data.map((u) => (
                                <div key={u.id} className="flex items-center justify-between rounded border p-2 text-sm">
                                    <div>
                                        <Link href={`/admin/users/${u.id}`} className="font-medium underline">
                                            {u.name}
                                        </Link>{' '}
                                        <LtrText className="font-mono text-xs text-muted-foreground">@{u.username}</LtrText>
                                    </div>
                                    <StatusBadge status={u.status} />
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
