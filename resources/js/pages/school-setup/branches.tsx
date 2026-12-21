import { Head, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type BranchRow = {
    id: number;
    name_en: string;
    name_ar: string;
    code: string;
    branch_type: string;
    address: string | null;
    phone: string | null;
    email: string | null;
    status: string;
    is_default: boolean;
    assigned_users_count: number;
};

type Props = {
    branches: BranchRow[];
    managers: { id: number; name: string; username: string }[];
};

export default function BranchesPage({ branches, managers }: Props) {
    const { t, localized, enumLabel, formatNumber } = useLocale();
    const dialog = useResourceDialog();
    const { data, setData, post, processing, reset, isDirty, errors } = useForm({
        name_en: '',
        name_ar: '',
        code: '',
        branch_type: 'campus',
        address: '',
        phone: '',
        email: '',
        manager_user_id: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/school-setup/branches', {
            onSuccess: () => {
                reset();
                dialog.close();
            },
        });
    };

    useBreadcrumbs([
        { title: t('school_setup.section'), href: '/school-setup/profile' },
        { title: t('school_setup.branches.title'), href: '/school-setup/branches' },
    ]);

    return (
        <>
            <Head title={t('school_setup.branches.title')} />

            <PageHeader
                title={t('school_setup.branches.title')}
                description={t('school_setup.branches.description')}
                actions={
                    <Button onClick={dialog.openCreate}>
                        <Plus className="size-4" />
                        {t('school_setup.branches.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('school_setup.branches.list')} ({formatNumber(branches.length)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-3">
                    {branches.map((branch) => (
                        <div key={branch.id} className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3">
                            <div>
                                <div className="flex items-center gap-2 font-medium">
                                    <span>{localized(branch)}</span>
                                    <Badge variant="outline">{branch.code}</Badge>
                                    {branch.is_default && <Badge>{t('common.default')}</Badge>}
                                    <StatusBadge status={branch.status} />
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    {enumLabel('branch_type', branch.branch_type)} · {branch.address ?? '—'} ·{' '}
                                    {t('school_setup.branches.assigned_users', { count: formatNumber(branch.assigned_users_count) })}
                                </p>
                            </div>
                            <div className="flex gap-2">
                                {!branch.is_default && branch.status === 'active' && (
                                    <Button size="sm" variant="outline" onClick={() => router.post(`/school-setup/branches/${branch.id}/default`)}>
                                        {t('school_setup.branches.set_default')}
                                    </Button>
                                )}
                                {!branch.is_default && (
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        onClick={() =>
                                            router.patch(`/school-setup/branches/${branch.id}/status`, {
                                                status: branch.status === 'active' ? 'inactive' : 'active',
                                            })
                                        }
                                    >
                                        {branch.status === 'active' ? t('actions.deactivate') : t('actions.activate')}
                                    </Button>
                                )}
                            </div>
                        </div>
                    ))}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('school_setup.branches.create')}
                submitLabel={t('actions.create')}
                processing={processing}
                isDirty={isDirty}
                onSubmit={submit}
                onReset={() => reset()}
            >
                <FormField label={t('common.name_en')} required error={errors.name_en}>
                    <Input value={data.name_en} onChange={(e) => setData('name_en', e.target.value)} required />
                </FormField>
                <FormField label={t('common.name_ar')} required error={errors.name_ar}>
                    <Input dir="rtl" value={data.name_ar} onChange={(e) => setData('name_ar', e.target.value)} required />
                </FormField>
                <FormField label={t('school_setup.branches.branch_code')} required error={errors.code}>
                    <Input value={data.code} onChange={(e) => setData('code', e.target.value)} required />
                </FormField>
                <FormField label={t('school_setup.branches.manager')}>
                    <select
                        value={data.manager_user_id}
                        onChange={(e) => setData('manager_user_id', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">{t('common.none')}</option>
                        {managers.map((m) => (
                            <option key={m.id} value={m.id}>
                                {m.name} (@{m.username})
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('common.address')}>
                    <Input value={data.address} onChange={(e) => setData('address', e.target.value)} />
                </FormField>
            </FormDialog>
        </>
    );
}
