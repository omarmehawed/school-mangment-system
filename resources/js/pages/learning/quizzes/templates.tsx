import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    CopyPlus,
    Download,
    FileSpreadsheet,
    Upload,
} from 'lucide-react';
import { useState } from 'react';
import type { ChangeEvent, FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type TemplateRow = {
    id: number;
    title: string;
    description: string | null;
    subject_id: number | null;
    subject_name_en: string;
    subject_name_ar: string;
    branch_id: number | null;
    schema_version: string;
    is_shared: boolean;
    questions_count: number;
    created_by_name: string | null;
    created_at: string | null;
};

type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: Array<{ url: string | null; label: string; active: boolean }>;
};

type SubjectOption = { id: number; name_en: string; name_ar: string };
type AcademicYearOption = { id: number; name: string; is_current: boolean };
type BranchOption = { id: number; name_en: string; name_ar: string };
type SchoolClassOption = { id: number; name_en: string; name_ar: string; branch_id: number };

type PreviewError = {
    row_number: number;
    field: string;
    message: string;
};

type PreviewRow = {
    row_number: number;
    question_order: number;
    question_type: string;
    question_text: string;
    points: number;
    difficulty: string;
    correct_answer: string;
    is_valid: boolean;
    row_errors: PreviewError[];
};

type ImportPreviewResult = {
    valid: boolean;
    schema_version: string;
    total_rows: number;
    valid_rows: number;
    invalid_rows: number;
    rows: PreviewRow[];
    errors: PreviewError[];
};

