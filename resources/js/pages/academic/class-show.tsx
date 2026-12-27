import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Building2,
    FileSpreadsheet,
    Printer,
    Search,
    UserMinus,
    UserPlus,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { PaginationBar, type LaravelPaginatorLike } from '@/components/shared/pagination-bar';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type EnrolledRow = {
    enrollment_id: number;
    student_id: number;
    student_number: string;
    name_en: string;
    name_ar: string;
    avatar_url: string | null;
    gender: string;
    guardian_name_en: string;
    guardian_name_ar: string;
    guardian_phone: string;
};

type UnassignedRow = {
    enrollment_id: number;
    student_id: number;
    student_number: string;
    name_en: string;
    name_ar: string;
};

type Props = {
    schoolClass: {
        id: number;
        name_en: string;
        name_ar: string;
        code: string;
        section_name: string;
        capacity: number;
        occupied_count: number;
        remaining_capacity: number;
        academic_year_en: string;
        academic_year_ar: string;
        branch_en: string;
        branch_ar: string;
        grade_en: string;
        grade_ar: string;
        classroom: {
            id: number;
            name: string;
            code: string;
            building: string | null;
            floor: string | null;
            room_number: string;
        } | null;
    };
    students: LaravelPaginatorLike & { data: EnrolledRow[] };
    unassignedStudents: UnassignedRow[];
    filters: { search: string };
};

