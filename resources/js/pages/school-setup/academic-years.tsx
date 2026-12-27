import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowUpRight, Calendar, CheckCircle2, Eye, Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type AcademicYearRow = {
    id: number;
    code: string;
    name_en: string;
    name_ar: string;
    start_date: string;
    end_date: string;
    status: string;
    is_current: boolean;
    description: string | null;
    terms_count: number;
};

type Props = {
    academicYears: { data: AcademicYearRow[]; links: Array<{ url: string | null; label: string; active: boolean }>; total: number };
    statuses: string[];
    filters: { search: string; status: string; current_only: string };
};

export default function AcademicYearsPage({ academicYears, statuses, filters }: Props) {
    const { locale, t, localized, formatDate } = useLocale();
    const isAr = locale === 'ar';
    const dialog = useResourceDialog<AcademicYearRow>();

    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [currentOnly, setCurrentOnly] = useState(filters.current_only);

    useInstantSearch('/school-setup/academic-years', { search, status, current_only: currentOnly });

    const form = useForm({
        name_en: '',
        name_ar: '',
        code: '',
        start_date: '',
        end_date: '',
        status: 'draft',
        description: '',
    });

    useBreadcrumbs([
        { title: t('navigation.academic_structure'), href: '/academic' },
        { title: t('navigation.academic_years'), href: '/school-setup/academic-years' },
    ]);

    const openCreate = () => {
        form.reset();
        form.clearErrors();
        dialog.openCreate();
    };

    const openEdit = (row: AcademicYearRow) => {
        form.setData({
            name_en: row.name_en,
            name_ar: row.name_ar,
            code: row.code,
            start_date: String(row.start_date).slice(0, 10),
            end_date: String(row.end_date).slice(0, 10),
            status: row.status,
            description: row.description ?? '',
        });
        form.clearErrors();
        dialog.openEdit(row);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (dialog.isEdit && dialog.editingItem) {
            form.put(`/school-setup/academic-years/${dialog.editingItem.id}`, { onSuccess: () => dialog.close() });
            return;
        }
        form.post('/school-setup/academic-years', { onSuccess: () => dialog.close() });
    };

    return (
        <>
            <Head title={t('navigation.academic_years')} />
            <PageHeader
                title={t('navigation.academic_years')}
                description={isAr ? 'إدارة السنوات الدراسية والتبديل لتصفح أي عام دراسي سابق دون تغيير العام الحالي.' : 'Manage academic years and open any historical year in View Context without changing the current year.'}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button size="sm" variant="outline" asChild>
                            <Link href="/results/promotion-wizard">
                                <ArrowUpRight className="me-1.5 h-4 w-4 text-primary" />
                                {isAr ? 'ترحيل الطلاب للعام الجديد' : 'End-of-Year Promotion Wizard'}
                            </Link>
                        </Button>
                        <Button size="sm" onClick={openCreate}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {isAr ? 'إضافة عام دراسي' : 'Add Academic Year'}
                        </Button>
                    </div>
                }
            />

            <Card className="mb-4">
                <CardContent className="grid gap-3 p-4 sm:grid-cols-3">
                    <Input value={search} onChange={(e) => setSearch(e.target.value)} placeholder={isAr ? 'بحث بالاسم أو الكود...' : 'Instant search by name or code...'} />
                    <select value={status} onChange={(e) => setStatus(e.target.value)} className="h-9 rounded-md border bg-background px-3 text-sm">
                        <option value="">{isAr ? 'كل الحالات' : 'All Statuses'}</option>
                        {statuses.map((s) => <option key={s} value={s}>{s}</option>)}
                    </select>
                    <select value={currentOnly} onChange={(e) => setCurrentOnly(e.target.value)} className="h-9 rounded-md border bg-background px-3 text-sm">
                        <option value="">{isAr ? 'الكل (الحالي وغير الحالي)' : 'All Years'}</option>
                        <option value="yes">{isAr ? 'العام الحالي فقط' : 'Current Year Only'}</option>
                    </select>
                </CardContent>
            </Card>

            <Card>
                <CardContent className="overflow-x-auto p-0">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/40 text-xs uppercase text-muted-foreground">
                            <tr>
                                <th className="p-3 text-start">{isAr ? 'العام الدراسي' : 'Academic Year'}</th>
                                <th className="p-3 text-start">{isAr ? 'الكود' : 'Code'}</th>
                                <th className="p-3 text-start">{isAr ? 'تاريخ البداية' : 'Start Date'}</th>
                                <th className="p-3 text-start">{isAr ? 'تاريخ النهاية' : 'End Date'}</th>
                                <th className="p-3 text-start">{isAr ? 'الفصول الدراسية' : 'Terms'}</th>
                                <th className="p-3 text-start">{isAr ? 'الحالة' : 'Status'}</th>
                                <th className="p-3 text-start">{isAr ? 'الحالي' : 'Current'}</th>
                                <th className="p-3 text-end">{isAr ? 'الإجراءات' : 'Actions'}</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {academicYears.data.map((row) => (
                                <tr key={row.id} className="hover:bg-muted/20">
                                    <td className="p-3 font-medium">
                                        <div className="flex items-center gap-2">
                                            <Calendar className="h-4 w-4 text-muted-foreground" />
                                            <span>{localized(row)}</span>
                                        </div>
                                    </td>
                                    <td className="p-3"><LtrText className="font-mono text-xs">{row.code}</LtrText></td>
                                    <td className="p-3 text-xs">{formatDate(row.start_date)}</td>
                                    <td className="p-3 text-xs">{formatDate(row.end_date)}</td>
                                    <td className="p-3"><Badge variant="outline">{row.terms_count}</Badge></td>
                                    <td className="p-3"><StatusBadge status={row.status} /></td>
                                    <td className="p-3">
                                        {row.is_current ? (
                                            <Badge variant="default" className="gap-1">
                                                <CheckCircle2 className="h-3 w-3" />
                                                {isAr ? 'العام الحالي' : 'Current'}
                                            </Badge>
                                        ) : (
                                            <span className="text-xs text-muted-foreground">—</span>
                                        )}
                                    </td>
                                    <td className="p-3 text-end">
                                        <div className="flex justify-end gap-1.5">
                                            <Button
                                                size="sm"
                                                variant="default"
                                                onClick={() => router.post(`/school-setup/academic-years/${row.id}/view`)}
                                            >
                                                <Eye className="me-1 h-3.5 w-3.5" />
                                                {isAr ? 'عرض' : 'View'}
                                            </Button>
                                            <Button size="sm" variant="outline" onClick={() => openEdit(row)}>
                                                <Pencil className="h-3.5 w-3.5" />
                                            </Button>
                                            {!row.is_current && row.status !== 'closed' && row.status !== 'archived' && (
                                                <Button
                                                    size="sm"
                                                    variant="secondary"
                                                    onClick={() => router.post(`/school-setup/academic-years/${row.id}/current`)}
                                                >
                                                    {isAr ? 'تعيين كحالي' : 'Set as Current'}
                                                </Button>
                                            )}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={(o) => !o && dialog.close()}
                title={dialog.isEdit ? (isAr ? 'تعديل عام دراسي' : 'Edit Academic Year') : (isAr ? 'إنشاء عام دراسي' : 'Create Academic Year')}
                onSubmit={submit}
                processing={form.processing}
            >
                <div className="grid gap-3 md:grid-cols-2">
                    <FormField label="Name (EN)" required error={form.errors.name_en}>
                        <Input value={form.data.name_en} onChange={(e) => form.setData('name_en', e.target.value)} required />
                    </FormField>
                    <FormField label="الاسم (AR)" required error={form.errors.name_ar}>
                        <Input dir="rtl" value={form.data.name_ar} onChange={(e) => form.setData('name_ar', e.target.value)} required />
                    </FormField>
                    <FormField label="Code" required error={form.errors.code}>
                        <Input value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} placeholder="AY-2027-2028" required />
                    </FormField>
                    <FormField label="Status" error={form.errors.status}>
                        <select value={form.data.status} onChange={(e) => form.setData('status', e.target.value)} className="h-9 w-full rounded-md border bg-background px-3 text-sm">
                            {statuses.map((s) => <option key={s} value={s}>{s}</option>)}
                        </select>
                    </FormField>
                    <FormField label="Start Date" required error={form.errors.start_date}>
                        <Input type="date" value={form.data.start_date} onChange={(e) => form.setData('start_date', e.target.value)} required />
                    </FormField>
                    <FormField label="End Date" required error={form.errors.end_date}>
                        <Input type="date" value={form.data.end_date} onChange={(e) => form.setData('end_date', e.target.value)} required />
                    </FormField>
                </div>
            </FormDialog>
        </>
    );
}
