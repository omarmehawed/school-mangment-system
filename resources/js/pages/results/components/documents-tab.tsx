import { Link, router, useForm } from '@inertiajs/react';
import { Download, FilePlus2, Layers, Palette } from 'lucide-react';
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
    BatchPdfJobRow,
    IssuedDocumentRow,
    Paginated,
    ReportCardTemplateRow,
    ResultsFilters,
    ResultsLookups,
} from '../types';

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-2.5 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

type Props = {
    documents: Paginated<IssuedDocumentRow>;
    templates: ReportCardTemplateRow[];
    batchPdfJobs: BatchPdfJobRow[];
    lookups: ResultsLookups;
    filters: ResultsFilters;
};

export function DocumentsTab({ documents, templates, batchPdfJobs, lookups, filters }: Props) {
    const { t, locale, formatDateTime, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    const [issueOpen, setIssueOpen] = useState(false);
    const [batchOpen, setBatchOpen] = useState(false);
    const [docAction, setDocAction] = useState<{ mode: 'revoke' | 'reissue'; id: number } | null>(null);

    const issueForm = useForm({
        student_id: '',
        academic_year_id: String(filters.academic_year_id ?? lookups.academicYears[0]?.id ?? ''),
        academic_term_id: String(filters.academic_term_id ?? ''),
        template_id: String(templates[0]?.id ?? ''),
    });

    const batchForm = useForm({
        school_class_id: String(filters.school_class_id ?? lookups.classes[0]?.id ?? ''),
        academic_year_id: String(filters.academic_year_id ?? lookups.academicYears[0]?.id ?? ''),
        academic_term_id: String(filters.academic_term_id ?? ''),
        template_id: String(templates[0]?.id ?? ''),
    });

    const reasonForm = useForm({
        revoked_reason: '',
    });

    const handleIssueSubmit = (e: FormEvent) => {
        e.preventDefault();
        issueForm.post('/results/documents/issue', {
            preserveScroll: true,
            onSuccess: () => {
                setIssueOpen(false);
                issueForm.reset('student_id');
            },
        });
    };

    const handleBatchSubmit = (e: FormEvent) => {
        e.preventDefault();
        batchForm.post('/results/documents/batch-pdf', {
            preserveScroll: true,
            onSuccess: () => setBatchOpen(false),
        });
    };

    const handleReasonSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (!docAction) {
            return;
        }
        reasonForm.post(`/results/documents/${docAction.id}/${docAction.mode}`, {
            preserveScroll: true,
            onSuccess: () => {
                setDocAction(null);
                reasonForm.reset();
            },
        });
    };

    return (
        <div className="space-y-4">
            <Card>
                <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                    <CardTitle className="text-base">{t('results.docs.templates_title')}</CardTitle>
                    <div className="flex flex-wrap gap-2">
                        <Button size="sm" variant="outline" onClick={() => setBatchOpen(true)}>
                            <Layers className="me-1.5 h-4 w-4" />
                            {t('results.docs.batch_pdf_btn')}
                        </Button>
                        <Button size="sm" onClick={() => setIssueOpen(true)}>
                            <FilePlus2 className="me-1.5 h-4 w-4" />
                            {t('results.docs.issue_btn')}
                        </Button>
                    </div>
                </CardHeader>
                <CardContent>
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        {templates.map((tpl) => (
                            <div key={tpl.id} className="flex flex-col justify-between rounded-lg border p-3">
                                <div>
                                    <div className="font-medium">{isAr ? tpl.name_ar : tpl.name_en}</div>
                                    <div className="mt-1 text-xs text-muted-foreground">{tpl.document_type}</div>
                                </div>
                                <div className="mt-3 flex gap-2">
                                    <Button size="sm" variant="outline" asChild>
                                        <Link href={`/results/templates/${tpl.id}/designer`}>
                                            <Palette className="me-1.5 h-3.5 w-3.5" />
                                            {t('results.docs.open_designer')}
                                        </Link>
                                    </Button>
                                    <Button size="sm" variant="ghost" asChild>
                                        <a href={`/results/templates/${tpl.id}/preview`} target="_blank" rel="noreferrer">
                                            {t('results.docs.preview_pdf')}
                                        </a>
                                    </Button>
                                </div>
                            </div>
                        ))}
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('results.docs.issued_title')}</CardTitle>
                </CardHeader>
                <CardContent>
                    {documents.data.length === 0 ? (
                        <p className="py-8 text-center text-sm text-muted-foreground">{t('results.docs.empty')}</p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-start text-xs text-muted-foreground">
                                        <th className="p-2 text-start">{t('results.docs.col_number')}</th>
                                        <th className="p-2 text-start">{t('results.docs.col_student')}</th>
                                        <th className="p-2 text-start">{t('results.docs.col_type')}</th>
                                        <th className="p-2 text-start">{t('results.docs.col_status')}</th>
                                        <th className="p-2 text-start">{t('results.docs.col_issued_at')}</th>
                                        <th className="p-2 text-start">{t('results.docs.col_actions')}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {documents.data.map((doc) => (
                                        <tr key={doc.id} className="border-b last:border-0">
                                            <td className="p-2 font-mono text-xs">{doc.document_number}</td>
                                            <td className="p-2 font-medium">{studentDisplayName(doc.student, isAr)}</td>
                                            <td className="p-2">{doc.document_type}</td>
                                            <td className="p-2">
                                                <Badge variant={doc.status === 'active' ? 'default' : 'destructive'}>
                                                    {doc.status}
                                                </Badge>
                                            </td>
                                            <td className="p-2 text-xs text-muted-foreground">
                                                {formatDateTime(doc.issued_at)}
                                            </td>
                                            <td className="p-2">
                                                <div className="flex flex-wrap gap-1">
                                                    <Button size="sm" variant="outline" asChild>
                                                        <a href={`/results/documents/${doc.id}/download`} target="_blank" rel="noreferrer">
                                                            <Download className="me-1 h-3.5 w-3.5" />
                                                            {t('results.docs.download')}
                                                        </a>
                                                    </Button>
                                                    {doc.status === 'active' && (
                                                        <>
                                                            <Button
                                                                size="sm"
                                                                variant="outline"
                                                                onClick={() => setDocAction({ mode: 'reissue', id: doc.id })}
                                                            >
                                                                {t('results.docs.reissue')}
                                                            </Button>
                                                            <Button
                                                                size="sm"
                                                                variant="destructive"
                                                                onClick={() => setDocAction({ mode: 'revoke', id: doc.id })}
                                                            >
                                                                {t('results.docs.revoke')}
                                                            </Button>
                                                        </>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {documents.last_page > 1 && (
                        <div className="mt-4 flex items-center justify-between text-xs text-muted-foreground">
                            <span>
                                {t('results.common.page')} {formatNumber(documents.current_page)} /{' '}
                                {formatNumber(documents.last_page)}
                            </span>
                            <div className="flex gap-2">
                                <Button
                                    size="sm"
                                    variant="outline"
                                    disabled={!documents.prev_page_url}
                                    onClick={() =>
                                        documents.prev_page_url && router.get(documents.prev_page_url, {}, { preserveState: true })
                                    }
                                >
                                    {t('results.common.previous')}
                                </Button>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    disabled={!documents.next_page_url}
                                    onClick={() =>
                                        documents.next_page_url && router.get(documents.next_page_url, {}, { preserveState: true })
                                    }
                                >
                                    {t('results.common.next')}
                                </Button>
                            </div>
                        </div>
                    )}
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('results.docs.batch_jobs_title')}</CardTitle>
                </CardHeader>
                <CardContent>
                    {batchPdfJobs.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('results.docs.no_batch_jobs')}</p>
                    ) : (
                        <div className="space-y-2">
                            {batchPdfJobs.map((job) => (
                                <div key={job.id} className="flex items-center justify-between rounded border px-3 py-2 text-sm">
                                    <span>
                                        #{job.id} — {formatNumber(job.processed_items)} / {formatNumber(job.total_items)}
                                    </span>
                                    <Badge variant="secondary">{job.status}</Badge>
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={issueOpen}
                onOpenChange={setIssueOpen}
                title={t('results.docs.issue_title')}
                onSubmit={handleIssueSubmit}
                processing={issueForm.processing}
                submitLabel={t('results.docs.issue_btn')}
            >
                <div className="grid gap-3">
                    <FormField label={t('results.scores.student_id')} error={issueForm.errors.student_id}>
                        <Input
                            type="number"
                            value={issueForm.data.student_id}
                            onChange={(e) => issueForm.setData('student_id', e.target.value)}
                            required
                        />
                    </FormField>
                    <FormField label={t('results.scores.year_label')} error={issueForm.errors.academic_year_id}>
                        <select
                            className={SELECT_CLASS}
                            value={issueForm.data.academic_year_id}
                            onChange={(e) => issueForm.setData('academic_year_id', e.target.value)}
                        >
                            {lookups.academicYears.map((y) => (
                                <option key={y.id} value={y.id}>
                                    {isAr ? y.name_ar : y.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('results.scores.term_label')} error={issueForm.errors.academic_term_id}>
                        <select
                            className={SELECT_CLASS}
                            value={issueForm.data.academic_term_id}
                            onChange={(e) => issueForm.setData('academic_term_id', e.target.value)}
                        >
                            <option value="">{t('results.filter.all_terms')}</option>
                            {lookups.academicTerms.map((term) => (
                                <option key={term.id} value={term.id}>
                                    {isAr ? term.name_ar : term.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('results.docs.template_label')} error={issueForm.errors.template_id}>
                        <select
                            className={SELECT_CLASS}
                            value={issueForm.data.template_id}
                            onChange={(e) => issueForm.setData('template_id', e.target.value)}
                        >
                            {templates.map((tpl) => (
                                <option key={tpl.id} value={tpl.id}>
                                    {isAr ? tpl.name_ar : tpl.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
            </FormDialog>

            <FormDialog
                open={batchOpen}
                onOpenChange={setBatchOpen}
                title={t('results.docs.batch_title')}
                onSubmit={handleBatchSubmit}
                processing={batchForm.processing}
                submitLabel={t('results.docs.batch_pdf_btn')}
            >
                <div className="grid gap-3">
                    <FormField label={t('results.scores.class_label')} error={batchForm.errors.school_class_id}>
                        <select
                            className={SELECT_CLASS}
                            value={batchForm.data.school_class_id}
                            onChange={(e) => batchForm.setData('school_class_id', e.target.value)}
                        >
                            {lookups.classes.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {isAr ? c.name_ar : c.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('results.scores.year_label')} error={batchForm.errors.academic_year_id}>
                        <select
                            className={SELECT_CLASS}
                            value={batchForm.data.academic_year_id}
                            onChange={(e) => batchForm.setData('academic_year_id', e.target.value)}
                        >
                            {lookups.academicYears.map((y) => (
                                <option key={y.id} value={y.id}>
                                    {isAr ? y.name_ar : y.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('results.docs.template_label')} error={batchForm.errors.template_id}>
                        <select
                            className={SELECT_CLASS}
                            value={batchForm.data.template_id}
                            onChange={(e) => batchForm.setData('template_id', e.target.value)}
                        >
                            {templates.map((tpl) => (
                                <option key={tpl.id} value={tpl.id}>
                                    {isAr ? tpl.name_ar : tpl.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
            </FormDialog>

            <FormDialog
                open={docAction !== null}
                onOpenChange={(open) => !open && setDocAction(null)}
                title={docAction?.mode === 'reissue' ? t('results.docs.reissue_title') : t('results.docs.revoke_title')}
                onSubmit={handleReasonSubmit}
                processing={reasonForm.processing}
                submitLabel={t('results.common.confirm')}
            >
                <FormField label={t('results.docs.reason_label')} error={reasonForm.errors.revoked_reason}>
                    <Input
                        value={reasonForm.data.revoked_reason}
                        onChange={(e) => reasonForm.setData('revoked_reason', e.target.value)}
                        required
                    />
                </FormField>
            </FormDialog>
        </div>
    );
}
