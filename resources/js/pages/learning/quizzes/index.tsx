import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    BookOpen,
    CheckCircle2,
    Clock,
    Download,
    Eye,
    FileSpreadsheet,
    FileText,
    Plus,
    Search,
    Shield,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type QuizRow = {
    id: number;
    title: string;
    description: string | null;
    subject_id: number;
    subject_name_en: string;
    subject_name_ar: string;
    academic_year_id: number;
    academic_year_name: string;
    branch_id: number;
    branch_name_en: string;
    branch_name_ar: string;
    target_class_ids: number[];
    target_classes_label: string;
    max_score: number;
    pass_mark: number;
    duration_minutes: number;
    available_from: string | null;
    available_until: string | null;
    max_attempts: number;
    status: string;
    shuffle_questions: boolean;
    shuffle_options: boolean;
    fullscreen_required: boolean;
    copy_paste_restricted: boolean;
    warnings_enabled: boolean;
    max_warnings: number;
    warning_action: string;
    manual_review_flag: boolean;
    grades_published_at: string | null;
    questions_count: number;
    attempts_count: number;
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

type Props = {
    quizzes: Paginated<QuizRow>;
    filters: {
        search: string;
        status: string;
        subject_id: number | null;
    };
    lookups: {
        subjects: SubjectOption[];
        academic_years: AcademicYearOption[];
        branches: BranchOption[];
        school_classes: SchoolClassOption[];
        statuses: string[];
        warning_actions: string[];
    };
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

function statusBadgeClass(status: string): string {
    switch (status) {
        case 'published':
            return 'bg-emerald-100 text-emerald-800';
        case 'closed':
            return 'bg-amber-100 text-amber-800';
        case 'archived':
            return 'bg-slate-200 text-slate-700';
        default:
            return 'bg-sky-100 text-sky-800';
    }
}

export default function LearningQuizzesIndexPage({ quizzes, filters, lookups }: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('learning.title'), href: '/learning' },
        { title: t('learning_quizzes.title'), href: '/learning/quizzes' },
    ]);

    const [search, setSearch] = useState(filters.search ?? '');
    const [status, setStatus] = useState(filters.status ?? '');
    const [subjectId, setSubjectId] = useState(filters.subject_id ? String(filters.subject_id) : '');
    const [createOpen, setCreateOpen] = useState(false);

    const isFirstRender = useRef(true);

    useEffect(() => {
        if (isFirstRender.current) {
            isFirstRender.current = false;
            return;
        }
        const timer = setTimeout(() => {
            router.get(
                '/learning/quizzes',
                {
                    search: search.trim() || undefined,
                    status: status || undefined,
                    subject_id: subjectId || undefined,
                },
                { preserveState: true, replace: true, preserveScroll: true },
            );
        }, 300);
        return () => clearTimeout(timer);
    }, [search, status, subjectId]);

    const defaultYear = lookups.academic_years.find((y) => y.is_current) ?? lookups.academic_years[0];
    const defaultBranch = lookups.branches[0];
    const defaultSubject = lookups.subjects[0];

    const createForm = useForm({
        title: '',
        description: '',
        subject_id: defaultSubject ? String(defaultSubject.id) : '',
        academic_year_id: defaultYear ? String(defaultYear.id) : '',
        branch_id: defaultBranch ? String(defaultBranch.id) : '',
        target_class_ids: [] as number[],
        max_score: '20',
        pass_mark: '10',
        duration_minutes: '30',
        available_from: '',
        available_until: '',
        max_attempts: '1',
        shuffle_questions: true,
        shuffle_options: true,
        fullscreen_required: false,
        copy_paste_restricted: false,
        warnings_enabled: false,
        max_warnings: '3',
        warning_action: 'flag_only',
        manual_review_flag: false,
    });

    const filteredClasses = lookups.school_classes.filter(
        (c) => !createForm.data.branch_id || String(c.branch_id) === createForm.data.branch_id,
    );

    const toggleClassSelection = (classId: number) => {
        const exists = createForm.data.target_class_ids.includes(classId);
        const next = exists
            ? createForm.data.target_class_ids.filter((id) => id !== classId)
            : [...createForm.data.target_class_ids, classId];
        createForm.setData('target_class_ids', next);
    };

    const handleCreateSubmit = (e: FormEvent) => {
        e.preventDefault();
        createForm.post('/learning/quizzes', {
            preserveScroll: true,
            onSuccess: () => {
                setCreateOpen(false);
                createForm.reset();
            },
        });
    };

    const publishedCount = quizzes.data.filter((q) => q.status === 'published').length;
    const draftCount = quizzes.data.filter((q) => q.status === 'draft').length;
    const totalAttempts = quizzes.data.reduce((sum, q) => sum + q.attempts_count, 0);

    return (
        <div className="space-y-6">
            <Head title={t('learning_quizzes.title')} />

            <PageHeader
                title={t('learning_quizzes.title')}
                description={t('learning_quizzes.subtitle')}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/learning/quizzes/templates">
                                <FileSpreadsheet className="me-1.5 h-4 w-4" />
                                {t('learning_quizzes.templates_link')}
                            </Link>
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            onClick={() => {
                                createForm.clearErrors();
                                setCreateOpen(true);
                            }}
                        >
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('learning_quizzes.create_quiz')}
                        </Button>
                    </div>
                }
            />

            {/* Mini KPI Dashboard */}
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Card>
                    <CardContent className="flex items-center justify-between p-4">
                        <div>
                            <div className="text-xs text-muted-foreground">{t('learning_quizzes.kpi_total')}</div>
                            <div className="mt-1 text-2xl font-bold">{formatNumber(quizzes.total)}</div>
                        </div>
                        <BookOpen className="h-5 w-5 text-primary/70" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between p-4">
                        <div>
                            <div className="text-xs text-muted-foreground">{t('learning_quizzes.kpi_published')}</div>
                            <div className="mt-1 text-2xl font-bold text-emerald-600">{formatNumber(publishedCount)}</div>
                        </div>
                        <CheckCircle2 className="h-5 w-5 text-emerald-600/70" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between p-4">
                        <div>
                            <div className="text-xs text-muted-foreground">{t('learning_quizzes.kpi_drafts')}</div>
                            <div className="mt-1 text-2xl font-bold text-sky-600">{formatNumber(draftCount)}</div>
                        </div>
                        <FileText className="h-5 w-5 text-sky-600/70" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between p-4">
                        <div>
                            <div className="text-xs text-muted-foreground">{t('learning_quizzes.kpi_attempts')}</div>
                            <div className="mt-1 text-2xl font-bold">{formatNumber(totalAttempts)}</div>
                        </div>
                        <Clock className="h-5 w-5 text-muted-foreground" />
                    </CardContent>
                </Card>
            </div>

            {/* Search & Filters */}
            <div className="flex flex-wrap items-center gap-3">
                <div className="relative min-w-[220px] flex-1 sm:max-w-xs">
                    <Search className="pointer-events-none absolute start-2.5 top-2.5 h-4 w-4 text-muted-foreground" />
                    <Input
                        className="ps-8"
                        value={search}
                        placeholder={t('learning_quizzes.search_placeholder')}
                        onChange={(e) => setSearch(e.target.value)}
                    />
                </div>
                <div className="w-44">
                    <select className={SELECT_CLASS} value={status} onChange={(e) => setStatus(e.target.value)}>
                        <option value="">{t('learning_quizzes.filter_all_statuses')}</option>
                        {lookups.statuses.map((st) => (
                            <option key={st} value={st}>
                                {t(`learning_quizzes.status.${st}`)}
                            </option>
                        ))}
                    </select>
                </div>
                <div className="w-52">
                    <select className={SELECT_CLASS} value={subjectId} onChange={(e) => setSubjectId(e.target.value)}>
                        <option value="">{t('learning_quizzes.filter_all_subjects')}</option>
                        {lookups.subjects.map((sub) => (
                            <option key={sub.id} value={String(sub.id)}>
                                {isAr ? sub.name_ar || sub.name_en : sub.name_en}
                            </option>
                        ))}
                    </select>
                </div>
            </div>

            {/* Paginated Quizzes Table */}
            <Card>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 text-start">{t('learning_quizzes.col_quiz')}</th>
                                    <th className="px-4 py-3 text-start">{t('learning_quizzes.col_subject')}</th>
                                    <th className="px-4 py-3 text-start">{t('learning_quizzes.col_classes')}</th>
                                    <th className="px-4 py-3 text-start">{t('learning_quizzes.col_questions')}</th>
                                    <th className="px-4 py-3 text-start">{t('learning_quizzes.col_attempts')}</th>
                                    <th className="px-4 py-3 text-start">{t('learning_quizzes.col_status')}</th>
                                    <th className="px-4 py-3 text-end">{t('learning_quizzes.col_actions')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {quizzes.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={7} className="px-4 py-10 text-center text-muted-foreground">
                                            {t('learning_quizzes.empty')}
                                        </td>
                                    </tr>
                                ) : (
                                    quizzes.data.map((quiz) => (
                                        <tr key={quiz.id} className="hover:bg-muted/20">
                                            <td className="px-4 py-3">
                                                <Link
                                                    href={`/learning/quizzes/${quiz.id}`}
                                                    className="font-medium hover:text-primary hover:underline"
                                                >
                                                    {quiz.title}
                                                </Link>
                                                <div className="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                                    <span>
                                                        {formatNumber(quiz.duration_minutes)} {t('learning_quizzes.minutes_unit')}
                                                    </span>
                                                    <span>·</span>
                                                    <span>
                                                        {t('learning_quizzes.max_score_short')}: {formatNumber(quiz.max_score)}
                                                    </span>
                                                    {(quiz.fullscreen_required ||
                                                        quiz.copy_paste_restricted ||
                                                        quiz.warnings_enabled) && (
                                                        <Badge variant="outline" className="gap-1 text-[10px]">
                                                            <Shield className="h-2.5 w-2.5" />
                                                            {t('learning_quizzes.monitored_badge')}
                                                        </Badge>
                                                    )}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3">
                                                {isAr ? quiz.subject_name_ar || quiz.subject_name_en : quiz.subject_name_en}
                                            </td>
                                            <td className="px-4 py-3 text-xs text-muted-foreground">
                                                {quiz.target_classes_label || t('learning_quizzes.all_classes')}
                                            </td>
                                            <td className="px-4 py-3 font-medium">{formatNumber(quiz.questions_count)}</td>
                                            <td className="px-4 py-3 font-medium">{formatNumber(quiz.attempts_count)}</td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${statusBadgeClass(quiz.status)}`}
                                                >
                                                    {t(`learning_quizzes.status.${quiz.status}`)}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-end">
                                                <div className="flex justify-end gap-1.5">
                                                    <Button variant="outline" size="sm" asChild>
                                                        <Link href={`/learning/quizzes/${quiz.id}`}>
                                                            <Eye className="me-1 h-3.5 w-3.5" />
                                                            {t('learning_quizzes.manage')}
                                                        </Link>
                                                    </Button>
                                                    <Button variant="ghost" size="sm" asChild>
                                                        <a href={`/learning/quizzes/${quiz.id}/export-xlsx`}>
                                                            <Download className="h-3.5 w-3.5" />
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

            {/* Pagination */}
            {quizzes.last_page > 1 && (
                <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground">
                    <span>
                        {t('learning_quizzes.page_summary', {
                            current: formatNumber(quizzes.current_page),
                            last: formatNumber(quizzes.last_page),
                            total: formatNumber(quizzes.total),
                        })}
                    </span>
                    <div className="flex items-center gap-1">
                        {quizzes.links.map((link, idx) => (
                            <Button
                                key={idx}
                                type="button"
                                size="sm"
                                variant={link.active ? 'default' : 'outline'}
                                disabled={!link.url}
                                onClick={() => link.url && router.visit(link.url, { preserveScroll: true })}
                                dangerouslySetInnerHTML={{ __html: link.label }}
                            />
                        ))}
                    </div>
                </div>
            )}

            {/* Create Quiz FormDialog */}
            <FormDialog
                open={createOpen}
                onOpenChange={setCreateOpen}
                title={t('learning_quizzes.create_quiz')}
                description={t('learning_quizzes.create_quiz_desc')}
                processing={createForm.processing}
                onSubmit={handleCreateSubmit}
            >
                <div className="max-h-[70vh] space-y-4 overflow-y-auto pe-1">
                    <FormField label={t('learning_quizzes.field_title')} required error={createForm.errors.title}>
                        <Input
                            required
                            value={createForm.data.title}
                            onChange={(e) => createForm.setData('title', e.target.value)}
                        />
                    </FormField>

                    <FormField
                        label={t('learning_quizzes.field_description')}
                        error={createForm.errors.description}
                    >
                        <textarea
                            rows={2}
                            className="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                            value={createForm.data.description}
                            onChange={(e) => createForm.setData('description', e.target.value)}
                        />
                    </FormField>

                    <div className="grid gap-3 sm:grid-cols-3">
                        <FormField
                            label={t('learning_quizzes.field_subject')}
                            required
                            error={createForm.errors.subject_id}
                        >
                            <select
                                required
                                className={SELECT_CLASS}
                                value={createForm.data.subject_id}
                                onChange={(e) => createForm.setData('subject_id', e.target.value)}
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
                            error={createForm.errors.academic_year_id}
                        >
                            <select
                                required
                                className={SELECT_CLASS}
                                value={createForm.data.academic_year_id}
                                onChange={(e) => createForm.setData('academic_year_id', e.target.value)}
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
                            error={createForm.errors.branch_id}
                        >
                            <select
                                required
                                className={SELECT_CLASS}
                                value={createForm.data.branch_id}
                                onChange={(e) => {
                                    createForm.setData('branch_id', e.target.value);
                                    createForm.setData('target_class_ids', []);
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
                            {filteredClasses.length === 0 ? (
                                <span className="text-xs text-muted-foreground">
                                    {t('learning_quizzes.no_classes_in_branch')}
                                </span>
                            ) : (
                                filteredClasses.map((cls) => {
                                    const checked = createForm.data.target_class_ids.includes(cls.id);
                                    return (
                                        <label
                                            key={cls.id}
                                            className="flex cursor-pointer items-center gap-1.5 rounded border px-2 py-1 text-xs hover:bg-muted/40"
                                        >
                                            <Checkbox
                                                checked={checked}
                                                onCheckedChange={() => toggleClassSelection(cls.id)}
                                            />
                                            <span>{isAr ? cls.name_ar || cls.name_en : cls.name_en}</span>
                                        </label>
                                    );
                                })
                            )}
                        </div>
                    </FormField>

                    <div className="grid gap-3 sm:grid-cols-4">
                        <FormField label={t('learning_quizzes.field_max_score')} error={createForm.errors.max_score}>
                            <Input
                                type="number"
                                min={1}
                                max={1000}
                                value={createForm.data.max_score}
                                onChange={(e) => createForm.setData('max_score', e.target.value)}
                            />
                        </FormField>
                        <FormField label={t('learning_quizzes.field_pass_mark')} error={createForm.errors.pass_mark}>
                            <Input
                                type="number"
                                min={0}
                                value={createForm.data.pass_mark}
                                onChange={(e) => createForm.setData('pass_mark', e.target.value)}
                            />
                        </FormField>
                        <FormField
                            label={t('learning_quizzes.field_duration')}
                            error={createForm.errors.duration_minutes}
                        >
                            <Input
                                type="number"
                                min={1}
                                max={360}
                                value={createForm.data.duration_minutes}
                                onChange={(e) => createForm.setData('duration_minutes', e.target.value)}
                            />
                        </FormField>
                        <FormField
                            label={t('learning_quizzes.field_max_attempts')}
                            error={createForm.errors.max_attempts}
                        >
                            <Input
                                type="number"
                                min={1}
                                max={10}
                                value={createForm.data.max_attempts}
                                onChange={(e) => createForm.setData('max_attempts', e.target.value)}
                            />
                        </FormField>
                    </div>

                    <div className="grid gap-3 sm:grid-cols-2">
                        <FormField
                            label={t('learning_quizzes.field_available_from')}
                            error={createForm.errors.available_from}
                        >
                            <Input
                                type="datetime-local"
                                value={createForm.data.available_from}
                                onChange={(e) => createForm.setData('available_from', e.target.value)}
                            />
                        </FormField>
                        <FormField
                            label={t('learning_quizzes.field_available_until')}
                            error={createForm.errors.available_until}
                        >
                            <Input
                                type="datetime-local"
                                value={createForm.data.available_until}
                                onChange={(e) => createForm.setData('available_until', e.target.value)}
                            />
                        </FormField>
                    </div>

                    {/* Randomization & Monitoring Settings */}
                    <div className="space-y-3 rounded-lg border bg-muted/20 p-3">
                        <div className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                            {t('learning_quizzes.monitoring_section_title')}
                        </div>
                        <div className="grid gap-2 sm:grid-cols-2">
                            <label className="flex cursor-pointer items-center gap-2 text-xs">
                                <Checkbox
                                    checked={createForm.data.shuffle_questions}
                                    onCheckedChange={(v) => createForm.setData('shuffle_questions', v === true)}
                                />
                                <span>{t('learning_quizzes.field_shuffle_questions')}</span>
                            </label>
                            <label className="flex cursor-pointer items-center gap-2 text-xs">
                                <Checkbox
                                    checked={createForm.data.shuffle_options}
                                    onCheckedChange={(v) => createForm.setData('shuffle_options', v === true)}
                                />
                                <span>{t('learning_quizzes.field_shuffle_options')}</span>
                            </label>
                            <label className="flex cursor-pointer items-center gap-2 text-xs">
                                <Checkbox
                                    checked={createForm.data.fullscreen_required}
                                    onCheckedChange={(v) => createForm.setData('fullscreen_required', v === true)}
                                />
                                <span>{t('learning_quizzes.field_fullscreen_required')}</span>
                            </label>
                            <label className="flex cursor-pointer items-center gap-2 text-xs">
                                <Checkbox
                                    checked={createForm.data.copy_paste_restricted}
                                    onCheckedChange={(v) => createForm.setData('copy_paste_restricted', v === true)}
                                />
                                <span>{t('learning_quizzes.field_copy_paste_restricted')}</span>
                            </label>
                            <label className="flex cursor-pointer items-center gap-2 text-xs">
                                <Checkbox
                                    checked={createForm.data.warnings_enabled}
                                    onCheckedChange={(v) => createForm.setData('warnings_enabled', v === true)}
                                />
                                <span>{t('learning_quizzes.field_warnings_enabled')}</span>
                            </label>
                            <label className="flex cursor-pointer items-center gap-2 text-xs">
                                <Checkbox
                                    checked={createForm.data.manual_review_flag}
                                    onCheckedChange={(v) => createForm.setData('manual_review_flag', v === true)}
                                />
                                <span>{t('learning_quizzes.field_manual_review')}</span>
                            </label>
                        </div>

                        {createForm.data.warnings_enabled && (
                            <div className="grid gap-3 pt-1 sm:grid-cols-2">
                                <FormField
                                    label={t('learning_quizzes.field_max_warnings')}
                                    error={createForm.errors.max_warnings}
                                >
                                    <Input
                                        type="number"
                                        min={0}
                                        max={3}
                                        value={createForm.data.max_warnings}
                                        onChange={(e) => createForm.setData('max_warnings', e.target.value)}
                                    />
                                </FormField>
                                <FormField
                                    label={t('learning_quizzes.field_warning_action')}
                                    error={createForm.errors.warning_action}
                                >
                                    <select
                                        className={SELECT_CLASS}
                                        value={createForm.data.warning_action}
                                        onChange={(e) => createForm.setData('warning_action', e.target.value)}
                                    >
                                        {lookups.warning_actions.map((act) => (
                                            <option key={act} value={act}>
                                                {t(`learning_quizzes.warning_action.${act}`)}
                                            </option>
                                        ))}
                                    </select>
                                </FormField>
                            </div>
                        )}
                    </div>
                </div>
            </FormDialog>
        </div>
    );
}
