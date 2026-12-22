import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Option = { id: number; name_en: string; name_ar: string };
type DepartmentOption = Option & { code: string; is_academic_affairs: boolean };
type JobTitleOption = Option & { code: string; staff_type: string };
type RoleOption = { id: number; name: string; display_name_en: string; display_name_ar: string };

type Props = {
    suggestedEmployeeNumber: string;
    suggestedTeacherNumber: string;
    branches: Array<Option & { is_default?: boolean }>;
    defaultBranchId: number | null;
    departments: DepartmentOption[];
    academicDepartments: Option[];
    jobTitles: JobTitleOption[];
    availableRoles: RoleOption[];
};

export default function StaffCreate({
    suggestedEmployeeNumber,
    suggestedTeacherNumber,
    branches,
    defaultBranchId,
    departments,
    academicDepartments,
    jobTitles,
    availableRoles,
}: Props) {
    const { t, locale, localized } = useLocale();
    const defaultJobTitle = jobTitles.find((j) => j.staff_type === 'teacher') ?? jobTitles[0];

    const { data, setData, post, processing, errors } = useForm({
        employee_number: defaultJobTitle?.staff_type === 'teacher' ? suggestedTeacherNumber : suggestedEmployeeNumber,
        first_name: '',
        last_name: '',
        national_id: '',
        phone: '',
        personal_email: '',
        address: '',
        branch_id: String(defaultBranchId ?? branches[0]?.id ?? ''),
        school_department_id: '',
        academic_department_id: '',
        staff_category_id: defaultJobTitle ? String(defaultJobTitle.id) : '',
        hire_date: new Date().toISOString().slice(0, 10),
        activate_as_user: false,
        account_password: '',
        account_password_confirmation: '',
        account_role: defaultJobTitle?.staff_type === 'teacher' ? 'Teacher' : 'HR Officer',
    });

    const selectedJobTitle = jobTitles.find((j) => String(j.id) === data.staff_category_id);
    const selectedDepartment = departments.find((d) => String(d.id) === data.school_department_id);
    const showAcademicDepartment = Boolean(
        selectedDepartment &&
            (selectedDepartment.is_academic_affairs || selectedDepartment.name_en.toLowerCase().includes('academic')),
    );

    const handleJobTitleChange = (categoryId: string) => {
        const nextTitle = jobTitles.find((j) => String(j.id) === categoryId);
        const isTeacher = nextTitle?.staff_type === 'teacher';
        const nextNumber = isTeacher ? suggestedTeacherNumber : suggestedEmployeeNumber;

        setData((prev) => ({
            ...prev,
            staff_category_id: categoryId,
            employee_number:
                prev.employee_number === suggestedEmployeeNumber ||
                prev.employee_number === suggestedTeacherNumber ||
                prev.employee_number === ''
                    ? nextNumber
                    : prev.employee_number,
            account_role: isTeacher ? 'Teacher' : prev.account_role === 'Teacher' ? 'HR Officer' : prev.account_role,
        }));
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/staff');
    };

    useBreadcrumbs([
        { title: t('staff.directory.title'), href: '/staff' },
        { title: t('staff.create.title'), href: '/staff/create' },
    ]);

    return (
        <>
            <Head title={t('staff.create.title')} />
            <PageHeader title={t('staff.create.title')} description={t('staff.create.description')} />

            <form onSubmit={submit} className="mx-auto flex w-full max-w-4xl flex-col gap-6">
                <div className="grid gap-4 rounded-xl border bg-card p-5 md:grid-cols-2">
                    <FormField
                        label={locale === 'ar' ? 'المسمى الوظيفي' : 'Job Title'}
                        required
                        error={errors.staff_category_id}
                    >
                        <select
                            value={data.staff_category_id}
                            onChange={(e) => handleJobTitleChange(e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                            required
                        >
                            {jobTitles.map((jt) => (
                                <option key={jt.id} value={jt.id}>
                                    {localized(jt)}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField
                        label={t('staff.fields.employee_number')}
                        hint={
                            selectedJobTitle?.staff_type === 'teacher'
                                ? locale === 'ar'
                                    ? 'معرّف المعلمين يبدأ بـ Teach-'
                                    : 'Teachers use Teach-XXXX prefix'
                                : locale === 'ar'
                                  ? 'معرّف باقي الموظفين يبدأ بـ EMP-'
                                  : 'Other staff use EMP-XXXX prefix'
                        }
                        error={errors.employee_number}
                    >
                        <Input
                            value={data.employee_number}
                            onChange={(e) => setData('employee_number', e.target.value)}
                        />
                    </FormField>

                    <FormField label={locale === 'ar' ? 'الاسم الأول' : 'First Name'} required error={errors.first_name}>
                        <Input
                            value={data.first_name}
                            onChange={(e) => setData('first_name', e.target.value)}
                            placeholder={locale === 'ar' ? 'أدخل الاسم الأول (عربي أو إنجليزي)' : 'First name (Arabic or English)'}
                            required
                        />
                    </FormField>

                    <FormField label={locale === 'ar' ? 'اسم العائلة' : 'Last Name'} required error={errors.last_name}>
                        <Input
                            value={data.last_name}
                            onChange={(e) => setData('last_name', e.target.value)}
                            placeholder={locale === 'ar' ? 'أدخل اسم العائلة' : 'Last name'}
                            required
                        />
                    </FormField>

                    {branches.length > 1 && (
                        <FormField label={t('academic.offerings.branch')} required error={errors.branch_id}>
                            <select
                                value={data.branch_id}
                                onChange={(e) => setData('branch_id', e.target.value)}
                                className="h-9 rounded-md border bg-background px-3 text-sm"
                                required
                            >
                                {branches.map((b) => (
                                    <option key={b.id} value={b.id}>
                                        {localized(b)}
                                    </option>
                                ))}
                            </select>
                        </FormField>
                    )}

                    <FormField label={t('navigation.departments')} error={errors.school_department_id}>
                        <select
                            value={data.school_department_id}
                            onChange={(e) => setData('school_department_id', e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">{t('common.none')}</option>
                            {departments.map((d) => (
                                <option key={d.id} value={d.id}>
                                    {localized(d)}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    {showAcademicDepartment && (
                        <FormField
                            label={locale === 'ar' ? 'القسم الأكاديمي (المادة)' : 'Academic Department (Subject)'}
                            error={errors.academic_department_id}
                        >
                            <select
                                value={data.academic_department_id}
                                onChange={(e) => setData('academic_department_id', e.target.value)}
                                className="h-9 rounded-md border bg-background px-3 text-sm"
                            >
                                <option value="">{t('common.none')}</option>
                                {academicDepartments.map((d) => (
                                    <option key={d.id} value={d.id}>
                                        {localized(d)}
                                    </option>
                                ))}
                            </select>
                        </FormField>
                    )}

                    <FormField label={t('staff.fields.hire_date')} required error={errors.hire_date}>
                        <Input
                            type="date"
                            value={data.hire_date}
                            onChange={(e) => setData('hire_date', e.target.value)}
                            required
                        />
                    </FormField>

                    <FormField label={t('staff.fields.national_id')} error={errors.national_id}>
                        <Input value={data.national_id} onChange={(e) => setData('national_id', e.target.value)} />
                    </FormField>

                    <FormField label={t('common.phone')} error={errors.phone}>
                        <Input value={data.phone} onChange={(e) => setData('phone', e.target.value)} />
                    </FormField>

                    <FormField
                        label={t('staff.fields.personal_email')}
                        required={data.activate_as_user}
                        error={errors.personal_email}
                    >
                        <Input
                            type="email"
                            value={data.personal_email}
                            onChange={(e) => setData('personal_email', e.target.value)}
                            required={data.activate_as_user}
                        />
                    </FormField>
                </div>

                {/* Activate as User section */}
                <div className="flex flex-col gap-4 rounded-xl border bg-card p-5">
                    <label className="flex cursor-pointer items-center gap-3">
                        <input
                            type="checkbox"
                            checked={data.activate_as_user}
                            onChange={(e) => setData('activate_as_user', e.target.checked)}
                            className="size-4 rounded border-input accent-primary"
                        />
                        <div>
                            <div className="text-sm font-semibold">
                                {locale === 'ar' ? 'تفعيل الموظف كمستخدم للنظام' : 'Activate Employee as System User'}
                            </div>
                            <p className="text-xs text-muted-foreground">
                                {locale === 'ar'
                                    ? 'إنشاء حساب دخول بالبريد الإلكتروني وكلمة مرور (يُطلب تغييرها عند أول تسجيل دخول).'
                                    : 'Creates a login account using the email above and password below (must be changed on first login).'}
                            </p>
                        </div>
                    </label>

                    {data.activate_as_user && (
                        <div className="grid gap-4 border-t pt-4 md:grid-cols-3">
                            <FormField
                                label={locale === 'ar' ? 'كلمة المرور' : 'Password'}
                                required
                                error={errors.account_password}
                            >
                                <Input
                                    type="password"
                                    value={data.account_password}
                                    onChange={(e) => setData('account_password', e.target.value)}
                                    minLength={8}
                                    required
                                />
                            </FormField>
                            <FormField
                                label={locale === 'ar' ? 'تأكيد كلمة المرور' : 'Confirm Password'}
                                required
                                error={errors.account_password_confirmation}
                            >
                                <Input
                                    type="password"
                                    value={data.account_password_confirmation}
                                    onChange={(e) => setData('account_password_confirmation', e.target.value)}
                                    minLength={8}
                                    required
                                />
                            </FormField>
                            <FormField
                                label={locale === 'ar' ? 'الدور / الصلاحية' : 'User Role'}
                                error={errors.account_role}
                            >
                                <select
                                    value={data.account_role}
                                    onChange={(e) => setData('account_role', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    {availableRoles.map((r) => (
                                        <option key={r.id} value={r.name}>
                                            {locale === 'ar' ? r.display_name_ar : r.display_name_en}
                                        </option>
                                    ))}
                                </select>
                            </FormField>
                        </div>
                    )}
                </div>

                <div className="flex gap-3">
                    <Button type="submit" disabled={processing}>
                        {t('actions.create')}
                    </Button>
                    <Button asChild variant="outline">
                        <Link href="/staff">{t('actions.cancel')}</Link>
                    </Button>
                </div>
            </form>
        </>
    );
}
