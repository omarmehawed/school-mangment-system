import { Head, router, useForm } from '@inertiajs/react';
import { AlertTriangle, Calendar, CheckCircle2, Plus, Printer, Scale, ShieldAlert, UserX } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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
        student_id: String(students[0]?.id ?? ''),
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

    const toggleStudent = (id: number) => {
        const cur = incidentForm.data.student_ids;
        incidentForm.setData('student_ids', cur.includes(id) ? cur.filter((x) => x !== id) : [...cur, id]);
    };

    const submitIncident = (e: FormEvent) => {
        e.preventDefault();
        incidentForm.post('/student-affairs/behavior-hub/incidents', {
            onSuccess: () => {
                incidentForm.reset();
                setShowIncidentForm(false);
            },
        });
    };

    const submitAction = (e: FormEvent) => {
        e.preventDefault();
        actionForm.post('/student-affairs/behavior-hub/actions', {
            onSuccess: () => {
                actionForm.reset('description', 'reason');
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
                        <Button size="sm" onClick={() => { setTab('incidents'); setShowIncidentForm((v) => !v); }}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {isAr ? 'تسجيل واقعة سلوكية' : 'Record Incident'}
                        </Button>
                        <Button size="sm" variant="outline" onClick={() => { setTab('discipline'); setShowActionForm((v) => !v); }}>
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

            {showIncidentForm && (
                <Card className="mb-5 border-primary/40">
                    <CardHeader><CardTitle>{isAr ? 'تسجيل واقعة سلوكية جديدة' : 'Record New Behavioral Incident'}</CardTitle></CardHeader>
                    <CardContent>
                        <form onSubmit={submitIncident} className="space-y-4">
                            <div className="grid gap-3 md:grid-cols-3">
                                <Input
                                    placeholder={isAr ? 'نوع / عنوان الواقعة (حقل نصي حر)' : 'Incident Type (free text)'}
                                    value={incidentForm.data.incident_type_text}
                                    onChange={(e) => incidentForm.setData('incident_type_text', e.target.value)}
                                    required
                                />
                                <Input type="date" value={incidentForm.data.incident_date} onChange={(e) => incidentForm.setData('incident_date', e.target.value)} required />
                                <Input placeholder={isAr ? 'المكان' : 'Location'} value={incidentForm.data.location} onChange={(e) => incidentForm.setData('location', e.target.value)} />
                            </div>
                            <textarea
                                rows={3}
                                placeholder={isAr ? 'تفاصيل الواقعة...' : 'Incident description & details...'}
                                value={incidentForm.data.description}
                                onChange={(e) => incidentForm.setData('description', e.target.value)}
                                className="w-full rounded-md border bg-background p-2.5 text-sm"
                                required
                            />
                            <div>
                                <div className="mb-1.5 text-xs font-semibold">{isAr ? 'الطلاب المشاركون في الواقعة (يمكن اختيار أكثر من طالب):' : 'Select Involved Student(s):'}</div>
                                <div className="grid max-h-40 gap-1.5 overflow-y-auto rounded-md border p-2 text-xs md:grid-cols-3">
                                    {students.map((st) => (
                                        <label key={st.id} className="flex items-center gap-1.5">
                                            <input type="checkbox" checked={incidentForm.data.student_ids.includes(st.id)} onChange={() => toggleStudent(st.id)} />
                                            <span>{sName(st)} ({st.student_number})</span>
                                        </label>
                                    ))}
                                </div>
                            </div>
                            <Button type="submit" size="sm" disabled={incidentForm.processing || incidentForm.data.student_ids.length === 0}>
                                {isAr ? 'حفظ الواقعة' : 'Save Incident'}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            )}

            {showActionForm && (
                <Card className="mb-5 border-primary/40">
                    <CardHeader><CardTitle>{isAr ? 'تسجيل إجراء تأديبي (مرتبط بواقعة سلوكية)' : 'Record Disciplinary Action (Linked to Incident)'}</CardTitle></CardHeader>
                    <CardContent>
                        <form onSubmit={submitAction} className="grid gap-3 md:grid-cols-2">
                            <select value={actionForm.data.behavioral_incident_id} onChange={(e) => actionForm.setData('behavioral_incident_id', e.target.value)} className="h-9 rounded-md border bg-background px-2 text-sm" required>
                                {incidentOptions.map((inc) => (
                                    <option key={inc.id} value={inc.id}>{inc.incident_number} — {inc.incident_type_text ?? inc.incident_date}</option>
                                ))}
                            </select>
                            <select value={actionForm.data.student_id} onChange={(e) => actionForm.setData('student_id', e.target.value)} className="h-9 rounded-md border bg-background px-2 text-sm" required>
                                {students.map((st) => <option key={st.id} value={st.id}>{sName(st)} ({st.student_number})</option>)}
                            </select>
                            <select value={actionForm.data.action_type_id} onChange={(e) => actionForm.setData('action_type_id', e.target.value)} className="h-9 rounded-md border bg-background px-2 text-sm" required>
                                {actionTypes.map((at) => <option key={at.id} value={at.id}>{localized(at)}</option>)}
                            </select>
                            <Input type="date" value={actionForm.data.action_date} onChange={(e) => actionForm.setData('action_date', e.target.value)} required />
                            <Input placeholder={isAr ? 'السبب' : 'Reason'} value={actionForm.data.reason} onChange={(e) => actionForm.setData('reason', e.target.value)} required />
                            <Input placeholder={isAr ? 'تفاصيل الإجراء (مثال: فصل 3 أيام)' : 'Action details (e.g. 3-day suspension)'} value={actionForm.data.description} onChange={(e) => actionForm.setData('description', e.target.value)} required />
                            <div className="md:col-span-2">
                                <Button type="submit" size="sm" disabled={actionForm.processing}>{isAr ? 'حفظ الإجراء التأديبي' : 'Save Disciplinary Action'}</Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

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
