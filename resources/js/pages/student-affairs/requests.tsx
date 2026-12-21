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
type RequestRow = {
    id: number;
    request_number: string;
    description: string;
    status: string;
    student?: StudentOption | null;
    request_type?: { name_en: string; name_ar: string } | null;
};

type Props = {
    requests: { data: RequestRow[]; total: number };
    requestTypes: { id: number; name_en: string; name_ar: string }[];
    students: StudentOption[];
};

export default function StudentRequestsPage({ requests, requestTypes, students }: Props) {
    const { locale, t, localized, enumLabel, formatNumber } = useLocale();
    const dialog = useResourceDialog<RequestRow>();

    const form = useForm({
        student_id: String(students[0]?.id ?? ''),
        request_type_id: String(requestTypes[0]?.id ?? ''),
        requester_type: 'guardian',
        description: '',
        priority: 'normal',
    });

    useBreadcrumbs([
        { title: t('sa.section'), href: '/student-affairs/dashboard' },
        { title: t('navigation.sa_requests'), href: '/student-affairs/requests' },
    ]);

    const studentName = (s?: StudentOption | null): string => {
        if (!s) return '—';
        const ar = `${s.first_name_ar ?? ''} ${s.last_name_ar ?? ''}`.trim();
        const en = `${s.first_name_en ?? ''} ${s.last_name_en ?? ''}`.trim();
        return locale === 'ar' ? ar || en : en || ar;
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/student-affairs/requests', {
            onSuccess: () => {
                form.reset('description');
                dialog.close();
            },
        });
    };

    return (
        <>
            <Head title={t('navigation.sa_requests')} />
            <PageHeader
                title={t('navigation.sa_requests')}
                actions={
                    <Button onClick={() => dialog.openCreate()}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('sa.requests.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>
                        {t('navigation.sa_requests')} ({formatNumber(requests.total)})
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {requests.data.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        requests.data.map((r) => (
                            <div key={r.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 font-medium">
                                        <LtrText className="font-mono text-xs">{r.request_number}</LtrText>
                                        <span>{studentName(r.student)}</span>
                                        <Badge variant="secondary">{localized(r.request_type)}</Badge>
                                        <Badge variant="outline">{enumLabel('request_status', r.status)}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">{r.description}</div>
                                </div>
                                {r.status === 'submitted' && (
                                    <Button
                                        size="sm"
                                        onClick={() => router.patch(`/student-affairs/requests/${r.id}/transition`, { status: 'completed' })}
                                    >
                                        {enumLabel('request_status', 'completed')}
                                    </Button>
                                )}
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('sa.requests.create')}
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
                        value={form.data.request_type_id}
                        onChange={(e) => form.setData('request_type_id', e.target.value)}
                        className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                    >
                        {requestTypes.map((rt) => (
                            <option key={rt.id} value={rt.id}>
                                {localized(rt)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField label={t('common.description')} required error={form.errors.description}>
                    <Input value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} required />
                </FormField>
            </FormDialog>
        </>
    );
}
