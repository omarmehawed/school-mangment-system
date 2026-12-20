import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import AdministrationLayout from '@/layouts/administration/layout';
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
    const { locale, t } = useLocale();
    const { data, setData, post, processing, reset, errors } = useForm({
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
        post('/academic/classrooms', { onSuccess: () => reset('name', 'code', 'room_number') });
    };

    return (
        <AdministrationLayout breadcrumbs={[{ title: 'Classrooms', href: '/academic/classrooms' }]}>
            <Head title="Physical Classrooms" />
            <PageHeader
                title={locale === 'ar' ? 'القاعات والفصول الفيزيائية' : 'Physical Classrooms & Facilities'}
                description={locale === 'ar' ? 'إدارة الغرف والمعامل والقاعات الفيزيائية وسعتها لكل فرع' : 'Physical rooms, laboratories, and facilities managed independently from academic student classes'}
            />

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>Classrooms ({classrooms.total})</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {classrooms.data.map((r) => (
                            <div key={r.id} className="flex items-center justify-between rounded border p-3 text-sm">
                                <div>
                                    <div className="flex items-center gap-2 font-medium">
                                        <span>{r.name}</span>
                                        <Badge variant="outline">{r.code}</Badge>
                                        <Badge variant="secondary">{r.room_type}</Badge>
                                        <Badge variant="outline">Cap: {r.capacity}</Badge>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {r.branch?.name_en} · {r.building ?? '—'} · Floor {r.floor ?? '—'}
                                    </div>
                                </div>
                                <StatusBadge status={r.status} />
                            </div>
                        ))}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Create Classroom</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-3">
                            <FormField label="Branch" required>
                                <select
                                    value={data.branch_id}
                                    onChange={(e) => setData('branch_id', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    {branches.map((b) => (
                                        <option key={b.id} value={b.id}>
                                            {b.name_en}
                                        </option>
                                    ))}
                                </select>
                            </FormField>
                            <FormField label="Room Name" required error={errors.name}>
                                <Input value={data.name} onChange={(e) => setData('name', e.target.value)} required />
                            </FormField>
                            <FormField label="Room Code" required error={errors.code}>
                                <Input value={data.code} onChange={(e) => setData('code', e.target.value)} required />
                            </FormField>
                            <FormField label="Room Type">
                                <select
                                    value={data.room_type}
                                    onChange={(e) => setData('room_type', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    {roomTypes.map((rt) => (
                                        <option key={rt} value={rt}>
                                            {rt}
                                        </option>
                                    ))}
                                </select>
                            </FormField>
                            <div className="grid grid-cols-2 gap-2">
                                <FormField label="Building">
                                    <Input value={data.building} onChange={(e) => setData('building', e.target.value)} />
                                </FormField>
                                <FormField label="Floor">
                                    <Input value={data.floor} onChange={(e) => setData('floor', e.target.value)} />
                                </FormField>
                            </div>
                            <FormField label="Capacity" required error={errors.capacity}>
                                <Input type="number" min={1} value={data.capacity} onChange={(e) => setData('capacity', Number(e.target.value))} required />
                            </FormField>
                            <Button type="submit" disabled={processing} className="w-full">
                                {t('actions.create')}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AdministrationLayout>
    );
}
