import { Head, router, useForm } from '@inertiajs/react';
import { CheckCircle2, Plus, Trash2, Upload } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { AttendanceCalendarGrid } from '@/components/attendance/attendance-calendar-grid';
import type { CalendarRecord } from '@/components/attendance/attendance-calendar-grid';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';
import { AcademicHistoryTab } from './components/academic-history-tab';

type TabId = 'overview' | 'guardians' | 'emergency' | 'previous_schools' | 'admissions' | 'documents' | 'enrollments' | 'attendance' | 'learning' | 'academic_history' | 'history';

type Props = {
    student: {
        id: number;
        student_number: string | null;
        first_name_ar: string | null;
        last_name_ar: string | null;
        first_name_en: string | null;
        last_name_en: string | null;
        date_of_birth: string | null;
        gender: string | null;
        nationality: string | null;
        primary_phone: string | null;
        personal_email: string | null;
        identification_number_masked: string | null;
        status: string;
        guardian_links: {
            id: number;
            relationship_type: string;
            is_primary_contact: boolean;
            has_legal_custody: boolean;
            effective_to: string | null;
            guardian?: { first_name_en: string | null; last_name_en: string | null; first_name_ar: string | null; last_name_ar: string | null; primary_phone: string } | null;
        }[];
        emergency_contacts: { id: number; contact_name: string; relationship: string; primary_phone: string; priority_order: number; status: string }[];
        previous_schools: { id: number; school_name: string; last_grade_name: string | null; leaving_date: string | null }[];
        admission_applications: {
            id: number;
            application_number: string;
            status: string;
            application_date: string;
            admission_period?: { name_en: string; name_ar: string } | null;
            requested_grade_level?: { name_en: string; name_ar: string } | null;
        }[];
        documents: {
            id: number;
            title: string;
            original_filename: string;
            verification_status: string;
            document_type?: { name_en: string; name_ar: string } | null;
        }[];
        enrollments: {
            id: number;
            enrollment_number: string;
            enrollment_status: string;
            academic_year?: { name_en: string; name_ar: string } | null;
            branch?: { name_en: string; name_ar: string } | null;
            grade_level?: { name_en: string; name_ar: string } | null;
            school_class?: { name_en: string; name_ar: string } | null;
        }[];
        status_histories: { id: number; old_status: string | null; new_status: string; reason: string; changed_at: string }[];
    };
    allowedTransitions: string[];
    attendanceData?: {
        month: string;
        records: CalendarRecord[];
        left_early_dates: string[];
        authorized_pickups: Array<{ id: number; full_name: string; relationship: string; phone: string; is_verified: boolean }>;
        can_manage_pickups: boolean;
    } | null;
    learningData?: {
        subjects: Array<{
            space_id: number;
            subject_name_en: string;
            subject_name_ar: string;
            progress: {
                published_lessons: number;
                viewed_lessons: number;
                completed_lessons: number;
                homework_assigned: number;
                homework_submitted: number;
                homework_graded: number;
            };
        }>;
    } | null;
    guardians: { id: number; first_name_en: string | null; last_name_en: string | null; first_name_ar: string | null; last_name_ar: string | null; primary_phone: string }[];
    documentTypes: { id: number; name_en: string; name_ar: string }[];
};

