import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Option = { id: number; name_en: string; name_ar: string };

type Props = {
    suggestedEmployeeNumber: string;
    branches: Option[];
    departments: Option[];
    academicDepartments: Option[];
    staffTypes: string[];
};

export default function StaffCreate({ suggestedEmployeeNumber, branches, departments, academicDepartments, staffTypes }: Props) {
    const { t, localized, enumLabel } = useLocale();
    const { data, setData, post, processing, errors } = useForm({
        employee_number: suggestedEmployeeNumber,
        first_name_en: '',
        last_name_en: '',
        first_name_ar: '',
        last_name_ar: '',
        national_id: '',
        phone: '',
        personal_email: '',
        address: '',
        branch_id: String(branches[0]?.id ?? ''),
        school_department_id: '',
        academic_department_id: '',
        job_title_en: '',
        job_title_ar: '',
        staff_type: 'teacher',
        hire_date: new Date().toISOString().slice(0, 10),
    });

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

            <form onSubmit={submit} className="mx-auto flex w-full max-w-4xl flex-col gap-5">
                <div className="grid gap-4 md:grid-cols-2">
                    <FormField label={t('staff.fields.employee_number')} error={errors.employee_number}>
                        <Input value={data.employee_number} onChange={(e) => setData('employee_number', e.target.value)} />
                    </FormField>
                    <FormField label={t('staff.fields.staff_type')} required error={errors.staff_type}>
                        <select
                            value={data.staff_type}
                            onChange={(e) => setData('staff_type', e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            {staffTypes.map((st) => (
                                <option key={st} value={st}>
                                    {enumLabel('staff_type', st)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('staff.fields.first_name_ar')} error={errors.first_name_ar}>
                        <Input dir="rtl" value={data.first_name_ar} onChange={(e) => setData('first_name_ar', e.target.value)} />
                    </FormField>
                    <FormField label={t('staff.fields.last_name_ar')} error={errors.last_name_ar}>
                        <Input dir="rtl" value={data.last_name_ar} onChange={(e) => setData('last_name_ar', e.target.value)} />
                    </FormField>
                    <FormField label={t('staff.fields.first_name_en')} error={errors.first_name_en}>
                        <Input value={data.first_name_en} onChange={(e) => setData('first_name_en', e.target.value)} />
                    </FormField>
                    <FormField label={t('staff.fields.last_name_en')} error={errors.last_name_en}>
                        <Input value={data.last_name_en} onChange={(e) => setData('last_name_en', e.target.value)} />
                    </FormField>
                    <FormField label={t('staff.fields.job_title_en')} required error={errors.job_title_en}>
                        <Input value={data.job_title_en} onChange={(e) => setData('job_title_en', e.target.value)} required />
                    </FormField>
                    <FormField label={t('staff.fields.job_title_ar')} required error={errors.job_title_ar}>
                        <Input dir="rtl" value={data.job_title_ar} onChange={(e) => setData('job_title_ar', e.target.value)} required />
                    </FormField>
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
                    {data.staff_type === 'teacher' && (
                        <FormField label={t('navigation.academic_departments')} error={errors.academic_department_id}>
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
                        <Input type="date" value={data.hire_date} onChange={(e) => setData('hire_date', e.target.value)} required />
                    </FormField>
                    <FormField label={t('staff.fields.national_id')} error={errors.national_id}>
                        <Input value={data.national_id} onChange={(e) => setData('national_id', e.target.value)} />
                    </FormField>
                    <FormField label={t('common.phone')} error={errors.phone}>
                        <Input value={data.phone} onChange={(e) => setData('phone', e.target.value)} />
                    </FormField>
                    <FormField label={t('staff.fields.personal_email')} error={errors.personal_email}>
                        <Input type="email" value={data.personal_email} onChange={(e) => setData('personal_email', e.target.value)} />
                    </FormField>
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
