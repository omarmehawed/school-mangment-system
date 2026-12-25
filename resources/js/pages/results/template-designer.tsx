import { Head, Link, router } from '@inertiajs/react';
import { ArrowDown, ArrowLeft, ArrowUp, Eye, Save } from 'lucide-react';
import { useState } from 'react';
import { FormField } from '@/components/forms/form-field';
import { PageHeader } from '@/components/shared/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import type { ReportCardTemplateRow } from './types';

type AvailableBlock = {
    key: string;
    label_en: string;
    label_ar: string;
};

type Props = {
    template: ReportCardTemplateRow;
    availableBlocks: AvailableBlock[];
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-2.5 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export default function TemplateDesignerPage({ template, availableBlocks }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('results.title'), href: '/results' },
        { title: t('results.designer.title'), href: `/results/templates/${template.id}/designer` },
    ]);

    const initialConfig = template.layout_config ?? {};
    const initialBlocks = Array.isArray(initialConfig.blocks)
        ? initialConfig.blocks
        : availableBlocks.map((b) => b.key);

    const [nameEn, setNameEn] = useState(template.name_en);
    const [nameAr, setNameAr] = useState(template.name_ar);
    const [blocks, setBlocks] = useState<string[]>(initialBlocks);
    const [language, setLanguage] = useState<string>(String(initialConfig.language ?? 'bilingual'));
    const [showRank, setShowRank] = useState<boolean>(Boolean(initialConfig.show_rank ?? true));
    const [showAttendance, setShowAttendance] = useState<boolean>(Boolean(initialConfig.show_attendance ?? true));
    const [showComments, setShowComments] = useState<boolean>(Boolean(initialConfig.show_comments ?? true));
    const [saving, setSaving] = useState(false);

    const toggleBlock = (key: string) => {
        setBlocks((prev) => (prev.includes(key) ? prev.filter((item) => item !== key) : [...prev, key]));
    };

    const moveBlock = (key: string, direction: -1 | 1) => {
        setBlocks((prev) => {
            const idx = prev.indexOf(key);
            if (idx === -1) {
                return prev;
            }
            const nextIdx = idx + direction;
            if (nextIdx < 0 || nextIdx >= prev.length) {
                return prev;
            }
            const copy = [...prev];
            const [moved] = copy.splice(idx, 1);
            copy.splice(nextIdx, 0, moved);
            return copy;
        });
    };

    const handleSave = () => {
        setSaving(true);
        router.post(
            `/results/templates/${template.id}/save`,
            {
                name_en: nameEn,
                name_ar: nameAr,
                layout_config: {
                    ...initialConfig,
                    blocks,
                    language,
                    show_rank: showRank,
                    show_attendance: showAttendance,
                    show_comments: showComments,
                },
            },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
            },
        );
    };

    const orderedBlocks = [
        ...blocks
            .map((key) => availableBlocks.find((b) => b.key === key))
            .filter((b): b is AvailableBlock => b !== undefined),
        ...availableBlocks.filter((b) => !blocks.includes(b.key)),
    ];

    return (
        <div className="space-y-6">
            <Head title={t('results.designer.title')} />

            <PageHeader
                title={t('results.designer.title')}
                description={t('results.designer.subtitle')}
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link href="/results?tab=documents">
                                <ArrowLeft className="me-1.5 h-4 w-4" />
                                {t('results.designer.back_to_results')}
                            </Link>
                        </Button>
                        <Button variant="outline" asChild>
                            <a href={`/results/templates/${template.id}/preview`} target="_blank" rel="noreferrer">
                                <Eye className="me-1.5 h-4 w-4" />
                                {t('results.designer.preview_pdf')}
                            </a>
                        </Button>
                        <Button onClick={handleSave} disabled={saving}>
                            <Save className="me-1.5 h-4 w-4" />
                            {t('results.designer.save_btn')}
                        </Button>
                    </div>
                }
            />

            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{t('results.designer.blocks_title')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {orderedBlocks.map((block) => {
                            const enabled = blocks.includes(block.key);
                            return (
                                <div
                                    key={block.key}
                                    className="flex items-center justify-between rounded-lg border px-3 py-2"
                                >
                                    <label className="flex items-center gap-2 text-sm font-medium">
                                        <input
                                            type="checkbox"
                                            checked={enabled}
                                            onChange={() => toggleBlock(block.key)}
                                        />
                                        <span>{isAr ? block.label_ar : block.label_en}</span>
                                    </label>
                                    {enabled && (
                                        <div className="flex gap-1">
                                            <Button
                                                size="icon"
                                                variant="ghost"
                                                type="button"
                                                title={t('results.designer.move_up')}
                                                onClick={() => moveBlock(block.key, -1)}
                                            >
                                                <ArrowUp className="h-4 w-4" />
                                            </Button>
                                            <Button
                                                size="icon"
                                                variant="ghost"
                                                type="button"
                                                title={t('results.designer.move_down')}
                                                onClick={() => moveBlock(block.key, 1)}
                                            >
                                                <ArrowDown className="h-4 w-4" />
                                            </Button>
                                        </div>
                                    )}
                                </div>
                            );
                        })}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{t('results.designer.options_title')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <FormField label={t('results.designer.name_en')}>
                            <Input value={nameEn} onChange={(e) => setNameEn(e.target.value)} />
                        </FormField>
                        <FormField label={t('results.designer.name_ar')}>
                            <Input value={nameAr} onChange={(e) => setNameAr(e.target.value)} />
                        </FormField>
                        <FormField label={t('results.designer.language_label')}>
                            <select
                                className={SELECT_CLASS}
                                value={language}
                                onChange={(e) => setLanguage(e.target.value)}
                            >
                                <option value="bilingual">{t('results.designer.lang_bilingual')}</option>
                                <option value="ar">{t('results.designer.lang_ar')}</option>
                                <option value="en">{t('results.designer.lang_en')}</option>
                            </select>
                        </FormField>
                        <div className="space-y-2 pt-2">
                            <label className="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={showRank}
                                    onChange={(e) => setShowRank(e.target.checked)}
                                />
                                <span>{t('results.designer.show_rank')}</span>
                            </label>
                            <label className="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={showAttendance}
                                    onChange={(e) => setShowAttendance(e.target.checked)}
                                />
                                <span>{t('results.designer.show_attendance')}</span>
                            </label>
                            <label className="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={showComments}
                                    onChange={(e) => setShowComments(e.target.checked)}
                                />
                                <span>{t('results.designer.show_comments')}</span>
                            </label>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}
