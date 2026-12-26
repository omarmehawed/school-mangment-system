import { router, useForm } from '@inertiajs/react';
import { Plus, Search, StickyNote, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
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
import type { OptionItem, Paginated, StudentRosterItem, TeacherNoteItem } from '../types';
import { PaginationBar } from '@/components/shared/pagination-bar';

type NotesTabProps = {
    notes: Paginated<TeacherNoteItem>;
    students: StudentRosterItem[];
    classes: OptionItem[];
    subjects: OptionItem[];
    categories: string[];
    visibilities: string[];
    search: string;
    selectedCategory: string | null;
    onSearchChange: (value: string) => void;
    onCategoryFilterChange: (category: string | null) => void;
    onPageChange: (page: number) => void;
};

export function NotesTab({
    notes,
    students,
    classes,
    subjects,
    categories,
    visibilities,
    search,
    selectedCategory,
    onSearchChange,
    onCategoryFilterChange,
    onPageChange,
}: NotesTabProps) {
    const { t } = useLocale();
    const [searchInput, setSearchInput] = useState(search);
    const [createOpen, setCreateOpen] = useState(false);
    const [deleteTarget, setDeleteTarget] = useState<TeacherNoteItem | null>(null);
    const [deleting, setDeleting] = useState(false);

    const form = useForm({
        student_id: '',
        subject_id: '',
        school_class_id: '',
        category: categories[0] ?? 'academic',
        visibility: visibilities[0] ?? 'private',
        note_date: new Date().toISOString().slice(0, 10),
        content: '',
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

    const handleCreateSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            student_id: data.student_id ? Number(data.student_id) : '',
            subject_id: data.subject_id ? Number(data.subject_id) : null,
            school_class_id: data.school_class_id ? Number(data.school_class_id) : null,
        }));
        form.post('/teacher/notes', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setCreateOpen(false);
            },
        });
    };

    const handleConfirmDelete = () => {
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

    return (
        <div className="space-y-4">
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div className="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                    <div className="relative flex-1">
                        <Search className="pointer-events-none absolute top-1/2 start-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={searchInput}
                            onChange={(e) => setSearchInput(e.target.value)}
                            placeholder={t('teacher_portal.search_notes_placeholder')}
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
                                    {t(`teacher_portal.note_category_${cat}`)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
                <Button type="button" onClick={() => setCreateOpen(true)}>
                    <Plus className="size-4" />
                    {t('teacher_portal.create_note')}
                </Button>
            </div>

            {notes.data.length === 0 ? (
                <EmptyState
                    title={t('teacher_portal.notes_empty_title')}
                    description={t('teacher_portal.notes_empty_desc')}
                    icon={StickyNote}
                    action={
                        <Button type="button" onClick={() => setCreateOpen(true)}>
                            <Plus className="size-4" />
                            {t('teacher_portal.create_note')}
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
                                        <TableHead>{t('teacher_portal.col_date')}</TableHead>
                                        <TableHead>{t('teacher_portal.col_student_name')}</TableHead>
                                        <TableHead>{t('teacher_portal.col_category')}</TableHead>
                                        <TableHead>{t('teacher_portal.col_visibility')}</TableHead>
                                        <TableHead>{t('teacher_portal.col_content')}</TableHead>
                                        <TableHead className="text-end">{t('teacher_portal.col_actions')}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {notes.data.map((note) => (
                                        <TableRow key={note.id}>
                                            <TableCell className="whitespace-nowrap text-xs text-muted-foreground">
                                                {note.note_date}
                                            </TableCell>
                                            <TableCell className="font-medium">
                                                <div>{note.student_name}</div>
                                                {(note.class_name || note.subject_name) && (
                                                    <div className="text-xs text-muted-foreground">
                                                        {[note.class_name, note.subject_name].filter(Boolean).join(' · ')}
                                                    </div>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant="secondary">
                                                    {t(`teacher_portal.note_category_${note.category}`)}
                                                </Badge>
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant="outline">
                                                    {t(`teacher_portal.note_visibility_${note.visibility}`)}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="max-w-md whitespace-pre-wrap text-sm">
                                                {note.content}
                                            </TableCell>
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
                            onPageChange={onPageChange}
                        />
                    </CardContent>
                </Card>
            )}

            <FormDialog
                open={createOpen}
                onOpenChange={setCreateOpen}
                title={t('teacher_portal.create_note_title')}
                description={t('teacher_portal.create_note_desc')}
                processing={form.processing}
                isDirty={form.isDirty}
                onSubmit={handleCreateSubmit}
                onReset={() => form.reset()}
            >
                <FormField label={t('teacher_portal.field_student')} required error={form.errors.student_id}>
                    <Select
                        value={form.data.student_id}
                        onValueChange={(value) => form.setData('student_id', value)}
                    >
                        <SelectTrigger>
                            <SelectValue placeholder={t('teacher_portal.select_student_placeholder')} />
                        </SelectTrigger>
                        <SelectContent>
                            {students.map((student) => (
                                <SelectItem key={student.id} value={String(student.id)}>
                                    {student.full_name} ({student.class_name})
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </FormField>

                <div className="grid gap-4 sm:grid-cols-2">
                    <FormField label={t('teacher_portal.field_class')} error={form.errors.school_class_id}>
                        <Select
                            value={form.data.school_class_id || 'none'}
                            onValueChange={(value) => form.setData('school_class_id', value === 'none' ? '' : value)}
                        >
                            <SelectTrigger>
                                <SelectValue placeholder={t('teacher_portal.optional_placeholder')} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="none">{t('teacher_portal.optional_none')}</SelectItem>
                                {classes.map((cls) => (
                                    <SelectItem key={cls.id} value={String(cls.id)}>
                                        {cls.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>

                    <FormField label={t('teacher_portal.field_subject')} error={form.errors.subject_id}>
                        <Select
                            value={form.data.subject_id || 'none'}
                            onValueChange={(value) => form.setData('subject_id', value === 'none' ? '' : value)}
                        >
                            <SelectTrigger>
                                <SelectValue placeholder={t('teacher_portal.optional_placeholder')} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="none">{t('teacher_portal.optional_none')}</SelectItem>
                                {subjects.map((sub) => (
                                    <SelectItem key={sub.id} value={String(sub.id)}>
                                        {sub.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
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
                                        {t(`teacher_portal.note_category_${cat}`)}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>

                    <FormField label={t('teacher_portal.field_visibility')} required error={form.errors.visibility}>
                        <Select
                            value={form.data.visibility}
                            onValueChange={(value) => form.setData('visibility', value)}
                        >
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {visibilities.map((vis) => (
                                    <SelectItem key={vis} value={vis}>
                                        {t(`teacher_portal.note_visibility_${vis}`)}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </FormField>

                    <FormField label={t('teacher_portal.field_note_date')} error={form.errors.note_date}>
                        <Input
                            type="date"
                            value={form.data.note_date}
                            onChange={(e) => form.setData('note_date', e.target.value)}
                        />
                    </FormField>
                </div>

                <FormField label={t('teacher_portal.field_content')} required error={form.errors.content}>
                    <Textarea
                        rows={4}
                        value={form.data.content}
                        onChange={(e) => form.setData('content', e.target.value)}
                        placeholder={t('teacher_portal.note_content_placeholder')}
                    />
                </FormField>
            </FormDialog>

            <ConfirmDialog
                open={Boolean(deleteTarget)}
                onOpenChange={(open) => {
                    if (!open) {
                        setDeleteTarget(null);
                    }
                }}
                title={t('teacher_portal.delete_note_title')}
                description={t('teacher_portal.delete_note_desc')}
                confirmLabel={t('teacher_portal.delete_note')}
                destructive
                loading={deleting}
                onConfirm={handleConfirmDelete}
            />
        </div>
    );
}
