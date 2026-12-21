import { Head, router } from '@inertiajs/react';
import { Download, Upload } from 'lucide-react';
import { useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type PreviewRow = {
    row_number: number;
    data: Record<string, string>;
    is_duplicate: boolean;
    errors: string[];
};

type BatchRow = {
    id: number;
    original_filename: string;
    total_rows: number;
    imported_rows: number;
    skipped_rows: number;
    failed_rows: number;
    created_at: string;
};

type Props = {
    batches: BatchRow[];
};

export default function StudentImportPage({ batches }: Props) {
    const { t, formatDateTime, formatNumber } = useLocale();
    const [file, setFile] = useState<File | null>(null);
    const [preview, setPreview] = useState<{
        filename: string;
        rows: PreviewRow[];
        valid_count: number;
        duplicate_count: number;
        error_count: number;
    } | null>(null);
    const [skipDuplicates, setSkipDuplicates] = useState(true);
    const [busy, setBusy] = useState(false);

    useBreadcrumbs([
        { title: t('students.directory.title'), href: '/students' },
        { title: t('students.import.title'), href: '/students/import' },
    ]);

    const handlePreview = async () => {
        if (!file) return;
        setBusy(true);
        try {
            const formData = new FormData();
            formData.append('file', file);
            const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
            const res = await fetch('/students/import/preview', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' },
                body: formData,
            });
            if (res.ok) {
                setPreview(await res.json());
            }
        } finally {
            setBusy(false);
        }
    };

    const handleConfirm = () => {
        if (!preview) return;
        setBusy(true);
        router.post(
            '/students/import/confirm',
            {
                filename: preview.filename,
                skip_duplicates: skipDuplicates,
                rows: preview.rows.map((r) => ({ data: r.data })),
            },
            {
                onFinish: () => {
                    setBusy(false);
                    setPreview(null);
                    setFile(null);
                },
            },
        );
    };

    return (
        <>
            <Head title={t('students.import.title')} />
            <PageHeader
                title={t('students.import.title')}
                description={t('students.import.description')}
                actions={
                    <Button asChild variant="outline">
                        <a href="/students/import/template">
                            <Download className="me-1.5 h-4 w-4" />
                            {t('students.import.download_template')}
                        </a>
                    </Button>
                }
            />

            <Card>
                <CardHeader>
                    <CardTitle>{t('students.import.preview')}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                    <div className="flex flex-wrap items-center gap-3">
                        <Input type="file" accept=".csv,.txt" onChange={(e) => setFile(e.target.files?.[0] ?? null)} className="max-w-md" />
                        <Button onClick={handlePreview} disabled={!file || busy}>
                            <Upload className="me-1.5 h-4 w-4" />
                            {t('students.import.preview')}
                        </Button>
                    </div>

                    {preview && (
                        <div className="space-y-3 rounded border p-4 text-sm">
                            <div className="flex flex-wrap items-center gap-2">
                                <Badge>{formatNumber(preview.valid_count)}</Badge>
                                <Badge variant="secondary">{formatNumber(preview.duplicate_count)}</Badge>
                                <Badge variant="destructive">{formatNumber(preview.error_count)}</Badge>
                            </div>
                            <label className="flex items-center gap-2 text-xs">
                                <input type="checkbox" checked={skipDuplicates} onChange={(e) => setSkipDuplicates(e.target.checked)} />
                                <span>{t('students.import.skip_duplicates')}</span>
                            </label>
                            <Button onClick={handleConfirm} disabled={busy || preview.rows.length === 0}>
                                {t('students.import.confirm')}
                            </Button>
                        </div>
                    )}
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{t('students.import.recent_batches')}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-2 text-sm">
                    {batches.length === 0 ? (
                        <p className="text-muted-foreground">{t('common.no_data')}</p>
                    ) : (
                        batches.map((b) => (
                            <div key={b.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-3">
                                <div className="font-medium">{b.original_filename}</div>
                                <div className="flex items-center gap-2 text-xs text-muted-foreground">
                                    <span>
                                        {formatNumber(b.imported_rows)} / {formatNumber(b.total_rows)}
                                    </span>
                                    <span>· {formatDateTime(b.created_at)}</span>
                                </div>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>
        </>
    );
}
