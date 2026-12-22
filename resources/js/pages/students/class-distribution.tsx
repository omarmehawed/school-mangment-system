import { Head, router, useForm } from '@inertiajs/react';
import { Building2, CheckSquare, FileSpreadsheet, Plus, Users } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useLocale } from '@/lib/i18n';

type Option = { id: number; name_en: string; name_ar: string; code?: string };
type ClassroomOpt = { id: number; name: string; code: string; building: string | null; floor: string | null; room_number: string | null; capacity: number };
type ClassCard = {
    id: number;
    code: string;
    name_en: string;
    name_ar: string;
    section_name: string;
    capacity: number;
    enrolled_count: number;
    grade_level_id: number;
    grade_level?: Option | null;
    classroom?: ClassroomOpt | null;
};
type EnrollmentRow = {
    id: number;
    student?: { id: number; student_number: string | null; first_name?: string | null; last_name?: string | null; father_full_name?: string | null; first_name_en?: string | null; last_name_en?: string | null } | null;
    grade_level?: Option | null;
    school_class?: { id: number; name_en: string; name_ar: string; section_name: string; classroom?: ClassroomOpt | null } | null;
};

type Props = {
    enrollments: { data: EnrollmentRow[]; links: Array<{ url: string | null; label: string; active: boolean }>; total: number };
    classes: ClassCard[];
    stats: { total_accepted: number; assigned: number; unassigned: number; classes_count: number };
    academicYears: Option[];
    branches: Option[];
    educationalSystems: Option[];
    grades: Array<Option & { educational_system_id?: number | null }>;
    classrooms: ClassroomOpt[];
    filters: { academic_year_id: string; grade_level_id: string; educational_system_id: string; school_class_id: string; search: string };
};

