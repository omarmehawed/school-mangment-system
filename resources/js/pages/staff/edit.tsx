import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Option = { id: number; name_en: string; name_ar: string };

type StaffModel = {
    id: number;
    employee_number: string;
    first_name_en: string | null;
    last_name_en: string | null;
    first_name_ar: string | null;
    last_name_ar: string | null;
    phone: string | null;
    personal_email: string | null;
    address: string | null;
    branch_id: number;
    school_department_id: number | null;
    job_title_en: string;
    job_title_ar: string;
    staff_type: string;
    hire_date: string;
};

type Props = {
    staff: StaffModel;
    branches: Option[];
    departments: Option[];
    staffTypes: string[];
};

export default function StaffEdit({ staff, branches, departments, staffTypes }: Props) {
    const { t, localized, enumLabel } = useLocale();
    const { data, setData, put, processing, errors } = useForm({
        first_name_en: staff.first_name_en ?? '',
        last_name_en: staff.last_name_en ?? '',
        first_name_ar: staff.first_name_ar ?? '',
        last_name_ar: staff.last_name_ar ?? '',
        phone: staff.phone ?? '',
        personal_email: staff.personal_email ?? '',
        address: staff.address ?? '',
        branch_id: String(staff.branch_id),
        school_department_id: staff.school_department_id ? String(staff.school_department_id) : '',
        job_title_en: staff.job_title_en,
        job_title_ar: staff.job_title_ar,
        staff_type: staff.staff_type,
        hire_date: String(staff.hire_date).slice(0, 10),
    });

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
                <div className="grid gap-4 md:grid-cols-2">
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
                    <FormField label={t('staff.fields.staff_type')} required>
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
