import { useForm } from '@inertiajs/react';
import { Building2, Download, Pencil, Plus, RefreshCw, Upload, UserPlus, Users } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useLocale } from '@/lib/i18n';
import type {
    CommitteeInvigilatorRow,
    CommitteeRow,
    ExamLookups,
    ExamPermissions,
    ExamRow,
    Paginated,
} from '../types';
import { staffDisplayName, statusBadgeClass } from '../types';
import { PaginationBar } from '@/components/shared/pagination-bar';

type Props = {
    committees: Paginated<CommitteeRow>;
    exams: ExamRow[];
    lookups: ExamLookups;
    permissions: ExamPermissions;
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export function CommitteesTab({ committees, exams, lookups, permissions }: Props) {
    const { t, locale, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    const [committeeModalOpen, setCommitteeModalOpen] = useState(false);
    const [editingCommittee, setEditingCommittee] = useState<CommitteeRow | null>(null);
    const [roomCommittee, setRoomCommittee] = useState<CommitteeRow | null>(null);
    const [autoAllocOpen, setAutoAllocOpen] = useState(false);
    const [manualAllocOpen, setManualAllocOpen] = useState(false);
    const [invigilatorOpen, setInvigilatorOpen] = useState(false);
    const [replaceTarget, setReplaceTarget] = useState<CommitteeInvigilatorRow | null>(null);
    const [importOpen, setImportOpen] = useState(false);
    const [importExamId, setImportExamId] = useState(exams[0]?.id ? String(exams[0].id) : '');
    const [importFile, setImportFile] = useState<File | null>(null);
    const [importMessage, setImportMessage] = useState<string | null>(null);
    const [importing, setImporting] = useState(false);

    const committeeForm = useForm({
        branch_id: lookups.branches[0]?.id ? String(lookups.branches[0].id) : '',
        exam_period_id: '',
        code: '',
        name_en: '',
        name_ar: '',
        type: 'standard',
        status: 'active',
    });

    const roomForm = useForm({
        classroom_id: lookups.classrooms[0]?.id ? String(lookups.classrooms[0].id) : '',
        exam_capacity: '25',
    });

    const autoAllocForm = useForm({
        exam_id: exams[0]?.id ? String(exams[0].id) : '',
        committee_ids: [] as number[],
        seat_prefix: 'EX',
    });

    const manualAllocForm = useForm({
        exam_id: exams[0]?.id ? String(exams[0].id) : '',
        student_id: '',
        exam_committee_id: committees.data[0]?.id ? String(committees.data[0].id) : '',
        classroom_id: lookups.classrooms[0]?.id ? String(lookups.classrooms[0].id) : '',
        seat_number: '',
    });

    const invigilatorForm = useForm({
        exam_id: exams[0]?.id ? String(exams[0].id) : '',
        exam_committee_id: committees.data[0]?.id ? String(committees.data[0].id) : '',
        staff_profile_id: lookups.staff_profiles[0]?.id ? String(lookups.staff_profiles[0].id) : '',
        role: 'primary',
    });

    const replaceForm = useForm({
        replaced_by_staff_id: lookups.staff_profiles[0]?.id ? String(lookups.staff_profiles[0].id) : '',
        replacement_reason: '',
    });

    const openEditCommittee = (c: CommitteeRow) => {
        setEditingCommittee(c);
        committeeForm.setData({
            branch_id: String(c.branch_id),
            exam_period_id: c.exam_period_id ? String(c.exam_period_id) : '',
            code: c.code,
            name_en: c.name_en,
            name_ar: c.name_ar,
            type: c.type || 'standard',
            status: c.status || 'active',
        });
        setCommitteeModalOpen(true);
    };

    const submitCommittee = (e: FormEvent) => {
        e.preventDefault();
        const done = () => {
            setCommitteeModalOpen(false);
            setEditingCommittee(null);
            committeeForm.reset();
        };
        if (editingCommittee) {
            committeeForm.patch(`/examinations/committees/${editingCommittee.id}`, { preserveScroll: true, onSuccess: done });
        } else {
            committeeForm.post('/examinations/committees', { preserveScroll: true, onSuccess: done });
        }
    };

    const submitRoom = (e: FormEvent) => {
        e.preventDefault();
        if (!roomCommittee) {
            return;
        }
        roomForm.post(`/examinations/committees/${roomCommittee.id}/rooms`, {
            preserveScroll: true,
            onSuccess: () => {
                setRoomCommittee(null);
                roomForm.reset('exam_capacity');
            },
        });
    };

    const submitAutoAlloc = (e: FormEvent) => {
        e.preventDefault();
        if (!autoAllocForm.data.exam_id) {
            return;
        }
        autoAllocForm.post(`/examinations/exams/${autoAllocForm.data.exam_id}/seats/auto-allocate`, {
            preserveScroll: true,
            onSuccess: () => setAutoAllocOpen(false),
        });
    };

    const submitManualAlloc = (e: FormEvent) => {
        e.preventDefault();
        if (!manualAllocForm.data.exam_id) {
            return;
        }
        manualAllocForm.post(`/examinations/exams/${manualAllocForm.data.exam_id}/seats/manual-allocate`, {
            preserveScroll: true,
            onSuccess: () => {
                setManualAllocOpen(false);
                manualAllocForm.reset('student_id', 'seat_number');
            },
        });
    };

    const submitInvigilator = (e: FormEvent) => {
        e.preventDefault();
        if (!invigilatorForm.data.exam_id) {
            return;
        }
        invigilatorForm.post(`/examinations/exams/${invigilatorForm.data.exam_id}/invigilators`, {
            preserveScroll: true,
            onSuccess: () => setInvigilatorOpen(false),
        });
    };

    const submitReplace = (e: FormEvent) => {
        e.preventDefault();
        if (!replaceTarget) {
            return;
        }
        replaceForm.post(`/examinations/invigilators/${replaceTarget.id}/replace`, {
            preserveScroll: true,
            onSuccess: () => {
                setReplaceTarget(null);
                replaceForm.reset('replacement_reason');
            },
        });
    };

    const submitImportSeats = async (e: FormEvent) => {
        e.preventDefault();
        if (!importExamId || !importFile) {
            return;
        }
        setImporting(true);
        setImportMessage(null);
        try {
            const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
            const fd = new FormData();
            fd.append('file', importFile);
            const res = await fetch(`/examinations/exams/${importExamId}/seats/import`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                body: fd,
            });
            const data = (await res.json()) as { imported?: number; errors?: unknown[] };
            setImportMessage(
                t('examinations.import_summary', {
                    imported: data.imported ?? 0,
                    errors: Array.isArray(data.errors) ? data.errors.length : 0,
                }),
            );
        } finally {
            setImporting(false);
        }
    };

    const toggleCommitteeForAuto = (id: number) => {
        const current = autoAllocForm.data.committee_ids;
        autoAllocForm.setData('committee_ids', current.includes(id) ? current.filter((x) => x !== id) : [...current, id]);
    };

    return (
        <div className="space-y-4">
            <Card>
                <CardHeader className="flex flex-wrap flex-row items-center justify-between gap-2 py-4">
                    <CardTitle className="text-base">{t('examinations.tabs.committees')}</CardTitle>
                    {permissions.can_manage_committees && (
                        <div className="flex flex-wrap items-center gap-2">
                            <Button
                                size="sm"
                                onClick={() => {
                                    setEditingCommittee(null);
                                    committeeForm.reset();
                                    setCommitteeModalOpen(true);
                                }}
                            >
                                <Plus className="me-1.5 h-4 w-4" />
                                {t('examinations.new_committee')}
                            </Button>
                            <Button variant="outline" size="sm" onClick={() => setAutoAllocOpen(true)} disabled={exams.length === 0}>
                                <Users className="me-1.5 h-3.5 w-3.5" />
                                {t('examinations.auto_allocate')}
                            </Button>
                            <Button variant="outline" size="sm" onClick={() => setManualAllocOpen(true)} disabled={exams.length === 0}>
                                {t('examinations.manual_allocate')}
                            </Button>
                            <Button variant="outline" size="sm" onClick={() => setInvigilatorOpen(true)} disabled={exams.length === 0}>
                                <UserPlus className="me-1.5 h-3.5 w-3.5" />
                                {t('examinations.assign_invigilator')}
                            </Button>
                            <Button variant="outline" size="sm" onClick={() => setImportOpen(true)} disabled={exams.length === 0}>
                                <Upload className="me-1.5 h-3.5 w-3.5" />
                                {t('examinations.import_seats')}
                            </Button>
                            {exams[0] && (
                                <Button variant="ghost" size="sm" asChild>
                                    <a href={`/examinations/exams/${exams[0].id}/seats/export`}>
                                        <Download className="me-1.5 h-3.5 w-3.5" />
                                        {t('examinations.export_seats')}
                                    </a>
                                </Button>
                            )}
                        </div>
                    )}
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.committee')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.cols.rooms')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.cols.invigilators')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.cols.seats')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.status')}</th>
                                    <th className="px-4 py-2.5 text-end">{t('examinations.cols.actions')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {committees.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} className="px-4 py-8 text-center text-muted-foreground">
                                            {t('examinations.no_committees')}
                                        </td>
                                    </tr>
                                ) : (
                                    committees.data.map((c) => (
                                        <tr key={c.id} className="align-top hover:bg-muted/20">
                                            <td className="px-4 py-3">
                                                <div className="font-medium">{isAr ? c.name_ar || c.name_en : c.name_en}</div>
                                                <div className="text-xs text-muted-foreground">
                                                    {c.code} · {c.branch ? (isAr ? c.branch.name_ar || c.branch.name_en : c.branch.name_en) : ''}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-xs">
                                                <div className="flex flex-wrap gap-1">
                                                    {(c.rooms ?? []).map((r) => (
                                                        <Badge key={r.id} variant="outline">
                                                            {r.classroom?.name ?? `#${r.classroom_id}`} ({formatNumber(r.exam_capacity)})
                                                        </Badge>
                                                    ))}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-xs">
                                                <div className="space-y-1">
                                                    {(c.invigilator_assignments ?? []).map((inv) => (
                                                        <div key={inv.id} className="flex items-center gap-1.5">
                                                            <span>
                                                                {staffDisplayName(inv.replaced_by_staff ?? inv.staff_profile, isAr)} (
                                                                {t(`examinations.role.${inv.role}`)})
                                                            </span>
                                                            {permissions.can_manage_committees && (
                                                                <Button
                                                                    variant="ghost"
                                                                    size="sm"
                                                                    className="h-6 px-1.5 text-[11px]"
                                                                    onClick={() => setReplaceTarget(inv)}
                                                                >
                                                                    <RefreshCw className="h-3 w-3" />
                                                                </Button>
                                                            )}
                                                        </div>
                                                    ))}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-xs font-medium">{formatNumber(c.seat_allocations_count ?? 0)}</td>
                                            <td className="px-4 py-3">
                                                <span className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${statusBadgeClass(c.status)}`}>
                                                    {t(`examinations.status.${c.status}`)}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-end">
                                                {permissions.can_manage_committees && (
                                                    <div className="flex justify-end gap-1">
                                                        <Button variant="ghost" size="sm" onClick={() => openEditCommittee(c)}>
                                                            <Pencil className="h-3.5 w-3.5" />
                                                        </Button>
                                                        <Button variant="outline" size="sm" onClick={() => setRoomCommittee(c)}>
                                                            <Building2 className="me-1 h-3.5 w-3.5" />
                                                            {t('examinations.add_room')}
                                                        </Button>
                                                    </div>
                                                )}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                    <PaginationBar paginator={committees} />
                </CardContent>
            </Card>

            {/* Create/Edit Committee */}
            <FormDialog
                open={committeeModalOpen}
                onOpenChange={setCommitteeModalOpen}
                title={editingCommittee ? t('examinations.edit_committee') : t('examinations.new_committee')}
                processing={committeeForm.processing}
                onSubmit={submitCommittee}
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <FormField label={t('examinations.fields.code')} required error={committeeForm.errors.code}>
                        <Input value={committeeForm.data.code} onChange={(e) => committeeForm.setData('code', e.target.value)} required />
                    </FormField>
                    <FormField label={t('examinations.fields.branch')} required error={committeeForm.errors.branch_id}>
                        <select
                            className={SELECT_CLASS}
                            value={committeeForm.data.branch_id}
                            onChange={(e) => committeeForm.setData('branch_id', e.target.value)}
                            required
                        >
                            {lookups.branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {isAr ? b.name_ar || b.name_en : b.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.name_en')} required error={committeeForm.errors.name_en}>
                        <Input value={committeeForm.data.name_en} onChange={(e) => committeeForm.setData('name_en', e.target.value)} required />
                    </FormField>
                    <FormField label={t('examinations.fields.name_ar')} required error={committeeForm.errors.name_ar}>
                        <Input value={committeeForm.data.name_ar} onChange={(e) => committeeForm.setData('name_ar', e.target.value)} required />
                    </FormField>
                    <FormField label={t('examinations.fields.exam_period')} className="sm:col-span-2">
                        <select
                            className={SELECT_CLASS}
                            value={committeeForm.data.exam_period_id}
                            onChange={(e) => committeeForm.setData('exam_period_id', e.target.value)}
                        >
                            <option value="">{t('common.none')}</option>
                            {lookups.exam_periods_all.map((ep) => (
                                <option key={ep.id} value={ep.id}>
                                    {isAr ? ep.name_ar || ep.name_en : ep.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
            </FormDialog>

            {/* Add Room Modal */}
            <FormDialog
                open={roomCommittee !== null}
                onOpenChange={(open) => !open && setRoomCommittee(null)}
                title={t('examinations.add_room')}
                description={roomCommittee ? (isAr ? roomCommittee.name_ar || roomCommittee.name_en : roomCommittee.name_en) : ''}
                size="sm"
                processing={roomForm.processing}
                onSubmit={submitRoom}
            >
                <div className="space-y-4">
                    <FormField label={t('examinations.fields.classroom')} required error={roomForm.errors.classroom_id}>
                        <select
                            className={SELECT_CLASS}
                            value={roomForm.data.classroom_id}
                            onChange={(e) => roomForm.setData('classroom_id', e.target.value)}
                            required
                        >
                            {lookups.classrooms.map((room) => (
                                <option key={room.id} value={room.id}>
                                    {room.name} ({formatNumber(room.capacity)})
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.exam_capacity')} required error={roomForm.errors.exam_capacity}>
                        <Input
                            type="number"
                            min={1}
                            value={roomForm.data.exam_capacity}
                            onChange={(e) => roomForm.setData('exam_capacity', e.target.value)}
                            required
                        />
                    </FormField>
                </div>
            </FormDialog>

            {/* Auto Allocate Seats */}
            <FormDialog
                open={autoAllocOpen}
                onOpenChange={setAutoAllocOpen}
                title={t('examinations.auto_allocate')}
                processing={autoAllocForm.processing}
                onSubmit={submitAutoAlloc}
            >
                <div className="space-y-4">
                    <FormField label={t('examinations.fields.exam')} required>
                        <select
                            className={SELECT_CLASS}
                            value={autoAllocForm.data.exam_id}
                            onChange={(e) => autoAllocForm.setData('exam_id', e.target.value)}
                        >
                            {exams.map((ex) => (
                                <option key={ex.id} value={ex.id}>
                                    {ex.code} — {ex.title}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.seat_prefix')}>
                        <Input
                            value={autoAllocForm.data.seat_prefix}
                            onChange={(e) => autoAllocForm.setData('seat_prefix', e.target.value)}
                        />
                    </FormField>
                    <FormField label={t('examinations.fields.committees')} required error={autoAllocForm.errors.committee_ids}>
                        <div className="flex flex-wrap gap-2 rounded-md border p-2">
                            {committees.data.map((c) => {
                                const selected = autoAllocForm.data.committee_ids.includes(c.id);
                                return (
                                    <button
                                        key={c.id}
                                        type="button"
                                        onClick={() => toggleCommitteeForAuto(c.id)}
                                        className={`rounded-md border px-2.5 py-1 text-xs ${
                                            selected ? 'border-primary bg-primary text-primary-foreground' : 'border-input bg-background'
                                        }`}
                                    >
                                        {isAr ? c.name_ar || c.name_en : c.name_en}
                                    </button>
                                );
                            })}
                        </div>
                    </FormField>
                </div>
            </FormDialog>

            {/* Manual Allocate Seat */}
            <FormDialog
                open={manualAllocOpen}
                onOpenChange={setManualAllocOpen}
                title={t('examinations.manual_allocate')}
                processing={manualAllocForm.processing}
                onSubmit={submitManualAlloc}
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <FormField label={t('examinations.fields.exam')} required className="sm:col-span-2">
                        <select
                            className={SELECT_CLASS}
                            value={manualAllocForm.data.exam_id}
                            onChange={(e) => manualAllocForm.setData('exam_id', e.target.value)}
                        >
                            {exams.map((ex) => (
                                <option key={ex.id} value={ex.id}>
                                    {ex.code} — {ex.title}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.student_id')} required error={manualAllocForm.errors.student_id}>
                        <Input
                            type="number"
                            value={manualAllocForm.data.student_id}
                            onChange={(e) => manualAllocForm.setData('student_id', e.target.value)}
                            required
                        />
                    </FormField>
                    <FormField label={t('examinations.fields.seat_number')}>
                        <Input
                            value={manualAllocForm.data.seat_number}
                            onChange={(e) => manualAllocForm.setData('seat_number', e.target.value)}
                        />
                    </FormField>
                    <FormField label={t('examinations.fields.committee')} required>
                        <select
                            className={SELECT_CLASS}
                            value={manualAllocForm.data.exam_committee_id}
                            onChange={(e) => manualAllocForm.setData('exam_committee_id', e.target.value)}
                        >
                            {committees.data.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {isAr ? c.name_ar || c.name_en : c.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.classroom')} required>
                        <select
                            className={SELECT_CLASS}
                            value={manualAllocForm.data.classroom_id}
                            onChange={(e) => manualAllocForm.setData('classroom_id', e.target.value)}
                        >
                            {lookups.classrooms.map((r) => (
                                <option key={r.id} value={r.id}>
                                    {r.name}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </div>
            </FormDialog>

            {/* Assign Invigilator */}
            <FormDialog
                open={invigilatorOpen}
                onOpenChange={setInvigilatorOpen}
                title={t('examinations.assign_invigilator')}
                processing={invigilatorForm.processing}
                onSubmit={submitInvigilator}
            >
                <div className="space-y-4">
                    <FormField label={t('examinations.fields.exam')} required>
                        <select
                            className={SELECT_CLASS}
                            value={invigilatorForm.data.exam_id}
                            onChange={(e) => invigilatorForm.setData('exam_id', e.target.value)}
                        >
                            {exams.map((ex) => (
                                <option key={ex.id} value={ex.id}>
                                    {ex.code} — {ex.title}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.committee')} required>
                        <select
                            className={SELECT_CLASS}
                            value={invigilatorForm.data.exam_committee_id}
                            onChange={(e) => invigilatorForm.setData('exam_committee_id', e.target.value)}
                        >
                            {committees.data.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {isAr ? c.name_ar || c.name_en : c.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.staff_member')} required error={invigilatorForm.errors.staff_profile_id}>
                        <select
                            className={SELECT_CLASS}
                            value={invigilatorForm.data.staff_profile_id}
                            onChange={(e) => invigilatorForm.setData('staff_profile_id', e.target.value)}
                        >
                            {lookups.staff_profiles.map((st) => (
                                <option key={st.id} value={st.id}>
                                    {staffDisplayName(st, isAr)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.invigilator_role')}>
                        <select
                            className={SELECT_CLASS}
                            value={invigilatorForm.data.role}
                            onChange={(e) => invigilatorForm.setData('role', e.target.value)}
                        >
                            <option value="primary">{t('examinations.role.primary')}</option>
                            <option value="assistant">{t('examinations.role.assistant')}</option>
                        </select>
                    </FormField>
                </div>
            </FormDialog>

            {/* Replace Invigilator */}
            <FormDialog
                open={replaceTarget !== null}
                onOpenChange={(open) => !open && setReplaceTarget(null)}
                title={t('examinations.replace_invigilator')}
                processing={replaceForm.processing}
                onSubmit={submitReplace}
            >
                <div className="space-y-4">
                    <FormField label={t('examinations.fields.replacement_staff')} required error={replaceForm.errors.replaced_by_staff_id}>
                        <select
                            className={SELECT_CLASS}
                            value={replaceForm.data.replaced_by_staff_id}
                            onChange={(e) => replaceForm.setData('replaced_by_staff_id', e.target.value)}
                        >
                            {lookups.staff_profiles.map((st) => (
                                <option key={st.id} value={st.id}>
                                    {staffDisplayName(st, isAr)}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.reason')} required error={replaceForm.errors.replacement_reason}>
                        <Input
                            value={replaceForm.data.replacement_reason}
                            onChange={(e) => replaceForm.setData('replacement_reason', e.target.value)}
                            required
                        />
                    </FormField>
                </div>
            </FormDialog>

            {/* Import Seats */}
            <FormDialog
                open={importOpen}
                onOpenChange={setImportOpen}
                title={t('examinations.import_seats')}
                processing={importing}
                onSubmit={(e) => void submitImportSeats(e)}
            >
                <div className="space-y-4">
                    <FormField label={t('examinations.fields.exam')} required>
                        <select className={SELECT_CLASS} value={importExamId} onChange={(e) => setImportExamId(e.target.value)}>
                            {exams.map((ex) => (
                                <option key={ex.id} value={ex.id}>
                                    {ex.code} — {ex.title}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.file')} required>
                        <Input
                            type="file"
                            accept=".csv,.txt,.xlsx"
                            onChange={(e) => setImportFile(e.target.files?.[0] ?? null)}
                            required
                        />
                    </FormField>
                    {importMessage && <div className="rounded-md bg-muted p-2.5 text-xs">{importMessage}</div>}
                </div>
            </FormDialog>
        </div>
    );
}
