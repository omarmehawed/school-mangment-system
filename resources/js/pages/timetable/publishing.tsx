import { Head, Link, router, useForm } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Copy, Plus, ShieldCheck, Trash2, UploadCloud } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { TimetableWorkspaceNav } from '@/components/timetable/timetable-workspace-nav';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Option = { id: number; name_en: string; name_ar: string; branch_id?: number; academic_year_id?: number };
type VersionRow = {
    id: number;
    version_number: number;
    name_en: string;
    name_ar: string;
    status: string;
    entries_count: number;
    approved_at: string | null;
    published_at: string | null;
    branch?: Option;
    academic_year?: Option;
    academic_term?: Option | null;
    template?: Option;
};
type ValidationReport = {
    ready_to_publish: boolean;
    hard_conflicts_count: number;
    soft_warnings_count: number;
    missing_cells_count: number;
    incomplete_classes_count: number;
    total_classes_count: number;
    total_required_slots: number;
    total_filled_slots: number;
    hard_conflicts: { code: string; message_en: string; message_ar: string }[];
    soft_warnings: { code: string; message_en: string; message_ar: string }[];
    subject_load_gaps: {
        school_class_id: number;
        class_name_en: string;
        class_name_ar: string;
        subject_name_en: string;
        subject_name_ar: string;
        required: number;
        scheduled: number;
    }[];
    classes_summary: {
        school_class_id: number;
        class_name_en: string;
        class_name_ar: string;
        grade_name_en: string;
        grade_name_ar: string;
        required_slots: number;
        filled_slots: number;
        missing_slots: number;
        is_complete: boolean;
    }[];
};

type Props = {
    versions: VersionRow[];
    selectedVersion: VersionRow | null;
    validation: ValidationReport | null;
    settings: { require_approval_before_publish: boolean };
    branches: Option[];
    academicYears: Option[];
    terms: Option[];
    templates: Option[];
};

