import { router, useForm } from '@inertiajs/react';
import { Download, FileText, Paperclip, Plus, Search, XCircle } from 'lucide-react';
import type { ChangeEvent, FormEvent } from 'react';
import { useEffect, useState } from 'react';
import { ConfirmDialog } from '@/components/feedback/confirm-dialog';
import { EmptyState } from '@/components/feedback/empty-state';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { useLocale } from '@/lib/i18n';
import type { OptionItem, Paginated, TeacherRequestItem } from '../types';
import { formatFileSize, priorityBadgeClass, statusBadgeClass } from '../types';
import { PaginationBar } from '@/components/shared/pagination-bar';

type RequestsTabProps = {
    requests: Paginated<TeacherRequestItem>;
    branches: OptionItem[];
    categories: string[];
    statuses: string[];
    priorities: string[];
    search: string;
    selectedCategory: string | null;
    selectedStatus: string | null;
    onSearchChange: (value: string) => void;
    onCategoryFilterChange: (category: string | null) => void;
    onStatusFilterChange: (status: string | null) => void;
    onPageChange: (page: number) => void;
};

export function RequestsTab({
    requests,
    branches,
    categories,
    statuses,
    priorities,
    search,
    selectedCategory,
    selectedStatus,
    onSearchChange,
    onCategoryFilterChange,
    onStatusFilterChange,
    onPageChange,
}: RequestsTabProps) {
    const { t } = useLocale();
    const [searchInput, setSearchInput] = useState(search);
    const [createOpen, setCreateOpen] = useState(false);
    const [cancelTarget, setCancelTarget] = useState<TeacherRequestItem | null>(null);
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
        branch_id: branches[0] ? String(branches[0].id) : '',
        category: categories[0] ?? 'leave_request',
        title: '',
        description: '',
        priority: priorities[1] ?? priorities[0] ?? 'medium',
        requested_date: new Date().toISOString().slice(0, 10),
        attachments: [],
    });

    useEffect(() => {
        setSearchInput(search);
    }, [search]);

    useEffect(() => {
        if (searchInput === search) {
            return;
        }
        const timer = window.setTimeout(() => {
            onSearchChange(searchInput);
        }, 300);
        return () => window.clearTimeout(timer);
    }, [searchInput, search, onSearchChange]);

    const handleFileChange = (e: ChangeEvent<HTMLInputElement>) => {
        const files = e.target.files ? Array.from(e.target.files).slice(0, 5) : [];
        form.setData('attachments', files);
    };

    const handleCreateSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/teacher/requests', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setCreateOpen(false);
            },
        });
    };

    const handleConfirmCancel = () => {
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

    return (
        <div className="space-y-4">
            <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div className="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                    <div className="relative flex-1">
                        <Search className="pointer-events-none absolute top-1/2 start-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={searchInput}
                            onChange={(e) => setSearchInput(e.target.value)}
                            placeholder={t('teacher_portal.search_requests_placeholder')}
                            className="ps-9"
                        />
                    </div>
                    <Select
                        value={selectedCategory ?? 'all'}
                        onValueChange={(value) => onCategoryFilterChange(value === 'all' ? null : value)}
                    >
                        <SelectTrigger className="w-full sm:w-52">
                            <SelectValue placeholder={t('teacher_portal.filter_all_categories')} />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{t('teacher_portal.filter_all_categories')}</SelectItem>
                            {categories.map((cat) => (
                                <SelectItem key={cat} value={cat}>
                                    {t(`teacher_portal.request_category_${cat}`)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <Select
                        value={selectedStatus ?? 'all'}
                        onValueChange={(value) => onStatusFilterChange(value === 'all' ? null : value)}
                    >
                        <SelectTrigger className="w-full sm:w-44">
                            <SelectValue placeholder={t('teacher_portal.filter_all_statuses')} />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{t('teacher_portal.filter_all_statuses')}</SelectItem>
                            {statuses.map((st) => (
                                <SelectItem key={st} value={st}>
                                    {t(`teacher_portal.request_status_${st}`)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
                <Button type="button" onClick={() => setCreateOpen(true)}>
                    <Plus className="size-4" />
                    {t('teacher_portal.create_request')}
                </Button>
            </div>

            {requests.data.length === 0 ? (
                <EmptyState
                    title={t('teacher_portal.requests_empty_title')}
                    description={t('teacher_portal.requests_empty_desc')}
                    icon={FileText}
                    action={
                        <Button type="button" onClick={() => setCreateOpen(true)}>
                            <Plus className="size-4" />
                            {t('teacher_portal.create_request')}
                        </Button>
                    }
                />
            ) : (
                <Card>
                    <CardContent className="pt-4">
                        <div className="overflow-x-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{t('teacher_portal.col_reference')}</TableHead>
                                        <TableHead>{t('teacher_portal.col_title')}</TableHead>
                                        <TableHead>{t('teacher_portal.col_category')}</TableHead>
                                        <TableHead>{t('teacher_portal.col_priority')}</TableHead>
                                        <TableHead>{t('teacher_portal.col_status')}</TableHead>
                                        <TableHead>{t('teacher_portal.col_attachments')}</TableHead>
                                        <TableHead className="text-end">{t('teacher_portal.col_actions')}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {requests.data.map((req) => (
                                        <TableRow key={req.id}>
                                            <TableCell className="whitespace-nowrap font-mono text-xs">
                                                <div>{req.request_number}</div>
                                                <div className="text-muted-foreground">{req.requested_date}</div>
                                            </TableCell>
                                            <TableCell className="max-w-sm">
                                                <div className="font-medium">{req.title}</div>
                                                <p className="line-clamp-2 text-xs text-muted-foreground">
                                                    {req.description}
                                                </p>
                                                {req.decision_note && (
                                                    <p className="mt-1 text-xs text-muted-foreground">
                                                        {t('teacher_portal.decision_note_label')}: {req.decision_note}
                                                    </p>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant="secondary">
                                                    {t(`teacher_portal.request_category_${req.category}`)}
                                                </Badge>
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant="outline" className={priorityBadgeClass(req.priority)}>
                                                    {t(`teacher_portal.priority_${req.priority}`)}
                                                </Badge>
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant="outline" className={statusBadgeClass(req.status)}>
                                                    {t(`teacher_portal.request_status_${req.status}`)}
                                                </Badge>
                                            </TableCell>
                                            <TableCell>
                                                {req.attachments.length === 0 ? (
                                                    <span className="text-xs text-muted-foreground">—</span>
                                                ) : (
                                                    <div className="flex flex-col gap-1">
                                                        {req.attachments.map((att) => (
                                                            <a
                                                                key={att.id}
                                                                href={`/teacher/requests/attachments/${att.id}/download`}
                                                                className="inline-flex items-center gap-1.5 text-xs text-primary hover:underline"
                                                            >
                                                                <Download className="size-3.5 shrink-0" />
                                                                <span className="max-w-36 truncate">
                                                                    {att.original_name}
                                                                </span>
                                                                <span className="text-muted-foreground">
                                                                    ({formatFileSize(att.file_size)})
                                                                </span>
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
                                                        className="text-destructive hover:text-destructive"
                                                        onClick={() => setCancelTarget(req)}
                                                    >
                                                        <XCircle className="size-4" />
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
                            onPageChange={onPageChange}
                        />
                    </CardContent>
                </Card>
            )}

            <FormDialog
                open={createOpen}
                onOpenChange={setCreateOpen}
                title={t('teacher_portal.create_request_title')}
                description={t('teacher_portal.create_request_desc')}
                size="lg"
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={handleCreateSubmit}
                onReset={() => form.reset()}
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <FormField label={t('teacher_portal.field_category')} required error={form.errors.category}>
                        <Select
                            value={form.data.category}
                            onValueChange={(value) => form.setData('category', value)}
                        >
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {categories.map((cat) => (
                                    <SelectItem key={cat} value={cat}>
                                        {t(`teacher_portal.request_category_${cat}`)}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>

                    <FormField label={t('teacher_portal.field_priority')} required error={form.errors.priority}>
                        <Select
                            value={form.data.priority}
                            onValueChange={(value) => form.setData('priority', value)}
                        >
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {priorities.map((priority) => (
                                    <SelectItem key={priority} value={priority}>
                                        {t(`teacher_portal.priority_${priority}`)}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>
                </div>

                <div className="grid gap-4 sm:grid-cols-2">
                    {branches.length > 0 && (
                        <FormField label={t('teacher_portal.field_branch')} error={form.errors.branch_id}>
                            <Select
                                value={form.data.branch_id}
                                onValueChange={(value) => form.setData('branch_id', value)}
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder={t('teacher_portal.select_branch_placeholder')} />
                                </SelectTrigger>
                                <SelectContent>
                                    {branches.map((branch) => (
                                        <SelectItem key={branch.id} value={String(branch.id)}>
                                            {branch.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </FormField>
                    )}

                    <FormField label={t('teacher_portal.field_requested_date')} error={form.errors.requested_date}>
                        <Input
                            type="date"
                            value={form.data.requested_date}
                            onChange={(e) => form.setData('requested_date', e.target.value)}
                        />
                    </FormField>
                </div>

                <FormField label={t('teacher_portal.field_title')} required error={form.errors.title}>
                    <Input
                        value={form.data.title}
                        onChange={(e) => form.setData('title', e.target.value)}
                        placeholder={t('teacher_portal.request_title_placeholder')}
                    />
                </FormField>

                <FormField label={t('teacher_portal.field_description')} required error={form.errors.description}>
                    <Textarea
                        rows={4}
                        value={form.data.description}
                        onChange={(e) => form.setData('description', e.target.value)}
                        placeholder={t('teacher_portal.request_description_placeholder')}
                    />
                </FormField>

                <FormField
                    label={t('teacher_portal.field_attachments')}
                    hint={t('teacher_portal.attachments_hint')}
                    error={form.errors.attachments}
                >
                    <Input
                        type="file"
                        multiple
                        accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.txt"
                        onChange={handleFileChange}
                    />
                    {form.data.attachments.length > 0 && (
                        <div className="mt-1.5 flex flex-wrap gap-1.5">
                            {form.data.attachments.map((file, index) => (
                                <Badge key={`${file.name}-${index}`} variant="secondary" className="gap-1">
                                    <Paperclip className="size-3" />
                                    {file.name} ({formatFileSize(file.size)})
                                </Badge>
                            ))}
                        </div>
                    )}
                </FormField>
            </FormDialog>

            <ConfirmDialog
                open={Boolean(cancelTarget)}
                onOpenChange={(open) => {
                    if (!open) {
                        setCancelTarget(null);
                    }
                }}
                title={t('teacher_portal.cancel_request_title')}
                description={t('teacher_portal.cancel_request_desc')}
                confirmLabel={t('teacher_portal.cancel_request')}
                destructive
                loading={cancelling}
                onConfirm={handleConfirmCancel}
            />
        </div>
    );
}
