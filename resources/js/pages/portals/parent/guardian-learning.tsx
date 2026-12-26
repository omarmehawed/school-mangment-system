import { Head, router } from '@inertiajs/react';
import { BookOpen, CheckCircle2, ClipboardList } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import type { TranslationKey } from '@/i18n/en';
import { useLocale } from '@/lib/i18n';

type Props = {
    children: Array<{ id: number; name: string; student_number: string }>;
    selectedStudentId: number | null;
    subjects: Array<{
        id: number;
        subject_name_en: string;
        subject_name_ar: string;
        progress: {
            published_lessons: number;
            completed_lessons: number;
            homework_assigned: number;
            homework_submitted: number;
            homework_graded: number;
        };
    }>;
    homeworkList: Array<{
        id: number;
        title: string;
        subject_name_en: string;
        subject_name_ar: string;
        due_at: string | null;
        status: string;
        is_late: boolean;
        earned_score: string | null;
        max_score: string | null;
        feedback: string | null;
    }>;
    releasedFeedback: Array<{
        homework_title: string;
        subject_name_en: string;
        earned_score: string | null;
        max_score: string | null;
        feedback: string | null;
        released_at: string | null;
    }>;
    recentLessons: Array<{ title: string; subject_name_en: string; published_at: string | null }>;
    attendanceNotes: Array<{ date: string; status: string }>;
};

export default function GuardianLearningPage({
    children,
    selectedStudentId,
    subjects,
    homeworkList,
    releasedFeedback,
    recentLessons,
    attendanceNotes,
}: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([{ title: t('learning.guardian.title'), href: '/guardian/learning' }]);

    return (
        <div className="space-y-6">
            <Head title={t('learning.guardian.title')} />
            <PageHeader title={t('learning.guardian.title')} description={t('learning.guardian.subtitle')} />

            {children.length > 1 && (
                <div className="flex flex-wrap gap-2">
                    {children.map((child) => (
                        <Button
                            key={child.id}
                            size="sm"
                            variant={child.id === selectedStudentId ? 'default' : 'outline'}
                            onClick={() => router.get('/guardian/learning', { student_id: child.id }, { preserveState: true })}
                        >
                            {child.name}
                        </Button>
                    ))}
                </div>
            )}

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {subjects.map((sub) => (
                    <Card key={sub.id}>
                        <CardContent className="space-y-1.5 pt-5">
                            <div className="flex items-center justify-between">
                                <p className="font-semibold">{isAr ? sub.subject_name_ar : sub.subject_name_en}</p>
                                <BookOpen className="h-4 w-4 text-primary" />
                            </div>
                            <p className="text-xs text-muted-foreground">
                                {t('learning.ui.lessons')} {formatNumber(sub.progress.completed_lessons)} / {formatNumber(sub.progress.published_lessons)}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                {t('learning.ui.homework_3')} {formatNumber(sub.progress.homework_submitted)} / {formatNumber(sub.progress.homework_assigned)}
                            </p>
                        </CardContent>
                    </Card>
                ))}
            </div>

            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2">
                        <ClipboardList className="h-4 w-4" />
                        {t('learning.tabs.homework')}
                    </CardTitle>
                </CardHeader>
                <CardContent className="divide-y">
                    {homeworkList.map((hw) => (
                        <div key={hw.id} className="flex flex-wrap items-center justify-between gap-2 py-2.5 text-sm">
                            <div>
                                <p className="font-medium">{hw.title}</p>
                                <p className="text-xs text-muted-foreground">
                                    {isAr ? hw.subject_name_ar : hw.subject_name_en} • {hw.due_at ?? '—'}
                                </p>
                                {hw.feedback && <p className="text-xs text-emerald-600">{hw.feedback}</p>}
                            </div>
                            <div className="flex items-center gap-2">
                                {hw.earned_score !== null && (
                                    <Badge variant="secondary">
                                        {hw.earned_score} / {hw.max_score ?? ''}
                                    </Badge>
                                )}
                                <Badge variant={hw.is_late ? 'destructive' : 'outline'}>
                                    {t(`learning.status.${hw.status}` as TranslationKey)}
                                </Badge>
                            </div>
                        </div>
                    ))}
                    {homeworkList.length === 0 && <p className="py-4 text-center text-sm text-muted-foreground">{t('common.no_records')}</p>}
                </CardContent>
            </Card>

            <div className="grid gap-4 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle>{t('learning.ui.recent_lessons')}</CardTitle>
                    </CardHeader>
                    <CardContent className="divide-y">
                        {recentLessons.map((l, i) => (
                            <div key={i} className="flex items-center justify-between py-2 text-sm">
                                <span>{l.title}</span>
                                <span className="text-xs text-muted-foreground">{l.published_at}</span>
                            </div>
                        ))}
                        {recentLessons.length === 0 && <p className="py-4 text-center text-xs text-muted-foreground">{t('common.no_records')}</p>}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <CheckCircle2 className="h-4 w-4 text-emerald-600" />
                            {t('learning.ui.released_grades_attendance')}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {releasedFeedback.map((fb, i) => (
                            <div key={i} className="rounded border p-2 text-sm">
                                <p className="font-medium">
                                    {fb.homework_title}: {fb.earned_score ?? '—'}/{fb.max_score ?? ''}
                                </p>
                                {fb.feedback && <p className="text-xs text-muted-foreground">{fb.feedback}</p>}
                            </div>
                        ))}
                        {attendanceNotes.length > 0 && (
                            <div className="flex flex-wrap gap-1.5 pt-2">
                                {attendanceNotes.map((a, i) => (
                                    <Badge key={i} variant="secondary">
                                        {a.date}: {a.status}
                                    </Badge>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}
