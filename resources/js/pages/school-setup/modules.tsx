import { Head, router } from '@inertiajs/react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Switch } from '@/components/ui/switch';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type ModuleRow = {
    key: string;
    name_en: string;
    name_ar: string;
    description_en: string;
    description_ar: string;
    type: 'core' | 'optional';
    availability: 'available' | 'not_yet_implemented';
    dependencies: string[];
    is_enabled: boolean;
};

export default function ModulesPage({ modules }: { modules: ModuleRow[] }) {
    const { locale, t } = useLocale();

    const toggleModule = (mod: ModuleRow, next: boolean) => {
        router.patch(`/school-setup/modules/${mod.key}`, { is_enabled: next }, { preserveScroll: true });
    };

    useBreadcrumbs([
        { title: t('school_setup.section'), href: '/school-setup/profile' },
        { title: locale === 'ar' ? 'وحدات النظام' : 'System Modules', href: '/school-setup/modules' },
    ]);

    return (
        <>
            <Head title={locale === 'ar' ? 'وحدات النظام' : 'System Modules'} />
            <PageHeader
                title={locale === 'ar' ? 'إدارة الوحدات الاختيارية' : 'System & Optional Modules'}
                description={locale === 'ar' ? 'تفعيل أو تعطيل الوحدات الاختيارية مع الحفاظ على البيانات التاريخية والتحقق من الاعتماديات' : 'Enable or disable optional school modules with dependency enforcement and full data preservation'}
            />

            <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                {modules.map((mod) => (
                    <Card key={mod.key}>
                        <CardHeader className="flex flex-row items-start justify-between gap-3">
                            <div>
                                <CardTitle className="text-base">{locale === 'ar' ? mod.name_ar : mod.name_en}</CardTitle>
                                <CardDescription className="mt-1 text-xs">
                                    {locale === 'ar' ? mod.description_ar : mod.description_en}
                                </CardDescription>
                            </div>
                            <Switch
                                checked={mod.is_enabled}
                                disabled={mod.type === 'core' || mod.availability !== 'available'}
                                onCheckedChange={(checked) => toggleModule(mod, checked)}
                                aria-label={mod.name_en}
                            />
                        </CardHeader>
                        <CardContent className="flex flex-wrap gap-1.5 text-xs">
                            <Badge variant={mod.type === 'core' ? 'default' : 'secondary'}>{mod.type}</Badge>
                            {mod.availability !== 'available' && <Badge variant="outline">Not Yet Implemented</Badge>}
                            {mod.dependencies.length > 0 && (
                                <Badge variant="outline">Requires: {mod.dependencies.join(', ')}</Badge>
                            )}
                        </CardContent>
                    </Card>
                ))}
            </div>
        </>
    );
}
