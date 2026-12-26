import { Link, router, useForm, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    ClipboardCheck,
    FileText,
    Monitor,
    Pencil,
    Printer,
    RefreshCw,
    ShieldAlert,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useLocale } from '@/lib/i18n';
import type { ExamLookups, ExamPermissions, ExamRow, Paginated } from '../types';
import { statusBadgeClass } from '../types';
import { PaginationBar } from '@/components/shared/pagination-bar';

type ConflictItem = {
    type: string;
    message_en: string;
    message_ar?: string;
};

type ConflictResult = {
    has_conflicts: boolean;
    conflicts: ConflictItem[];
};

type Props = {
    exams: Paginated<ExamRow>;
    lookups: ExamLookups;
    permissions: ExamPermissions;
    createOpen: boolean;
    setCreateOpen: (open: boolean) => void;
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

const LIFECYCLE_STATUSES = ['draft', 'scheduled', 'ready', 'in_progress', 'completed', 'cancelled', 'archived'] as const;

export function OverviewTab({ exams, lookups, permissions, createOpen, setCreateOpen }: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';
    const authPermissions = usePage<{ auth?: { permissions?: string[] } }>().props.auth?.permissions ?? [];
    const canMonitorOnline = authPermissions.includes('examinations.online.monitor');

    const [editingExam, setEditingExam] = useState<ExamRow | null>(null);
    const [transitionTarget, setTransitionTarget] = useState<ExamRow | null>(null);
    const [cancelTarget, setCancelTarget] = useState<ExamRow | null>(null);
    const [conflictModal, setConflictModal] = useState<{ exam: ExamRow; result: ConflictResult } | null>(null);
    const [checkingId, setCheckingId] = useState<number | null>(null);

    const examForm = useForm({
        code: '',
        title: '',
        exam_type_id: lookups.exam_types_all[0]?.id ? String(lookups.exam_types_all[0].id) : '',
        exam_period_id: '',
        branch_id: lookups.branches[0]?.id ? String(lookups.branches[0].id) : '',
        academic_year_id: lookups.academic_years[0]?.id ? String(lookups.academic_years[0].id) : '',
        academic_term_id: '',
        subject_id: lookups.subjects[0]?.id ? String(lookups.subjects[0].id) : '',
        grade_level_id: lookups.grade_levels[0]?.id ? String(lookups.grade_levels[0].id) : '',
        max_score: '100',
        pass_mark: '50',
        duration_minutes: '60',
        window_start_at: '',
        window_end_at: '',
        delivery_mode: 'paper',
        attempts_allowed: '1',
        scoring_rule: 'best',
        instructions: '',
        target_class_ids: [] as number[],
    });

    const transitionForm = useForm({
        to_status: 'scheduled',
        reason: '',
        force: false,
    });

    const openEdit = (exam: ExamRow) => {
        setEditingExam(exam);
        examForm.setData({
            code: exam.code,
            title: exam.title,
            exam_type_id: String(exam.exam_type_id),
            exam_period_id: exam.exam_period_id ? String(exam.exam_period_id) : '',
            branch_id: String(exam.branch_id),
            academic_year_id: String(exam.academic_year_id),
            academic_term_id: exam.academic_term_id ? String(exam.academic_term_id) : '',
            subject_id: String(exam.subject_id),
            grade_level_id: String(exam.grade_level_id),
            max_score: String(exam.max_score),
            pass_mark: String(exam.pass_mark),
            duration_minutes: String(exam.duration_minutes),
            window_start_at: exam.window_start_at ? exam.window_start_at.slice(0, 16) : '',
            window_end_at: exam.window_end_at ? exam.window_end_at.slice(0, 16) : '',
            delivery_mode: exam.delivery_mode,
            attempts_allowed: String(exam.attempts_allowed),
            scoring_rule: exam.scoring_rule,
            instructions: '',
            target_class_ids: exam.target_class_ids,
        });
    };

    const closeExamDialog = () => {
        setCreateOpen(false);
        setEditingExam(null);
        examForm.reset();
        examForm.clearErrors();
    };

    const submitExam = (e: FormEvent) => {
        e.preventDefault();
        if (editingExam) {
            examForm.patch(`/examinations/exams/${editingExam.id}`, {
                preserveScroll: true,
                onSuccess: closeExamDialog,
            });
        } else {
            examForm.post('/examinations/exams', {
                preserveScroll: true,
                onSuccess: closeExamDialog,
            });
        }
    };

    const toggleClass = (classId: number) => {
        const current = examForm.data.target_class_ids;
        examForm.setData(
            'target_class_ids',
            current.includes(classId) ? current.filter((id) => id !== classId) : [...current, classId],
        );
    };

    const runConflictCheck = async (exam: ExamRow) => {
        setCheckingId(exam.id);
        try {
            const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
            const res = await fetch(`/examinations/exams/${exam.id}/check-conflicts`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({}),
            });
            const data = (await res.json()) as ConflictResult;
            setConflictModal({ exam, result: data });
        } finally {
            setCheckingId(null);
        }
    };

    const submitTransition = (e: FormEvent) => {
        e.preventDefault();
        if (!transitionTarget) {
            return;
        }
        transitionForm.post(`/examinations/exams/${transitionTarget.id}/transition`, {
            preserveScroll: true,
            onSuccess: () => {
                setTransitionTarget(null);
                transitionForm.reset();
            },
        });
    };

    const confirmCancelExam = () => {
        if (!cancelTarget) {
            return;
        }
        router.post(
            `/examinations/exams/${cancelTarget.id}/transition`,
            { to_status: 'cancelled' },
            {
                preserveScroll: true,
                onSuccess: () => setCancelTarget(null),
            },
        );
    };

    const dialogOpen = createOpen || editingExam !== null;

    return (
        <div className="space-y-4">
            <Card>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 text-start">{t('examinations.cols.exam')}</th>
                                    <th className="px-4 py-3 text-start">{t('examinations.cols.subject_grade')}</th>
                                    <th className="px-4 py-3 text-start">{t('examinations.cols.schedule')}</th>
                                    <th className="px-4 py-3 text-start">{t('examinations.cols.counts')}</th>
                                    <th className="px-4 py-3 text-start">{t('examinations.cols.status')}</th>
                                    <th className="px-4 py-3 text-end">{t('examinations.cols.actions')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {exams.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} className="px-4 py-8 text-center text-muted-foreground">
                                            {t('examinations.no_exams')}
                                        </td>
                                    </tr>
                                ) : (
                                    exams.data.map((exam) => (
                                        <tr key={exam.id} className="hover:bg-muted/20">
                                            <td className="px-4 py-3">
                                                <div className="font-medium">{exam.title}</div>
                                                <div className="text-xs text-muted-foreground">
                                                    {exam.code} · {isAr ? exam.exam_type_ar || exam.exam_type_en : exam.exam_type_en}
                                                </div>
                                                {exam.target_classes_label && (
                                                    <div className="text-xs text-muted-foreground">{exam.target_classes_label}</div>
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                <div>{isAr ? exam.subject_ar || exam.subject_en : exam.subject_en}</div>
                                                <div className="text-xs text-muted-foreground">
                                                    {isAr ? exam.grade_ar || exam.grade_en : exam.grade_en}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-xs">
                                                <div>
                                                    <Badge variant="outline">{t(`examinations.delivery.${exam.delivery_mode}`)}</Badge>{' '}
                                                    {formatNumber(exam.duration_minutes)}m · {formatNumber(exam.max_score)}/{formatNumber(exam.pass_mark)}
                                                </div>
                                                <div className="mt-1 text-muted-foreground">
                                                    {exam.window_start_at ? exam.window_start_at.slice(0, 16).replace('T', ' ') : '—'}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-xs">
                                                <div>
                                                    {formatNumber(exam.participations_count)} / {formatNumber(exam.seat_allocations_count)} /{' '}
                                                    {formatNumber(exam.graded_scores_count)}
                                                </div>
                                                <div className="text-muted-foreground">
                                                    {t(`examinations.scoring_rule.${exam.scoring_rule}`)} (×{formatNumber(exam.attempts_allowed)})
                                                </div>
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex flex-col gap-1">
                                                    <span className={`inline-flex w-fit rounded-full px-2 py-0.5 text-xs font-medium ${statusBadgeClass(exam.status)}`}>
                                                        {t(`examinations.status.${exam.status}`)}
                                                    </span>
                                                    <span className={`inline-flex w-fit rounded-full px-2 py-0.5 text-[11px] font-medium ${statusBadgeClass(exam.grading_status)}`}>
                                                        {t(`examinations.grading_status.${exam.grading_status}`)}
                                                    </span>
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-end">
                                                <div className="flex flex-wrap justify-end gap-1.5">
                                                    {exam.delivery_mode === 'online' && canMonitorOnline && (
                                                        <Button variant="outline" size="sm" asChild>
                                                            <Link href={`/examinations/exams/${exam.id}/live-monitor`}>
                                                                <Monitor className="me-1 h-3.5 w-3.5" />
                                                                {t('examinations.actions.live_monitor')}
                                                            </Link>
                                                        </Button>
                                                    )}
                                                    {permissions.can_manage_papers && (
                                                        <Button variant="outline" size="sm" asChild>
                                                            <Link href={`/examinations/exams/${exam.id}/paper-builder`}>
                                                                <FileText className="me-1 h-3.5 w-3.5" />
                                                                {t('examinations.actions.paper_builder')}
                                                            </Link>
                                                        </Button>
                                                    )}
                                                    {(permissions.can_grade || permissions.can_moderate || permissions.can_publish) && (
                                                        <Button variant="outline" size="sm" asChild>
                                                            <Link href={`/examinations/exams/${exam.id}/grading`}>
                                                                <ClipboardCheck className="me-1 h-3.5 w-3.5" />
                                                                {t('examinations.actions.grading')}
                                                            </Link>
                                                        </Button>
                                                    )}
                                                    {permissions.can_manage && (
                                                        <>
                                                            <Button variant="ghost" size="sm" onClick={() => openEdit(exam)}>
                                                                <Pencil className="h-3.5 w-3.5" />
                                                            </Button>
                                                            <Button
                                                                variant="ghost"
                                                                size="sm"
                                                                disabled={checkingId === exam.id}
                                                                onClick={() => void runConflictCheck(exam)}
                                                                title={t('examinations.actions.check_conflicts')}
                                                            >
                                                                <ShieldAlert className="h-3.5 w-3.5" />
                                                            </Button>
                                                            <Button
                                                                variant="ghost"
                                                                size="sm"
                                                                onClick={() =>
                                                                    router.post(
                                                                        `/examinations/exams/${exam.id}/sync-participations`,
                                                                        {},
                                                                        { preserveScroll: true },
                                                                    )
                                                                }
                                                                title={t('examinations.actions.sync_participations')}
                                                            >
                                                                <RefreshCw className="h-3.5 w-3.5" />
                                                            </Button>
                                                            <Button
                                                                variant="outline"
                                                                size="sm"
                                                                onClick={() => {
                                                                    setTransitionTarget(exam);
                                                                    transitionForm.setData('to_status', exam.status === 'draft' ? 'scheduled' : 'ready');
                                                                }}
                                                            >
                                                                {t('examinations.actions.transition')}
                                                            </Button>
                                                            {exam.status !== 'cancelled' && (
                                                                <Button
                                                                    variant="ghost"
                                                                    size="sm"
                                                                    className="text-destructive"
                                                                    onClick={() => setCancelTarget(exam)}
                                                                >
                                                                    {t('actions.cancel')}
                                                                </Button>
                                                            )}
                                                        </>
                                                    )}
                                                    {exam.has_approved_paper && (
                                                        <Button variant="ghost" size="sm" asChild>
                                                            <a href={`/examinations/exams/${exam.id}/print/paper`} target="_blank" rel="noreferrer">
                                                                <Printer className="me-1 h-3.5 w-3.5" />
                                                                {t('examinations.actions.print_paper')}
                                                            </a>
                                                        </Button>
                                                    )}
                                                    <Button variant="ghost" size="sm" asChild>
                                                        <a href={`/examinations/exams/${exam.id}/print/seat-list`} target="_blank" rel="noreferrer">
                                                            {t('examinations.actions.print_seat_list')}
                                                        </a>
                                                    </Button>
                                                    <Button variant="ghost" size="sm" asChild>
                                                        <a href={`/examinations/exams/${exam.id}/print/seat-slips`} target="_blank" rel="noreferrer">
                                                            {t('examinations.actions.print_seat_slips')}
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
                    <PaginationBar paginator={exams} />
                </CardContent>
            </Card>

            {/* Create / Edit Exam Modal */}
            <FormDialog
                open={dialogOpen}
                onOpenChange={(open) => {
                    if (!open) {
                        closeExamDialog();
                    }
                }}
                title={editingExam ? t('examinations.edit_exam') : t('examinations.new_exam')}
                size="xl"
                processing={examForm.processing}
                isDirty={examForm.isDirty}
                onSubmit={submitExam}
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <FormField label={t('examinations.fields.title')} required error={examForm.errors.title} className="sm:col-span-2">
                        <Input value={examForm.data.title} onChange={(e) => examForm.setData('title', e.target.value)} required />
                    </FormField>

                    {!editingExam && (
                        <FormField label={t('examinations.fields.code')} error={examForm.errors.code}>
                            <Input value={examForm.data.code} onChange={(e) => examForm.setData('code', e.target.value)} />
                        </FormField>
                    )}

                    <FormField label={t('examinations.fields.exam_type')} required error={examForm.errors.exam_type_id}>
                        <select
                            className={SELECT_CLASS}
                            value={examForm.data.exam_type_id}
                            onChange={(e) => examForm.setData('exam_type_id', e.target.value)}
                            required
                        >
                            <option value="">{t('common.none')}</option>
                            {lookups.exam_types_all.map((et) => (
                                <option key={et.id} value={et.id}>
                                    {isAr ? et.name_ar || et.name_en : et.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField label={t('examinations.fields.exam_period')} error={examForm.errors.exam_period_id}>
                        <select
                            className={SELECT_CLASS}
                            value={examForm.data.exam_period_id}
                            onChange={(e) => examForm.setData('exam_period_id', e.target.value)}
                        >
                            <option value="">{t('common.none')}</option>
                            {lookups.exam_periods_all.map((ep) => (
                                <option key={ep.id} value={ep.id}>
                                    {isAr ? ep.name_ar || ep.name_en : ep.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField label={t('examinations.fields.branch')} required error={examForm.errors.branch_id}>
                        <select
                            className={SELECT_CLASS}
                            value={examForm.data.branch_id}
                            onChange={(e) => examForm.setData('branch_id', e.target.value)}
                            required
                        >
                            {lookups.branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {isAr ? b.name_ar || b.name_en : b.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField label={t('examinations.fields.academic_year')} required error={examForm.errors.academic_year_id}>
                        <select
                            className={SELECT_CLASS}
                            value={examForm.data.academic_year_id}
                            onChange={(e) => examForm.setData('academic_year_id', e.target.value)}
                            required
                        >
                            {lookups.academic_years.map((y) => (
                                <option key={y.id} value={y.id}>
                                    {isAr ? y.name_ar || y.name_en : y.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField label={t('examinations.fields.academic_term')} error={examForm.errors.academic_term_id}>
                        <select
                            className={SELECT_CLASS}
                            value={examForm.data.academic_term_id}
                            onChange={(e) => examForm.setData('academic_term_id', e.target.value)}
                        >
                            <option value="">{t('common.none')}</option>
                            {lookups.academic_terms.map((term) => (
                                <option key={term.id} value={term.id}>
                                    {isAr ? term.name_ar || term.name_en : term.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField label={t('examinations.fields.subject')} required error={examForm.errors.subject_id}>
                        <select
                            className={SELECT_CLASS}
                            value={examForm.data.subject_id}
                            onChange={(e) => examForm.setData('subject_id', e.target.value)}
                            required
                        >
                            {lookups.subjects.map((s) => (
                                <option key={s.id} value={s.id}>
                                    {isAr ? s.name_ar || s.name_en : s.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField label={t('examinations.fields.grade_level')} required error={examForm.errors.grade_level_id}>
                        <select
                            className={SELECT_CLASS}
                            value={examForm.data.grade_level_id}
                            onChange={(e) => examForm.setData('grade_level_id', e.target.value)}
                            required
                        >
                            {lookups.grade_levels.map((g) => (
                                <option key={g.id} value={g.id}>
                                    {isAr ? g.name_ar || g.name_en : g.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField label={t('examinations.fields.delivery_mode')} required error={examForm.errors.delivery_mode}>
                        <select
                            className={SELECT_CLASS}
                            value={examForm.data.delivery_mode}
                            onChange={(e) => examForm.setData('delivery_mode', e.target.value)}
                        >
                            <option value="paper">{t('examinations.delivery.paper')}</option>
                            <option value="online">{t('examinations.delivery.online')}</option>
                        </select>
                    </FormField>

                    <FormField label={t('examinations.fields.max_score')} required error={examForm.errors.max_score}>
                        <Input
                            type="number"
                            step="0.5"
                            value={examForm.data.max_score}
                            onChange={(e) => examForm.setData('max_score', e.target.value)}
                            required
                        />
                    </FormField>

                    <FormField label={t('examinations.fields.pass_mark')} required error={examForm.errors.pass_mark}>
                        <Input
                            type="number"
                            step="0.5"
                            value={examForm.data.pass_mark}
                            onChange={(e) => examForm.setData('pass_mark', e.target.value)}
                            required
                        />
                    </FormField>

                    <FormField label={t('examinations.fields.duration_minutes')} required error={examForm.errors.duration_minutes}>
                        <Input
                            type="number"
                            value={examForm.data.duration_minutes}
                            onChange={(e) => examForm.setData('duration_minutes', e.target.value)}
                            required
                        />
                    </FormField>

                    <FormField label={t('examinations.fields.attempts_allowed')} error={examForm.errors.attempts_allowed}>
                        <Input
                            type="number"
                            min={1}
                            max={10}
                            value={examForm.data.attempts_allowed}
                            onChange={(e) => examForm.setData('attempts_allowed', e.target.value)}
                        />
                    </FormField>

                    <FormField label={t('examinations.fields.scoring_rule')} error={examForm.errors.scoring_rule}>
                        <select
                            className={SELECT_CLASS}
                            value={examForm.data.scoring_rule}
                            onChange={(e) => examForm.setData('scoring_rule', e.target.value)}
                        >
                            <option value="best">{t('examinations.scoring_rule.best')}</option>
                            <option value="latest">{t('examinations.scoring_rule.latest')}</option>
                            <option value="first">{t('examinations.scoring_rule.first')}</option>
                            <option value="average">{t('examinations.scoring_rule.average')}</option>
                        </select>
                    </FormField>

                    <FormField label={t('examinations.fields.window_start')} error={examForm.errors.window_start_at}>
                        <Input
                            type="datetime-local"
                            value={examForm.data.window_start_at}
                            onChange={(e) => examForm.setData('window_start_at', e.target.value)}
                        />
                    </FormField>

                    <FormField label={t('examinations.fields.window_end')} error={examForm.errors.window_end_at}>
                        <Input
                            type="datetime-local"
                            value={examForm.data.window_end_at}
                            onChange={(e) => examForm.setData('window_end_at', e.target.value)}
                        />
                    </FormField>

                    <FormField label={t('examinations.fields.target_classes')} className="sm:col-span-2">
                        <div className="flex max-h-36 flex-wrap gap-2 overflow-y-auto rounded-md border p-2">
                            {lookups.school_classes.map((cls) => {
                                const selected = examForm.data.target_class_ids.includes(cls.id);
                                return (
                                    <button
                                        key={cls.id}
                                        type="button"
                                        onClick={() => toggleClass(cls.id)}
                                        className={`rounded-md border px-2.5 py-1 text-xs transition ${
                                            selected
                                                ? 'border-primary bg-primary text-primary-foreground'
                                                : 'border-input bg-background hover:bg-muted'
                                        }`}
                                    >
                                        {isAr ? cls.name_ar || cls.name_en : cls.name_en}
                                    </button>
                                );
                            })}
                        </div>
                    </FormField>
                </div>
            </FormDialog>

            {/* Lifecycle Transition Modal */}
            <FormDialog
                open={transitionTarget !== null}
                onOpenChange={(open) => !open && setTransitionTarget(null)}
                title={t('examinations.actions.transition')}
                description={transitionTarget?.title}
                processing={transitionForm.processing}
                onSubmit={submitTransition}
            >
                <div className="space-y-4">
                    <FormField label={t('examinations.fields.status')} required error={transitionForm.errors.to_status}>
                        <select
                            className={SELECT_CLASS}
                            value={transitionForm.data.to_status}
                            onChange={(e) => transitionForm.setData('to_status', e.target.value)}
                        >
                            {LIFECYCLE_STATUSES.map((st) => (
                                <option key={st} value={st}>
                                    {t(`examinations.status.${st}`)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.reason')} error={transitionForm.errors.reason}>
                        <Input
                            value={transitionForm.data.reason}
                            onChange={(e) => transitionForm.setData('reason', e.target.value)}
                        />
                    </FormField>
                </div>
            </FormDialog>

            {/* Cancel Exam Confirm */}
            <ConfirmDialog
                open={cancelTarget !== null}
                onOpenChange={(open) => !open && setCancelTarget(null)}
                title={t('examinations.status.cancelled')}
                description={cancelTarget ? `${cancelTarget.code} — ${cancelTarget.title}` : ''}
                destructive
                onConfirm={confirmCancelExam}
            />

            {/* Conflict Check Result Dialog */}
            <Dialog open={conflictModal !== null} onOpenChange={(open) => !open && setConflictModal(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('examinations.conflicts.title')}</DialogTitle>
                    </DialogHeader>
                    {conflictModal && (
                        <div className="space-y-3 text-sm">
                            <div className="font-medium">{conflictModal.exam.title}</div>
                            {!conflictModal.result.has_conflicts ? (
                                <div className="flex items-center gap-2 rounded-md bg-emerald-50 p-3 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                                    <CheckCircle2 className="h-4 w-4 shrink-0" />
                                    <span>{t('examinations.conflicts.none')}</span>
                                </div>
                            ) : (
                                <div className="space-y-2">
                                    <div className="flex items-center gap-2 text-rose-600">
                                        <AlertTriangle className="h-4 w-4 shrink-0" />
                                        <span className="font-medium">{t('examinations.conflicts.found')}</span>
                                    </div>
                                    <ul className="list-disc space-y-1 ps-5 text-xs">
                                        {conflictModal.result.conflicts.map((c, idx) => (
                                            <li key={idx}>{isAr ? c.message_ar || c.message_en : c.message_en}</li>
                                        ))}
                                    </ul>
                                </div>
                            )}
                        </div>
                    )}
                </DialogContent>
            </Dialog>
        </div>
    );
}
