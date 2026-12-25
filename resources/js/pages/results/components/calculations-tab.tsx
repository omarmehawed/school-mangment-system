import { router, useForm } from '@inertiajs/react';
import { Calculator } from 'lucide-react';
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
import type {
    AnnualResultRow,
    Paginated,
    ResultsFilters,
    ResultsLookups,
    SubjectResultRow,
    TermResultRow,
} from '../types';

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-2.5 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

type Props = {
    subjectResults: Paginated<SubjectResultRow>;
    termResults: TermResultRow[];
    annualResults: AnnualResultRow[];
    lookups: ResultsLookups;
    filters: ResultsFilters;
};

export function CalculationsTab({ subjectResults, termResults, annualResults, lookups, filters }: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    const [calcOpen, setCalcOpen] = useState(false);
    const [withdrawTarget, setWithdrawTarget] = useState<{ type: 'subject' | 'term' | 'annual'; id: number } | null>(null);

    const calcForm = useForm({
        scope: 'subject',
        school_class_id: String(filters.school_class_id ?? lookups.classes[0]?.id ?? ''),
        subject_id: String(filters.subject_id ?? lookups.subjects[0]?.id ?? ''),
        academic_year_id: String(filters.academic_year_id ?? lookups.academicYears[0]?.id ?? ''),
        academic_term_id: String(filters.academic_term_id ?? lookups.academicTerms[0]?.id ?? ''),
        grading_policy_id: String(lookups.gradingPolicies[0]?.id ?? ''),
        commit: true,
    });

    const withdrawForm = useForm({
        withdrawn_reason: '',
    });

    const handleCalcSubmit = (e: FormEvent) => {
        e.preventDefault();
        calcForm.post('/results/calculate', {
            preserveScroll: true,
            onSuccess: () => setCalcOpen(false),
        });
    };

    const runWorkflowAction = (type: 'subject' | 'term' | 'annual', id: number, action: 'moderate' | 'approve' | 'publish') => {
        router.post(`/results/${type}/${id}/${action}`, {}, { preserveScroll: true });
    };

    const handleWithdrawSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (!withdrawTarget) {
            return;
        }
        withdrawForm.post(`/results/${withdrawTarget.type}/${withdrawTarget.id}/withdraw`, {
            preserveScroll: true,
            onSuccess: () => {
                setWithdrawTarget(null);
                withdrawForm.reset();
            },
        });
    };

    return (
        <div className="space-y-4">
            <Card>
                <CardHeader className="flex flex-row items-center justify-between gap-2">
                    <CardTitle className="text-base">{t('results.calc.subject_results')}</CardTitle>
                    <Button size="sm" onClick={() => setCalcOpen(true)}>
                        <Calculator className="me-1.5 h-4 w-4" />
                        {t('results.calc.run_btn')}
                    </Button>
                </CardHeader>
                <CardContent>
                    {subjectResults.data.length === 0 ? (
                        <p className="py-8 text-center text-sm text-muted-foreground">{t('results.calc.empty')}</p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-start text-xs text-muted-foreground">
                                        <th className="p-2 text-start">{t('results.calc.col_student')}</th>
                                        <th className="p-2 text-start">{t('results.calc.col_subject')}</th>
                                        <th className="p-2 text-start">{t('results.calc.col_score')}</th>
                                        <th className="p-2 text-start">{t('results.calc.col_percentage')}</th>
                                        <th className="p-2 text-start">{t('results.calc.col_grade')}</th>
                                        <th className="p-2 text-start">{t('results.calc.col_status')}</th>
                                        <th className="p-2 text-start">{t('results.calc.col_actions')}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {subjectResults.data.map((row) => (
                                        <tr key={row.id} className="border-b last:border-0">
                                            <td className="p-2 font-medium">{studentDisplayName(row.student, isAr)}</td>
                                            <td className="p-2">
                                                {row.subject ? (isAr ? row.subject.name_ar : row.subject.name_en) : '-'}
                                            </td>
                                            <td className="p-2">
                                                {row.final_score} / {row.max_score}
                                            </td>
                                            <td className="p-2">{row.percentage}%</td>
                                            <td className="p-2">{row.grade_label ?? '-'}</td>
                                            <td className="p-2">
                                                <div className="flex items-center gap-1.5">
                                                    <Badge variant={row.status === 'published' ? 'default' : 'secondary'}>
                                                        {row.status}
                                                    </Badge>
                                                    {row.is_dirty && (
                                                        <Badge variant="destructive">{t('results.calc.dirty_badge')}</Badge>
                                                    )}
                                                </div>
                                            </td>
                                            <td className="p-2">
                                                <div className="flex flex-wrap gap-1">
                                                    {row.status === 'calculated' && (
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() => runWorkflowAction('subject', row.id, 'moderate')}
                                                        >
                                                            {t('results.calc.action_moderate')}
                                                        </Button>
                                                    )}
                                                    {(row.status === 'calculated' || row.status === 'reviewed') && (
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() => runWorkflowAction('subject', row.id, 'approve')}
                                                        >
                                                            {t('results.calc.action_approve')}
                                                        </Button>
                                                    )}
                                                    {row.status === 'approved' && (
                                                        <Button
                                                            size="sm"
                                                            onClick={() => runWorkflowAction('subject', row.id, 'publish')}
                                                        >
                                                            {t('results.calc.action_publish')}
                                                        </Button>
                                                    )}
                                                    {row.status === 'published' && (
                                                        <Button
                                                            size="sm"
                                                            variant="destructive"
                                                            onClick={() => setWithdrawTarget({ type: 'subject', id: row.id })}
                                                        >
                                                            {t('results.calc.action_withdraw')}
                                                        </Button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {subjectResults.last_page > 1 && (
                        <div className="mt-4 flex items-center justify-between text-xs text-muted-foreground">
                            <span>
                                {t('results.common.page')} {formatNumber(subjectResults.current_page)} /{' '}
                                {formatNumber(subjectResults.last_page)}
                            </span>
                            <div className="flex gap-2">
                                <Button
                                    size="sm"
                                    variant="outline"
                                    disabled={!subjectResults.prev_page_url}
                                    onClick={() =>
                                        subjectResults.prev_page_url &&
                                        router.get(subjectResults.prev_page_url, {}, { preserveState: true })
                                    }
                                >
                                    {t('results.common.previous')}
                                </Button>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    disabled={!subjectResults.next_page_url}
                                    onClick={() =>
                                        subjectResults.next_page_url &&
                                        router.get(subjectResults.next_page_url, {}, { preserveState: true })
                                    }
                                >
                                    {t('results.common.next')}
                                </Button>
                            </div>
                        </div>
                    )}
                </CardContent>
            </Card>

            {termResults.length > 0 && (
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{t('results.calc.term_results')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-start text-xs text-muted-foreground">
                                        <th className="p-2 text-start">{t('results.calc.col_student')}</th>
                                        <th className="p-2 text-start">{t('results.calc.col_term')}</th>
                                        <th className="p-2 text-start">{t('results.calc.col_percentage')}</th>
                                        <th className="p-2 text-start">{t('results.calc.col_grade')}</th>
                                        <th className="p-2 text-start">{t('results.calc.col_status')}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {termResults.map((row) => (
                                        <tr key={row.id} className="border-b last:border-0">
                                            <td className="p-2 font-medium">{studentDisplayName(row.student, isAr)}</td>
                                            <td className="p-2">
                                                {row.academic_term
                                                    ? isAr
                                                        ? row.academic_term.name_ar
                                                        : row.academic_term.name_en
                                                    : '-'}
                                            </td>
                                            <td className="p-2">{row.percentage}%</td>
                                            <td className="p-2">{row.grade_label ?? '-'}</td>
                                            <td className="p-2">
                                                <Badge variant={row.status === 'published' ? 'default' : 'secondary'}>
                                                    {row.status}
                                                </Badge>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            )}

            {annualResults.length > 0 && (
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{t('results.calc.annual_results')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-start text-xs text-muted-foreground">
                                        <th className="p-2 text-start">{t('results.calc.col_student')}</th>
                                        <th className="p-2 text-start">{t('results.calc.col_percentage')}</th>
                                        <th className="p-2 text-start">{t('results.calc.col_grade')}</th>
                                        <th className="p-2 text-start">{t('results.calc.col_status')}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {annualResults.map((row) => (
                                        <tr key={row.id} className="border-b last:border-0">
                                            <td className="p-2 font-medium">{studentDisplayName(row.student, isAr)}</td>
                                            <td className="p-2">{row.percentage}%</td>
                                            <td className="p-2">{row.grade_label ?? '-'}</td>
                                            <td className="p-2">
                                                <Badge variant={row.status === 'published' ? 'default' : 'secondary'}>
                                                    {row.status}
                                                </Badge>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            )}

            <FormDialog
                open={calcOpen}
                onOpenChange={setCalcOpen}
                title={t('results.calc.title')}
                onSubmit={handleCalcSubmit}
                processing={calcForm.processing}
                submitLabel={t('results.calc.run_btn')}
            >
                <div className="grid gap-3">
                    <FormField label={t('results.calc.scope_label')} error={calcForm.errors.scope}>
                        <select
                            className={SELECT_CLASS}
                            value={calcForm.data.scope}
                            onChange={(e) => calcForm.setData('scope', e.target.value)}
                        >
                            <option value="subject">{t('results.calc.scope_subject')}</option>
                            <option value="term">{t('results.calc.scope_term')}</option>
                            <option value="annual">{t('results.calc.scope_annual')}</option>
                        </select>
                    </FormField>
                    <FormField label={t('results.scores.year_label')} error={calcForm.errors.academic_year_id}>
                        <select
                            className={SELECT_CLASS}
                            value={calcForm.data.academic_year_id}
                            onChange={(e) => calcForm.setData('academic_year_id', e.target.value)}
                        >
                            {lookups.academicYears.map((y) => (
                                <option key={y.id} value={y.id}>
                                    {isAr ? y.name_ar : y.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    {calcForm.data.scope !== 'annual' && (
                        <FormField label={t('results.scores.term_label')} error={calcForm.errors.academic_term_id}>
                            <select
                                className={SELECT_CLASS}
                                value={calcForm.data.academic_term_id}
                                onChange={(e) => calcForm.setData('academic_term_id', e.target.value)}
                            >
                                <option value="">{t('results.filter.all_terms')}</option>
                                {lookups.academicTerms.map((term) => (
                                    <option key={term.id} value={term.id}>
                                        {isAr ? term.name_ar : term.name_en}
                                    </option>
                                ))}
                            </select>
                        </FormField>
                    )}
                    <FormField label={t('results.scores.class_label')} error={calcForm.errors.school_class_id}>
                        <select
                            className={SELECT_CLASS}
                            value={calcForm.data.school_class_id}
                            onChange={(e) => calcForm.setData('school_class_id', e.target.value)}
                        >
                            {lookups.classes.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {isAr ? c.name_ar : c.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    {calcForm.data.scope === 'subject' && (
                        <FormField label={t('results.scores.subject_label')} error={calcForm.errors.subject_id}>
                            <select
                                className={SELECT_CLASS}
                                value={calcForm.data.subject_id}
                                onChange={(e) => calcForm.setData('subject_id', e.target.value)}
                            >
                                {lookups.subjects.map((s) => (
                                    <option key={s.id} value={s.id}>
                                        {isAr ? s.name_ar : s.name_en}
                                    </option>
                                ))}
                            </select>
                        </FormField>
                    )}
                    <FormField label={t('results.calc.policy_label')} error={calcForm.errors.grading_policy_id}>
                        <select
                            className={SELECT_CLASS}
                            value={calcForm.data.grading_policy_id}
                            onChange={(e) => calcForm.setData('grading_policy_id', e.target.value)}
                        >
                            {lookups.gradingPolicies.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {isAr ? p.name_ar : p.name_en} (v{p.version})
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            checked={calcForm.data.commit}
                            onChange={(e) => calcForm.setData('commit', e.target.checked)}
                        />
                        <span>{t('results.calc.commit_label')}</span>
                    </label>
                </div>
            </FormDialog>

            <FormDialog
                open={withdrawTarget !== null}
                onOpenChange={(open) => !open && setWithdrawTarget(null)}
                title={t('results.calc.withdraw_title')}
                description={t('results.calc.withdraw_desc')}
                onSubmit={handleWithdrawSubmit}
                processing={withdrawForm.processing}
                submitLabel={t('results.calc.action_withdraw')}
            >
                <FormField label={t('results.calc.withdraw_reason')} error={withdrawForm.errors.withdrawn_reason}>
                    <Input
                        value={withdrawForm.data.withdrawn_reason}
                        onChange={(e) => withdrawForm.setData('withdrawn_reason', e.target.value)}
                        required
                    />
                </FormField>
            </FormDialog>
        </div>
    );
}
