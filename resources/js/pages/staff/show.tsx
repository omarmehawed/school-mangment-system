import { Head, Link, router, useForm } from '@inertiajs/react';
import { Camera, CheckCircle2, Plus, RefreshCw, Unlink, Upload, UserPlus } from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { DirectPermissionsPicker, type PermissionOptionItem } from '@/components/shared/direct-permissions-picker';
import { LtrText } from '@/components/shared/ltr-text';
import { OfficialPhotoUploadModal } from '@/components/shared/official-photo-upload-modal';
import { PageHeader } from '@/components/shared/page-header';
import { RolePermissionsInfoButton, type RoleWithPermissionsInfo } from '@/components/shared/role-permissions-info-modal';
import { StatusBadge } from '@/components/shared/status-badge';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type TabId =
    | 'overview'
    | 'employment'
    | 'branches'
    | 'qualifications'
    | 'experience'
    | 'certifications'
    | 'teaching'
    | 'availability'
    | 'contracts'
    | 'documents'
    | 'account'
    | 'activity';

type ContractRow = { id: number; contract_number: string; contract_type: string; status: string; start_date: string; end_date: string | null };
type DocumentRow = {
    id: number;
    category: string;
    title: string;
    original_filename: string;
    expires_at: string | null;
    document_type?: { name_en: string; name_ar: string; is_sensitive: boolean } | null;
};
type EmploymentRecordRow = {
    id: number;
    start_date: string;
    end_date: string | null;
    employment_status: string;
    job_position?: { name_en: string; name_ar: string } | null;
    employment_type?: { name_en: string; name_ar: string } | null;
    department?: { name_en: string; name_ar: string } | null;
};
type BranchAssignmentRow = {
    id: number;
    is_primary: boolean;
    effective_from: string;
    effective_to: string | null;
    status: string;
    branch?: { name_en: string; name_ar: string; code: string } | null;
};
type QualificationRow = {
    id: number;
    qualification_name: string;
    qualification_type: string;
    institution_name: string;
    field_of_study: string | null;
    graduation_date: string | null;
    verification_status: string;
};
type ExperienceRow = {
    id: number;
    organization_name: string;
    job_title: string;
    start_date: string;
    end_date: string | null;
    is_current: boolean;
};
type CertificationRow = {
    id: number;
    certificate_name: string;
    issuing_organization: string;
    issue_date: string | null;
    expiry_date: string | null;
    verification_status: string;
};
type SpecializationRow = {
    id: number;
    is_primary: boolean;
    experience_years: number | null;
    subject?: { name_en: string; name_ar: string; code: string } | null;
    grade_level?: { name_en: string; name_ar: string } | null;
    educational_stage?: { name_en: string; name_ar: string } | null;
};
type AvailabilityRow = {
    id: number;
    day_of_week: number;
    start_time: string;
    end_time: string;
    availability_type: string;
};

type Props = {
    staff: {
        id: number;
        employee_number: string;
        first_name_en: string | null;
        last_name_en: string | null;
        first_name_ar: string | null;
        last_name_ar: string | null;
        job_title_en: string;
        job_title_ar: string;
        staff_type: string;
        status: string;
        effective_status: string;
        hire_date: string;
        phone: string | null;
        personal_email: string | null;
        photo_url?: string | null;
        avatar_url?: string | null;
        national_id_masked: string | null;
        branch?: { name_en: string; name_ar: string } | null;
        department?: { name_en: string; name_ar: string } | null;
        user?: { id: number; name: string; username: string; email: string | null; status: string } | null;
        teacher_profile?: {
            id: number;
            teacher_code: string | null;
            academic_department_id: number | null;
            specialization_en: string | null;
            specialization_ar: string | null;
            years_of_experience: number;
            subject_specializations: SpecializationRow[];
            availability_rules: AvailabilityRow[];
        } | null;
        employment_records: EmploymentRecordRow[];
        branch_assignments: BranchAssignmentRow[];
        employee_qualifications: QualificationRow[];
        employee_experiences: ExperienceRow[];
        employee_certifications: CertificationRow[];
        contracts: ContractRow[];
        documents: DocumentRow[];
        activity_logs: { id: number; event_type: string; summary: string; created_at: string }[];
    };
    allowedTransitions: string[];
    unlinkedUsers: { id: number; name: string; username: string }[];
    availableRoles: RoleWithPermissionsInfo[];
    availablePermissions?: PermissionOptionItem[];
    subjects: { id: number; name_en: string; name_ar: string; code: string }[];
    branches: { id: number; name_en: string; name_ar: string; code: string }[];
    departments: { id: number; name_en: string; name_ar: string }[];
    jobPositions: { id: number; name_en: string; name_ar: string; code: string }[];
    employmentTypes: { id: number; name_en: string; name_ar: string; code: string }[];
    educationalStages: { id: number; name_en: string; name_ar: string; code: string }[];
    gradeLevels: { id: number; educational_stage_id: number; name_en: string; name_ar: string; code: string }[];
    documentTypes: { id: number; name_en: string; name_ar: string; code: string; requires_expiry_date: boolean; is_sensitive: boolean }[];
    employmentStatuses: string[];
    availabilityTypes: string[];
    contractTypes: string[];
    documentCategories: string[];
};

const DAY_KEYS = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'] as const;