export default function TimetablePublishing({
    versions,
    selectedVersion,
    validation,
    settings,
    branches,
    academicYears,
    terms,
    templates,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('tt.workspace.title'), href: '/timetable' },
        { title: t('tt.nav.publishing'), href: '/timetable/publishing' },
    ]);

    const [createOpen, setCreateOpen] = useState(false);

    const createForm = useForm({
        branch_id: String(branches[0]?.id ?? ''),
        academic_year_id: String(academicYears[0]?.id ?? ''),
        academic_term_id: '',
        timetable_template_id: String(templates[0]?.id ?? ''),
        name_en: '',
        name_ar: '',
        notes: '',
    });

    const submitCreate = (e: FormEvent) => {
        e.preventDefault();
        createForm.post('/timetable/versions', {
            onSuccess: () => {
                createForm.reset('name_en', 'name_ar', 'notes');
                setCreateOpen(false);
            },
        });
    };

    const filteredTemplates = templates.filter((tpl) => !createForm.data.branch_id || String(tpl.branch_id) === createForm.data.branch_id);
    const filteredTerms = terms.filter((tm) => !createForm.data.academic_year_id || String(tm.academic_year_id) === createForm.data.academic_year_id);

    return (
        <>
            <Head title={t('tt.nav.publishing')} />
            <PageHeader
                title={t('tt.nav.publishing')}
                description={t('tt.publish.blocked_incomplete')}
                actions={
                    <Button onClick={() => setCreateOpen(true)}>
                        <Plus className="size-4" />
                        {isAr ? 'إنشاء مسودة إصدار جديد' : 'Create Draft Version'}
                    </Button>
                }
            />

            <TimetableWorkspaceNav active="publishing" />

            <div className="grid gap-6 lg:grid-cols-3">
                {/* Versions List */}
                <Card>
                    <CardHeader>
                        <CardTitle>{isAr ? 'إصدارات الجداول' : 'Timetable Versions'}</CardTitle>
                        <CardDescription>{isAr ? 'اختر إصداراً للفحص أو الاعتماد أو النشر' : 'Select a version to validate, approve, or publish'}</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-2.5">
                        {versions.length === 0 ? (
                            <p className="text-sm text-muted-foreground">{isAr ? 'لا توجد إصدارات بعد.' : 'No versions yet.'}</p>
                        ) : (
                            versions.map((v) => {
                                const active = selectedVersion?.id === v.id;
                                return (
                                    <div
                                        key={v.id}
                                        className={`rounded-xl border p-3 transition ${active ? 'border-primary bg-primary/5' : 'hover:bg-muted/40'}`}
                                    >
                                        <Link href={`/timetable/publishing?version_id=${v.id}`} className="block">
                                            <div className="flex items-center justify-between gap-2">
                                                <span className="text-sm font-semibold">
                                                    v{v.version_number} · {isAr ? v.name_ar : v.name_en}
                                                </span>
                                                <StatusBadge status={v.status} />
                                            </div>
                                            <div className="mt-1 text-xs text-muted-foreground">
                                                {v.branch ? (isAr ? v.branch.name_ar : v.branch.name_en) : ''} · {v.entries_count}{' '}
                                                {isAr ? 'حصة' : 'entries'}
                                            </div>
                                        </Link>
                                        <div className="mt-2 flex flex-wrap gap-1.5">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                className="h-7 px-2 text-xs"
                                                onClick={() => router.post(`/timetable/versions/${v.id}/clone`)}
                                            >
                                                <Copy className="size-3" />
                                                {isAr ? 'نسخ كمسودة' : 'Clone'}
                                            </Button>
                                            {v.status === 'draft' && (
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    className="h-7 px-2 text-xs text-destructive"
                                                    onClick={() => {
                                                        if (confirm(isAr ? 'حذف هذه المسودة؟' : 'Delete this draft?')) {
                                                            router.delete(`/timetable/versions/${v.id}`);
                                                        }
                                                    }}
                                                >
                                                    <Trash2 className="size-3" />
                                                </Button>
                                            )}
                                        </div>
                                    </div>
                                );
                            })
                        )}
                    </CardContent>
                </Card>

                {/* Validation & Completeness Gate */}
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <CardTitle>
                                    {selectedVersion
                                        ? `v${selectedVersion.version_number} — ${isAr ? selectedVersion.name_ar : selectedVersion.name_en}`
                                        : isAr
                                          ? 'تقرير الاكتمال والتعارضات'
                                          : 'Completeness & Conflict Report'}
                                </CardTitle>
                                <CardDescription>
                                    {isAr
                                        ? 'يتم التحقق من كل فصل وكل حصة دراسية قبل السماح بالنشر للطلاب'
                                        : 'Checks every active branch class and every teaching period cell before permitting student publication'}
                                </CardDescription>
                            </div>
                            {selectedVersion && validation && (
                                <div className="flex flex-wrap gap-2">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => router.post(`/timetable/versions/${selectedVersion.id}/validate`)}
                                    >
                                        <ShieldCheck className="size-4" />
                                        {isAr ? 'فحص الآن' : 'Validate'}
                                    </Button>
                                    {settings.require_approval_before_publish && !selectedVersion.approved_at && (
                                        <Button
                                            size="sm"
                                            variant="secondary"
                                            disabled={!validation.ready_to_publish}
                                            onClick={() => router.post(`/timetable/versions/${selectedVersion.id}/approve`)}
                                        >
                                            <CheckCircle2 className="size-4" />
                                            {isAr ? 'اعتماد' : 'Approve'}
                                        </Button>
                                    )}
                                    {selectedVersion.status !== 'published' && (
                                        <Button
                                            size="sm"
                                            disabled={!validation.ready_to_publish}
                                            onClick={() => router.post(`/timetable/versions/${selectedVersion.id}/publish`)}
                                        >
                                            <UploadCloud className="size-4" />
                                            {isAr ? 'نشر للطلاب والمعلمين' : 'Publish Timetable'}
                                        </Button>
                                    )}
                                </div>
                            )}
                        </div>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {!validation ? (
                            <p className="text-sm text-muted-foreground">{isAr ? 'اختر إصداراً لعرض التقرير.' : 'Select a version to view its validation report.'}</p>
                        ) : (
                            <>
                                {/* Gate Status Banner */}
                                <div
                                    className={`flex items-center justify-between rounded-xl border p-3.5 text-sm ${
                                        validation.ready_to_publish
                                            ? 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200'
                                            : 'border-destructive/40 bg-destructive/10 text-destructive'
                                    }`}
                                >
                                    <div className="flex items-center gap-2 font-semibold">
                                        {validation.ready_to_publish ? <CheckCircle2 className="size-5" /> : <AlertTriangle className="size-5" />}
                                        {validation.ready_to_publish
                                            ? isAr
                                                ? 'مكتمل 100% وخالٍ من التعارضات — جاهز للنشر للطلاب'
                                                : '100% Complete & Conflict-Free — Ready to Publish'
                                            : isAr
                                              ? `محجوب عن النشر: ${validation.missing_cells_count} حصة فارغة · ${validation.subject_load_gaps.length} فروق نصاب · ${validation.hard_conflicts_count} تعارض صارم`
                                              : `Blocked from Publish: ${validation.missing_cells_count} empty cells · ${validation.subject_load_gaps.length} load gaps · ${validation.hard_conflicts_count} hard conflicts`}
                                    </div>
                                    <Badge variant={validation.ready_to_publish ? 'default' : 'destructive'}>
                                        {validation.total_filled_slots}/{validation.total_required_slots}
                                    </Badge>
                                </div>

                                {/* Per-Class Completeness Grid */}
                                <div>
                                    <h4 className="mb-2 text-xs font-semibold uppercase text-muted-foreground">
                                        {isAr ? 'اكتمال الفصول في الفرع' : 'Branch Classes Completeness'}
                                    </h4>
                                    <div className="grid gap-2 sm:grid-cols-2">
                                        {validation.classes_summary.map((c) => (
                                            <Link
                                                key={c.school_class_id}
                                                href={`/timetable/builder?version_id=${selectedVersion?.id ?? ''}&school_class_id=${c.school_class_id}`}
                                                className="flex items-center justify-between rounded-lg border px-3 py-2 text-sm hover:bg-muted/40"
                                            >
                                                <div>
                                                    <div className="font-medium">{isAr ? c.class_name_ar : c.class_name_en}</div>
                                                    <div className="text-xs text-muted-foreground">{isAr ? c.grade_name_ar : c.grade_name_en}</div>
                                                </div>
                                                <Badge variant={c.is_complete ? 'default' : 'destructive'}>
                                                    {c.is_complete
                                                        ? isAr
                                                            ? 'مكتمل'
                                                            : 'Complete'
                                                        : `${c.missing_slots} ${isAr ? 'فارغة' : 'empty'}`}
                                                </Badge>
                                            </Link>
                                        ))}
                                    </div>
                                </div>

                                {/* Hard Conflicts */}
                                {validation.hard_conflicts.length > 0 && (
                                    <div>
                                        <h4 className="mb-2 text-xs font-semibold uppercase text-destructive">
                                            {isAr ? 'التعارضات الصارمة' : 'Hard Conflicts'} ({validation.hard_conflicts.length})
                                        </h4>
                                        <div className="space-y-1.5">
                                            {validation.hard_conflicts.map((c, idx) => (
                                                <div key={idx} className="rounded-lg border border-destructive/30 bg-destructive/5 px-3 py-2 text-xs text-destructive">
                                                    {isAr ? c.message_ar : c.message_en}
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                )}

                                {/* Subject Load Gaps */}
                                {validation.subject_load_gaps.length > 0 && (
                                    <div>
                                        <h4 className="mb-2 text-xs font-semibold uppercase text-amber-700 dark:text-amber-400">
                                            {isAr ? 'فروق نصاب المواد الأسبوعي' : 'Subject Weekly Load Gaps'} ({validation.subject_load_gaps.length})
                                        </h4>
                                        <div className="overflow-x-auto rounded-lg border">
                                            <table className="w-full text-xs">
                                                <thead className="bg-muted/50">
                                                    <tr>
                                                        <th className="px-2.5 py-1.5 text-start">{isAr ? 'الفصل' : 'Class'}</th>
                                                        <th className="px-2.5 py-1.5 text-start">{isAr ? 'المادة' : 'Subject'}</th>
                                                        <th className="px-2.5 py-1.5 text-center">{isAr ? 'المطلوب' : 'Required'}</th>
                                                        <th className="px-2.5 py-1.5 text-center">{isAr ? 'المجدول' : 'Scheduled'}</th>
                                                    </tr>
                                                </thead>
                                                <tbody className="divide-y">
                                                    {validation.subject_load_gaps.map((g, i) => (
                                                        <tr key={i}>
                                                            <td className="px-2.5 py-1.5">{isAr ? g.class_name_ar : g.class_name_en}</td>
                                                            <td className="px-2.5 py-1.5">{isAr ? g.subject_name_ar : g.subject_name_en}</td>
                                                            <td className="px-2.5 py-1.5 text-center">{g.required}</td>
                                                            <td className="px-2.5 py-1.5 text-center font-semibold text-destructive">{g.scheduled}</td>
                                                        </tr>
                                                    ))}
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                )}
                            </>
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* Create Draft Version Dialog */}
            <FormDialog
                open={createOpen}
                onOpenChange={setCreateOpen}
                title={isAr ? 'إنشاء مسودة إصدار جدول' : 'Create Draft Timetable Version'}
                onSubmit={submitCreate}
                processing={createForm.processing}
            >
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={isAr ? 'الفرع' : 'Branch'} required>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                            value={createForm.data.branch_id}
                            onChange={(e) => createForm.setData('branch_id', e.target.value)}
                        >
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {isAr ? b.name_ar : b.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={isAr ? 'العام الدراسي' : 'Academic Year'} required>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                            value={createForm.data.academic_year_id}
                            onChange={(e) => createForm.setData('academic_year_id', e.target.value)}
                        >
                            {academicYears.map((y) => (
                                <option key={y.id} value={y.id}>
                                    {isAr ? y.name_ar : y.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={isAr ? 'الفصل الدراسي (اختياري)' : 'Academic Term (Optional)'}>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                            value={createForm.data.academic_term_id}
                            onChange={(e) => createForm.setData('academic_term_id', e.target.value)}
                        >
                            <option value="">{isAr ? 'العام بالكامل' : 'Full Year'}</option>
                            {filteredTerms.map((tm) => (
                                <option key={tm.id} value={tm.id}>
                                    {isAr ? tm.name_ar : tm.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={isAr ? 'قالب التوقيتات الأساسية' : 'Basic Timings Template'} required>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-2.5 text-sm"
                            value={createForm.data.timetable_template_id}
                            onChange={(e) => createForm.setData('timetable_template_id', e.target.value)}
                        >
                            {filteredTemplates.map((tpl) => (
                                <option key={tpl.id} value={tpl.id}>
                                    {isAr ? tpl.name_ar : tpl.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={isAr ? 'اسم الإصدار (عربي)' : 'Version Name (AR)'} required>
                        <Input value={createForm.data.name_ar} onChange={(e) => createForm.setData('name_ar', e.target.value)} placeholder="جدول الفصل الدراسي الأول" />
                    </FormField>
                    <FormField label={isAr ? 'اسم الإصدار (إنجليزي)' : 'Version Name (EN)'} required>
                        <Input value={createForm.data.name_en} onChange={(e) => createForm.setData('name_en', e.target.value)} placeholder="Term 1 Schedule" />
                    </FormField>
                </div>
            </FormDialog>
        </>
    );
}
