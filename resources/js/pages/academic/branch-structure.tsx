import { Head, router } from '@inertiajs/react';
import { PageHeader } from '@/components/shared/page-header';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Switch } from '@/components/ui/switch';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Props = {
    branches: { id: number; name_en: string; name_ar: string; code: string }[];
    gradeLevels: { id: number; name_en: string; name_ar: string; code: string }[];
    assignments: { branch_id: number; grade_level_id: number; is_available: boolean }[];
};

export default function BranchAcademicStructurePage({ branches, gradeLevels, assignments }: Props) {
    const { t, localized } = useLocale();

    const isAvailable = (branchId: number, gradeLevelId: number): boolean =>
        assignments.some((a) => a.branch_id === branchId && a.grade_level_id === gradeLevelId && a.is_available);

    const toggle = (branchId: number, gradeLevelId: number, next: boolean) => {
        router.post(
            '/academic/branch-structure/toggle',
            { branch_id: branchId, grade_level_id: gradeLevelId, is_available: next },
            { preserveScroll: true },
        );
    };

    useBreadcrumbs([
        { title: t('academic.section'), href: '/academic' },
        { title: t('academic.branch_structure.title'), href: '/academic/branch-structure' },
    ]);

    return (
        <>
            <Head title={t('academic.branch_structure.title')} />
            <PageHeader title={t('academic.branch_structure.title')} description={t('academic.branch_structure.description')} />

            <div className="grid gap-4 md:grid-cols-2">
                {branches.map((branch) => (
                    <Card key={branch.id}>
                        <CardHeader>
                            <CardTitle className="text-base">
                                {localized(branch)} ({branch.code})
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {gradeLevels.map((grade) => {
                                const enabled = isAvailable(branch.id, grade.id);
                                return (
                                    <div key={grade.id} className="flex items-center justify-between rounded border px-3 py-2 text-sm">
                                        <span>{localized(grade)}</span>
                                        <Switch
                                            checked={enabled}
                                            onCheckedChange={(checked) => toggle(branch.id, grade.id, checked)}
                                            aria-label={`${branch.code}-${grade.code}`}
                                        />
                                    </div>
                                );
                            })}
                        </CardContent>
                    </Card>
                ))}
            </div>
        </>
    );
}
