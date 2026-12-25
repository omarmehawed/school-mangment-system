import { Head, router, useForm } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Clock, FileText, Save } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { statusBadgeClass } from './types';

type AssignmentItem = {
    id: number;
    exam_id: number;
    exam_code: string;
    exam_title: string;
    subject_en: string;
    subject_ar: string;
    window_start_at: string | null;
    exam_committee_id: number;
    committee_en: string;
    committee_ar: string;
    role: string;
    end_report_note: string | null;
};

type RosterStudent = {
    student_id: number;
    student_number: string;
    student_name_en: string;
    student_name_ar: string;
    seat_number: string;
    classroom_name: string;
    participation_id: number | null;
    status: string;
    reason: string | null;
    attendance_excuse_id: number | null;
};

type HallIncident = {
    id: number;
    student_name: string | null;
    incident_type: string;
    description: string;
    status: string;
    created_at: string | null;
};

type Props = {
    assignments: AssignmentItem[];
    activeAssignmentId: number | null;
    roster: RosterStudent[];
    incidents: HallIncident[];
    participationStatuses: string[];
};

const SELECT_CLASS =
    'flex h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

const INCIDENT_TYPES = ['cheating', 'disruption', 'medical', 'late_arrival', 'paper_issue', 'other'] as const;

export default function InvigilatorExamDayPage({
    assignments,
    activeAssignmentId,
    roster,
    incidents,
    participationStatuses,
}: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('examinations.title'), href: '/examinations' },
        { title: t('examinations.invigilator.title'), href: '/examinations/invigilator/exam-day' },
    ]);

    const activeAssignment = useMemo(
        () => assignments.find((a) => a.id === activeAssignmentId) ?? assignments[0] ?? null,
        [assignments, activeAssignmentId],
    );

    const [statuses, setStatuses] = useState<Record<number, string>>(() => {
        const map: Record<number, string> = {};
        for (const s of roster) {
            map[s.student_id] = s.status;
        }
        return map;
    });
    const [savingRollCall, setSavingRollCall] = useState(false);
    const [incidentOpen, setIncidentOpen] = useState(false);
    const [endReportOpen, setEndReportOpen] = useState(false);
    const [nowMs, setNowMs] = useState(() => Date.now());

    useEffect(() => {
        const map: Record<number, string> = {};
        for (const s of roster) {
            map[s.student_id] = s.status;
        }
        setStatuses(map);
    }, [roster]);

    useEffect(() => {
        const timer = setInterval(() => setNowMs(Date.now()), 30000);
        return () => clearInterval(timer);
    }, []);

    const incidentForm = useForm({
        student_id: '',
        incident_type: 'disruption',
        description: '',
    });

    const endReportForm = useForm({
        end_report_note: activeAssignment?.end_report_note ?? '',
    });

    const remainingLabel = useMemo(() => {
        if (!activeAssignment?.window_start_at) {
            return t('examinations.invigilator.time_not_set');
        }
        const startMs = new Date(activeAssignment.window_start_at).getTime();
        const endMs = startMs + 90 * 60 * 1000;
        const diffMin = Math.round((endMs - nowMs) / 60000);
        if (diffMin <= 0) {
            return t('examinations.invigilator.time_ended');
        }
        const hours = Math.floor(diffMin / 60);
        const mins = diffMin % 60;
        return `${formatNumber(hours)}h ${formatNumber(mins)}m`;
    }, [activeAssignment?.window_start_at, nowMs, t, formatNumber]);

    const saveRollCall = () => {
        if (!activeAssignment || roster.length === 0) return;
        setSavingRollCall(true);
        router.post(
            `/examinations/invigilator/exams/${activeAssignment.exam_id}/roll-call`,
            {
                entries: roster.map((s) => ({
                    student_id: s.student_id,
                    status: statuses[s.student_id] ?? s.status,
                })),
            },
            {
                preserveScroll: true,
                onFinish: () => setSavingRollCall(false),
            },
        );
    };

    const submitQuickIncident = (e: FormEvent) => {
        e.preventDefault();
        if (!activeAssignment) return;
        incidentForm.post(`/examinations/invigilator/assignments/${activeAssignment.id}/quick-incident`, {
            preserveScroll: true,
            onSuccess: () => {
                setIncidentOpen(false);
                incidentForm.reset('description', 'student_id');
            },
        });
    };

    const submitEndReport = (e: FormEvent) => {
        e.preventDefault();
        if (!activeAssignment) return;
        endReportForm.post(`/examinations/invigilator/assignments/${activeAssignment.id}/end-report`, {
            preserveScroll: true,
            onSuccess: () => setEndReportOpen(false),
        });
    };

    const quickStatuses = participationStatuses.filter((st) => ['present', 'absent', 'absent_excused', 'withdrawn'].includes(st));

    return (
        <div className="mx-auto max-w-4xl space-y-5">
            <Head title={t('examinations.invigilator.title')} />

            <PageHeader
                title={t('examinations.invigilator.title')}
                description={t('examinations.invigilator.subtitle')}
                actions={
                    activeAssignment ? (
                        <div className="flex flex-wrap gap-2">
                            <Button variant="destructive" size="sm" className="h-10" onClick={() => setIncidentOpen(true)}>
                                <AlertTriangle className="me-1.5 h-4 w-4" />
                                {t('examinations.invigilator.quick_incident')}
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                className="h-10"
                                onClick={() => {
                                    endReportForm.setData('end_report_note', activeAssignment.end_report_note ?? '');
                                    setEndReportOpen(true);
                                }}
                            >
                                <FileText className="me-1.5 h-4 w-4" />
                                {t('examinations.invigilator.end_report')}
                            </Button>
                        </div>
                    ) : undefined
                }
            />

            {assignments.length === 0 ? (
                <Card>
                    <CardContent className="py-10 text-center text-sm text-muted-foreground">
                        {t('examinations.invigilator.no_assignments')}
                    </CardContent>
                </Card>
            ) : (
                <>
                    {/* Committee selector + Remaining time */}
                    <Card>
                        <CardContent className="grid gap-4 pt-4 sm:grid-cols-3">
                            <div className="sm:col-span-2">
                                <label className="mb-1.5 block text-xs font-medium text-muted-foreground">
                                    {t('examinations.invigilator.select_committee')}
                                </label>
                                <select
                                    className={SELECT_CLASS}
                                    value={activeAssignment?.id ?? ''}
                                    onChange={(e) =>
                                        router.get(
                                            '/examinations/invigilator/exam-day',
                                            { assignment_id: e.target.value },
                                            { preserveState: false },
                                        )
                                    }
                                >
                                    {assignments.map((a) => (
                                        <option key={a.id} value={a.id}>
                                            {a.exam_code} — {a.exam_title} ({isAr ? a.committee_ar || a.committee_en : a.committee_en})
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="flex flex-col justify-center rounded-md border bg-muted/30 p-3">
                                <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                    <Clock className="h-3.5 w-3.5" />
                                    <span>{t('examinations.invigilator.remaining_time')}</span>
                                </div>
                                <div className="mt-1 text-lg font-bold">{remainingLabel}</div>
                            </div>
                        </CardContent>
                    </Card>

                    {/* Roll Call Cards (Mobile-First Large Tap Targets) */}
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between py-3">
                            <CardTitle className="text-base">
                                {activeAssignment
                                    ? `${isAr ? activeAssignment.committee_ar || activeAssignment.committee_en : activeAssignment.committee_en} (${formatNumber(roster.length)})`
                                    : ''}
                            </CardTitle>
                            <Button size="sm" className="h-10 px-4" disabled={savingRollCall || roster.length === 0} onClick={saveRollCall}>
                                <Save className="me-1.5 h-4 w-4" />
                                {t('examinations.invigilator.save_roll_call')}
                            </Button>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {roster.length === 0 ? (
                                <p className="py-6 text-center text-sm text-muted-foreground">{t('examinations.invigilator.no_roster')}</p>
                            ) : (
                                roster.map((student) => {
                                    const currentStatus = statuses[student.student_id] ?? student.status;
                                    return (
                                        <div key={student.student_id} className="space-y-3 rounded-lg border p-3.5">
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <div className="text-base font-semibold">
                                                        {isAr ? student.student_name_ar || student.student_name_en : student.student_name_en}
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {student.student_number} · {t('examinations.invigilator.seat')}: {student.seat_number} ·{' '}
                                                        {t('examinations.invigilator.room')}: {student.classroom_name}
                                                    </div>
                                                </div>
                                                <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${statusBadgeClass(currentStatus)}`}>
                                                    {t(`examinations.participation.${currentStatus}`)}
                                                </span>
                                            </div>
                                            <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                                                {quickStatuses.map((st) => (
                                                    <Button
                                                        key={st}
                                                        type="button"
                                                        variant={currentStatus === st ? 'default' : 'outline'}
                                                        className="h-11 text-xs font-medium"
                                                        onClick={() =>
                                                            setStatuses((prev) => ({
                                                                ...prev,
                                                                [student.student_id]: st,
                                                            }))
                                                        }
                                                    >
                                                        {currentStatus === st && <CheckCircle2 className="me-1 h-3.5 w-3.5" />}
                                                        {t(`examinations.participation.${st}`)}
                                                    </Button>
                                                ))}
                                            </div>
                                        </div>
                                    );
                                })
                            )}
                        </CardContent>
                    </Card>

                    {/* Hall Incidents */}
                    {incidents.length > 0 && (
                        <Card>
                            <CardHeader className="py-3">
                                <CardTitle className="text-sm">{t('examinations.invigilator.hall_incidents')}</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2">
                                {incidents.map((inc) => (
                                    <div key={inc.id} className="flex items-start justify-between gap-2 rounded-md border p-3 text-xs">
                                        <div>
                                            <div className="font-medium">
                                                {INCIDENT_TYPES.includes(inc.incident_type as (typeof INCIDENT_TYPES)[number])
                                                    ? t(`examinations.incident_types.${inc.incident_type}`)
                                                    : inc.incident_type}
                                                {inc.student_name ? ` — ${inc.student_name}` : ''}
                                            </div>
                                            <p className="mt-0.5 text-muted-foreground">{inc.description}</p>
                                        </div>
                                        <Badge variant="outline">{t(`examinations.status.${inc.status}`)}</Badge>
                                    </div>
                                ))}
                            </CardContent>
                        </Card>
                    )}
                </>
            )}

            {/* Quick Incident Modal */}
            <FormDialog
                open={incidentOpen}
                onOpenChange={setIncidentOpen}
                title={t('examinations.invigilator.quick_incident')}
                processing={incidentForm.processing}
                onSubmit={submitQuickIncident}
            >
                <div className="space-y-4">
                    <FormField label={t('examinations.fields.student')}>
                        <select
                            className={SELECT_CLASS}
                            value={incidentForm.data.student_id}
                            onChange={(e) => incidentForm.setData('student_id', e.target.value)}
                        >
                            <option value="">{t('common.none')}</option>
                            {roster.map((s) => (
                                <option key={s.student_id} value={s.student_id}>
                                    {s.seat_number} — {isAr ? s.student_name_ar || s.student_name_en : s.student_name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.incident_type')} required>
                        <select
                            className={SELECT_CLASS}
                            value={incidentForm.data.incident_type}
                            onChange={(e) => incidentForm.setData('incident_type', e.target.value)}
                        >
                            {INCIDENT_TYPES.map((it) => (
                                <option key={it} value={it}>
                                    {t(`examinations.incident_types.${it}`)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.description')} required error={incidentForm.errors.description}>
                        <textarea
                            className="min-h-24 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            value={incidentForm.data.description}
                            onChange={(e) => incidentForm.setData('description', e.target.value)}
                            required
                        />
                    </FormField>
                </div>
            </FormDialog>

            {/* Committee End Report Modal */}
            <FormDialog
                open={endReportOpen}
                onOpenChange={setEndReportOpen}
                title={t('examinations.invigilator.end_report')}
                submitLabel={t('examinations.invigilator.submit_end_report')}
                processing={endReportForm.processing}
                onSubmit={submitEndReport}
            >
                <FormField label={t('examinations.invigilator.end_report')} required error={endReportForm.errors.end_report_note}>
                    <textarea
                        className="min-h-32 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                        placeholder={t('examinations.invigilator.end_report_placeholder')}
                        value={endReportForm.data.end_report_note}
                        onChange={(e) => endReportForm.setData('end_report_note', e.target.value)}
                        required
                    />
                </FormField>
            </FormDialog>
        </div>
    );
}
