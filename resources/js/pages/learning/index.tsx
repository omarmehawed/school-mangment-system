import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    BookOpen,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    ClipboardList,
    Download,
    FolderOpen,
    Plus,
    RefreshCw,
    Search,
    Sparkles,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { LearningGradingTab } from '@/components/learning/tabs/grading-tab';
import { LearningHomeworkTab } from '@/components/learning/tabs/homework-tab';
import { LearningReportsTab } from '@/components/learning/tabs/reports-tab';
import { LearningResourcesTab } from '@/components/learning/tabs/resources-tab';
import { LearningSpacesTab } from '@/components/learning/tabs/spaces-tab';
import type { CompletionGridData, HomeworkRow, Paginated, ReportRow, ResourceRow, SpaceRow, SubmissionRow } from '@/components/learning/tabs/types';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Props = {
    tab: string;
    search: string;
    reportType: string;
    submissionFilter: string;
    summary: {
        my_spaces: number;
        pending_grading: number;
        overdue_homework: number;
        published_lessons: number;
    };
    spaces: Paginated<SpaceRow>;
    spaceOptions: Array<{ id: number; school_class_id: number; subject_id: number; label_en: string; label_ar: string }>;
    homeworks: Paginated<HomeworkRow>;
    submissions: Paginated<SubmissionRow>;
    resources: Paginated<ResourceRow>;
    reportData: Paginated<ReportRow>;
    completionGrid: CompletionGridData | null;
    subjects: Array<{ id: number; name_en: string; name_ar: string }>;
    classes: Array<{ id: number; name_en: string; name_ar: string }>;
    academicYears: Array<{ id: number; name_en: string; name_ar: string; is_current: boolean }>;
    can: {
        syncSpaces: boolean;
        manageSpaces: boolean;
        authorContent: boolean;
        createHomework: boolean;
        assignMultipleClasses: boolean;
        markCompletion: boolean;
        gradeSubmissions: boolean;
        releaseGrades: boolean;
        uploadResources: boolean;
        exportReports: boolean;
    };
};

