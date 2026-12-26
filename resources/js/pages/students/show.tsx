import { Head, router, useForm } from '@inertiajs/react';
import {
    Activity,
    BookOpen,
    Building2,
    Calendar,
    Edit,
    FileCheck2,
    GraduationCap,
    Hash,
    Mail,
    Phone,
    Plus,
    Printer,
    RefreshCw,
    ShieldAlert,
    Trash2,
    UserCheck,
    Wallet,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import { AttendanceCalendarGrid } from '@/components/attendance/attendance-calendar-grid';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { AuditAttribution } from '@/components/shared/audit-attribution';
import { LtrText } from '@/components/shared/ltr-text';
import { OfficialPhotoUploadModal } from '@/components/shared/official-photo-upload-modal';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';
import { AcademicHistoryTab } from './components/academic-history-tab';
import { StudentFinanceTab } from './components/student-finance-tab';
import { StudentGuardiansDocumentsTab } from './components/student-guardians-documents-tab';
import type { ProfileTabId, StudentProfileProps } from './components/student-profile-types';

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

function getInitials(name: string): string {
    const parts = name.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) return 'ST';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase();
}

export default function StudentShow({
    student,
    can,
    kpis,
    attendanceData,
    affairsIncidents,
    learningData,
    examResultsData,
    financeData,
    allowedTransitions,
    guardians,
    documentTypes,
}: StudentProfileProps) {
    const { locale, t, localized, enumLabel, formatDate, formatDateTime } = useLocale();
    const isAr = locale === 'ar';

    const fullName =
        (isAr ? student.display_name_ar || student.display_name_en : student.display_name_en || student.display_name_ar) ||
        student.student_number ||
        `#${student.id}`;

    const activeEnrollment =
        student.enrollments.find((e) => e.enrollment_status === 'active') ?? student.enrollments[0] ?? null;

    // 5 Clean Card-Based Tabs, strictly permission-filtered
    const visibleTabs = useMemo(() => {
        const list: Array<{ id: ProfileTabId; label: string }> = [];
        if (can.overview_view) {
            list.push({ id: 'overview', label: isAr ? 'نظرة عامة' : 'Overview' });
        }
        if (can.academic_view) {
            list.push({ id: 'academic', label: isAr ? 'الأكاديمي والامتحانات' : 'Academic & Exams' });
        }
        if (can.finance_view && financeData !== null) {
            list.push({ id: 'finance', label: isAr ? 'الشؤون المالية' : 'Finance' });
        }
        if (can.affairs_view) {
            list.push({ id: 'affairs', label: isAr ? 'شؤون الطلاب والحضور' : 'Student Affairs & Attendance' });
        }
        if (can.guardians_view || can.documents_view) {
            list.push({ id: 'guardians_documents', label: isAr ? 'أولياء الأمور والمستندات' : 'Guardians & Documents' });
        }
        return list;
    }, [can, financeData, isAr]);

    // Guardrail #3: Permission-Aware Default Tab
    const [activeTab, setActiveTab] = useState<ProfileTabId>(() => visibleTabs[0]?.id ?? 'overview');
    const resolvedTab: ProfileTabId = visibleTabs.some((tab) => tab.id === activeTab)
        ? activeTab
        : (visibleTabs[0]?.id ?? 'overview');

    const [editOpen, setEditOpen] = useState(false);
    const [photoModalOpen, setPhotoModalOpen] = useState(false);
    const [statusOpen, setStatusOpen] = useState(false);
    const [suspendOpen, setSuspendOpen] = useState(false);
    const [suspendType, setSuspendType] = useState<string>('financial');
    const [suspendReason, setSuspendReason] = useState<string>('');
    const [suspendUntil, setSuspendUntil] = useState<string>('');
    const [statusTarget, setStatusTarget] = useState(allowedTransitions[0] ?? '');
    const [statusReason, setStatusReason] = useState('');
    const [deletePrevSchoolId, setDeletePrevSchoolId] = useState<number | null>(null);

    const guardianDialog = useResourceDialog<never>();
    const emergencyDialog = useResourceDialog<never>();
    const prevSchoolDialog = useResourceDialog<never>();
    const docDialog = useResourceDialog<never>();

    const editForm = useForm({
        first_name_en: student.first_name_en ?? '',
        last_name_en: student.last_name_en ?? '',
        first_name_ar: student.first_name_ar ?? '',
        last_name_ar: student.last_name_ar ?? '',
        date_of_birth: student.date_of_birth ? student.date_of_birth.slice(0, 10) : '',
        gender: student.gender ?? '',
        nationality: student.nationality ?? '',
        primary_phone: student.primary_phone ?? '',
        personal_email: student.personal_email ?? '',
        address: student.address ?? '',
    });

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

    useBreadcrumbs([
        { title: t('students.directory.title'), href: '/students' },
        { title: fullName, href: `/students/${student.id}` },
    ]);

    const submitStatus = (e: FormEvent) => {
        e.preventDefault();
        if (!statusTarget || !statusReason.trim()) return;
        router.patch(
            `/students/${student.id}/status`,
            { status: statusTarget, reason: statusReason },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setStatusReason('');
                    setStatusOpen(false);
                },
            },
        );
    };

    const statusVariant = student.status === 'active' ? 'default' : 'secondary';

    return (
        <div className="space-y-6">
            <Head title={fullName} />

            {/* Executive Top Student Hero Card */}
            {can.profile_edit && (
                <OfficialPhotoUploadModal
                    open={photoModalOpen}
                    onOpenChange={setPhotoModalOpen}
                    uploadUrl={`/students/${student.id}/photo`}
                    deleteUrl={`/students/${student.id}/photo`}
                    currentPhotoUrl={student.avatar_url}
                    subjectName={fullName}
                    canOverrideOffWhite={can.profile_edit}
                />
            )}
            <Card className="overflow-hidden border-primary/20 bg-gradient-to-r from-primary/5 via-background to-background" data-test="student-hero-card">
                <CardContent className="flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:justify-between md:p-6">
                    <div className="flex items-start gap-4">
                        <UserAvatar
                            src={student.avatar_url}
                            name={fullName}
                            size="2xl"
                            shape="square"
                            editable={can.profile_edit}
                            onClick={can.profile_edit ? () => setPhotoModalOpen(true) : undefined}
                            ariaLabel={isAr ? 'رفع / تغيير صورة الطالب' : 'Upload / Change Student Photo'}
                        />
                        <div className="space-y-2">
                            <div className="flex flex-wrap items-center gap-2.5">
                                <h1 className="text-xl font-bold tracking-tight text-foreground sm:text-2xl" data-test="student-hero-name">
                                    {fullName}
                                </h1>
                                <Badge variant={statusVariant}>{enumLabel('student_status', student.status)}</Badge>
                                {student.is_platform_suspended && (
                                    <Badge variant="destructive" data-test="student-suspended-badge">
                                        {isAr ? 'موقوف على المنصة (مالي)' : 'Platform Suspended'}
                                    </Badge>
                                )}
                            </div>
                            {student.is_platform_suspended && (
                                <AuditAttribution
                                    actor={student.audit_attribution?.suspended_by}
                                    timestamp={student.audit_attribution?.suspended_at}
                                    action="updated"
                                />
                            )}

                            <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                {student.student_number && (
                                    <span className="inline-flex items-center gap-1 rounded-md border bg-background px-2 py-0.5 font-mono">
                                        <Hash className="size-3 text-primary" />
                                        <LtrText>{student.student_number}</LtrText>
                                    </span>
                                )}
                                {activeEnrollment?.branch && (
                                    <span className="inline-flex items-center gap-1 rounded-md border bg-background px-2 py-0.5">
                                        <Building2 className="size-3 text-muted-foreground" />
                                        {localized(activeEnrollment.branch)}
                                    </span>
                                )}
                                {activeEnrollment?.grade_level && (
                                    <span className="inline-flex items-center gap-1 rounded-md border bg-background px-2 py-0.5">
                                        <GraduationCap className="size-3 text-muted-foreground" />
                                        {localized(activeEnrollment.grade_level)}
                                    </span>
                                )}
                                {activeEnrollment?.school_class && (
                                    <span className="inline-flex items-center gap-1 rounded-md border bg-background px-2 py-0.5">
                                        {localized(activeEnrollment.school_class)}
                                    </span>
                                )}
                                {student.primary_phone && (
                                    <span className="inline-flex items-center gap-1 rounded-md border bg-background px-2 py-0.5" dir="ltr">
                                        <Phone className="size-3 text-muted-foreground" />
                                        {student.primary_phone}
                                    </span>
                                )}
                                {student.personal_email && (
                                    <span className="inline-flex items-center gap-1 rounded-md border bg-background px-2 py-0.5" dir="ltr">
                                        <Mail className="size-3 text-muted-foreground" />
                                        {student.personal_email}
                                    </span>
                                )}
                            </div>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-2 print:hidden">
                        {can.profile_edit && (
                            <Button size="sm" onClick={() => setEditOpen(true)} data-test="edit-student-btn">
                                <Edit className="me-1.5 size-4" />
                                {isAr ? 'تعديل البيانات' : 'Edit Student Info'}
                            </Button>
                        )}
                        {can.profile_edit && allowedTransitions.length > 0 && (
                            <Button size="sm" variant="outline" onClick={() => setStatusOpen(true)} data-test="change-status-btn">
                                <RefreshCw className="me-1.5 size-4" />
                                {isAr ? 'تغيير الحالة' : 'Change Status'}
                            </Button>
                        )}
                        {can.manage_platform_access && (
                            <Button
                                size="sm"
                                variant={student.is_platform_suspended ? 'secondary' : 'destructive'}
                                onClick={() => {
                                    if (student.is_platform_suspended) {
                                        router.patch(
                                            `/students/${student.id}/platform-access`,
                                            { suspend: false },
                                            { preserveScroll: true },
                                        );
                                    } else {
                                        setSuspendOpen(true);
                                    }
                                }}
                                data-test="toggle-platform-access-btn"
                            >
                                {student.is_platform_suspended
                                    ? isAr ? 'إعادة تفعيل المنصة' : 'Reactivate Platform'
                                    : isAr ? 'إيقاف المنصة' : 'Suspend Platform'}
                            </Button>
                        )}
                        <Button size="sm" variant="outline" onClick={() => window.print()}>
                            <Printer className="me-1.5 size-4" />
                            {isAr ? 'طباعة الملف' : 'Print Profile'}
                        </Button>
                    </div>
                </CardContent>
            </Card>

            {/* 5 Clean Card-Based Section Tabs */}
            <div className="flex flex-wrap gap-1.5 border-b pb-2 print:hidden" role="tablist">
                {visibleTabs.map((tab) => (
                    <button
                        key={tab.id}
                        type="button"
                        role="tab"
                        aria-selected={resolvedTab === tab.id}
                        onClick={() => setActiveTab(tab.id)}
                        className={`rounded-lg px-3.5 py-2 text-sm font-medium transition ${
                            resolvedTab === tab.id
                                ? 'bg-primary text-primary-foreground shadow-2xs'
                                : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                        }`}
                    >
                        {tab.label}
                    </button>
                ))}
            </div>

            {/* TAB 1: OVERVIEW */}
            {resolvedTab === 'overview' && can.overview_view && (
                <div className="space-y-6">
                    {/* Quick Permission-Gated KPI Row */}
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {can.affairs_view && (
                            <Card>
                                <CardContent className="flex items-center justify-between p-4">
                                    <div>
                                        <p className="text-xs text-muted-foreground">{isAr ? 'نسبة الحضور' : 'Attendance Rate'}</p>
                                        <p className="mt-1 text-2xl font-bold" dir="ltr">
                                            {kpis.attendance_rate !== null ? `${kpis.attendance_rate}%` : '—'}
                                        </p>
                                    </div>
                                    <Calendar className="size-8 text-primary/30" />
                                </CardContent>
                            </Card>
                        )}
                        {can.finance_view && (
                            <Card>
                                <CardContent className="flex items-center justify-between p-4">
                                    <div>
                                        <p className="text-xs text-muted-foreground">{isAr ? 'الرصيد المالي المستحق' : 'Fee Balance'}</p>
                                        <p className="mt-1 text-2xl font-bold text-primary" dir="ltr">
                                            {kpis.fee_balance ?? '0.00'} {kpis.fee_currency ?? 'EGP'}
                                        </p>
                                    </div>
                                    <Wallet className="size-8 text-primary/30" />
                                </CardContent>
                            </Card>
                        )}
                        {can.academic_view && (
                            <Card>
                                <CardContent className="flex items-center justify-between p-4">
                                    <div>
                                        <p className="text-xs text-muted-foreground">{isAr ? 'متوسط الامتحانات' : 'Exam Average'}</p>
                                        <p className="mt-1 text-2xl font-bold text-emerald-700" dir="ltr">
                                            {kpis.latest_exam_average !== null ? `${kpis.latest_exam_average}%` : '—'}
                                        </p>
                                    </div>
                                    <BookOpen className="size-8 text-emerald-600/30" />
                                </CardContent>
                            </Card>
                        )}
                        <Card>
                            <CardContent className="flex items-center justify-between p-4">
                                <div>
                                    <p className="text-xs text-muted-foreground">{isAr ? 'الحالة الأكاديمية' : 'Conduct / Status'}</p>
                                    <p className="mt-1 text-xl font-bold">{enumLabel('student_status', student.status)}</p>
                                </div>
                                <UserCheck className="size-8 text-primary/30" />
                            </CardContent>
                        </Card>
                    </div>

                    {/* Personal & Contact Info Card */}
                    <Card>
                        <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                            <div>
                                <CardTitle className="text-base">
                                    {isAr ? 'البيانات الشخصية ومعلومات التواصل' : 'Personal & Contact Information'}
                                </CardTitle>
                                <AuditAttribution
                                    actor={student.audit_attribution?.updated_by ?? student.audit_attribution?.created_by}
                                    timestamp={student.audit_attribution?.updated_at ?? student.audit_attribution?.created_at}
                                    action={student.audit_attribution?.updated_by ? 'updated' : 'created'}
                                    className="mt-1"
                                />
                            </div>
                            {can.profile_edit && (
                                <Button size="sm" variant="outline" onClick={() => setEditOpen(true)}>
                                    <Edit className="me-1.5 size-3.5" />
                                    {isAr ? 'تعديل' : 'Edit'}
                                </Button>
                            )}
                        </CardHeader>
                        <CardContent className="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                            <div>
                                <p className="text-xs text-muted-foreground">{isAr ? 'الاسم الكامل' : 'Full Name'}</p>
                                <p className="mt-0.5 font-medium">{fullName}</p>
                            </div>
                            <div>
                                <p className="text-xs text-muted-foreground">{isAr ? 'تاريخ الميلاد' : 'Date of Birth'}</p>
                                <p className="mt-0.5 font-medium">
                                    {student.date_of_birth ? formatDate(student.date_of_birth) : '—'}
                                    {student.age_years !== null && student.age_years !== undefined
                                        ? ` (${student.age_years} ${isAr ? 'سنة' : 'yrs'})`
                                        : ''}
                                </p>
                            </div>
                            <div>
                                <p className="text-xs text-muted-foreground">{isAr ? 'النوع' : 'Gender'}</p>
                                <p className="mt-0.5 font-medium">{student.gender ? enumLabel('gender', student.gender) : '—'}</p>
                            </div>
                            <div>
                                <p className="text-xs text-muted-foreground">{isAr ? 'الجنسية' : 'Nationality'}</p>
                                <p className="mt-0.5 font-medium">{student.nationality || '—'}</p>
                            </div>
                            <div>
                                <p className="text-xs text-muted-foreground">
                                    {isAr ? 'الرقم القومي / الهوية' : 'National ID'}
                                    {student.is_legal_id_age && (
                                        <Badge variant="outline" className="ms-1.5 text-[10px]">
                                            {isAr ? 'سن قانوني 15+' : 'Legal ID Age 15+'}
                                        </Badge>
                                    )}
                                </p>
                                <p className="mt-0.5 font-mono font-medium" dir="ltr">
                                    {student.identification_number_masked || '—'}
                                </p>
                            </div>
                            <div>
                                <p className="text-xs text-muted-foreground">{isAr ? 'الهاتف' : 'Phone'}</p>
                                <p className="mt-0.5 font-medium" dir="ltr">
                                    {student.primary_phone || '—'}
                                </p>
                            </div>
                            <div>
                                <p className="text-xs text-muted-foreground">{isAr ? 'البريد الإلكتروني' : 'Email'}</p>
                                <p className="mt-0.5 font-medium" dir="ltr">
                                    {student.personal_email || '—'}
                                </p>
                            </div>
                            <div className="sm:col-span-2">
                                <p className="text-xs text-muted-foreground">{isAr ? 'العنوان' : 'Address'}</p>
                                <p className="mt-0.5 font-medium">
                                    {[student.address, student.city, student.country].filter(Boolean).join(', ') || '—'}
                                </p>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            )}

            {/* TAB 2: ACADEMIC & EXAMS */}
            {resolvedTab === 'academic' && can.academic_view && (
                <div className="space-y-6">
                    {/* Exam Results & Grades Card (with AuditAttribution) */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <GraduationCap className="size-4 text-primary" />
                                {isAr ? 'نتائج الامتحانات والدرجات' : 'Exam Results & Grades'}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            {!examResultsData || examResultsData.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    {isAr ? 'لا توجد نتائج امتحانات منشورة لهذا الطالب بعد.' : 'No exam results recorded yet.'}
                                </p>
                            ) : (
                                <div className="overflow-x-auto rounded-md border">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>{isAr ? 'المادة' : 'Subject'}</TableHead>
                                                <TableHead>{isAr ? 'الدرجة' : 'Score'}</TableHead>
                                                <TableHead>{isAr ? 'النسبة' : 'Percentage'}</TableHead>
                                                <TableHead>{isAr ? 'التقدير' : 'Grade'}</TableHead>
                                                <TableHead>{isAr ? 'التتبع' : 'Attribution'}</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {examResultsData.map((r) => (
                                                <TableRow key={r.id}>
                                                    <TableCell className="font-medium">
                                                        {isAr ? r.subject_name_ar : r.subject_name_en}
                                                    </TableCell>
                                                    <TableCell dir="ltr">
                                                        {r.obtained_score} / {r.max_score}
                                                    </TableCell>
                                                    <TableCell dir="ltr">{r.percentage !== null ? `${r.percentage}%` : '—'}</TableCell>
                                                    <TableCell>
                                                        {r.grade_band ? <Badge variant="outline">{r.grade_band}</Badge> : '—'}
                                                    </TableCell>
                                                    <TableCell>
                                                        <AuditAttribution actor={r.actor} timestamp={r.updated_at} action="recorded" />
                                                    </TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    {/* Learning & Homework Summary Card */}
                    {learningData && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <BookOpen className="size-4 text-primary" />
                                    {isAr ? 'التعلم والواجبات' : 'Learning & Homework Summary'}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                {learningData.subjects.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        {isAr ? 'لا توجد مواد نشطة حالياً.' : 'No active learning subjects found.'}
                                    </p>
                                ) : (
                                    <div className="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
                                        {learningData.subjects.map((sub) => (
                                            <div key={sub.space_id} className="rounded-xl border p-3.5 text-sm">
                                                <p className="font-semibold">
                                                    {isAr ? sub.subject_name_ar : sub.subject_name_en}
                                                </p>
                                                <div className="mt-2 grid grid-cols-2 gap-2 text-xs text-muted-foreground">
                                                    <div>
                                                        {isAr ? 'الدروس:' : 'Lessons:'}{' '}
                                                        <span className="font-semibold text-foreground">
                                                            {sub.progress.completed_lessons}/{sub.progress.published_lessons}
                                                        </span>
                                                    </div>
                                                    <div>
                                                        {isAr ? 'الواجبات:' : 'Homework:'}{' '}
                                                        <span className="font-semibold text-foreground">
                                                            {sub.progress.homework_submitted}/{sub.progress.homework_assigned}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    )}

                    {/* Academic History & Enrollments Card */}
                    <AcademicHistoryTab studentId={student.id} />
                </div>
            )}

            {/* TAB 3: FINANCE */}
            {resolvedTab === 'finance' && can.finance_view && financeData && (
                <StudentFinanceTab financeData={financeData} isAr={isAr} />
            )}

            {/* TAB 4: STUDENT AFFAIRS & ATTENDANCE */}
            {resolvedTab === 'affairs' && can.affairs_view && (
                <div className="space-y-6">
                    {/* Attendance Card */}
                    {attendanceData && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <Calendar className="size-4 text-primary" />
                                    {isAr ? 'سجل الحضور والغياب' : 'Attendance & Absence Summary'}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <AttendanceCalendarGrid
                                    month={attendanceData.month}
                                    records={attendanceData.records}
                                    leftEarlyDates={attendanceData.left_early_dates}
                                />
                            </CardContent>
                        </Card>
                    )}

                    {/* Behavioral Incidents Card (with AuditAttribution) */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <ShieldAlert className="size-4 text-amber-600" />
                                {isAr ? 'الوقائع السلوكية والمتابعة' : 'Behavioral Incidents & Notes'}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            {!affairsIncidents || affairsIncidents.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    {isAr ? 'لا توجد وقائع سلوكية مسجلة.' : 'No behavioral incidents recorded.'}
                                </p>
                            ) : (
                                <div className="space-y-2.5">
                                    {affairsIncidents.map((inc) => (
                                        <div key={inc.id} className="rounded-xl border p-3 text-sm">
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <div className="flex items-center gap-2">
                                                    <span className="font-mono text-xs font-semibold">{inc.incident_number}</span>
                                                    <Badge variant={inc.severity === 'high' ? 'destructive' : 'secondary'}>
                                                        {inc.severity}
                                                    </Badge>
                                                    <Badge variant="outline">{inc.status}</Badge>
                                                </div>
                                                {inc.incident_date && (
                                                    <span className="text-xs text-muted-foreground">{formatDate(inc.incident_date)}</span>
                                                )}
                                            </div>
                                            {inc.description && <p className="mt-1.5 text-xs text-muted-foreground">{inc.description}</p>}
                                            <AuditAttribution actor={inc.actor} timestamp={inc.updated_at} action="recorded" className="mt-2" />
                                        </div>
                                    ))}
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    {/* Enrollments & Transfers + Previous Schools */}
                    <div className="grid gap-6 lg:grid-cols-2">
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">{isAr ? 'التسجيل والنقل' : 'Enrollments & Class Transfers'}</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2.5">
                                {student.enrollments.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">{isAr ? 'لا توجد تسجيلات.' : 'No enrollments.'}</p>
                                ) : (
                                    student.enrollments.map((enr) => (
                                        <div key={enr.id} className="rounded-lg border p-3 text-sm">
                                            <div className="flex items-center justify-between gap-2">
                                                <span className="font-semibold">
                                                    {enr.academic_year ? localized(enr.academic_year) : enr.enrollment_number}
                                                </span>
                                                <Badge variant="outline">{enr.enrollment_status}</Badge>
                                            </div>
                                            <p className="mt-1 text-xs text-muted-foreground">
                                                {[
                                                    enr.branch ? localized(enr.branch) : null,
                                                    enr.grade_level ? localized(enr.grade_level) : null,
                                                    enr.school_class ? localized(enr.school_class) : null,
                                                ]
                                                    .filter(Boolean)
                                                    .join(' · ')}
                                            </p>
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader className="flex flex-row items-center justify-between">
                                <CardTitle className="text-base">{isAr ? 'المدارس السابقة' : 'Previous Schools'}</CardTitle>
                                {can.profile_edit && (
                                    <Button size="sm" variant="outline" onClick={() => prevSchoolDialog.openCreate()}>
                                        <Plus className="me-1 size-3.5" />
                                        {isAr ? 'إضافة' : 'Add'}
                                    </Button>
                                )}
                            </CardHeader>
                            <CardContent className="space-y-2">
                                {student.previous_schools.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">{isAr ? 'لا توجد مدارس سابقة.' : 'No previous schools.'}</p>
                                ) : (
                                    student.previous_schools.map((ps) => (
                                        <div key={ps.id} className="flex items-center justify-between rounded-lg border p-2.5 text-sm">
                                            <div>
                                                <p className="font-medium">{ps.school_name}</p>
                                                <p className="text-xs text-muted-foreground">
                                                    {ps.last_grade_name ?? '—'} {ps.leaving_date ? `· ${formatDate(ps.leaving_date)}` : ''}
                                                </p>
                                            </div>
                                            {can.profile_edit && (
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    className="size-7 text-destructive"
                                                    onClick={() => setDeletePrevSchoolId(ps.id)}
                                                >
                                                    <Trash2 className="size-3.5" />
                                                </Button>
                                            )}
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>
                    </div>

                    {/* Status Change History Card (with AuditAttribution) */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Activity className="size-4 text-primary" />
                                {isAr ? 'سجل تغييرات الحالة' : 'Status Change History'}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2.5">
                            {student.status_histories.length === 0 ? (
                                <p className="text-sm text-muted-foreground">{isAr ? 'لا يوجد سجل تغييرات.' : 'No status changes recorded.'}</p>
                            ) : (
                                student.status_histories.map((h) => (
                                    <div key={h.id} className="rounded-lg border p-3 text-sm">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div className="flex items-center gap-2">
                                                {h.old_status && <Badge variant="outline">{enumLabel('student_status', h.old_status)}</Badge>}
                                                <span className="text-muted-foreground">→</span>
                                                <Badge>{enumLabel('student_status', h.new_status)}</Badge>
                                            </div>
                                            <span className="text-xs text-muted-foreground">{formatDateTime(h.changed_at)}</span>
                                        </div>
                                        {h.reason && <p className="mt-1 text-xs text-muted-foreground">{h.reason}</p>}
                                        <AuditAttribution actor={h.actor} timestamp={h.changed_at} action="updated" className="mt-1.5" />
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            )}

            {/* TAB 5: GUARDIANS & DOCUMENTS */}
            {resolvedTab === 'guardians_documents' && (can.guardians_view || can.documents_view) && (
                <StudentGuardiansDocumentsTab
                    student={student}
                    can={can}
                    isAr={isAr}
                    onOpenAddGuardian={() => guardianDialog.openCreate()}
                    onOpenAddEmergency={() => emergencyDialog.openCreate()}
                    onOpenUploadDoc={() => docDialog.openCreate()}
                />
            )}

            {/* MODAL: Edit Student Info */}
            <FormDialog
                open={editOpen}
                onOpenChange={setEditOpen}
                title={isAr ? 'تعديل بيانات الطالب' : 'Edit Student Information'}
                processing={editForm.processing}
                isDirty={editForm.isDirty}
                onReset={() => editForm.reset()}
                onSubmit={(e) => {
                    e.preventDefault();
                    editForm.put(`/students/${student.id}`, {
                        preserveScroll: true,
                        onSuccess: () => setEditOpen(false),
                    });
                }}
            >
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={isAr ? 'الاسم الأول (عربي)' : 'First Name (AR)'}>
                        <Input value={editForm.data.first_name_ar} onChange={(e) => editForm.setData('first_name_ar', e.target.value)} />
                    </FormField>
                    <FormField label={isAr ? 'اسم العائلة (عربي)' : 'Last Name (AR)'}>
                        <Input value={editForm.data.last_name_ar} onChange={(e) => editForm.setData('last_name_ar', e.target.value)} />
                    </FormField>
                    <FormField label={isAr ? 'الاسم الأول (إنجليزي)' : 'First Name (EN)'}>
                        <Input value={editForm.data.first_name_en} onChange={(e) => editForm.setData('first_name_en', e.target.value)} />
                    </FormField>
                    <FormField label={isAr ? 'اسم العائلة (إنجليزي)' : 'Last Name (EN)'}>
                        <Input value={editForm.data.last_name_en} onChange={(e) => editForm.setData('last_name_en', e.target.value)} />
                    </FormField>
                    <FormField label={isAr ? 'تاريخ الميلاد' : 'Date of Birth'}>
                        <Input type="date" value={editForm.data.date_of_birth} onChange={(e) => editForm.setData('date_of_birth', e.target.value)} />
                    </FormField>
                    <FormField label={isAr ? 'الجنسية' : 'Nationality'}>
                        <Input value={editForm.data.nationality} onChange={(e) => editForm.setData('nationality', e.target.value)} />
                    </FormField>
                    <FormField label={isAr ? 'رقم الهاتف' : 'Phone'}>
                        <Input dir="ltr" value={editForm.data.primary_phone} onChange={(e) => editForm.setData('primary_phone', e.target.value)} />
                    </FormField>
                    <FormField label={isAr ? 'البريد الإلكتروني' : 'Email'}>
                        <Input type="email" dir="ltr" value={editForm.data.personal_email} onChange={(e) => editForm.setData('personal_email', e.target.value)} />
                    </FormField>
                    <div className="sm:col-span-2">
                        <FormField label={isAr ? 'العنوان' : 'Address'}>
                            <Input value={editForm.data.address} onChange={(e) => editForm.setData('address', e.target.value)} />
                        </FormField>
                    </div>
                </div>
            </FormDialog>

            {/* MODAL: Multi-Reason Platform Suspension */}
            <FormDialog
                open={suspendOpen}
                onOpenChange={setSuspendOpen}
                title={isAr ? 'إيقاف وصول الطالب للمنصة' : 'Suspend Student Platform Access'}
                onSubmit={(e) => {
                    e.preventDefault();
                    router.patch(
                        `/students/${student.id}/platform-access`,
                        {
                            suspend: true,
                            suspension_type: suspendType,
                            reason: suspendReason.trim() || undefined,
                            suspended_until: suspendUntil || undefined,
                        },
                        {
                            preserveScroll: true,
                            onSuccess: () => {
                                setSuspendReason('');
                                setSuspendUntil('');
                                setSuspendOpen(false);
                            },
                        },
                    );
                }}
            >
                <div className="space-y-3">
                    <FormField label={isAr ? 'سبب الإيقاف (التصنيف)' : 'Suspension Type'} required>
                        <select className={SELECT_CLASS} value={suspendType} onChange={(e) => setSuspendType(e.target.value)} required>
                            <option value="financial">{isAr ? 'مالي — متأخرات مصروفات / رسوم منصة' : 'Financial — Unpaid tuition / platform fees'}</option>
                            <option value="disciplinary">{isAr ? 'سلوكي / تأديبي — فصل مؤقت أو مخالفة' : 'Disciplinary — Temporary suspension'}</option>
                            <option value="missing_documents">{isAr ? 'نقص مستندات وأوراق رسمية' : 'Missing Official Documents'}</option>
                            <option value="administrative">{isAr ? 'إداري — تحويل / سحب ملف / تجميد قيد' : 'Administrative — Transfer / Withdrawal / Freeze'}</option>
                            <option value="other">{isAr ? 'سبب آخر مخصص' : 'Other Custom Reason'}</option>
                        </select>
                    </FormField>
                    <FormField label={isAr ? 'ملاحظة إضافية (اختياري)' : 'Custom Note (Optional)'}>
                        <Input value={suspendReason} onChange={(e) => setSuspendReason(e.target.value)} />
                    </FormField>
                    <FormField label={isAr ? 'تاريخ انتهاء الإيقاف التلقائي (اختياري — للإيقاف المؤقت)' : 'Auto-Expiry Date (Optional — for timed holds)'}>
                        <Input type="date" value={suspendUntil} onChange={(e) => setSuspendUntil(e.target.value)} />
                    </FormField>
                </div>
            </FormDialog>

            {/* MODAL: Change Status */}
            <FormDialog
                open={statusOpen}
                onOpenChange={setStatusOpen}
                title={isAr ? 'تغيير حالة الطالب' : 'Change Student Status'}
                onSubmit={submitStatus}
            >
                <div className="space-y-3">
                    <FormField label={isAr ? 'الحالة الجديدة' : 'New Status'} required>
                        <select className={SELECT_CLASS} value={statusTarget} onChange={(e) => setStatusTarget(e.target.value)} required>
                            {allowedTransitions.map((st) => (
                                <option key={st} value={st}>
                                    {enumLabel('student_status', st)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={isAr ? 'سبب التغيير' : 'Reason for Change'} required>
                        <Input value={statusReason} onChange={(e) => setStatusReason(e.target.value)} required />
                    </FormField>
                </div>
            </FormDialog>

            {/* MODAL: Link Guardian */}
            <FormDialog
                open={guardianDialog.isOpen}
                onOpenChange={(o) => !o && guardianDialog.close()}
                title={isAr ? 'ربط ولي أمر' : 'Link Guardian'}
                processing={guardianForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    guardianForm.post(`/students/${student.id}/guardians`, {
                        preserveScroll: true,
                        onSuccess: () => guardianDialog.close(),
                    });
                }}
            >
                <div className="space-y-3">
                    <FormField label={isAr ? 'ولي الأمر' : 'Guardian'} required>
                        <select className={SELECT_CLASS} value={guardianForm.data.guardian_id} onChange={(e) => guardianForm.setData('guardian_id', e.target.value)} required>
                            {guardians.map((g) => (
                                <option key={g.id} value={g.id}>
                                    {`${g.first_name_en ?? g.first_name_ar ?? ''} ${g.last_name_en ?? g.last_name_ar ?? ''}`.trim()} ({g.primary_phone})
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={isAr ? 'صلة القرابة' : 'Relationship'} required>
                        <Input value={guardianForm.data.relationship_type} onChange={(e) => guardianForm.setData('relationship_type', e.target.value)} required />
                    </FormField>
                </div>
            </FormDialog>

            {/* MODAL: Add Emergency Contact */}
            <FormDialog
                open={emergencyDialog.isOpen}
                onOpenChange={(o) => !o && emergencyDialog.close()}
                title={isAr ? 'إضافة جهة طوارئ' : 'Add Emergency Contact'}
                processing={emergencyForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    emergencyForm.post(`/students/${student.id}/emergency-contacts`, {
                        preserveScroll: true,
                        onSuccess: () => {
                            emergencyForm.reset();
                            emergencyDialog.close();
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <FormField label={isAr ? 'الاسم' : 'Contact Name'} required>
                        <Input value={emergencyForm.data.contact_name} onChange={(e) => emergencyForm.setData('contact_name', e.target.value)} required />
                    </FormField>
                    <FormField label={isAr ? 'صلة القرابة' : 'Relationship'} required>
                        <Input value={emergencyForm.data.relationship} onChange={(e) => emergencyForm.setData('relationship', e.target.value)} required />
                    </FormField>
                    <FormField label={isAr ? 'الهاتف' : 'Phone'} required>
                        <Input dir="ltr" value={emergencyForm.data.primary_phone} onChange={(e) => emergencyForm.setData('primary_phone', e.target.value)} required />
                    </FormField>
                </div>
            </FormDialog>

            {/* MODAL: Add Previous School */}
            <FormDialog
                open={prevSchoolDialog.isOpen}
                onOpenChange={(o) => !o && prevSchoolDialog.close()}
                title={isAr ? 'إضافة مدرسة سابقة' : 'Add Previous School'}
                processing={prevSchoolForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    prevSchoolForm.post(`/students/${student.id}/previous-schools`, {
                        preserveScroll: true,
                        onSuccess: () => {
                            prevSchoolForm.reset();
                            prevSchoolDialog.close();
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <FormField label={isAr ? 'اسم المدرسة' : 'School Name'} required>
                        <Input value={prevSchoolForm.data.school_name} onChange={(e) => prevSchoolForm.setData('school_name', e.target.value)} required />
                    </FormField>
                    <FormField label={isAr ? 'آخر صف دراسي' : 'Last Grade'}>
                        <Input value={prevSchoolForm.data.last_grade_name} onChange={(e) => prevSchoolForm.setData('last_grade_name', e.target.value)} />
                    </FormField>
                    <FormField label={isAr ? 'تاريخ المغادرة' : 'Leaving Date'}>
                        <Input type="date" value={prevSchoolForm.data.leaving_date} onChange={(e) => prevSchoolForm.setData('leaving_date', e.target.value)} />
                    </FormField>
                </div>
            </FormDialog>

            {/* MODAL: Upload Document */}
            <FormDialog
                open={docDialog.isOpen}
                onOpenChange={(o) => !o && docDialog.close()}
                title={isAr ? 'رفع مستند رسمي' : 'Upload Official Document'}
                processing={docForm.processing}
                onSubmit={(e) => {
                    e.preventDefault();
                    docForm.post(`/students/${student.id}/documents`, {
                        forceFormData: true,
                        preserveScroll: true,
                        onSuccess: () => {
                            docForm.reset();
                            docDialog.close();
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <FormField label={isAr ? 'نوع المستند' : 'Document Type'} required>
                        <select className={SELECT_CLASS} value={docForm.data.document_type_id} onChange={(e) => docForm.setData('document_type_id', e.target.value)} required>
                            {documentTypes.map((dt) => (
                                <option key={dt.id} value={dt.id}>
                                    {isAr ? dt.name_ar : dt.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={isAr ? 'عنوان المستند' : 'Document Title'} required>
                        <Input value={docForm.data.title} onChange={(e) => docForm.setData('title', e.target.value)} required />
                    </FormField>
                    <FormField label={isAr ? 'الملف' : 'File'} required>
                        <Input type="file" onChange={(e) => docForm.setData('file', e.target.files?.[0] ?? null)} required />
                    </FormField>
                </div>
            </FormDialog>

            <ConfirmDialog
                open={deletePrevSchoolId !== null}
                onOpenChange={(o) => !o && setDeletePrevSchoolId(null)}
                title={isAr ? 'حذف المدرسة السابقة؟' : 'Delete previous school?'}
                description={isAr ? 'سيتم إزالة هذا السجل من ملف الطالب.' : 'This record will be removed from the student profile.'}
                destructive
                onConfirm={() => {
                    if (deletePrevSchoolId === null) return;
                    router.delete(`/students/previous-schools/${deletePrevSchoolId}`, {
                        preserveScroll: true,
                        onFinish: () => setDeletePrevSchoolId(null),
                    });
                }}
            />
        </div>
    );
}
