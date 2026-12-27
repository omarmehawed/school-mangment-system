import { Head, router } from '@inertiajs/react';
import { Eye, History, Search } from 'lucide-react';
import { useState } from 'react';
import { MobileRecordCard } from '@/components/shared/mobile-record-card';
import { PageHeader } from '@/components/shared/page-header';
import { PaginationBar, type LaravelPaginatorLike } from '@/components/shared/pagination-bar';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type AuditLogRow = {
    id: number;
    action: 'created' | 'updated' | 'deleted' | 'restored' | 'force_deleted';
    auditable_type: string;
    auditable_id: number;
    entity_label: string;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    ip_address: string | null;
    created_at: string | null;
    actor: { id: number; name: string; avatar_url: string | null } | null;
};

type Props = {
    logs: LaravelPaginatorLike & { data: AuditLogRow[] };
    actors: Array<{ id: number; name: string }>;
    filters: {
        search: string;
        action: string;
        actor_id: string;
        module: string;
        from_date: string;
        to_date: string;
    };
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs';

export default function SystemAuditLogsPage({ logs, actors, filters }: Props) {
    const { locale, formatDateTime } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'سجل التعديلات والمحذوفات' : 'System Audit & Deletions Log', href: '/audit-logs' },
    ]);

    const [state, setState] = useState(filters);
    const [detailRow, setDetailRow] = useState<AuditLogRow | null>(null);

    const applyFilters = (patch?: Partial<typeof state>) => {
        const next = { ...state, ...(patch ?? {}) };
        setState(next);
        router.get('/audit-logs', next, { preserveState: true, preserveScroll: true, replace: true });
    };

    const actionBadge = (action: string) => {
        if (action === 'created') return <Badge className="bg-emerald-600 text-white">{isAr ? 'إنشاء' : 'Created'}</Badge>;
        if (action === 'updated') return <Badge className="bg-amber-600 text-white">{isAr ? 'تعديل' : 'Updated'}</Badge>;
        if (action === 'deleted') return <Badge variant="destructive">{isAr ? 'حذف' : 'Deleted'}</Badge>;
        return <Badge variant="secondary">{isAr ? 'استعادة' : 'Restored'}</Badge>;
    };

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={isAr ? 'سجل التعديلات والمحذوفات' : 'System Audit & Deletions Log'} />

            <PageHeader
                title={isAr ? 'سجل التعديلات والمحذوفات' : 'System Audit & Deletions Log'}
                description={
                    isAr
                        ? 'تتبع مركزي لكل عمليات الإنشاء والتعديل والحذف والاستعادة عبر جميع أقسام النظام بدون تسريب بيانات حساسة.'
                        : 'Centralized trail of every creation, edit, deletion, and restoration across all system modules.'
                }
            />

            <Card className="bg-white">
                <CardContent className="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6">
                    <div className="relative lg:col-span-2">
                        <Search className="pointer-events-none absolute start-3 top-2.5 size-4 text-muted-foreground" />
                        <Input
                            className="ps-9"
                            placeholder={isAr ? 'بحث باسم السجل أو الكود...' : 'Search entity name or code...'}
                            value={state.search}
                            onChange={(e) => setState({ ...state, search: e.target.value })}
                            onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                        />
                    </div>
                    <select className={SELECT_CLASS} value={state.action} onChange={(e) => applyFilters({ action: e.target.value })}>
                        <option value="all">{isAr ? 'كل الإجراءات' : 'All Actions'}</option>
                        <option value="created">{isAr ? 'إنشاء' : 'Created'}</option>
                        <option value="updated">{isAr ? 'تعديل' : 'Updated'}</option>
                        <option value="deleted">{isAr ? 'حذف' : 'Deleted'}</option>
                        <option value="restored">{isAr ? 'استعادة' : 'Restored'}</option>
                    </select>
                    <select className={SELECT_CLASS} value={state.actor_id} onChange={(e) => applyFilters({ actor_id: e.target.value })}>
                        <option value="">{isAr ? 'كل الموظفين' : 'All Staff'}</option>
                        {actors.map((a) => (
                            <option key={a.id} value={String(a.id)}>{a.name}</option>
                        ))}
                    </select>
                    <select className={SELECT_CLASS} value={state.module} onChange={(e) => applyFilters({ module: e.target.value })}>
                        <option value="all">{isAr ? 'كل الأقسام' : 'All Modules'}</option>
                        <option value="Students">{isAr ? 'الطلاب' : 'Students'}</option>
                        <option value="Finance">{isAr ? 'الشؤون المالية' : 'Finance'}</option>
                        <option value="Academic">{isAr ? 'الأكاديمي' : 'Academic'}</option>
                        <option value="Examinations">{isAr ? 'الامتحانات' : 'Examinations'}</option>
                        <option value="StudentAffairs">{isAr ? 'شؤون الطلاب والإقرارات' : 'Student Affairs & Consents'}</option>
                        <option value="User">{isAr ? 'المستخدمون' : 'Users'}</option>
                    </select>
                    <Input type="date" value={state.from_date} onChange={(e) => applyFilters({ from_date: e.target.value })} />
                </CardContent>
            </Card>

            {/* Mobile Card View (< md) */}
            <div className="space-y-3 md:hidden">
                {logs.data.length === 0 ? (
                    <Card className="bg-white">
                        <CardContent className="py-10 text-center text-sm text-muted-foreground">
                            {isAr ? 'لا توجد سجلات مطابقة.' : 'No audit logs found.'}
                        </CardContent>
                    </Card>
                ) : (
                    logs.data.map((row) => (
                        <MobileRecordCard
                            key={row.id}
                            avatar={<UserAvatar src={row.actor?.avatar_url} name={row.actor?.name ?? 'System'} size="sm" />}
                            title={row.entity_label}
                            subtitle={<span className="font-mono">{row.auditable_type} #{row.auditable_id}</span>}
                            status={actionBadge(row.action)}
                            fields={[
                                { label: isAr ? 'الموظف المسؤول' : 'Actor', value: row.actor?.name ?? (isAr ? 'النظام' : 'System') },
                                { label: isAr ? 'التاريخ والوقت' : 'Date & Time', value: <span dir="ltr">{row.created_at ? formatDateTime(row.created_at) : '—'}</span> },
                            ]}
                            actions={
                                <Button size="sm" variant="outline" onClick={() => setDetailRow(row)}>
                                    <Eye className="me-1 size-3.5" />
                                    {isAr ? 'عرض التفاصيل' : 'View Changes'}
                                </Button>
                            }
                        />
                    ))
                )}
                <PaginationBar paginator={logs} />
            </div>

            <Card className="hidden bg-white md:block">
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{isAr ? 'الإجراء' : 'Action'}</TableHead>
                                    <TableHead>{isAr ? 'الموظف المسؤول' : 'Actor'}</TableHead>
                                    <TableHead>{isAr ? 'السجل والوصف' : 'Entity & Description'}</TableHead>
                                    <TableHead>{isAr ? 'التاريخ والوقت' : 'Date & Time'}</TableHead>
                                    <TableHead className="text-end">{isAr ? 'التفاصيل' : 'Details'}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {logs.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={5} className="py-10 text-center text-sm text-muted-foreground">
                                            {isAr ? 'لا توجد سجلات مطابقة.' : 'No audit logs found.'}
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    logs.data.map((row) => (
                                        <TableRow key={row.id}>
                                            <TableCell>{actionBadge(row.action)}</TableCell>
                                            <TableCell>
                                                <div className="flex items-center gap-2">
                                                    <UserAvatar src={row.actor?.avatar_url} name={row.actor?.name ?? 'System'} size="xs" />
                                                    <span className="font-semibold">{row.actor?.name ?? (isAr ? 'النظام' : 'System')}</span>
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <div className="font-medium">{row.entity_label}</div>
                                                <div className="font-mono text-[11px] text-muted-foreground">
                                                    {row.auditable_type} #{row.auditable_id}
                                                </div>
                                            </TableCell>
                                            <TableCell className="text-xs" dir="ltr">
                                                {row.created_at ? formatDateTime(row.created_at) : '—'}
                                            </TableCell>
                                            <TableCell className="text-end">
                                                <Button size="sm" variant="outline" onClick={() => setDetailRow(row)}>
                                                    <Eye className="me-1 size-3.5" />
                                                    {isAr ? 'عرض التفاصيل' : 'View Changes'}
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>
                    <div className="p-4">
                        <PaginationBar paginator={logs} />
                    </div>
                </CardContent>
            </Card>

            <Dialog open={detailRow !== null} onOpenChange={(o) => !o && setDetailRow(null)}>
                <DialogContent className="max-h-[90dvh] max-w-2xl overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <History className="size-5 text-primary" />
                            {isAr ? 'تفاصيل التغيير المسجّل' : 'Recorded Audit Change Details'}
                        </DialogTitle>
                    </DialogHeader>
                    {detailRow && (
                        <div className="space-y-4 text-xs">
                            <div className="flex flex-wrap items-center gap-2">
                                {actionBadge(detailRow.action)}
                                <strong>{detailRow.entity_label}</strong>
                                <span className="text-muted-foreground">({detailRow.auditable_type} #{detailRow.auditable_id})</span>
                            </div>
                            <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
                                {detailRow.old_values && (
                                    <div>
                                        <p className="mb-1 font-semibold text-rose-700">{isAr ? 'القيم السابقة (قبل)' : 'Previous Values (Before)'}</p>
                                        <pre className="max-h-64 overflow-auto rounded-lg bg-slate-900 p-3 text-[11px] text-slate-100" dir="ltr">
                                            {JSON.stringify(detailRow.old_values, null, 2)}
                                        </pre>
                                    </div>
                                )}
                                {detailRow.new_values && (
                                    <div>
                                        <p className="mb-1 font-semibold text-emerald-700">{isAr ? 'القيم الجديدة (بعد)' : 'New Values (After)'}</p>
                                        <pre className="max-h-64 overflow-auto rounded-lg bg-slate-900 p-3 text-[11px] text-slate-100" dir="ltr">
                                            {JSON.stringify(detailRow.new_values, null, 2)}
                                        </pre>
                                    </div>
                                )}
                            </div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>
        </div>
    );
}
