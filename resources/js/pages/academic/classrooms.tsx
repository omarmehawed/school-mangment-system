import { Head, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type ClassroomRow = {
    id: number;
    name: string;
    code: string;
    building: string | null;
    floor: string | null;
    room_type: string;
    capacity: number;
    status: string;
    branch?: { name_en: string; name_ar: string };
};

type Props = {
    classrooms: { data: ClassroomRow[]; total: number };
    branches: { id: number; name_en: string; name_ar: string }[];
    roomTypes: string[];
};

export default function ClassroomsPage({ classrooms, branches, roomTypes }: Props) {
    const { t, localized, enumLabel, formatNumber } = useLocale();
    const dialog = useResourceDialog();
    const { data, setData, post, processing, reset, isDirty, errors } = useForm({
        branch_id: String(branches[0]?.id ?? ''),
        name: '',
        code: '',
        building: '',
        floor: '',
        room_number: '',
        room_type: 'standard',
        capacity: 30,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/academic/classrooms', {
            onSuccess: () => {
                reset('name', 'code', 'room_number');
                dialog.close();
            },
        });
    };

    useBreadcrumbs([
        { title: t('academic.section'), href: '/academic' },
        { title: t('academic.classrooms.title'), href: '/academic/classrooms' },
    ]);

    return (
        <>
            <Head title={t('academic.classrooms.title')} />
            <PageHeader
                title={t('academic.classrooms.title')}
                description={t('academic.classrooms.description')}
                actions={
                    <Button onClick={dialog.openCreate}>
                        <Plus className="size-4" />
                        {t('academic.classrooms.create')}
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>{t('academic.classrooms.list', { count: formatNumber(classrooms.total) })}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-2">
                    {classrooms.data.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        classrooms.data.map((r) => (
                            <div key={r.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3 text-sm">
                                <div>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span>{r.name}</span>
                                        <Badge variant="outline">{r.code}</Badge>
                                        <Badge variant="secondary">{enumLabel('classroom_type', r.room_type)}</Badge>
                                        <Badge variant="outline">
                                            {t('common.capacity')}: {formatNumber(r.capacity)}
                                        </Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {localized(r.branch)} · {r.building ?? '—'} · {t('academic.classrooms.floor')} {r.floor ?? '—'}
                                    </div>
                                </div>
                                <StatusBadge status={r.status} />
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={t('academic.classrooms.create')}
                submitLabel={t('actions.create')}
                processing={processing}
                isDirty={isDirty}
                onSubmit={submit}
                onReset={() => reset('name', 'code', 'room_number')}
            >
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
                <FormField label={t('common.name_en')} required error={errors.name}>
                    <Input value={data.name} onChange={(e) => setData('name', e.target.value)} required />
                </FormField>
                <FormField label={t('common.code')} required error={errors.code}>
                    <Input value={data.code} onChange={(e) => setData('code', e.target.value)} required />
                </FormField>
                <FormField label={t('academic.classrooms.room_type')}>
                    <select
                        value={data.room_type}
                        onChange={(e) => setData('room_type', e.target.value)}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        {roomTypes.map((rt) => (
                            <option key={rt} value={rt}>
                                {enumLabel('classroom_type', rt)}
                            </option>
                        ))}
                    </select>
                </FormField>
                <div className="grid grid-cols-2 gap-2">
                    <FormField label={t('academic.classrooms.building')}>
                        <Input value={data.building} onChange={(e) => setData('building', e.target.value)} />
                    </FormField>
                    <FormField label={t('academic.classrooms.floor')}>
                        <Input value={data.floor} onChange={(e) => setData('floor', e.target.value)} />
                    </FormField>
                </div>
                <FormField label={t('common.capacity')} required error={errors.capacity}>
                    <Input
                        type="number"
                        min={1}
                        value={data.capacity}
                        onChange={(e) => setData('capacity', Number(e.target.value))}
                        required
                    />
                </FormField>
            </FormDialog>
        </>
    );
}
