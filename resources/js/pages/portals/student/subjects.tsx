import { Head, Link } from '@inertiajs/react';
import { BookOpen, ClipboardList, FolderOpen, LayoutGrid, List, Search, User } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import type { StudentProfile } from './types';
import { pickLocale } from './types';

type SubjectCardItem = {
    id: number;
    code: string | null;
    name_en: string;
    name_ar: string;
    teacher_name_en: string;
    teacher_name_ar: string;
    units_count: number;
    published_lessons_count: number;
    completed_lessons_count: number;
    pending_homework_count: number;
    progress_percent: number;
    workspace_url: string;
};

type Props = {
    student: StudentProfile;
    subjects: SubjectCardItem[];
};

const STORAGE_KEY = 'student_portal_subjects_view';

export default function StudentSubjectsPage({ subjects }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const [search, setSearch] = useState('');
    const [viewMode, setViewMode] = useState<'grid' | 'list'>(() => {
        if (typeof window === 'undefined') return 'grid';
        return window.localStorage.getItem(STORAGE_KEY) === 'list' ? 'list' : 'grid';
    });

    useEffect(() => {
        if (typeof window !== 'undefined') {
            window.localStorage.setItem(STORAGE_KEY, viewMode);
        }
    }, [viewMode]);

    useBreadcrumbs([
        { title: t('student_portal.title'), href: '/portal/student' },
        { title: t('student_portal.subjects_title'), href: '/portal/student/subjects' },
    ]);

    const filtered = useMemo(() => {
        const q = search.trim().toLowerCase();
        if (!q) return subjects;
        return subjects.filter((s) => {
            const haystack = [s.name_en, s.name_ar, s.code ?? '', s.teacher_name_en, s.teacher_name_ar]
                .join(' ')
                .toLowerCase();
            return haystack.includes(q);
        });
    }, [subjects, search]);

    return (
        <div className="space-y-6">
            <Head title={t('student_portal.subjects_title')} />

            <PageHeader
                title={t('student_portal.subjects_title')}
                description={t('student_portal.subjects_subtitle')}
                actions={
                    <div className="flex items-center gap-1 rounded-lg border bg-background p-1">
                        <Button
                            type="button"
                            size="sm"
                            variant={viewMode === 'grid' ? 'default' : 'ghost'}
                            onClick={() => setViewMode('grid')}
                            aria-label={t('student_portal.grid_view')}
                        >
                            <LayoutGrid className="me-1.5 size-4" />
                            {t('student_portal.grid_view')}
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant={viewMode === 'list' ? 'default' : 'ghost'}
                            onClick={() => setViewMode('list')}
                            aria-label={t('student_portal.list_view')}
                        >
                            <List className="me-1.5 size-4" />
                            {t('student_portal.list_view')}
                        </Button>
                    </div>
                }
            />

            <div className="relative max-w-md">
                <Search className="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    placeholder={t('student_portal.search_subjects')}
                    className="ps-9"
                />
            </div>

            {filtered.length === 0 ? (
                <Card>
                    <CardContent className="py-12 text-center text-sm text-muted-foreground">
                        {t('student_portal.no_subjects')}
                    </CardContent>
                </Card>
            ) : viewMode === 'grid' ? (
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {filtered.map((subject) => {
                        const subjectName = pickLocale(isAr, subject.name_en, subject.name_ar);
                        const teacherName = pickLocale(isAr, subject.teacher_name_en, subject.teacher_name_ar);
                        return (
                            <Card key={subject.id} className="flex flex-col justify-between">
                                <CardHeader className="pb-3">
                                    <div className="flex items-start justify-between gap-2">
                                        <CardTitle className="text-base leading-snug">{subjectName}</CardTitle>
                                        {subject.code && (
                                            <Badge variant="outline" className="shrink-0 font-mono text-xs">
                                                {subject.code}
                                            </Badge>
                                        )}
                                    </div>
                                    <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                        <User className="size-3.5" />
                                        {teacherName || t('student_portal.unassigned_teacher')}
                                    </p>
                                </CardHeader>
                                <CardContent className="space-y-4">
                                    <div className="grid grid-cols-3 gap-2 text-center">
                                        <div className="rounded-lg bg-muted/50 p-2">
                                            <p className="text-sm font-semibold">{subject.units_count}</p>
                                            <p className="text-[11px] text-muted-foreground">
                                                {t('student_portal.units_count')}
                                            </p>
                                        </div>
                                        <div className="rounded-lg bg-muted/50 p-2">
                                            <p className="text-sm font-semibold">{subject.published_lessons_count}</p>
                                            <p className="text-[11px] text-muted-foreground">
                                                {t('student_portal.lessons_count')}
                                            </p>
                                        </div>
                                        <div className="rounded-lg bg-muted/50 p-2">
                                            <p className="text-sm font-semibold">{subject.pending_homework_count}</p>
                                            <p className="text-[11px] text-muted-foreground">
                                                {t('student_portal.pending_homework')}
                                            </p>
                                        </div>
                                    </div>

                                    <div className="space-y-1.5">
                                        <div className="flex items-center justify-between text-xs">
                                            <span className="text-muted-foreground">{t('student_portal.progress')}</span>
                                            <span className="font-medium">{subject.progress_percent}%</span>
                                        </div>
                                        <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
                                            <div
                                                className="h-full rounded-full bg-primary transition-all"
                                                style={{ width: `${Math.min(100, Math.max(0, subject.progress_percent))}%` }}
                                            />
                                        </div>
                                    </div>
                                </CardContent>
                                <CardFooter>
                                    <Button asChild className="w-full" variant="outline">
                                        <Link href={subject.workspace_url}>
                                            <FolderOpen className="me-1.5 size-4" />
                                            {t('student_portal.open_workspace')}
                                        </Link>
                                    </Button>
                                </CardFooter>
                            </Card>
                        );
                    })}
                </div>
            ) : (
                <div className="space-y-3">
                    {filtered.map((subject) => {
                        const subjectName = pickLocale(isAr, subject.name_en, subject.name_ar);
                        const teacherName = pickLocale(isAr, subject.teacher_name_en, subject.teacher_name_ar);
                        return (
                            <Card key={subject.id}>
                                <CardContent className="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div className="min-w-0 flex-1 space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h3 className="font-semibold">{subjectName}</h3>
                                            {subject.code && (
                                                <Badge variant="outline" className="font-mono text-xs">
                                                    {subject.code}
                                                </Badge>
                                            )}
                                        </div>
                                        <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                            <User className="size-3.5" />
                                            {teacherName || t('student_portal.unassigned_teacher')}
                                        </p>
                                        <div className="flex flex-wrap items-center gap-3 pt-1 text-xs text-muted-foreground">
                                            <span className="inline-flex items-center gap-1">
                                                <BookOpen className="size-3.5" />
                                                {subject.units_count} {t('student_portal.units_count')} •{' '}
                                                {subject.published_lessons_count} {t('student_portal.lessons_count')}
                                            </span>
                                            <span className="inline-flex items-center gap-1">
                                                <ClipboardList className="size-3.5" />
                                                {subject.pending_homework_count} {t('student_portal.pending_homework')}
                                            </span>
                                        </div>
                                    </div>

                                    <div className="flex flex-col gap-2 sm:w-44">
                                        <div className="flex items-center justify-between text-xs">
                                            <span className="text-muted-foreground">{t('student_portal.progress')}</span>
                                            <span className="font-medium">{subject.progress_percent}%</span>
                                        </div>
                                        <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
                                            <div
                                                className="h-full rounded-full bg-primary"
                                                style={{ width: `${Math.min(100, Math.max(0, subject.progress_percent))}%` }}
                                            />
                                        </div>
                                    </div>

                                    <Button asChild size="sm" variant="outline" className="shrink-0">
                                        <Link href={subject.workspace_url}>
                                            <FolderOpen className="me-1.5 size-4" />
                                            {t('student_portal.open_workspace')}
                                        </Link>
                                    </Button>
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
