import { Head, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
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

type StudentOption = { id: number; first_name_en: string | null; last_name_en: string | null; first_name_ar: string | null; last_name_ar: string | null };
type CertRow = {
    id: number;
    certificate_number: string;
    issue_date: string;
    status: string;
    rendered_snapshot_en: string | null;
    rendered_snapshot_ar: string | null;
    student?: StudentOption | null;
    certificate_type?: { name_en: string; name_ar: string } | null;
};

type Props = {
    certificates: { data: CertRow[]; total: number };
    certificateTypes: { id: number; name_en: string; name_ar: string }[];
    students: StudentOption[];
};

export default function StudentCertificatesPage({ certificates, certificateTypes, students }: Props) {
    const { locale, t, localized, enumLabel, formatDate, formatNumber } = useLocale();
    const dialog = useResourceDialog<CertRow>();

    const form = useForm({
        student_id: String(students[0]?.id ?? ''),
        certificate_type_id: String(certificateTypes[0]?.id ?? ''),
        recipient: '',
        purpose: '',
        issue_immediately: true,
    });

    useBreadcrumbs([
        { title: t('sa.section'), href: '/student-affairs/dashboard' },
        { title: t('navigation.sa_certificates'), href: '/student-affairs/certificates' },
    ]);

    const studentName = (s?: StudentOption | null): string => {
        if (!s) return '—';
        const ar = `${s.first_name_ar ?? ''} ${s.last_name_ar ?? ''}`.trim();
        const en = `${s.first_name_en ?? ''} ${s.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/student-affairs/certificates', {
            onSuccess: () => {
                form.reset('recipient', 'purpose');
                dialog.close();
            },
        });
    };

    return (
        <>
            <Head title={t('navigation.sa_certificates')} />
            <PageHeader
                title={t('navigation.sa_certificates')}
                actions={
                    <Button onClick={() => dialog.openCreate()}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('sa.certificates.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('navigation.sa_certificates')} ({formatNumber(certificates.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {certificates.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        certificates.data.map((c) => (
                            <div key={c.id} className="space-y-2 rounded border p-3">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <LtrText className="font-mono text-xs">{c.certificate_number}</LtrText>
                                        <span>{studentName(c.student)}</span>
                                        <Badge variant="secondary">{localized(c.certificate_type)}</Badge>
                                        <Badge variant="outline">{enumLabel('certificate_status', c.status)}</Badge>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <span className="text-xs text-muted-foreground">{formatDate(c.issue_date)}</span>
                                        {c.status === 'draft' && (
                                            <Button size="sm" onClick={() => router.patch(`/student-affairs/certificates/${c.id}/issue`)}>
                                                {t('sa.certificates.issue')}
                                            </Button>
                                        )}
                                    </div>
                                </div>
                                {(locale === 'ar' ? c.rendered_snapshot_ar : c.rendered_snapshot_en) && (
                                    <p className="rounded bg-muted/40 p-2 text-xs text-muted-foreground">
                                        {locale === 'ar' ? c.rendered_snapshot_ar : c.rendered_snapshot_en}
                                    </p>
                                )}
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('sa.certificates.create')}
                submitLabel={t('actions.create')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={submit}
            >
                <FormField label={t('students.directory.title')} required>
                    <select
                        value={form.data.student_id}
                        onChange={(e) => form.setData('student_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {students.map((s) => (
                            <option key={s.id} value={s.id}>
                                {studentName(s)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('common.type')} required>
                    <select
                        value={form.data.certificate_type_id}
                        onChange={(e) => form.setData('certificate_type_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {certificateTypes.map((ct) => (
                            <option key={ct.id} value={ct.id}>
                                {localized(ct)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('common.description')}>
                    <Input value={form.data.purpose} onChange={(e) => form.setData('purpose', e.target.value)} />
                </FormField>
            </FormDialog>
        </>
    );
}
