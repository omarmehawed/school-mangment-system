import { useForm } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Download, Plus, ShieldAlert } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useLocale } from '@/lib/i18n';
import type { CommitteeRow, ExamPermissions, ExamRow, IncidentRow, Paginated } from '../types';
import { statusBadgeClass } from '../types';
import { PaginationBar } from '@/components/shared/pagination-bar';

type Props = {
    incidents: Paginated<IncidentRow>;
    exams: ExamRow[];
    committees: CommitteeRow[];
    permissions: ExamPermissions;
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

const INCIDENT_TYPES = ['cheating', 'disruption', 'medical', 'late_arrival', 'paper_issue', 'other'] as const;

export function IncidentsTab({ incidents, exams, committees, permissions }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    const [createOpen, setCreateOpen] = useState(false);
    const [resolveTarget, setResolveTarget] = useState<IncidentRow | null>(null);
    const [escalateTarget, setEscalateTarget] = useState<IncidentRow | null>(null);

    const createForm = useForm<{
        exam_id: string;
        exam_committee_id: string;
        student_id: string;
        incident_type: string;
        description: string;
        evidence: File | null;
    }>({
        exam_id: exams[0]?.id ? String(exams[0].id) : '',
        exam_committee_id: '',
        student_id: '',
        incident_type: 'cheating',
        description: '',
        evidence: null,
    });

    const resolveForm = useForm({
        status: 'resolved',
        resolution_note: '',
    });

    const escalateForm = useForm({
        severity: 'high',
        notes: '',
    });

    const submitCreate = (e: FormEvent) => {
        e.preventDefault();
        createForm.post('/examinations/incidents', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setCreateOpen(false);
                createForm.reset('description', 'student_id', 'evidence');
            },
        });
    };

    const submitResolve = (e: FormEvent) => {
        e.preventDefault();
        if (!resolveTarget) {
            return;
        }
        resolveForm.patch(`/examinations/incidents/${resolveTarget.id}/resolve`, {
            preserveScroll: true,
            onSuccess: () => {
                setResolveTarget(null);
                resolveForm.reset();
            },
        });
    };

    const submitEscalate = (e: FormEvent) => {
        e.preventDefault();
        if (!escalateTarget) {
            return;
        }
        escalateForm.post(`/examinations/incidents/${escalateTarget.id}/escalate`, {
            preserveScroll: true,
            onSuccess: () => {
                setEscalateTarget(null);
                escalateForm.reset();
            },
        });
    };

    return (
        <div className="space-y-4">
            <Card>
                <CardHeader className="flex flex-row items-center justify-between py-4">
                    <CardTitle className="text-base">{t('examinations.tabs.incidents')}</CardTitle>
                    {permissions.can_manage_incidents && (
                        <Button size="sm" onClick={() => setCreateOpen(true)} disabled={exams.length === 0}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('examinations.new_incident')}
                        </Button>
                    )}
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.exam')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.incident_type')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.description')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.status')}</th>
                                    <th className="px-4 py-2.5 text-end">{t('examinations.cols.actions')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {incidents.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={5} className="px-4 py-8 text-center text-muted-foreground">
                                            {t('examinations.no_incidents')}
                                        </td>
                                    </tr>
                                ) : (
                                    incidents.data.map((inc) => (
                                        <tr key={inc.id} className="align-top hover:bg-muted/20">
                                            <td className="px-4 py-3 text-xs">
                                                <div className="font-medium">{inc.exam?.title ?? `#${inc.exam_id}`}</div>
                                                <div className="text-muted-foreground">
                                                    {inc.committee ? (isAr ? inc.committee.name_ar || inc.committee.name_en : inc.committee.name_en) : ''}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-xs">
                                                <Badge variant="outline">
                                                    {INCIDENT_TYPES.includes(inc.incident_type as (typeof INCIDENT_TYPES)[number])
                                                        ? t(`examinations.incident_types.${inc.incident_type}`)
                                                        : inc.incident_type}
                                                </Badge>
                                                {inc.escalated_behavior_incident_id && (
                                                    <div className="mt-1">
                                                        <Badge variant="destructive" className="text-[10px]">
                                                            {t('examinations.escalated_badge')}
                                                        </Badge>
                                                    </div>
                                                )}
                                            </td>
                                            <td className="max-w-md px-4 py-3 text-xs">
                                                <p>{inc.description}</p>
                                                {inc.resolution_note && (
                                                    <p className="mt-1 text-muted-foreground">→ {inc.resolution_note}</p>
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                <span className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${statusBadgeClass(inc.status)}`}>
                                                    {t(`examinations.status.${inc.status}`)}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-end">
                                                <div className="flex flex-wrap justify-end gap-1.5">
                                                    {inc.evidence_path && (
                                                        <Button variant="ghost" size="sm" asChild>
                                                            <a href={`/examinations/incidents/${inc.id}/evidence`}>
                                                                <Download className="me-1 h-3.5 w-3.5" />
                                                                {t('examinations.download_evidence')}
                                                            </a>
                                                        </Button>
                                                    )}
                                                    {permissions.can_manage_incidents && (
                                                        <>
                                                            <Button
                                                                variant="outline"
                                                                size="sm"
                                                                onClick={() => {
                                                                    setResolveTarget(inc);
                                                                    resolveForm.setData({
                                                                        status: 'resolved',
                                                                        resolution_note: inc.resolution_note ?? '',
                                                                    });
                                                                }}
                                                            >
                                                                <CheckCircle2 className="me-1 h-3.5 w-3.5" />
                                                                {t('examinations.resolve_incident')}
                                                            </Button>
                                                            {!inc.escalated_behavior_incident_id && (
                                                                <Button
                                                                    variant="destructive"
                                                                    size="sm"
                                                                    onClick={() => setEscalateTarget(inc)}
                                                                >
                                                                    <ShieldAlert className="me-1 h-3.5 w-3.5" />
                                                                    {t('examinations.escalate_sa')}
                                                                </Button>
                                                            )}
                                                        </>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                    <PaginationBar paginator={incidents} />
                </CardContent>
            </Card>

            {/* Create Incident Modal */}
            <FormDialog
                open={createOpen}
                onOpenChange={setCreateOpen}
                title={t('examinations.new_incident')}
                processing={createForm.processing}
                onSubmit={submitCreate}
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <FormField label={t('examinations.fields.exam')} required error={createForm.errors.exam_id}>
                        <select
                            className={SELECT_CLASS}
                            value={createForm.data.exam_id}
                            onChange={(e) => createForm.setData('exam_id', e.target.value)}
                            required
                        >
                            {exams.map((ex) => (
                                <option key={ex.id} value={ex.id}>
                                    {ex.code} — {ex.title}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.committee')}>
                        <select
                            className={SELECT_CLASS}
                            value={createForm.data.exam_committee_id}
                            onChange={(e) => createForm.setData('exam_committee_id', e.target.value)}
                        >
                            <option value="">{t('common.none')}</option>
                            {committees.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {isAr ? c.name_ar || c.name_en : c.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.incident_type')} required>
                        <select
                            className={SELECT_CLASS}
                            value={createForm.data.incident_type}
                            onChange={(e) => createForm.setData('incident_type', e.target.value)}
                        >
                            {INCIDENT_TYPES.map((it) => (
                                <option key={it} value={it}>
                                    {t(`examinations.incident_types.${it}`)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.student_id')}>
                        <Input
                            type="number"
                            value={createForm.data.student_id}
                            onChange={(e) => createForm.setData('student_id', e.target.value)}
                        />
                    </FormField>
                    <FormField label={t('examinations.fields.description')} required error={createForm.errors.description} className="sm:col-span-2">
                        <textarea
                            className="min-h-24 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            value={createForm.data.description}
                            onChange={(e) => createForm.setData('description', e.target.value)}
                            required
                        />
                    </FormField>
                    <FormField label={t('examinations.fields.evidence_file')} className="sm:col-span-2">
                        <Input
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            onChange={(e) => createForm.setData('evidence', e.target.files?.[0] ?? null)}
                        />
                    </FormField>
                </div>
            </FormDialog>

            {/* Resolve Incident Modal */}
            <FormDialog
                open={resolveTarget !== null}
                onOpenChange={(open) => !open && setResolveTarget(null)}
                title={t('examinations.resolve_incident')}
                processing={resolveForm.processing}
                onSubmit={submitResolve}
            >
                <div className="space-y-4">
                    <FormField label={t('examinations.fields.status')} required>
                        <select
                            className={SELECT_CLASS}
                            value={resolveForm.data.status}
                            onChange={(e) => resolveForm.setData('status', e.target.value)}
                        >
                            <option value="open">{t('examinations.status.open')}</option>
                            <option value="under_review">{t('examinations.status.under_review')}</option>
                            <option value="resolved">{t('examinations.status.resolved')}</option>
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.resolution_note')}>
                        <textarea
                            className="min-h-24 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            value={resolveForm.data.resolution_note}
                            onChange={(e) => resolveForm.setData('resolution_note', e.target.value)}
                        />
                    </FormField>
                </div>
            </FormDialog>

            {/* Escalate to Student Affairs Modal */}
            <FormDialog
                open={escalateTarget !== null}
                onOpenChange={(open) => !open && setEscalateTarget(null)}
                title={t('examinations.escalate_sa')}
                description={escalateTarget?.description}
                submitLabel={t('examinations.escalate_sa')}
                processing={escalateForm.processing}
                onSubmit={submitEscalate}
            >
                <div className="space-y-4">
                    <div className="flex items-center gap-2 rounded-md bg-amber-50 p-3 text-xs text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                        <AlertTriangle className="h-4 w-4 shrink-0" />
                        <span>{t('examinations.escalate_sa')}</span>
                    </div>
                    <FormField label={t('examinations.fields.severity')} required>
                        <select
                            className={SELECT_CLASS}
                            value={escalateForm.data.severity}
                            onChange={(e) => escalateForm.setData('severity', e.target.value)}
                        >
                            <option value="low">{t('examinations.severity.low')}</option>
                            <option value="medium">{t('examinations.severity.medium')}</option>
                            <option value="high">{t('examinations.severity.high')}</option>
                            <option value="critical">{t('examinations.severity.critical')}</option>
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.notes')}>
                        <textarea
                            className="min-h-20 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            value={escalateForm.data.notes}
                            onChange={(e) => escalateForm.setData('notes', e.target.value)}
                        />
                    </FormField>
                </div>
            </FormDialog>
        </div>
    );
}