export default function StudentShow({ student, attendanceData, learningData, allowedTransitions, guardians, documentTypes }: Props) {
    const { locale, t, localized, enumLabel, formatDate, formatDateTime } = useLocale();
    const isAr = locale === 'ar';
    const [activeTab, setActiveTab] = useState<TabId>('overview');
    const [pickupOpen, setPickupOpen] = useState(false);
    const [deactivatePickupId, setDeactivatePickupId] = useState<number | null>(null);
    const pickupForm = useForm({
        full_name: '',
        relationship: '',
        phone: '',
        national_id: '',
        is_verified: true,
    });
    const [statusTarget, setStatusTarget] = useState(allowedTransitions[0] ?? '');
    const [statusReason, setStatusReason] = useState('');

    const guardianDialog = useResourceDialog<never>();
    const emergencyDialog = useResourceDialog<never>();
    const prevSchoolDialog = useResourceDialog<never>();
    const docDialog = useResourceDialog<never>();

    const guardianForm = useForm({
        guardian_id: String(guardians[0]?.id ?? ''),
        relationship_type: 'father',
        is_primary_contact: true,
        has_legal_custody: true,
    });
    const emergencyForm = useForm({ contact_name: '', relationship: '', primary_phone: '', priority_order: 1 });
    const prevSchoolForm = useForm({ school_name: '', last_grade_name: '', leaving_date: '' });
    const docForm = useForm<{ document_type_id: string; title: string; file: File | null; expiry_date: string }>({
        document_type_id: String(documentTypes[0]?.id ?? ''),
        title: '',
        file: null,
        expiry_date: '',
    });

    const fullName =
        locale === 'ar'
            ? `${student.first_name_ar ?? ''} ${student.last_name_ar ?? ''}`.trim() || `${student.first_name_en ?? ''} ${student.last_name_en ?? ''}`.trim()
            : `${student.first_name_en ?? ''} ${student.last_name_en ?? ''}`.trim() || `${student.first_name_ar ?? ''} ${student.last_name_ar ?? ''}`.trim();

    useBreadcrumbs([
        { title: t('students.directory.title'), href: '/students' },
        { title: fullName, href: `/students/${student.id}` },
    ]);

    const tabs: { id: TabId; label: string }[] = [
        { id: 'overview', label: t('students.tabs.overview') },
        { id: 'guardians', label: t('students.tabs.guardians') },
        { id: 'emergency', label: t('students.tabs.emergency') },
        { id: 'previous_schools', label: t('students.tabs.previous_schools') },
        { id: 'admissions', label: t('students.tabs.admissions') },
        { id: 'documents', label: t('students.tabs.documents') },
        { id: 'enrollments', label: t('students.tabs.enrollments') },
        ...(attendanceData ? [{ id: 'attendance' as TabId, label: t('navigation.attendance_hub') }] : []),
        ...(learningData ? [{ id: 'learning' as TabId, label: t('navigation.learning_hub') }] : []),
        { id: 'academic_history', label: t('results.history.tab_label') },
        { id: 'history', label: t('students.tabs.history') },
    ];

    const submitStatus = (e: FormEvent) => {
        e.preventDefault();
        router.patch(`/students/${student.id}/status`, { status: statusTarget, reason: statusReason }, { onSuccess: () => setStatusReason('') });
    };

    return (
        <>
            <Head title={fullName} />
            <PageHeader
                title={fullName}
                description={student.student_number ? student.student_number : enumLabel('student_status', student.status)}
                badge={<Badge variant="outline">{enumLabel('student_status', student.status)}</Badge>}
            />

            <div className="flex flex-wrap gap-2 border-b pb-3">
                {tabs.map((tab) => (
                    <Button key={tab.id} size="sm" variant={activeTab === tab.id ? 'default' : 'ghost'} onClick={() => setActiveTab(tab.id)}>
                        {tab.label}
                    </Button>
                ))}
            </div>

            {activeTab === 'overview' && (
                <div className="grid gap-6 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>{t('students.tabs.overview')}</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-3 text-sm sm:grid-cols-2">
                            <div>
                                <span className="text-muted-foreground">{t('students.directory.student_number')}:</span>{' '}
                                <LtrText className="font-mono">{student.student_number ?? '—'}</LtrText>
                            </div>
                            <div>
                                <span className="text-muted-foreground">{t('students.directory.dob')}:</span>{' '}
                                {student.date_of_birth ? formatDate(student.date_of_birth) : '—'}
                            </div>
                            <div>
                                <span className="text-muted-foreground">{t('common.phone')}:</span> <LtrText>{student.primary_phone ?? '—'}</LtrText>
                            </div>
                            <div>
                                <span className="text-muted-foreground">{t('common.email')}:</span> <LtrText>{student.personal_email ?? '—'}</LtrText>
                            </div>
                            <div>
                                <span className="text-muted-foreground">{t('staff.fields.national_id')}:</span>{' '}
                                <LtrText className="font-mono">{student.identification_number_masked ?? '—'}</LtrText>
                            </div>
                        </CardContent>
                    </Card>

                    {allowedTransitions.length > 0 && (
                        <Card>
                            <CardHeader>
                                <CardTitle>{t('common.status')}</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <form onSubmit={submitStatus} className="space-y-3">
                                    <FormField label={t('common.status')} required>
                                        <select
                                            value={statusTarget}
                                            onChange={(e) => setStatusTarget(e.target.value)}
                                            className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                                        >
                                            {allowedTransitions.map((s) => (
                                                <option key={s} value={s}>
                                                    {enumLabel('student_status', s)}
                                                </option>
                                            ))}
                                        </select>
                                    </FormField>
                                    <FormField label={t('staff.fields.status_reason')} required>
                                        <Input value={statusReason} onChange={(e) => setStatusReason(e.target.value)} required />
                                    </FormField>
                                    <Button type="submit" className="w-full">
                                        {t('actions.update')}
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>
                    )}
                </div>
            )}

            {activeTab === 'guardians' && (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <CardTitle>{t('students.tabs.guardians')}</CardTitle>
                        <Button size="sm" onClick={() => guardianDialog.openCreate()} disabled={guardians.length === 0}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('students.guardians.link')}
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {student.guardian_links.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            student.guardian_links.map((gl) => (
                                <div key={gl.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                    <div>
                                        <div className="flex items-center gap-2 font-medium">
                                            <span>
                                                {locale === 'ar'
                                                    ? `${gl.guardian?.first_name_ar ?? ''} ${gl.guardian?.last_name_ar ?? ''}`.trim() ||
                                                      `${gl.guardian?.first_name_en ?? ''} ${gl.guardian?.last_name_en ?? ''}`.trim()
                                                    : `${gl.guardian?.first_name_en ?? ''} ${gl.guardian?.last_name_en ?? ''}`.trim() ||
                                                      `${gl.guardian?.first_name_ar ?? ''} ${gl.guardian?.last_name_ar ?? ''}`.trim()}
                                            </span>
                                            <Badge variant="outline">{gl.relationship_type}</Badge>
                                            {gl.is_primary_contact && <Badge>{t('students.guardians.primary_contact')}</Badge>}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            <LtrText>{gl.guardian?.primary_phone ?? '—'}</LtrText>
                                        </div>
                                    </div>
                                    {!gl.effective_to && (
                                        <Button size="sm" variant="outline" onClick={() => router.patch(`/students/guardian-links/${gl.id}/end`)}>
                                            {t('staff.branches.end')}
                                        </Button>
                                    )}
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'emergency' && (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <CardTitle>{t('students.emergency.title')}</CardTitle>
                        <Button size="sm" onClick={() => emergencyDialog.openCreate()}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('students.emergency.create')}
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {student.emergency_contacts.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            student.emergency_contacts.map((ec) => (
                                <div key={ec.id} className="flex items-center justify-between rounded border p-3">
                                    <div>
                                        <div className="font-medium">
                                            #{ec.priority_order} · {ec.contact_name} ({ec.relationship})
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            <LtrText>{ec.primary_phone}</LtrText>
                                        </div>
                                    </div>
                                    <Badge variant="outline">{ec.status}</Badge>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'previous_schools' && (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <CardTitle>{t('students.previous_schools.title')}</CardTitle>
                        <Button size="sm" onClick={() => prevSchoolDialog.openCreate()}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('students.previous_schools.create')}
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {student.previous_schools.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            student.previous_schools.map((ps) => (
                                <div key={ps.id} className="rounded border p-3">
                                    <div className="font-medium">{ps.school_name}</div>
                                    <div className="text-xs text-muted-foreground">
                                        {ps.last_grade_name ?? '—'} {ps.leaving_date ? `· ${formatDate(ps.leaving_date)}` : ''}
                                    </div>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'admissions' && (
                <Card>
                    <CardHeader>
                        <CardTitle>{t('students.tabs.admissions')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {student.admission_applications.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            student.admission_applications.map((app) => (
                                <div key={app.id} className="flex items-center justify-between rounded border p-3">
                                    <div>
                                        <div className="font-medium">
                                            <LtrText>{app.application_number}</LtrText> · {localized(app.admission_period)}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {localized(app.requested_grade_level)} · {formatDate(app.application_date)}
                                        </div>
                                    </div>
                                    <Badge variant="outline">{enumLabel('admission_status', app.status)}</Badge>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'documents' && (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <CardTitle>{t('students.documents.title')}</CardTitle>
                        <Button size="sm" onClick={() => docDialog.openCreate()}>
                            <Upload className="me-1.5 h-4 w-4" />
                            {t('students.documents.upload')}
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {student.documents.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            student.documents.map((doc) => (
                                <div key={doc.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                    <div>
                                        <div className="font-medium">{doc.title}</div>
                                        <div className="text-xs text-muted-foreground">
                                            {localized(doc.document_type)} · {doc.original_filename}
                                        </div>
                                    </div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Badge variant="outline">{enumLabel('student_doc_status', doc.verification_status)}</Badge>
                                        <Button asChild size="sm" variant="outline">
                                            <a href={`/students/documents/${doc.id}/download`}>{t('staff.documents.download')}</a>
                                        </Button>
                                        {doc.verification_status !== 'accepted' && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    router.patch(`/students/documents/${doc.id}/verify`, { verification_status: 'accepted' })
                                                }
                                            >
                                                <CheckCircle2 className="me-1 h-3.5 w-3.5" />
                                                {t('staff.qualifications.verify')}
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'enrollments' && (
                <Card>
                    <CardHeader>
                        <CardTitle>{t('students.tabs.enrollments')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {student.enrollments.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            student.enrollments.map((enr) => (
                                <div key={enr.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                    <div>
                                        <div className="font-medium">
                                            <LtrText>{enr.enrollment_number}</LtrText> · {localized(enr.academic_year)}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {localized(enr.branch)} · {localized(enr.grade_level)} ·{' '}
                                            {enr.school_class ? localized(enr.school_class) : t('students.enrollments.unassigned')}
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <Badge variant="outline">{enumLabel('enrollment_status', enr.enrollment_status)}</Badge>
                                        <Button asChild size="sm" variant="outline">
                                            <a href={`/students/cards/enrollment/${enr.id}`}>{t('students.cards.view')}</a>
                                        </Button>
                                    </div>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'attendance' && attendanceData && (
                <div className="grid gap-6 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <CardHeader className="flex flex-row items-center justify-between gap-2">
                            <CardTitle>{t('navigation.attendance_hub')}</CardTitle>
                            <Input
                                type="month"
                                value={attendanceData.month}
                                onChange={(e) => router.get(`/students/${student.id}`, { attendance_month: e.target.value }, { preserveState: true })}
                                className="h-8 w-40"
                            />
                        </CardHeader>
                        <CardContent>
                            <AttendanceCalendarGrid
                                month={attendanceData.month}
                                records={attendanceData.records}
                                leftEarlyDates={attendanceData.left_early_dates}
                            />
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between gap-2">
                            <CardTitle className="text-base">{isAr ? 'المفوضون باستلام الطالب' : 'Authorized Pickups'}</CardTitle>
                            {attendanceData.can_manage_pickups && (
                                <Button size="sm" variant="outline" onClick={() => setPickupOpen(true)}>
                                    <Plus className="size-3.5" />
                                    {t('actions.create')}
                                </Button>
                            )}
                        </CardHeader>
                        <CardContent className="space-y-2 text-sm">
                            {attendanceData.authorized_pickups.length === 0 ? (
                                <p className="text-xs text-muted-foreground">
                                    {isAr
                                        ? 'أولياء الأمور المفوضون مسجلون تلقائياً. أضف مفوضين إضافيين عند الحاجة.'
                                        : 'Guardians with pickup rights are authorized automatically. Add additional pickups if needed.'}
                                </p>
                            ) : (
                                attendanceData.authorized_pickups.map((p) => (
                                    <div key={p.id} className="flex items-center justify-between rounded-lg border p-2.5">
                                        <div>
                                            <div className="font-medium">{p.full_name}</div>
                                            <div className="text-xs text-muted-foreground">
                                                {p.relationship} · {p.phone}
                                            </div>
                                        </div>
                                        {attendanceData.can_manage_pickups && (
                                            <Button size="icon" variant="ghost" onClick={() => setDeactivatePickupId(p.id)}>
                                                <Trash2 className="size-3.5 text-destructive" />
                                            </Button>
                                        )}
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    <FormDialog
                        open={pickupOpen}
                        onOpenChange={setPickupOpen}
                        title={isAr ? 'إضافة شخص مفوض بالاستلام' : 'Add Authorized Pickup Person'}
                        processing={pickupForm.processing}
                        onSubmit={(e) => {
                            e.preventDefault();
                            pickupForm.post(`/attendance/students/${student.id}/pickups`, {
                                onSuccess: () => {
                                    pickupForm.reset();
                                    setPickupOpen(false);
                                },
                            });
                        }}
                    >
                        <FormField label={isAr ? 'الاسم الكامل' : 'Full Name'} required>
                            <Input value={pickupForm.data.full_name} onChange={(e) => pickupForm.setData('full_name', e.target.value)} required />
                        </FormField>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <FormField label={isAr ? 'صلة القرابة' : 'Relationship'} required>
                                <Input value={pickupForm.data.relationship} onChange={(e) => pickupForm.setData('relationship', e.target.value)} required />
                            </FormField>
                            <FormField label={isAr ? 'رقم الهاتف' : 'Phone'} required>
                                <Input value={pickupForm.data.phone} onChange={(e) => pickupForm.setData('phone', e.target.value)} required />
                            </FormField>
                        </div>
                        <FormField label={isAr ? 'الرقم القومي (مشفر)' : 'National ID (encrypted)'}>
                            <Input value={pickupForm.data.national_id} onChange={(e) => pickupForm.setData('national_id', e.target.value)} />
                        </FormField>
                    </FormDialog>

                    <ConfirmDialog
                        open={deactivatePickupId !== null}
                        onOpenChange={(v) => !v && setDeactivatePickupId(null)}
                        title={isAr ? 'إلغاء تفويض الاستلام' : 'Deactivate Authorized Pickup'}
                        description={
                            isAr
                                ? 'هل تريد إزالة هذا الشخص من قائمة المفوضين باستلام الطالب؟'
                                : 'Remove this person from the student authorized pickup list?'
                        }
                        destructive
                        onConfirm={() => {
                            if (deactivatePickupId !== null) {
                                router.delete(`/attendance/pickups/${deactivatePickupId}`, {
                                    onSuccess: () => setDeactivatePickupId(null),
                                });
                            }
                        }}
                    />
                </div>
            )}

            {activeTab === 'learning' && learningData && (
                <Card>
                    <CardHeader>
                        <CardTitle>{t('navigation.learning_hub')}</CardTitle>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        {learningData.subjects.length === 0 ? (
                            <p className="text-sm text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-xs text-muted-foreground">
                                        <th className="py-2 text-start">{isAr ? 'المادة' : 'Subject'}</th>
                                        <th className="py-2 text-start">{isAr ? 'دروس مكتملة' : 'Lessons Completed'}</th>
                                        <th className="py-2 text-start">{isAr ? 'واجبات مسلمة' : 'Homework Submitted'}</th>
                                        <th className="py-2 text-start">{isAr ? 'واجبات مصححة' : 'Graded'}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {learningData.subjects.map((sub) => (
                                        <tr key={sub.space_id}>
                                            <td className="py-2 font-medium">{isAr ? sub.subject_name_ar : sub.subject_name_en}</td>
                                            <td className="py-2">
                                                {sub.progress.completed_lessons} / {sub.progress.published_lessons}
                                            </td>
                                            <td className="py-2">
                                                {sub.progress.homework_submitted} / {sub.progress.homework_assigned}
                                            </td>
                                            <td className="py-2">{sub.progress.homework_graded}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'academic_history' && <AcademicHistoryTab studentId={student.id} />}

            {activeTab === 'history' && (
                <Card>
                    <CardHeader>
                        <CardTitle>{t('students.tabs.history')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {student.status_histories.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            student.status_histories.map((h) => (
                                <div key={h.id} className="flex items-center justify-between rounded border p-2.5">
                                    <span>
                                        {h.old_status ? enumLabel('student_status', h.old_status) : '—'} → {enumLabel('student_status', h.new_status)} ·{' '}
                                        {h.reason}
                                    </span>
                                    <span className="text-xs text-muted-foreground">{formatDateTime(h.changed_at)}</span>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {/* Modals */}
            <FormDialog
                open={guardianDialog.isOpen}
                onOpenChange={guardianDialog.setOpen}
                title={t('students.guardians.link')}
                submitLabel={t('actions.save')}
                processing={guardianForm.processing}
                isDirty={guardianForm.isDirty}
                onSubmit={(e) => {
                    e.preventDefault();
                    guardianForm.post(`/students/${student.id}/guardians`, { onSuccess: () => guardianDialog.close() });
                }}
            >
                <FormField label={t('students.guardians.title')} required error={guardianForm.errors.guardian_id}>
                    <select
                        value={guardianForm.data.guardian_id}
                        onChange={(e) => guardianForm.setData('guardian_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {guardians.map((g) => (
                            <option key={g.id} value={g.id}>
                                {(g.first_name_en ?? g.first_name_ar ?? '') + ' ' + (g.last_name_en ?? g.last_name_ar ?? '')} ({g.primary_phone})
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('students.guardians.relationship')} required>
                    <Input value={guardianForm.data.relationship_type} onChange={(e) => guardianForm.setData('relationship_type', e.target.value)} required />
                </FormField>
            </FormDialog>

            <FormDialog
                open={emergencyDialog.isOpen}
                onOpenChange={emergencyDialog.setOpen}
                title={t('students.emergency.create')}
                submitLabel={t('actions.create')}
                processing={emergencyForm.processing}
                isDirty={emergencyForm.isDirty}
                onSubmit={(e) => {
                    e.preventDefault();
                    emergencyForm.post(`/students/${student.id}/emergency-contacts`, {
                        onSuccess: () => {
                            emergencyForm.reset();
                            emergencyDialog.close();
                        },
                    });
                }}
            >
                <FormField label={t('common.name_en')} required error={emergencyForm.errors.contact_name}>
                    <Input value={emergencyForm.data.contact_name} onChange={(e) => emergencyForm.setData('contact_name', e.target.value)} required />
                </FormField>
                <FormField label={t('students.guardians.relationship')} required>
                    <Input value={emergencyForm.data.relationship} onChange={(e) => emergencyForm.setData('relationship', e.target.value)} required />
                </FormField>
                <FormField label={t('common.phone')} required>
                    <Input value={emergencyForm.data.primary_phone} onChange={(e) => emergencyForm.setData('primary_phone', e.target.value)} required />
                </FormField>
            </FormDialog>

            <FormDialog
                open={prevSchoolDialog.isOpen}
                onOpenChange={prevSchoolDialog.setOpen}
                title={t('students.previous_schools.create')}
                submitLabel={t('actions.create')}
                processing={prevSchoolForm.processing}
                isDirty={prevSchoolForm.isDirty}
                onSubmit={(e) => {
                    e.preventDefault();
                    prevSchoolForm.post(`/students/${student.id}/previous-schools`, {
                        onSuccess: () => {
                            prevSchoolForm.reset();
                            prevSchoolDialog.close();
                        },
                    });
                }}
            >
                <FormField label={t('students.previous_schools.school_name')} required>
                    <Input value={prevSchoolForm.data.school_name} onChange={(e) => prevSchoolForm.setData('school_name', e.target.value)} required />
                </FormField>
                <FormField label={t('students.previous_schools.last_grade')}>
                    <Input value={prevSchoolForm.data.last_grade_name} onChange={(e) => prevSchoolForm.setData('last_grade_name', e.target.value)} />
                </FormField>
                <FormField label={t('common.end_date')}>
                    <Input type="date" value={prevSchoolForm.data.leaving_date} onChange={(e) => prevSchoolForm.setData('leaving_date', e.target.value)} />
                </FormField>
            </FormDialog>

            <FormDialog
                open={docDialog.isOpen}
                onOpenChange={docDialog.setOpen}
                title={t('students.documents.upload')}
                submitLabel={t('actions.create')}
                processing={docForm.processing}
                isDirty={docForm.isDirty}
                onSubmit={(e) => {
                    e.preventDefault();
                    docForm.post(`/students/${student.id}/documents`, {
                        forceFormData: true,
                        onSuccess: () => {
                            docForm.reset('title', 'file', 'expiry_date');
                            docDialog.close();
                        },
                    });
                }}
            >
                <FormField label={t('staff.documents.document_type')} required>
                    <select
                        value={docForm.data.document_type_id}
                        onChange={(e) => docForm.setData('document_type_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {documentTypes.map((dt) => (
                            <option key={dt.id} value={dt.id}>
                                {localized(dt)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('common.title_en')} required error={docForm.errors.title}>
                    <Input value={docForm.data.title} onChange={(e) => docForm.setData('title', e.target.value)} required />
                </FormField>
                <FormField label={t('common.upload_file')} required error={docForm.errors.file}>
                    <Input type="file" onChange={(e) => docForm.setData('file', e.target.files?.[0] ?? null)} required />
                </FormField>
                <FormField label={t('staff.documents.expires_at')} error={docForm.errors.expiry_date}>
                    <Input type="date" value={docForm.data.expiry_date} onChange={(e) => docForm.setData('expiry_date', e.target.value)} />
                </FormField>
            </FormDialog>
        </>
    );
}
