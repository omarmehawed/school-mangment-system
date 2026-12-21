import { Head, router, useForm } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type GuardianRow = {
    id: number;
    first_name_ar: string | null;
    last_name_ar: string | null;
    first_name_en: string | null;
    last_name_en: string | null;
    primary_phone: string;
    email: string | null;
    occupation: string | null;
    students_count: number;
};

type Props = {
    guardians: { data: GuardianRow[]; total: number };
    filters: { search: string };
};

export default function GuardiansIndex({ guardians, filters }: Props) {
    const { locale, t, formatNumber } = useLocale();
    const dialog = useResourceDialog<GuardianRow>();
    const [search, setSearch] = useState(filters.search);
    const [archiving, setArchiving] = useState<GuardianRow | null>(null);

    const form = useForm({
        first_name_ar: '',
        last_name_ar: '',
        first_name_en: '',
        last_name_en: '',
        primary_phone: '',
        email: '',
        occupation: '',
    });

    useBreadcrumbs([
        { title: t('students.section'), href: '/students' },
        { title: t('students.guardians.title'), href: '/students/guardians' },
    ]);

    const guardianName = (g: GuardianRow): string => {
        const ar = `${g.first_name_ar ?? ''} ${g.last_name_ar ?? ''}`.trim();
        const en = `${g.first_name_en ?? ''} ${g.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const openEdit = (g: GuardianRow) => {
        form.setData({
            first_name_ar: g.first_name_ar ?? '',
            last_name_ar: g.last_name_ar ?? '',
            first_name_en: g.first_name_en ?? '',
            last_name_en: g.last_name_en ?? '',
            primary_phone: g.primary_phone,
            email: g.email ?? '',
            occupation: g.occupation ?? '',
        });
        form.clearErrors();
        dialog.openEdit(g);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (dialog.isEdit && dialog.editingItem) {
            form.put(`/students/guardians/${dialog.editingItem.id}`, {
                onSuccess: () => dialog.close(),
            });
            return;
        }
        form.post('/students/guardians', {
            onSuccess: () => {
                form.reset();
                dialog.close();
            },
        });
    };

    return (
        <>
            <Head title={t('students.guardians.title')} />
            <PageHeader
                title={t('students.guardians.title')}
                description={t('students.guardians.description')}
                actions={
                    <Button
                        onClick={() => {
                            form.reset();
                            form.clearErrors();
                            dialog.openCreate();
                        }}
                    >
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('students.guardians.create')}
                    </Button>
                }
            />

            <div className="flex flex-wrap items-center gap-2">
                <Input
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    onKeyDown={(e) => e.key === 'Enter' && router.get('/students/guardians', { search }, { preserveState: true, replace: true })}
                    placeholder={t('common.search')}
                    className="max-w-xs"
                />
                <Button variant="outline" onClick={() => router.get('/students/guardians', { search }, { preserveState: true, replace: true })}>
                    {t('actions.filter')}
                </Button>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('students.guardians.title')} ({formatNumber(guardians.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {guardians.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        guardians.data.map((g) => (
                            <div key={g.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span>{guardianName(g)}</span>
                                        <Badge variant="secondary">{formatNumber(g.students_count)}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        <LtrText>{g.primary_phone}</LtrText>
                                        {g.email ? ` · ${g.email}` : ''}
                                        {g.occupation ? ` · ${g.occupation}` : ''}
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <Button size="sm" variant="outline" onClick={() => openEdit(g)}>
                                        <Pencil className="me-1 h-3.5 w-3.5" />
                                        {t('actions.edit')}
                                    </Button>
                                    <Button size="sm" variant="destructive" onClick={() => setArchiving(g)}>
                                        {t('actions.archive')}
                                    </Button>
                                </div>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={dialog.isEdit ? t('actions.edit') : t('students.guardians.create')}
                submitLabel={dialog.isEdit ? t('actions.save') : t('actions.create')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={submit}
                onReset={() => form.reset()}
            >
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('staff.fields.first_name_ar')} error={form.errors.first_name_ar}>
                        <Input value={form.data.first_name_ar} onChange={(e) => form.setData('first_name_ar', e.target.value)} />
                    </FormField>
                    <FormField label={t('staff.fields.last_name_ar')} error={form.errors.last_name_ar}>
                        <Input value={form.data.last_name_ar} onChange={(e) => form.setData('last_name_ar', e.target.value)} />
                    </FormField>
                    <FormField label={t('staff.fields.first_name_en')} error={form.errors.first_name_en}>
                        <Input value={form.data.first_name_en} onChange={(e) => form.setData('first_name_en', e.target.value)} />
                    </FormField>
                    <FormField label={t('staff.fields.last_name_en')} error={form.errors.last_name_en}>
                        <Input value={form.data.last_name_en} onChange={(e) => form.setData('last_name_en', e.target.value)} />
                    </FormField>
                </div>
                <FormField label={t('common.phone')} required error={form.errors.primary_phone}>
                    <Input value={form.data.primary_phone} onChange={(e) => form.setData('primary_phone', e.target.value)} required />
                </FormField>
                <FormField label={t('common.email')} error={form.errors.email}>
                    <Input type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                </FormField>
            </FormDialog>

            <ConfirmDialog
                open={archiving !== null}
                onOpenChange={(open) => {
                    if (!open) setArchiving(null);
                }}
                title={t('actions.archive')}
                description={archiving ? guardianName(archiving) : ''}
                confirmLabel={t('actions.archive')}
                destructive
                onConfirm={() => {
                    if (!archiving) return;
                    router.delete(`/students/guardians/${archiving.id}`, { onFinish: () => setArchiving(null) });
                }}
            />
        </>
    );
}