export default function AcademicClassRosterPage({ schoolClass, students, unassignedStudents, filters }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';
    const classTitle = isAr ? schoolClass.name_ar : schoolClass.name_en;

    useBreadcrumbs([
        { title: isAr ? 'الهيكل الأكاديمي' : 'Academics', href: '/academic' },
        { title: isAr ? 'الفصول الدراسية' : 'Classes', href: '/academic/classes' },
        { title: classTitle, href: `/academic/classes/${schoolClass.id}` },
    ]);

    const [search, setSearch] = useState(filters.search);
    const [addOpen, setAddOpen] = useState(false);
    const [modalSearch, setModalSearch] = useState('');
    const [removingId, setRemovingId] = useState<number | null>(null);

    const assignForm = useForm({
        student_ids: [] as number[],
    });

    const filteredUnassigned = useMemo(() => {
        const q = modalSearch.trim().toLowerCase();
        if (!q) return unassignedStudents;
        return unassignedStudents.filter(
            (s) =>
                s.name_en.toLowerCase().includes(q) ||
                s.name_ar.toLowerCase().includes(q) ||
                s.student_number.toLowerCase().includes(q),
        );
    }, [unassignedStudents, modalSearch]);

    const remainingAfterSelection = schoolClass.remaining_capacity - assignForm.data.student_ids.length;

    const toggleSelect = (studentId: number) => {
        const curr = assignForm.data.student_ids;
        if (curr.includes(studentId)) {
            assignForm.setData('student_ids', curr.filter((x) => x !== studentId));
        } else if (remainingAfterSelection > 0) {
            assignForm.setData('student_ids', [...curr, studentId]);
        }
    };

    const submitAssign = () => {
        assignForm.post(`/academic/classes/${schoolClass.id}/assign-students`, {
            preserveScroll: true,
            onSuccess: () => {
                assignForm.reset();
                setAddOpen(false);
            },
        });
    };

    const removeStudent = (studentId: number) => {
        setRemovingId(studentId);
        router.delete(`/academic/classes/${schoolClass.id}/students/${studentId}`, {
            preserveScroll: true,
            onFinish: () => setRemovingId(null),
        });
    };

    const roomLabel = schoolClass.classroom
        ? [schoolClass.classroom.building, schoolClass.classroom.floor, schoolClass.classroom.room_number]
              .filter(Boolean)
              .join(' · ')
        : (isAr ? 'غير محددة' : 'Not Assigned');

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={`${classTitle} — ${isAr ? 'قائمة طلاب الفصل' : 'Class Roster'}`} />

            {/* Class Summary Header */}
            <Card className="border-primary/20 bg-white">
                <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div className="space-y-1.5">
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-xl font-bold">{classTitle}</h1>
                            <Badge variant="outline">{isAr ? schoolClass.grade_ar : schoolClass.grade_en}</Badge>
                            <Badge variant="secondary">{isAr ? schoolClass.academic_year_ar : schoolClass.academic_year_en}</Badge>
                            <Badge className={schoolClass.remaining_capacity > 0 ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white'} dir="ltr">
                                {schoolClass.occupied_count} / {schoolClass.capacity}
                            </Badge>
                        </div>
                        <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                            <Building2 className="size-3.5" />
                            <span>{isAr ? 'القاعة الثابتة:' : 'Classroom:'} <strong>{roomLabel}</strong></span>
                            <span>·</span>
                            <span>{isAr ? schoolClass.branch_ar : schoolClass.branch_en}</span>
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Button size="sm" onClick={() => setAddOpen(true)} disabled={schoolClass.remaining_capacity <= 0}>
                            <UserPlus className="me-1.5 size-4" />
                            {isAr ? 'إضافة طلاب للفصل' : 'Add Students to Class'}
                        </Button>
                        <Button asChild size="sm" variant="outline">
                            <a href={`/academic/classes/${schoolClass.id}/export/xlsx`}>
                                <FileSpreadsheet className="me-1.5 size-4" />
                                Excel
                            </a>
                        </Button>
                        <Button asChild size="sm" variant="outline">
                            <a href={`/academic/classes/${schoolClass.id}/export/pdf`} target="_blank" rel="noreferrer">
                                <Printer className="me-1.5 size-4" />
                                PDF
                            </a>
                        </Button>
                        <Button asChild size="sm" variant="ghost">
                            <Link href="/academic/classes">
                                {isAr ? <ArrowRight className="me-1 size-4" /> : <ArrowLeft className="me-1 size-4" />}
                                {isAr ? 'الفصول' : 'Classes'}
                            </Link>
                        </Button>
                    </div>
                </CardContent>
            </Card>

            {/* Search */}
            <Card className="bg-white">
                <CardContent className="p-4">
                    <div className="relative max-w-md">
                        <Search className="pointer-events-none absolute start-3 top-2.5 size-4 text-muted-foreground" />
                        <Input
                            className="ps-9"
                            placeholder={isAr ? 'بحث باسم الطالب أو رقمه...' : 'Search by student name or number...'}
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) =>
                                e.key === 'Enter' &&
                                router.get(`/academic/classes/${schoolClass.id}`, { search }, { preserveState: true, replace: true })
                            }
                        />
                    </div>
                </CardContent>
            </Card>

            {/* Enrolled Students Table */}
            <Card className="bg-white">
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{isAr ? 'الطالب' : 'Student'}</TableHead>
                                    <TableHead>{isAr ? 'النوع' : 'Gender'}</TableHead>
                                    <TableHead>{isAr ? 'ولي الأمر' : 'Guardian'}</TableHead>
                                    <TableHead>{isAr ? 'هاتف ولي الأمر' : 'Guardian Phone'}</TableHead>
                                    <TableHead className="text-end">{isAr ? 'إجراء' : 'Action'}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {students.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={5} className="py-10 text-center text-sm text-muted-foreground">
                                            {isAr ? 'لا يوجد طلاب مسجلون في هذا الفصل بعد.' : 'No students enrolled in this class yet.'}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    students.data.map((row) => (
                                        <TableRow key={row.enrollment_id}>
                                            <TableCell>
                                                <div className="flex items-center gap-2.5">
                                                    <UserAvatar src={row.avatar_url} name={isAr ? row.name_ar : row.name_en} size="sm" />
                                                    <div>
                                                        <Link href={`/students/${row.student_id}`} className="font-medium hover:underline">
                                                            {isAr ? row.name_ar : row.name_en}
                                                        </Link>
                                                        <p className="font-mono text-xs text-muted-foreground">{row.student_number}</p>
                                                    </div>
                                                </div>
                                            </TableCell>
                                            <TableCell className="text-xs">
                                                {isAr ? (row.gender === 'female' ? 'أنثى' : row.gender === 'male' ? 'ذكر' : '—') : row.gender || '—'}
                                            </TableCell>
                                            <TableCell className="text-xs">{isAr ? row.guardian_name_ar : row.guardian_name_en}</TableCell>
                                            <TableCell className="font-mono text-xs" dir="ltr">{row.guardian_phone}</TableCell>
                                            <TableCell className="text-end">
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    className="text-rose-600"
                                                    disabled={removingId === row.student_id}
                                                    onClick={() => removeStudent(row.student_id)}
                                                >
                                                    <UserMinus className="me-1 size-3.5" />
                                                    {isAr ? 'إزالة' : 'Remove'}
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>
                    <div className="p-4">
                        <PaginationBar paginator={students} />
                    </div>
                </CardContent>
            </Card>

            {/* Add Unassigned Students Modal */}
            <FormDialog
                open={addOpen}
                onOpenChange={setAddOpen}
                title={isAr ? 'إضافة طلاب غير مسكّنين للفصل' : 'Add Unassigned Students to Class'}
                submitLabel={isAr ? `تسكين المحددين (${assignForm.data.student_ids.length})` : `Assign Selected (${assignForm.data.student_ids.length})`}
                processing={assignForm.processing}
                onSubmit={submitAssign}
            >
                <div className="space-y-3">
                    <div className="flex items-center justify-between rounded-lg border bg-slate-50 px-3 py-2 text-xs">
                        <span>{isAr ? 'يظهر فقط طلاب نفس الصف غير المسكّنين بأي فصل' : 'Showing only unassigned students in the same grade'}</span>
                        <Badge variant={remainingAfterSelection > 0 ? 'default' : 'destructive'}>
                            {isAr ? `متبقي ${remainingAfterSelection} مقعد` : `${remainingAfterSelection} seats left`}
                        </Badge>
                    </div>

                    <Input
                        placeholder={isAr ? 'بحث في الطلاب غير المسكّنين...' : 'Search unassigned students...'}
                        value={modalSearch}
                        onChange={(e) => setModalSearch(e.target.value)}
                    />

                    <div className="max-h-64 space-y-1.5 overflow-y-auto rounded-md border p-2">
                        {filteredUnassigned.length === 0 ? (
                            <p className="py-6 text-center text-xs text-muted-foreground">
                                {isAr ? 'جميع طلاب هذا الصف مسكّنون في فصول بالفعل.' : 'All students in this grade are already assigned to classes.'}
                            </p>
                        ) : (
                            filteredUnassigned.map((st) => {
                                const checked = assignForm.data.student_ids.includes(st.student_id);
                                return (
                                    <label
                                        key={st.enrollment_id}
                                        className="flex cursor-pointer items-center justify-between rounded-md border px-3 py-2 text-xs hover:bg-slate-50"
                                    >
                                        <div className="flex items-center gap-2">
                                            <input
                                                type="checkbox"
                                                checked={checked}
                                                disabled={!checked && remainingAfterSelection <= 0}
                                                onChange={() => toggleSelect(st.student_id)}
                                            />
                                            <span className="font-medium">{isAr ? st.name_ar : st.name_en}</span>
                                        </div>
                                        <span className="font-mono text-muted-foreground">{st.student_number}</span>
                                    </label>
                                );
                            })
                        )}
                    </div>
                </div>
            </FormDialog>
        </div>
    );
}
