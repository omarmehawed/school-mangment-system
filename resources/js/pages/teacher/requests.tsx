import { Head, router, useForm } from '@inertiajs/react';
import {
    CheckCircle2,
    Clock,
    Download,
    FileText,
    Plus,
    RefreshCw,
    Search,
    XCircle,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { EmptyState } from '@/components/feedback/empty-state';
import { FormDialog } from '@/components/forms/form-dialog';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useInstantSearch } from '@/hooks/use-instant-search';
import { useLocale } from '@/lib/i18n';
import { PaginationBar } from '@/components/shared/pagination-bar';
import type { TeacherRequestItem, TeacherRequestsPageProps } from './types';
import { formatFileSize, priorityBadgeClass, statusBadgeClass } from './types';

export default function TeacherRequests({
    filters,
    requests,
    substitution_requests,
    summary,
    options,
}: TeacherRequestsPageProps) {
    const { t, formatDate } = useLocale();

    useBreadcrumbs([
        { title: t('teacher_portal.title'), href: '/teacher' },
        { title: t('teacher_portal.tab_requests'), href: '/teacher/requests' },
    ]);

    const [activeTab, setActiveTab] = useState<'requests' | 'substitutions'>('requests');
    const [search, setSearch] = useState(filters.search);
    const [category, setCategory] = useState(filters.category ?? '');
    const [status, setStatus] = useState(filters.status ?? '');

    useInstantSearch('/teacher/requests', {
        search: search || undefined,
        category: category || undefined,
        status: status || undefined,
    });

    const [createOpen, setCreateOpen] = useState(false);
    const [cancelTarget, setCancelTarget] = useState<{ id: number; title: string } | null>(null);
    const [cancelling, setCancelling] = useState(false);

    const form = useForm<{
        branch_id: string;
        category: string;
        title: string;
        description: string;
        priority: string;
        requested_date: string;
        attachments: File[];
    }>({
        branch_id: options.branches[0] ? String(options.branches[0].id) : '',
        category: options.request_categories[0] ?? 'leave',
        title: '',
        description: '',
        priority: options.priorities[1] ?? 'normal',
        requested_date: '',
        attachments: [],
    });

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/teacher/requests', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setCreateOpen(false);
                form.reset();
            },
        });
    };

    const handleCancel = () => {
        if (!cancelTarget) {
            return;
        }
        setCancelling(true);
        router.post(
            `/teacher/requests/${cancelTarget.id}/cancel`,
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    setCancelling(false);
                    setCancelTarget(null);
                },
            },
        );
    };

    const handlePageChange = (page: number) => {
        router.get(
            '/teacher/requests',
            {
                search: search || undefined,
                category: category || undefined,
                status: status || undefined,
                requests_page: page,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <div className="space-y-6">
            <Head title={t('teacher_portal.tab_requests')} />

            <PageHeader
                title={t('teacher_portal.tab_requests')}
                description={t('teacher_portal.requests_page_desc')}
                actions={
                    <Button type="button" onClick={() => setCreateOpen(true)}>
                        <Plus className="me-1.5 size-4" />
                        {t('teacher_portal.create_request')}
                    </Button>
                }
            />

            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label={t('teacher_portal.kpi_total_requests')} value={summary.total_requests} icon={FileText} />
                <StatCard label={t('teacher_portal.kpi_open_requests')} value={summary.open_requests_count} icon={Clock} />
                <StatCard label={t('teacher_portal.kpi_approved_requests')} value={summary.approved_requests_count} icon={CheckCircle2} />
                <StatCard label={t('teacher_portal.kpi_substitution_requests')} value={summary.substitution_requests_count} icon={RefreshCw} />
            </div>

            {/* Tabs Switcher */}
            <div className="flex items-center gap-2 border-b pb-2">
                <Button
                    type="button"
                    size="sm"
                    variant={activeTab === 'requests' ? 'default' : 'ghost'}
                    onClick={() => setActiveTab('requests')}
                >
                    {t('teacher_portal.tab_requests')} ({summary.total_requests})
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant={activeTab === 'substitutions' ? 'default' : 'ghost'}
                    onClick={() => setActiveTab('substitutions')}
                >
                    {t('teacher_portal.tab_substitutions')} ({summary.substitution_requests_count})
                </Button>
            </div>

            <Card>
                <CardContent className="space-y-4 pt-6">
                    {activeTab === 'requests' ? (
                        <>
                            <div className="grid gap-3 sm:grid-cols-3">
                                <div className="relative">
                                    <Search className="pointer-events-none absolute top-1/2 start-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                    <Input
                                        value={search}
                                        onChange={(e) => setSearch(e.target.value)}
                                        placeholder={t('teacher_portal.search_requests_placeholder')}
                                        className="ps-9"
                                    />
                                </div>

                                <Select value={category || 'all'} onValueChange={(v) => setCategory(v === 'all' ? '' : v)}>
                                    <SelectTrigger>
                                        <SelectValue placeholder={t('teacher_portal.filter_all_categories')} />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">{t('teacher_portal.filter_all_categories')}</SelectItem>
                                        {options.request_categories.map((cat) => (
                                            <SelectItem key={cat} value={cat}>
                                                {t(`teacher_portal.request_category_${cat}`)}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>

                                <Select value={status || 'all'} onValueChange={(v) => setStatus(v === 'all' ? '' : v)}>
                                    <SelectTrigger>
                                        <SelectValue placeholder={t('teacher_portal.filter_all_statuses')} />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">{t('teacher_portal.filter_all_statuses')}</SelectItem>
                                        {options.request_statuses.map((st) => (
                                            <SelectItem key={st} value={st}>
                                                {t(`teacher_portal.request_status_${st}`)}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            {requests.data.length === 0 ? (
                                <EmptyState
                                    title={t('teacher_portal.requests_empty_title')}
                                    description={t('teacher_portal.requests_empty_desc')}
                                    icon={FileText}
                                />
                            ) : (
                                <>
                                    <div className="overflow-x-auto rounded-md border">
                                        <Table>
                                            <TableHeader>
                                                <TableRow>
                                                    <TableHead className="text-start">{t('teacher_portal.col_reference')}</TableHead>
                                                    <TableHead className="text-start">{t('teacher_portal.col_title')}</TableHead>
                                                    <TableHead className="text-start">{t('teacher_portal.col_category')}</TableHead>
                                                    <TableHead className="text-start">{t('teacher_portal.col_date')}</TableHead>
                                                    <TableHead className="text-start">{t('teacher_portal.col_priority')}</TableHead>
                                                    <TableHead className="text-start">{t('teacher_portal.col_status')}</TableHead>
                                                    <TableHead className="text-start">{t('teacher_portal.col_attachments')}</TableHead>
                                                    <TableHead className="text-end">{t('teacher_portal.col_actions')}</TableHead>
                                                </TableRow>
                                            </TableHeader>
                                            <TableBody>
                                                {requests.data.map((req: TeacherRequestItem) => (
                                                    <TableRow key={req.id}>
                                                        <TableCell className="font-mono text-xs">{req.request_number}</TableCell>
                                                        <TableCell>
                                                            <p className="font-medium">{req.title}</p>
                                                            {req.decision_note && (
                                                                <p className="text-xs text-muted-foreground">
                                                                    {t('teacher_portal.decision_note_label')}: {req.decision_note}
                                                                </p>
                                                            )}
                                                        </TableCell>
                                                        <TableCell>{t(`teacher_portal.request_category_${req.category}`)}</TableCell>
                                                        <TableCell className="tabular-nums text-xs">{formatDate(req.requested_date)}</TableCell>
                                                        <TableCell>
                                                            <Badge className={priorityBadgeClass(req.priority)}>
                                                                {t(`teacher_portal.priority_${req.priority}`)}
                                                            </Badge>
                                                        </TableCell>
                                                        <TableCell>
                                                            <Badge className={statusBadgeClass(req.status)}>
                                                                {t(`teacher_portal.request_status_${req.status}`)}
                                                            </Badge>
                                                        </TableCell>
                                                        <TableCell>
                                                            {req.attachments.length === 0 ? (
                                                                <span className="text-xs text-muted-foreground">—</span>
                                                            ) : (
                                                                <div className="flex flex-wrap gap-1">
                                                                    {req.attachments.map((att) => (
                                                                        <a
                                                                            key={att.id}
                                                                            href={`/teacher/requests/attachments/${att.id}/download`}
                                                                            className="inline-flex items-center gap-1 rounded border px-2 py-0.5 text-xs hover:bg-muted"
                                                                            title={`${att.original_name} (${formatFileSize(att.file_size)})`}
                                                                        >
                                                                            <Download className="size-3" />
                                                                            <span className="max-w-28 truncate">{att.original_name}</span>
                                                                        </a>
                                                                    ))}
                                                                </div>
                                                            )}
                                                        </TableCell>
                                                        <TableCell className="text-end">
                                                            {req.can_cancel && (
                                                                <Button
                                                                    type="button"
                                                                    variant="ghost"
                                                                    size="sm"
                                                                    onClick={() => setCancelTarget({ id: req.id, title: req.title })}
                                                                >
                                                                    <XCircle className="me-1 size-4 text-destructive" />
                                                                    {t('teacher_portal.cancel_request')}
                                                                </Button>
                                                            )}
                                                        </TableCell>
                                                    </TableRow>
                                                ))}
                                            </TableBody>
                                        </Table>
                                    </div>

                                    <PaginationBar
                                        currentPage={requests.current_page}
                                        lastPage={requests.last_page}
                                        total={requests.total}
                                        onPageChange={handlePageChange}
                                    />
                                </>
                            )}
                        </>
                    ) : substitution_requests.length === 0 ? (
                        <EmptyState
                            title={t('teacher_portal.substitutions_empty_title')}
                            description={t('teacher_portal.substitutions_empty_desc')}
                            icon={RefreshCw}
                        />
                    ) : (
                        <div className="overflow-x-auto rounded-md border">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="text-start">{t('teacher_portal.col_reference')}</TableHead>
                                        <TableHead className="text-start">{t('teacher_portal.col_title')}</TableHead>
                                        <TableHead className="text-start">{t('teacher_portal.col_date')}</TableHead>
                                        <TableHead className="text-start">{t('teacher_portal.col_priority')}</TableHead>
                                        <TableHead className="text-start">{t('teacher_portal.col_status')}</TableHead>
                                        <TableHead className="text-end">{t('teacher_portal.col_actions')}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {substitution_requests.map((sub) => (
                                        <TableRow key={sub.id}>
                                            <TableCell className="font-mono text-xs">{sub.request_number}</TableCell>
                                            <TableCell>
                                                <p className="font-medium">{sub.title}</p>
                                                <p className="line-clamp-1 text-xs text-muted-foreground">{sub.description}</p>
                                            </TableCell>
                                            <TableCell className="tabular-nums text-xs">{formatDate(sub.requested_date)}</TableCell>
                                            <TableCell>
                                                <Badge className={priorityBadgeClass(sub.priority)}>
                                                    {t(`teacher_portal.priority_${sub.priority}`)}
                                                </Badge>
                                            </TableCell>
                                            <TableCell>
                                                <Badge className={statusBadgeClass(sub.status)}>
                                                    {t(`teacher_portal.request_status_${sub.status}`)}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-end">
                                                {sub.can_cancel && (
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() => setCancelTarget({ id: sub.id, title: sub.title })}
                                                    >
                                                        <XCircle className="me-1 size-4 text-destructive" />
                                                        {t('teacher_portal.cancel_request')}
                                                    </Button>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    )}
                </CardContent>
            </Card>

            {/* Create Request Dialog */}
            <FormDialog
                open={createOpen}
                onOpenChange={setCreateOpen}
                title={t('teacher_portal.create_request_title')}
                description={t('teacher_portal.create_request_desc')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={handleSubmit}
                onReset={() => form.reset()}
            >
                <div className="space-y-4">
                    <div className="grid gap-3 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label>{t('teacher_portal.field_category')}</Label>
                            <Select value={form.data.category} onValueChange={(v) => form.setData('category', v)}>
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {options.request_categories.map((cat) => (
                                        <SelectItem key={cat} value={cat}>
                                            {t(`teacher_portal.request_category_${cat}`)}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="space-y-1.5">
                            <Label>{t('teacher_portal.field_priority')}</Label>
                            <Select value={form.data.priority} onValueChange={(v) => form.setData('priority', v)}>
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {options.priorities.map((p) => (
                                        <SelectItem key={p} value={p}>
                                            {t(`teacher_portal.priority_${p}`)}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <div className="grid gap-3 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label>{t('teacher_portal.field_branch')}</Label>
                            <Select
                                value={form.data.branch_id || 'none'}
                                onValueChange={(v) => form.setData('branch_id', v === 'none' ? '' : v)}
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder={t('teacher_portal.select_branch_placeholder')} />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">{t('teacher_portal.optional_none')}</SelectItem>
                                    {options.branches.map((br) => (
                                        <SelectItem key={br.id} value={String(br.id)}>
                                            {br.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="req-date">{t('teacher_portal.field_requested_date')}</Label>
                            <Input
                                id="req-date"
                                type="date"
                                value={form.data.requested_date}
                                onChange={(e) => form.setData('requested_date', e.target.value)}
                            />
                        </div>
                    </div>

                    <div className="space-y-1.5">
                        <Label htmlFor="req-title">{t('teacher_portal.field_title')}</Label>
                        <Input
                            id="req-title"
                            required
                            value={form.data.title}
                            onChange={(e) => form.setData('title', e.target.value)}
                            placeholder={t('teacher_portal.request_title_placeholder')}
                        />
                    </div>

                    <div className="space-y-1.5">
                        <Label htmlFor="req-desc">{t('teacher_portal.field_description')}</Label>
                        <Textarea
                            id="req-desc"
                            required
                            rows={4}
                            value={form.data.description}
                            onChange={(e) => form.setData('description', e.target.value)}
                            placeholder={t('teacher_portal.request_description_placeholder')}
                        />
                    </div>

                    <div className="space-y-1.5">
                        <Label htmlFor="req-files">{t('teacher_portal.field_attachments')}</Label>
                        <Input
                            id="req-files"
                            type="file"
                            multiple
                            onChange={(e) => form.setData('attachments', Array.from(e.target.files ?? []))}
                        />
                        <p className="text-xs text-muted-foreground">{t('teacher_portal.attachments_hint')}</p>
                    </div>
                </div>
            </FormDialog>

            <ConfirmDialog
                open={Boolean(cancelTarget)}
                onOpenChange={(open) => !open && setCancelTarget(null)}
                title={t('teacher_portal.cancel_request_title')}
                description={t('teacher_portal.cancel_request_desc')}
                destructive
                loading={cancelling}
                onConfirm={handleCancel}
            />
        </div>
    );
}