export default function ClassDistributionPage({
    enrollments,
    classes,
    stats,
    academicYears,
    educationalSystems,
    grades,
    classrooms,
    filters,
}: Props) {
    const { locale, localized, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    const [search, setSearch] = useState(filters.search);
    const [yearId, setYearId] = useState(filters.academic_year_id);
    const [gradeId, setGradeId] = useState(filters.grade_level_id);
    const [systemId, setSystemId] = useState(filters.educational_system_id);
    const [classId, setClassId] = useState(filters.school_class_id);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [targetClassId, setTargetClassId] = useState('');
    const [showCreator, setShowCreator] = useState(false);

    const createForm = useForm({
        academic_year_id: yearId,
        grade_level_id: gradeId || String(grades[0]?.id ?? ''),
        educational_system_id: systemId || '',
        sections: [
            { section_name: 'A', classroom_id: '', capacity: 28 },
            { section_name: 'B', classroom_id: '', capacity: 28 },
        ],
    });

    useInstantSearch('/students/class-distribution', {
        search,
        academic_year_id: yearId,
        grade_level_id: gradeId,
        educational_system_id: systemId,
        school_class_id: classId,
    });

    useBreadcrumbs([
        { title: isAr ? 'طلبات الالتحاق' : 'Admission Applications', href: '/students/applications' },
        { title: isAr ? 'توزيع الفصول' : 'Class Distribution', href: '/students/class-distribution' },
    ]);

    const toggleSelect = (id: number) => {
        setSelectedIds((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]));
    };

    const assignSelected = () => {
        if (!targetClassId || selectedIds.length === 0) return;
        router.post(
            '/students/class-distribution/assign',
            { school_class_id: Number(targetClassId), enrollment_ids: selectedIds },
            { onSuccess: () => setSelectedIds([]) },
        );
    };

    const submitCreateClasses = (e: FormEvent) => {
        e.preventDefault();
        createForm.post('/students/class-distribution/classes', {
            onSuccess: () => setShowCreator(false),
        });
    };

    const exportUrl = (mode: 'class_distribution' | 'all_students') => {
        const params = new URLSearchParams({ mode, academic_year_id: yearId });
        if (gradeId) params.set('grade_level_id', gradeId);
        if (classId && classId !== 'unassigned') params.set('school_class_id', classId);
        return `/students/class-distribution/export?${params.toString()}`;
    };

    const studentName = (row: EnrollmentRow): string => {
        const s = row.student;
        if (!s) return '—';
        if (s.first_name) return `${s.first_name} ${s.father_full_name ?? s.last_name ?? ''}`.trim();
        return `${s.first_name_en ?? ''} ${s.last_name_en ?? ''}`.trim() || '—';
    };

    return (
        <>
            <Head title={isAr ? 'توزيع الطلاب على الفصول' : 'Class Distribution'} />
            <PageHeader
                title={isAr ? 'توزيع الطلاب على الفصول' : 'Class Distribution'}
                description={isAr ? 'إنشاء الفصول وربطها بالقاعات وتوزيع الطلاب المقبولين حسب الصف الدراسي وتصدير كشوف Excel.' : 'Create classes per grade, link them to physical classrooms, distribute accepted students, and export Excel sheets.'}
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button size="sm" variant="outline" onClick={() => setShowCreator((v) => !v)}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {isAr ? 'توزيع الفصول (إنشاء فصول)' : 'Class Distribution (Create Classes)'}
                        </Button>
                        <Button asChild size="sm" variant="outline">
                            <a href={exportUrl('class_distribution')}>
                                <FileSpreadsheet className="me-1.5 h-4 w-4" />
                                {isAr ? 'تصدير كشف التوزيع (الاسم والرقم)' : 'Export Distribution Sheet (.xls)'}
                            </a>
                        </Button>
                        <Button asChild size="sm" variant="secondary">
                            <a href={exportUrl('all_students')}>
                                <FileSpreadsheet className="me-1.5 h-4 w-4" />
                                {isAr ? 'تصدير جميع الطلاب' : 'Export All Students (.xls)'}
                            </a>
                        </Button>
                    </div>
                }
            />

            <div className="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label={isAr ? 'الطلاب المقبولون' : 'Accepted Students'} value={formatNumber(stats.total_accepted)} icon={Users} />
                <StatCard label={isAr ? 'موزّعون على فصول' : 'Assigned to Classes'} value={formatNumber(stats.assigned)} icon={CheckSquare} />
                <StatCard label={isAr ? 'بانتظار التوزيع' : 'Unassigned'} value={formatNumber(stats.unassigned)} icon={Users} />
                <StatCard label={isAr ? 'عدد الفصول' : 'Active Classes'} value={formatNumber(stats.classes_count)} icon={Building2} />
            </div>

            {showCreator && (
                <Card className="mb-5 border-primary/40">
                    <CardHeader><CardTitle>{isAr ? 'إنشاء فصول جديدة وربطها بالقاعات' : 'Create Classes for Grade & Link Classrooms'}</CardTitle></CardHeader>
                    <CardContent>
                        <form onSubmit={submitCreateClasses} className="space-y-4">
                            <div className="grid gap-3 md:grid-cols-2">
                                <select
                                    value={createForm.data.grade_level_id}
                                    onChange={(e) => createForm.setData('grade_level_id', e.target.value)}
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                >
                                    {grades.map((g) => <option key={g.id} value={g.id}>{localized(g)}</option>)}
                                </select>
                                {educationalSystems.length > 1 && (
                                    <select
                                        value={createForm.data.educational_system_id}
                                        onChange={(e) => createForm.setData('educational_system_id', e.target.value)}
                                        className="h-9 rounded-md border bg-background px-3 text-sm"
                                    >
                                        <option value="">{isAr ? 'النظام الافتراضي' : 'Default System'}</option>
                                        {educationalSystems.map((s) => <option key={s.id} value={s.id}>{localized(s)}</option>)}
                                    </select>
                                )}
                            </div>

                            {createForm.data.sections.map((sec, idx) => (
                                <div key={idx} className="grid gap-2 md:grid-cols-3">
                                    <Input
                                        placeholder="Class A / B / C"
                                        value={sec.section_name}
                                        onChange={(e) => {
                                            const next = [...createForm.data.sections];
                                            next[idx] = { ...sec, section_name: e.target.value };
                                            createForm.setData('sections', next);
                                        }}
                                    />
                                    <select
                                        value={sec.classroom_id}
                                        onChange={(e) => {
                                            const next = [...createForm.data.sections];
                                            next[idx] = { ...sec, classroom_id: e.target.value };
                                            createForm.setData('sections', next);
                                        }}
                                        className="h-9 rounded-md border bg-background px-2 text-sm"
                                    >
                                        <option value="">{isAr ? 'اختر القاعة (المبنى / الدور / الرقم)' : 'Link Classroom (Building / Floor / Room)'}</option>
                                        {classrooms.map((c) => (
                                            <option key={c.id} value={c.id}>
                                                {c.name} — {[c.building, c.floor, c.room_number].filter(Boolean).join(' / ')}
                                            </option>
                                        ))}
                                    </select>
                                    <Input
                                        type="number"
                                        value={sec.capacity}
                                        onChange={(e) => {
                                            const next = [...createForm.data.sections];
                                            next[idx] = { ...sec, capacity: Number(e.target.value) };
                                            createForm.setData('sections', next);
                                        }}
                                    />
                                </div>
                            ))}

                            <div className="flex gap-2">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={() =>
                                        createForm.setData('sections', [
                                            ...createForm.data.sections,
                                            { section_name: String.fromCharCode(65 + createForm.data.sections.length), classroom_id: '', capacity: 28 },
                                        ])
                                    }
                                >
                                    <Plus className="me-1 h-4 w-4" />
                                    {isAr ? 'إضافة فصل آخر' : 'Add Another Class'}
                                </Button>
                                <Button type="submit" size="sm" disabled={createForm.processing}>
                                    {isAr ? 'حفظ الفصول' : 'Save Classes'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            {/* Filters */}
            <Card className="mb-4">
                <CardContent className="grid gap-3 p-4 md:grid-cols-5">
                    <Input value={search} onChange={(e) => setSearch(e.target.value)} placeholder={isAr ? 'بحث فوري بالاسم أو الرقم الطلابي...' : 'Instant search by name or Student ID...'} />
                    <select value={yearId} onChange={(e) => setYearId(e.target.value)} className="h-9 rounded-md border bg-background px-2 text-sm">
                        {academicYears.map((y) => <option key={y.id} value={y.id}>{localized(y)}</option>)}
                    </select>
                    <select value={gradeId} onChange={(e) => { setGradeId(e.target.value); setClassId(''); }} className="h-9 rounded-md border bg-background px-2 text-sm">
                        <option value="">{isAr ? 'كل الصفوف' : 'All Grades'}</option>
                        {grades.map((g) => <option key={g.id} value={g.id}>{localized(g)}</option>)}
                    </select>
                    <select value={classId} onChange={(e) => setClassId(e.target.value)} className="h-9 rounded-md border bg-background px-2 text-sm">
                        <option value="">{isAr ? 'كل الفصول' : 'All Classes'}</option>
                        <option value="unassigned">{isAr ? 'غير موزّعين فقط' : 'Unassigned Only'}</option>
                        {classes.map((c) => <option key={c.id} value={c.id}>{localized(c)} ({c.enrolled_count}/{c.capacity})</option>)}
                    </select>
                    {educationalSystems.length > 1 && (
                        <select value={systemId} onChange={(e) => setSystemId(e.target.value)} className="h-9 rounded-md border bg-background px-2 text-sm">
                            <option value="">{isAr ? 'كل الأنظمة' : 'All Systems'}</option>
                            {educationalSystems.map((s) => <option key={s.id} value={s.id}>{localized(s)}</option>)}
                        </select>
                    )}
                </CardContent>
            </Card>

            {/* Grade Classes Cards */}
            {classes.length > 0 && (
                <div className="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    {classes.map((cls) => (
                        <div key={cls.id} className="rounded-lg border bg-card p-3 text-sm">
                            <div className="flex items-center justify-between font-semibold">
                                <span>{localized(cls)}</span>
                                <Badge variant="secondary">{cls.enrolled_count}/{cls.capacity}</Badge>
                            </div>
                            <div className="mt-1 text-xs text-muted-foreground">
                                {cls.classroom
                                    ? `${cls.classroom.building ?? ''} • ${cls.classroom.floor ?? ''} • Room ${cls.classroom.room_number ?? cls.classroom.code}`
                                    : isAr ? 'غير مرتبط بقاعة بعد' : 'No classroom linked'}
                            </div>
                        </div>
                    ))}
                </div>
            )}

            {/* Bulk Assign Bar */}
            {selectedIds.length > 0 && (
                <div className="mb-4 flex flex-wrap items-center gap-3 rounded-lg border border-primary/40 bg-primary/5 p-3 text-sm">
                    <span className="font-medium">{isAr ? `تم تحديد ${selectedIds.length} طالب` : `${selectedIds.length} student(s) selected`}</span>
                    <select value={targetClassId} onChange={(e) => setTargetClassId(e.target.value)} className="h-9 rounded-md border bg-background px-3 text-sm">
                        <option value="">{isAr ? 'اختر الفصل المستهدف...' : 'Select target class...'}</option>
                        {classes.map((c) => <option key={c.id} value={c.id}>{localized(c)}</option>)}
                    </select>
                    <Button size="sm" onClick={assignSelected} disabled={!targetClassId}>
                        {isAr ? 'توزيع على الفصل' : 'Assign to Class'}
                    </Button>
                </div>
            )}

            {/* Students Table (15/page) */}
            <Card>
                <CardContent className="overflow-x-auto p-0">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/40 text-xs uppercase text-muted-foreground">
                            <tr>
                                <th className="w-10 p-3"></th>
                                <th className="p-3 text-start">{isAr ? 'الرقم الطلابي' : 'Student ID'}</th>
                                <th className="p-3 text-start">{isAr ? 'اسم الطالب' : 'Student Name'}</th>
                                <th className="p-3 text-start">{isAr ? 'الصف الدراسي' : 'Grade'}</th>
                                <th className="p-3 text-start">{isAr ? 'الفصل / القاعة' : 'Class / Classroom'}</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {enrollments.data.map((row) => (
                                <tr key={row.id} className="hover:bg-muted/20">
                                    <td className="p-3">
                                        <input type="checkbox" checked={selectedIds.includes(row.id)} onChange={() => toggleSelect(row.id)} />
                                    </td>
                                    <td className="p-3"><LtrText className="font-mono text-xs">{row.student?.student_number ?? '—'}</LtrText></td>
                                    <td className="p-3 font-medium">{studentName(row)}</td>
                                    <td className="p-3">{localized(row.grade_level)}</td>
                                    <td className="p-3">
                                        {row.school_class ? (
                                            <div>
                                                <span className="font-medium">{localized(row.school_class)}</span>
                                                {row.school_class.classroom && (
                                                    <span className="ms-2 text-xs text-muted-foreground">
                                                        ({[row.school_class.classroom.building, row.school_class.classroom.floor, row.school_class.classroom.room_number].filter(Boolean).join(' / ')})
                                                    </span>
                                                )}
                                            </div>
                                        ) : (
                                            <Badge variant="outline">{isAr ? 'غير موزّع' : 'Unassigned'}</Badge>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </CardContent>
            </Card>

            {enrollments.links.length > 3 && (
                <div className="mt-4 flex flex-wrap justify-end gap-1.5">
                    {enrollments.links.map((link, idx) => (
                        <Button
                            key={idx}
                            size="sm"
                            variant={link.active ? 'default' : 'outline'}
                            disabled={!link.url}
                            onClick={() => link.url && router.visit(link.url, { preserveState: true })}
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    ))}
                </div>
            )}
        </>
    );
}
