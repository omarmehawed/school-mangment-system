import { Head, router, useForm } from '@inertiajs/react';
import { CalendarDays, Edit3, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { ExamCountdownBanner, type ExamTimetableItem } from '@/components/examinations/exam-countdown-banner';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useGlobalContext } from '@/hooks/use-global-context';
import { useLocale } from '@/lib/i18n';

type NamedOption = { id: number; name_en: string; name_ar: string };
type ClassroomOption = {
    id: number;
    branch_id: number;
    name: string;
    code: string;
    building: string | null;
    floor: string | null;
    room_number: string | null;
    capacity: number;
};

type Props = {
    entries: ExamTimetableItem[];
    serverTime: string;
    filters: {
        academic_year_id: number | null;
        academic_term_id: number | null;
        branch_id: number | null;
        grade_level_id: number | null;
        status: string;
    };
    options: {
        academicYears: Array<NamedOption & { is_current?: boolean }>;
        terms: Array<NamedOption & { academic_year_id: number }>;
        branches: NamedOption[];
        grades: NamedOption[];
        subjects: NamedOption[];
        classrooms?: ClassroomOption[];
    };
    can: { manage: boolean };
};

export default function AdminExamTimetablePage({ entries, serverTime, filters, options, can }: Props) {
    const { locale, localized } = useLocale();
    const { activeBranchId, activeAcademicYearId } = useGlobalContext();
    const isAr = locale === 'ar';
    const classrooms = options.classrooms ?? [];

    useBreadcrumbs([
        { title: isAr ? 'الامتحانات' : 'Examinations', href: '/examinations' },
        { title: isAr ? 'جدول الامتحانات' : 'Exam Timetable', href: '/examinations/timetable' },
    ]);

    const [createOpen, setCreateOpen] = useState(false);
    const [editing, setEditing] = useState<ExamTimetableItem | null>(null);

    const createForm = useForm({
        academic_year_id: String(activeAcademicYearId ?? filters.academic_year_id ?? options.academicYears[0]?.id ?? ''),
        academic_term_id: options.terms[0]?.id ? String(options.terms[0].id) : '',
        branch_id: String(activeBranchId ?? options.branches[0]?.id ?? ''),
        grade_level_id: options.grades[0]?.id ? String(options.grades[0].id) : '',
        subject_id: options.subjects[0]?.id ? String(options.subjects[0].id) : '',
        exam_date: new Date().toISOString().slice(0, 10),
        start_time: '09:00',
        end_time: '11:00',
        room_or_committee: '',
        room_ids: [] as number[],
        notes: '',
        status: 'published',
    });

    const editForm = useForm({
        academic_term_id: '',
        grade_level_id: '',
        subject_id: '',
        exam_date: '',
        start_time: '09:00',
        end_time: '11:00',
        room_or_committee: '',
        room_ids: [] as number[],
        notes: '',
        status: 'published',
    });

    const toggleCreateRoom = (id: number) => {
        const list = createForm.data.room_ids;
        createForm.setData('room_ids', list.includes(id) ? list.filter((x) => x !== id) : [...list, id]);
    };

    const toggleEditRoom = (id: number) => {
        const list = editForm.data.room_ids;
        editForm.setData('room_ids', list.includes(id) ? list.filter((x) => x !== id) : [...list, id]);
    };

    const applyFilters = (patch: Record<string, string | number | null>) => {
        const merged = { ...filters, ...patch };
        const next: Record<string, string | number> = {};
        Object.entries(merged).forEach(([k, v]) => {
            if (v !== null && v !== undefined && v !== '' && v !== 'all') next[k] = v as string | number;
        });
        router.get('/examinations/timetable', next, { preserveState: true, preserveScroll: true });
    };

    const submitCreate = (e: React.FormEvent) => {
        e.preventDefault();
        createForm.post('/examinations/timetable', {
            preserveScroll: true,
            onSuccess: () => {
                setCreateOpen(false);
                createForm.reset('room_or_committee', 'notes');
            },
        });
    };

    const openEdit = (row: ExamTimetableItem) => {
        setEditing(row);
        editForm.setData({
            academic_term_id: row.academic_term_id ? String(row.academic_term_id) : '',
            grade_level_id: String(row.grade_level_id),
            subject_id: String(row.subject_id),
            exam_date: row.exam_date,
            start_time: row.start_time,
            end_time: row.end_time,
            room_or_committee: row.room_or_committee ?? '',
            room_ids: ((row as unknown as { room_ids?: number[] }).room_ids ?? []),
            notes: row.notes ?? '',
            status: row.status,
        });
    };

    const submitEdit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!editing) return;
        editForm.patch(`/examinations/timetable/${editing.id}`, {
            preserveScroll: true,
            onSuccess: () => setEditing(null),
        });
    };

    const deleteEntry = (id: number) => {
        router.delete(`/examinations/timetable/${id}`, { preserveScroll: true });
    };

    return (
        <div className="space-y-6">
            <Head title={isAr ? 'جدول الامتحانات' : 'Exam Timetable'} />

            <PageHeader
                title={isAr ? 'إدارة جدول الامتحانات' : 'Exam Timetable Management'}
                description={
                    isAr
                        ? 'إنشاء ونشر جداول الامتحانات حسب العام الدراسي والفصل الدراسي والصف والمادة واللجنة.'
                        : 'Create, edit, and publish exam timetables by academic year, term, grade level, subject, and room/committee.'
                }
                actions={
                    can.manage ? (
                        <Button onClick={() => setCreateOpen(true)}>
                            <Plus className="me-1.5 h-4 w-4" />
                            {isAr ? 'إضافة موعد امتحان' : 'Add Exam Slot'}
                        </Button>
                    ) : null
                }
            />

            <ExamCountdownBanner entries={entries} serverTime={serverTime} showGrade />

            {/* Filters */}
            <Card className="bg-white">
                <CardContent className="grid gap-3 pt-4 sm:grid-cols-2 lg:grid-cols-5">
                    <Select
                        value={filters.academic_year_id ? String(filters.academic_year_id) : 'all'}
                        onValueChange={(v) => applyFilters({ academic_year_id: v, academic_term_id: null })}
                    >
                        <SelectTrigger><SelectValue placeholder={isAr ? 'العام الدراسي' : 'Academic Year'} /></SelectTrigger>
                        <SelectContent>
                            {options.academicYears.map((y) => (
                                <SelectItem key={y.id} value={String(y.id)}>{localized(y)}</SelectItem>
                            ))}
                        </SelectContent>
                    </Select>

                    <Select
                        value={filters.academic_term_id ? String(filters.academic_term_id) : 'all'}
                        onValueChange={(v) => applyFilters({ academic_term_id: v })}
                    >
                        <SelectTrigger><SelectValue placeholder={isAr ? 'الفصل الدراسي' : 'All Terms'} /></SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{isAr ? 'كل الفصول الدراسية' : 'All Terms'}</SelectItem>
                            {options.terms.map((tm) => (
                                <SelectItem key={tm.id} value={String(tm.id)}>{localized(tm)}</SelectItem>
                            ))}
                        </SelectContent>
                    </Select>

                    <Select
                        value={filters.branch_id ? String(filters.branch_id) : 'all'}
                        onValueChange={(v) => applyFilters({ branch_id: v })}
                    >
                        <SelectTrigger><SelectValue placeholder={isAr ? 'الفرع' : 'All Branches'} /></SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{isAr ? 'كل الفروع' : 'All Branches'}</SelectItem>
                            {options.branches.map((b) => (
                                <SelectItem key={b.id} value={String(b.id)}>{localized(b)}</SelectItem>
                            ))}
                        </SelectContent>
                    </Select>

                    <Select
                        value={filters.grade_level_id ? String(filters.grade_level_id) : 'all'}
                        onValueChange={(v) => applyFilters({ grade_level_id: v })}
                    >
                        <SelectTrigger><SelectValue placeholder={isAr ? 'الصف الدراسي' : 'All Grades'} /></SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{isAr ? 'كل الصفوف' : 'All Grades'}</SelectItem>
                            {options.grades.map((g) => (
                                <SelectItem key={g.id} value={String(g.id)}>{localized(g)}</SelectItem>
                            ))}
                        </SelectContent>
                    </Select>

                    <Select value={filters.status || 'all'} onValueChange={(v) => applyFilters({ status: v })}>
                        <SelectTrigger><SelectValue placeholder={isAr ? 'الحالة' : 'All Statuses'} /></SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{isAr ? 'كل الحالات' : 'All Statuses'}</SelectItem>
                            <SelectItem value="published">{isAr ? 'منشور' : 'Published'}</SelectItem>
                            <SelectItem value="draft">{isAr ? 'مسودة' : 'Draft'}</SelectItem>
                        </SelectContent>
                    </Select>
                </CardContent>
            </Card>

            {/* Timetable Table */}
            <Card className="bg-white">
                <CardHeader className="pb-3">
                    <CardTitle className="flex items-center gap-2 text-base">
                        <CalendarDays className="h-4 w-4 text-primary" />
                        {isAr ? `مواعيد الامتحانات (${entries.length})` : `Scheduled Exam Slots (${entries.length})`}
                    </CardTitle>
                </CardHeader>
                <CardContent className="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{isAr ? 'التاريخ والوقت' : 'Date & Time'}</TableHead>
                                <TableHead>{isAr ? 'الصف' : 'Grade'}</TableHead>
                                <TableHead>{isAr ? 'المادة' : 'Subject'}</TableHead>
                                <TableHead>{isAr ? 'اللجنة / القاعة' : 'Room / Committee'}</TableHead>
                                <TableHead>{isAr ? 'الحالة' : 'Status'}</TableHead>
                                {can.manage && <TableHead className="text-end">{isAr ? 'إجراءات' : 'Actions'}</TableHead>}
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {entries.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={can.manage ? 6 : 5} className="py-10 text-center text-sm text-muted-foreground">
                                        {isAr ? 'لا توجد مواعيد امتحانات مسجلة.' : 'No exam timetable entries scheduled.'}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                entries.map((row) => (
                                    <TableRow key={row.id}>
                                        <TableCell className="text-sm font-medium" dir="ltr">
                                            <div>{row.exam_date}</div>
                                            <div className="text-xs text-muted-foreground">{row.start_time} – {row.end_time}</div>
                                        </TableCell>
                                        <TableCell className="text-sm">{isAr ? row.grade_name_ar : row.grade_name_en}</TableCell>
                                        <TableCell className="font-medium">{isAr ? row.subject_name_ar : row.subject_name_en}</TableCell>
                                        <TableCell className="text-sm text-muted-foreground">{row.room_or_committee || '—'}</TableCell>
                                        <TableCell>
                                            <Badge variant={row.status === 'published' ? 'default' : 'outline'}>
                                                {row.status === 'published' ? (isAr ? 'منشور' : 'Published') : (isAr ? 'مسودة' : 'Draft')}
                                            </Badge>
                                        </TableCell>
                                        {can.manage && (
                                            <TableCell className="text-end">
                                                <div className="flex justify-end gap-1">
                                                    <Button variant="ghost" size="icon" onClick={() => openEdit(row)}>
                                                        <Edit3 className="h-4 w-4" />
                                                    </Button>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        className="text-destructive"
                                                        onClick={() => deleteEntry(row.id)}
                                                    >
                                                        <Trash2 className="h-4 w-4" />
                                                    </Button>
                                                </div>
                                            </TableCell>
                                        )}
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            {/* Create Modal */}
            <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{isAr ? 'إضافة موعد امتحان' : 'Add Exam Timetable Slot'}</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitCreate} className="space-y-3">
                        <div className="grid gap-3 sm:grid-cols-2">
                            {activeBranchId === null && (
                                <div className="space-y-1">
                                    <Label>{isAr ? 'الفرع' : 'Branch'}</Label>
                                    <Select value={createForm.data.branch_id} onValueChange={(v) => createForm.setData('branch_id', v)}>
                                        <SelectTrigger><SelectValue /></SelectTrigger>
                                        <SelectContent>
                                            {options.branches.map((b) => (
                                                <SelectItem key={b.id} value={String(b.id)}>{localized(b)}</SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            )}
                            <div className="space-y-1">
                                <Label>{isAr ? 'الصف الدراسي' : 'Grade Level'}</Label>
                                <Select value={createForm.data.grade_level_id} onValueChange={(v) => createForm.setData('grade_level_id', v)}>
                                    <SelectTrigger><SelectValue /></SelectTrigger>
                                    <SelectContent>
                                        {options.grades.map((g) => (
                                            <SelectItem key={g.id} value={String(g.id)}>{localized(g)}</SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1">
                                <Label>{isAr ? 'المادة' : 'Subject'}</Label>
                                <Select value={createForm.data.subject_id} onValueChange={(v) => createForm.setData('subject_id', v)}>
                                    <SelectTrigger><SelectValue /></SelectTrigger>
                                    <SelectContent>
                                        {options.subjects.map((s) => (
                                            <SelectItem key={s.id} value={String(s.id)}>{localized(s)}</SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1">
                                <Label>{isAr ? 'الحالة' : 'Status'}</Label>
                                <Select value={createForm.data.status} onValueChange={(v) => createForm.setData('status', v)}>
                                    <SelectTrigger><SelectValue /></SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="published">{isAr ? 'منشور' : 'Published'}</SelectItem>
                                        <SelectItem value="draft">{isAr ? 'مسودة' : 'Draft'}</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>
                        <div className="grid gap-3 sm:grid-cols-3">
                            <div className="space-y-1">
                                <Label>{isAr ? 'التاريخ' : 'Exam Date'}</Label>
                                <Input type="date" value={createForm.data.exam_date} onChange={(e) => createForm.setData('exam_date', e.target.value)} required />
                            </div>
                            <div className="space-y-1">
                                <Label>{isAr ? 'وقت البدء' : 'Start Time'}</Label>
                                <Input type="time" value={createForm.data.start_time} onChange={(e) => createForm.setData('start_time', e.target.value)} required />
                            </div>
                            <div className="space-y-1">
                                <Label>{isAr ? 'وقت الانتهاء' : 'End Time'}</Label>
                                <Input type="time" value={createForm.data.end_time} onChange={(e) => createForm.setData('end_time', e.target.value)} required />
                            </div>
                        </div>
                        <div className="space-y-1.5">
                            <Label>{isAr ? 'قاعات / لجان الامتحان (يمكن اختيار أكثر من قاعة)' : 'Exam Rooms / Committees (Multi-select)'}</Label>
                            {classrooms.length > 0 ? (
                                <div className="grid max-h-32 grid-cols-1 gap-1.5 overflow-y-auto rounded-md border p-2 sm:grid-cols-2">
                                    {classrooms.map((r) => (
                                        <label key={r.id} className="flex cursor-pointer items-center gap-2 text-xs">
                                            <input
                                                type="checkbox"
                                                checked={createForm.data.room_ids.includes(r.id)}
                                                onChange={() => toggleCreateRoom(r.id)}
                                            />
                                            <span className="truncate">
                                                {[r.building, r.floor, r.room_number ?? r.code].filter(Boolean).join(' · ')} ({r.capacity})
                                            </span>
                                        </label>
                                    ))}
                                </div>
                            ) : (
                                <Input value={createForm.data.room_or_committee} onChange={(e) => createForm.setData('room_or_committee', e.target.value)} />
                            )}
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setCreateOpen(false)}>{isAr ? 'إلغاء' : 'Cancel'}</Button>
                            <Button type="submit" disabled={createForm.processing}>{isAr ? 'حفظ' : 'Save'}</Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Edit Modal */}
            <Dialog open={editing !== null} onOpenChange={(o) => !o && setEditing(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{isAr ? 'تعديل موعد الامتحان' : 'Edit Exam Slot'}</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitEdit} className="space-y-3">
                        <div className="grid gap-3 sm:grid-cols-3">
                            <div className="space-y-1">
                                <Label>{isAr ? 'التاريخ' : 'Exam Date'}</Label>
                                <Input type="date" value={editForm.data.exam_date} onChange={(e) => editForm.setData('exam_date', e.target.value)} required />
                            </div>
                            <div className="space-y-1">
                                <Label>{isAr ? 'وقت البدء' : 'Start Time'}</Label>
                                <Input type="time" value={editForm.data.start_time} onChange={(e) => editForm.setData('start_time', e.target.value)} required />
                            </div>
                            <div className="space-y-1">
                                <Label>{isAr ? 'وقت الانتهاء' : 'End Time'}</Label>
                                <Input type="time" value={editForm.data.end_time} onChange={(e) => editForm.setData('end_time', e.target.value)} required />
                            </div>
                        </div>
                        <div className="space-y-1.5">
                            <Label>{isAr ? 'قاعات / لجان الامتحان' : 'Exam Rooms / Committees'}</Label>
                            {classrooms.length > 0 ? (
                                <div className="grid max-h-32 grid-cols-1 gap-1.5 overflow-y-auto rounded-md border p-2 sm:grid-cols-2">
                                    {classrooms.map((r) => (
                                        <label key={r.id} className="flex cursor-pointer items-center gap-2 text-xs">
                                            <input
                                                type="checkbox"
                                                checked={editForm.data.room_ids.includes(r.id)}
                                                onChange={() => toggleEditRoom(r.id)}
                                            />
                                            <span className="truncate">
                                                {[r.building, r.floor, r.room_number ?? r.code].filter(Boolean).join(' · ')} ({r.capacity})
                                            </span>
                                        </label>
                                    ))}
                                </div>
                            ) : (
                                <Input value={editForm.data.room_or_committee} onChange={(e) => editForm.setData('room_or_committee', e.target.value)} />
                            )}
                        </div>
                        <div className="space-y-1">
                            <Label>{isAr ? 'الحالة' : 'Status'}</Label>
                            <Select value={editForm.data.status} onValueChange={(v) => editForm.setData('status', v)}>
                                <SelectTrigger><SelectValue /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="published">{isAr ? 'منشور' : 'Published'}</SelectItem>
                                    <SelectItem value="draft">{isAr ? 'مسودة' : 'Draft'}</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setEditing(null)}>{isAr ? 'إلغاء' : 'Cancel'}</Button>
                            <Button type="submit" disabled={editForm.processing}>{isAr ? 'تحديث' : 'Update'}</Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}
