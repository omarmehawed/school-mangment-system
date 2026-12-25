import { Head, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    Award,
    Bell,
    BookOpen,
    Calendar,
    CalendarCheck,
    Download,
    FilePlus2,
    FileText,
    History,
    LayoutGrid,
    MessageSquare,
    MoreHorizontal,
    Send,
    Users,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type ChildSummary = {
    id: number;
    student_number: string | null;
    full_name_en: string;
    full_name_ar: string;
    relationship_type: string | null;
    grade_level_en: string | null;
    grade_level_ar: string | null;
    class_name_en: string | null;
    class_name_ar: string | null;
    attendance_rate: number;
    pending_homework_count: number;
    upcoming_exams_count: number;
    latest_result_percentage: number | null;
    open_summons_count: number;
    finance_enabled: boolean;
};

type SelectedChildData = {
    student: {
        id: number;
        student_number: string | null;
        full_name_en: string;
        full_name_ar: string;
        grade_level_en: string | null;
        grade_level_ar: string | null;
        class_name_en: string | null;
        class_name_ar: string | null;
    };
    learning: {
        lessons: Array<{
            id: number;
            title: string;
            subject_name_en: string;
            subject_name_ar: string;
            published_at: string | null;
        }>;
        homework: Array<{
            id: number;
            title: string;
            subject_name_en: string;
            subject_name_ar: string;
            due_at: string | null;
            max_score: number | null;
            submission_status: string;
            earned_score: number | null;
        }>;
    };
    attendance: {
        month: string;
        calendar_days: Array<{
            date: string;
            status: 'present' | 'absent' | 'late' | 'excused' | null;
            record_id: number | null;
            remarks: string | null;
        }>;
        summary: {
            present: number;
            absent: number;
            late: number;
            excused: number;
            total: number;
            rate: number;
        };
        records: Array<{
            id: number;
            date: string;
            status: string;
            remarks: string | null;
        }>;
    };
    results: {
        term_results: Array<{
            id: number;
            academic_year_en: string;
            academic_year_ar: string;
            term_name_en: string;
            term_name_ar: string;
            percentage: number;
            grade_label: string | null;
            passed: boolean;
        }>;
        annual_results: Array<{
            id: number;
            academic_year_en: string;
            academic_year_ar: string;
            percentage: number;
            grade_label: string | null;
            passed: boolean;
            academic_decision: string | null;
        }>;
        subject_results: Array<{
            id: number;
            subject_name_en: string;
            subject_name_ar: string;
            term_name_en: string | null;
            term_name_ar: string | null;
            final_score: number;
            max_score: number;
            percentage: number;
            grade_label: string | null;
            passed: boolean;
        }>;
        documents: Array<{
            id: number;
            document_number: string;
            title_en: string;
            title_ar: string;
            academic_year_en: string;
            academic_year_ar: string;
            download_url: string;
        }>;
    };
    academic_history: {
        years: Array<{
            academic_year_id: number;
            academic_year_en: string;
            academic_year_ar: string;
            grade_level_en: string;
            grade_level_ar: string;
            class_name_en: string | null;
            class_name_ar: string | null;
            enrollment_status: string;
            annual_result: {
                percentage: number;
                grade_label: string | null;
            } | null;
        }>;
    };
    summons: Array<{
        id: number;
        summons_number: string;
        reason: string;
        priority: string;
        scheduled_date: string;
        scheduled_time: string | null;
        location: string | null;
        status: string;
    }>;
    finance_enabled: boolean;
};

type UnifiedRequestItem = {
    type: 'student_request' | 'excuse' | 'early_departure' | 'grade_appeal';
    id: number;
    reference: string;
    student_id: number;
    student_name_en: string;
    student_name_ar: string;
    title_en: string;
    title_ar: string;
    description: string;
    status: string;
    priority: string;
    resolution: string | null;
    created_at: string | null;
    replies: Array<{
        id: number;
        user_id: number;
        user_name: string;
        body: string;
        created_at: string | null;
    }>;
};

type RequestTypeOption = {
    id: number;
    name_en: string;
    name_ar: string;
};

type NotificationPreferences = {
    digest_enabled: boolean;
    attendance_alerts: boolean;
    homework_alerts: boolean;
    exam_alerts: boolean;
    result_alerts: boolean;
};

type NotificationItem = {
    id: string;
    type: string;
    data: Record<string, unknown>;
    read_at: string | null;
    created_at: string | null;
};

type ParentTab = 'overview' | 'learning' | 'attendance' | 'results' | 'requests' | 'more';

type Props = {
    tab: ParentTab;
    month: string;
    guardian: {
        id: number;
        full_name_en: string;
        full_name_ar: string;
        email: string | null;
        primary_phone: string | null;
    };
    children: ChildSummary[];
    selected_child_id: number | null;
    selected_child: SelectedChildData | null;
    requests: UnifiedRequestItem[];
    request_types: RequestTypeOption[];
    preferences: NotificationPreferences;
    notifications: NotificationItem[];
};

function dayStatusClass(status: 'present' | 'absent' | 'late' | 'excused' | null): string {
    switch (status) {
        case 'present':
            return 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300';
        case 'absent':
            return 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300';
        case 'late':
            return 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300';
        case 'excused':
            return 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300';
        default:
            return 'border-border bg-muted/20 text-muted-foreground';
    }
}

export default function ParentPortalIndex({
    tab,
    month,
    guardian,
    children,
    selected_child_id,
    selected_child,
    requests,
    request_types,
    preferences,
    notifications,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const [activeTab, setActiveTab] = useState<ParentTab>(tab);
    const [requestDialogOpen, setRequestDialogOpen] = useState(false);
    const [replyBodies, setReplyBodies] = useState<Record<number, string>>({});

    useBreadcrumbs([{ title: t('portals.parent.title'), href: '/portal/parent' }]);

    const excusableRecords = (selected_child?.attendance.records ?? []).filter(
        (r) => r.status === 'absent' || r.status === 'late',
    );
    const subjectResults = selected_child?.results.subject_results ?? [];

    const requestForm = useForm({
        type: 'student_request' as 'student_request' | 'excuse' | 'early_departure' | 'grade_appeal',
        student_id: String(selected_child_id ?? children[0]?.id ?? ''),
        request_type_id: String(request_types[0]?.id ?? ''),
        priority: 'normal',
        description: '',
        attendance_record_id: String(excusableRecords[0]?.id ?? ''),
        reason: '',
        request_date: new Date().toISOString().slice(0, 10),
        expected_exit_time: '12:00',
        subject_result_id: String(subjectResults[0]?.id ?? ''),
    });

    const prefsForm = useForm<NotificationPreferences>({
        digest_enabled: preferences.digest_enabled,
        attendance_alerts: preferences.attendance_alerts,
        homework_alerts: preferences.homework_alerts,
        exam_alerts: preferences.exam_alerts,
        result_alerts: preferences.result_alerts,
    });

    const navigate = (params: { child_id?: number | null; tab?: ParentTab; month?: string }) => {
        router.get(
            '/portal/parent',
            {
                child_id: params.child_id ?? selected_child_id ?? undefined,
                tab: params.tab ?? activeTab,
                month: params.month ?? month,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const handleTabChange = (nextTab: ParentTab) => {
        setActiveTab(nextTab);
        navigate({ tab: nextTab });
    };

    const handleChildSwitch = (childId: number) => {
        requestForm.setData('student_id', String(childId));
        navigate({ child_id: childId });
    };

    const handleSubmitRequest = (e: FormEvent) => {
        e.preventDefault();
        requestForm.post('/portal/parent/requests', {
            preserveScroll: true,
            onSuccess: () => {
                requestForm.reset('description', 'reason');
                setRequestDialogOpen(false);
            },
        });
    };

    const handleSendReply = (e: FormEvent, requestId: number) => {
        e.preventDefault();
        const body = (replyBodies[requestId] ?? '').trim();
        if (!body) {
            return;
        }
        router.post(
            `/portal/parent/requests/${requestId}/reply`,
            { body },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setReplyBodies((prev) => ({ ...prev, [requestId]: '' }));
                },
            },
        );
    };

    const handleSavePreferences = (e: FormEvent) => {
        e.preventDefault();
        prefsForm.post('/portal/parent/preferences', { preserveScroll: true });
    };

    const guardianName = isAr ? guardian.full_name_ar : guardian.full_name_en;

    const tabs: Array<{ id: ParentTab; label: string; icon: typeof LayoutGrid }> = [
        { id: 'overview', label: t('portals.tabs.overview'), icon: LayoutGrid },
        { id: 'learning', label: t('portals.tabs.learning'), icon: BookOpen },
        { id: 'attendance', label: t('portals.tabs.attendance'), icon: CalendarCheck },
        { id: 'results', label: t('portals.tabs.results'), icon: Award },
        { id: 'requests', label: t('portals.tabs.requests'), icon: MessageSquare },
        { id: 'more', label: t('portals.tabs.more'), icon: MoreHorizontal },
    ];

    return (
        <div className="space-y-6 pb-8">
            <Head title={t('portals.parent.title')} />
            <PageHeader
                title={guardianName || t('portals.parent.title')}
                description={t('portals.parent.subtitle')}
                actions={
                    children.length > 0 ? (
                        <Button size="sm" onClick={() => setRequestDialogOpen(true)}>
                            <FilePlus2 className="me-1.5 size-4" />
                            {t('portals.requests.new')}
                        </Button>
                    ) : undefined
                }
            />

            {/* Header Child Switcher Pills */}
            {children.length > 0 && (
                <div className="flex flex-wrap items-center gap-2">
                    <Users className="size-4 text-muted-foreground" />
                    {children.map((child) => (
                        <Button
                            key={child.id}
                            size="sm"
                            variant={selected_child_id === child.id ? 'default' : 'outline'}
                            onClick={() => handleChildSwitch(child.id)}
                        >
                            {isAr ? child.full_name_ar : child.full_name_en}
                        </Button>
                    ))}
                </div>
            )}

            {/* Tabs */}
            <div className="flex flex-wrap gap-2 border-b pb-3">
                {tabs.map((item) => {
                    const Icon = item.icon;
                    return (
                        <Button
                            key={item.id}
                            variant={activeTab === item.id ? 'default' : 'ghost'}
                            size="sm"
                            onClick={() => handleTabChange(item.id)}
                            className="gap-2"
                        >
                            <Icon className="size-4" />
                            {item.label}
                        </Button>
                    );
                })}
            </div>

            {/* OVERVIEW TAB — "All Children" Overview Cards */}
            {activeTab === 'overview' && (
                <div className="space-y-4">
                    <h2 className="text-lg font-semibold">{t('portals.parent.all_children')}</h2>
                    {children.length === 0 ? (
                        <Card>
                            <CardContent className="py-8 text-center text-sm text-muted-foreground">
                                {t('portals.parent.no_children')}
                            </CardContent>
                        </Card>
                    ) : (
                        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            {children.map((child) => (
                                <Card
                                    key={child.id}
                                    className={cn(
                                        'cursor-pointer transition-colors',
                                        selected_child_id === child.id && 'border-primary ring-1 ring-primary/30',
                                    )}
                                    onClick={() => handleChildSwitch(child.id)}
                                >
                                    <CardHeader className="pb-2">
                                        <div className="flex items-start justify-between gap-2">
                                            <div>
                                                <CardTitle className="text-base">
                                                    {isAr ? child.full_name_ar : child.full_name_en}
                                                </CardTitle>
                                                <p className="text-xs text-muted-foreground">
                                                    {[
                                                        isAr ? child.grade_level_ar : child.grade_level_en,
                                                        isAr ? child.class_name_ar : child.class_name_en,
                                                    ]
                                                        .filter(Boolean)
                                                        .join(' · ')}
                                                </p>
                                            </div>
                                            {child.finance_enabled && (
                                                <Badge variant="secondary">{t('portals.parent.finance_enabled')}</Badge>
                                            )}
                                        </div>
                                    </CardHeader>
                                    <CardContent className="grid grid-cols-2 gap-2 text-xs">
                                        <div className="rounded-md bg-muted/40 p-2">
                                            <p className="text-muted-foreground">{t('portals.attendance.rate')}</p>
                                            <p className="font-semibold">{child.attendance_rate}%</p>
                                        </div>
                                        <div className="rounded-md bg-muted/40 p-2">
                                            <p className="text-muted-foreground">{t('portals.parent.pending_homework')}</p>
                                            <p className="font-semibold">{child.pending_homework_count}</p>
                                        </div>
                                        <div className="rounded-md bg-muted/40 p-2">
                                            <p className="text-muted-foreground">{t('portals.parent.latest_result')}</p>
                                            <p className="font-semibold">
                                                {child.latest_result_percentage !== null ? `${child.latest_result_percentage}%` : '-'}
                                            </p>
                                        </div>
                                        <div className="rounded-md bg-muted/40 p-2">
                                            <p className="text-muted-foreground">{t('portals.parent.open_summons')}</p>
                                            <p className="font-semibold">{child.open_summons_count}</p>
                                        </div>
                                    </CardContent>
                                </Card>
                            ))}
                        </div>
                    )}
                </div>
            )}

            {/* LEARNING TAB */}
            {activeTab === 'learning' && selected_child && (
                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">{t('portals.learning.lessons')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {selected_child.learning.lessons.length === 0 ? (
                                <p className="text-sm text-muted-foreground">{t('portals.learning.no_lessons')}</p>
                            ) : (
                                selected_child.learning.lessons.map((lesson) => (
                                    <div key={lesson.id} className="rounded-lg border p-3">
                                        <p className="font-medium">{lesson.title}</p>
                                        <p className="text-xs text-muted-foreground">
                                            {isAr ? lesson.subject_name_ar : lesson.subject_name_en}
                                        </p>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">{t('portals.learning.homework')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {selected_child.learning.homework.length === 0 ? (
                                <p className="text-sm text-muted-foreground">{t('portals.learning.no_homework')}</p>
                            ) : (
                                selected_child.learning.homework.map((hw) => (
                                    <div key={hw.id} className="flex items-center justify-between gap-3 rounded-lg border p-3">
                                        <div>
                                            <p className="font-medium">{hw.title}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {isAr ? hw.subject_name_ar : hw.subject_name_en}
                                                {hw.due_at ? ` · ${t('portals.learning.due')}: ${hw.due_at}` : ''}
                                            </p>
                                        </div>
                                        <Badge variant="secondary">{hw.submission_status}</Badge>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            )}

            {/* ATTENDANCE TAB */}
            {activeTab === 'attendance' && selected_child && (
                <div className="space-y-6">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="flex items-center gap-2">
                            <Label htmlFor="parent-attendance-month">{t('portals.attendance.month')}</Label>
                            <Input
                                id="parent-attendance-month"
                                type="month"
                                value={selected_child.attendance.month}
                                onChange={(e) => navigate({ tab: 'attendance', month: e.target.value })}
                                className="w-44"
                            />
                        </div>
                        <div className="flex flex-wrap gap-2 text-xs">
                            <Badge variant="outline">{t('portals.attendance.rate')}: {selected_child.attendance.summary.rate}%</Badge>
                            <Badge variant="outline">{t('portals.attendance.present')}: {selected_child.attendance.summary.present}</Badge>
                            <Badge variant="outline">{t('portals.attendance.absent')}: {selected_child.attendance.summary.absent}</Badge>
                            <Badge variant="outline">{t('portals.attendance.late')}: {selected_child.attendance.summary.late}</Badge>
                        </div>
                    </div>

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Calendar className="size-4 text-primary" />
                                {t('portals.attendance.calendar')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="grid grid-cols-7 gap-2">
                                {selected_child.attendance.calendar_days.map((day) => (
                                    <div
                                        key={day.date}
                                        className={cn(
                                            'flex flex-col items-center justify-center rounded-md border p-2 text-center text-xs',
                                            dayStatusClass(day.status),
                                        )}
                                    >
                                        <span className="font-semibold">{day.date.slice(-2)}</span>
                                        {day.status && <span className="mt-0.5 truncate text-[10px] capitalize">{day.status}</span>}
                                    </div>
                                ))}
                            </div>
                        </CardContent>
                    </Card>
                </div>
            )}

            {/* RESULTS TAB — Published Results + Report Cards + Academic History + Parent Summons */}
            {activeTab === 'results' && selected_child && (
                <div className="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <FileText className="size-4 text-primary" />
                                {t('portals.results.report_cards')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {selected_child.results.documents.length === 0 ? (
                                <p className="text-sm text-muted-foreground">{t('portals.results.no_documents')}</p>
                            ) : (
                                selected_child.results.documents.map((doc) => (
                                    <div key={doc.id} className="flex items-center justify-between gap-3 rounded-lg border p-3">
                                        <div>
                                            <p className="font-medium">{isAr ? doc.title_ar : doc.title_en}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {doc.document_number} · {isAr ? doc.academic_year_ar : doc.academic_year_en}
                                            </p>
                                        </div>
                                        <Button size="sm" variant="outline" asChild>
                                            <a href={doc.download_url}>
                                                <Download className="me-1.5 size-4" />
                                                {t('portals.results.download_pdf')}
                                            </a>
                                        </Button>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    <div className="grid gap-4 lg:grid-cols-2">
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">{t('portals.results.term_results')}</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2">
                                {selected_child.results.term_results.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">{t('portals.home.no_results')}</p>
                                ) : (
                                    selected_child.results.term_results.map((res) => (
                                        <div key={res.id} className="flex items-center justify-between rounded-lg border p-3">
                                            <div>
                                                <p className="font-medium">{isAr ? res.term_name_ar : res.term_name_en}</p>
                                                <p className="text-xs text-muted-foreground">
                                                    {isAr ? res.academic_year_ar : res.academic_year_en}
                                                </p>
                                            </div>
                                            <p className="font-bold">{res.percentage}%</p>
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <History className="size-4 text-primary" />
                                    {t('portals.more.academic_history')}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2">
                                {selected_child.academic_history.years.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">{t('portals.more.no_history')}</p>
                                ) : (
                                    selected_child.academic_history.years.map((yr) => (
                                        <div key={yr.academic_year_id} className="rounded-lg border p-3 text-sm">
                                            <div className="flex items-center justify-between">
                                                <p className="font-medium">{isAr ? yr.academic_year_ar : yr.academic_year_en}</p>
                                                <Badge variant="outline">{yr.enrollment_status}</Badge>
                                            </div>
                                            <p className="text-xs text-muted-foreground">
                                                {isAr ? yr.grade_level_ar : yr.grade_level_en}
                                            </p>
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>
                    </div>

                    {/* Parent Summons */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <AlertTriangle className="size-4 text-amber-500" />
                                {t('portals.parent.summons')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {selected_child.summons.length === 0 ? (
                                <p className="text-sm text-muted-foreground">{t('portals.parent.no_summons')}</p>
                            ) : (
                                selected_child.summons.map((s) => (
                                    <div key={s.id} className="flex items-center justify-between gap-3 rounded-lg border p-3 text-sm">
                                        <div>
                                            <p className="font-medium">
                                                {s.summons_number} · {s.reason}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {s.scheduled_date} {s.scheduled_time ?? ''} {s.location ? `· ${s.location}` : ''}
                                            </p>
                                        </div>
                                        <Badge variant="outline">{s.status}</Badge>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            )}

            {/* MY REQUESTS TAB — Unified Requests + Threaded Replies */}
            {activeTab === 'requests' && (
                <div className="space-y-4">
                    <div className="flex items-center justify-between">
                        <h2 className="text-lg font-semibold">{t('portals.requests.title')}</h2>
                        <Button size="sm" onClick={() => setRequestDialogOpen(true)}>
                            <FilePlus2 className="me-1.5 size-4" />
                            {t('portals.requests.new')}
                        </Button>
                    </div>

                    {requests.length === 0 ? (
                        <Card>
                            <CardContent className="py-8 text-center text-sm text-muted-foreground">
                                {t('portals.requests.empty')}
                            </CardContent>
                        </Card>
                    ) : (
                        <div className="space-y-4">
                            {requests.map((req) => (
                                <Card key={`${req.type}-${req.id}`}>
                                    <CardHeader className="pb-2">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <CardTitle className="text-base">
                                                    {isAr ? req.title_ar : req.title_en}
                                                </CardTitle>
                                                <p className="text-xs text-muted-foreground">
                                                    {req.reference} · {isAr ? req.student_name_ar : req.student_name_en}
                                                </p>
                                            </div>
                                            <Badge variant="outline">{req.status}</Badge>
                                        </div>
                                    </CardHeader>
                                    <CardContent className="space-y-3 text-sm">
                                        <p>{req.description}</p>
                                        {req.resolution && (
                                            <div className="rounded-md bg-muted/40 p-2 text-xs">
                                                <span className="font-medium">{t('portals.requests.resolution')}: </span>
                                                {req.resolution}
                                            </div>
                                        )}

                                        {/* Threaded Replies for student_request */}
                                        {req.type === 'student_request' && (
                                            <div className="space-y-2 border-t pt-3">
                                                <p className="text-xs font-medium text-muted-foreground">
                                                    {t('portals.requests.replies')} ({req.replies.length})
                                                </p>
                                                {req.replies.map((reply) => (
                                                    <div key={reply.id} className="rounded-md border bg-muted/20 px-3 py-2 text-xs">
                                                        <p className="font-medium">{reply.user_name}</p>
                                                        <p className="mt-0.5">{reply.body}</p>
                                                    </div>
                                                ))}
                                                <form
                                                    onSubmit={(e) => handleSendReply(e, req.id)}
                                                    className="flex items-center gap-2 pt-1"
                                                >
                                                    <Input
                                                        value={replyBodies[req.id] ?? ''}
                                                        onChange={(e) =>
                                                            setReplyBodies((prev) => ({ ...prev, [req.id]: e.target.value }))
                                                        }
                                                        placeholder={t('portals.requests.reply_placeholder')}
                                                        className="h-9"
                                                    />
                                                    <Button type="submit" size="sm">
                                                        <Send className="me-1 size-3.5" />
                                                        {t('portals.requests.send_reply')}
                                                    </Button>
                                                </form>
                                            </div>
                                        )}
                                    </CardContent>
                                </Card>
                            ))}
                        </div>
                    )}
                </div>
            )}

            {/* MORE TAB — Notifications & Preferences */}
            {activeTab === 'more' && (
                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Bell className="size-4 text-primary" />
                                {t('portals.more.preferences')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={handleSavePreferences} className="space-y-4">
                                {(
                                    [
                                        ['digest_enabled', 'portals.prefs.digest_enabled'],
                                        ['attendance_alerts', 'portals.prefs.attendance_alerts'],
                                        ['homework_alerts', 'portals.prefs.homework_alerts'],
                                        ['exam_alerts', 'portals.prefs.exam_alerts'],
                                        ['result_alerts', 'portals.prefs.result_alerts'],
                                    ] as const
                                ).map(([field, labelKey]) => (
                                    <div key={field} className="flex items-center justify-between gap-3">
                                        <Label htmlFor={`parent-pref-${field}`}>{t(labelKey)}</Label>
                                        <Switch
                                            id={`parent-pref-${field}`}
                                            checked={prefsForm.data[field]}
                                            onCheckedChange={(checked) => prefsForm.setData(field, checked)}
                                        />
                                    </div>
                                ))}
                                <Button type="submit" size="sm" disabled={prefsForm.processing}>
                                    {t('portals.prefs.save')}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">{t('portals.more.notifications')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {notifications.length === 0 ? (
                                <p className="text-sm text-muted-foreground">{t('portals.more.no_notifications')}</p>
                            ) : (
                                notifications.map((n) => (
                                    <div key={n.id} className="rounded-lg border p-3 text-sm">
                                        <p className="font-medium">{String(n.data.title ?? n.type)}</p>
                                        {typeof n.data.message === 'string' && (
                                            <p className="text-xs text-muted-foreground">{n.data.message}</p>
                                        )}
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            )}

            {/* Unified Request Creation Modal */}
            <FormDialog
                open={requestDialogOpen}
                onOpenChange={setRequestDialogOpen}
                title={t('portals.requests.dialog_title')}
                description={t('portals.requests.dialog_desc')}
                submitLabel={t('portals.requests.submit')}
                processing={requestForm.processing}
                isDirty={requestForm.isDirty}
                onSubmit={handleSubmitRequest}
                onReset={() => requestForm.reset('description', 'reason')}
            >
                <FormField label={t('portals.requests.student')} error={requestForm.errors.student_id}>
                    <select
                        value={requestForm.data.student_id}
                        onChange={(e) => requestForm.setData('student_id', e.target.value)}
                        className="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs"
                    >
                        {children.map((c) => (
                            <option key={c.id} value={c.id}>
                                {isAr ? c.full_name_ar : c.full_name_en}
                            </option>
                        ))}
                    </select>
                </FormField>

                <FormField label={t('portals.requests.type')} error={requestForm.errors.type}>
                    <select
                        value={requestForm.data.type}
                        onChange={(e) =>
                            requestForm.setData(
                                'type',
                                e.target.value as 'student_request' | 'excuse' | 'early_departure' | 'grade_appeal',
                            )
                        }
                        className="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs"
                    >
                        <option value="student_request">{t('portals.requests.type.student_request')}</option>
                        <option value="excuse">{t('portals.requests.type.excuse')}</option>
                        <option value="early_departure">{t('portals.requests.type.early_departure')}</option>
                        <option value="grade_appeal">{t('portals.requests.type.grade_appeal')}</option>
                    </select>
                </FormField>

                {requestForm.data.type === 'student_request' && (
                    <>
                        <FormField label={t('portals.requests.request_type')} error={requestForm.errors.request_type_id}>
                            <select
                                value={requestForm.data.request_type_id}
                                onChange={(e) => requestForm.setData('request_type_id', e.target.value)}
                                className="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs"
                            >
                                {request_types.map((rt) => (
                                    <option key={rt.id} value={rt.id}>
                                        {isAr ? rt.name_ar : rt.name_en}
                                    </option>
                                ))}
                            </select>
                        </FormField>
                        <FormField label={t('portals.requests.priority')} error={requestForm.errors.priority}>
                            <select
                                value={requestForm.data.priority}
                                onChange={(e) => requestForm.setData('priority', e.target.value)}
                                className="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs"
                            >
                                <option value="low">{t('portals.requests.priority.low')}</option>
                                <option value="normal">{t('portals.requests.priority.normal')}</option>
                                <option value="high">{t('portals.requests.priority.high')}</option>
                                <option value="urgent">{t('portals.requests.priority.urgent')}</option>
                            </select>
                        </FormField>
                        <FormField label={t('portals.requests.description')} error={requestForm.errors.description}>
                            <Textarea
                                value={requestForm.data.description}
                                onChange={(e) => requestForm.setData('description', e.target.value)}
                                rows={3}
                            />
                        </FormField>
                    </>
                )}

                {requestForm.data.type === 'excuse' && (
                    <>
                        <FormField
                            label={t('portals.requests.attendance_record')}
                            error={requestForm.errors.attendance_record_id}
                        >
                            <select
                                value={requestForm.data.attendance_record_id}
                                onChange={(e) => requestForm.setData('attendance_record_id', e.target.value)}
                                className="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs"
                            >
                                {excusableRecords.map((rec) => (
                                    <option key={rec.id} value={rec.id}>
                                        {rec.date} ({rec.status})
                                    </option>
                                ))}
                            </select>
                        </FormField>
                        <FormField label={t('portals.requests.reason')} error={requestForm.errors.reason}>
                            <Textarea
                                value={requestForm.data.reason}
                                onChange={(e) => requestForm.setData('reason', e.target.value)}
                                rows={3}
                            />
                        </FormField>
                    </>
                )}

                {requestForm.data.type === 'early_departure' && (
                    <>
                        <FormField label={t('portals.requests.request_date')} error={requestForm.errors.request_date}>
                            <Input
                                type="date"
                                value={requestForm.data.request_date}
                                onChange={(e) => requestForm.setData('request_date', e.target.value)}
                            />
                        </FormField>
                        <FormField label={t('portals.requests.exit_time')} error={requestForm.errors.expected_exit_time}>
                            <Input
                                type="time"
                                value={requestForm.data.expected_exit_time}
                                onChange={(e) => requestForm.setData('expected_exit_time', e.target.value)}
                            />
                        </FormField>
                        <FormField label={t('portals.requests.reason')} error={requestForm.errors.reason}>
                            <Textarea
                                value={requestForm.data.reason}
                                onChange={(e) => requestForm.setData('reason', e.target.value)}
                                rows={3}
                            />
                        </FormField>
                    </>
                )}

                {requestForm.data.type === 'grade_appeal' && (
                    <>
                        <FormField
                            label={t('portals.requests.subject_result')}
                            error={requestForm.errors.subject_result_id}
                        >
                            <select
                                value={requestForm.data.subject_result_id}
                                onChange={(e) => requestForm.setData('subject_result_id', e.target.value)}
                                className="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs"
                            >
                                {subjectResults.map((sub) => (
                                    <option key={sub.id} value={sub.id}>
                                        {isAr ? sub.subject_name_ar : sub.subject_name_en} ({sub.percentage}%)
                                    </option>
                                ))}
                            </select>
                        </FormField>
                        <FormField label={t('portals.requests.reason')} error={requestForm.errors.reason}>
                            <Textarea
                                value={requestForm.data.reason}
                                onChange={(e) => requestForm.setData('reason', e.target.value)}
                                rows={3}
                            />
                        </FormField>
                    </>
                )}
            </FormDialog>
        </div>
    );
}
