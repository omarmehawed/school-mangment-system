import { Head } from '@inertiajs/react';
import { BookOpen, Mail } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import type { StudentProfile } from './types';
import { pickLocale } from './types';

type TeacherSubject = {
    id: number;
    name_en: string;
    name_ar: string;
    is_co_teacher: boolean;
};

type AssignedTeacher = {
    id: number;
    name_en: string;
    name_ar: string;
    job_title_en: string | null;
    job_title_ar: string | null;
    specialization_en: string | null;
    specialization_ar: string | null;
    email: string | null;
    photo_url?: string | null;
    subjects: TeacherSubject[];
};

type Props = {
    student: StudentProfile;
    teachers: AssignedTeacher[];
};

export default function StudentTeachersPage({ student, teachers }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('student_portal.title'), href: '/portal/student' },
        { title: t('student_portal.teachers_title'), href: '/portal/student/teachers' },
    ]);

    const classLabel = pickLocale(isAr, student.class_name_en, student.class_name_ar);

    return (
        <div className="space-y-6">
            <Head title={t('student_portal.teachers_title')} />

            <PageHeader
                title={t('student_portal.teachers_title')}
                description={t('student_portal.teachers_subtitle')}
                badge={classLabel ? <Badge variant="secondary">{classLabel}</Badge> : undefined}
            />

            {teachers.length === 0 ? (
                <Card>
                    <CardContent className="py-12 text-center text-sm text-muted-foreground">
                        {t('student_portal.no_teachers')}
                    </CardContent>
                </Card>
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {teachers.map((teacher) => {
                        const teacherName = pickLocale(isAr, teacher.name_en, teacher.name_ar);
                        const jobTitle = pickLocale(isAr, teacher.job_title_en, teacher.job_title_ar);
                        const specialization = pickLocale(isAr, teacher.specialization_en, teacher.specialization_ar);

                        return (
                            <Card key={teacher.id}>
                                <CardHeader className="pb-3">
                                    <div className="flex items-start gap-3">
                                        <UserAvatar
                                            src={teacher.photo_url}
                                            name={teacherName}
                                            size="lg"
                                        />
                                        <div className="min-w-0">
                                            <CardTitle className="truncate text-base">{teacherName}</CardTitle>
                                            {jobTitle && <p className="text-xs text-muted-foreground">{jobTitle}</p>}
                                        </div>
                                    </div>
                                </CardHeader>
                                <CardContent className="space-y-3">
                                    {specialization && (
                                        <p className="text-xs text-muted-foreground">
                                            <span className="font-medium">{t('student_portal.specialization')}:</span>{' '}
                                            {specialization}
                                        </p>
                                    )}

                                    <div className="flex flex-wrap gap-1.5">
                                        {teacher.subjects.map((subj) => (
                                            <Badge key={subj.id} variant="secondary" className="gap-1">
                                                <BookOpen className="size-3" />
                                                {pickLocale(isAr, subj.name_en, subj.name_ar)}
                                                {subj.is_co_teacher ? ` (${t('student_portal.co_teacher')})` : ''}
                                            </Badge>
                                        ))}
                                    </div>

                                    {teacher.email && (
                                        <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                            <Mail className="size-3.5 shrink-0" />
                                            <span className="truncate">{teacher.email}</span>
                                        </p>
                                    )}
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
