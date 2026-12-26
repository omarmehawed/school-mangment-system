import { useForm } from '@inertiajs/react';
import { Plus, Search, UserCheck } from 'lucide-react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';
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
import type { OptionItem, Paginated, StudentReferralItem, StudentRosterItem } from '../types';
import { priorityBadgeClass, statusBadgeClass } from '../types';
import { PaginationBar } from '@/components/shared/pagination-bar';

type ReferralsTabProps = {
    referrals: Paginated<StudentReferralItem>;
    students: StudentRosterItem[];
    classes: OptionItem[];
    subjects: OptionItem[];
    targets: string[];
    statuses: string[];
    priorities: string[];
    search: string;
    selectedStatus: string | null;
    onSearchChange: (value: string) => void;
    onStatusFilterChange: (status: string | null) => void;
    onPageChange: (page: number) => void;
};

export function ReferralsTab({
    referrals,
    students,
    classes,
    subjects,
    targets,
    statuses,
    priorities,
    search,
    selectedStatus,
    onSearchChange,
    onStatusFilterChange,
    onPageChange,
}: ReferralsTabProps) {
    const { t } = useLocale();
    const [searchInput, setSearchInput] = useState(search);
    const [createOpen, setCreateOpen] = useState(false);

    const form = useForm({
        student_id: '',
        subject_id: '',
        school_class_id: '',
        target_department: targets[0] ?? 'counselor',
        priority: priorities[1] ?? priorities[0] ?? 'medium',
        reason: '',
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
        form.post('/teacher/referrals', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setCreateOpen(false);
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
                            placeholder={t('teacher_portal.search_referrals_placeholder')}
                            className="ps-9"
                        />
                    </div>
                    <Select
                        value={selectedStatus ?? 'all'}
                        onValueChange={(value) => onStatusFilterChange(value === 'all' ? null : value)}
                    >
                        <SelectTrigger className="w-full sm:w-52">
                            <SelectValue placeholder={t('teacher_portal.filter_all_statuses')} />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{t('teacher_portal.filter_all_statuses')}</SelectItem>
                            {statuses.map((st) => (
                                <SelectItem key={st} value={st}>
                                    {t(`teacher_portal.referral_status_${st}`)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
                <Button type="button" onClick={() => setCreateOpen(true)}>
                    <Plus className="size-4" />
                    {t('teacher_portal.create_referral')}
                </Button>
            </div>

            {referrals.data.length === 0 ? (
                <EmptyState
                    title={t('teacher_portal.referrals_empty_title')}
                    description={t('teacher_portal.referrals_empty_desc')}
                    icon={UserCheck}
                    action={
                        <Button type="button" onClick={() => setCreateOpen(true)}>
                            <Plus className="size-4" />
                            {t('teacher_portal.create_referral')}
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
                                        <TableHead>{t('teacher_portal.col_student_name')}</TableHead>
                                        <TableHead>{t('teacher_portal.col_target_department')}</TableHead>
                                        <TableHead>{t('teacher_portal.col_priority')}</TableHead>
                                        <TableHead>{t('teacher_portal.col_status')}</TableHead>
                                        <TableHead>{t('teacher_portal.col_reason')}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {referrals.data.map((ref) => (
                                        <TableRow key={ref.id}>
                                            <TableCell className="font-mono text-xs">{ref.referral_number}</TableCell>
                                            <TableCell className="font-medium">
                                                <div>{ref.student_name}</div>
                                                {(ref.class_name || ref.subject_name) && (
                                                    <div className="text-xs text-muted-foreground">
                                                        {[ref.class_name, ref.subject_name].filter(Boolean).join(' · ')}
                                                    </div>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant="secondary">
                                                    {t(`teacher_portal.referral_target_${ref.target_department}`)}
                                                </Badge>
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant="outline" className={priorityBadgeClass(ref.priority)}>
                                                    {t(`teacher_portal.priority_${ref.priority}`)}
                                                </Badge>
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant="outline" className={statusBadgeClass(ref.status)}>
                                                    {t(`teacher_portal.referral_status_${ref.status}`)}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="max-w-md whitespace-pre-wrap text-sm">
                                                <div>{ref.reason}</div>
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
                            onPageChange={onPageChange}
                        />
                    </CardContent>
                </Card>
            )}

            <FormDialog
                open={createOpen}
                onOpenChange={setCreateOpen}
                title={t('teacher_portal.create_referral_title')}
                description={t('teacher_portal.create_referral_desc')}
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

                <div className="grid gap-4 sm:grid-cols-2">
                    <FormField
                        label={t('teacher_portal.field_target_department')}
                        required
                        error={form.errors.target_department}
                    >
                        <Select
                            value={form.data.target_department}
                            onValueChange={(value) => form.setData('target_department', value)}
                        >
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {targets.map((target) => (
                                    <SelectItem key={target} value={target}>
                                        {t(`teacher_portal.referral_target_${target}`)}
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

                <FormField label={t('teacher_portal.field_reason')} required error={form.errors.reason}>
                    <Textarea
                        rows={4}
                        value={form.data.reason}
                        onChange={(e) => form.setData('reason', e.target.value)}
                        placeholder={t('teacher_portal.referral_reason_placeholder')}
                    />
                </FormField>
            </FormDialog>
        </div>
    );
}
