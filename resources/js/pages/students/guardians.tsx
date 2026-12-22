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
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type GuardianRow = {
    id: number;
    first_name?: string | null;
    last_name?: string | null;
    full_four_part_name?: string | null;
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
    guardians: { data: GuardianRow[]; links?: Array<{ url: string | null; label: string; active: boolean }>; total: number };
    filters: { search: string };
};

export default function GuardiansIndex({ guardians, filters }: Props) {
    const { locale, t, formatNumber } = useLocale();
    const isAr = locale === 'ar';
    const dialog = useResourceDialog<GuardianRow>();
    const [search, setSearch] = useState(filters.search);
    const [archiving, setArchiving] = useState<GuardianRow | null>(null);

    useInstantSearch('/students/guardians', { search });

    const form = useForm({
        first_name: '',
        last_name: '',
        primary_phone: '',
        email: '',
        occupation: '',
    });

    useBreadcrumbs([
        { title: isAr ? 'شؤون الطلاب' : 'Student Affairs', href: '/student-affairs/dashboard' },
        { title: t('students.guardians.title'), href: '/students/guardians' },
    ]);

    const guardianName = (g: GuardianRow): string => {
        if (g.full_four_part_name) return g.full_four_part_name;
        const single = `${g.first_name ?? ''} ${g.last_name ?? ''}`.trim();
        if (single) return single;
        const ar = `${g.first_name_ar ?? ''} ${g.last_name_ar ?? ''}`.trim();
        const en = `${g.first_name_en ?? ''} ${g.last_name_en ?? ''}`.trim();
        return isAr ? ar || en : en || ar;
    };

    const openEdit = (g: GuardianRow) => {
        form.setData({
            first_name: g.first_name ?? g.first_name_en ?? g.first_name_ar ?? '',
            last_name: g.last_name ?? g.last_name_en ?? g.last_name_ar ?? '',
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
                description={isAr ? 'دليل أولياء الأمور المرتبط بشؤون الطلاب.' : 'Parent and guardian directory managed under Student Affairs.'}
                actions={
                    <Button
                        size="sm"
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

            <div className="mb-4 flex flex-wrap items-center gap-2">
                <Input
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    placeholder={isAr ? 'بحث فوري بالاسم أو الهاتف أو البريد...' : 'Instant search by name, phone, or email...'}
                    className="max-w-xs"
                />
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
                            <div key={g.id} className="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <span>{guardianName(g)}</span>
                                        <Badge variant="secondary">
                                            {g.students_count} {isAr ? 'طالب' : 'student(s)'}
                                        </Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        <LtrText>{g.primary_phone}</LtrText>
                                        {g.email ? ` • ${g.email}` : ''}
                                        {g.occupation ? ` • ${g.occupation}` : ''}
                                    </div>
                                </div>
                                <div className="flex gap-2">
                                    <Button size="sm" variant="outline" onClick={() => openEdit(g)}>
                                        <Pencil className="me-1 h-3.5 w-3.5" />
                                        {t('actions.edit')}
                                    </Button>
                                    <Button size="sm" variant="ghost" onClick={() => setArchiving(g)}>
                                        {t('actions.archive')}
                                    </Button>
                                </div>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            {guardians.links && guardians.links.length > 3 && (
                <div className="mt-4 flex flex-wrap justify-end gap-1.5">
                    {guardians.links.map((link, idx) => (
                        <Button
                            key={idx}
                            size="sm"
                            variant={link.active ? 'default' : 'outline'}
                            disabled={!link.url}
                            onClick={() => link.url && router.visit(link.url, { preserveState: true })}
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    ))}
                </div>
            )}

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={(o) => !o && dialog.close()}
                title={dialog.isEdit ? t('actions.edit') : t('students.guardians.create')}
                onSubmit={submit}
                processing={form.processing}
            >
                <div className="grid gap-3 md:grid-cols-2">
                    <FormField label={isAr ? 'الاسم الأول' : 'First Name'} required error={form.errors.first_name}>
                        <Input value={form.data.first_name} onChange={(e) => form.setData('first_name', e.target.value)} required />
                    </FormField>
                    <FormField label={isAr ? 'اسم العائلة' : 'Last Name'} required error={form.errors.last_name}>
                        <Input value={form.data.last_name} onChange={(e) => form.setData('last_name', e.target.value)} required />
                    </FormField>
                    <FormField label={t('common.phone')} required error={form.errors.primary_phone}>
                        <Input value={form.data.primary_phone} onChange={(e) => form.setData('primary_phone', e.target.value)} required />
                    </FormField>
                    <FormField label={t('common.email')} error={form.errors.email}>
                        <Input type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                    </FormField>
                    <FormField label={isAr ? 'المهنة' : 'Occupation'} error={form.errors.occupation}>
                        <Input value={form.data.occupation} onChange={(e) => form.setData('occupation', e.target.value)} />
                    </FormField>
                </div>
            </FormDialog>

            <ConfirmDialog
                open={archiving !== null}
                onOpenChange={(o) => !o && setArchiving(null)}
                title={t('actions.archive')}
                description={archiving ? guardianName(archiving) : ''}
                onConfirm={() => {
                    if (!archiving) return;
                    router.delete(`/students/guardians/${archiving.id}`, { onSuccess: () => setArchiving(null) });
                }}
            />
        </>
    );
}