export default function StaffShow({
    staff,
    allowedTransitions,
    unlinkedUsers,
    availableRoles,
    availablePermissions = [],
    subjects,
    branches,
    departments,
    jobPositions,
    employmentTypes,
    educationalStages,
    gradeLevels,
    documentTypes,
    employmentStatuses,
    availabilityTypes,
    contractTypes,
    documentCategories,
}: Props) {
    const { locale, t, localized, enumLabel, formatDate, formatDateTime } = useLocale();
    const [activeTab, setActiveTab] = useState<TabId>('overview');
    const [photoModalOpen, setPhotoModalOpen] = useState(false);
    const [statusModalOpen, setStatusModalOpen] = useState(false);
    const [statusBusy, setStatusBusy] = useState(false);
    const [statusTarget, setStatusTarget] = useState(allowedTransitions[0] ?? '');
    const [statusReason, setStatusReason] = useState('');
    const [linkUserId, setLinkUserId] = useState(String(unlinkedUsers[0]?.id ?? ''));

    const employmentDialog = useResourceDialog<EmploymentRecordRow>();
    const branchDialog = useResourceDialog<BranchAssignmentRow>();
    const qualDialog = useResourceDialog<QualificationRow>();
    const expDialog = useResourceDialog<ExperienceRow>();
    const certDialog = useResourceDialog<CertificationRow>();
    const specDialog = useResourceDialog<SpecializationRow>();
    const availDialog = useResourceDialog<AvailabilityRow>();
    const contractDialog = useResourceDialog<ContractRow>();
    const docDialog = useResourceDialog<DocumentRow>();
    const createAccountDialog = useResourceDialog<never>();

    const [replacingDoc, setReplacingDoc] = useState<DocumentRow | null>(null);
    const [terminatingContract, setTerminatingContract] = useState<ContractRow | null>(null);
    const [deletingDoc, setDeletingDoc] = useState<DocumentRow | null>(null);
    const [endingBranch, setEndingBranch] = useState<BranchAssignmentRow | null>(null);
    const [unlinkingAccount, setUnlinkingAccount] = useState(false);

    const employmentForm = useForm({
        job_position_id: String(jobPositions[0]?.id ?? ''),
        employment_type_id: String(employmentTypes[0]?.id ?? ''),
        school_department_id: '',
        start_date: new Date().toISOString().slice(0, 10),
        end_date: '',
        employment_status: 'active',
        notes: '',
    });

    const branchForm = useForm({
        branch_id: String(branches[0]?.id ?? ''),
        is_primary: false,
        effective_from: new Date().toISOString().slice(0, 10),
        effective_to: '',
        notes: '',
    });

    const qualForm = useForm({
        qualification_name: '',
        qualification_type: 'bachelor',
        institution_name: '',
        field_of_study: '',
        graduation_date: '',
    });

    const expForm = useForm({
        organization_name: '',
        job_title: '',
        start_date: '',
        end_date: '',
        is_current: false,
    });

    const certForm = useForm({
        certificate_name: '',
        issuing_organization: '',
        issue_date: '',
        expiry_date: '',
    });

    const specForm = useForm({
        subject_id: String(subjects[0]?.id ?? ''),
        educational_stage_id: '',
        grade_level_id: '',
        experience_years: 0,
        is_primary: false,
    });

    const availForm = useForm({
        day_of_week: 0,
        start_time: '08:00',
        end_time: '14:00',
        availability_type: 'available',
    });

    const accountForm = useForm({
        username: '',
        email: staff.personal_email ?? '',
        preferred_locale: locale,
        password: '',
        must_change_password: true,
        roles: [] as string[],
        direct_permissions: [] as string[],
    });

    const inheritedAccountPermissions = useMemo(() => {
        const set = new Set<string>();
        for (const r of availableRoles) {
            if (accountForm.data.roles.includes(r.name)) {
                for (const p of r.permissions ?? []) set.add(p);
            }
        }
        return Array.from(set);
    }, [availableRoles, accountForm.data.roles]);

    const contractForm = useForm({
        contract_number: `CTR-${staff.employee_number}-${staff.contracts.length + 1}`,
        contract_type: 'fixed_term',
        start_date: new Date().toISOString().slice(0, 10),
        end_date: '',
        status: 'active',
        working_hours_per_week: 40,
        terms_notes: '',
    });

    const docForm = useForm<{ document_type_id: string; category: string; title: string; file: File | null; expires_at: string }>({
        document_type_id: String(documentTypes[0]?.id ?? ''),
        category: 'qualification',
        title: '',
        file: null,
        expires_at: '',
    });

    const replaceDocForm = useForm<{ file: File | null }>({ file: null });

    const fullName =
        locale === 'ar'
            ? `${staff.first_name_ar ?? ''} ${staff.last_name_ar ?? ''}`.trim() || `${staff.first_name_en ?? ''} ${staff.last_name_en ?? ''}`.trim()
            : `${staff.first_name_en ?? ''} ${staff.last_name_en ?? ''}`.trim() || `${staff.first_name_ar ?? ''} ${staff.last_name_ar ?? ''}`.trim();

    useBreadcrumbs([
        { title: t('staff.directory.title'), href: '/staff' },
        { title: fullName, href: `/staff/${staff.id}` },
    ]);

    const tabs: { id: TabId; label: string }[] = [
        { id: 'overview', label: t('staff.tabs.overview') },
        { id: 'employment', label: t('staff.tabs.employment') },
        { id: 'branches', label: t('staff.tabs.branches') },
        { id: 'qualifications', label: t('staff.tabs.qualifications') },
        { id: 'experience', label: t('staff.tabs.experience') },
        { id: 'certifications', label: t('staff.tabs.certifications') },
        ...(staff.teacher_profile
            ? [
                  { id: 'teaching' as TabId, label: t('staff.tabs.teaching') },
                  { id: 'availability' as TabId, label: t('staff.tabs.availability') },
              ]
            : []),
        { id: 'contracts', label: t('staff.tabs.contracts') },
        { id: 'documents', label: t('staff.tabs.documents') },
        { id: 'account', label: t('staff.tabs.account') },
        { id: 'activity', label: t('staff.tabs.activity') },
    ];

    const submitStatus = (e: FormEvent) => {
        e.preventDefault();
        setStatusBusy(true);
        router.patch(
            `/staff/${staff.id}/status`,
            { status: statusTarget, reason: statusReason },
            {
                onSuccess: () => {
                    setStatusReason('');
                    setStatusModalOpen(false);
                },
                onFinish: () => setStatusBusy(false),
            },
        );
    };

    const submitLinkAccount = (e: FormEvent) => {
        e.preventDefault();
        router.post(`/staff/${staff.id}/link-account`, { user_id: linkUserId });
    };

    const submitCreateAccount = (e: FormEvent) => {
        e.preventDefault();
        accountForm.post(`/staff/${staff.id}/create-account`, {
            onSuccess: () => {
                accountForm.reset();
                createAccountDialog.close();
            },
        });
    };

    return (
        <>
            <Head title={fullName} />
            <div className="mb-4 flex flex-wrap items-center justify-between gap-4 rounded-xl border bg-white p-4">
                <div className="flex items-center gap-4">
                    <UserAvatar
                        src={staff.photo_url ?? staff.avatar_url}
                        name={fullName}
                        size="xl"
                        shape="square"
                        editable
                        onClick={() => setPhotoModalOpen(true)}
                    />
                    <div>
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-xl font-bold">{fullName}</h1>
                            <StatusBadge status={staff.effective_status} />
                        </div>
                        <p className="mt-0.5 text-sm text-muted-foreground">
                            {`${staff.employee_number} · ${localized(staff, 'job_title')} · ${localized(staff.branch)}`}
                        </p>
                    </div>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <Button type="button" size="sm" variant="outline" onClick={() => setPhotoModalOpen(true)}>
                        <Camera className="me-1.5 size-4" />
                        {locale === 'ar' ? 'تحديث الصورة' : 'Update Photo'}
                    </Button>
                    {allowedTransitions.length > 0 && (
                        <Button type="button" size="sm" variant="outline" onClick={() => setStatusModalOpen(true)}>
                            {locale === 'ar' ? 'تغيير الحالة' : 'Change Status'}
                        </Button>
                    )}
                    {!staff.user && (
                        <Button type="button" size="sm" onClick={() => createAccountDialog.openCreate()}>
                            {locale === 'ar' ? 'تفعيل حساب على السيستم' : 'Activate System Account'}
                        </Button>
                    )}
                    <Button asChild variant="outline" size="sm">
                        <Link href={`/staff/${staff.id}/edit`}>{t('actions.edit')}</Link>
                    </Button>
                </div>
            </div>

            <OfficialPhotoUploadModal
                open={photoModalOpen}
                onOpenChange={setPhotoModalOpen}
                uploadUrl={`/staff/${staff.id}/photo`}
                deleteUrl={`/staff/${staff.id}/photo`}
                currentPhotoUrl={staff.photo_url ?? staff.avatar_url}
                subjectName={fullName}
                canOverrideOffWhite
            />

            <div className="flex gap-2 overflow-x-auto whitespace-nowrap border-b pb-3">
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
                            <CardTitle>{t('staff.tabs.overview')}</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-3 text-sm sm:grid-cols-2">
                            <div>
                                <span className="text-muted-foreground">{t('staff.fields.employee_number')}:</span>{' '}
                                <LtrText className="font-mono">{staff.employee_number}</LtrText>
                            </div>
                            <div>
                                <span className="text-muted-foreground">{t('staff.fields.staff_type')}:</span>{' '}
                                <Badge variant="secondary">{enumLabel('staff_type', staff.staff_type)}</Badge>
                            </div>
                            <div>
                                <span className="text-muted-foreground">{t('academic.offerings.branch')}:</span> {localized(staff.branch)}
                            </div>
                            <div>
                                <span className="text-muted-foreground">{t('navigation.departments')}:</span> {localized(staff.department) || '—'}
                            </div>
                            <div>
                                <span className="text-muted-foreground">{t('staff.fields.hire_date')}:</span> {formatDate(staff.hire_date)}
                            </div>
                            <div>
                                <span className="text-muted-foreground">{t('common.phone')}:</span> <LtrText>{staff.phone ?? '—'}</LtrText>
                            </div>
                            <div>
                                <span className="text-muted-foreground">{t('staff.fields.personal_email')}:</span>{' '}
                                <LtrText>{staff.personal_email ?? '—'}</LtrText>
                            </div>
                            <div>
                                <span className="text-muted-foreground">{t('staff.fields.national_id')}:</span>{' '}
                                <LtrText className="font-mono">{staff.national_id_masked ?? '—'}</LtrText>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>{locale === 'ar' ? 'حساب السيستم والصلاحيات' : 'System Account'}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            {staff.user ? (
                                <>
                                    <Badge className="bg-emerald-600 text-white">
                                        {locale === 'ar' ? 'لديه حساب مفعل' : 'Active System Account'}
                                    </Badge>
                                    <div>
                                        <span className="text-muted-foreground">{locale === 'ar' ? 'اسم المستخدم:' : 'Username:'}</span>{' '}
                                        <LtrText className="font-mono font-medium">@{staff.user.username}</LtrText>
                                    </div>
                                    <Button asChild size="sm" variant="outline" className="w-full">
                                        <Link href={`/admin/users/${staff.user.id}`}>
                                            {locale === 'ar' ? 'فتح حساب المستخدم والصلاحيات' : 'Open User Account & Permissions'}
                                        </Link>
                                    </Button>
                                </>
                            ) : (
                                <>
                                    <Badge variant="secondary">
                                        {locale === 'ar' ? 'بدون حساب على السيستم' : 'No System Account'}
                                    </Badge>
                                    <p className="text-xs text-muted-foreground">
                                        {locale === 'ar'
                                            ? 'هذا الموظف مسجل في شؤون العاملين فقط ولم يُفعّل له حساب دخول بعد.'
                                            : 'This employee is recorded in HR only and does not have a platform login yet.'}
                                    </p>
                                    <Button size="sm" className="w-full" onClick={() => createAccountDialog.openCreate()}>
                                        {locale === 'ar' ? 'تفعيل حساب على السيستم' : 'Activate System Account'}
                                    </Button>
                                </>
                            )}
                        </CardContent>
                    </Card>
                </div>
            )}

            <FormDialog
                open={statusModalOpen}
                onOpenChange={setStatusModalOpen}
                title={locale === 'ar' ? 'تغيير حالة الموظف' : 'Change Staff Status'}
                submitLabel={t('actions.update')}
                processing={statusBusy}
                onSubmit={submitStatus}
            >
                <div className="space-y-3">
                    <FormField label={t('common.status')} required>
                        <select
                            value={statusTarget}
                            onChange={(e) => setStatusTarget(e.target.value)}
                            className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                        >
                            {allowedTransitions.map((s) => (
                                <option key={s} value={s}>
                                    {enumLabel('staff_status', s)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('staff.fields.status_reason')} required>
                        <Input value={statusReason} onChange={(e) => setStatusReason(e.target.value)} required />
                    </FormField>
                </div>
            </FormDialog>

            {activeTab === 'employment' && (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <CardTitle>{t('staff.tabs.employment')}</CardTitle>
                        <Button size="sm" onClick={() => employmentDialog.openCreate()} disabled={jobPositions.length === 0}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('staff.employment.create')}
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {staff.employment_records.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            staff.employment_records.map((rec) => (
                                <div key={rec.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                    <div>
                                        <div className="font-medium">
                                            {localized(rec.job_position)} · {localized(rec.employment_type)}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {localized(rec.department) || '—'} · {formatDate(rec.start_date)}
                                            {rec.end_date ? ` → ${formatDate(rec.end_date)}` : ''}
                                        </div>
                                    </div>
                                    <Badge variant="outline">{enumLabel('employment_status', rec.employment_status)}</Badge>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'branches' && (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <CardTitle>{t('staff.tabs.branches')}</CardTitle>
                        <Button size="sm" onClick={() => branchDialog.openCreate()}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('staff.branches.create')}
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {staff.branch_assignments.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            staff.branch_assignments.map((ba) => (
                                <div key={ba.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                    <div>
                                        <div className="flex items-center gap-2 font-medium">
                                            <span>{localized(ba.branch)}</span>
                                            {ba.is_primary && <Badge>{t('staff.branches.primary')}</Badge>}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {formatDate(ba.effective_from)} {ba.effective_to ? `→ ${formatDate(ba.effective_to)}` : ''}
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <StatusBadge status={ba.status} />
                                        {ba.status === 'active' && (
                                            <Button size="sm" variant="outline" onClick={() => setEndingBranch(ba)}>
                                                {t('staff.branches.end')}
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'qualifications' && (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <CardTitle>{t('staff.tabs.qualifications')}</CardTitle>
                        <Button size="sm" onClick={() => qualDialog.openCreate()}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('staff.qualifications.create')}
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {staff.employee_qualifications.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            staff.employee_qualifications.map((q) => (
                                <div key={q.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                    <div>
                                        <div className="font-medium">
                                            {q.qualification_name} ({q.qualification_type})
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {q.institution_name}
                                            {q.field_of_study ? ` · ${q.field_of_study}` : ''}
                                            {q.graduation_date ? ` · ${formatDate(q.graduation_date)}` : ''}
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <Badge variant="outline">{enumLabel('verification_status', q.verification_status)}</Badge>
                                        {q.verification_status !== 'verified' && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    router.patch(`/staff/qualifications/${q.id}/verify`, { verification_status: 'verified' })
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

            {activeTab === 'experience' && (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <CardTitle>{t('staff.tabs.experience')}</CardTitle>
                        <Button size="sm" onClick={() => expDialog.openCreate()}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('staff.experiences.create')}
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {staff.employee_experiences.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            staff.employee_experiences.map((exp) => (
                                <div key={exp.id} className="rounded border p-3">
                                    <div className="font-medium">
                                        {exp.job_title} — {exp.organization_name}
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {formatDate(exp.start_date)} {exp.end_date ? `→ ${formatDate(exp.end_date)}` : ''}
                                    </div>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'certifications' && (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <CardTitle>{t('staff.tabs.certifications')}</CardTitle>
                        <Button size="sm" onClick={() => certDialog.openCreate()}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('staff.certifications.create')}
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {staff.employee_certifications.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            staff.employee_certifications.map((cert) => (
                                <div key={cert.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                    <div>
                                        <div className="font-medium">{cert.certificate_name}</div>
                                        <div className="text-xs text-muted-foreground">
                                            {cert.issuing_organization}
                                            {cert.expiry_date ? ` · ${t('staff.documents.expires_at')}: ${formatDate(cert.expiry_date)}` : ''}
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <Badge variant="outline">{enumLabel('verification_status', cert.verification_status)}</Badge>
                                        {cert.verification_status !== 'verified' && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    router.patch(`/staff/certifications/${cert.id}/verify`, { verification_status: 'verified' })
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

            {activeTab === 'teaching' && staff.teacher_profile && (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <CardTitle>{t('staff.specializations.title')}</CardTitle>
                        <Button size="sm" onClick={() => specDialog.openCreate()}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('staff.specializations.create')}
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {staff.teacher_profile.subject_specializations.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            staff.teacher_profile.subject_specializations.map((sp) => (
                                <div key={sp.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="font-medium">{localized(sp.subject)}</span>
                                        {sp.educational_stage && <Badge variant="outline">{localized(sp.educational_stage)}</Badge>}
                                        {sp.grade_level && <Badge variant="secondary">{localized(sp.grade_level)}</Badge>}
                                    </div>
                                    <Button size="sm" variant="destructive" onClick={() => router.delete(`/staff/specializations/${sp.id}`)}>
                                        {t('actions.delete')}
                                    </Button>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'availability' && staff.teacher_profile && (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <CardTitle>{t('staff.availability.title')}</CardTitle>
                        <Button size="sm" onClick={() => availDialog.openCreate()}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('staff.availability.create')}
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {staff.teacher_profile.availability_rules.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            staff.teacher_profile.availability_rules.map((rule) => (
                                <div key={rule.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="font-medium">{t(`days.${DAY_KEYS[rule.day_of_week] ?? 'sunday'}`)}</span>
                                        <LtrText className="font-mono text-xs">
                                            {rule.start_time.slice(0, 5)} – {rule.end_time.slice(0, 5)}
                                        </LtrText>
                                        <Badge variant="outline">{enumLabel('availability_type', rule.availability_type)}</Badge>
                                    </div>
                                    <Button size="sm" variant="destructive" onClick={() => router.delete(`/staff/availability/${rule.id}`)}>
                                        {t('actions.delete')}
                                    </Button>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'contracts' && (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <CardTitle>{t('staff.tabs.contracts')}</CardTitle>
                        <Button size="sm" onClick={() => contractDialog.openCreate()}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('staff.contracts.create')}
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {staff.contracts.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            staff.contracts.map((c) => (
                                <div key={c.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                    <div>
                                        <div className="font-medium">
                                            <LtrText>{c.contract_number}</LtrText> · {enumLabel('contract_type', c.contract_type)}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {formatDate(c.start_date)} {c.end_date ? `→ ${formatDate(c.end_date)}` : ''}
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <StatusBadge status={c.status} />
                                        {c.status === 'active' && (
                                            <Button size="sm" variant="destructive" onClick={() => setTerminatingContract(c)}>
                                                {t('staff.contracts.terminate')}
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'documents' && (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <CardTitle>{t('staff.tabs.documents')}</CardTitle>
                        <Button size="sm" onClick={() => docDialog.openCreate()}>
                            <Upload className="me-1.5 h-4 w-4" />
                            {t('staff.documents.upload')}
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {staff.documents.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            staff.documents.map((doc) => (
                                <div key={doc.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                    <div>
                                        <div className="font-medium">{doc.title}</div>
                                        <div className="text-xs text-muted-foreground">
                                            {doc.document_type ? localized(doc.document_type) : enumLabel('document_category', doc.category)} ·{' '}
                                            {doc.original_filename}
                                        </div>
                                    </div>
                                    <div className="flex flex-wrap gap-2">
                                        <Button asChild size="sm" variant="outline">
                                            <a href={`/staff/documents/${doc.id}/download`}>{t('staff.documents.download')}</a>
                                        </Button>
                                        <Button size="sm" variant="outline" onClick={() => setReplacingDoc(doc)}>
                                            <RefreshCw className="me-1 h-3.5 w-3.5" />
                                            {t('staff.documents.replace')}
                                        </Button>
                                        <Button size="sm" variant="destructive" onClick={() => setDeletingDoc(doc)}>
                                            {t('actions.delete')}
                                        </Button>
                                    </div>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'account' && (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between gap-2">
                        <CardTitle>{t('staff.account.linked')}</CardTitle>
                        {staff.user ? (
                            <Button size="sm" variant="destructive" onClick={() => setUnlinkingAccount(true)}>
                                <Unlink className="me-1.5 h-4 w-4" />
                                {t('staff.account.unlink')}
                            </Button>
                        ) : (
                            <Button size="sm" onClick={() => createAccountDialog.openCreate()}>
                                <UserPlus className="me-1.5 h-4 w-4" />
                                {t('staff.account.create_new')}
                            </Button>
                        )}
                    </CardHeader>
                    <CardContent className="space-y-3 text-sm">
                        {staff.user ? (
                            <>
                                <div>
                                    <strong>{staff.user.name}</strong> (<LtrText>@{staff.user.username}</LtrText>)
                                </div>
                                <StatusBadge status={staff.user.status} />
                            </>
                        ) : (
                            <form onSubmit={submitLinkAccount} className="max-w-md space-y-3">
                                <p className="text-muted-foreground">{t('staff.account.not_linked')}</p>
                                <select
                                    value={linkUserId}
                                    onChange={(e) => setLinkUserId(e.target.value)}
                                    className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                                >
                                    {unlinkedUsers.map((u) => (
                                        <option key={u.id} value={u.id}>
                                            {u.name} (@{u.username})
                                        </option>
                                    ))}
                                </select>
                                <Button type="submit" disabled={!linkUserId}>
                                    {t('staff.account.link_existing')}
                                </Button>
                            </form>
                        )}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'activity' && (
                <Card>
                    <CardHeader>
                        <CardTitle>{t('staff.tabs.activity')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {staff.activity_logs.length === 0 ? (
                            <p className="text-muted-foreground">{t('common.no_data')}</p>
                        ) : (
                            staff.activity_logs.map((log) => (
                                <div key={log.id} className="flex items-center justify-between rounded border p-2">
                                    <span className="font-medium">{log.summary}</span>
                                    <span className="text-xs text-muted-foreground">{formatDateTime(log.created_at)}</span>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {/* Modals */}
            <FormDialog
                open={employmentDialog.isOpen}
                onOpenChange={employmentDialog.setOpen}
                title={t('staff.employment.create')}
                submitLabel={t('actions.create')}
                processing={employmentForm.processing}
                isDirty={employmentForm.isDirty}
                onSubmit={(e) => {
                    e.preventDefault();
                    employmentForm.post(`/staff/${staff.id}/employment-records`, { onSuccess: () => employmentDialog.close() });
                }}
            >
                <FormField label={t('staff.employment.position')} required error={employmentForm.errors.job_position_id}>
                    <select
                        value={employmentForm.data.job_position_id}
                        onChange={(e) => employmentForm.setData('job_position_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {jobPositions.map((p) => (
                            <option key={p.id} value={p.id}>
                                {localized(p)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('staff.employment.type')} required error={employmentForm.errors.employment_type_id}>
                    <select
                        value={employmentForm.data.employment_type_id}
                        onChange={(e) => employmentForm.setData('employment_type_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {employmentTypes.map((et) => (
                            <option key={et.id} value={et.id}>
                                {localized(et)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('navigation.departments')}>
                    <select
                        value={employmentForm.data.school_department_id}
                        onChange={(e) => employmentForm.setData('school_department_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">—</option>
                        {departments.map((d) => (
                            <option key={d.id} value={d.id}>
                                {localized(d)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('common.start_date')} required error={employmentForm.errors.start_date}>
                        <Input type="date" value={employmentForm.data.start_date} onChange={(e) => employmentForm.setData('start_date', e.target.value)} required />
                    </FormField>
                    <FormField label={t('common.end_date')} error={employmentForm.errors.end_date}>
                        <Input type="date" value={employmentForm.data.end_date} onChange={(e) => employmentForm.setData('end_date', e.target.value)} />
                    </FormField>
                </div>
                <FormField label={t('common.status')} required error={employmentForm.errors.employment_status}>
                    <select
                        value={employmentForm.data.employment_status}
                        onChange={(e) => employmentForm.setData('employment_status', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {employmentStatuses.map((s) => (
                            <option key={s} value={s}>
                                {enumLabel('employment_status', s)}
                            </option>
                        ))}
                    </select>
                </FormField>
            </FormDialog>

            <FormDialog
                open={branchDialog.isOpen}
                onOpenChange={branchDialog.setOpen}
                title={t('staff.branches.create')}
                submitLabel={t('actions.create')}
                processing={branchForm.processing}
                isDirty={branchForm.isDirty}
                onSubmit={(e) => {
                    e.preventDefault();
                    branchForm.post(`/staff/${staff.id}/branch-assignments`, { onSuccess: () => branchDialog.close() });
                }}
            >
                <FormField label={t('academic.offerings.branch')} required error={branchForm.errors.branch_id}>
                    <select
                        value={branchForm.data.branch_id}
                        onChange={(e) => branchForm.setData('branch_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {branches.map((b) => (
                            <option key={b.id} value={b.id}>
                                {localized(b)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('common.effective_from')} required error={branchForm.errors.effective_from}>
                        <Input type="date" value={branchForm.data.effective_from} onChange={(e) => branchForm.setData('effective_from', e.target.value)} required />
                    </FormField>
                    <FormField label={t('common.end_date')} error={branchForm.errors.effective_to}>
                        <Input type="date" value={branchForm.data.effective_to} onChange={(e) => branchForm.setData('effective_to', e.target.value)} />
                    </FormField>
                </div>
                <label className="flex items-center gap-2 text-xs">
                    <input type="checkbox" checked={branchForm.data.is_primary} onChange={(e) => branchForm.setData('is_primary', e.target.checked)} />
                    <span>{t('staff.branches.primary')}</span>
                </label>
            </FormDialog>

            <FormDialog
                open={qualDialog.isOpen}
                onOpenChange={qualDialog.setOpen}
                title={t('staff.qualifications.create')}
                submitLabel={t('actions.create')}
                processing={qualForm.processing}
                isDirty={qualForm.isDirty}
                onSubmit={(e) => {
                    e.preventDefault();
                    qualForm.post(`/staff/${staff.id}/employee-qualifications`, {
                        onSuccess: () => {
                            qualForm.reset();
                            qualDialog.close();
                        },
                    });
                }}
            >
                <FormField label={t('staff.qualifications.name')} required error={qualForm.errors.qualification_name}>
                    <Input value={qualForm.data.qualification_name} onChange={(e) => qualForm.setData('qualification_name', e.target.value)} required />
                </FormField>
                <FormField label={t('staff.qualifications.type')} required error={qualForm.errors.qualification_type}>
                    <Input value={qualForm.data.qualification_type} onChange={(e) => qualForm.setData('qualification_type', e.target.value)} required />
                </FormField>
                <FormField label={t('staff.qualifications.institution')} required error={qualForm.errors.institution_name}>
                    <Input value={qualForm.data.institution_name} onChange={(e) => qualForm.setData('institution_name', e.target.value)} required />
                </FormField>
                <FormField label={t('staff.qualifications.field')}>
                    <Input value={qualForm.data.field_of_study} onChange={(e) => qualForm.setData('field_of_study', e.target.value)} />
                </FormField>
                <FormField label={t('common.end_date')}>
                    <Input type="date" value={qualForm.data.graduation_date} onChange={(e) => qualForm.setData('graduation_date', e.target.value)} />
                </FormField>
            </FormDialog>

            <FormDialog
                open={expDialog.isOpen}
                onOpenChange={expDialog.setOpen}
                title={t('staff.experiences.create')}
                submitLabel={t('actions.create')}
                processing={expForm.processing}
                isDirty={expForm.isDirty}
                onSubmit={(e) => {
                    e.preventDefault();
                    expForm.post(`/staff/${staff.id}/employee-experiences`, {
                        onSuccess: () => {
                            expForm.reset();
                            expDialog.close();
                        },
                    });
                }}
            >
                <FormField label={t('staff.experiences.organization')} required error={expForm.errors.organization_name}>
                    <Input value={expForm.data.organization_name} onChange={(e) => expForm.setData('organization_name', e.target.value)} required />
                </FormField>
                <FormField label={t('staff.experiences.job_title')} required error={expForm.errors.job_title}>
                    <Input value={expForm.data.job_title} onChange={(e) => expForm.setData('job_title', e.target.value)} required />
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('common.start_date')} required error={expForm.errors.start_date}>
                        <Input type="date" value={expForm.data.start_date} onChange={(e) => expForm.setData('start_date', e.target.value)} required />
                    </FormField>
                    <FormField label={t('common.end_date')} error={expForm.errors.end_date}>
                        <Input type="date" value={expForm.data.end_date} onChange={(e) => expForm.setData('end_date', e.target.value)} />
                    </FormField>
                </div>
            </FormDialog>

            <FormDialog
                open={certDialog.isOpen}
                onOpenChange={certDialog.setOpen}
                title={t('staff.certifications.create')}
                submitLabel={t('actions.create')}
                processing={certForm.processing}
                isDirty={certForm.isDirty}
                onSubmit={(e) => {
                    e.preventDefault();
                    certForm.post(`/staff/${staff.id}/employee-certifications`, {
                        onSuccess: () => {
                            certForm.reset();
                            certDialog.close();
                        },
                    });
                }}
            >
                <FormField label={t('staff.certifications.name')} required error={certForm.errors.certificate_name}>
                    <Input value={certForm.data.certificate_name} onChange={(e) => certForm.setData('certificate_name', e.target.value)} required />
                </FormField>
                <FormField label={t('staff.certifications.issuer')} required error={certForm.errors.issuing_organization}>
                    <Input value={certForm.data.issuing_organization} onChange={(e) => certForm.setData('issuing_organization', e.target.value)} required />
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('common.start_date')}>
                        <Input type="date" value={certForm.data.issue_date} onChange={(e) => certForm.setData('issue_date', e.target.value)} />
                    </FormField>
                    <FormField label={t('staff.documents.expires_at')} error={certForm.errors.expiry_date}>
                        <Input type="date" value={certForm.data.expiry_date} onChange={(e) => certForm.setData('expiry_date', e.target.value)} />
                    </FormField>
                </div>
            </FormDialog>

            <FormDialog
                open={specDialog.isOpen}
                onOpenChange={specDialog.setOpen}
                title={t('staff.specializations.create')}
                submitLabel={t('actions.create')}
                processing={specForm.processing}
                isDirty={specForm.isDirty}
                onSubmit={(e) => {
                    e.preventDefault();
                    specForm.post(`/staff/${staff.id}/specializations`, { onSuccess: () => specDialog.close() });
                }}
            >
                <FormField label={t('academic.offerings.subject')} required error={specForm.errors.subject_id}>
                    <select
                        value={specForm.data.subject_id}
                        onChange={(e) => specForm.setData('subject_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {subjects.map((s) => (
                            <option key={s.id} value={s.id}>
                                {localized(s)} ({s.code})
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('navigation.educational_stages')}>
                    <select
                        value={specForm.data.educational_stage_id}
                        onChange={(e) => specForm.setData('educational_stage_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">—</option>
                        {educationalStages.map((st) => (
                            <option key={st.id} value={st.id}>
                                {localized(st)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('navigation.grade_levels')} error={specForm.errors.grade_level_id}>
                    <select
                        value={specForm.data.grade_level_id}
                        onChange={(e) => specForm.setData('grade_level_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">—</option>
                        {gradeLevels.map((gl) => (
                            <option key={gl.id} value={gl.id}>
                                {localized(gl)}
                            </option>
                        ))}
                    </select>
                </FormField>
            </FormDialog>

            <FormDialog
                open={availDialog.isOpen}
                onOpenChange={availDialog.setOpen}
                title={t('staff.availability.create')}
                submitLabel={t('actions.create')}
                processing={availForm.processing}
                isDirty={availForm.isDirty}
                onSubmit={(e) => {
                    e.preventDefault();
                    availForm.post(`/staff/${staff.id}/availability`, { onSuccess: () => availDialog.close() });
                }}
            >
                <FormField label={t('staff.availability.day')} required>
                    <select
                        value={availForm.data.day_of_week}
                        onChange={(e) => availForm.setData('day_of_week', Number(e.target.value))}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {DAY_KEYS.map((day, idx) => (
                            <option key={day} value={idx}>
                                {t(`days.${day}`)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('staff.availability.start_time')} required error={availForm.errors.start_time}>
                        <Input type="time" value={availForm.data.start_time} onChange={(e) => availForm.setData('start_time', e.target.value)} required />
                    </FormField>
                    <FormField label={t('staff.availability.end_time')} required error={availForm.errors.end_time}>
                        <Input type="time" value={availForm.data.end_time} onChange={(e) => availForm.setData('end_time', e.target.value)} required />
                    </FormField>
                </div>
                <FormField label={t('staff.availability.type')} required>
                    <select
                        value={availForm.data.availability_type}
                        onChange={(e) => availForm.setData('availability_type', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {availabilityTypes.map((at) => (
                            <option key={at} value={at}>
                                {enumLabel('availability_type', at)}
                            </option>
                        ))}
                    </select>
                </FormField>
            </FormDialog>

            <FormDialog
                open={contractDialog.isOpen}
                onOpenChange={contractDialog.setOpen}
                title={t('staff.contracts.create')}
                submitLabel={t('actions.create')}
                processing={contractForm.processing}
                isDirty={contractForm.isDirty}
                onSubmit={(e) => {
                    e.preventDefault();
                    contractForm.post(`/staff/${staff.id}/contracts`, { onSuccess: () => contractDialog.close() });
                }}
            >
                <FormField label={t('staff.contracts.number')} required error={contractForm.errors.contract_number}>
                    <Input value={contractForm.data.contract_number} onChange={(e) => contractForm.setData('contract_number', e.target.value)} required />
                </FormField>
                <FormField label={t('staff.contracts.type')} required>
                    <select
                        value={contractForm.data.contract_type}
                        onChange={(e) => contractForm.setData('contract_type', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {contractTypes.map((ct) => (
                            <option key={ct} value={ct}>
                                {enumLabel('contract_type', ct)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('common.start_date')} required>
                        <Input type="date" value={contractForm.data.start_date} onChange={(e) => contractForm.setData('start_date', e.target.value)} required />
                    </FormField>
                    <FormField label={t('common.end_date')}>
                        <Input type="date" value={contractForm.data.end_date} onChange={(e) => contractForm.setData('end_date', e.target.value)} />
                    </FormField>
                </div>
            </FormDialog>

            <FormDialog
                open={docDialog.isOpen}
                onOpenChange={docDialog.setOpen}
                title={t('staff.documents.upload')}
                submitLabel={t('actions.create')}
                processing={docForm.processing}
                isDirty={docForm.isDirty}
                onSubmit={(e) => {
                    e.preventDefault();
                    docForm.post(`/staff/${staff.id}/documents`, {
                        forceFormData: true,
                        onSuccess: () => {
                            docForm.reset('title', 'file', 'expires_at');
                            docDialog.close();
                        },
                    });
                }}
            >
                {documentTypes.length > 0 && (
                    <FormField label={t('staff.documents.document_type')}>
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
                )}
                <FormField label={t('staff.documents.category')} required>
                    <select
                        value={docForm.data.category}
                        onChange={(e) => docForm.setData('category', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {documentCategories.map((c) => (
                            <option key={c} value={c}>
                                {enumLabel('document_category', c)}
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
                <FormField label={t('staff.documents.expires_at')} error={docForm.errors.expires_at}>
                    <Input type="date" value={docForm.data.expires_at} onChange={(e) => docForm.setData('expires_at', e.target.value)} />
                </FormField>
            </FormDialog>

            <FormDialog
                open={replacingDoc !== null}
                onOpenChange={(open) => {
                    if (!open) setReplacingDoc(null);
                }}
                title={t('staff.documents.replace')}
                description={replacingDoc?.title}
                submitLabel={t('staff.documents.replace')}
                size="sm"
                processing={replaceDocForm.processing}
                isDirty={replaceDocForm.isDirty}
                onSubmit={(e) => {
                    e.preventDefault();
                    if (!replacingDoc) return;
                    replaceDocForm.post(`/staff/documents/${replacingDoc.id}/replace`, {
                        forceFormData: true,
                        onSuccess: () => {
                            replaceDocForm.reset();
                            setReplacingDoc(null);
                        },
                    });
                }}
            >
                <FormField label={t('common.upload_file')} required error={replaceDocForm.errors.file}>
                    <Input type="file" onChange={(e) => replaceDocForm.setData('file', e.target.files?.[0] ?? null)} required />
                </FormField>
            </FormDialog>

            <FormDialog
                open={createAccountDialog.isOpen}
                onOpenChange={createAccountDialog.setOpen}
                title={t('staff.account.create_new')}
                submitLabel={t('staff.account.create_new')}
                processing={accountForm.processing}
                isDirty={accountForm.isDirty}
                onSubmit={submitCreateAccount}
            >
                <FormField label={t('users.username')} required error={accountForm.errors.username}>
                    <Input value={accountForm.data.username} onChange={(e) => accountForm.setData('username', e.target.value)} required />
                </FormField>
                <FormField label={t('common.email')} error={accountForm.errors.email}>
                    <Input type="email" value={accountForm.data.email} onChange={(e) => accountForm.setData('email', e.target.value)} />
                </FormField>
                <FormField label={t('users.initial_password')} required error={accountForm.errors.password}>
                    <Input type="password" value={accountForm.data.password} onChange={(e) => accountForm.setData('password', e.target.value)} required />
                </FormField>
                <div className="space-y-2">
                    <p className="text-xs font-medium text-foreground">{locale === 'ar' ? 'الأدوار' : 'Roles'}</p>
                    <div className="grid grid-cols-1 gap-1.5 sm:grid-cols-2 text-xs">
                        {availableRoles.map((r) => (
                            <div key={r.id} className="flex items-center justify-between gap-1.5 rounded-md border px-2.5 py-1.5">
                                <label className="flex min-w-0 flex-1 cursor-pointer items-center gap-1.5">
                                    <input
                                        type="checkbox"
                                        checked={accountForm.data.roles.includes(r.name)}
                                        onChange={() =>
                                            accountForm.setData(
                                                'roles',
                                                accountForm.data.roles.includes(r.name)
                                                    ? accountForm.data.roles.filter((x) => x !== r.name)
                                                    : [...accountForm.data.roles, r.name],
                                            )
                                        }
                                    />
                                    <span className="truncate">{localized(r, 'display_name') || r.name}</span>
                                </label>
                                <RolePermissionsInfoButton role={r} availablePermissions={availablePermissions} />
                            </div>
                        ))}
                    </div>
                </div>
                {availablePermissions.length > 0 && (
                    <div className="space-y-2 border-t pt-3">
                        <p className="text-xs font-medium text-foreground">
                            {locale === 'ar' ? 'صلاحيات إضافية خارج الدور (اختياري)' : 'External / Direct Extra Permissions (Optional)'}
                        </p>
                        <DirectPermissionsPicker
                            permissions={availablePermissions}
                            inheritedPermissions={inheritedAccountPermissions}
                            directPermissions={accountForm.data.direct_permissions}
                            onChange={(next) => accountForm.setData('direct_permissions', next)}
                        />
                    </div>
                )}
            </FormDialog>

            <ConfirmDialog
                open={terminatingContract !== null}
                onOpenChange={(open) => {
                    if (!open) setTerminatingContract(null);
                }}
                title={t('staff.contracts.terminate')}
                description={terminatingContract?.contract_number ?? ''}
                confirmLabel={t('staff.contracts.terminate')}
                destructive
                onConfirm={() => {
                    if (!terminatingContract) return;
                    router.patch(`/staff/contracts/${terminatingContract.id}/terminate`, {}, { onFinish: () => setTerminatingContract(null) });
                }}
            />

            <ConfirmDialog
                open={deletingDoc !== null}
                onOpenChange={(open) => {
                    if (!open) setDeletingDoc(null);
                }}
                title={t('actions.delete')}
                description={deletingDoc?.title ?? ''}
                confirmLabel={t('actions.delete')}
                destructive
                onConfirm={() => {
                    if (!deletingDoc) return;
                    router.delete(`/staff/documents/${deletingDoc.id}`, { onFinish: () => setDeletingDoc(null) });
                }}
            />

            <ConfirmDialog
                open={endingBranch !== null}
                onOpenChange={(open) => {
                    if (!open) setEndingBranch(null);
                }}
                title={t('staff.branches.end')}
                description={endingBranch ? localized(endingBranch.branch) : ''}
                confirmLabel={t('staff.branches.end')}
                destructive
                onConfirm={() => {
                    if (!endingBranch) return;
                    router.patch(`/staff/branch-assignments/${endingBranch.id}/end`, {}, { onFinish: () => setEndingBranch(null) });
                }}
            />

            <ConfirmDialog
                open={unlinkingAccount}
                onOpenChange={setUnlinkingAccount}
                title={t('staff.account.unlink')}
                description={staff.user ? `@${staff.user.username}` : ''}
                confirmLabel={t('staff.account.unlink')}
                destructive
                onConfirm={() => router.delete(`/staff/${staff.id}/unlink-account`, { onFinish: () => setUnlinkingAccount(false) })}
            />
        </>
    );
}
