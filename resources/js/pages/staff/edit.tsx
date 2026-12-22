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

type StaffModel = {
    id: number;
    employee_number: string;
    first_name: string | null;
    last_name: string | null;
    first_name_en: string | null;
    last_name_en: string | null;
    first_name_ar: string | null;
    last_name_ar: string | null;
    phone: string | null;
    personal_email: string | null;
    address: string | null;
    branch_id: number;
    school_department_id: number | null;
    staff_category_id: number | null;
    staff_type: string;
    hire_date: string;
    teacher_profile?: { academic_department_id: number | null } | null;
};

type Props = {
    staff: StaffModel;
    branches: Option[];
    departments: DepartmentOption[];
    academicDepartments: Option[];
    jobTitles: JobTitleOption[];
};

export default function StaffEdit({ staff, branches, departments, academicDepartments, jobTitles }: Props) {
    const { t, locale, localized } = useLocale();
    const { data, setData, put, processing, errors } = useForm({
        first_name: staff.first_name ?? staff.first_name_en ?? staff.first_name_ar ?? '',
        last_name: staff.last_name ?? staff.last_name_en ?? staff.last_name_ar ?? '',
        phone: staff.phone ?? '',
        personal_email: staff.personal_email ?? '',
        address: staff.address ?? '',
        branch_id: String(staff.branch_id),
        school_department_id: staff.school_department_id ? String(staff.school_department_id) : '',
        academic_department_id: staff.teacher_profile?.academic_department_id
            ? String(staff.teacher_profile.academic_department_id)
            : '',
        staff_category_id: staff.staff_category_id
            ? String(staff.staff_category_id)
            : String(jobTitles.find((j) => j.staff_type === staff.staff_type)?.id ?? ''),
        hire_date: String(staff.hire_date).slice(0, 10),
    });

    const selectedDepartment = departments.find((d) => String(d.id) === data.school_department_id);
    const showAcademicDepartment = Boolean(
        selectedDepartment &&
            (selectedDepartment.is_academic_affairs || selectedDepartment.name_en.toLowerCase().includes('academic')),
    );

    const submit = (e: FormEvent) => {
        e.preventDefault();
        put(`/staff/${staff.id}`);
    };

    useBreadcrumbs([
        { title: t('staff.directory.title'), href: '/staff' },
        { title: staff.employee_number, href: `/staff/${staff.id}` },
        { title: t('actions.edit'), href: `/staff/${staff.id}/edit` },
    ]);

    return (
        <>
            <Head title={`${t('staff.edit.title')} — ${staff.employee_number}`} />
            <PageHeader title={t('staff.edit.title')} description={t('staff.edit.description')} />

            <form onSubmit={submit} className="mx-auto flex w-full max-w-4xl flex-col gap-5">
                <div className="grid gap-4 rounded-xl border bg-card p-5 md:grid-cols-2">
                    <FormField label={locale === 'ar' ? 'الاسم الأول' : 'First Name'} required error={errors.first_name}>
                        <Input value={data.first_name} onChange={(e) => setData('first_name', e.target.value)} required />
                    </FormField>
                    <FormField label={locale === 'ar' ? 'اسم العائلة' : 'Last Name'} required error={errors.last_name}>
                        <Input value={data.last_name} onChange={(e) => setData('last_name', e.target.value)} required />
                    </FormField>
                    <FormField label={locale === 'ar' ? 'المسمى الوظيفي' : 'Job Title'} required error={errors.staff_category_id}>
                        <select
                            value={data.staff_category_id}
                            onChange={(e) => setData('staff_category_id', e.target.value)}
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
                    {branches.length > 1 && (
                        <FormField label={t('academic.offerings.branch')} required>
                            <select
                                value={data.branch_id}
                                onChange={(e) => setData('branch_id', e.target.value)}
                                className="h-9 rounded-md border bg-background px-3 text-sm"
                            >
                                {branches.map((b) => (
                                    <option key={b.id} value={b.id}>
                                        {localized(b)}
                                    </option>
                                ))}
                            </select>
                        </FormField>
                    )}
                    <FormField label={t('navigation.departments')}>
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
                        <FormField label={locale === 'ar' ? 'القسم الأكاديمي (المادة)' : 'Academic Department (Subject)'}>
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
                    <FormField label={t('staff.fields.hire_date')} required>
                        <Input type="date" value={data.hire_date} onChange={(e) => setData('hire_date', e.target.value)} required />
                    </FormField>
                    <FormField label={t('common.phone')}>
                        <Input value={data.phone} onChange={(e) => setData('phone', e.target.value)} />
                    </FormField>
                    <FormField label={t('staff.fields.personal_email')}>
                        <Input type="email" value={data.personal_email} onChange={(e) => setData('personal_email', e.target.value)} />
                    </FormField>
                </div>

                <div className="flex gap-3">
                    <Button type="submit" disabled={processing}>
                        {t('actions.save')}
                    </Button>
                    <Button asChild variant="outline">
                        <Link href={`/staff/${staff.id}`}>{t('actions.cancel')}</Link>
                    </Button>
                </div>
            </form>
        </>
    );
}
