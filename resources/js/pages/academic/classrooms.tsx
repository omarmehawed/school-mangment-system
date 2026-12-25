import { Head, Link, useForm } from '@inertiajs/react';
import { Building2, DoorOpen, FlaskConical, Pencil, Plus, Search, Users } from 'lucide-react';
import { useState } from 'react';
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
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useResourceDialog } from '@/hooks/use-resource-dialog';
import { useLocale } from '@/lib/i18n';

type AssignedClass = {
    id: number;
    name_en: string;
    name_ar: string;
    code: string;
    section_name: string;
};

type ClassroomRow = {
    id: number;
    branch_id: number;
    name: string;
    code: string;
    building: string | null;
    floor: string | null;
    room_number: string | null;
    room_type: string;
    capacity: number;
    status: string;
    description: string | null;
    branch?: { id: number; name_en: string; name_ar: string };
    school_classes?: AssignedClass[];
};

type Props = {
    classrooms: {
        data: ClassroomRow[];
        total: number;
        current_page: number;
        last_page: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
    stats: {
        total_classrooms: number;
        active_classrooms: number;
        standard_classrooms: number;
        laboratories: number;
        total_physical_capacity: number;
        assigned_classrooms: number;
    };
    branches: { id: number; name_en: string; name_ar: string }[];
    buildings: string[];
    floors: string[];
    roomTypes: string[];
    statuses: string[];
    filters: {
        search: string;
        branch_id: string | number;
        building: string;
        floor: string;
        room_type: string;
        status: string;
        min_capacity: string | number;
        max_capacity: string | number;
    };
};

export default function ClassroomsPage({
    classrooms,
    stats,
    branches,
    buildings,
    floors,
    roomTypes,
    statuses,
    filters,
}: Props) {
    const { t, locale, localized, enumLabel, formatNumber } = useLocale();
    const isAr = locale === 'ar';
    const hasMultipleBranches = branches.length > 1;
    const defaultBranchId = String(branches[0]?.id ?? '');

    const [search, setSearch] = useState(filters.search ?? '');
    const [branchFilter, setBranchFilter] = useState(String(filters.branch_id ?? ''));
    const [buildingFilter, setBuildingFilter] = useState(filters.building ?? '');
    const [floorFilter, setFloorFilter] = useState(filters.floor ?? '');
    const [roomTypeFilter, setRoomTypeFilter] = useState(filters.room_type ?? '');
    const [statusFilter, setStatusFilter] = useState(filters.status ?? '');
    const [minCapacity, setMinCapacity] = useState(String(filters.min_capacity ?? ''));

    useInstantSearch('/academic/classrooms', {
        search,
        branch_id: branchFilter,
        building: buildingFilter,
        floor: floorFilter,
        room_type: roomTypeFilter,
        status: statusFilter,
        min_capacity: minCapacity,
    });

    const dialog = useResourceDialog<ClassroomRow>();
    const form = useForm({
        branch_id: defaultBranchId,
        name: '',
        code: '',
        building: '',
        floor: '',
        room_number: '',
        room_type: 'standard',
        capacity: 30,
        status: 'active',
        description: '',
    });

    const openCreate = () => {
        form.setData({
            branch_id: branchFilter || defaultBranchId,
            name: '',
            code: '',
            building: '',
            floor: '',
            room_number: '',
            room_type: 'standard',
            capacity: 30,
            status: 'active',
            description: '',
        });
        dialog.openCreate();
    };

    const openEdit = (row: ClassroomRow) => {
        form.setData({
            branch_id: String(row.branch_id),
            name: row.name,
            code: row.code,
            building: row.building ?? '',
            floor: row.floor ?? '',
            room_number: row.room_number ?? '',
            room_type: row.room_type,
            capacity: row.capacity,
            status: row.status,
            description: row.description ?? '',
        });
        dialog.openEdit(row);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (dialog.editingItem) {
            form.put(`/academic/classrooms/${dialog.editingItem.id}`, {
                onSuccess: () => dialog.close(),
            });
            return;
        }
        form.post('/academic/classrooms', {
            onSuccess: () => {
                form.reset('name', 'code', 'room_number');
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
            <div className="mb-4 inline-flex items-center gap-1 rounded-xl border bg-muted/40 p-1">
                <Link
                    href="/academic/classes"
                    className="inline-flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-sm font-medium text-muted-foreground transition hover:text-foreground"
                >
                    <Users className="size-4" />
                    {t('navigation.academic_classes')}
                </Link>
                <Link
                    href="/academic/classrooms"
                    className="inline-flex items-center gap-2 rounded-lg bg-background px-3.5 py-1.5 text-sm font-medium text-foreground shadow-xs"
                >
                    <DoorOpen className="size-4" />
                    {t('navigation.classrooms')}
                </Link>
            </div>
            <PageHeader
                title={t('academic.classrooms.title')}
                description={t('academic.classrooms.description')}
                actions={
                    <Button onClick={openCreate}>
                        <Plus className="size-4" />
                        {t('academic.classrooms.create')}
                    </Button>
                }
            />

            {/* Summary Cards */}
            <div className="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <Card>
                    <CardContent className="pt-4">
                        <div className="text-xs text-muted-foreground">{isAr ? 'إجمالي القاعات' : 'Total Classrooms'}</div>
                        <div className="flex items-center gap-1.5 text-2xl font-bold">
                            <Building2 className="size-5 text-muted-foreground" />
                            {formatNumber(stats.total_classrooms)}
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="pt-4">
                        <div className="text-xs text-muted-foreground">{isAr ? 'القاعات النشطة' : 'Active Classrooms'}</div>
                        <div className="text-2xl font-bold text-emerald-600">{formatNumber(stats.active_classrooms)}</div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="pt-4">
                        <div className="text-xs text-muted-foreground">{isAr ? 'قاعات عادية' : 'Standard Rooms'}</div>
                        <div className="text-2xl font-bold">{formatNumber(stats.standard_classrooms)}</div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="pt-4">
                        <div className="text-xs text-muted-foreground">{isAr ? 'المعامل' : 'Laboratories'}</div>
                        <div className="flex items-center gap-1.5 text-2xl font-bold text-purple-600">
                            <FlaskConical className="size-5" />
                            {formatNumber(stats.laboratories)}
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="pt-4">
                        <div className="text-xs text-muted-foreground">{isAr ? 'السعة الفيزيائية' : 'Physical Capacity'}</div>
                        <div className="text-2xl font-bold">{formatNumber(stats.total_physical_capacity)}</div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="pt-4">
                        <div className="text-xs text-muted-foreground">{isAr ? 'القاعات المخصصة' : 'Assigned Rooms'}</div>
                        <div className="text-2xl font-bold text-blue-600">{formatNumber(stats.assigned_classrooms)}</div>
                    </CardContent>
                </Card>
            </div>

            {/* Filter Toolbar */}
            <Card className="mb-4">
                <CardContent className="grid gap-2 pt-4 sm:grid-cols-2 lg:grid-cols-7">
                    <div className="relative lg:col-span-2">
                        <Search className="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder={isAr ? 'بحث بالاسم أو الكود أو رقم القاعة أو المبنى...' : 'Search by name, code, room, building...'}
                            className="pl-8"
                        />
                    </div>
                    {hasMultipleBranches && (
                        <select
                            value={branchFilter}
                            onChange={(e) => setBranchFilter(e.target.value)}
                            className="h-9 rounded-md border bg-background px-2 text-sm"
                        >
                            <option value="">{isAr ? 'كل الفروع' : 'All Branches'}</option>
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {localized(b)}
                                </option>
                            ))}
                        </select>
                    )}
                    <select
                        value={buildingFilter}
                        onChange={(e) => setBuildingFilter(e.target.value)}
                        className="h-9 rounded-md border bg-background px-2 text-sm"
                    >
                        <option value="">{isAr ? 'كل المباني' : 'All Buildings'}</option>
                        {buildings.map((b) => (
                            <option key={b} value={b}>
                                {b}
                            </option>
                        ))}
                    </select>
                    <select
                        value={floorFilter}
                        onChange={(e) => setFloorFilter(e.target.value)}
                        className="h-9 rounded-md border bg-background px-2 text-sm"
                    >
                        <option value="">{isAr ? 'كل الأدوار' : 'All Floors'}</option>
                        {floors.map((f) => (
                            <option key={f} value={f}>
                                {f}
                            </option>
                        ))}
                    </select>
                    <select
                        value={roomTypeFilter}
                        onChange={(e) => setRoomTypeFilter(e.target.value)}
                        className="h-9 rounded-md border bg-background px-2 text-sm"
                    >
                        <option value="">{isAr ? 'كل الأنواع' : 'All Types'}</option>
                        {roomTypes.map((rt) => (
                            <option key={rt} value={rt}>
                                {enumLabel('classroom_type', rt)}
                            </option>
                        ))}
                    </select>
                    <select
                        value={statusFilter}
                        onChange={(e) => setStatusFilter(e.target.value)}
                        className="h-9 rounded-md border bg-background px-2 text-sm"
                    >
                        <option value="">{isAr ? 'كل الحالات' : 'All Statuses'}</option>
                        {statuses.map((s) => (
                            <option key={s} value={s}>
                                {s}
                            </option>
                        ))}
                    </select>
                    <Input
                        type="number"
                        min={1}
                        value={minCapacity}
                        onChange={(e) => setMinCapacity(e.target.value)}
                        placeholder={isAr ? 'أقل سعة' : 'Min capacity'}
                    />
                </CardContent>
            </Card>

            {/* Classrooms Table */}
            <Card>
                <CardHeader>
                    <CardTitle>{t('academic.classrooms.list', { count: formatNumber(classrooms.total) })}</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b text-start text-xs text-muted-foreground">
                                    <th className="p-2 text-start">{isAr ? 'القاعة' : 'Classroom'}</th>
                                    <th className="p-2 text-start">{isAr ? 'الكود' : 'Code'}</th>
                                    {hasMultipleBranches && <th className="p-2 text-start">{isAr ? 'الفرع' : 'Branch'}</th>}
                                    <th className="p-2 text-start">{isAr ? 'المبنى' : 'Building'}</th>
                                    <th className="p-2 text-start">{isAr ? 'الدور' : 'Floor'}</th>
                                    <th className="p-2 text-start">{isAr ? 'النوع' : 'Type'}</th>
                                    <th className="p-2 text-end">{isAr ? 'السعة' : 'Capacity'}</th>
                                    <th className="p-2 text-start">{isAr ? 'الفصول المخصصة' : 'Assigned Classes'}</th>
                                    <th className="p-2 text-start">{isAr ? 'الحالة' : 'Status'}</th>
                                    <th className="p-2 text-end">{isAr ? 'إجراءات' : 'Actions'}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {classrooms.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={hasMultipleBranches ? 10 : 9} className="p-6 text-center text-muted-foreground">
                                            {t('common.no_data')}
                                        </td>
                                    </tr>
                                ) : (
                                    classrooms.data.map((r) => (
                                        <tr key={r.id} className="border-b hover:bg-muted/40">
                                            <td className="p-2">
                                                <div className="font-medium">{r.name}</div>
                                                {r.room_number && (
                                                    <div className="text-xs text-muted-foreground">
                                                        {isAr ? 'غرفة' : 'Room'} #{r.room_number}
                                                    </div>
                                                )}
                                            </td>
                                            <td className="p-2">
                                                <Badge variant="outline">{r.code}</Badge>
                                            </td>
                                            {hasMultipleBranches && <td className="p-2">{localized(r.branch)}</td>}
                                            <td className="p-2">{r.building || '—'}</td>
                                            <td className="p-2">{r.floor || '—'}</td>
                                            <td className="p-2">
                                                <Badge variant="secondary">{enumLabel('classroom_type', r.room_type)}</Badge>
                                            </td>
                                            <td className="p-2 text-end font-medium">{formatNumber(r.capacity)}</td>
                                            <td className="p-2">
                                                {r.school_classes && r.school_classes.length > 0 ? (
                                                    <div className="flex flex-wrap gap-1">
                                                        {r.school_classes.map((sc) => (
                                                            <Badge key={sc.id} variant="outline" className="text-[11px]">
                                                                {localized(sc)}
                                                            </Badge>
                                                        ))}
                                                    </div>
                                                ) : (
                                                    <span className="text-xs text-muted-foreground">{isAr ? 'متاحة' : 'Available'}</span>
                                                )}
                                            </td>
                                            <td className="p-2">
                                                <StatusBadge status={r.status} />
                                            </td>
                                            <td className="p-2 text-end">
                                                <Button size="sm" variant="outline" onClick={() => openEdit(r)}>
                                                    <Pencil className="size-3.5" />
                                                    {isAr ? 'تعديل' : 'Edit'}
                                                </Button>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    {classrooms.last_page > 1 && (
                        <div className="mt-4 flex flex-wrap items-center justify-end gap-1">
                            {classrooms.links.map((link, idx) =>
                                link.url ? (
                                    <Button key={idx} size="sm" variant={link.active ? 'default' : 'outline'} asChild>
                                        <Link href={link.url} dangerouslySetInnerHTML={{ __html: link.label }} />
                                    </Button>
                                ) : (
                                    <Button key={idx} size="sm" variant="ghost" disabled dangerouslySetInnerHTML={{ __html: link.label }} />
                                ),
                            )}
                        </div>
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={dialog.isOpen}
                onOpenChange={dialog.setOpen}
                title={dialog.editingItem ? (isAr ? 'تعديل القاعة الدراسية' : 'Edit Classroom') : t('academic.classrooms.create')}
                submitLabel={dialog.editingItem ? t('actions.save') : t('actions.create')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={submit}
                onReset={() => form.reset('name', 'code', 'room_number')}
            >
                {hasMultipleBranches && (
                    <FormField label={t('academic.offerings.branch')} required error={form.errors.branch_id}>
                        <select
                            value={form.data.branch_id}
                            onChange={(e) => form.setData('branch_id', e.target.value)}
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
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('common.name_en')} required error={form.errors.name}>
                        <Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} required />
                    </FormField>
                    <FormField label={t('common.code')} required error={form.errors.code}>
                        <Input value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} required />
                    </FormField>
                </div>
                <div className="grid gap-3 sm:grid-cols-2">
                    <FormField label={t('academic.classrooms.room_type')} error={form.errors.room_type}>
                        <select
                            value={form.data.room_type}
                            onChange={(e) => form.setData('room_type', e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            {roomTypes.map((rt) => (
                                <option key={rt} value={rt}>
                                    {enumLabel('classroom_type', rt)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('common.capacity')} required error={form.errors.capacity}>
                        <Input
                            type="number"
                            min={1}
                            value={form.data.capacity}
                            onChange={(e) => form.setData('capacity', Number(e.target.value))}
                            required
                        />
                    </FormField>
                </div>
                <div className="grid grid-cols-3 gap-2">
                    <FormField label={t('academic.classrooms.building')}>
                        <Input value={form.data.building} onChange={(e) => form.setData('building', e.target.value)} />
                    </FormField>
                    <FormField label={t('academic.classrooms.floor')}>
                        <Input value={form.data.floor} onChange={(e) => form.setData('floor', e.target.value)} />
                    </FormField>
                    <FormField label={isAr ? 'رقم القاعة' : 'Room No.'}>
                        <Input value={form.data.room_number} onChange={(e) => form.setData('room_number', e.target.value)} />
                    </FormField>
                </div>
                {dialog.editingItem && (
                    <FormField label={isAr ? 'الحالة' : 'Status'} error={form.errors.status}>
                        <select
                            value={form.data.status}
                            onChange={(e) => form.setData('status', e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            {statuses.map((s) => (
                                <option key={s} value={s}>
                                    {s}
                                </option>
                            ))}
                        </select>
                    </FormField>
                )}
            </FormDialog>
        </>
    );
}
