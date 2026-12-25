import { Head, Link } from '@inertiajs/react';
import { CheckCircle2, Circle } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Props = {
    space: { id: number; subject_name_en: string; subject_name_ar: string; class_name_en: string };
    progress: {
        published_lessons: number;
        viewed_lessons: number;
        completed_lessons: number;
        homework_assigned: number;
        homework_submitted: number;
        homework_graded: number;
    };
    lessons: Array<{
        id: number;
        unit_title: string | null;
        title: string;
        summary: string | null;
        estimated_minutes: number | null;
        viewed: boolean;
        completed: boolean;
    }>;
};

export default function StudentLearningSpaceShowPage({ space, progress, lessons }: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';
    const title = isAr ? space.subject_name_ar : space.subject_name_en;

    useBreadcrumbs([
        { title: t('navigation.student_learning'), href: '/student/learning' },
        { title, href: `/student/learning/spaces/${space.id}` },
    ]);

    return (
        <div className="space-y-6">
            <Head title={title} />
            <PageHeader
                title={title}
                description={`${formatNumber(progress.completed_lessons)} / ${formatNumber(progress.published_lessons)} ${t('learning.ui.lessons_completed_2')}`}
            />

            <Card>
                <CardHeader>
                    <CardTitle>{t('learning.ui.published_lessons')}</CardTitle>
                </CardHeader>
                <CardContent className="divide-y">
                    {lessons.map((l) => (
                        <Link key={l.id} href={`/student/learning/lessons/${l.id}`} className="flex items-center justify-between py-3 text-sm hover:text-primary">
                            <div className="flex items-center gap-2.5">
                                {l.completed ? <CheckCircle2 className="h-4 w-4 text-emerald-600" /> : <Circle className="h-4 w-4 text-muted-foreground" />}
                                <div>
                                    <p className="font-medium">{l.title}</p>
                                    {l.unit_title && <p className="text-xs text-muted-foreground">{l.unit_title}</p>}
                                </div>
                            </div>
                            <Badge variant={l.completed ? 'default' : 'outline'}>
                                {l.completed ? (t('learning.ui.completed_3')) : l.viewed ? (t('learning.ui.viewed_2')) : (t('learning.ui.new'))}
                            </Badge>
                        </Link>
                    ))}
                    {lessons.length === 0 && <p className="py-6 text-center text-sm text-muted-foreground">{t('common.no_records')}</p>}
                </CardContent>
            </Card>
        </div>
    );
}
