import { Head } from '@inertiajs/react';
import { IdCard, Printer } from 'lucide-react';
import {
    StudentExamIdCard,
    type ExamCardAllocation,
    type ExamCardPeriod,
} from '@/components/examinations/student-exam-id-card';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import type { StudentProfile } from './types';
import { pickLocale } from './types';

type Props = {
    student: StudentProfile;
    is_issued: boolean;
    exam_period: ExamCardPeriod | null;
    instructions: string[];
    allocations: ExamCardAllocation[];
};

export default function StudentExamCardPage({ student, is_issued, exam_period, instructions, allocations }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('student_portal.title'), href: '/portal/student' },
        { title: t('student_portal.exam_card_title'), href: '/portal/student/exam-card' },
    ]);

    const studentName = pickLocale(isAr, student.full_name_en, student.full_name_ar);
    const gradeLabel = pickLocale(isAr, student.grade_level_en, student.grade_level_ar);
    const classLabel = pickLocale(isAr, student.class_name_en, student.class_name_ar);
    const yearLabel = pickLocale(isAr, student.academic_year_en, student.academic_year_ar);

    return (
        <div className="space-y-6">
            <Head title={t('student_portal.exam_card_title')} />

            <PageHeader
                title={t('student_portal.exam_card_title')}
                description={t('student_portal.exam_card_subtitle')}
                actions={
                    is_issued ? (
                        <Button type="button" variant="outline" onClick={() => window.print()} className="print:hidden">
                            <Printer className="me-1.5 size-4" />
                            {t('student_portal.print_card')}
                        </Button>
                    ) : undefined
                }
            />

            {!is_issued ? (
                <Card className="bg-white">
                    <CardContent className="flex flex-col items-center justify-center gap-3 py-14 text-center">
                        <div className="flex size-12 items-center justify-center rounded-full bg-muted text-muted-foreground">
                            <IdCard className="size-6" />
                        </div>
                        <h3 className="text-lg font-semibold">{t('student_portal.exam_card_pending_title')}</h3>
                        <p className="max-w-md text-sm text-muted-foreground">
                            {t('student_portal.exam_card_pending_desc')}
                        </p>
                    </CardContent>
                </Card>
            ) : (
                <StudentExamIdCard
                    studentName={studentName}
                    studentNumber={student.student_number}
                    photoUrl={student.photo_url}
                    gradeLabel={gradeLabel}
                    classLabel={classLabel}
                    yearLabel={yearLabel}
                    examPeriod={exam_period}
                    allocations={allocations}
                    instructions={instructions}
                />
            )}
        </div>
    );
}
