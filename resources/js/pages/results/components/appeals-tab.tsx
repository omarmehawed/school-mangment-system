import { router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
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
import type { GradeAppealRow, Paginated } from '../types';

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-2.5 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

type Props = {
    appeals: Paginated<GradeAppealRow>;
};

export function AppealsTab({ appeals }: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    const [submitOpen, setSubmitOpen] = useState(false);
    const [decideTarget, setDecideTarget] = useState<GradeAppealRow | null>(null);

    const submitForm = useForm({
        student_id: '',
        subject_result_id: '',
        reason: '',
    });

    const decideForm = useForm({
        decision: 'approved',
        decision_note: '',
        adjusted_score: '',
    });

    const handleAppealSubmit = (e: FormEvent) => {
        e.preventDefault();
        submitForm.post('/results/appeals', {
            preserveScroll: true,
            onSuccess: () => {
                setSubmitOpen(false);
                submitForm.reset();
            },
        });
    };

    const handleDecideSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (!decideTarget) {
            return;
        }
        decideForm.post(`/results/appeals/${decideTarget.id}/decide`, {
            preserveScroll: true,
            onSuccess: () => {
                setDecideTarget(null);
                decideForm.reset();
            },
        });
    };

    return (
        <div className="space-y-4">
            <Card>
                <CardHeader className="flex flex-row items-center justify-between gap-2">
                    <CardTitle className="text-base">{t('results.tabs.appeals')}</CardTitle>
                    <Button size="sm" onClick={() => setSubmitOpen(true)}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('results.appeals.submit_btn')}
                    </Button>
                </CardHeader>
                <CardContent>
                    {appeals.data.length === 0 ? (
                        <p className="py-8 text-center text-sm text-muted-foreground">{t('results.appeals.empty')}</p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-start text-xs text-muted-foreground">
                                        <th className="p-2 text-start">{t('results.appeals.col_student')}</th>
                                        <th className="p-2 text-start">{t('results.appeals.col_subject')}</th>
                                        <th className="p-2 text-start">{t('results.appeals.col_reason')}</th>
                                        <th className="p-2 text-start">{t('results.appeals.col_status')}</th>
                                        <th className="p-2 text-start">{t('results.appeals.col_actions')}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {appeals.data.map((appeal) => (
                                        <tr key={appeal.id} className="border-b last:border-0">
                                            <td className="p-2 font-medium">{studentDisplayName(appeal.student, isAr)}</td>
                                            <td className="p-2">
                                                {appeal.subject_result?.subject
                                                    ? isAr
                                                        ? appeal.subject_result.subject.name_ar
                                                        : appeal.subject_result.subject.name_en
                                                    : '-'}
                                            </td>
                                            <td className="p-2 max-w-md truncate">{appeal.reason}</td>
                                            <td className="p-2">
                                                <Badge variant={appeal.status === 'approved' ? 'default' : 'secondary'}>
                                                    {appeal.status}
                                                </Badge>
                                            </td>
                                            <td className="p-2">
                                                {(appeal.status === 'submitted' || appeal.status === 'under_review') && (
                                                    <Button size="sm" variant="outline" onClick={() => setDecideTarget(appeal)}>
                                                        {t('results.appeals.decide_btn')}
                                                    </Button>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {appeals.last_page > 1 && (
                        <div className="mt-4 flex items-center justify-between text-xs text-muted-foreground">
                            <span>
                                {t('results.common.page')} {formatNumber(appeals.current_page)} /{' '}
                                {formatNumber(appeals.last_page)}
                            </span>
                            <div className="flex gap-2">
                                <Button
                                    size="sm"
                                    variant="outline"
                                    disabled={!appeals.prev_page_url}
                                    onClick={() =>
                                        appeals.prev_page_url && router.get(appeals.prev_page_url, {}, { preserveState: true })
                                    }
                                >
                                    {t('results.common.previous')}
                                </Button>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    disabled={!appeals.next_page_url}
                                    onClick={() =>
                                        appeals.next_page_url && router.get(appeals.next_page_url, {}, { preserveState: true })
                                    }
                                >
                                    {t('results.common.next')}
                                </Button>
                            </div>
                        </div>
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={submitOpen}
                onOpenChange={setSubmitOpen}
                title={t('results.appeals.submit_title')}
                onSubmit={handleAppealSubmit}
                processing={submitForm.processing}
                submitLabel={t('results.common.submit')}
            >
                <div className="grid gap-3">
                    <FormField label={t('results.scores.student_id')} error={submitForm.errors.student_id}>
                        <Input
                            type="number"
                            value={submitForm.data.student_id}
                            onChange={(e) => submitForm.setData('student_id', e.target.value)}
                            required
                        />
                    </FormField>
                    <FormField label={t('results.appeals.subject_result_id')} error={submitForm.errors.subject_result_id}>
                        <Input
                            type="number"
                            value={submitForm.data.subject_result_id}
                            onChange={(e) => submitForm.setData('subject_result_id', e.target.value)}
                            required
                        />
                    </FormField>
                    <FormField label={t('results.appeals.reason_label')} error={submitForm.errors.reason}>
                        <Input
                            value={submitForm.data.reason}
                            onChange={(e) => submitForm.setData('reason', e.target.value)}
                            required
                        />
                    </FormField>
                </div>
            </FormDialog>

            <FormDialog
                open={decideTarget !== null}
                onOpenChange={(open) => !open && setDecideTarget(null)}
                title={t('results.appeals.decide_title')}
                onSubmit={handleDecideSubmit}
                processing={decideForm.processing}
                submitLabel={t('results.common.confirm')}
            >
                <div className="grid gap-3">
                    <FormField label={t('results.appeals.decision_label')} error={decideForm.errors.decision}>
                        <select
                            className={SELECT_CLASS}
                            value={decideForm.data.decision}
                            onChange={(e) => decideForm.setData('decision', e.target.value)}
                        >
                            <option value="approved">{t('results.appeals.decision_approved')}</option>
                            <option value="rejected">{t('results.appeals.decision_rejected')}</option>
                        </select>
                    </FormField>
                    <FormField label={t('results.appeals.decision_note')} error={decideForm.errors.decision_note}>
                        <Input
                            value={decideForm.data.decision_note}
                            onChange={(e) => decideForm.setData('decision_note', e.target.value)}
                            required
                        />
                    </FormField>
                    {decideForm.data.decision === 'approved' && (
                        <FormField label={t('results.appeals.adjusted_score')} error={decideForm.errors.adjusted_score}>
                            <Input
                                type="number"
                                step="0.01"
                                value={decideForm.data.adjusted_score}
                                onChange={(e) => decideForm.setData('adjusted_score', e.target.value)}
                            />
                        </FormField>
                    )}
                </div>
            </FormDialog>
        </div>
    );
}
