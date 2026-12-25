import { Head, useForm } from '@inertiajs/react';
import { AlertTriangle, Calendar, CheckCircle2, Plus, Printer, Scale, Search, ShieldAlert, UserX, X } from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useLocale } from '@/lib/i18n';

type StudentOpt = { id: number; student_number: string | null; first_name?: string | null; last_name?: string | null; father_full_name?: string | null };
type ActionTypeOpt = { id: number; name_en: string; name_ar: string };

type Props = {
    incidents: { data: any[]; links: Array<{ url: string | null; label: string; active: boolean }> };
    disciplinaryActions: { data: any[]; links: Array<{ url: string | null; label: string; active: boolean }> };
    summons: { data: any[]; links: Array<{ url: string | null; label: string; active: boolean }> };
    stats: {
        total_incidents: number;
        total_actions: number;
        attended_today: number;
        no_show_count: number;
        summons_led_to_action: number;
    };
    students: StudentOpt[];
    actionTypes: ActionTypeOpt[];
    incidentOptions: Array<{ id: number; incident_number: string; incident_type_text: string | null; incident_date: string }>;
    filters: { search: string; tab: string; status: string };
};

export default function BehaviorAndSummonsHub({
    incidents,
    disciplinaryActions,
    summons,
    stats,
    students,
    actionTypes,
    incidentOptions,
    filters,
}: Props) {
    const { locale, localized, formatDate, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    const [tab, setTab] = useState<'incidents' | 'discipline' | 'summons'>((filters.tab as any) || 'incidents');
    const [search, setSearch] = useState(filters.search);
    const [showIncidentForm, setShowIncidentForm] = useState(false);
    const [showActionForm, setShowActionForm] = useState(false);
    const [incidentStudentQuery, setIncidentStudentQuery] = useState('');
    const [actionStudentQuery, setActionStudentQuery] = useState('');

    useInstantSearch('/student-affairs/behavior-hub', { search, tab });

    const incidentForm = useForm({
        incident_type_text: '',
        incident_date: new Date().toISOString().slice(0, 10),
        location: '',
        severity: 'medium',
        description: '',
        student_ids: [] as number[],
    });

    const actionForm = useForm({
        behavioral_incident_id: String(incidentOptions[0]?.id ?? ''),
        student_id: '',
        action_type_id: String(actionTypes[0]?.id ?? ''),
        action_date: new Date().toISOString().slice(0, 10),
        description: '',
        reason: '',
    });

    useBreadcrumbs([
        { title: isAr ? 'شؤون الطلاب' : 'Student Affairs', href: '/student-affairs/dashboard' },
        { title: isAr ? 'الوقائع السلوكية واستدعاء أولياء الأمور' : 'Behavioral Incidents & Parent Summonses', href: '/student-affairs/behavior-hub' },
    ]);

    const sName = (s?: StudentOpt | null) =>
        s ? `${s.first_name ?? ''} ${s.father_full_name ?? s.last_name ?? ''}`.trim() || s.student_number || '—' : '—';

    const matchesStudent = (st: StudentOpt, query: string) => {
        const q = query.trim().toLowerCase();
        if (!q) return false;
        const full = sName(st).toLowerCase();
        const num = (st.student_number ?? '').toLowerCase();
        return full.includes(q) || num.includes(q);
    };

    const incidentStudentMatches = useMemo(() => {
        const q = incidentStudentQuery.trim();
        if (!q) return [];
        return students
            .filter((st) => !incidentForm.data.student_ids.includes(st.id) && matchesStudent(st, q))
            .slice(0, 8);
    }, [students, incidentStudentQuery, incidentForm.data.student_ids]);

    const selectedIncidentStudents = useMemo(
        () => students.filter((st) => incidentForm.data.student_ids.includes(st.id)),
        [students, incidentForm.data.student_ids],
    );

    const actionStudentMatches = useMemo(() => {
        const q = actionStudentQuery.trim();
        if (!q) return [];
        return students.filter((st) => matchesStudent(st, q)).slice(0, 8);
    }, [students, actionStudentQuery]);

    const selectedActionStudent = useMemo(
        () => students.find((st) => String(st.id) === actionForm.data.student_id) ?? null,
        [students, actionForm.data.student_id],
    );

    const addIncidentStudent = (id: number) => {
        if (!incidentForm.data.student_ids.includes(id)) {
            incidentForm.setData('student_ids', [...incidentForm.data.student_ids, id]);
        }
        setIncidentStudentQuery('');
    };

    const removeIncidentStudent = (id: number) => {
        incidentForm.setData(
            'student_ids',
            incidentForm.data.student_ids.filter((x) => x !== id),
        );
    };

    const submitIncident = (e: FormEvent) => {
        e.preventDefault();
        incidentForm.post('/student-affairs/behavior-hub/incidents', {
            onSuccess: () => {
                incidentForm.reset();
                setIncidentStudentQuery('');
                setShowIncidentForm(false);
            },
        });
    };

    const submitAction = (e: FormEvent) => {
        e.preventDefault();
        actionForm.post('/student-affairs/behavior-hub/actions', {
            onSuccess: () => {
                actionForm.reset('student_id', 'description', 'reason');
                setActionStudentQuery('');
                setShowActionForm(false);
            },
        });
    };

    return (
        <>
            <Head title={isAr ? 'الوقائع السلوكية واستدعاء أولياء الأمور' : 'Behavioral Incidents & Parent Summonses'} />
            <PageHeader
                title={isAr ? 'الوقائع السلوكية والإجراءات التأديبية واستدعاء أولياء الأمور' : 'Behavioral Incidents & Parent Summonses'}
                description={isAr ? 'إدارة الوقائع السلوكية وربط الإجراءات التأديبية بها ومتابعة حضور أولياء الأمور.' : 'Record behavioral incidents, link disciplinary actions to incidents, and track parent summons attendance & outcomes.'}
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button size="sm" onClick={() => setShowIncidentForm(true)}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {isAr ? 'تسجيل واقعة سلوكية' : 'Record Incident'}
                        </Button>
                        <Button size="sm" variant="outline" onClick={() => setShowActionForm(true)}>
                            <Scale className="me-1.5 h-4 w-4" />
                            {isAr ? 'إضافة إجراء تأديبي' : 'Record Disciplinary Action'}
                        </Button>
                    </div>
                }
            />

            {/* Mini-Dashboard */}
            <div className="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <StatCard label={isAr ? 'الوقائع السلوكية' : 'Behavioral Incidents'} value={formatNumber(stats.total_incidents)} icon={ShieldAlert} />
                <StatCard label={isAr ? 'الإجراءات التأديبية' : 'Disciplinary Actions'} value={formatNumber(stats.total_actions)} icon={Scale} />
                <StatCard label={isAr ? 'أولياء الأمور الحاضرون اليوم' : 'Parents Attended Today'} value={formatNumber(stats.attended_today)} icon={CheckCircle2} />
                <StatCard label={isAr ? 'تغيبوا عن الاستدعاء' : 'Summoned — No Show'} value={formatNumber(stats.no_show_count)} icon={UserX} />
                <StatCard label={isAr ? 'استدعاءات أدت لإجراء تأديبي' : 'Led to Disciplinary Action'} value={formatNumber(stats.summons_led_to_action)} icon={AlertTriangle} />
            </div>

            {/* Section Buttons + Instant Search */}
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div className="flex flex-wrap gap-2">
                    <Button size="sm" variant={tab === 'incidents' ? 'default' : 'outline'} onClick={() => setTab('incidents')}>
                        <ShieldAlert className="me-1.5 h-4 w-4" />
                        {isAr ? 'الوقائع السلوكية' : 'Behavioral Incidents'}
                    </Button>
                    <Button size="sm" variant={tab === 'discipline' ? 'default' : 'outline'} onClick={() => setTab('discipline')}>
                        <Scale className="me-1.5 h-4 w-4" />
                        {isAr ? 'الإجراءات التأديبية' : 'Disciplinary Actions'}
                    </Button>
                    <Button size="sm" variant={tab === 'summons' ? 'default' : 'outline'} onClick={() => setTab('summons')}>
                        <Calendar className="me-1.5 h-4 w-4" />
                        {isAr ? 'استدعاء أولياء الأمور' : 'Parent Summonses'}
                    </Button>
                </div>
                <Input
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    placeholder={isAr ? 'بحث فوري بالرقم الطلابي أو رقم الواقعة...' : 'Instant search by Student ID or Incident #...'}
                    className="max-w-xs"
                />
            </div>

            <FormDialog
                open={showIncidentForm}
                onOpenChange={setShowIncidentForm}
                title={isAr ? 'تسجيل واقعة سلوكية جديدة' : 'Record New Behavioral Incident'}
                submitLabel={isAr ? 'حفظ الواقعة' : 'Save Incident'}
                size="lg"
                processing={incidentForm.processing}
                isDirty={incidentForm.isDirty}
                onSubmit={submitIncident}
                onReset={() => incidentForm.reset()}
            >
                <div className="grid gap-3 md:grid-cols-3">
                    <FormField
                        label={isAr ? 'نوع / عنوان الواقعة' : 'Incident Type'}
                        error={incidentForm.errors.incident_type_text}
                        required
                    >
                        <Input
                            placeholder={isAr ? 'نوع / عنوان الواقعة (حقل نصي حر)' : 'Incident Type (free text)'}
                            value={incidentForm.data.incident_type_text}
                            onChange={(e) => incidentForm.setData('incident_type_text', e.target.value)}
                            required
                        />
                    </FormField>
                    <FormField
                        label={isAr ? 'تاريخ الواقعة' : 'Incident Date'}
                        error={incidentForm.errors.incident_date}
                        required
                    >
                        <Input
                            type="date"
                            value={incidentForm.data.incident_date}
                            onChange={(e) => incidentForm.setData('incident_date', e.target.value)}
                            required
                        />
                    </FormField>
                    <FormField label={isAr ? 'المكان' : 'Location'} error={incidentForm.errors.location}>
                        <Input
                            placeholder={isAr ? 'المكان' : 'Location'}
                            value={incidentForm.data.location}
                            onChange={(e) => incidentForm.setData('location', e.target.value)}
                        />
                    </FormField>
                </div>
                <FormField
                    label={isAr ? 'تفاصيل الواقعة' : 'Incident Description'}
                    error={incidentForm.errors.description}
                    required
                >
                    <textarea
                        rows={3}
                        placeholder={isAr ? 'تفاصيل الواقعة...' : 'Incident description & details...'}
                        value={incidentForm.data.description}
                        onChange={(e) => incidentForm.setData('description', e.target.value)}
                        className="w-full rounded-md border bg-background p-2.5 text-sm"
                        required
                    />
                </FormField>
                <FormField
                    label={isAr ? 'الطلاب المشاركون في الواقعة (ابحث لإضافة طالب أو أكثر)' : 'Involved Student(s) (search to add)'}
                    error={incidentForm.errors.student_ids}
                    required
                >
                    <div className="space-y-2">
                        {selectedIncidentStudents.length > 0 && (
                            <div className="flex flex-wrap gap-1.5">
                                {selectedIncidentStudents.map((st) => (
                                    <Badge key={st.id} variant="secondary" className="gap-1.5 py-1 ps-2.5 pe-1.5 text-xs">
                                        <span>
                                            {sName(st)} ({st.student_number})
                                        </span>
                                        <button
                                            type="button"
                                            onClick={() => removeIncidentStudent(st.id)}
                                            className="rounded-full p-0.5 hover:bg-muted-foreground/20"
                                            aria-label={isAr ? 'إزالة' : 'Remove'}
                                        >
                                            <X className="size-3" />
                                        </button>
                                    </Badge>
                                ))}
                            </div>
                        )}
                        <div className="relative">
                            <Search className="pointer-events-none absolute start-2.5 top-2.5 size-4 text-muted-foreground" />
                            <Input
                                value={incidentStudentQuery}
                                onChange={(e) => setIncidentStudentQuery(e.target.value)}
                                placeholder={isAr ? 'ابحث باسم الطالب أو الرقم الطلابي...' : 'Search student by name or student ID...'}
                                className="ps-8"
                            />
                        </div>
                        {incidentStudentQuery.trim() !== '' && (
                            <div className="max-h-44 divide-y overflow-y-auto rounded-md border bg-background text-sm">
                                {incidentStudentMatches.length === 0 ? (
                                    <div className="px-3 py-2.5 text-xs text-muted-foreground">
                                        {isAr ? 'لا توجد نتائج مطابقة.' : 'No matching students found.'}
                                    </div>
                                ) : (
                                    incidentStudentMatches.map((st) => (
                                        <button
                                            key={st.id}
                                            type="button"
                                            onClick={() => addIncidentStudent(st.id)}
                                            className="flex w-full items-center justify-between px-3 py-2 text-start text-xs transition hover:bg-muted/60"
                                        >
                                            <span className="font-medium">{sName(st)}</span>
                                            <span className="font-mono text-muted-foreground">{st.student_number}</span>
                                        </button>
                                    ))
                                )}
                            </div>
                        )}
                    </div>
                </FormField>
            </FormDialog>

            <FormDialog
                open={showActionForm}
                onOpenChange={setShowActionForm}
                title={isAr ? 'تسجيل إجراء تأديبي (مرتبط بواقعة سلوكية)' : 'Record Disciplinary Action (Linked to Incident)'}
                submitLabel={isAr ? 'حفظ الإجراء التأديبي' : 'Save Disciplinary Action'}
                size="lg"
                processing={actionForm.processing}
                isDirty={actionForm.isDirty}
                onSubmit={submitAction}
                onReset={() => actionForm.reset('description', 'reason')}
            >
                <div className="grid gap-3 md:grid-cols-2">
                    <FormField
                        label={isAr ? 'الواقعة السلوكية' : 'Behavioral Incident'}
                        error={actionForm.errors.behavioral_incident_id}
                        required
                    >
                        <select
                            value={actionForm.data.behavioral_incident_id}
                            onChange={(e) => actionForm.setData('behavioral_incident_id', e.target.value)}
                            className="h-9 w-full rounded-md border bg-background px-2 text-sm"
                            required
                        >
                            {incidentOptions.map((inc) => (
                                <option key={inc.id} value={inc.id}>
                                    {inc.incident_number} — {inc.incident_type_text ?? inc.incident_date}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={isAr ? 'الطالب' : 'Student'} error={actionForm.errors.student_id} required>
                        {selectedActionStudent ? (
                            <div className="flex h-9 items-center justify-between rounded-md border bg-muted/40 px-2.5 text-sm">
                                <span className="truncate font-medium">
                                    {sName(selectedActionStudent)} ({selectedActionStudent.student_number})
                                </span>
                                <button
                                    type="button"
                                    onClick={() => {
                                        actionForm.setData('student_id', '');
                                        setActionStudentQuery('');
                                    }}
                                    className="ms-2 rounded-full p-0.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                                    aria-label={isAr ? 'تغيير الطالب' : 'Clear student'}
                                >
                                    <X className="size-3.5" />
                                </button>
                            </div>
                        ) : (
                            <div className="relative">
                                <Search className="pointer-events-none absolute start-2.5 top-2.5 size-4 text-muted-foreground" />
                                <Input
                                    value={actionStudentQuery}
                                    onChange={(e) => setActionStudentQuery(e.target.value)}
                                    placeholder={isAr ? 'ابحث باسم الطالب أو الرقم الطلابي...' : 'Search student by name or ID...'}
                                    className="ps-8"
                                />
                                {actionStudentQuery.trim() !== '' && (
                                    <div className="absolute z-20 mt-1 max-h-44 w-full divide-y overflow-y-auto rounded-md border bg-popover shadow-md">
                                        {actionStudentMatches.length === 0 ? (
                                            <div className="px-3 py-2 text-xs text-muted-foreground">
                                                {isAr ? 'لا توجد نتائج مطابقة.' : 'No matching students found.'}
                                            </div>
                                        ) : (
                                            actionStudentMatches.map((st) => (
                                                <button
                                                    key={st.id}
                                                    type="button"
                                                    onClick={() => {
                                                        actionForm.setData('student_id', String(st.id));
                                                        setActionStudentQuery('');
                                                    }}
                                                    className="flex w-full items-center justify-between px-3 py-2 text-start text-xs transition hover:bg-muted/60"
                                                >
                                                    <span className="font-medium">{sName(st)}</span>
                                                    <span className="font-mono text-muted-foreground">{st.student_number}</span>
                                                </button>
                                            ))
                                        )}
                                    </div>
                                )}
                            </div>
                        )}
                    </FormField>
                    <FormField label={isAr ? 'نوع الإجراء التأديبي' : 'Action Type'} error={actionForm.errors.action_type_id} required>
                        <select
                            value={actionForm.data.action_type_id}
                            onChange={(e) => actionForm.setData('action_type_id', e.target.value)}
                            className="h-9 w-full rounded-md border bg-background px-2 text-sm"
                            required
                        >
                            {actionTypes.map((at) => (
                                <option key={at.id} value={at.id}>
                                    {localized(at)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={isAr ? 'تاريخ الإجراء' : 'Action Date'} error={actionForm.errors.action_date} required>
                        <Input
                            type="date"
                            value={actionForm.data.action_date}
                            onChange={(e) => actionForm.setData('action_date', e.target.value)}
                            required
                        />
                    </FormField>
                    <FormField label={isAr ? 'السبب' : 'Reason'} error={actionForm.errors.reason} required>
                        <Input
                            placeholder={isAr ? 'السبب' : 'Reason'}
                            value={actionForm.data.reason}
                            onChange={(e) => actionForm.setData('reason', e.target.value)}
                            required
                        />
                    </FormField>
                    <FormField label={isAr ? 'تفاصيل الإجراء' : 'Action Details'} error={actionForm.errors.description} required>
                        <Input
                            placeholder={isAr ? 'تفاصيل الإجراء (مثال: فصل 3 أيام)' : 'Action details (e.g. 3-day suspension)'}
                            value={actionForm.data.description}
                            onChange={(e) => actionForm.setData('description', e.target.value)}
                            required
                        />
                    </FormField>
                </div>
            </FormDialog>

            {/* TAB 1: Incidents */}
            {tab === 'incidents' && (
                <div className="space-y-2">
                    {incidents.data.map((inc) => (
                        <Card key={inc.id}>
                            <CardContent className="flex flex-wrap items-start justify-between gap-3 p-4 text-sm">
                                <div className="space-y-1">
                                    <div className="flex flex-wrap items-center gap-2 font-semibold">
                                        <LtrText className="font-mono text-xs">{inc.incident_number}</LtrText>
                                        <span>{inc.incident_type_text || localized(inc.category) || '—'}</span>
                                        <StatusBadge status={inc.status} />
                                        <span className="text-xs text-muted-foreground">{formatDate(inc.incident_date)}</span>
                                    </div>
                                    <p className="text-muted-foreground">{inc.description}</p>
                                    <div className="flex flex-wrap gap-1.5 pt-1">
                                        {(inc.students ?? []).map((st: StudentOpt) => (
                                            <Badge key={st.id} variant="secondary">{sName(st)} ({st.student_number})</Badge>
                                        ))}
                                        {(inc.disciplinary_actions ?? []).length > 0 && (
                                            <Badge variant="destructive">{inc.disciplinary_actions.length} {isAr ? 'إجراء تأديبي' : 'Disciplinary Action(s)'}</Badge>
                                        )}
                                    </div>
                                </div>
                                <Button asChild size="sm" variant="outline">
                                    <a href={`/student-affairs/behavior-hub/incidents/${inc.id}/pdf`} target="_blank" rel="noreferrer">
                                        <Printer className="me-1.5 h-4 w-4" />
                                        PDF
                                    </a>
                                </Button>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            )}

            {/* TAB 2: Disciplinary Actions */}
            {tab === 'discipline' && (
                <div className="space-y-2">
                    {disciplinaryActions.data.map((act) => (
                        <Card key={act.id}>
                            <CardContent className="space-y-1 p-4 text-sm">
                                <div className="flex flex-wrap items-center gap-2 font-semibold">
                                    <span>{sName(act.student)}</span>
                                    <Badge variant="destructive">{localized(act.action_type)}</Badge>
                                    <StatusBadge status={act.status} />
                                    {act.incident && (
                                        <Badge variant="outline">
                                            {isAr ? 'الواقعة:' : 'Incident:'} {act.incident.incident_number}
                                        </Badge>
                                    )}
                                </div>
                                <p className="text-muted-foreground">{act.description}</p>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            )}

            {/* TAB 3: Parent Summonses */}
            {tab === 'summons' && (
                <div className="space-y-2">
                    {summons.data.map((sum) => (
                        <Card key={sum.id}>
                            <CardContent className="space-y-1.5 p-4 text-sm">
                                <div className="flex flex-wrap items-center gap-2 font-semibold">
                                    <LtrText className="font-mono text-xs">{sum.summons_number}</LtrText>
                                    <span>{sName(sum.student)}</span>
                                    <StatusBadge status={sum.summons_status} />
                                    <span className="text-xs text-muted-foreground">{formatDate(sum.scheduled_date)}</span>
                                </div>
                                <div className="text-muted-foreground">{sum.summons_reason}</div>
                                <div className="flex flex-wrap gap-2 text-xs">
                                    {sum.incident && <Badge variant="outline">{isAr ? 'مرتبط بواقعة:' : 'Incident:'} {sum.incident.incident_number}</Badge>}
                                    {sum.incident?.disciplinary_actions?.length > 0 && (
                                        <Badge variant="destructive">
                                            {isAr ? 'نتج عنه إجراء تأديبي:' : 'Resulted in:'}{' '}
                                            {localized(sum.incident.disciplinary_actions[0].action_type)}
                                        </Badge>
                                    )}
                                    {sum.meetings?.[0]?.discussion_summary && (
                                        <span className="text-muted-foreground">
                                            {isAr ? 'نتيجة الاجتماع:' : 'Meeting Outcome:'} {sum.meetings[0].discussion_summary}
                                        </span>
                                    )}
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            )}
        </>
    );
}
