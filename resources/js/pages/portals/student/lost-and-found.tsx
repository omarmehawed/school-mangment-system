import { Head } from '@inertiajs/react';
import { Calendar, MapPin, PackageSearch } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import type { StudentProfile } from './types';
import { formatShortDate } from './types';

type LostAndFoundItem = {
    id: number;
    title: string;
    description: string | null;
    image_path: string | null;
    found_date: string;
    location_found: string | null;
    status: string;
};

type Props = {
    student: StudentProfile;
    items: LostAndFoundItem[];
};

export default function StudentLostAndFoundPage({ items }: Props) {
    const { t, locale } = useLocale();

    useBreadcrumbs([
        { title: t('student_portal.title'), href: '/portal/student' },
        { title: t('student_portal.lost_and_found_title'), href: '/portal/student/lost-and-found' },
    ]);

    return (
        <div className="space-y-6">
            <Head title={t('student_portal.lost_and_found_title')} />

            <PageHeader
                title={t('student_portal.lost_and_found_title')}
                description={t('student_portal.lost_and_found_subtitle')}
            />

            {items.length === 0 ? (
                <Card>
                    <CardContent className="flex flex-col items-center justify-center gap-2 py-12 text-center text-sm text-muted-foreground">
                        <PackageSearch className="size-8 text-muted-foreground/60" />
                        <p>{t('student_portal.no_lost_items')}</p>
                    </CardContent>
                </Card>
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {items.map((item) => (
                        <Card key={item.id} className="overflow-hidden">
                            {item.image_path && (
                                <div className="aspect-video w-full overflow-hidden bg-muted">
                                    <img
                                        src={item.image_path}
                                        alt={item.title}
                                        className="h-full w-full object-cover"
                                    />
                                </div>
                            )}
                            <CardHeader className="pb-2">
                                <div className="flex items-start justify-between gap-2">
                                    <CardTitle className="text-base">{item.title}</CardTitle>
                                    <Badge variant="secondary">{t('student_portal.status_published')}</Badge>
                                </div>
                            </CardHeader>
                            <CardContent className="space-y-2 text-sm">
                                {item.description && <p className="text-muted-foreground">{item.description}</p>}
                                <div className="flex flex-wrap items-center gap-3 pt-1 text-xs text-muted-foreground">
                                    <span className="inline-flex items-center gap-1">
                                        <Calendar className="size-3.5" />
                                        {t('student_portal.found_date')}: {formatShortDate(item.found_date, locale)}
                                    </span>
                                    {item.location_found && (
                                        <span className="inline-flex items-center gap-1">
                                            <MapPin className="size-3.5" />
                                            {t('student_portal.location_found')}: {item.location_found}
                                        </span>
                                    )}
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            )}
        </div>
    );
}
