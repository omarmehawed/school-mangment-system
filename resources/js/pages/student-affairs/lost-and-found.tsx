import { Head, router, useForm } from '@inertiajs/react';
import { CheckCircle2, Edit3, PackageCheck, PackageSearch, Plus, Search } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type BranchOption = { id: number; name_en: string; name_ar: string };

type LostItem = {
    id: number;
    branch_id: number;
    title: string;
    category: string | null;
    description: string;
    found_date: string;
    location_found: string;
    internal_notes: string | null;
    status: string;
    claimed_by_name: string | null;
    claimed_by_contact: string | null;
    returned_at: string | null;
    branch: BranchOption | null;
};

type Props = {
    kpis: { total: number; draft: number; published: number; returned: number; archived: number };
    items: { data: LostItem[]; total: number };
    branches: BranchOption[];
    filters: { search: string; status: string; branch_id: number | null };
    can: { manage: boolean };
};

export default function LostAndFoundAdminPage({ kpis, items, branches, filters, can }: Props) {
    const { locale, localized } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'شؤون الطلاب' : 'Student Affairs', href: '/student-affairs/dashboard' },
        { title: isAr ? 'إدارة المفقودات' : 'Lost & Found Management', href: '/student-affairs/lost-and-found' },
    ]);

    const [search, setSearch] = useState(filters.search ?? '');
    const [createOpen, setCreateOpen] = useState(false);
    const [editingItem, setEditingItem] = useState<LostItem | null>(null);
    const [returningItem, setReturningItem] = useState<LostItem | null>(null);

    const createForm = useForm({
        branch_id: branches[0]?.id ? String(branches[0].id) : '',
        title: '',
        category: '',
        description: '',
        found_date: new Date().toISOString().slice(0, 10),
        location_found: '',
        internal_notes: '',
        status: 'published',
    });

    const editForm = useForm({
        title: '',
        category: '',
        description: '',
        found_date: '',
        location_found: '',
        internal_notes: '',
        status: 'published',
    });

    const returnForm = useForm({
        claimed_by_name: '',
        claimed_by_contact: '',
        internal_notes: '',
        status: 'returned',
    });

    const applyFilters = (patch: Record<string, string | number | null>) => {
        const next: Record<string, string | number> = {};
        const merged = { ...filters, search, ...patch };
        Object.entries(merged).forEach(([k, v]) => {
            if (v !== null && v !== undefined && v !== '' && v !== 'all') next[k] = v as string | number;
        });
        router.get('/student-affairs/lost-and-found', next, { preserveState: true, preserveScroll: true });
    };

    const submitCreate = (e: React.FormEvent) => {
        e.preventDefault();
        createForm.post('/student-affairs/lost-and-found', {
            preserveScroll: true,
            onSuccess: () => {
                setCreateOpen(false);
                createForm.reset('title', 'category', 'description', 'location_found', 'internal_notes');
            },
        });
    };

    const openEdit = (item: LostItem) => {
        setEditingItem(item);
        editForm.setData({
            title: item.title,
            category: item.category ?? '',
            description: item.description,
            found_date: item.found_date?.slice(0, 10) ?? '',
            location_found: item.location_found,
            internal_notes: item.internal_notes ?? '',
            status: item.status,
        });
    };

    const submitEdit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!editingItem) return;
        editForm.patch(`/student-affairs/lost-and-found/${editingItem.id}`, {
            preserveScroll: true,
            onSuccess: () => setEditingItem(null),
        });
    };

    const submitReturn = (e: React.FormEvent) => {
        e.preventDefault();
        if (!returningItem) return;
        returnForm.post(`/student-affairs/lost-and-found/${returningItem.id}/return`, {
            preserveScroll: true,
            onSuccess: () => {
                setReturningItem(null);
                returnForm.reset();
            },
        });
    };

    const statusBadge = (status: string) => {
        switch (status) {
            case 'published':
                return <Badge className="bg-sky-100 text-sky-800 hover:bg-sky-100">{isAr ? 'منشور' : 'Published'}</Badge>;
            case 'returned':
            case 'resolved':
                return <Badge className="bg-emerald-100 text-emerald-800 hover:bg-emerald-100">{isAr ? 'تم التسليم' : 'Returned'}</Badge>;
            case 'claimed':
                return <Badge className="bg-amber-100 text-amber-800 hover:bg-amber-100">{isAr ? 'قيد المطالبة' : 'Claimed'}</Badge>;
            case 'draft':
                return <Badge variant="outline">{isAr ? 'مسودة' : 'Draft'}</Badge>;
            default:
                return <Badge variant="secondary">{isAr ? 'مؤرشف' : 'Archived'}</Badge>;
        }
    };

    return (
        <div className="space-y-6">
            <Head title={isAr ? 'إدارة المفقودات' : 'Lost & Found Management'} />

            <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">
                        {isAr ? 'إدارة المفقودات' : 'Lost & Found Management'}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {isAr
                            ? 'تسجيل ونشر المفقودات والتحقق من الاستلام وتسليمها لأصحابها (تظهر المنشورة للطلاب وأولياء الأمور للقراءة فقط).'
                            : 'Record, publish, verify claims, and track returned items. Published items appear read-only in Student & Parent portals.'}
                    </p>
                </div>
                {can.manage && (
                    <Button onClick={() => setCreateOpen(true)}>
                        <Plus className="me-2 h-4 w-4" />
                        {isAr ? 'تسجيل مفقود جديد' : 'Record Found Item'}
                    </Button>
                )}
            </div>

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                {[
                    { label: isAr ? 'الإجمالي' : 'Total', val: kpis.total },
                    { label: isAr ? 'مسودة' : 'Draft', val: kpis.draft },
                    { label: isAr ? 'منشور' : 'Published', val: kpis.published },
                    { label: isAr ? 'تم تسليمه' : 'Claimed / Returned', val: kpis.returned },
                    { label: isAr ? 'مؤرشف' : 'Archived', val: kpis.archived },
                ].map((kpi) => (
                    <Card key={kpi.label} className="bg-white">
                        <CardContent className="pt-5">
                            <p className="text-xs font-medium text-muted-foreground">{kpi.label}</p>
                            <p className="mt-1.5 text-2xl font-bold">{kpi.val}</p>
                        </CardContent>
                    </Card>
                ))}
            </div>

            <Card className="bg-white">
                <CardHeader className="pb-3">
                    <div className="flex flex-wrap items-center gap-3">
                        <div className="relative flex-1 min-w-[220px]">
                            <Search className="pointer-events-none absolute start-3 top-2.5 h-4 w-4 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                onKeyDown={(e) => e.key === 'Enter' && applyFilters({ search })}
                                placeholder={isAr ? 'بحث في المفقودات...' : 'Search items, locations, or claimers...'}
                                className="ps-9"
                            />
                        </div>
                        <Select value={filters.status || 'all'} onValueChange={(v) => applyFilters({ status: v })}>
                            <SelectTrigger className="w-44">
                                <SelectValue placeholder={isAr ? 'الحالة' : 'Status'} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{isAr ? 'كل الحالات' : 'All Statuses'}</SelectItem>
                                <SelectItem value="draft">{isAr ? 'مسودة' : 'Draft'}</SelectItem>
                                <SelectItem value="published">{isAr ? 'منشور' : 'Published'}</SelectItem>
                                <SelectItem value="claimed">{isAr ? 'قيد المطالبة' : 'Claimed'}</SelectItem>
                                <SelectItem value="returned">{isAr ? 'تم التسليم' : 'Returned'}</SelectItem>
                                <SelectItem value="archived">{isAr ? 'مؤرشف' : 'Archived'}</SelectItem>
                            </SelectContent>
                        </Select>
                        <Button variant="secondary" onClick={() => applyFilters({ search })}>
                            {isAr ? 'تصفية' : 'Filter'}
                        </Button>
                    </div>
                </CardHeader>
                <CardContent className="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>{isAr ? 'العنصر' : 'Item'}</TableHead>
                                <TableHead>{isAr ? 'الفرع / الموقع' : 'Branch & Location'}</TableHead>
                                <TableHead>{isAr ? 'تاريخ العثور' : 'Found Date'}</TableHead>
                                <TableHead>{isAr ? 'المستلم' : 'Claimed / Returned To'}</TableHead>
                                <TableHead>{isAr ? 'الحالة' : 'Status'}</TableHead>
                                <TableHead className="text-end">{isAr ? 'إجراءات' : 'Actions'}</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {items.data.length === 0 ? (
                                <TableRow>
                                    <TableCell colSpan={6} className="py-10 text-center text-sm text-muted-foreground">
                                        <PackageSearch className="mx-auto mb-2 h-6 w-6 opacity-50" />
                                        {isAr ? 'لا توجد عناصر مسجلة.' : 'No Lost & Found records found.'}
                                    </TableCell>
                                </TableRow>
                            ) : (
                                items.data.map((item) => (
                                    <TableRow key={item.id}>
                                        <TableCell>
                                            <div className="font-medium">{item.title}</div>
                                            <div className="line-clamp-1 text-xs text-muted-foreground">{item.description}</div>
                                        </TableCell>
                                        <TableCell>
                                            <div className="text-sm">{item.branch ? localized(item.branch) : '—'}</div>
                                            <div className="text-xs text-muted-foreground">{item.location_found}</div>
                                        </TableCell>
                                        <TableCell className="text-sm">{item.found_date?.slice(0, 10)}</TableCell>
                                        <TableCell className="text-sm">
                                            {item.claimed_by_name ? (
                                                <div>
                                                    <div className="font-medium">{item.claimed_by_name}</div>
                                                    {item.claimed_by_contact && (
                                                        <div className="text-xs text-muted-foreground">{item.claimed_by_contact}</div>
                                                    )}
                                                </div>
                                            ) : (
                                                <span className="text-muted-foreground">—</span>
                                            )}
                                        </TableCell>
                                        <TableCell>{statusBadge(item.status)}</TableCell>
                                        <TableCell className="text-end">
                                            {can.manage && (
                                                <div className="flex justify-end gap-1">
                                                    <Button variant="ghost" size="icon" onClick={() => openEdit(item)} title={isAr ? 'تعديل' : 'Edit'}>
                                                        <Edit3 className="h-4 w-4" />
                                                    </Button>
                                                    {item.status !== 'returned' && item.status !== 'archived' && (
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            className="text-emerald-700"
                                                            onClick={() => setReturningItem(item)}
                                                            title={isAr ? 'تسجيل الاستلام' : 'Record Claim / Return'}
                                                        >
                                                            <PackageCheck className="h-4 w-4" />
                                                        </Button>
                                                    )}
                                                </div>
                                            )}
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            {/* Create Dialog */}
            <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{isAr ? 'تسجيل مفقود جديد' : 'Record Found Item'}</DialogTitle>
                        <DialogDescription>
                            {isAr ? 'أدخل تفاصيل العنصر المفقود.' : 'Enter details of the found item.'}
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submitCreate} className="space-y-3">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1">
                                <Label>{isAr ? 'الفرع' : 'Branch'}</Label>
                                <Select value={createForm.data.branch_id} onValueChange={(v) => createForm.setData('branch_id', v)}>
                                    <SelectTrigger><SelectValue /></SelectTrigger>
                                    <SelectContent>
                                        {branches.map((b) => (
                                            <SelectItem key={b.id} value={String(b.id)}>{localized(b)}</SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1">
                                <Label>{isAr ? 'تاريخ العثور' : 'Found Date'}</Label>
                                <Input type="date" value={createForm.data.found_date} onChange={(e) => createForm.setData('found_date', e.target.value)} required />
                            </div>
                        </div>
                        <div className="space-y-1">
                            <Label>{isAr ? 'اسم العنصر' : 'Item Title'}</Label>
                            <Input value={createForm.data.title} onChange={(e) => createForm.setData('title', e.target.value)} required />
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1">
                                <Label>{isAr ? 'الموقع' : 'Location Found'}</Label>
                                <Input value={createForm.data.location_found} onChange={(e) => createForm.setData('location_found', e.target.value)} required />
                            </div>
                            <div className="space-y-1">
                                <Label>{isAr ? 'حالة النشر' : 'Initial Status'}</Label>
                                <Select value={createForm.data.status} onValueChange={(v) => createForm.setData('status', v)}>
                                    <SelectTrigger><SelectValue /></SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="published">{isAr ? 'نشر فوراً' : 'Published'}</SelectItem>
                                        <SelectItem value="draft">{isAr ? 'مسودة داخلية' : 'Draft'}</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>
                        <div className="space-y-1">
                            <Label>{isAr ? 'الوصف' : 'Description'}</Label>
                            <Textarea value={createForm.data.description} onChange={(e) => createForm.setData('description', e.target.value)} required />
                        </div>
                        <div className="space-y-1">
                            <Label>{isAr ? 'ملاحظات داخلية (غير مرئية للطلاب)' : 'Internal Notes (Staff Only)'}</Label>
                            <Textarea value={createForm.data.internal_notes} onChange={(e) => createForm.setData('internal_notes', e.target.value)} />
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setCreateOpen(false)}>{isAr ? 'إلغاء' : 'Cancel'}</Button>
                            <Button type="submit" disabled={createForm.processing}>{isAr ? 'حفظ' : 'Save'}</Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Edit Dialog */}
            <Dialog open={editingItem !== null} onOpenChange={(o) => !o && setEditingItem(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{isAr ? 'تعديل المفقود' : 'Edit Found Item'}</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitEdit} className="space-y-3">
                        <div className="space-y-1">
                            <Label>{isAr ? 'اسم العنصر' : 'Title'}</Label>
                            <Input value={editForm.data.title} onChange={(e) => editForm.setData('title', e.target.value)} required />
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1">
                                <Label>{isAr ? 'الموقع' : 'Location'}</Label>
                                <Input value={editForm.data.location_found} onChange={(e) => editForm.setData('location_found', e.target.value)} required />
                            </div>
                            <div className="space-y-1">
                                <Label>{isAr ? 'الحالة' : 'Status'}</Label>
                                <Select value={editForm.data.status} onValueChange={(v) => editForm.setData('status', v)}>
                                    <SelectTrigger><SelectValue /></SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="draft">{isAr ? 'مسودة' : 'Draft'}</SelectItem>
                                        <SelectItem value="published">{isAr ? 'منشور' : 'Published'}</SelectItem>
                                        <SelectItem value="claimed">{isAr ? 'قيد المطالبة' : 'Claimed'}</SelectItem>
                                        <SelectItem value="returned">{isAr ? 'تم التسليم' : 'Returned'}</SelectItem>
                                        <SelectItem value="archived">{isAr ? 'مؤرشف' : 'Archived'}</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>
                        <div className="space-y-1">
                            <Label>{isAr ? 'الوصف' : 'Description'}</Label>
                            <Textarea value={editForm.data.description} onChange={(e) => editForm.setData('description', e.target.value)} required />
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setEditingItem(null)}>{isAr ? 'إلغاء' : 'Cancel'}</Button>
                            <Button type="submit" disabled={editForm.processing}>{isAr ? 'حفظ' : 'Save'}</Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Claim / Return Dialog */}
            <Dialog open={returningItem !== null} onOpenChange={(o) => !o && setReturningItem(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <CheckCircle2 className="h-5 w-5 text-emerald-600" />
                            {isAr ? 'توثيق الاستلام والتسليم' : 'Verify Claim & Record Return'}
                        </DialogTitle>
                        <DialogDescription>{returningItem?.title}</DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submitReturn} className="space-y-3">
                        <div className="space-y-1">
                            <Label>{isAr ? 'اسم المستلم' : 'Recipient Full Name'}</Label>
                            <Input value={returnForm.data.claimed_by_name} onChange={(e) => returnForm.setData('claimed_by_name', e.target.value)} required />
                        </div>
                        <div className="space-y-1">
                            <Label>{isAr ? 'بيانات التواصل / رقم الطالب' : 'Contact / Student ID'}</Label>
                            <Input value={returnForm.data.claimed_by_contact} onChange={(e) => returnForm.setData('claimed_by_contact', e.target.value)} />
                        </div>
                        <div className="space-y-1">
                            <Label>{isAr ? 'ملاحظات التحقق الداخلية' : 'Verification Notes (Staff Only)'}</Label>
                            <Textarea value={returnForm.data.internal_notes} onChange={(e) => returnForm.setData('internal_notes', e.target.value)} />
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setReturningItem(null)}>{isAr ? 'إلغاء' : 'Cancel'}</Button>
                            <Button type="submit" disabled={returnForm.processing}>{isAr ? 'تأكيد التسليم' : 'Confirm Return'}</Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}
