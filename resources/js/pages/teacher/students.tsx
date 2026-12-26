import { Head, router } from '@inertiajs/react';
import { Eye, GraduationCap, Search, Users } from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useLocale } from '@/lib/i18n';
import { PaginationBar } from '@/components/shared/pagination-bar';
import type { ScopedStudentProfile, TeacherStudentsProps } from './types';
import { priorityBadgeClass, statusBadgeClass } from './types';

export default function TeacherStudents({
    filters,
    students,
    selected_student_profile,
    options,
}: TeacherStudentsProps) {
    const { t, formatDate } = useLocale();

    useBreadcrumbs([
        { title: t('teacher_portal.title'), href: '/teacher' },
        { title: t('teacher_portal.tab_students'), href: '/teacher/students' },
    ]);

    const [search, setSearch] = useState(filters.search);
    const [classId, setClassId] = useState(filters.school_class_id ? String(filters.school_class_id) : '');

    useInstantSearch('/teacher/students', {
        search: search || undefined,
        school_class_id: classId || undefined,
    });

    const [profileOpen, setProfileOpen] = useState(Boolean(selected_student_profile));
    const [profileLoading, setProfileLoading] = useState(false);
    const [profileError, setProfileError] = useState<string | null>(null);
    const [profile, setProfile] = useState<ScopedStudentProfile | null>(selected_student_profile);

    const openStudentProfile = async (studentId: number) => {
        setProfileOpen(true);
        setProfileLoading(true);
        setProfileError(null);
        setProfile(null);

        try {
            const response = await fetch(`/teacher/students/${studentId}`, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(t('teacher_portal.student_profile_error'));
            }

            const data = (await response.json()) as ScopedStudentProfile;
            setProfile(data);
        } catch {
            setProfileError(t('teacher_portal.student_profile_error'));
        } finally {
            setProfileLoading(false);
        }
    };

    const handlePageChange = (page: number) => {
        router.get(
            '/teacher/students',
            {
                search: search || undefined,
                school_class_id: classId || undefined,
                students_page: page,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <div className="space-y-6">
            <Head title={t('teacher_portal.tab_students')} />

            <PageHeader
                title={t('teacher_portal.tab_students')}
                description={t('teacher_portal.students_page_desc')}
            />

            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <StatCard label={t('teacher_portal.kpi_assigned_students')} value={students.total} icon={Users} />
                <StatCard label={t('teacher_portal.kpi_assigned_classes')} value={options.classes.length} icon={GraduationCap} />
                <StatCard label={t('teacher_portal.kpi_assigned_subjects')} value={options.subjects.length} icon={Eye} />
            </div>

            <Card>
                <CardContent className="space-y-4 pt-6">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute top-1/2 start-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder={t('teacher_portal.search_students_placeholder')}
                                className="ps-9"
                            />
                        </div>
                        <Select value={classId || 'all'} onValueChange={(v) => setClassId(v === 'all' ? '' : v)}>
                            <SelectTrigger className="w-full sm:w-64">
                                <SelectValue placeholder={t('teacher_portal.filter_all_classes')} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{t('teacher_portal.filter_all_classes')}</SelectItem>
                                {options.classes.map((cls) => (
                                    <SelectItem key={cls.id} value={String(cls.id)}>
                                        {cls.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    {students.data.length === 0 ? (
                        <EmptyState
                            title={t('teacher_portal.students_empty_title')}
                            description={t('teacher_portal.students_empty_desc')}
                            icon={Users}
                        />
                    ) : (
                        <>
                            <div className="overflow-x-auto rounded-md border">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead className="text-start">{t('teacher_portal.col_student_number')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_student_name')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_class')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_grade_level')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_branch')}</TableHead>
                                            <TableHead className="text-end">{t('teacher_portal.col_actions')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {students.data.map((student) => (
                                            <TableRow key={student.id}>
                                                <TableCell className="font-mono text-xs">{student.student_number ?? '—'}</TableCell>
                                                <TableCell className="font-medium">{student.full_name}</TableCell>
                                                <TableCell>{student.class_name}</TableCell>
                                                <TableCell>{student.grade_level_name}</TableCell>
                                                <TableCell>{student.branch_name}</TableCell>
                                                <TableCell className="text-end">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => void openStudentProfile(student.id)}
                                                    >
                                                        <Eye className="me-1.5 size-3.5" />
                                                        {t('teacher_portal.view_academic_profile')}
                                                    </Button>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <PaginationBar
                                currentPage={students.current_page}
                                lastPage={students.last_page}
                                total={students.total}
                                onPageChange={handlePageChange}
                            />
                        </>
                    )}
                </CardContent>
            </Card>

            {/* Scoped Academic Profile Dialog */}
            <Dialog open={profileOpen} onOpenChange={setProfileOpen}>
                <DialogContent className="flex max-h-[88vh] max-w-3xl flex-col overflow-hidden p-0">
                    <DialogHeader className="border-b px-6 py-4 text-start">
                        <DialogTitle>
                            {profile ? profile.student.full_name : t('teacher_portal.student_profile_title')}
                        </DialogTitle>
                        <DialogDescription>{t('teacher_portal.student_profile_desc')}</DialogDescription>
                    </DialogHeader>

                    <div className="flex-1 space-y-5 overflow-y-auto px-6 py-4">
                        {profileLoading && (
                            <div className="flex items-center justify-center py-12">
                                <Spinner className="size-6" />
                            </div>
                        )}

                        {profileError && (
                            <p className="rounded-md border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive">
                                {profileError}
                            </p>
                        )}

                        {profile && (
                            <>
                                <div className="flex flex-wrap items-center gap-2 rounded-lg border bg-muted/30 p-3 text-sm">
                                    {profile.student.student_number && (
                                        <Badge variant="outline" className="font-mono">
                                            {profile.student.student_number}
                                        </Badge>
                                    )}
                                    {profile.student.class_name && <Badge variant="secondary">{profile.student.class_name}</Badge>}
                                    {profile.student.grade_level_name && <Badge variant="outline">{profile.student.grade_level_name}</Badge>}
                                    {profile.student.branch_name && <Badge variant="outline">{profile.student.branch_name}</Badge>}
                                </div>

                                <div className="space-y-2">
                                    <h4 className="text-sm font-semibold">{t('teacher_portal.profile_subjects_taught')}</h4>
                                    <div className="flex flex-wrap gap-1.5">
                                        {profile.subjects_taught.map((sub) => (
                                            <Badge key={sub.id} variant="outline">
                                                {sub.name}
                                            </Badge>
                                        ))}
                                    </div>
                                </div>

                                <div className="grid gap-4 md:grid-cols-2">
                                    <div className="space-y-2">
                                        <h4 className="text-sm font-semibold">{t('teacher_portal.profile_grades')}</h4>
                                        {profile.grades.length === 0 ? (
                                            <p className="text-xs text-muted-foreground">{t('teacher_portal.no_records')}</p>
                                        ) : (
                                            <div className="space-y-1.5">
                                                {profile.grades.slice(0, 6).map((g) => (
                                                    <div key={g.id} className="flex items-center justify-between rounded border px-3 py-2 text-xs">
                                                        <span>{g.subject_name}</span>
                                                        <span className="font-semibold tabular-nums">
                                                            {g.score ?? '—'} / {g.max_score ?? '—'}
                                                        </span>
                                                    </div>
                                                ))}
                                            </div>
                                        )}
                                    </div>

                                    <div className="space-y-2">
                                        <h4 className="text-sm font-semibold">{t('teacher_portal.profile_attendance')}</h4>
                                        {profile.attendance.length === 0 ? (
                                            <p className="text-xs text-muted-foreground">{t('teacher_portal.no_records')}</p>
                                        ) : (
                                            <div className="space-y-1.5">
                                                {profile.attendance.slice(0, 6).map((a) => (
                                                    <div key={a.id} className="flex items-center justify-between rounded border px-3 py-2 text-xs">
                                                        <span>{a.session_date ? formatDate(a.session_date) : '—'}</span>
                                                        <Badge className={statusBadgeClass(a.recorded_status)}>
                                                            {a.recorded_status}
                                                        </Badge>
                                                    </div>
                                                ))}
                                            </div>
                                        )}
                                    </div>
                                </div>

                                <div className="space-y-2">
                                    <h4 className="text-sm font-semibold">{t('teacher_portal.profile_homework')}</h4>
                                    {profile.homework.length === 0 ? (
                                        <p className="text-xs text-muted-foreground">{t('teacher_portal.no_records')}</p>
                                    ) : (
                                        <div className="space-y-1.5">
                                            {profile.homework.slice(0, 5).map((hw) => (
                                                <div key={hw.id} className="flex items-center justify-between rounded border px-3 py-2 text-xs">
                                                    <div>
                                                        <p className="font-medium">{hw.homework_title}</p>
                                                        <p className="text-muted-foreground">{hw.subject_name}</p>
                                                    </div>
                                                    <div className="flex items-center gap-2">
                                                        {hw.earned_score !== null && (
                                                            <span className="tabular-nums font-medium">
                                                                {hw.earned_score}/{hw.max_score ?? '—'}
                                                            </span>
                                                        )}
                                                        <Badge className={statusBadgeClass(hw.status)}>{hw.status}</Badge>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>

                                <div className="grid gap-4 md:grid-cols-2">
                                    <div className="space-y-2">
                                        <h4 className="text-sm font-semibold">{t('teacher_portal.profile_notes')}</h4>
                                        {profile.notes.length === 0 ? (
                                            <p className="text-xs text-muted-foreground">{t('teacher_portal.no_records')}</p>
                                        ) : (
                                            <div className="space-y-1.5">
                                                {profile.notes.slice(0, 5).map((n) => (
                                                    <div key={n.id} className="rounded border p-2.5 text-xs">
                                                        <div className="flex items-center justify-between gap-2">
                                                            <Badge variant="outline">{t(`teacher_portal.note_category_${n.category}`)}</Badge>
                                                            <span className="text-muted-foreground">{formatDate(n.note_date)}</span>
                                                        </div>
                                                        <p className="mt-1">{n.content}</p>
                                                    </div>
                                                ))}
                                            </div>
                                        )}
                                    </div>

                                    <div className="space-y-2">
                                        <h4 className="text-sm font-semibold">{t('teacher_portal.profile_referrals')}</h4>
                                        {profile.referrals.length === 0 ? (
                                            <p className="text-xs text-muted-foreground">{t('teacher_portal.no_records')}</p>
                                        ) : (
                                            <div className="space-y-1.5">
                                                {profile.referrals.slice(0, 5).map((r) => (
                                                    <div key={r.id} className="rounded border p-2.5 text-xs">
                                                        <div className="flex items-center justify-between gap-2">
                                                            <span className="font-mono">{r.referral_number}</span>
                                                            <div className="flex gap-1">
                                                                <Badge className={priorityBadgeClass(r.priority)}>
                                                                    {t(`teacher_portal.priority_${r.priority}`)}
                                                                </Badge>
                                                                <Badge className={statusBadgeClass(r.status)}>
                                                                    {t(`teacher_portal.referral_status_${r.status}`)}
                                                                </Badge>
                                                            </div>
                                                        </div>
                                                        <p className="mt-1 text-muted-foreground">{r.reason}</p>
                                                    </div>
                                                ))}
                                            </div>
                                        )}
                                    </div>
                                </div>
                            </>
                        )}
                    </div>
                </DialogContent>
            </Dialog>
        </div>
    );
}
