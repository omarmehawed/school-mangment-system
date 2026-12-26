import { Head, Link, router } from '@inertiajs/react';
import {
    BookOpen,
    CheckCircle2,
    Clock,
    Play,
    RotateCcw,
    ShieldAlert,
} from 'lucide-react';
import { useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type StudentQuizEligibility = {
    eligible: boolean;
    reason: string | null;
    attempts_used: number;
    attempts_remaining: number;
    active_attempt_id: number | null;
};

type StudentQuizItem = {
    id: number;
    title: string;
    description: string | null;
    subject_name_en: string;
    subject_name_ar: string;
    max_score: number;
    pass_mark: number;
    duration_minutes: number;
    available_from: string | null;
    available_until: string | null;
    max_attempts: number;
    fullscreen_required: boolean;
    copy_paste_restricted: boolean;
    warnings_enabled: boolean;
    max_warnings: number;
    warning_action: string;
    eligibility: StudentQuizEligibility;
};

type StudentAttemptItem = {
    id: number;
    lms_quiz_id: number;
    quiz_title: string;
    subject_name_en: string;
    subject_name_ar: string;
    attempt_number: number;
    status: string;
    started_at: string | null;
    submitted_at: string | null;
    earned_score: number | null;
    max_score: number;
    teacher_feedback: string | null;
};

type Props = {
    quizzes: StudentQuizItem[];
    attempts: StudentAttemptItem[];
    server_time: string;
};

export default function StudentLearningQuizzesIndexPage({ quizzes, attempts }: Props) {
    const { t, locale, formatNumber, formatDateTime } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('learning.student_title'), href: '/student/learning' },
        { title: t('learning_quizzes.student_title'), href: '/student/learning/quizzes' },
    ]);

    const [startingQuizId, setStartingQuizId] = useState<number | null>(null);

    const handleStartOrResume = (quiz: StudentQuizItem) => {
        if (startingQuizId !== null) {
            return;
        }
        if (quiz.eligibility.active_attempt_id !== null) {
            setStartingQuizId(quiz.id);
            router.visit(`/student/learning/quizzes/attempts/${quiz.eligibility.active_attempt_id}`, {
                onFinish: () => setStartingQuizId(null),
            });
            return;
        }
        setStartingQuizId(quiz.id);
        router.post(
            `/student/learning/quizzes/${quiz.id}/start`,
            {},
            {
                onFinish: () => setStartingQuizId(null),
            },
        );
    };

    return (
        <div className="space-y-6">
            <Head title={t('learning_quizzes.student_title')} />

            <PageHeader
                title={t('learning_quizzes.student_title')}
                description={t('learning_quizzes.student_subtitle')}
            />

            {/* Available Quizzes */}
            <div className="space-y-3">
                <h2 className="text-base font-semibold">{t('learning_quizzes.available_quizzes')}</h2>
                {quizzes.length === 0 ? (
                    <Card>
                        <CardContent className="py-10 text-center text-sm text-muted-foreground">
                            {t('learning_quizzes.no_available_quizzes')}
                        </CardContent>
                    </Card>
                ) : (
                    <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                        {quizzes.map((quiz) => {
                            const subjectLabel = isAr
                                ? quiz.subject_name_ar || quiz.subject_name_en
                                : quiz.subject_name_en;
                            const hasActive = quiz.eligibility.active_attempt_id !== null;
                            const canStart = hasActive || quiz.eligibility.eligible;
                            const isBusy = startingQuizId === quiz.id;

                            return (
                                <Card key={quiz.id} className="flex flex-col justify-between">
                                    <CardHeader className="pb-3">
                                        <div className="flex items-start justify-between gap-2">
                                            <CardTitle className="text-base">{quiz.title}</CardTitle>
                                            <Badge variant="outline">{subjectLabel}</Badge>
                                        </div>
                                        {quiz.description && (
                                            <CardDescription className="line-clamp-2 text-xs">
                                                {quiz.description}
                                            </CardDescription>
                                        )}
                                    </CardHeader>
                                    <CardContent className="space-y-3 text-xs">
                                        <div className="grid grid-cols-2 gap-2 rounded-md bg-muted/40 p-2.5">
                                            <div className="flex items-center gap-1.5">
                                                <Clock className="h-3.5 w-3.5 text-muted-foreground" />
                                                <span>
                                                    {formatNumber(quiz.duration_minutes)}{' '}
                                                    {t('learning_quizzes.minutes_unit')}
                                                </span>
                                            </div>
                                            <div className="flex items-center gap-1.5">
                                                <BookOpen className="h-3.5 w-3.5 text-muted-foreground" />
                                                <span>
                                                    {formatNumber(quiz.max_score)} {t('learning_quizzes.points_unit')}
                                                </span>
                                            </div>
                                        </div>

                                        <div className="flex flex-wrap items-center justify-between gap-2 text-muted-foreground">
                                            <span>
                                                {t('learning_quizzes.attempts_remaining')}:{' '}
                                                {formatNumber(quiz.eligibility.attempts_remaining)} /{' '}
                                                {formatNumber(quiz.max_attempts)}
                                            </span>
                                            {(quiz.fullscreen_required ||
                                                quiz.copy_paste_restricted ||
                                                quiz.warnings_enabled) && (
                                                <Badge variant="secondary" className="gap-1 text-[10px]">
                                                    <ShieldAlert className="h-3 w-3" />
                                                    {t('learning_quizzes.monitored_badge')}
                                                </Badge>
                                            )}
                                        </div>

                                        {quiz.available_until && (
                                            <div className="text-muted-foreground">
                                                {t('learning_quizzes.available_until_label')}:{' '}
                                                {formatDateTime(quiz.available_until)}
                                            </div>
                                        )}

                                        <Button
                                            type="button"
                                            className="w-full"
                                            size="sm"
                                            disabled={!canStart || isBusy}
                                            onClick={() => handleStartOrResume(quiz)}
                                        >
                                            {hasActive ? (
                                                <>
                                                    <RotateCcw className="me-1.5 h-3.5 w-3.5" />
                                                    {t('learning_quizzes.resume_quiz')}
                                                </>
                                            ) : (
                                                <>
                                                    <Play className="me-1.5 h-3.5 w-3.5" />
                                                    {t('learning_quizzes.start_quiz')}
                                                </>
                                            )}
                                        </Button>
                                    </CardContent>
                                </Card>
                            );
                        })}
                    </div>
                )}
            </div>

            {/* Attempt History */}
            <div className="space-y-3">
                <h2 className="text-base font-semibold">{t('learning_quizzes.attempt_history')}</h2>
                <Card>
                    <CardContent className="p-0">
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-3 text-start">{t('learning_quizzes.col_quiz')}</th>
                                        <th className="px-4 py-3 text-start">{t('learning_quizzes.col_status')}</th>
                                        <th className="px-4 py-3 text-start">{t('learning_quizzes.col_score')}</th>
                                        <th className="px-4 py-3 text-start">{t('learning_quizzes.col_submitted_at')}</th>
                                        <th className="px-4 py-3 text-end">{t('learning_quizzes.col_actions')}</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {attempts.length === 0 ? (
                                        <tr>
                                            <td colSpan={5} className="px-4 py-8 text-center text-muted-foreground">
                                                {t('learning_quizzes.no_attempts')}
                                            </td>
                                        </tr>
                                    ) : (
                                        attempts.map((att) => (
                                            <tr key={att.id} className="hover:bg-muted/20">
                                                <td className="px-4 py-3">
                                                    <div className="font-medium">{att.quiz_title}</div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {isAr
                                                            ? att.subject_name_ar || att.subject_name_en
                                                            : att.subject_name_en}{' '}
                                                        · #{formatNumber(att.attempt_number)}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <Badge variant="secondary">
                                                        {t(`learning_quizzes.attempt_status.${att.status}`)}
                                                    </Badge>
                                                </td>
                                                <td className="px-4 py-3 font-medium">
                                                    {att.earned_score !== null ? (
                                                        <span className="inline-flex items-center gap-1 text-emerald-700">
                                                            <CheckCircle2 className="h-3.5 w-3.5" />
                                                            {formatNumber(att.earned_score)} /{' '}
                                                            {formatNumber(att.max_score)}
                                                        </span>
                                                    ) : (
                                                        <span className="text-xs text-muted-foreground">
                                                            {t('learning_quizzes.score_pending')}
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-4 py-3 text-xs text-muted-foreground">
                                                    {att.submitted_at ? formatDateTime(att.submitted_at) : '—'}
                                                </td>
                                                <td className="px-4 py-3 text-end">
                                                    <Button variant="outline" size="sm" asChild>
                                                        <Link href={`/student/learning/quizzes/attempts/${att.id}`}>
                                                            {att.status === 'in_progress'
                                                                ? t('learning_quizzes.resume_quiz')
                                                                : t('learning_quizzes.view_receipt')}
                                                        </Link>
                                                    </Button>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}
