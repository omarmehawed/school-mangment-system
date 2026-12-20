import { Head, router } from '@inertiajs/react';
import { PageHeader } from '@/components/shared/page-header';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Switch } from '@/components/ui/switch';
import AdministrationLayout from '@/layouts/administration/layout';
import { useLocale } from '@/lib/i18n';

type Props = {
    branches: { id: number; name_en: string; name_ar: string; code: string }[];
    gradeLevels: { id: number; name_en: string; name_ar: string; code: string }[];
    assignments: { branch_id: number; grade_level_id: number; is_available: boolean }[];
};

export default function BranchAcademicStructurePage({ branches, gradeLevels, assignments }: Props) {
    const { locale } = useLocale();

    const isAvailable = (branchId: number, gradeLevelId: number): boolean =>
        assignments.some((a) => a.branch_id === branchId && a.grade_level_id === gradeLevelId && a.is_available);

    const toggle = (branchId: number, gradeLevelId: number, next: boolean) => {
        router.post(
            '/academic/branch-structure/toggle',
            { branch_id: branchId, grade_level_id: gradeLevelId, is_available: next },
            { preserveScroll: true },
        );
    };

    return (
        <AdministrationLayout breadcrumbs={[{ title: 'Branch Academic Structure', href: '/academic/branch-structure' }]}>
            <Head title="Branch Academic Structure" />
            <PageHeader
                title={locale === 'ar' ? 'إتاحة الصفوف على مستوى الفروع' : 'Branch Academic Availability'}
                description={locale === 'ar' ? 'تحديد الصفوف المتاحة في كل فرع مدرسي' : 'Enable or disable grade level availability per branch'}
            />

            <div className="grid gap-4 md:grid-cols-2">
                {branches.map((branch) => (
                    <Card key={branch.id}>
                        <CardHeader>
                            <CardTitle className="text-base">
                                {locale === 'ar' ? branch.name_ar : branch.name_en} ({branch.code})
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {gradeLevels.map((grade) => {
                                const enabled = isAvailable(branch.id, grade.id);
                                return (
                                    <div key={grade.id} className="flex items-center justify-between rounded border px-3 py-2 text-sm">
                                        <span>{locale === 'ar' ? grade.name_ar : grade.name_en}</span>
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
        </AdministrationLayout>
    );
}