export default function LearningHubPage({
    tab,
    search,
    reportType,
    submissionFilter,
    summary,
    spaces,
    spaceOptions,
    homeworks,
    submissions,
    resources,
    reportData,
    completionGrid,
    subjects,
    classes,
    academicYears,
    can,
}: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([{ title: t('learning.title'), href: '/learning' }]);

    const [searchTerm, setSearchTerm] = useState(search);
    const [quickHwOpen, setQuickHwOpen] = useState(false);
    const [createSpaceOpen, setCreateSpaceOpen] = useState(false);
    const [resourceOpen, setResourceOpen] = useState(false);
    const [archiveResourceTarget, setArchiveResourceTarget] = useState<ResourceRow | null>(null);
    const [gradingIdx, setGradingIdx] = useState<number | null>(null);

    useEffect(() => {
        const timer = setTimeout(() => {
            if (searchTerm !== search) {
                router.get('/learning', { tab, search: searchTerm, report_type: reportType, submission_filter: submissionFilter }, { preserveState: true, replace: true });
            }
        }, 350);
        return () => clearTimeout(timer);
    }, [searchTerm]);

    const quickHwForm = useForm({
        learning_space_ids: spaceOptions[0] ? [spaceOptions[0].id] : ([] as number[]),
        title: '',
        due_at: '',
        submission_type: 'mixed',
        max_score: '10',
        instructions: '',
        status: 'published',
    });

    const spaceForm = useForm({
        school_class_id: classes[0]?.id ? String(classes[0].id) : '',
        subject_id: subjects[0]?.id ? String(subjects[0].id) : '',
        academic_year_id: academicYears[0]?.id ? String(academicYears[0].id) : '',
    });

    const resourceForm = useForm<{
        title: string;
        subject_id: string;
        category: string;
        type: 'file' | 'external_link';
        external_url: string;
        file: File | null;
    }>({
        title: '',
        subject_id: '',
        category: 'general',
        type: 'external_link',
        external_url: '',
        file: null,
    });

    const activeSubmission = gradingIdx !== null ? (submissions.data[gradingIdx] ?? null) : null;
    const gradeForm = useForm({
        earned_score: '',
        feedback: '',
        status: 'graded',
        release: true,
    });

    useEffect(() => {
        if (activeSubmission) {
            gradeForm.setData({
                earned_score: activeSubmission.earned_score ?? activeSubmission.auto_score ?? '',
                feedback: activeSubmission.feedback ?? '',
                status: 'graded',
                release: true,
            });
        }
    }, [activeSubmission?.id]);

    useEffect(() => {
        if (gradingIdx === null) return;
        const onKey = (e: KeyboardEvent) => {
            if (e.target instanceof HTMLInputElement || e.target instanceof HTMLTextAreaElement) return;
            if (e.key === 'ArrowRight' && gradingIdx < submissions.data.length - 1) setGradingIdx(gradingIdx + 1);
            if (e.key === 'ArrowLeft' && gradingIdx > 0) setGradingIdx(gradingIdx - 1);
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [gradingIdx, submissions.data.length]);

    const switchTab = (nextTab: string) => {
        router.get('/learning', { tab: nextTab, search: searchTerm, report_type: reportType, submission_filter: submissionFilter }, { preserveState: true, replace: true });
    };

    const toggleQuickSpace = (id: number) => {
        const current = quickHwForm.data.learning_space_ids;
        if (!can.assignMultipleClasses) {
            quickHwForm.setData('learning_space_ids', [id]);
            return;
        }
        quickHwForm.setData('learning_space_ids', current.includes(id) ? current.filter((x) => x !== id) : [...current, id]);
    };

    const submitQuickHw = (e: FormEvent) => {
        e.preventDefault();
        quickHwForm.post('/learning/homework', {
            preserveScroll: true,
            onSuccess: () => {
                setQuickHwOpen(false);
                quickHwForm.reset('title', 'instructions');
            },
        });
    };

    const submitCreateSpace = (e: FormEvent) => {
        e.preventDefault();
        spaceForm.post('/learning/spaces', {
            preserveScroll: true,
            onSuccess: () => setCreateSpaceOpen(false),
        });
    };

    const submitResource = (e: FormEvent) => {
        e.preventDefault();
        resourceForm.post('/learning/resources', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setResourceOpen(false);
                resourceForm.reset('title', 'external_url', 'file');
            },
        });
    };

    const submitGrade = (e: FormEvent, moveNext = false) => {
        e.preventDefault();
        if (!activeSubmission) return;
        gradeForm.post(`/learning/submissions/${activeSubmission.id}/grade`, {
            preserveScroll: true,
            onSuccess: () => {
                if (moveNext && gradingIdx !== null && gradingIdx < submissions.data.length - 1) {
                    setGradingIdx(gradingIdx + 1);
                } else if (!moveNext) {
                    setGradingIdx(null);
                }
            },
        });
    };

    const tabs = [
        { id: 'overview', label: t('learning.tabs.overview') },
        { id: 'spaces', label: t('learning.tabs.spaces') },
        { id: 'homework', label: t('learning.tabs.homework') },
        { id: 'grading', label: t('learning.tabs.grading') },
        { id: 'resources', label: t('learning.tabs.resources') },
        { id: 'progress', label: t('learning.tabs.progress') },
        { id: 'reports', label: t('learning.tabs.reports') },
    ];

    return (
        <div className="space-y-6">
            <Head title={t('learning.title')} />

            <PageHeader
                title={t('learning.title')}
                description={t('learning.subtitle')}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        {can.syncSpaces && (
                            <Button variant="outline" size="sm" onClick={() => router.post('/learning/spaces/sync', {}, { preserveScroll: true })}>
                                <RefreshCw className="me-1.5 h-4 w-4" />
                                {t('learning.sync_spaces')}
                            </Button>
                        )}
                        {can.manageSpaces && (
                            <Button variant="outline" size="sm" onClick={() => setCreateSpaceOpen(true)}>
                                <Plus className="me-1.5 h-4 w-4" />
                                {t('learning.create_space')}
                            </Button>
                        )}
                        {can.createHomework && (
                            <>
                                <Button size="sm" onClick={() => setQuickHwOpen(true)}>
                                    <Sparkles className="me-1.5 h-4 w-4" />
                                    {t('learning.quick_homework')}
                                </Button>
                                <Button variant="secondary" size="sm" asChild>
                                    <Link href="/learning/homework/editor">{t('learning.full_homework_editor')}</Link>
                                </Button>
                            </>
                        )}
                    </div>
                }
            />

            {/* Mini Dashboard */}
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Card>
                    <CardContent className="flex items-center justify-between pt-5">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('learning.kpi.my_spaces')}</p>
                            <p className="text-2xl font-bold">{formatNumber(summary.my_spaces)}</p>
                        </div>
                        <BookOpen className="h-7 w-7 text-primary/70" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between pt-5">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('learning.kpi.pending_grading')}</p>
                            <p className="text-2xl font-bold text-amber-600">{formatNumber(summary.pending_grading)}</p>
                        </div>
                        <ClipboardList className="h-7 w-7 text-amber-500/70" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between pt-5">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('learning.kpi.overdue_homework')}</p>
                            <p className="text-2xl font-bold text-rose-600">{formatNumber(summary.overdue_homework)}</p>
                        </div>
                        <CheckCircle2 className="h-7 w-7 text-rose-500/70" />
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex items-center justify-between pt-5">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('learning.kpi.published_lessons')}</p>
                            <p className="text-2xl font-bold text-emerald-600">{formatNumber(summary.published_lessons)}</p>
                        </div>
                        <FolderOpen className="h-7 w-7 text-emerald-500/70" />
                    </CardContent>
                </Card>
            </div>

            {/* Tabs + Live Search */}
            <div className="flex flex-wrap items-center justify-between gap-3 border-b pb-3">
                <div className="flex flex-wrap gap-1.5">
                    {tabs.map((item) => (
                        <Button key={item.id} size="sm" variant={tab === item.id ? 'default' : 'outline'} onClick={() => switchTab(item.id)}>
                            {item.label}
                        </Button>
                    ))}
                </div>
                <div className="relative w-full sm:w-64">
                    <Search className="pointer-events-none absolute start-2.5 top-2.5 h-4 w-4 text-muted-foreground" />
                    <Input value={searchTerm} onChange={(e) => setSearchTerm(e.target.value)} placeholder={t('common.search')} className="ps-8" />
                </div>
            </div>

            {(tab === 'overview' || tab === 'spaces' || tab === 'progress') && <LearningSpacesTab spaces={spaces} />}

            {tab === 'homework' && (
                <LearningHomeworkTab
                    homeworks={homeworks}
                    completionGrid={completionGrid}
                    canMarkCompletion={can.markCompletion}
                    canReleaseGrades={can.releaseGrades}
                />
            )}

            {tab === 'grading' && (
                <LearningGradingTab
                    submissions={submissions}
                    submissionFilter={submissionFilter}
                    canGrade={can.gradeSubmissions}
                    onOpenGrade={setGradingIdx}
                />
            )}

            {tab === 'resources' && (
                <LearningResourcesTab
                    resources={resources}
                    canUpload={can.uploadResources}
                    onOpenUpload={() => setResourceOpen(true)}
                    onArchive={setArchiveResourceTarget}
                />
            )}

            {tab === 'reports' && <LearningReportsTab reportType={reportType} reportData={reportData} canExport={can.exportReports} />}

            {/* 15-Second Quick Homework Modal */}
            <FormDialog open={quickHwOpen} onOpenChange={setQuickHwOpen} title={t('learning.quick_homework')} onSubmit={submitQuickHw} processing={quickHwForm.processing}>
                <div className="space-y-3">
                    <FormField label={t('learning.ui.title')} required error={quickHwForm.errors.title}>
                        <Input value={quickHwForm.data.title} onChange={(e) => quickHwForm.setData('title', e.target.value)} required />
                    </FormField>
                    <FormField label={t('learning.ui.target_classes')} required>
                        <div className="grid max-h-36 gap-1.5 overflow-y-auto rounded-md border p-2">
                            {spaceOptions.map((sp) => (
                                <label key={sp.id} className="flex items-center gap-2 text-sm">
                                    <input type="checkbox" checked={quickHwForm.data.learning_space_ids.includes(sp.id)} onChange={() => toggleQuickSpace(sp.id)} />
                                    <span>{isAr ? sp.label_ar : sp.label_en}</span>
                                </label>
                            ))}
                        </div>
                    </FormField>
                    <div className="grid gap-3 sm:grid-cols-2">
                        <FormField label={t('learning.ui.due_date')}>
                            <Input type="datetime-local" value={quickHwForm.data.due_at} onChange={(e) => quickHwForm.setData('due_at', e.target.value)} />
                        </FormField>
                        <FormField label={t('learning.ui.submission_type')}>
                            <select
                                className="h-9 w-full rounded-md border bg-background px-2 text-sm"
                                value={quickHwForm.data.submission_type}
                                onChange={(e) => quickHwForm.setData('submission_type', e.target.value)}
                            >
                                <option value="mixed">{t('learning.type.mixed')}</option>
                                <option value="text">{t('learning.type.text')}</option>
                                <option value="file">{t('learning.type.file')}</option>
                                <option value="no_submission">{t('learning.type.no_submission')}</option>
                            </select>
                        </FormField>
                    </div>
                    <FormField label={t('learning.ui.short_instructions')}>
                        <Input value={quickHwForm.data.instructions} onChange={(e) => quickHwForm.setData('instructions', e.target.value)} />
                    </FormField>
                </div>
            </FormDialog>

            {/* Manual Create Space Modal */}
            <FormDialog open={createSpaceOpen} onOpenChange={setCreateSpaceOpen} title={t('learning.create_space')} onSubmit={submitCreateSpace} processing={spaceForm.processing}>
                <div className="space-y-3">
                    <FormField label={t('learning.ui.class')} required>
                        <select className="h-9 w-full rounded-md border bg-background px-2 text-sm" value={spaceForm.data.school_class_id} onChange={(e) => spaceForm.setData('school_class_id', e.target.value)}>
                            {classes.map((c) => (
                                <option key={c.id} value={c.id}>{isAr ? c.name_ar : c.name_en}</option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('learning.ui.subject')} required>
                        <select className="h-9 w-full rounded-md border bg-background px-2 text-sm" value={spaceForm.data.subject_id} onChange={(e) => spaceForm.setData('subject_id', e.target.value)}>
                            {subjects.map((s) => (
                                <option key={s.id} value={s.id}>{isAr ? s.name_ar : s.name_en}</option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('learning.ui.academic_year')} required>
                        <select className="h-9 w-full rounded-md border bg-background px-2 text-sm" value={spaceForm.data.academic_year_id} onChange={(e) => spaceForm.setData('academic_year_id', e.target.value)}>
                            {academicYears.map((y) => (
                                <option key={y.id} value={y.id}>{isAr ? y.name_ar : y.name_en}</option>
                            ))}
                        </select>
                    </FormField>
                </div>
            </FormDialog>

            {/* Upload / Add Resource Modal */}
            <FormDialog open={resourceOpen} onOpenChange={setResourceOpen} title={t('learning.upload_resource')} onSubmit={submitResource} processing={resourceForm.processing}>
                <div className="space-y-3">
                    <FormField label={t('learning.ui.title')} required>
                        <Input value={resourceForm.data.title} onChange={(e) => resourceForm.setData('title', e.target.value)} required />
                    </FormField>
                    <FormField label={t('learning.ui.type')}>
                        <select
                            className="h-9 w-full rounded-md border bg-background px-2 text-sm"
                            value={resourceForm.data.type}
                            onChange={(e) => resourceForm.setData('type', e.target.value as 'file' | 'external_link')}
                        >
                            <option value="external_link">{t('learning.ui.external_link_youtube_vimeo_web')}</option>
                            <option value="file">{t('learning.ui.private_file_upload')}</option>
                        </select>
                    </FormField>
                    {resourceForm.data.type === 'external_link' ? (
                        <FormField label="URL" required>
                            <Input type="url" value={resourceForm.data.external_url} onChange={(e) => resourceForm.setData('external_url', e.target.value)} required />
                        </FormField>
                    ) : (
                        <FormField label={t('learning.ui.file')} required>
                            <Input type="file" onChange={(e) => resourceForm.setData('file', e.target.files?.[0] ?? null)} required />
                        </FormField>
                    )}
                </div>
            </FormDialog>

            {/* Grading Navigator Modal */}
            <FormDialog
                open={activeSubmission !== null}
                onOpenChange={(open) => !open && setGradingIdx(null)}
                title={activeSubmission ? `${activeSubmission.student_name} — ${activeSubmission.homework_title}` : ''}
                onSubmit={(e) => submitGrade(e, false)}
                processing={gradeForm.processing}
            >
                {activeSubmission && (
                    <div className="space-y-3">
                        <div className="flex items-center justify-between border-b pb-2 text-xs text-muted-foreground">
                            <span>{gradingIdx !== null ? `${gradingIdx + 1} / ${submissions.data.length}` : ''}</span>
                            <div className="flex gap-1">
                                <Button type="button" size="sm" variant="outline" disabled={gradingIdx === 0} onClick={() => gradingIdx !== null && setGradingIdx(gradingIdx - 1)}>
                                    <ChevronLeft className="h-4 w-4" />
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    disabled={gradingIdx === null || gradingIdx >= submissions.data.length - 1}
                                    onClick={() => gradingIdx !== null && setGradingIdx(gradingIdx + 1)}
                                >
                                    <ChevronRight className="h-4 w-4" />
                                </Button>
                            </div>
                        </div>

                        {activeSubmission.text_answer && <div className="rounded-md bg-muted/40 p-3 text-sm whitespace-pre-wrap">{activeSubmission.text_answer}</div>}

                        {activeSubmission.files.length > 0 && (
                            <div className="flex flex-wrap gap-2">
                                {activeSubmission.files.map((f) => (
                                    <a key={f.id} href={`/learning/submission-files/${f.id}/download`} className="inline-flex items-center gap-1 rounded border px-2 py-1 text-xs hover:bg-muted">
                                        <Download className="h-3 w-3" />
                                        {f.original_name}
                                    </a>
                                ))}
                            </div>
                        )}

                        <div className="grid gap-3 sm:grid-cols-2">
                            <FormField label={`${t('learning.ui.score')} ${activeSubmission.homework_max_score ? `(/ ${activeSubmission.homework_max_score})` : ''}`}>
                                <Input type="number" step="0.5" value={gradeForm.data.earned_score} onChange={(e) => gradeForm.setData('earned_score', e.target.value)} />
                            </FormField>
                            <FormField label={t('learning.ui.status_2')}>
                                <select className="h-9 w-full rounded-md border bg-background px-2 text-sm" value={gradeForm.data.status} onChange={(e) => gradeForm.setData('status', e.target.value)}>
                                    <option value="graded">{t('learning.status.graded')}</option>
                                    <option value="returned">{t('learning.status.returned')}</option>
                                    <option value="resubmission_required">{t('learning.status.resubmission_required')}</option>
                                </select>
                            </FormField>
                        </div>

                        <FormField label={t('learning.ui.teacher_feedback')}>
                            <Input value={gradeForm.data.feedback} onChange={(e) => gradeForm.setData('feedback', e.target.value)} />
                        </FormField>

                        <label className="flex items-center gap-2 text-sm">
                            <input type="checkbox" checked={gradeForm.data.release} onChange={(e) => gradeForm.setData('release', e.target.checked)} />
                            <span>{t('learning.ui.release_grade_feedback_immediately')}</span>
                        </label>

                        {gradingIdx !== null && gradingIdx < submissions.data.length - 1 && (
                            <Button type="button" variant="secondary" className="w-full" onClick={(e) => submitGrade(e as unknown as FormEvent, true)}>
                                {t('learning.save_and_next')}
                            </Button>
                        )}
                    </div>
                )}
            </FormDialog>

            {/* Archive Resource ConfirmDialog */}
            <ConfirmDialog
                open={archiveResourceTarget !== null}
                onOpenChange={(open) => !open && setArchiveResourceTarget(null)}
                title={t('learning.ui.archive_learning_resource')}
                description={archiveResourceTarget?.title ?? ''}
                onConfirm={() => {
                    if (!archiveResourceTarget) return;
                    router.post(`/learning/resources/${archiveResourceTarget.id}/archive`, {}, {
                        preserveScroll: true,
                        onSuccess: () => setArchiveResourceTarget(null),
                    });
                }}
            />
        </div>
    );
}
