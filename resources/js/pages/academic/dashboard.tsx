import { Head, Link } from '@inertiajs/react';
import { BookOpen, DoorOpen, FolderTree, GraduationCap, Layers, ListChecks, Sliders, Users } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Button } from '@/components/ui/button';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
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
    const { t, formatNumber } = useLocale();

    useBreadcrumbs([{ title: t('navigation.academic_structure'), href: '/academic' }]);

    return (
        <>
            <Head title={t('academic.dashboard.title')} />

            <PageHeader title={t('academic.dashboard.title')} description={t('academic.dashboard.description')} />

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <StatCard label={t('academic.dashboard.stages')} value={formatNumber(stats.educational_stages)} icon={FolderTree} />
                <StatCard label={t('academic.dashboard.grade_levels')} value={formatNumber(stats.grade_levels)} icon={GraduationCap} />
                <StatCard label={t('academic.dashboard.departments')} value={formatNumber(stats.academic_departments)} icon={Sliders} />
                <StatCard label={t('academic.dashboard.subjects')} value={formatNumber(stats.subjects)} icon={BookOpen} />
                <StatCard label={t('academic.dashboard.offerings')} value={formatNumber(stats.subject_offerings)} icon={ListChecks} />
                <StatCard label={t('academic.dashboard.curricula')} value={formatNumber(stats.curricula)} icon={Layers} />
                <StatCard label={t('academic.teaching_plans.curriculum_version')} value={formatNumber(stats.curriculum_versions)} icon={Layers} />
                <StatCard label={t('academic.dashboard.classes')} value={formatNumber(stats.academic_classes)} icon={Users} />
                <StatCard label={t('academic.dashboard.classrooms')} value={formatNumber(stats.classrooms)} icon={DoorOpen} />
            </div>

            <div className="flex flex-wrap gap-2">
                {[
                    { href: '/academic/stages', label: t('navigation.educational_stages') },
                    { href: '/academic/grade-levels', label: t('navigation.grade_levels') },
                    { href: '/academic/branch-structure', label: t('navigation.branch_availability') },
                    { href: '/academic/subjects', label: t('navigation.subjects') },
                    { href: '/academic/subject-offerings', label: t('navigation.subject_offerings') },
                    { href: '/academic/curricula', label: t('navigation.curricula') },
                    { href: '/academic/teaching-plans', label: t('navigation.teaching_plans') },
                    { href: '/academic/classes', label: t('navigation.academic_classes') },
                    { href: '/academic/classrooms', label: t('navigation.classrooms') },
                ].map((link) => (
                    <Button key={link.href} asChild variant="outline" size="sm">
                        <Link href={link.href}>{link.label}</Link>
                    </Button>
                ))}
            </div>
        </>
    );
}
