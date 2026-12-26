import { Eye, Search, Users } from 'lucide-react';
import { useEffect, useState } from 'react';
import { EmptyState } from '@/components/feedback/empty-state';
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
import { useLocale } from '@/lib/i18n';
import type { OptionItem, Paginated, ScopedStudentProfile, StudentRosterItem } from '../types';
import { priorityBadgeClass, statusBadgeClass } from '../types';
import { PaginationBar } from '@/components/shared/pagination-bar';

type StudentsTabProps = {
    students: Paginated<StudentRosterItem>;
    classes: OptionItem[];
    search: string;
    selectedClassId: number | null;
    initialSelectedProfile?: ScopedStudentProfile | null;
    onSearchChange: (value: string) => void;
    onClassFilterChange: (classId: number | null) => void;
    onPageChange: (page: number) => void;
};

export function StudentsTab({
    students,
    classes,
    search,
    selectedClassId,
    initialSelectedProfile = null,
    onSearchChange,
    onClassFilterChange,
    onPageChange,
}: StudentsTabProps) {
    const { t } = useLocale();
    const [searchInput, setSearchInput] = useState(search);
    const [profileOpen, setProfileOpen] = useState(Boolean(initialSelectedProfile));
    const [profileLoading, setProfileLoading] = useState(false);
    const [profileError, setProfileError] = useState<string | null>(null);
    const [profile, setProfile] = useState<ScopedStudentProfile | null>(initialSelectedProfile);

    useEffect(() => {
        setSearchInput(search);
    }, [search]);

    useEffect(() => {
        if (searchInput === search) {
            return;
        }
        const timer = window.setTimeout(() => {
            onSearchChange(searchInput);
        }, 300);
        return () => window.clearTimeout(timer);
    }, [searchInput, search, onSearchChange]);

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

    return (
        <div className="space-y-4">
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div className="relative flex-1">
                    <Search className="pointer-events-none absolute top-1/2 start-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={searchInput}
                        onChange={(e) => setSearchInput(e.target.value)}
                        placeholder={t('teacher_portal.search_students_placeholder')}
                        className="ps-9"
                    />
                </div>
                <Select
                    value={selectedClassId ? String(selectedClassId) : 'all'}
                    onValueChange={(value) => onClassFilterChange(value === 'all' ? null : Number(value))}
                >
                    <SelectTrigger className="w-full sm:w-64">
                        <SelectValue placeholder={t('teacher_portal.filter_all_classes')} />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('teacher_portal.filter_all_classes')}</SelectItem>
                        {classes.map((cls) => (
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
                <Card>
                    <CardContent className="pt-4">
                        <div className="overflow-x-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{t('teacher_portal.col_student_number')}</TableHead>
                                        <TableHead>{t('teacher_portal.col_student_name')}</TableHead>
                                        <TableHead>{t('teacher_portal.col_class')}</TableHead>
                                        <TableHead>{t('teacher_portal.col_grade_level')}</TableHead>
                                        <TableHead>{t('teacher_portal.col_branch')}</TableHead>
                                        <TableHead className="text-end">{t('teacher_portal.col_actions')}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {students.data.map((student) => (
                                        <TableRow key={student.id}>
                                            <TableCell className="font-mono text-xs">
                                                {student.student_number ?? '—'}
                                            </TableCell>
                                            <TableCell className="font-medium">{student.full_name}</TableCell>
                                            <TableCell>{student.class_name}</TableCell>
                                            <TableCell>{student.grade_level_name || '—'}</TableCell>
                                            <TableCell>{student.branch_name || '—'}</TableCell>
                                            <TableCell className="text-end">
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() => openStudentProfile(student.id)}
                                                >
                                                    <Eye className="size-4" />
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
                            onPageChange={onPageChange}
                        />
                    </CardContent>
                </Card>
            )}

            <Dialog open={profileOpen} onOpenChange={setProfileOpen}>
                <DialogContent className="flex max-h-[90vh] w-[calc(100vw-1.5rem)] flex-col gap-0 overflow-hidden p-0 sm:max-w-3xl">
                    <DialogHeader className="shrink-0 border-b px-6 py-4 text-start">
                        <DialogTitle>
                            {profile ? profile.student.full_name : t('teacher_portal.student_profile_title')}
                        </DialogTitle>
                        <DialogDescription>
                            {profile
                                ? [
                                      profile.student.student_number,
                                      profile.student.class_name,
                                      profile.student.grade_level_name,
                                      profile.student.branch_name,
                                  ]
                                      .filter(Boolean)
                                      .join(' · ')
                                : t('teacher_portal.student_profile_desc')}
                        </DialogDescription>
                    </DialogHeader>

                    <div className="flex-1 space-y-5 overflow-y-auto px-6 py-4">
                        {profileLoading && (
                            <div className="flex items-center justify-center py-12">
                                <Spinner className="size-6" />
                            </div>
                        )}

                        {!profileLoading && profileError && (
                            <p className="py-8 text-center text-sm text-destructive">{profileError}</p>
                        )}

                        {!profileLoading && profile && (
                            <>
                                <div className="space-y-2">
                                    <h4 className="text-sm font-semibold">
                                        {t('teacher_portal.profile_subjects_taught')}
                                    </h4>
                                    <div className="flex flex-wrap gap-1.5">
                                        {profile.subjects_taught.length === 0 ? (
                                            <span className="text-xs text-muted-foreground">—</span>
                                        ) : (
                                            profile.subjects_taught.map((sub) => (
                                                <Badge key={sub.id} variant="secondary">
                                                    {sub.name}
                                                </Badge>
                                            ))
                                        )}
                                    </div>
                                </div>

                                <div className="space-y-2">
                                    <h4 className="text-sm font-semibold">{t('teacher_portal.profile_grades')}</h4>
                                    {profile.grades.length === 0 ? (
                                        <p className="text-xs text-muted-foreground">{t('teacher_portal.no_records')}</p>
                                    ) : (
                                        <div className="space-y-1.5">
                                            {profile.grades.map((grade) => (
                                                <div
                                                    key={grade.id}
                                                    className="flex items-center justify-between rounded-md border px-3 py-2 text-sm"
                                                >
                                                    <span>{grade.subject_name}</span>
                                                    <div className="flex items-center gap-2">
                                                        <span className="font-medium tabular-nums">
                                                            {grade.score ?? '—'} / {grade.max_score ?? '—'}
                                                        </span>
                                                        <Badge variant="outline" className={statusBadgeClass(grade.status)}>
                                                            {grade.status}
                                                        </Badge>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <h4 className="text-sm font-semibold">{t('teacher_portal.profile_homework')}</h4>
                                    {profile.homework.length === 0 ? (
                                        <p className="text-xs text-muted-foreground">{t('teacher_portal.no_records')}</p>
                                    ) : (
                                        <div className="space-y-1.5">
                                            {profile.homework.map((hw) => (
                                                <div
                                                    key={hw.id}
                                                    className="flex items-center justify-between rounded-md border px-3 py-2 text-sm"
                                                >
                                                    <div>
                                                        <p className="font-medium">{hw.homework_title}</p>
                                                        <p className="text-xs text-muted-foreground">{hw.subject_name}</p>
                                                    </div>
                                                    <div className="flex items-center gap-2">
                                                        {hw.earned_score !== null && (
                                                            <span className="text-xs font-medium tabular-nums">
                                                                {hw.earned_score} / {hw.max_score ?? '—'}
                                                            </span>
                                                        )}
                                                        <Badge variant="outline" className={statusBadgeClass(hw.status)}>
                                                            {hw.status}
                                                        </Badge>
                                                    </div>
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
                                            {profile.attendance.map((att) => (
                                                <div
                                                    key={att.id}
                                                    className="flex items-center justify-between rounded-md border px-3 py-2 text-sm"
                                                >
                                                    <span>
                                                        {att.session_date ?? '—'}
                                                        {att.subject_name ? ` · ${att.subject_name}` : ''}
                                                    </span>
                                                    <Badge
                                                        variant="outline"
                                                        className={statusBadgeClass(
                                                            att.effective_status ?? att.recorded_status,
                                                        )}
                                                    >
                                                        {att.effective_status ?? att.recorded_status}
                                                    </Badge>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <h4 className="text-sm font-semibold">{t('teacher_portal.profile_notes')}</h4>
                                    {profile.notes.length === 0 ? (
                                        <p className="text-xs text-muted-foreground">{t('teacher_portal.no_records')}</p>
                                    ) : (
                                        <div className="space-y-1.5">
                                            {profile.notes.map((note) => (
                                                <div key={note.id} className="rounded-md border p-3 text-sm">
                                                    <div className="mb-1 flex items-center justify-between gap-2">
                                                        <Badge variant="secondary">
                                                            {t(`teacher_portal.note_category_${note.category}`)}
                                                        </Badge>
                                                        <span className="text-xs text-muted-foreground">
                                                            {note.note_date}
                                                        </span>
                                                    </div>
                                                    <p className="text-sm">{note.content}</p>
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
                                            {profile.referrals.map((ref) => (
                                                <div key={ref.id} className="rounded-md border p-3 text-sm">
                                                    <div className="mb-1 flex flex-wrap items-center justify-between gap-2">
                                                        <span className="font-mono text-xs">{ref.referral_number}</span>
                                                        <div className="flex items-center gap-1.5">
                                                            <Badge
                                                                variant="outline"
                                                                className={priorityBadgeClass(ref.priority)}
                                                            >
                                                                {t(`teacher_portal.priority_${ref.priority}`)}
                                                            </Badge>
                                                            <Badge
                                                                variant="outline"
                                                                className={statusBadgeClass(ref.status)}
                                                            >
                                                                {t(`teacher_portal.referral_status_${ref.status}`)}
                                                            </Badge>
                                                        </div>
                                                    </div>
                                                    <p className="text-sm">{ref.reason}</p>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            </>
                        )}
                    </div>
                </DialogContent>
            </Dialog>
        </div>
    );
}
