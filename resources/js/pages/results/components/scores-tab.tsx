import { router, useForm } from '@inertiajs/react';
import { CheckCircle2, Plus, RefreshCw } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useLocale } from '@/lib/i18n';
import { studentDisplayName } from '../types';
import type { AssessmentScoreRow, Paginated, ResultsFilters, ResultsLookups } from '../types';

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-2.5 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

type Props = {
    scores: Paginated<AssessmentScoreRow>;
    lookups: ResultsLookups;
    filters: ResultsFilters;
};

export function ScoresTab({ scores, lookups, filters }: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [syncOpen, setSyncOpen] = useState(false);
    const [manualOpen, setManualOpen] = useState(false);

    const syncForm = useForm({
        source: 'homework',
        school_class_id: String(filters.school_class_id ?? lookups.classes[0]?.id ?? ''),
        subject_id: String(filters.subject_id ?? lookups.subjects[0]?.id ?? ''),
        academic_year_id: String(filters.academic_year_id ?? lookups.academicYears[0]?.id ?? ''),
        academic_term_id: String(filters.academic_term_id ?? ''),
        grading_component_id: String(lookups.gradingComponents[0]?.id ?? ''),
        auto_approve: false,
    });

    const manualForm = useForm({
        student_id: '',
        student_enrollment_id: '',
        subject_id: String(filters.subject_id ?? lookups.subjects[0]?.id ?? ''),
        academic_year_id: String(filters.academic_year_id ?? lookups.academicYears[0]?.id ?? ''),
        academic_term_id: String(filters.academic_term_id ?? ''),
        grading_component_id: String(lookups.gradingComponents[0]?.id ?? ''),
        source_ref: '',
        score: '',
        max_score: '100',
        status: 'approved',
    });

    const toggleSelect = (id: number) => {
        setSelectedIds((prev) => (prev.includes(id) ? prev.filter((item) => item !== id) : [...prev, id]));
    };

    const handleApproveSelected = () => {
        if (selectedIds.length === 0) {
            return;
        }
        router.post(
            '/results/scores/approve',
            { score_ids: selectedIds },
            {
                preserveScroll: true,
                onSuccess: () => setSelectedIds([]),
            },
        );
    };

    const handleSyncSubmit = (e: FormEvent) => {
        e.preventDefault();
        syncForm.post('/results/scores/sync', {
            preserveScroll: true,
            onSuccess: () => setSyncOpen(false),
        });
    };

    const handleManualSubmit = (e: FormEvent) => {
        e.preventDefault();
        manualForm.post('/results/scores/manual', {
            preserveScroll: true,
            onSuccess: () => {
                setManualOpen(false);
                manualForm.reset('student_id', 'student_enrollment_id', 'source_ref', 'score');
            },
        });
    };

    return (
        <div className="space-y-4">
            <Card>
                <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                    <CardTitle className="text-base">{t('results.tabs.scores')}</CardTitle>
                    <div className="flex flex-wrap items-center gap-2">
                        {selectedIds.length > 0 && (
                            <Button size="sm" variant="secondary" onClick={handleApproveSelected}>
                                <CheckCircle2 className="me-1.5 h-4 w-4" />
                                {t('results.scores.approve_selected')} ({formatNumber(selectedIds.length)})
                            </Button>
                        )}
                        <Button size="sm" variant="outline" onClick={() => setSyncOpen(true)}>
                            <RefreshCw className="me-1.5 h-4 w-4" />
                            {t('results.scores.sync_btn')}
                        </Button>
                        <Button size="sm" onClick={() => setManualOpen(true)}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('results.scores.manual_btn')}
                        </Button>
                    </div>
                </CardHeader>
                <CardContent>
                    {scores.data.length === 0 ? (
                        <p className="py-8 text-center text-sm text-muted-foreground">{t('results.scores.empty')}</p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-start text-xs text-muted-foreground">
                                        <th className="w-8 p-2" />
                                        <th className="p-2 text-start">{t('results.scores.col_student')}</th>
                                        <th className="p-2 text-start">{t('results.scores.col_subject')}</th>
                                        <th className="p-2 text-start">{t('results.scores.col_component')}</th>
                                        <th className="p-2 text-start">{t('results.scores.col_source')}</th>
                                        <th className="p-2 text-start">{t('results.scores.col_score')}</th>
                                        <th className="p-2 text-start">{t('results.scores.col_status')}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {scores.data.map((row) => (
                                        <tr key={row.id} className="border-b last:border-0">
                                            <td className="p-2">
                                                <input
                                                    type="checkbox"
                                                    checked={selectedIds.includes(row.id)}
                                                    onChange={() => toggleSelect(row.id)}
                                                />
                                            </td>
                                            <td className="p-2 font-medium">{studentDisplayName(row.student, isAr)}</td>
                                            <td className="p-2">
                                                {row.subject ? (isAr ? row.subject.name_ar : row.subject.name_en) : '-'}
                                            </td>
                                            <td className="p-2">
                                                {row.grading_component
                                                    ? isAr
                                                        ? row.grading_component.name_ar
                                                        : row.grading_component.name_en
                                                    : '-'}
                                            </td>
                                            <td className="p-2 text-xs text-muted-foreground">
                                                {row.source_type} / {row.source_ref}
                                            </td>
                                            <td className="p-2">
                                                {row.score !== null ? `${row.score} / ${row.max_score}` : `- / ${row.max_score}`}
                                            </td>
                                            <td className="p-2">
                                                <Badge variant={row.status === 'approved' ? 'default' : 'secondary'}>
                                                    {row.status}
                                                </Badge>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {scores.last_page > 1 && (
                        <div className="mt-4 flex items-center justify-between text-xs text-muted-foreground">
                            <span>
                                {t('results.common.page')} {formatNumber(scores.current_page)} / {formatNumber(scores.last_page)}
                            </span>
                            <div className="flex gap-2">
                                <Button
                                    size="sm"
                                    variant="outline"
                                    disabled={!scores.prev_page_url}
                                    onClick={() => scores.prev_page_url && router.get(scores.prev_page_url, {}, { preserveState: true })}
                                >
                                    {t('results.common.previous')}
                                </Button>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    disabled={!scores.next_page_url}
                                    onClick={() => scores.next_page_url && router.get(scores.next_page_url, {}, { preserveState: true })}
                                >
                                    {t('results.common.next')}
                                </Button>
                            </div>
                        </div>
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={syncOpen}
                onOpenChange={setSyncOpen}
                title={t('results.scores.sync_title')}
                description={t('results.scores.sync_desc')}
                onSubmit={handleSyncSubmit}
                processing={syncForm.processing}
                submitLabel={t('results.scores.sync_btn')}
            >
                <div className="grid gap-3">
                    <FormField label={t('results.scores.source_label')} error={syncForm.errors.source}>
                        <select
                            className={SELECT_CLASS}
                            value={syncForm.data.source}
                            onChange={(e) => syncForm.setData('source', e.target.value)}
                        >
                            <option value="homework">{t('results.scores.source_homework')}</option>
                            <option value="exams">{t('results.scores.source_exams')}</option>
                        </select>
                    </FormField>
                    <FormField label={t('results.scores.year_label')} error={syncForm.errors.academic_year_id}>
                        <select
                            className={SELECT_CLASS}
                            value={syncForm.data.academic_year_id}
                            onChange={(e) => syncForm.setData('academic_year_id', e.target.value)}
                        >
                            {lookups.academicYears.map((y) => (
                                <option key={y.id} value={y.id}>
                                    {isAr ? y.name_ar : y.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('results.scores.term_label')} error={syncForm.errors.academic_term_id}>
                        <select
                            className={SELECT_CLASS}
                            value={syncForm.data.academic_term_id}
                            onChange={(e) => syncForm.setData('academic_term_id', e.target.value)}
                        >
                            <option value="">{t('results.filter.all_terms')}</option>
                            {lookups.academicTerms.map((term) => (
                                <option key={term.id} value={term.id}>
                                    {isAr ? term.name_ar : term.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('results.scores.class_label')} error={syncForm.errors.school_class_id}>
                        <select
                            className={SELECT_CLASS}
                            value={syncForm.data.school_class_id}
                            onChange={(e) => syncForm.setData('school_class_id', e.target.value)}
                        >
                            {lookups.classes.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {isAr ? c.name_ar : c.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('results.scores.subject_label')} error={syncForm.errors.subject_id}>
                        <select
                            className={SELECT_CLASS}
                            value={syncForm.data.subject_id}
                            onChange={(e) => syncForm.setData('subject_id', e.target.value)}
                        >
                            {lookups.subjects.map((s) => (
                                <option key={s.id} value={s.id}>
                                    {isAr ? s.name_ar : s.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('results.scores.component_label')} error={syncForm.errors.grading_component_id}>
                        <select
                            className={SELECT_CLASS}
                            value={syncForm.data.grading_component_id}
                            onChange={(e) => syncForm.setData('grading_component_id', e.target.value)}
                        >
                            {lookups.gradingComponents.map((gc) => (
                                <option key={gc.id} value={gc.id}>
                                    {isAr ? gc.name_ar : gc.name_en} ({gc.weight}%)
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            checked={syncForm.data.auto_approve}
                            onChange={(e) => syncForm.setData('auto_approve', e.target.checked)}
                        />
                        <span>{t('results.scores.auto_approve')}</span>
                    </label>
                </div>
            </FormDialog>

            <FormDialog
                open={manualOpen}
                onOpenChange={setManualOpen}
                title={t('results.scores.manual_title')}
                onSubmit={handleManualSubmit}
                processing={manualForm.processing}
                submitLabel={t('results.common.save')}
            >
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('results.scores.student_id')} error={manualForm.errors.student_id}>
                        <Input
                            type="number"
                            value={manualForm.data.student_id}
                            onChange={(e) => manualForm.setData('student_id', e.target.value)}
                            required
                        />
                    </FormField>
                    <FormField label={t('results.scores.enrollment_id')} error={manualForm.errors.student_enrollment_id}>
                        <Input
                            type="number"
                            value={manualForm.data.student_enrollment_id}
                            onChange={(e) => manualForm.setData('student_enrollment_id', e.target.value)}
                            required
                        />
                    </FormField>
                    <FormField label={t('results.scores.subject_label')} error={manualForm.errors.subject_id}>
                        <select
                            className={SELECT_CLASS}
                            value={manualForm.data.subject_id}
                            onChange={(e) => manualForm.setData('subject_id', e.target.value)}
                        >
                            {lookups.subjects.map((s) => (
                                <option key={s.id} value={s.id}>
                                    {isAr ? s.name_ar : s.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('results.scores.component_label')} error={manualForm.errors.grading_component_id}>
                        <select
                            className={SELECT_CLASS}
                            value={manualForm.data.grading_component_id}
                            onChange={(e) => manualForm.setData('grading_component_id', e.target.value)}
                        >
                            {lookups.gradingComponents.map((gc) => (
                                <option key={gc.id} value={gc.id}>
                                    {isAr ? gc.name_ar : gc.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('results.scores.source_ref')} error={manualForm.errors.source_ref}>
                        <Input
                            value={manualForm.data.source_ref}
                            onChange={(e) => manualForm.setData('source_ref', e.target.value)}
                            required
                        />
                    </FormField>
                    <FormField label={t('results.scores.score_value')} error={manualForm.errors.score}>
                        <Input
                            type="number"
                            step="0.01"
                            value={manualForm.data.score}
                            onChange={(e) => manualForm.setData('score', e.target.value)}
                        />
                    </FormField>
                    <FormField label={t('results.scores.max_score')} error={manualForm.errors.max_score}>
                        <Input
                            type="number"
                            step="0.01"
                            value={manualForm.data.max_score}
                            onChange={(e) => manualForm.setData('max_score', e.target.value)}
                            required
                        />
                    </FormField>
                    <FormField label={t('results.scores.status_label')} error={manualForm.errors.status}>
                        <select
                            className={SELECT_CLASS}
                            value={manualForm.data.status}
                            onChange={(e) => manualForm.setData('status', e.target.value)}
                        >
                            <option value="draft">draft</option>
                            <option value="submitted">submitted</option>
                            <option value="approved">approved</option>
                        </select>
                    </FormField>
                </div>
            </FormDialog>
        </div>
    );
}
