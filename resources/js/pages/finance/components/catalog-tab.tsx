import { router, useForm } from '@inertiajs/react';
import { CheckCircle2, Plus, Search } from 'lucide-react';
import { useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useLocale } from '@/lib/i18n';
import type {
    BillableCategoryRow,
    BillableItemRow,
    FinanceLookups,
    Paginated,
    PriceListRow,
} from '../types';

type Props = {
    categories: BillableCategoryRow[];
    items: BillableItemRow[];
    priceLists: Paginated<PriceListRow>;
    lookups: FinanceLookups;
};

type PricePreviewResult = {
    resolved: boolean;
    conflict: boolean;
    price: string | null;
    currency_code: string | null;
    explanation: string;
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export function CatalogTab({ categories, items, priceLists, lookups }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    const [catOpen, setCatOpen] = useState(false);
    const [itemOpen, setItemOpen] = useState(false);
    const [plOpen, setPlOpen] = useState(false);
    const [plItemTarget, setPlItemTarget] = useState<PriceListRow | null>(null);

    const [previewItemId, setPreviewItemId] = useState<string>(String(items[0]?.id ?? ''));
    const [previewYearId, setPreviewYearId] = useState<string>(String(lookups.academic_years[0]?.id ?? ''));
    const [previewBranchId, setPreviewBranchId] = useState<string>('');
    const [previewResult, setPreviewResult] = useState<PricePreviewResult | null>(null);
    const [previewLoading, setPreviewLoading] = useState(false);

    const catForm = useForm({
        code: '',
        name_en: '',
        name_ar: '',
        category_type: 'tuition',
        sort_order: 0,
    });

    const itemForm = useForm({
        billable_category_id: String(categories[0]?.id ?? ''),
        code: '',
        name_en: '',
        name_ar: '',
        billing_frequency: 'annual',
        is_mandatory: true,
        allow_installments: true,
        allow_discounts: true,
    });

    const plForm = useForm({
        academic_year_id: String(lookups.academic_years[0]?.id ?? ''),
        branch_id: '',
        code: '',
        name_en: '',
        name_ar: '',
        effective_from: new Date().toISOString().slice(0, 10),
        effective_to: '',
        currency_code: 'USD',
    });

    const plItemForm = useForm({
        billable_item_id: String(items[0]?.id ?? ''),
        price: '',
    });

    const runPreview = async () => {
        if (!previewItemId || !previewYearId) {
            return;
        }
        setPreviewLoading(true);
        try {
            const params = new URLSearchParams({
                billable_item_id: previewItemId,
                academic_year_id: previewYearId,
            });
            if (previewBranchId) {
                params.set('branch_id', previewBranchId);
            }
            const res = await fetch(`/finance/price-resolution/preview?${params.toString()}`, {
                headers: { Accept: 'application/json' },
            });
            if (res.ok) {
                const data = (await res.json()) as PricePreviewResult;
                setPreviewResult(data);
            }
        } finally {
            setPreviewLoading(false);
        }
    };

    return (
        <div className="space-y-6">
            {/* Action Bar */}
            <div className="flex flex-wrap gap-2">
                <Button size="sm" onClick={() => setCatOpen(true)}>
                    <Plus className="me-1.5 size-4" />
                    {t('finance.catalog.create_category')}
                </Button>
                <Button size="sm" onClick={() => setItemOpen(true)}>
                    <Plus className="me-1.5 size-4" />
                    {t('finance.catalog.create_item')}
                </Button>
                <Button size="sm" onClick={() => setPlOpen(true)}>
                    <Plus className="me-1.5 size-4" />
                    {t('finance.catalog.create_price_list')}
                </Button>
            </div>

            {/* Price Resolution Preview */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('finance.catalog.price_preview')}</CardTitle>
                </CardHeader>
                <CardContent className="space-y-3">
                    <div className="grid gap-3 sm:grid-cols-4">
                        <select
                            className={SELECT_CLASS}
                            value={previewItemId}
                            onChange={(e) => setPreviewItemId(e.target.value)}
                        >
                            <option value="">{t('finance.catalog.select_item')}</option>
                            {items.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.code} — {isAr ? item.name_ar : item.name_en}
                                </option>
                            ))}
                        </select>
                        <select
                            className={SELECT_CLASS}
                            value={previewYearId}
                            onChange={(e) => setPreviewYearId(e.target.value)}
                        >
                            <option value="">{t('finance.common.academic_year')}</option>
                            {lookups.academic_years.map((y) => (
                                <option key={y.id} value={y.id}>
                                    {isAr ? y.name_ar : y.name_en}
                                </option>
                            ))}
                        </select>
                        <select
                            className={SELECT_CLASS}
                            value={previewBranchId}
                            onChange={(e) => setPreviewBranchId(e.target.value)}
                        >
                            <option value="">{t('finance.common.all_branches')}</option>
                            {lookups.branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {isAr ? b.name_ar : b.name_en}
                                </option>
                            ))}
                        </select>
                        <Button
                            type="button"
                            variant="secondary"
                            disabled={previewLoading || !previewItemId || !previewYearId}
                            onClick={runPreview}
                        >
                            <Search className="me-1.5 size-4" />
                            {t('finance.catalog.resolve_price')}
                        </Button>
                    </div>
                    {previewResult && (
                        <div className="rounded-md border bg-muted/40 p-3 text-sm">
                            <div className="flex flex-wrap items-center gap-2 font-medium">
                                <Badge variant={previewResult.resolved ? 'default' : 'destructive'}>
                                    {previewResult.resolved
                                        ? `${previewResult.price} ${previewResult.currency_code ?? ''}`
                                        : t('finance.catalog.unresolved')}
                                </Badge>
                                <span className="text-muted-foreground">{previewResult.explanation}</span>
                            </div>
                        </div>
                    )}
                </CardContent>
            </Card>

            {/* Price Lists */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('finance.catalog.price_lists')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="rounded-md border overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('finance.common.code')}</TableHead>
                                    <TableHead>{t('finance.common.name')}</TableHead>
                                    <TableHead>{t('finance.common.academic_year')}</TableHead>
                                    <TableHead>{t('finance.common.status')}</TableHead>
                                    <TableHead>{t('finance.catalog.items_count')}</TableHead>
                                    <TableHead className="text-end">{t('finance.common.actions')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {priceLists.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={6} className="py-6 text-center text-muted-foreground">
                                            {t('finance.common.no_records')}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    priceLists.data.map((pl) => (
                                        <TableRow key={pl.id}>
                                            <TableCell className="font-mono text-xs">{pl.code}</TableCell>
                                            <TableCell>{isAr ? pl.name_ar : pl.name_en}</TableCell>
                                            <TableCell>
                                                {pl.academic_year
                                                    ? isAr
                                                        ? pl.academic_year.name_ar
                                                        : pl.academic_year.name_en
                                                    : '—'}
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant={pl.status === 'published' ? 'default' : 'secondary'}>
                                                    {pl.status}
                                                </Badge>
                                            </TableCell>
                                            <TableCell>{pl.items?.length ?? 0}</TableCell>
                                            <TableCell className="text-end space-x-2">
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => setPlItemTarget(pl)}
                                                >
                                                    <Plus className="me-1 size-3.5" />
                                                    {t('finance.catalog.add_price_item')}
                                                </Button>
                                                {pl.status !== 'published' && (
                                                    <Button
                                                        size="sm"
                                                        onClick={() =>
                                                            router.post(`/finance/price-lists/${pl.id}/publish`, {}, { preserveScroll: true })
                                                        }
                                                    >
                                                        <CheckCircle2 className="me-1 size-3.5" />
                                                        {t('finance.catalog.publish')}
                                                    </Button>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            {/* Categories & Billable Items */}
            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{t('finance.catalog.categories')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="rounded-md border overflow-x-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{t('finance.common.code')}</TableHead>
                                        <TableHead>{t('finance.common.name')}</TableHead>
                                        <TableHead>{t('finance.common.type')}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {categories.map((cat) => (
                                        <TableRow key={cat.id}>
                                            <TableCell className="font-mono text-xs">{cat.code}</TableCell>
                                            <TableCell>{isAr ? cat.name_ar : cat.name_en}</TableCell>
                                            <TableCell>{cat.category_type ?? '—'}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{t('finance.catalog.billable_items')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="rounded-md border overflow-x-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{t('finance.common.code')}</TableHead>
                                        <TableHead>{t('finance.common.name')}</TableHead>
                                        <TableHead>{t('finance.catalog.category')}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {items.map((item) => (
                                        <TableRow key={item.id}>
                                            <TableCell className="font-mono text-xs">{item.code}</TableCell>
                                            <TableCell>{isAr ? item.name_ar : item.name_en}</TableCell>
                                            <TableCell>
                                                {item.category
                                                    ? isAr
                                                        ? item.category.name_ar
                                                        : item.category.name_en
                                                    : '—'}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    </CardContent>
                </Card>
            </div>

            {/* Create Category Dialog */}
            <FormDialog
                open={catOpen}
                onOpenChange={setCatOpen}
                title={t('finance.catalog.create_category')}
                processing={catForm.processing}
                isDirty={catForm.isDirty}
                onReset={() => catForm.reset()}
                onSubmit={(e) => {
                    e.preventDefault();
                    catForm.post('/finance/categories', {
                        preserveScroll: true,
                        onSuccess: () => {
                            catForm.reset();
                            setCatOpen(false);
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <div>
                        <Label>{t('finance.common.code')}</Label>
                        <Input
                            value={catForm.data.code}
                            onChange={(e) => catForm.setData('code', e.target.value)}
                            required
                        />
                    </div>
                    <div>
                        <Label>{t('finance.common.name_en')}</Label>
                        <Input
                            value={catForm.data.name_en}
                            onChange={(e) => catForm.setData('name_en', e.target.value)}
                            required
                        />
                    </div>
                    <div>
                        <Label>{t('finance.common.name_ar')}</Label>
                        <Input
                            value={catForm.data.name_ar}
                            onChange={(e) => catForm.setData('name_ar', e.target.value)}
                            required
                        />
                    </div>
                </div>
            </FormDialog>

            {/* Create Billable Item Dialog */}
            <FormDialog
                open={itemOpen}
                onOpenChange={setItemOpen}
                title={t('finance.catalog.create_item')}
                processing={itemForm.processing}
                isDirty={itemForm.isDirty}
                onReset={() => itemForm.reset()}
                onSubmit={(e) => {
                    e.preventDefault();
                    itemForm.post('/finance/items', {
                        preserveScroll: true,
                        onSuccess: () => {
                            itemForm.reset();
                            setItemOpen(false);
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <div>
                        <Label>{t('finance.catalog.category')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={itemForm.data.billable_category_id}
                            onChange={(e) => itemForm.setData('billable_category_id', e.target.value)}
                            required
                        >
                            {categories.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {isAr ? c.name_ar : c.name_en}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <Label>{t('finance.common.code')}</Label>
                        <Input
                            value={itemForm.data.code}
                            onChange={(e) => itemForm.setData('code', e.target.value)}
                            required
                        />
                    </div>
                    <div>
                        <Label>{t('finance.common.name_en')}</Label>
                        <Input
                            value={itemForm.data.name_en}
                            onChange={(e) => itemForm.setData('name_en', e.target.value)}
                            required
                        />
                    </div>
                    <div>
                        <Label>{t('finance.common.name_ar')}</Label>
                        <Input
                            value={itemForm.data.name_ar}
                            onChange={(e) => itemForm.setData('name_ar', e.target.value)}
                            required
                        />
                    </div>
                </div>
            </FormDialog>

            {/* Create Price List Dialog */}
            <FormDialog
                open={plOpen}
                onOpenChange={setPlOpen}
                title={t('finance.catalog.create_price_list')}
                processing={plForm.processing}
                isDirty={plForm.isDirty}
                onReset={() => plForm.reset()}
                onSubmit={(e) => {
                    e.preventDefault();
                    plForm.post('/finance/price-lists', {
                        preserveScroll: true,
                        onSuccess: () => {
                            plForm.reset();
                            setPlOpen(false);
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <div>
                        <Label>{t('finance.common.academic_year')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={plForm.data.academic_year_id}
                            onChange={(e) => plForm.setData('academic_year_id', e.target.value)}
                            required
                        >
                            {lookups.academic_years.map((y) => (
                                <option key={y.id} value={y.id}>
                                    {isAr ? y.name_ar : y.name_en}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <Label>{t('finance.common.branch')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={plForm.data.branch_id}
                            onChange={(e) => plForm.setData('branch_id', e.target.value)}
                        >
                            <option value="">{t('finance.common.all_branches')}</option>
                            {lookups.branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {isAr ? b.name_ar : b.name_en}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <Label>{t('finance.common.code')}</Label>
                        <Input
                            value={plForm.data.code}
                            onChange={(e) => plForm.setData('code', e.target.value)}
                            required
                        />
                    </div>
                    <div>
                        <Label>{t('finance.common.name_en')}</Label>
                        <Input
                            value={plForm.data.name_en}
                            onChange={(e) => plForm.setData('name_en', e.target.value)}
                            required
                        />
                    </div>
                    <div>
                        <Label>{t('finance.common.name_ar')}</Label>
                        <Input
                            value={plForm.data.name_ar}
                            onChange={(e) => plForm.setData('name_ar', e.target.value)}
                            required
                        />
                    </div>
                    <div className="grid grid-cols-2 gap-3">
                        <div>
                            <Label>{t('finance.catalog.effective_from')}</Label>
                            <Input
                                type="date"
                                value={plForm.data.effective_from}
                                onChange={(e) => plForm.setData('effective_from', e.target.value)}
                                required
                            />
                        </div>
                        <div>
                            <Label>{t('finance.common.currency')}</Label>
                            <Input
                                value={plForm.data.currency_code}
                                onChange={(e) => plForm.setData('currency_code', e.target.value)}
                                maxLength={3}
                                required
                            />
                        </div>
                    </div>
                </div>
            </FormDialog>

            {/* Add Price List Item Dialog */}
            <FormDialog
                open={plItemTarget !== null}
                onOpenChange={(open) => !open && setPlItemTarget(null)}
                title={t('finance.catalog.add_price_item')}
                processing={plItemForm.processing}
                isDirty={plItemForm.isDirty}
                onReset={() => plItemForm.reset()}
                onSubmit={(e) => {
                    e.preventDefault();
                    if (!plItemTarget) {
                        return;
                    }
                    plItemForm.post(`/finance/price-lists/${plItemTarget.id}/items`, {
                        preserveScroll: true,
                        onSuccess: () => {
                            plItemForm.reset();
                            setPlItemTarget(null);
                        },
                    });
                }}
            >
                <div className="space-y-3">
                    <div>
                        <Label>{t('finance.catalog.billable_item')}</Label>
                        <select
                            className={SELECT_CLASS}
                            value={plItemForm.data.billable_item_id}
                            onChange={(e) => plItemForm.setData('billable_item_id', e.target.value)}
                            required
                        >
                            {items.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.code} — {isAr ? item.name_ar : item.name_en}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <Label>{t('finance.common.amount')}</Label>
                        <Input
                            type="number"
                            step="0.01"
                            min="0"
                            value={plItemForm.data.price}
                            onChange={(e) => plItemForm.setData('price', e.target.value)}
                            required
                        />
                    </div>
                </div>
            </FormDialog>
        </div>
    );
}
