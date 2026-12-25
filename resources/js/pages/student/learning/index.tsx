import { Head, Link, router } from '@inertiajs/react';
import { ArrowDown, ArrowUp, BookOpen, Camera, CheckCircle2, ClipboardList, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import type { TranslationKey } from '@/i18n/en';
import { useLocale } from '@/lib/i18n';

type HomeworkItem = {
    id: number;
    learning_space_id: number;
    title: string;
    instructions: string | null;
    subject_name_en: string;
    subject_name_ar: string;
    submission_type: string;
    due_at: string | null;
    max_score: string | null;
    allow_late: boolean;
    max_attempts: number;
    submission_status: string;
    earned_score: string | null;
    feedback: string | null;
    questions: Array<{
        id: number;
        type: string;
        text: string;
        points: string;
        explanation: string | null;
        options: Array<{ id: number; text: string; is_correct: boolean | null }>;
    }>;
};

type Props = {
    hasActiveEnrollment: boolean;
    spaces: Array<{
        id: number;
        subject_name_en: string;
        subject_name_ar: string;
        class_name_en: string;
        progress: {
            published_lessons: number;
            viewed_lessons: number;
            completed_lessons: number;
            homework_assigned: number;
            homework_submitted: number;
            homework_graded: number;
        };
    }>;
    thisWeekHomework: HomeworkItem[];
    recentLessons: Array<{
        lesson_id: number;
        learning_space_id: number;
        title: string;
        subject_name_en: string;
        subject_name_ar: string;
        published_at: string | null;
    }>;
    releasedFeedback: Array<{
        id: number;
        homework_title: string;
        subject_name_en: string;
        earned_score: string | null;
        max_score: string | null;
        feedback: string | null;
        released_at: string | null;
    }>;
    attendanceNotes: Array<{ date: string; status: string; note: string | null }>;
};

async function compressImageIfNeeded(file: File): Promise<File> {
    if (!file.type.startsWith('image/') || typeof document === 'undefined') {
        return file;
    }
    return new Promise((resolve) => {
        const img = new window.Image();
        const url = URL.createObjectURL(file);
        img.onload = () => {
            URL.revokeObjectURL(url);
            const maxDim = 1600;
            let { width, height } = img;
            if (width > maxDim || height > maxDim) {
                const ratio = Math.min(maxDim / width, maxDim / height);
                width = Math.round(width * ratio);
                height = Math.round(height * ratio);
            }
            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            const ctx = canvas.getContext('2d');
            if (!ctx) {
                resolve(file);
                return;
            }
            ctx.drawImage(img, 0, 0, width, height);
            canvas.toBlob(
                (blob) => {
                    if (!blob) {
                        resolve(file);
                        return;
                    }
                    resolve(new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), { type: 'image/jpeg' }));
                },
                'image/jpeg',
                0.8,
            );
        };
        img.onerror = () => {
            URL.revokeObjectURL(url);
            resolve(file);
        };
        img.src = url;
    });
}

