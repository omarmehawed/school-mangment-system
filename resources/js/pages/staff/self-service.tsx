import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { EmptyState } from '@/components/feedback/empty-state';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Props = {
    staff: {
        id: number;
        employee_number: string;
        job_title_en: string;
        job_title_ar: string;
        phone: string | null;
        personal_email: string | null;
        address: string | null;
        branch?: { name_en: string; name_ar: string } | null;
    } | null;
};

export default function StaffSelfServicePage({ staff }: Props) {
    const { t } = useLocale();

    const contactForm = useForm({
        phone: staff?.phone ?? '',
        personal_email: staff?.personal_email ?? '',
        address: staff?.address ?? '',
    });

    const saveContact = (e: FormEvent) => {
        e.preventDefault();
        contactForm.patch('/staff/self-service/contact');
    };

    useBreadcrumbs([
        { title: t('staff.section'), href: '/staff/self-service' },
        { title: t('staff.self_service.title'), href: '/staff/self-service' },
    ]);

    return (
        <>
            <Head title={t('staff.self_service.title')} />
            <PageHeader title={t('staff.self_service.title')} description={t('staff.self_service.description')} />

            {!staff ? (
                <EmptyState title={t('staff.self_service.title')} description={t('staff.self_service.not_linked')} />
            ) : (
                <Card className="max-w-2xl">
                    <CardHeader>
                        <CardTitle>{t('staff.self_service.update_contact')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={saveContact} className="space-y-3">
                            <FormField label={t('common.phone')}>
                                <Input value={contactForm.data.phone} onChange={(e) => contactForm.setData('phone', e.target.value)} />
                            </FormField>
                            <FormField label={t('staff.fields.personal_email')}>
                                <Input
                                    type="email"
                                    value={contactForm.data.personal_email}
                                    onChange={(e) => contactForm.setData('personal_email', e.target.value)}
                                />
                            </FormField>
                            <FormField label={t('common.address')}>
                                <Input value={contactForm.data.address} onChange={(e) => contactForm.setData('address', e.target.value)} />
                            </FormField>
                            <Button type="submit" disabled={contactForm.processing}>
                                {t('actions.save')}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            )}
        </>
    );
}
