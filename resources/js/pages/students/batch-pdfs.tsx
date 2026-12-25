import { Head, router } from '@inertiajs/react';
import { Download, RefreshCw } from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import type { TranslationKey } from '@/i18n/en';
import { useLocale } from '@/lib/i18n';

type BatchJob = {
    id: number;
    title: string;
    job_type: string;
    status: string;
    filename: string | null;
    error_message: string | null;
    created_at: string;
    completed_at: string | null;
};

type Props = {
    jobs: {
        data: BatchJob[];
        current_page: number;
        last_page: number;
        total: number;
    };
};

export default function BatchPdfsPage({ jobs }: Props) {
    const { t, formatDateTime } = useLocale();
    useBreadcrumbs([
        { title: t('navigation.students_directory'), href: '/students' },
        { title: t('pdf.batch.title'), href: '/students/cards/batch-jobs' },
    ]);

    return (
        <div className="space-y-6">
            <Head title={t('pdf.batch.title')} />
            <PageHeader
                title={t('pdf.batch.title')}
                description={t('pdf.batch.subtitle')}
                actions={
                    <Button size="sm" variant="outline" onClick={() => router.reload({ only: ['jobs'] })}>
                        <RefreshCw className="me-1.5 h-4 w-4" />
                        {t('pdf.batch.refresh')}
                    </Button>
                }
            />

            <Card>
                <CardContent className="overflow-x-auto pt-4">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b text-xs text-muted-foreground">
                                <th className="py-2 text-start">{t('pdf.batch.col_title')}</th>
                                <th className="py-2 text-start">{t('pdf.batch.col_status')}</th>
                                <th className="py-2 text-start">{t('pdf.batch.col_created')}</th>
                                <th className="py-2 text-end">{t('common.actions')}</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {jobs.data.map((job) => (
                                <tr key={job.id}>
                                    <td className="py-2.5 font-medium">
                                        {job.title}
                                        {job.error_message && <p className="text-xs text-destructive">{job.error_message}</p>}
                                    </td>
                                    <td className="py-2.5">
                                        <Badge variant={job.status === 'failed' ? 'destructive' : job.status === 'completed' ? 'default' : 'outline'}>
                                            {t(`pdf.batch.status.${job.status}` as TranslationKey)}
                                        </Badge>
                                    </td>
                                    <td className="py-2.5 text-muted-foreground">{formatDateTime(job.created_at)}</td>
                                    <td className="py-2.5 text-end">
                                        {job.status === 'completed' && (
                                            <Button size="sm" variant="outline" asChild>
                                                <a href={`/students/cards/batch-jobs/${job.id}/download`}>
                                                    <Download className="me-1.5 h-3.5 w-3.5" />
                                                    {t('pdf.batch.download')}
                                                </a>
                                            </Button>
                                        )}
                                    </td>
                                </tr>
                            ))}
                            {jobs.data.length === 0 && (
                                <tr>
                                    <td colSpan={4} className="py-8 text-center text-muted-foreground">
                                        {t('common.no_records')}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>
    );
}