export default function StudentLearningIndexPage({
    hasActiveEnrollment,
    spaces,
    thisWeekHomework,
    recentLessons,
    releasedFeedback,
    attendanceNotes,
}: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([{ title: t('navigation.student_learning'), href: '/student/learning' }]);

    const [activeHw, setActiveHw] = useState<HomeworkItem | null>(null);
    const [textAnswer, setTextAnswer] = useState('');
    const [answers, setAnswers] = useState<Record<number, { selected_option_id?: number; text_answer?: string }>>({});
    const [files, setFiles] = useState<Array<{ file: File; preview: string }>>([]);
    const [submitting, setSubmitting] = useState(false);

    const openSubmitModal = (hw: HomeworkItem) => {
        setActiveHw(hw);
        setTextAnswer('');
        setAnswers({});
        setFiles([]);
    };

    const handleFileSelect = async (list: FileList | null) => {
        if (!list) return;
        const added: Array<{ file: File; preview: string }> = [];
        for (const raw of Array.from(list)) {
            const compressed = await compressImageIfNeeded(raw);
            added.push({
                file: compressed,
                preview: compressed.type.startsWith('image/') ? URL.createObjectURL(compressed) : '',
            });
        }
        setFiles((prev) => [...prev, ...added]);
    };

    const moveFile = (idx: number, dir: -1 | 1) => {
        const target = idx + dir;
        if (target < 0 || target >= files.length) return;
        const next = [...files];
        [next[idx], next[target]] = [next[target], next[idx]];
        setFiles(next);
    };

    const removeFile = (idx: number) => {
        setFiles((prev) => prev.filter((_, i) => i !== idx));
    };

    const submitHomework = (e: FormEvent) => {
        e.preventDefault();
        if (!activeHw) return;
        setSubmitting(true);

        const fd = new FormData();
        if (textAnswer.trim() !== '') fd.append('text_answer', textAnswer);
        files.forEach((item, idx) => fd.append(`files[${idx}]`, item.file));
        Object.entries(answers).forEach(([qId, ans], idx) => {
            fd.append(`answers[${idx}][question_id]`, qId);
            if (ans.selected_option_id) fd.append(`answers[${idx}][selected_option_id]`, String(ans.selected_option_id));
            if (ans.text_answer) fd.append(`answers[${idx}][text_answer]`, ans.text_answer);
        });

        router.post(`/student/learning/homework/${activeHw.id}/submit`, fd, {
            preserveScroll: true,
            onFinish: () => setSubmitting(false),
            onSuccess: () => setActiveHw(null),
        });
    };

    return (
        <div className="space-y-6">
            <Head title={t('learning.student.this_week')} />

            <PageHeader title={t('learning.student.this_week')} description={t('learning.student.subtitle')} />

            {!hasActiveEnrollment ? (
                <Card>
                    <CardContent className="py-10 text-center text-muted-foreground">{t('common.no_records')}</CardContent>
                </Card>
            ) : (
                <>
                    {/* My Subjects (1 click away) */}
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {spaces.map((sp) => (
                            <Link key={sp.id} href={`/student/learning/spaces/${sp.id}`}>
                                <Card className="transition hover:border-primary">
                                    <CardContent className="space-y-2 pt-5">
                                        <div className="flex items-center justify-between">
                                            <p className="font-semibold">{isAr ? sp.subject_name_ar : sp.subject_name_en}</p>
                                            <BookOpen className="h-4 w-4 text-primary" />
                                        </div>
                                        <p className="text-xs text-muted-foreground">
                                            {t('learning.ui.lessons_completed')} {formatNumber(sp.progress.completed_lessons)} / {formatNumber(sp.progress.published_lessons)}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {t('learning.ui.homework_submitted')} {formatNumber(sp.progress.homework_submitted)} / {formatNumber(sp.progress.homework_assigned)}
                                        </p>
                                    </CardContent>
                                </Card>
                            </Link>
                        ))}
                    </div>

                    {/* Homework Due This Week */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <ClipboardList className="h-4 w-4" />
                                {t('learning.tabs.homework')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="divide-y">
                            {thisWeekHomework.map((hw) => (
                                <div key={hw.id} className="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
                                    <div>
                                        <p className="font-medium">{hw.title}</p>
                                        <p className="text-xs text-muted-foreground">
                                            {isAr ? hw.subject_name_ar : hw.subject_name_en} • {hw.due_at ?? '—'}
                                        </p>
                                        {hw.feedback && (
                                            <p className="mt-1 text-xs text-emerald-700 dark:text-emerald-400">
                                                {hw.earned_score !== null ? `${hw.earned_score}/${hw.max_score ?? ''} — ` : ''}
                                                {hw.feedback}
                                            </p>
                                        )}
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <Badge variant="outline">{t(`learning.status.${hw.submission_status}` as TranslationKey)}</Badge>
                                        {hw.submission_type !== 'no_submission' && (
                                            <Button size="sm" onClick={() => openSubmitModal(hw)}>
                                                {t('learning.ui.submit')}
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            ))}
                            {thisWeekHomework.length === 0 && <p className="py-6 text-center text-sm text-muted-foreground">{t('common.no_records')}</p>}
                        </CardContent>
                    </Card>

                    {/* Recent Lessons + Released Feedback + Attendance Notes */}
                    <div className="grid gap-4 lg:grid-cols-2">
                        <Card>
                            <CardHeader>
                                <CardTitle>{t('learning.ui.new_lessons')}</CardTitle>
                            </CardHeader>
                            <CardContent className="divide-y">
                                {recentLessons.map((l) => (
                                    <Link key={l.lesson_id} href={`/student/learning/lessons/${l.lesson_id}`} className="flex items-center justify-between py-2.5 text-sm hover:text-primary">
                                        <span>{l.title}</span>
                                        <span className="text-xs text-muted-foreground">{isAr ? l.subject_name_ar : l.subject_name_en}</span>
                                    </Link>
                                ))}
                                {recentLessons.length === 0 && <p className="py-4 text-center text-xs text-muted-foreground">{t('common.no_records')}</p>}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <CheckCircle2 className="h-4 w-4 text-emerald-600" />
                                    {t('learning.ui.released_feedback_attendance')}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                {releasedFeedback.map((fb) => (
                                    <div key={fb.id} className="rounded border p-2.5 text-sm">
                                        <p className="font-medium">
                                            {fb.homework_title} — <span className="text-emerald-600">{fb.earned_score ?? '—'}/{fb.max_score ?? ''}</span>
                                        </p>
                                        {fb.feedback && <p className="text-xs text-muted-foreground">{fb.feedback}</p>}
                                    </div>
                                ))}
                                {attendanceNotes.length > 0 && (
                                    <div className="flex flex-wrap gap-1.5 pt-2">
                                        {attendanceNotes.map((n, i) => (
                                            <Badge key={i} variant="secondary">
                                                {n.date}: {n.status}
                                            </Badge>
                                        ))}
                                    </div>
                                )}
                                {releasedFeedback.length === 0 && attendanceNotes.length === 0 && (
                                    <p className="py-4 text-center text-xs text-muted-foreground">{t('common.no_records')}</p>
                                )}
                            </CardContent>
                        </Card>
                    </div>
                </>
            )}

            {/* Submit Homework Modal (Text + Multi-Photo Compressed with Reorder/Remove + Objective Questions) */}
            <FormDialog
                open={activeHw !== null}
                onOpenChange={(open) => !open && setActiveHw(null)}
                title={activeHw?.title ?? ''}
                onSubmit={submitHomework}
                processing={submitting}
            >
                {activeHw && (
                    <div className="space-y-4">
                        {activeHw.instructions && (
                            <div className="prose prose-sm dark:prose-invert max-w-none rounded border bg-muted/30 p-2.5" dangerouslySetInnerHTML={{ __html: activeHw.instructions }} />
                        )}

                        {activeHw.questions.length > 0 && (
                            <div className="space-y-3">
                                {activeHw.questions.map((q, idx) => (
                                    <div key={q.id} className="space-y-1.5 rounded border p-3 text-sm">
                                        <p className="font-medium">
                                            {idx + 1}. {q.text}
                                        </p>
                                        {q.options.length > 0 ? (
                                            <div className="space-y-1">
                                                {q.options.map((opt) => (
                                                    <label key={opt.id} className="flex items-center gap-2">
                                                        <input
                                                            type="radio"
                                                            name={`q_${q.id}`}
                                                            checked={answers[q.id]?.selected_option_id === opt.id}
                                                            onChange={() => setAnswers((prev) => ({ ...prev, [q.id]: { selected_option_id: opt.id } }))}
                                                        />
                                                        <span>{opt.text}</span>
                                                    </label>
                                                ))}
                                            </div>
                                        ) : (
                                            <textarea
                                                className="w-full rounded border bg-background p-2 text-sm"
                                                rows={2}
                                                value={answers[q.id]?.text_answer ?? ''}
                                                onChange={(e) => setAnswers((prev) => ({ ...prev, [q.id]: { text_answer: e.target.value } }))}
                                            />
                                        )}
                                    </div>
                                ))}
                            </div>
                        )}

                        {(activeHw.submission_type === 'text' || activeHw.submission_type === 'mixed') && (
                            <FormField label={t('learning.ui.written_answer')}>
                                <textarea
                                    className="w-full rounded-md border bg-background p-2 text-sm"
                                    rows={4}
                                    value={textAnswer}
                                    onChange={(e) => setTextAnswer(e.target.value)}
                                />
                            </FormField>
                        )}

                        {(activeHw.submission_type === 'file' || activeHw.submission_type === 'mixed') && (
                            <div className="space-y-2">
                                <label className="inline-flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-sm hover:bg-muted">
                                    <Camera className="h-4 w-4" />
                                    <span>{t('learning.ui.capture_upload_photos_or_files')}</span>
                                    <input
                                        type="file"
                                        multiple
                                        accept="image/*,.pdf,.doc,.docx"
                                        capture="environment"
                                        className="hidden"
                                        onChange={(e) => void handleFileSelect(e.target.files)}
                                    />
                                </label>

                                {files.length > 0 && (
                                    <div className="space-y-1.5">
                                        {files.map((item, idx) => (
                                            <div key={idx} className="flex items-center justify-between gap-2 rounded border p-1.5 text-xs">
                                                <div className="flex items-center gap-2">
                                                    {item.preview && <img src={item.preview} alt="" className="h-10 w-10 rounded object-cover" />}
                                                    <span className="truncate max-w-[180px]">{item.file.name}</span>
                                                </div>
                                                <div className="flex gap-1">
                                                    <Button type="button" size="sm" variant="ghost" className="h-7 w-7 p-0" onClick={() => moveFile(idx, -1)}>
                                                        <ArrowUp className="h-3.5 w-3.5" />
                                                    </Button>
                                                    <Button type="button" size="sm" variant="ghost" className="h-7 w-7 p-0" onClick={() => moveFile(idx, 1)}>
                                                        <ArrowDown className="h-3.5 w-3.5" />
                                                    </Button>
                                                    <Button type="button" size="sm" variant="ghost" className="h-7 w-7 p-0 text-destructive" onClick={() => removeFile(idx)}>
                                                        <Trash2 className="h-3.5 w-3.5" />
                                                    </Button>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                        )}
                    </div>
                )}
            </FormDialog>
        </div>
    );
}