type Props = {
    templates: Paginated<TemplateRow>;
    schema_version: string;
    expected_headers: string[];
    lookups: {
        subjects: SubjectOption[];
        academic_years: AcademicYearOption[];
        branches: BranchOption[];
        school_classes: SchoolClassOption[];
    };
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

function getCsrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

export default function LearningQuizTemplatesPage({ templates, schema_version, expected_headers, lookups }: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('learning.title'), href: '/learning' },
        { title: t('learning_quizzes.title'), href: '/learning/quizzes' },
        { title: t('learning_quizzes.templates_title'), href: '/learning/quizzes/templates' },
    ]);

    const defaultYear = lookups.academic_years.find((y) => y.is_current) ?? lookups.academic_years[0];
    const defaultBranch = lookups.branches[0];
    const defaultSubject = lookups.subjects[0];

    // Instantiate modal state
    const [instantiateTarget, setInstantiateTarget] = useState<TemplateRow | null>(null);
    const instantiateForm = useForm({
        title: '',
        subject_id: defaultSubject ? String(defaultSubject.id) : '',
        academic_year_id: defaultYear ? String(defaultYear.id) : '',
        branch_id: defaultBranch ? String(defaultBranch.id) : '',
        target_class_ids: [] as number[],
    });

    // Import Excel modal state (2-step validated workflow)
    const [importOpen, setImportOpen] = useState(false);
    const [selectedFile, setSelectedFile] = useState<File | null>(null);
    const [previewing, setPreviewing] = useState(false);
    const [previewError, setPreviewError] = useState<string | null>(null);
    const [previewResult, setPreviewResult] = useState<ImportPreviewResult | null>(null);
    const [confirmingImport, setConfirmingImport] = useState(false);

    const [targetType, setTargetType] = useState<'quiz' | 'template'>('quiz');
    const [importTitle, setImportTitle] = useState('');
    const [importSubjectId, setImportSubjectId] = useState(defaultSubject ? String(defaultSubject.id) : '');
    const [importYearId, setImportYearId] = useState(defaultYear ? String(defaultYear.id) : '');
    const [importBranchId, setImportBranchId] = useState(defaultBranch ? String(defaultBranch.id) : '');
    const [importClassIds, setImportClassIds] = useState<number[]>([]);
    const [importDuration, setImportDuration] = useState('30');
    const [importShared, setImportShared] = useState(true);

    const openInstantiateModal = (tpl: TemplateRow) => {
        instantiateForm.setData({
            title: tpl.title,
            subject_id: tpl.subject_id ? String(tpl.subject_id) : defaultSubject ? String(defaultSubject.id) : '',
            academic_year_id: defaultYear ? String(defaultYear.id) : '',
            branch_id: tpl.branch_id ? String(tpl.branch_id) : defaultBranch ? String(defaultBranch.id) : '',
            target_class_ids: [],
        });
        instantiateForm.clearErrors();
        setInstantiateTarget(tpl);
    };

    const handleInstantiateSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (!instantiateTarget) {
            return;
        }
        instantiateForm.post(`/learning/quizzes/templates/${instantiateTarget.id}/instantiate`, {
            preserveScroll: true,
            onSuccess: () => setInstantiateTarget(null),
        });
    };

    const handleFileChange = async (e: ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0] ?? null;
        setSelectedFile(file);
        setPreviewResult(null);
        setPreviewError(null);
        if (!file) {
            return;
        }

        if (!importTitle) {
            setImportTitle(file.name.replace(/\.xlsx$/i, ''));
        }

        setPreviewing(true);
        try {
            const formData = new FormData();
            formData.append('file', file);
            const res = await fetch('/learning/quizzes/templates/import/preview', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: formData,
            });
            const payload = (await res.json()) as ImportPreviewResult & { message?: string };
            if (!res.ok) {
                setPreviewError(payload.message ?? t('learning_quizzes.import_preview_failed'));
                return;
            }
            setPreviewResult(payload);
        } catch {
            setPreviewError(t('learning_quizzes.import_preview_failed'));
        } finally {
            setPreviewing(false);
        }
    };

    const handleConfirmImport = (e: FormEvent) => {
        e.preventDefault();
        if (!selectedFile || !previewResult || !previewResult.valid || previewResult.errors.length > 0) {
            return;
        }

        setConfirmingImport(true);
        router.post(
            '/learning/quizzes/templates/import/confirm',
            {
                file: selectedFile,
                target_type: targetType,
                title: importTitle,
                subject_id: importSubjectId || null,
                academic_year_id: targetType === 'quiz' ? importYearId || null : null,
                branch_id: importBranchId || null,
                target_class_ids: targetType === 'quiz' ? importClassIds : [],
                duration_minutes: targetType === 'quiz' ? Number(importDuration) || 30 : 30,
                is_shared: importShared,
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    setImportOpen(false);
                    setSelectedFile(null);
                    setPreviewResult(null);
                    setImportTitle('');
                },
                onFinish: () => setConfirmingImport(false),
            },
        );
    };

    const instantiateClasses = lookups.school_classes.filter(
        (c) => !instantiateForm.data.branch_id || String(c.branch_id) === instantiateForm.data.branch_id,
    );
    const importClasses = lookups.school_classes.filter(
        (c) => !importBranchId || String(c.branch_id) === importBranchId,
    );

    const canConfirmImport =
        Boolean(selectedFile) &&
        Boolean(previewResult) &&
        previewResult?.valid === true &&
        (previewResult?.errors.length ?? 0) === 0 &&
        importTitle.trim() !== '' &&
        !confirmingImport;

    return (
        <div className="space-y-6">
            <Head title={t('learning_quizzes.templates_title')} />

            <PageHeader
                title={t('learning_quizzes.templates_title')}
                description={t('learning_quizzes.templates_subtitle', { version: schema_version })}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button
                            type="button"
                            size="sm"
                            onClick={() => {
                                setSelectedFile(null);
                                setPreviewResult(null);
                                setPreviewError(null);
                                setImportOpen(true);
                            }}
                        >
                            <Upload className="me-1.5 h-4 w-4" />
                            {t('learning_quizzes.import_excel_btn')}
                        </Button>
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/learning/quizzes">
                                <ArrowLeft className="me-1.5 h-4 w-4" />
                                {t('learning_quizzes.back_to_quizzes')}
                            </Link>
                        </Button>
                    </div>
                }
            />

            {/* Expected Excel Schema Reference */}
            <Card>
                <CardContent className="space-y-2 p-4 text-xs">
                    <div className="flex items-center gap-2 font-semibold text-foreground">
                        <FileSpreadsheet className="h-4 w-4 text-primary" />
                        <span>
                            {t('learning_quizzes.schema_reference_title', { version: schema_version })}
                        </span>
                    </div>
                    <div className="flex flex-wrap gap-1.5">
                        {expected_headers.map((header) => (
                            <code key={header} className="rounded bg-muted px-2 py-0.5 font-mono text-[11px]">
                                {header}
                            </code>
                        ))}
                    </div>
                </CardContent>
            </Card>

            {/* Paginated Templates Table */}
            <Card>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 text-start">{t('learning_quizzes.col_template')}</th>
                                    <th className="px-4 py-3 text-start">{t('learning_quizzes.col_subject')}</th>
                                    <th className="px-4 py-3 text-start">{t('learning_quizzes.col_questions')}</th>
                                    <th className="px-4 py-3 text-start">{t('learning_quizzes.col_visibility')}</th>
                                    <th className="px-4 py-3 text-end">{t('learning_quizzes.col_actions')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {templates.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={5} className="px-4 py-10 text-center text-muted-foreground">
                                            {t('learning_quizzes.templates_empty')}
                                        </td>
                                    </tr>
                                ) : (
                                    templates.data.map((tpl) => (
                                        <tr key={tpl.id} className="hover:bg-muted/20">
                                            <td className="px-4 py-3">
                                                <div className="font-medium">{tpl.title}</div>
                                                <div className="text-xs text-muted-foreground">
                                                    v{tpl.schema_version}
                                                    {tpl.created_by_name ? ` · ${tpl.created_by_name}` : ''}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3">
                                                {tpl.subject_id
                                                    ? isAr
                                                        ? tpl.subject_name_ar || tpl.subject_name_en
                                                        : tpl.subject_name_en
                                                    : '—'}
                                            </td>
                                            <td className="px-4 py-3 font-medium">
                                                {formatNumber(tpl.questions_count)}
                                            </td>
                                            <td className="px-4 py-3">
                                                <Badge variant="secondary">
                                                    {tpl.is_shared
                                                        ? t('learning_quizzes.shared_badge')
                                                        : t('learning_quizzes.private_badge')}
                                                </Badge>
                                            </td>
                                            <td className="px-4 py-3 text-end">
                                                <div className="flex justify-end gap-1.5">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => openInstantiateModal(tpl)}
                                                    >
                                                        <CopyPlus className="me-1 h-3.5 w-3.5" />
                                                        {t('learning_quizzes.instantiate_btn')}
                                                    </Button>
                                                    <Button variant="ghost" size="sm" asChild>
                                                        <a href={`/learning/quizzes/templates/${tpl.id}/export-xlsx`}>
                                                            <Download className="me-1 h-3.5 w-3.5" />
                                                            {t('learning_quizzes.export_xlsx')}
                                                        </a>
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            {/* Instantiate Template Dialog */}
            <FormDialog
                open={instantiateTarget !== null}
                onOpenChange={(open) => !open && setInstantiateTarget(null)}
                title={t('learning_quizzes.instantiate_title')}
                description={t('learning_quizzes.instantiate_desc')}
                processing={instantiateForm.processing}
                onSubmit={handleInstantiateSubmit}
            >
                <div className="space-y-4">
                    <FormField label={t('learning_quizzes.field_title')} error={instantiateForm.errors.title}>
                        <Input
                            value={instantiateForm.data.title}
                            onChange={(e) => instantiateForm.setData('title', e.target.value)}
                        />
                    </FormField>
                    <div className="grid gap-3 sm:grid-cols-3">
                        <FormField
                            label={t('learning_quizzes.field_subject')}
                            required
                            error={instantiateForm.errors.subject_id}
                        >
                            <select
                                required
                                className={SELECT_CLASS}
                                value={instantiateForm.data.subject_id}
                                onChange={(e) => instantiateForm.setData('subject_id', e.target.value)}
                            >
                                <option value="">{t('common.select')}</option>
                                {lookups.subjects.map((s) => (
                                    <option key={s.id} value={String(s.id)}>
                                        {isAr ? s.name_ar || s.name_en : s.name_en}
                                    </option>
                                ))}
                            </select>
                        </FormField>
                        <FormField
                            label={t('learning_quizzes.field_academic_year')}
                            required
                            error={instantiateForm.errors.academic_year_id}
                        >
                            <select
                                required
                                className={SELECT_CLASS}
                                value={instantiateForm.data.academic_year_id}
                                onChange={(e) => instantiateForm.setData('academic_year_id', e.target.value)}
                            >
                                <option value="">{t('common.select')}</option>
                                {lookups.academic_years.map((y) => (
                                    <option key={y.id} value={String(y.id)}>
                                        {y.name}
                                    </option>
                                ))}
                            </select>
                        </FormField>
                        <FormField
                            label={t('learning_quizzes.field_branch')}
                            required
                            error={instantiateForm.errors.branch_id}
                        >
                            <select
                                required
                                className={SELECT_CLASS}
                                value={instantiateForm.data.branch_id}
                                onChange={(e) => {
                                    instantiateForm.setData('branch_id', e.target.value);
                                    instantiateForm.setData('target_class_ids', []);
                                }}
                            >
                                <option value="">{t('common.select')}</option>
                                {lookups.branches.map((b) => (
                                    <option key={b.id} value={String(b.id)}>
                                        {isAr ? b.name_ar || b.name_en : b.name_en}
                                    </option>
                                ))}
                            </select>
                        </FormField>
                    </div>
                    <FormField label={t('learning_quizzes.field_target_classes')}>
                        <div className="flex max-h-28 flex-wrap gap-2 overflow-y-auto rounded-md border p-2">
                            {instantiateClasses.map((cls) => {
                                const checked = instantiateForm.data.target_class_ids.includes(cls.id);
                                return (
                                    <label
                                        key={cls.id}
                                        className="flex cursor-pointer items-center gap-1.5 rounded border px-2 py-1 text-xs"
                                    >
                                        <Checkbox
                                            checked={checked}
                                            onCheckedChange={() => {
                                                const next = checked
                                                    ? instantiateForm.data.target_class_ids.filter((id) => id !== cls.id)
                                                    : [...instantiateForm.data.target_class_ids, cls.id];
                                                instantiateForm.setData('target_class_ids', next);
                                            }}
                                        />
                                        <span>{isAr ? cls.name_ar || cls.name_en : cls.name_en}</span>
                                    </label>
                                );
                            })}
                        </div>
                    </FormField>
                </div>
            </FormDialog>

            {/* Validated 2-Step Excel Import Dialog */}
            <Dialog open={importOpen} onOpenChange={setImportOpen}>
                <DialogContent className="flex max-h-[90vh] w-[calc(100vw-1.5rem)] flex-col gap-0 overflow-hidden p-0 sm:max-w-2xl">
                    <DialogHeader className="shrink-0 border-b px-6 py-4 text-start">
                        <DialogTitle>{t('learning_quizzes.import_excel_title')}</DialogTitle>
                        <DialogDescription>{t('learning_quizzes.import_excel_desc')}</DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleConfirmImport} className="flex min-h-0 flex-1 flex-col">
                        <div className="min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-4">
                    {/* Step 1: Upload .xlsx & Preview Validation */}
                    <FormField label={t('learning_quizzes.import_step1_label')} required error={previewError ?? undefined}>
                        <Input type="file" accept=".xlsx" onChange={(e) => void handleFileChange(e)} />
                    </FormField>

                    {previewing && (
                        <div className="rounded-md bg-muted/40 p-3 text-xs text-muted-foreground">
                            {t('learning_quizzes.import_validating')}
                        </div>
                    )}

                    {previewResult && (
                        <div className="space-y-3">
                            <div
                                className={`flex items-center justify-between rounded-lg border p-3 text-xs ${
                                    previewResult.valid
                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-900'
                                        : 'border-rose-200 bg-rose-50 text-rose-900'
                                }`}
                            >
                                <div className="flex items-center gap-2 font-semibold">
                                    {previewResult.valid ? (
                                        <CheckCircle2 className="h-4 w-4 text-emerald-700" />
                                    ) : (
                                        <AlertTriangle className="h-4 w-4 text-rose-700" />
                                    )}
                                    <span>
                                        {previewResult.valid
                                            ? t('learning_quizzes.import_all_valid', {
                                                  count: formatNumber(previewResult.valid_rows),
                                              })
                                            : t('learning_quizzes.import_has_errors', {
                                                  invalid: formatNumber(previewResult.invalid_rows),
                                                  total: formatNumber(previewResult.total_rows),
                                              })}
                                    </span>
                                </div>
                                <Badge variant="outline">v{previewResult.schema_version}</Badge>
                            </div>

                            {previewResult.errors.length > 0 && (
                                <div className="max-h-36 space-y-1 overflow-y-auto rounded-md border border-rose-200 bg-rose-50/70 p-2.5 text-xs text-rose-900">
                                    {previewResult.errors.map((err, i) => (
                                        <div key={i}>
                                            <span className="font-semibold">
                                                {t('learning_quizzes.import_row_label', {
                                                    row: formatNumber(err.row_number),
                                                })}{' '}
                                                ({err.field}):
                                            </span>{' '}
                                            {err.message}
                                        </div>
                                    ))}
                                </div>
                            )}

                            {previewResult.rows.length > 0 && (
                                <div className="max-h-48 overflow-auto rounded-md border">
                                    <table className="w-full text-xs">
                                        <thead className="border-b bg-muted/40 text-muted-foreground">
                                            <tr>
                                                <th className="px-2 py-1.5 text-start">#</th>
                                                <th className="px-2 py-1.5 text-start">{t('learning_quizzes.col_type')}</th>
                                                <th className="px-2 py-1.5 text-start">{t('learning_quizzes.col_question')}</th>
                                                <th className="px-2 py-1.5 text-start">{t('learning_quizzes.points_unit')}</th>
                                                <th className="px-2 py-1.5 text-start">{t('learning_quizzes.col_status')}</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y">
                                            {previewResult.rows.map((row) => (
                                                <tr
                                                    key={row.row_number}
                                                    className={row.is_valid ? '' : 'bg-rose-50/80 text-rose-900'}
                                                >
                                                    <td className="px-2 py-1.5 font-mono">{formatNumber(row.row_number)}</td>
                                                    <td className="px-2 py-1.5">{row.question_type}</td>
                                                    <td className="max-w-[220px] truncate px-2 py-1.5">
                                                        {row.question_text}
                                                    </td>
                                                    <td className="px-2 py-1.5">{formatNumber(row.points)}</td>
                                                    <td className="px-2 py-1.5">
                                                        <Badge variant={row.is_valid ? 'secondary' : 'destructive'}>
                                                            {row.is_valid
                                                                ? t('learning_quizzes.row_valid')
                                                                : t('learning_quizzes.row_invalid')}
                                                        </Badge>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </div>
                    )}

                    {/* Step 2: Target Configuration */}
                    {previewResult && previewResult.valid && (
                        <div className="space-y-3 border-t pt-3">
                            <div className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                {t('learning_quizzes.import_step2_label')}
                            </div>
                            <div className="grid gap-3 sm:grid-cols-2">
                                <FormField label={t('learning_quizzes.import_target_type')} required>
                                    <select
                                        className={SELECT_CLASS}
                                        value={targetType}
                                        onChange={(e) => setTargetType(e.target.value as 'quiz' | 'template')}
                                    >
                                        <option value="quiz">{t('learning_quizzes.target_draft_quiz')}</option>
                                        <option value="template">{t('learning_quizzes.target_template')}</option>
                                    </select>
                                </FormField>
                                <FormField label={t('learning_quizzes.field_title')} required>
                                    <Input
                                        required
                                        value={importTitle}
                                        onChange={(e) => setImportTitle(e.target.value)}
                                    />
                                </FormField>
                            </div>

                            <div className="grid gap-3 sm:grid-cols-3">
                                <FormField label={t('learning_quizzes.field_subject')} required={targetType === 'quiz'}>
                                    <select
                                        required={targetType === 'quiz'}
                                        className={SELECT_CLASS}
                                        value={importSubjectId}
                                        onChange={(e) => setImportSubjectId(e.target.value)}
                                    >
                                        <option value="">{t('common.select')}</option>
                                        {lookups.subjects.map((s) => (
                                            <option key={s.id} value={String(s.id)}>
                                                {isAr ? s.name_ar || s.name_en : s.name_en}
                                            </option>
                                        ))}
                                    </select>
                                </FormField>
                                {targetType === 'quiz' && (
                                    <FormField label={t('learning_quizzes.field_academic_year')} required>
                                        <select
                                            required
                                            className={SELECT_CLASS}
                                            value={importYearId}
                                            onChange={(e) => setImportYearId(e.target.value)}
                                        >
                                            <option value="">{t('common.select')}</option>
                                            {lookups.academic_years.map((y) => (
                                                <option key={y.id} value={String(y.id)}>
                                                    {y.name}
                                                </option>
                                            ))}
                                        </select>
                                    </FormField>
                                )}
                                <FormField label={t('learning_quizzes.field_branch')} required={targetType === 'quiz'}>
                                    <select
                                        required={targetType === 'quiz'}
                                        className={SELECT_CLASS}
                                        value={importBranchId}
                                        onChange={(e) => {
                                            setImportBranchId(e.target.value);
                                            setImportClassIds([]);
                                        }}
                                    >
                                        <option value="">{t('common.select')}</option>
                                        {lookups.branches.map((b) => (
                                            <option key={b.id} value={String(b.id)}>
                                                {isAr ? b.name_ar || b.name_en : b.name_en}
                                            </option>
                                        ))}
                                    </select>
                                </FormField>
                            </div>

                            {targetType === 'quiz' ? (
                                <>
                                    <FormField label={t('learning_quizzes.field_duration')}>
                                        <Input
                                            type="number"
                                            min={1}
                                            max={360}
                                            value={importDuration}
                                            onChange={(e) => setImportDuration(e.target.value)}
                                        />
                                    </FormField>
                                    <FormField label={t('learning_quizzes.field_target_classes')}>
                                        <div className="flex max-h-24 flex-wrap gap-2 overflow-y-auto rounded-md border p-2">
                                            {importClasses.map((cls) => {
                                                const checked = importClassIds.includes(cls.id);
                                                return (
                                                    <label
                                                        key={cls.id}
                                                        className="flex cursor-pointer items-center gap-1.5 rounded border px-2 py-1 text-xs"
                                                    >
                                                        <Checkbox
                                                            checked={checked}
                                                            onCheckedChange={() =>
                                                                setImportClassIds((prev) =>
                                                                    checked
                                                                        ? prev.filter((id) => id !== cls.id)
                                                                        : [...prev, cls.id],
                                                                )
                                                            }
                                                        />
                                                        <span>{isAr ? cls.name_ar || cls.name_en : cls.name_en}</span>
                                                    </label>
                                                );
                                            })}
                                        </div>
                                    </FormField>
                                </>
                            ) : (
                                <label className="flex cursor-pointer items-center gap-2 text-sm">
                                    <Checkbox
                                        checked={importShared}
                                        onCheckedChange={(v) => setImportShared(v === true)}
                                    />
                                    <span>{t('learning_quizzes.field_is_shared')}</span>
                                </label>
                            )}
                        </div>
                    )}
                        </div>
                        <DialogFooter className="shrink-0 border-t px-6 py-3">
                            <Button
                                type="button"
                                variant="outline"
                                disabled={confirmingImport}
                                onClick={() => setImportOpen(false)}
                            >
                                {t('common.cancel')}
                            </Button>
                            <Button type="submit" disabled={!canConfirmImport}>
                                {confirmingImport ? t('common.saving') : t('learning_quizzes.import_confirm_btn')}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}
