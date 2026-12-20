import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import AdministrationLayout from '@/layouts/administration/layout';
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
    const { locale, t } = useLocale();
    const { data, setData, post, processing, reset, errors } = useForm({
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
        post('/school-setup/branches', { onSuccess: () => reset() });
    };

    return (
        <AdministrationLayout breadcrumbs={[{ title: locale === 'ar' ? 'الفروع' : 'Branches', href: '/school-setup/branches' }]}>
            <Head title={locale === 'ar' ? 'الفروع' : 'Branches'} />

            <PageHeader
                title={locale === 'ar' ? 'إدارة فروع المدرسة' : 'Branch Management'}
                description={locale === 'ar' ? 'دعم الفرع الواحد أو الفروع المتعددة مع حماية الفرع الافتراضي' : 'Single-branch simplicity or multi-branch management with default branch protection'}
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>{locale === 'ar' ? 'قائمة الفروع' : 'Branches'} ({branches.length})</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {branches.map((branch) => (
                            <div key={branch.id} className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3">
                                <div>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span>{locale === 'ar' ? branch.name_ar : branch.name_en}</span>
                                        <Badge variant="outline">{branch.code}</Badge>
                                        {branch.is_default && <Badge>Default</Badge>}
                                        <StatusBadge status={branch.status} />
                                    </div>
                                    <p className="text-xs text-muted-foreground">
                                        {branch.branch_type} · {branch.address ?? '—'} · {branch.assigned_users_count} users
                                    </p>
                                </div>
                                <div className="flex gap-2">
                                    {!branch.is_default && branch.status === 'active' && (
                                        <Button size="sm" variant="outline" onClick={() => router.post(`/school-setup/branches/${branch.id}/default`)}>
                                            Set Default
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
                                            {branch.status === 'active' ? 'Deactivate' : 'Activate'}
                                        </Button>
                                    )}
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{locale === 'ar' ? 'إضافة فرع جديد' : 'Add Branch'}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-3">
                            <FormField label="Name (English)" required error={errors.name_en}>
                                <Input value={data.name_en} onChange={(e) => setData('name_en', e.target.value)} required />
                            </FormField>
                            <FormField label="Name (Arabic)" required error={errors.name_ar}>
                                <Input dir="rtl" value={data.name_ar} onChange={(e) => setData('name_ar', e.target.value)} required />
                            </FormField>
                            <FormField label="Branch Code" required error={errors.code}>
                                <Input value={data.code} onChange={(e) => setData('code', e.target.value)} required />
                            </FormField>
                            <FormField label="Manager">
                                <select
                                    value={data.manager_user_id}
                                    onChange={(e) => setData('manager_user_id', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    <option value="">—</option>
                                    {managers.map((m) => (
                                        <option key={m.id} value={m.id}>
                                            {m.name} (@{m.username})
                                        </option>
                                    ))}
                                </select>
                            </FormField>
                            <FormField label="Address">
                                <Input value={data.address} onChange={(e) => setData('address', e.target.value)} />
                            </FormField>
                            <Button type="submit" disabled={processing} className="w-full">
                                {t('actions.create')}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AdministrationLayout>
    );
}
