import { Download, ExternalLink, Plus, Trash2 } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useLocale } from '@/lib/i18n';
import { PaginationBar } from './types';
import type { Paginated, ResourceRow } from './types';

type Props = {
    resources: Paginated<ResourceRow>;
    canUpload: boolean;
    onOpenUpload: () => void;
    onArchive: (res: ResourceRow) => void;
};

export function LearningResourcesTab({ resources, canUpload, onOpenUpload, onArchive }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    return (
        <Card>
            <CardHeader className="flex flex-row items-center justify-between">
                <CardTitle>{t('learning.tabs.resources')}</CardTitle>
                {canUpload && (
                    <Button size="sm" onClick={onOpenUpload}>
                        <Plus className="me-1.5 h-4 w-4" />
                        {t('learning.upload_resource')}
                    </Button>
                )}
            </CardHeader>
            <CardContent className="overflow-x-auto">
                <table className="w-full text-sm">
                    <thead>
                        <tr className="border-b text-xs text-muted-foreground">
                            <th className="py-2 text-start">{t('learning.ui.title')}</th>
                            <th className="py-2 text-start">{t('learning.ui.type')}</th>
                            <th className="py-2 text-start">{t('learning.ui.subject')}</th>
                            <th className="py-2 text-end">{t('common.actions')}</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {resources.data.map((res) => (
                            <tr key={res.id}>
                                <td className="py-2.5 font-medium">{res.title}</td>
                                <td className="py-2.5">
                                    <Badge variant="outline">{res.type}</Badge>
                                </td>
                                <td className="py-2.5">{isAr ? res.subject_name_ar : res.subject_name_en}</td>
                                <td className="py-2.5 text-end">
                                    <div className="flex justify-end gap-1.5">
                                        {res.type === 'external_link' && res.external_url ? (
                                            <Button size="sm" variant="outline" asChild>
                                                <a href={res.external_url} target="_blank" rel="noopener noreferrer">
                                                    <ExternalLink className="h-3.5 w-3.5" />
                                                </a>
                                            </Button>
                                        ) : (
                                            <Button size="sm" variant="outline" asChild>
                                                <a href={`/learning/resources/${res.id}/download`}>
                                                    <Download className="h-3.5 w-3.5" />
                                                </a>
                                            </Button>
                                        )}
                                        <Button size="sm" variant="ghost" onClick={() => onArchive(res)}>
                                            <Trash2 className="h-3.5 w-3.5 text-destructive" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        ))}
                        {resources.data.length === 0 && (
                            <tr>
                                <td colSpan={4} className="py-8 text-center text-muted-foreground">
                                    {t('common.no_records')}
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
                <PaginationBar data={resources} />
            </CardContent>
        </Card>
    );
}
