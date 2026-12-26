import { router, useForm } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { FormField } from '@/components/forms/form-field';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useLocale } from '@/lib/i18n';
import type { ExamLookups, ExamPeriodRow, ExamPermissions, ExamTypeRow, Paginated } from '../types';
import { statusBadgeClass } from '../types';
import { PaginationBar } from '@/components/shared/pagination-bar';

type Props = {
    examTypes: Paginated<ExamTypeRow>;
    examPeriods: Paginated<ExamPeriodRow>;
    lookups: ExamLookups;
    permissions: ExamPermissions;
};

const SELECT_CLASS =
    'flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';

export function TypesPeriodsTab({ examTypes, examPeriods, lookups, permissions }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    const [typeModalOpen, setTypeModalOpen] = useState(false);
    const [editingType, setEditingType] = useState<ExamTypeRow | null>(null);

    const [periodModalOpen, setPeriodModalOpen] = useState(false);
    const [editingPeriod, setEditingPeriod] = useState<ExamPeriodRow | null>(null);

    const typeForm = useForm({
        code: '',
        name_en: '',
        name_ar: '',
        allows_online: true,
        allows_paper: true,
        needs_committees: false,
        needs_invigilators: false,
        retake_allowed: false,
        auto_grading_allowed: true,
        grading_component_id: '',
        separate_pass_mark: false,
        is_active: true,
    });

    const periodForm = useForm({
        branch_id: lookups.branches[0]?.id ? String(lookups.branches[0].id) : '',
        academic_year_id: lookups.academic_years[0]?.id ? String(lookups.academic_years[0].id) : '',
        academic_term_id: '',
        name_en: '',
        name_ar: '',
        start_date: '',
        end_date: '',
        timetable_behavior: 'normal',
        status: 'draft',
        grade_level_ids: [] as number[],
    });

    const openEditType = (row: ExamTypeRow) => {
        setEditingType(row);
        typeForm.setData({
            code: row.code,
            name_en: row.name_en,
            name_ar: row.name_ar,
            allows_online: row.allows_online,
            allows_paper: row.allows_paper,
            needs_committees: row.needs_committees,
            needs_invigilators: row.needs_invigilators,
            retake_allowed: row.retake_allowed,
            auto_grading_allowed: row.auto_grading_allowed,
            grading_component_id: row.grading_component_id ? String(row.grading_component_id) : '',
            separate_pass_mark: row.separate_pass_mark,
            is_active: row.is_active,
        });
        setTypeModalOpen(true);
    };

    const submitType = (e: FormEvent) => {
        e.preventDefault();
        const done = () => {
            setTypeModalOpen(false);
            setEditingType(null);
            typeForm.reset();
        };
        if (editingType) {
            typeForm.patch(`/examinations/types/${editingType.id}`, { preserveScroll: true, onSuccess: done });
        } else {
            typeForm.post('/examinations/types', { preserveScroll: true, onSuccess: done });
        }
    };

    const openEditPeriod = (row: ExamPeriodRow) => {
        setEditingPeriod(row);
        periodForm.setData({
            branch_id: String(row.branch_id),
            academic_year_id: String(row.academic_year_id),
            academic_term_id: row.academic_term_id ? String(row.academic_term_id) : '',
            name_en: row.name_en,
            name_ar: row.name_ar,
            start_date: row.start_date.slice(0, 10),
            end_date: row.end_date.slice(0, 10),
            timetable_behavior: row.timetable_behavior,
            status: row.status,
            grade_level_ids: (row.grade_levels ?? []).map((g) => g.id),
        });
        setPeriodModalOpen(true);
    };

    const submitPeriod = (e: FormEvent) => {
        e.preventDefault();
        const done = () => {
            setPeriodModalOpen(false);
            setEditingPeriod(null);
            periodForm.reset();
        };
        if (editingPeriod) {
            periodForm.patch(`/examinations/periods/${editingPeriod.id}`, { preserveScroll: true, onSuccess: done });
        } else {
            periodForm.post('/examinations/periods', { preserveScroll: true, onSuccess: done });
        }
    };

    const toggleGrade = (id: number) => {
        const current = periodForm.data.grade_level_ids;
        periodForm.setData(
            'grade_level_ids',
            current.includes(id) ? current.filter((x) => x !== id) : [...current, id],
        );
    };

    return (
        <div className="space-y-6">
            {/* Exam Types */}
            <Card>
                <CardHeader className="flex flex-row items-center justify-between py-4">
                    <CardTitle className="text-base">{t('examinations.exam_types_heading')}</CardTitle>
                    {permissions.can_manage && (
                        <Button
                            size="sm"
                            onClick={() => {
                                setEditingType(null);
                                typeForm.reset();
                                setTypeModalOpen(true);
                            }}
                        >
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('examinations.new_exam_type')}
                        </Button>
                    )}
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.code')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.title')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.delivery_mode')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.status')}</th>
                                    <th className="px-4 py-2.5 text-end">{t('examinations.cols.actions')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {examTypes.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={5} className="px-4 py-6 text-center text-muted-foreground">
                                            {t('examinations.no_types')}
                                        </td>
                                    </tr>
                                ) : (
                                    examTypes.data.map((row) => (
                                        <tr key={row.id}>
                                            <td className="px-4 py-2.5 font-mono text-xs">{row.code}</td>
                                            <td className="px-4 py-2.5 font-medium">{isAr ? row.name_ar || row.name_en : row.name_en}</td>
                                            <td className="px-4 py-2.5">
                                                <div className="flex flex-wrap gap-1">
                                                    {row.allows_paper && <Badge variant="outline">{t('examinations.delivery.paper')}</Badge>}
                                                    {row.allows_online && <Badge variant="outline">{t('examinations.delivery.online')}</Badge>}
                                                    {row.retake_allowed && <Badge variant="secondary">{t('examinations.fields.retake_allowed')}</Badge>}
                                                </div>
                                            </td>
                                            <td className="px-4 py-2.5">
                                                <span className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${statusBadgeClass(row.is_active ? 'active' : 'archived')}`}>
                                                    {row.is_active ? t('examinations.status.active') : t('examinations.status.archived')}
                                                </span>
                                            </td>
                                            <td className="px-4 py-2.5 text-end">
                                                {permissions.can_manage && (
                                                    <div className="flex justify-end gap-1.5">
                                                        <Button variant="ghost" size="sm" onClick={() => openEditType(row)}>
                                                            <Pencil className="h-3.5 w-3.5" />
                                                        </Button>
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() =>
                                                                router.post(`/examinations/types/${row.id}/toggle-active`, {}, { preserveScroll: true })
                                                            }
                                                        >
                                                            {t('examinations.actions.toggle_active')}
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
                    <PaginationBar paginator={examTypes} />
                </CardContent>
            </Card>

            {/* Exam Periods */}
            <Card>
                <CardHeader className="flex flex-row items-center justify-between py-4">
                    <CardTitle className="text-base">{t('examinations.exam_periods_heading')}</CardTitle>
                    {permissions.can_manage && (
                        <Button
                            size="sm"
                            onClick={() => {
                                setEditingPeriod(null);
                                periodForm.reset();
                                setPeriodModalOpen(true);
                            }}
                        >
                            <Plus className="me-1.5 h-4 w-4" />
                            {t('examinations.new_exam_period')}
                        </Button>
                    )}
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.title')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.branch')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.start_date')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.timetable_behavior')}</th>
                                    <th className="px-4 py-2.5 text-start">{t('examinations.fields.status')}</th>
                                    <th className="px-4 py-2.5 text-end">{t('examinations.cols.actions')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {examPeriods.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} className="px-4 py-6 text-center text-muted-foreground">
                                            {t('examinations.no_periods')}
                                        </td>
                                    </tr>
                                ) : (
                                    examPeriods.data.map((period) => (
                                        <tr key={period.id}>
                                            <td className="px-4 py-2.5 font-medium">{isAr ? period.name_ar || period.name_en : period.name_en}</td>
                                            <td className="px-4 py-2.5 text-xs">
                                                {period.branch ? (isAr ? period.branch.name_ar || period.branch.name_en : period.branch.name_en) : '—'}
                                            </td>
                                            <td className="px-4 py-2.5 text-xs">
                                                {period.start_date.slice(0, 10)} → {period.end_date.slice(0, 10)}
                                            </td>
                                            <td className="px-4 py-2.5 text-xs">{t(`examinations.timetable.${period.timetable_behavior}`)}</td>
                                            <td className="px-4 py-2.5">
                                                <span className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${statusBadgeClass(period.status)}`}>
                                                    {t(`examinations.status.${period.status}`)}
                                                </span>
                                            </td>
                                            <td className="px-4 py-2.5 text-end">
                                                {permissions.can_manage && (
                                                    <div className="flex justify-end gap-1.5">
                                                        <Button variant="ghost" size="sm" onClick={() => openEditPeriod(period)}>
                                                            <Pencil className="h-3.5 w-3.5" />
                                                        </Button>
                                                        <select
                                                            className="h-8 rounded-md border border-input bg-background px-2 text-xs"
                                                            value={period.status}
                                                            onChange={(e) =>
                                                                router.post(
                                                                    `/examinations/periods/${period.id}/status`,
                                                                    { status: e.target.value },
                                                                    { preserveScroll: true },
                                                                )
                                                            }
                                                        >
                                                            <option value="draft">{t('examinations.status.draft')}</option>
                                                            <option value="active">{t('examinations.status.active')}</option>
                                                            <option value="closed">{t('examinations.status.closed')}</option>
                                                            <option value="archived">{t('examinations.status.archived')}</option>
                                                        </select>
                                                    </div>
                                                )}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                    <PaginationBar paginator={examPeriods} />
                </CardContent>
            </Card>

            {/* Exam Type Modal */}
            <FormDialog
                open={typeModalOpen}
                onOpenChange={setTypeModalOpen}
                title={editingType ? t('examinations.edit_exam_type') : t('examinations.new_exam_type')}
                size="lg"
                processing={typeForm.processing}
                onSubmit={submitType}
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <FormField label={t('examinations.fields.code')} required error={typeForm.errors.code}>
                        <Input value={typeForm.data.code} onChange={(e) => typeForm.setData('code', e.target.value)} required />
                    </FormField>
                    <FormField label={t('examinations.fields.grading_component')} error={typeForm.errors.grading_component_id}>
                        <select
                            className={SELECT_CLASS}
                            value={typeForm.data.grading_component_id}
                            onChange={(e) => typeForm.setData('grading_component_id', e.target.value)}
                        >
                            <option value="">{t('common.none')}</option>
                            {lookups.grading_components.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {isAr ? c.name_ar || c.name_en : c.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.name_en')} required error={typeForm.errors.name_en}>
                        <Input value={typeForm.data.name_en} onChange={(e) => typeForm.setData('name_en', e.target.value)} required />
                    </FormField>
                    <FormField label={t('examinations.fields.name_ar')} required error={typeForm.errors.name_ar}>
                        <Input value={typeForm.data.name_ar} onChange={(e) => typeForm.setData('name_ar', e.target.value)} required />
                    </FormField>
                    <div className="grid grid-cols-2 gap-2 sm:col-span-2">
                        {(
                            [
                                ['allows_paper', 'examinations.fields.allows_paper'],
                                ['allows_online', 'examinations.fields.allows_online'],
                                ['needs_committees', 'examinations.fields.needs_committees'],
                                ['needs_invigilators', 'examinations.fields.needs_invigilators'],
                                ['retake_allowed', 'examinations.fields.retake_allowed'],
                                ['auto_grading_allowed', 'examinations.fields.auto_grading_allowed'],
                                ['separate_pass_mark', 'examinations.fields.separate_pass_mark'],
                                ['is_active', 'examinations.fields.is_active'],
                            ] as const
                        ).map(([field, labelKey]) => (
                            <label key={field} className="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={typeForm.data[field]}
                                    onChange={(e) => typeForm.setData(field, e.target.checked)}
                                />
                                <span>{t(labelKey)}</span>
                            </label>
                        ))}
                    </div>
                </div>
            </FormDialog>

            {/* Exam Period Modal */}
            <FormDialog
                open={periodModalOpen}
                onOpenChange={setPeriodModalOpen}
                title={editingPeriod ? t('examinations.edit_exam_period') : t('examinations.new_exam_period')}
                size="lg"
                processing={periodForm.processing}
                onSubmit={submitPeriod}
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <FormField label={t('examinations.fields.name_en')} required error={periodForm.errors.name_en}>
                        <Input value={periodForm.data.name_en} onChange={(e) => periodForm.setData('name_en', e.target.value)} required />
                    </FormField>
                    <FormField label={t('examinations.fields.name_ar')} required error={periodForm.errors.name_ar}>
                        <Input value={periodForm.data.name_ar} onChange={(e) => periodForm.setData('name_ar', e.target.value)} required />
                    </FormField>
                    <FormField label={t('examinations.fields.branch')} required error={periodForm.errors.branch_id}>
                        <select
                            className={SELECT_CLASS}
                            value={periodForm.data.branch_id}
                            onChange={(e) => periodForm.setData('branch_id', e.target.value)}
                            required
                        >
                            {lookups.branches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {isAr ? b.name_ar || b.name_en : b.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.academic_year')} required error={periodForm.errors.academic_year_id}>
                        <select
                            className={SELECT_CLASS}
                            value={periodForm.data.academic_year_id}
                            onChange={(e) => periodForm.setData('academic_year_id', e.target.value)}
                            required
                        >
                            {lookups.academic_years.map((y) => (
                                <option key={y.id} value={y.id}>
                                    {isAr ? y.name_ar || y.name_en : y.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.academic_term')} error={periodForm.errors.academic_term_id}>
                        <select
                            className={SELECT_CLASS}
                            value={periodForm.data.academic_term_id}
                            onChange={(e) => periodForm.setData('academic_term_id', e.target.value)}
                        >
                            <option value="">{t('common.none')}</option>
                            {lookups.academic_terms.map((term) => (
                                <option key={term.id} value={term.id}>
                                    {isAr ? term.name_ar || term.name_en : term.name_en}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.timetable_behavior')} required error={periodForm.errors.timetable_behavior}>
                        <select
                            className={SELECT_CLASS}
                            value={periodForm.data.timetable_behavior}
                            onChange={(e) => periodForm.setData('timetable_behavior', e.target.value)}
                        >
                            <option value="normal">{t('examinations.timetable.normal')}</option>
                            <option value="flag_only">{t('examinations.timetable.flag_only')}</option>
                            <option value="suspend_regular">{t('examinations.timetable.suspend_regular')}</option>
                        </select>
                    </FormField>
                    <FormField label={t('examinations.fields.start_date')} required error={periodForm.errors.start_date}>
                        <Input type="date" value={periodForm.data.start_date} onChange={(e) => periodForm.setData('start_date', e.target.value)} required />
                    </FormField>
                    <FormField label={t('examinations.fields.end_date')} required error={periodForm.errors.end_date}>
                        <Input type="date" value={periodForm.data.end_date} onChange={(e) => periodForm.setData('end_date', e.target.value)} required />
                    </FormField>
                    <FormField label={t('examinations.fields.grade_levels')} className="sm:col-span-2">
                        <div className="flex flex-wrap gap-2 rounded-md border p-2">
                            {lookups.grade_levels.map((g) => {
                                const selected = periodForm.data.grade_level_ids.includes(g.id);
                                return (
                                    <button
                                        key={g.id}
                                        type="button"
                                        onClick={() => toggleGrade(g.id)}
                                        className={`rounded-md border px-2.5 py-1 text-xs ${
                                            selected ? 'border-primary bg-primary text-primary-foreground' : 'border-input bg-background'
                                        }`}
                                    >
                                        {isAr ? g.name_ar || g.name_en : g.name_en}
                                    </button>
                                );
                            })}
                        </div>
                    </FormField>
                </div>
            </FormDialog>
        </div>
    );
}
