import { Head, Link, router, useForm } from '@inertiajs/react';
import { AlertTriangle, BookOpen, Eye, Pencil, Plus, Sliders, UserCheck, Users } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type DeptRow = {
    id: number;
    name_ar: string;
    name_en: string;
    code: string;
    description: string | null;
    display_order: number;
    status: string;
    teachers_count: number;
    subjects_count: number;
    responsibilities_count: number;
    active_head?: {
        teacher_profile?: {
            staff_profile?: { first_name?: string | null; last_name?: string | null; first_name_en?: string | null; last_name_en?: string | null } | null;
        } | null;
    } | null;
};

type Props = {
    departments: { data: DeptRow[]; links: Array<{ url: string | null; label: string; active: boolean }>; total: number };
    stats: { total: number; active: number; assigned_teachers: number; without_head: number; assigned_subjects: number };
    statuses: string[];
    filters: { search: string; status: string; has_head: string };
};

export default function AcademicDepartmentsPage({ departments, stats, statuses, filters }: Props) {
    const { locale, t, localized, formatNumber } = useLocale();
    const isAr = locale === 'ar';
    const dialog = useResourceDialog<DeptRow>();

    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [hasHead, setHasHead] = useState(filters.has_head);

    useInstantSearch('/academic/departments', { search, status, has_head: hasHead });

    const form = useForm({
        name_en: '',
        name_ar: '',
        code: '',
        description: '',
        display_order: 1,
        status: 'active',
    });

    useBreadcrumbs([
        { title: t('navigation.academic_structure'), href: '/academic' },
        { title: t('navigation.academic_departments'), href: '/academic/departments' },
    ]);

    const headName = (row: DeptRow): string | null => {
        const sp = row.active_head?.teacher_profile?.staff_profile;
        if (!sp) return null;
        return `${sp.first_name ?? sp.first_name_en ?? ''} ${sp.last_name ?? sp.last_name_en ?? ''}`.trim() || null;
    };

    const openCreate = () => {
        form.reset();
        form.clearErrors();
        dialog.openCreate();
    };

    const openEdit = (row: DeptRow) => {
        form.setData({
            name_en: row.name_en,
            name_ar: row.name_ar,
            code: row.code,
            description: row.description ?? '',
            display_order: row.display_order,
            status: row.status,
        });
        form.clearErrors();
        dialog.openEdit(row);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (dialog.isEdit && dialog.editingItem) {
            form.put(`/academic/departments/${dialog.editingItem.id}`, { onSuccess: () => dialog.close() });
            return;
        }
        form.post('/academic/departments', { onSuccess: () => dialog.close() });
    };

    return (
        <>
            <Head title={t('navigation.academic_departments')} />
            <PageHeader
                title={t('navigation.academic_departments')}
                description={isAr ? 'إدارة الأقسام الأكاديمية ورؤساء الأقسام والمعلمين والمواد والمهام والتقارير.' : 'Manage academic departments, department heads, assigned teachers, subjects, responsibilities, and reports.'}
                actions={
                    <Button size="sm" onClick={openCreate}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {isAr ? 'إضافة قسم أكاديمي' : 'Add Department'}
                    </Button>
                }
            />

            <div className="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <StatCard label={isAr ? 'إجمالي الأقسام' : 'Total Departments'} value={formatNumber(stats.total)} icon={Sliders} />
                <StatCard label={isAr ? 'الأقسام النشطة' : 'Active Departments'} value={formatNumber(stats.active)} icon={UserCheck} />
                <StatCard label={isAr ? 'المعلمون المعينون' : 'Assigned Teachers'} value={formatNumber(stats.assigned_teachers)} icon={Users} />
                <StatCard label={isAr ? 'أقسام بدون رئيس قسم' : 'Without Dept. Head'} value={formatNumber(stats.without_head)} icon={AlertTriangle} />
                <StatCard label={isAr ? 'المواد المسندة' : 'Assigned Subjects'} value={formatNumber(stats.assigned_subjects)} icon={BookOpen} />
            </div>

            <Card className="mb-4">
                <CardContent className="grid gap-3 p-4 sm:grid-cols-3">
                    <Input value={search} onChange={(e) => setSearch(e.target.value)} placeholder={isAr ? 'بحث بالاسم أو الكود...' : 'Instant search by name or code...'} />
                    <select value={status} onChange={(e) => setStatus(e.target.value)} className="h-9 rounded-md border bg-background px-3 text-sm">
                        <option value="">{isAr ? 'كل الحالات' : 'All Statuses'}</option>
                        {statuses.map((s) => <option key={s} value={s}>{s}</option>)}
                    </select>
                    <select value={hasHead} onChange={(e) => setHasHead(e.target.value)} className="h-9 rounded-md border bg-background px-3 text-sm">
                        <option value="">{isAr ? 'رئيس القسم (الكل)' : 'Department Head (All)'}</option>
                        <option value="yes">{isAr ? 'يوجد رئيس قسم' : 'Assigned'}</option>
                        <option value="no">{isAr ? 'بدون رئيس قسم' : 'Not Assigned'}</option>
                    </select>
                </CardContent>
            </Card>

            <Card>
                <CardContent className="overflow-x-auto p-0">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/40 text-xs uppercase text-muted-foreground">
                            <tr>
                                <th className="p-3 text-start">{isAr ? 'القسم الأكاديمي' : 'Department'}</th>
                                <th className="p-3 text-start">{isAr ? 'رئيس القسم' : 'Department Head'}</th>
                                <th className="p-3 text-end">{isAr ? 'المعلمون' : 'Teachers'}</th>
                                <th className="p-3 text-end">{isAr ? 'المواد' : 'Subjects'}</th>
                                <th className="p-3 text-start">{isAr ? 'الحالة' : 'Status'}</th>
                                <th className="p-3 text-end">{isAr ? 'الإجراءات' : 'Actions'}</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {departments.data.map((row) => {
                                const head = headName(row);
                                return (
                                    <tr key={row.id} className="hover:bg-muted/20">
                                        <td className="p-3">
                                            <Link href={`/academic/departments/${row.id}`} className="font-semibold hover:underline">
                                                {localized(row)}
                                            </Link>
                                            <div><LtrText className="font-mono text-xs text-muted-foreground">{row.code}</LtrText></div>
                                        </td>
                                        <td className="p-3">
                                            {head ? (
                                                <Badge variant="secondary">{head}</Badge>
                                            ) : (
                                                <span className="text-xs text-amber-600 dark:text-amber-400">{isAr ? 'غير معيّن' : 'Not Assigned'}</span>
                                            )}
                                        </td>
                                        <td className="p-3 text-end font-mono">{formatNumber(row.teachers_count)}</td>
                                        <td className="p-3 text-end font-mono">{formatNumber(row.subjects_count)}</td>
                                        <td className="p-3"><StatusBadge status={row.status} /></td>
                                        <td className="p-3 text-end">
                                            <div className="flex justify-end gap-1.5">
                                                <Button asChild size="sm" variant="outline">
                                                    <Link href={`/academic/departments/${row.id}`}>
                                                        <Eye className="me-1 h-3.5 w-3.5" />
                                                        {isAr ? 'عرض' : 'View'}
                                                    </Link>
                                                </Button>
                                                <Button size="sm" variant="ghost" onClick={() => openEdit(row)}>
                                                    <Pencil className="h-3.5 w-3.5" />
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </CardContent>
            </Card>

            {departments.links.length > 3 && (
                <div className="mt-4 flex flex-wrap justify-end gap-1.5">
                    {departments.links.map((link, idx) => (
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
                title={dialog.isEdit ? (isAr ? 'تعديل قسم أكاديمي' : 'Edit Academic Department') : (isAr ? 'إنشاء قسم أكاديمي' : 'Create Academic Department')}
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
                        <Input value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} required />
                    </FormField>
                    <FormField label="Order" required error={form.errors.display_order}>
                        <Input type="number" min={1} value={form.data.display_order} onChange={(e) => form.setData('display_order', Number(e.target.value))} required />
                    </FormField>
                    <FormField label="Description" error={form.errors.description} className="md:col-span-2">
                        <Input value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} />
                    </FormField>
                </div>
            </FormDialog>
        </>
    );
}
