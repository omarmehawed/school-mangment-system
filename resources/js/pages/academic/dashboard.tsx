import { Head, Link } from '@inertiajs/react';
import { BookOpen, DoorOpen, FolderTree, GraduationCap, Layers, ListChecks, Sliders, Users } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Button } from '@/components/ui/button';
import AdministrationLayout from '@/layouts/administration/layout';
import { useLocale } from '@/lib/i18n';

type Props = {
    stats: {
        educational_stages: number;
        grade_levels: number;
        academic_departments: number;
        subjects: number;
        subject_offerings: number;
        curricula: number;
        curriculum_versions: number;
        academic_classes: number;
        classrooms: number;
    };
};

export default function AcademicDashboard({ stats }: Props) {
    const { locale } = useLocale();

    return (
        <AdministrationLayout breadcrumbs={[{ title: locale === 'ar' ? 'الهيكل الأكاديمي' : 'Academic Structure', href: '/academic' }]}>
            <Head title={locale === 'ar' ? 'الهيكل الأكاديمي' : 'Academic Structure Dashboard'} />

            <PageHeader
                title={locale === 'ar' ? 'لوحة الهيكل الأكاديمي' : 'Academic Structure Dashboard'}
                description={
                    locale === 'ar'
                        ? 'إحصائيات حقيقية من قاعدة البيانات للمراحل والصفوف والمواد والمناهج والفصول والقاعات'
                        : 'Database-driven overview of stages, grade levels, subjects, curricula, academic classes, and classrooms'
                }
            />

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <StatCard label={locale === 'ar' ? 'المراحل التعليمية' : 'Educational Stages'} value={stats.educational_stages} icon={FolderTree} />
                <StatCard label={locale === 'ar' ? 'الصفوف الدراسية' : 'Grade Levels'} value={stats.grade_levels} icon={GraduationCap} />
                <StatCard label={locale === 'ar' ? 'الأقسام الأكاديمية' : 'Academic Departments'} value={stats.academic_departments} icon={Sliders} />
                <StatCard label={locale === 'ar' ? 'المواد الدراسية' : 'Subjects'} value={stats.subjects} icon={BookOpen} />
                <StatCard label={locale === 'ar' ? 'إتاحة المواد' : 'Subject Offerings'} value={stats.subject_offerings} icon={ListChecks} />
                <StatCard label={locale === 'ar' ? 'المناهج الدراسية' : 'Curricula'} value={stats.curricula} icon={Layers} />
                <StatCard label={locale === 'ar' ? 'إصدارات المناهج' : 'Curriculum Versions'} value={stats.curriculum_versions} icon={Layers} />
                <StatCard label={locale === 'ar' ? 'الفصول الدراسية' : 'Academic Classes'} value={stats.academic_classes} icon={Users} />
                <StatCard label={locale === 'ar' ? 'القاعات الدراسية' : 'Physical Classrooms'} value={stats.classrooms} icon={DoorOpen} />
            </div>

            <div className="flex flex-wrap gap-2">
                {[
                    { href: '/academic/stages', label: 'Educational Stages' },
                    { href: '/academic/grade-levels', label: 'Grade Levels' },
                    { href: '/academic/branch-structure', label: 'Branch Availability' },
                    { href: '/academic/subjects', label: 'Subjects' },
                    { href: '/academic/subject-offerings', label: 'Subject Offerings' },
                    { href: '/academic/curricula', label: 'Curricula & Units' },
                    { href: '/academic/teaching-plans', label: 'Teaching Plans' },
                    { href: '/academic/classes', label: 'Academic Classes' },
                    { href: '/academic/classrooms', label: 'Classrooms' },
                ].map((link) => (
                    <Button key={link.href} asChild variant="outline" size="sm">
                        <Link href={link.href}>{link.label}</Link>
                    </Button>
                ))}
            </div>
        </AdministrationLayout>
    );
}
