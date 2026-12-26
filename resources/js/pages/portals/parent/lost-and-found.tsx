import { Head } from '@inertiajs/react';
import { Calendar, MapPin, PackageSearch, Search } from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/feedback/empty-state';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { ChildSwitcherBar } from './components/child-switcher-bar';
import type { ParentPortalBaseProps } from './types';
import { formatShortDate, withChildQuery } from './types';

type LostAndFoundItem = {
    id: number;
    title: string;
    description: string | null;
    image_path: string | null;
    found_date: string;
    location_found: string | null;
    status: string;
};

type Props = ParentPortalBaseProps & {
    items: LostAndFoundItem[];
};

export default function ParentLostAndFoundPage({ children, selectedChild, selected_child_id, items }: Props) {
    const { t, locale } = useLocale();
    const [search, setSearch] = useState('');

    useBreadcrumbs([
        { title: t('portal.parent.title'), href: withChildQuery('/portal/parent', selected_child_id) },
        {
            title: t('portal.parent.lost_and_found_title'),
            href: withChildQuery('/portal/parent/lost-and-found', selected_child_id),
        },
    ]);

    const normalizedSearch = search.trim().toLowerCase();
    const filteredItems = normalizedSearch
        ? items.filter(
              (item) =>
                  item.title.toLowerCase().includes(normalizedSearch) ||
                  (item.description?.toLowerCase().includes(normalizedSearch) ?? false) ||
                  (item.location_found?.toLowerCase().includes(normalizedSearch) ?? false),
          )
        : items;

    return (
        <div className="space-y-6">
            <Head title={t('portal.parent.lost_and_found_title')} />

            <PageHeader
                title={t('portal.parent.lost_and_found_title')}
                description={t('portal.parent.lost_and_found_subtitle')}
            />

            <ChildSwitcherBar childrenList={children} selectedChild={selectedChild} />

            {/* Search Filter */}
            {items.length > 0 && (
                <div className="relative max-w-md">
                    <Search className="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        type="search"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder={t('portal.parent.search_lost_items')}
                        className="ps-9"
                    />
                </div>
            )}

            {filteredItems.length === 0 ? (
                <EmptyState
                    icon={PackageSearch}
                    title={t('portal.parent.no_lost_items_title')}
                    description={t('portal.parent.no_lost_items_desc')}
                />
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {filteredItems.map((item) => (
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
                                    <Badge variant="secondary">{t('portal.parent.status_published')}</Badge>
                                </div>
                            </CardHeader>
                            <CardContent className="space-y-2 text-sm">
                                {item.description && <p className="text-muted-foreground">{item.description}</p>}
                                <div className="flex flex-wrap items-center gap-3 pt-1 text-xs text-muted-foreground">
                                    <span className="inline-flex items-center gap-1">
                                        <Calendar className="size-3.5" />
                                        {t('portal.parent.found_date')}: {formatShortDate(item.found_date, locale)}
                                    </span>
                                    {item.location_found && (
                                        <span className="inline-flex items-center gap-1">
                                            <MapPin className="size-3.5" />
                                            {t('portal.parent.location_found')}: {item.location_found}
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
