import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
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
    const { t, locale, localized } = useLocale();
    const isAr = locale === 'ar';
    const hasMultipleBranches = branches.length > 1;
    const [selectedBranchId, setSelectedBranchId] = useState<string>('');

    const visibleBranches =
        hasMultipleBranches && selectedBranchId !== ''
            ? branches.filter((b) => String(b.id) === selectedBranchId)
            : branches;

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
            <PageHeader
                title={t('academic.branch_structure.title')}
                description={t('academic.branch_structure.description')}
                actions={
                    hasMultipleBranches ? (
                        <select
                            value={selectedBranchId}
                            onChange={(e) => setSelectedBranchId(e.target.value)}
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">{isAr ? 'كل الفروع (مصفوفة)' : 'All Branches (Matrix)'}</option>
                            {branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {localized(b)} ({b.code})
                                </option>
                            ))}
                        </select>
                    ) : undefined
                }
            />

            {hasMultipleBranches && selectedBranchId === '' ? (
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            {isAr ? 'مصفوفة توفر الصفوف الدراسية حسب الفرع' : 'Branch Grade-Level Availability Matrix'}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b text-start text-xs text-muted-foreground">
                                    <th className="p-2 text-start">{isAr ? 'الصف الدراسي' : 'Grade Level'}</th>
                                    {branches.map((b) => (
                                        <th key={b.id} className="p-2 text-center">
                                            <div>{localized(b)}</div>
                                            <Badge variant="outline" className="text-[10px]">
                                                {b.code}
                                            </Badge>
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {gradeLevels.map((grade) => (
                                    <tr key={grade.id} className="border-b hover:bg-muted/40">
                                        <td className="p-2 font-medium">
                                            {localized(grade)}{' '}
                                            <span className="text-xs text-muted-foreground">({grade.code})</span>
                                        </td>
                                        {branches.map((branch) => {
                                            const enabled = isAvailable(branch.id, grade.id);
                                            return (
                                                <td key={branch.id} className="p-2 text-center">
                                                    <div className="inline-flex items-center justify-center">
                                                        <Switch
                                                            checked={enabled}
                                                            onCheckedChange={(checked) => toggle(branch.id, grade.id, checked)}
                                                            aria-label={`${branch.code}-${grade.code}`}
                                                        />
                                                    </div>
                                                </td>
                                            );
                                        })}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            ) : (
                <div className="grid gap-4">
                    {visibleBranches.map((branch) => (
                        <Card key={branch.id}>
                            <CardHeader>
                                <CardTitle className="text-base">
                                    {localized(branch)} ({branch.code})
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                {gradeLevels.map((grade) => {
                                    const enabled = isAvailable(branch.id, grade.id);
                                    return (
                                        <div key={grade.id} className="flex items-center justify-between rounded border px-3 py-2 text-sm">
                                            <div>
                                                <span className="font-medium">{localized(grade)}</span>
                                                <span className="ms-1.5 text-xs text-muted-foreground">({grade.code})</span>
                                            </div>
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
            )}
        </>
    );
}
