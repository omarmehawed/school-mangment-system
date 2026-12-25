import { Head, router } from '@inertiajs/react';
import { CheckCircle2, Download, ExternalLink } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Props = {
    lesson: {
        id: number;
        title: string;
        summary: string | null;
        body: string | null;
        objectives: string | null;
        estimated_minutes: number | null;
        completed: boolean;
        resources: Array<{ id: number; title: string; type: string; external_url: string | null }>;
    };
};

export default function StudentLessonShowPage({ lesson }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('navigation.student_learning'), href: '/student/learning' },
        { title: lesson.title, href: `/student/learning/lessons/${lesson.id}` },
    ]);

    return (
        <div className="space-y-6">
            <Head title={lesson.title} />
            <PageHeader
                title={lesson.title}
                description={lesson.summary ?? ''}
                actions={
                    <Button
                        size="sm"
                        variant={lesson.completed ? 'secondary' : 'default'}
                        disabled={lesson.completed}
                        onClick={() => router.post(`/student/learning/lessons/${lesson.id}/complete`, {}, { preserveScroll: true })}
                    >
                        <CheckCircle2 className="me-1.5 h-4 w-4" />
                        {lesson.completed ? (t('learning.ui.completed_2')) : (t('learning.ui.mark_completed'))}
                    </Button>
                }
            />

            <Card>
                <CardContent className="space-y-4 pt-6">
                    {lesson.body && <div className="prose prose-sm dark:prose-invert max-w-none" dangerouslySetInnerHTML={{ __html: lesson.body }} />}

                    {lesson.resources.length > 0 && (
                        <div className="border-t pt-4">
                            <p className="mb-2 text-sm font-medium">{t('learning.tabs.resources')}</p>
                            <div className="flex flex-wrap gap-2">
                                {lesson.resources.map((r) =>
                                    r.type === 'external_link' && r.external_url ? (
                                        <Button key={r.id} size="sm" variant="outline" asChild>
                                            <a href={r.external_url} target="_blank" rel="noopener noreferrer">
                                                <ExternalLink className="me-1.5 h-3.5 w-3.5" />
                                                {r.title}
                                            </a>
                                        </Button>
                                    ) : (
                                        <Button key={r.id} size="sm" variant="outline" asChild>
                                            <a href={`/learning/resources/${r.id}/download`}>
                                                <Download className="me-1.5 h-3.5 w-3.5" />
                                                {r.title}
                                            </a>
                                        </Button>
                                    ),
                                )}
                            </div>
                        </div>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
