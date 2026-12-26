import { Head, router, useForm } from '@inertiajs/react';
import { AlertCircle, MessageSquare, Plus, Search, Send, Trash2 } from 'lucide-react';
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
import type { TeacherNoteItem, TeacherNotesPageProps } from './types';
import { priorityBadgeClass, statusBadgeClass } from './types';

export default function TeacherNotes({
    filters,
    notes,
    referrals,
    students_options,
    summary,
    options,
}: TeacherNotesPageProps) {
    const { t, formatDate } = useLocale();

    useBreadcrumbs([
        { title: t('teacher_portal.title'), href: '/teacher' },
        { title: t('teacher_portal.tab_notes'), href: '/teacher/notes' },
    ]);

    const [activeTab, setActiveTab] = useState<'notes' | 'referrals'>(filters.tab);
    const [search, setSearch] = useState(filters.search);
    const [category, setCategory] = useState(filters.category ?? '');
    const [status, setStatus] = useState(filters.status ?? '');

    useInstantSearch('/teacher/notes', {
        tab: activeTab,
        search: search || undefined,
        category: activeTab === 'notes' ? (category || undefined) : undefined,
        status: activeTab === 'referrals' ? (status || undefined) : undefined,
    });

    const [noteDialogOpen, setNoteDialogOpen] = useState(false);
    const [referralDialogOpen, setReferralDialogOpen] = useState(false);
    const [deleteTarget, setDeleteTarget] = useState<TeacherNoteItem | null>(null);
    const [deleting, setDeleting] = useState(false);

    const noteForm = useForm({
        student_id: '',
        subject_id: '',
        school_class_id: '',
        category: options.note_categories[0] ?? 'academic',
        visibility: options.note_visibilities[0] ?? 'teacher_only',
        note_date: '',
        content: '',
    });

    const referralForm = useForm({
        student_id: '',
        subject_id: '',
        school_class_id: '',
        target_department: options.referral_targets[0] ?? 'academic_supervisor',
        priority: options.priorities[1] ?? 'normal',
        reason: '',
    });

    const handleCreateNote = (e: FormEvent) => {
        e.preventDefault();
        router.post(
            '/teacher/notes',
            {
                student_id: Number(noteForm.data.student_id),
                subject_id: noteForm.data.subject_id ? Number(noteForm.data.subject_id) : null,
                school_class_id: noteForm.data.school_class_id ? Number(noteForm.data.school_class_id) : null,
                category: noteForm.data.category,
                visibility: noteForm.data.visibility,
                note_date: noteForm.data.note_date || null,
                content: noteForm.data.content,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setNoteDialogOpen(false);
                    noteForm.reset();
                },
            },
        );
    };

    const handleCreateReferral = (e: FormEvent) => {
        e.preventDefault();
        router.post(
            '/teacher/referrals',
            {
                student_id: Number(referralForm.data.student_id),
                subject_id: referralForm.data.subject_id ? Number(referralForm.data.subject_id) : null,
                school_class_id: referralForm.data.school_class_id ? Number(referralForm.data.school_class_id) : null,
                target_department: referralForm.data.target_department,
                priority: referralForm.data.priority,
                reason: referralForm.data.reason,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setReferralDialogOpen(false);
                    referralForm.reset();
                },
            },
        );
    };

    const handleDeleteNote = () => {
        if (!deleteTarget) {
            return;
        }
        setDeleting(true);
        router.delete(`/teacher/notes/${deleteTarget.id}`, {
            preserveScroll: true,
            onFinish: () => {
                setDeleting(false);
                setDeleteTarget(null);
            },
        });
    };

    const handleNotesPageChange = (page: number) => {
        router.get(
            '/teacher/notes',
            { tab: 'notes', search: search || undefined, category: category || undefined, notes_page: page },
            { preserveState: true, preserveScroll: true },
        );
    };

    const handleReferralsPageChange = (page: number) => {
        router.get(
            '/teacher/notes',
            { tab: 'referrals', search: search || undefined, status: status || undefined, referrals_page: page },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <div className="space-y-6">
            <Head title={t('teacher_portal.tab_notes')} />

            <PageHeader
                title={t('teacher_portal.notes_referrals_title')}
                description={t('teacher_portal.notes_referrals_desc')}
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button type="button" variant="outline" onClick={() => setReferralDialogOpen(true)}>
                            <Send className="me-1.5 size-4" />
                            {t('teacher_portal.create_referral')}
                        </Button>
                        <Button type="button" onClick={() => setNoteDialogOpen(true)}>
                            <Plus className="me-1.5 size-4" />
                            {t('teacher_portal.create_note')}
                        </Button>
                    </div>
                }
            />

            <div className="grid gap-3 sm:grid-cols-3">
                <StatCard label={t('teacher_portal.tab_notes')} value={summary.total_notes} icon={MessageSquare} />
                <StatCard label={t('teacher_portal.tab_referrals')} value={summary.total_referrals} icon={Send} />
                <StatCard label={t('teacher_portal.kpi_open_referrals')} value={summary.open_referrals_count} icon={AlertCircle} />
            </div>

            {/* Tabs Switcher */}
            <div className="flex items-center gap-2 border-b pb-2">
                <Button
                    type="button"
                    size="sm"
                    variant={activeTab === 'notes' ? 'default' : 'ghost'}
                    onClick={() => setActiveTab('notes')}
                >
                    {t('teacher_portal.tab_notes')} ({summary.total_notes})
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant={activeTab === 'referrals' ? 'default' : 'ghost'}
                    onClick={() => setActiveTab('referrals')}
                >
                    {t('teacher_portal.tab_referrals')} ({summary.total_referrals})
                </Button>
            </div>

            <Card>
                <CardContent className="space-y-4 pt-6">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute top-1/2 start-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder={
                                    activeTab === 'notes'
                                        ? t('teacher_portal.search_notes_placeholder')
                                        : t('teacher_portal.search_referrals_placeholder')
                                }
                                className="ps-9"
                            />
                        </div>

                        {activeTab === 'notes' ? (
                            <Select value={category || 'all'} onValueChange={(v) => setCategory(v === 'all' ? '' : v)}>
                                <SelectTrigger className="w-full sm:w-56">
                                    <SelectValue placeholder={t('teacher_portal.filter_all_categories')} />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">{t('teacher_portal.filter_all_categories')}</SelectItem>
                                    {options.note_categories.map((cat) => (
                                        <SelectItem key={cat} value={cat}>
                                            {t(`teacher_portal.note_category_${cat}`)}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        ) : (
                            <Select value={status || 'all'} onValueChange={(v) => setStatus(v === 'all' ? '' : v)}>
                                <SelectTrigger className="w-full sm:w-56">
                                    <SelectValue placeholder={t('teacher_portal.filter_all_statuses')} />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">{t('teacher_portal.filter_all_statuses')}</SelectItem>
                                    {options.referral_statuses.map((st) => (
                                        <SelectItem key={st} value={st}>
                                            {t(`teacher_portal.referral_status_${st}`)}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        )}
                    </div>

                    {activeTab === 'notes' ? (
                        notes.data.length === 0 ? (
                            <EmptyState
                                title={t('teacher_portal.notes_empty_title')}
                                description={t('teacher_portal.notes_empty_desc')}
                                icon={MessageSquare}
                            />
                        ) : (
                            <>
                                <div className="overflow-x-auto rounded-md border">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead className="text-start">{t('teacher_portal.col_date')}</TableHead>
                                                <TableHead className="text-start">{t('teacher_portal.col_student_name')}</TableHead>
                                                <TableHead className="text-start">{t('teacher_portal.col_category')}</TableHead>
                                                <TableHead className="text-start">{t('teacher_portal.col_visibility')}</TableHead>
                                                <TableHead className="text-start">{t('teacher_portal.col_content')}</TableHead>
                                                <TableHead className="text-end">{t('teacher_portal.col_actions')}</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {notes.data.map((note) => (
                                                <TableRow key={note.id}>
                                                    <TableCell className="tabular-nums text-xs">{formatDate(note.note_date)}</TableCell>
                                                    <TableCell>
                                                        <p className="font-medium">{note.student_name}</p>
                                                        {(note.class_name || note.subject_name) && (
                                                            <p className="text-xs text-muted-foreground">
                                                                {[note.class_name, note.subject_name].filter(Boolean).join(' · ')}
                                                            </p>
                                                        )}
                                                    </TableCell>
                                                    <TableCell>
                                                        <Badge variant="outline">{t(`teacher_portal.note_category_${note.category}`)}</Badge>
                                                    </TableCell>
                                                    <TableCell>
                                                        <Badge variant="secondary">{t(`teacher_portal.note_visibility_${note.visibility}`)}</Badge>
                                                    </TableCell>
                                                    <TableCell className="max-w-md text-sm">{note.content}</TableCell>
                                                    <TableCell className="text-end">
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            onClick={() => setDeleteTarget(note)}
                                                            aria-label={t('teacher_portal.delete_note')}
                                                        >
                                                            <Trash2 className="size-4 text-destructive" />
                                                        </Button>
                                                    </TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </div>

                                <PaginationBar
                                    currentPage={notes.current_page}
                                    lastPage={notes.last_page}
                                    total={notes.total}
                                    onPageChange={handleNotesPageChange}
                                />
                            </>
                        )
                    ) : referrals.data.length === 0 ? (
                        <EmptyState
                            title={t('teacher_portal.referrals_empty_title')}
                            description={t('teacher_portal.referrals_empty_desc')}
                            icon={Send}
                        />
                    ) : (
                        <>
                            <div className="overflow-x-auto rounded-md border">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead className="text-start">{t('teacher_portal.col_reference')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_student_name')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_target_department')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_priority')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_status')}</TableHead>
                                            <TableHead className="text-start">{t('teacher_portal.col_reason')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {referrals.data.map((ref) => (
                                            <TableRow key={ref.id}>
                                                <TableCell className="font-mono text-xs">{ref.referral_number}</TableCell>
                                                <TableCell className="font-medium">{ref.student_name}</TableCell>
                                                <TableCell>{t(`teacher_portal.referral_target_${ref.target_department}`)}</TableCell>
                                                <TableCell>
                                                    <Badge className={priorityBadgeClass(ref.priority)}>
                                                        {t(`teacher_portal.priority_${ref.priority}`)}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell>
                                                    <Badge className={statusBadgeClass(ref.status)}>
                                                        {t(`teacher_portal.referral_status_${ref.status}`)}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell className="max-w-md text-sm">
                                                    <p>{ref.reason}</p>
                                                    {ref.decision_note && (
                                                        <p className="mt-1 text-xs text-muted-foreground">
                                                            {t('teacher_portal.decision_note_label')}: {ref.decision_note}
                                                        </p>
                                                    )}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <PaginationBar
                                currentPage={referrals.current_page}
                                lastPage={referrals.last_page}
                                total={referrals.total}
                                onPageChange={handleReferralsPageChange}
                            />
                        </>
                    )}
                </CardContent>
            </Card>

            {/* Create Note Dialog */}
            <FormDialog
                open={noteDialogOpen}
                onOpenChange={setNoteDialogOpen}
                title={t('teacher_portal.create_note_title')}
                description={t('teacher_portal.create_note_desc')}
                processing={noteForm.processing}
                isDirty={noteForm.isDirty}
                onSubmit={handleCreateNote}
                onReset={() => noteForm.reset()}
            >
                <div className="space-y-4">
                    <div className="space-y-1.5">
                        <Label>{t('teacher_portal.field_student')}</Label>
                        <Select value={noteForm.data.student_id} onValueChange={(v) => noteForm.setData('student_id', v)}>
                            <SelectTrigger>
                                <SelectValue placeholder={t('teacher_portal.select_student_placeholder')} />
                            </SelectTrigger>
                            <SelectContent>
                                {students_options.map((st) => (
                                    <SelectItem key={st.id} value={String(st.id)}>
                                        {st.full_name} {st.student_number ? `(${st.student_number})` : ''}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    <div className="grid gap-3 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label>{t('teacher_portal.field_category')}</Label>
                            <Select value={noteForm.data.category} onValueChange={(v) => noteForm.setData('category', v)}>
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {options.note_categories.map((cat) => (
                                        <SelectItem key={cat} value={cat}>
                                            {t(`teacher_portal.note_category_${cat}`)}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="space-y-1.5">
                            <Label>{t('teacher_portal.field_visibility')}</Label>
                            <Select value={noteForm.data.visibility} onValueChange={(v) => noteForm.setData('visibility', v)}>
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {options.note_visibilities.map((vis) => (
                                        <SelectItem key={vis} value={vis}>
                                            {t(`teacher_portal.note_visibility_${vis}`)}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <div className="grid gap-3 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label>{t('teacher_portal.field_subject')}</Label>
                            <Select
                                value={noteForm.data.subject_id || 'none'}
                                onValueChange={(v) => noteForm.setData('subject_id', v === 'none' ? '' : v)}
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder={t('teacher_portal.optional_none')} />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">{t('teacher_portal.optional_none')}</SelectItem>
                                    {options.subjects.map((sub) => (
                                        <SelectItem key={sub.id} value={String(sub.id)}>
                                            {sub.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="note-date">{t('teacher_portal.field_note_date')}</Label>
                            <Input
                                id="note-date"
                                type="date"
                                value={noteForm.data.note_date}
                                onChange={(e) => noteForm.setData('note_date', e.target.value)}
                            />
                        </div>
                    </div>

                    <div className="space-y-1.5">
                        <Label htmlFor="note-content">{t('teacher_portal.field_content')}</Label>
                        <Textarea
                            id="note-content"
                            required
                            rows={4}
                            value={noteForm.data.content}
                            onChange={(e) => noteForm.setData('content', e.target.value)}
                            placeholder={t('teacher_portal.note_content_placeholder')}
                        />
                    </div>
                </div>
            </FormDialog>

            {/* Create Referral Dialog */}
            <FormDialog
                open={referralDialogOpen}
                onOpenChange={setReferralDialogOpen}
                title={t('teacher_portal.create_referral_title')}
                description={t('teacher_portal.create_referral_desc')}
                processing={referralForm.processing}
                isDirty={referralForm.isDirty}
                onSubmit={handleCreateReferral}
                onReset={() => referralForm.reset()}
            >
                <div className="space-y-4">
                    <div className="space-y-1.5">
                        <Label>{t('teacher_portal.field_student')}</Label>
                        <Select value={referralForm.data.student_id} onValueChange={(v) => referralForm.setData('student_id', v)}>
                            <SelectTrigger>
                                <SelectValue placeholder={t('teacher_portal.select_student_placeholder')} />
                            </SelectTrigger>
                            <SelectContent>
                                {students_options.map((st) => (
                                    <SelectItem key={st.id} value={String(st.id)}>
                                        {st.full_name} {st.student_number ? `(${st.student_number})` : ''}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    <div className="grid gap-3 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label>{t('teacher_portal.field_target_department')}</Label>
                            <Select
                                value={referralForm.data.target_department}
                                onValueChange={(v) => referralForm.setData('target_department', v)}
                            >
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {options.referral_targets.map((target) => (
                                        <SelectItem key={target} value={target}>
                                            {t(`teacher_portal.referral_target_${target}`)}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="space-y-1.5">
                            <Label>{t('teacher_portal.field_priority')}</Label>
                            <Select value={referralForm.data.priority} onValueChange={(v) => referralForm.setData('priority', v)}>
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

                    <div className="space-y-1.5">
                        <Label htmlFor="ref-reason">{t('teacher_portal.field_reason')}</Label>
                        <Textarea
                            id="ref-reason"
                            required
                            rows={4}
                            value={referralForm.data.reason}
                            onChange={(e) => referralForm.setData('reason', e.target.value)}
                            placeholder={t('teacher_portal.referral_reason_placeholder')}
                        />
                    </div>
                </div>
            </FormDialog>

            <ConfirmDialog
                open={Boolean(deleteTarget)}
                onOpenChange={(open) => !open && setDeleteTarget(null)}
                title={t('teacher_portal.delete_note_title')}
                description={t('teacher_portal.delete_note_desc')}
                destructive
                loading={deleting}
                onConfirm={handleDeleteNote}
            />
        </div>
    );
}
