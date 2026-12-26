import { Head, useForm } from '@inertiajs/react';
import { BookOpen, Building2, Save, UserCheck } from 'lucide-react';
import type { FormEvent } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import type { TeacherProfilePageProps } from './types';
import { statusBadgeClass } from './types';

export default function TeacherProfile({
    teacher,
    assignments,
    branches,
    preferences,
}: TeacherProfilePageProps) {
    const { t, formatDate } = useLocale();

    useBreadcrumbs([
        { title: t('teacher_portal.title'), href: '/teacher' },
        { title: t('teacher_portal.tab_profile'), href: '/teacher/profile' },
    ]);

    const form = useForm({
        default_branch_id: preferences.default_branch_id ? String(preferences.default_branch_id) : '',
        calendar_view: preferences.calendar_view,
        notification_digest: preferences.notification_digest,
    });

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((data) => ({
            default_branch_id: data.default_branch_id ? Number(data.default_branch_id) : null,
            calendar_view: data.calendar_view,
            notification_digest: data.notification_digest,
        }));
        form.post('/teacher/preferences', {
            preserveScroll: true,
        });
    };

    return (
        <div className="space-y-6">
            <Head title={t('teacher_portal.tab_profile')} />

            <PageHeader
                title={t('teacher_portal.tab_profile')}
                description={t('teacher_portal.profile_info_desc')}
                badge={
                    teacher.status ? (
                        <Badge className={statusBadgeClass(teacher.status)}>{teacher.status}</Badge>
                    ) : undefined
                }
            />

            <div className="grid gap-3 sm:grid-cols-3">
                <StatCard label={t('teacher_portal.kpi_assignments_count')} value={assignments.length} icon={BookOpen} />
                <StatCard label={t('teacher_portal.kpi_branches_count')} value={branches.length} icon={Building2} />
                <StatCard
                    label={t('teacher_portal.label_experience')}
                    value={teacher.years_of_experience ?? '—'}
                    icon={UserCheck}
                />
            </div>

            <div className="grid gap-6 lg:grid-cols-2">
                {/* Teacher Profile Card */}
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{t('teacher_portal.profile_info_title')}</CardTitle>
                        <CardDescription>{t('teacher_portal.profile_info_desc')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <dl className="grid gap-3 sm:grid-cols-2">
                            <div className="rounded-lg border p-3">
                                <dt className="text-xs text-muted-foreground">{t('teacher_portal.label_name')}</dt>
                                <dd className="mt-0.5 text-sm font-medium">{teacher.name}</dd>
                            </div>
                            <div className="rounded-lg border p-3">
                                <dt className="text-xs text-muted-foreground">{t('teacher_portal.label_email')}</dt>
                                <dd className="mt-0.5 text-sm font-medium">{teacher.email}</dd>
                            </div>
                            <div className="rounded-lg border p-3">
                                <dt className="text-xs text-muted-foreground">{t('teacher_portal.label_employee_number')}</dt>
                                <dd className="mt-0.5 font-mono text-sm font-medium">{teacher.employee_number ?? '—'}</dd>
                            </div>
                            <div className="rounded-lg border p-3">
                                <dt className="text-xs text-muted-foreground">{t('teacher_portal.label_teacher_code')}</dt>
                                <dd className="mt-0.5 font-mono text-sm font-medium">{teacher.teacher_code ?? '—'}</dd>
                            </div>
                            <div className="rounded-lg border p-3">
                                <dt className="text-xs text-muted-foreground">{t('teacher_portal.label_department')}</dt>
                                <dd className="mt-0.5 text-sm font-medium">{teacher.department_name ?? '—'}</dd>
                            </div>
                            <div className="rounded-lg border p-3">
                                <dt className="text-xs text-muted-foreground">{t('teacher_portal.label_specialization')}</dt>
                                <dd className="mt-0.5 text-sm font-medium">{teacher.specialization ?? '—'}</dd>
                            </div>
                            <div className="rounded-lg border p-3">
                                <dt className="text-xs text-muted-foreground">{t('teacher_portal.label_branch')}</dt>
                                <dd className="mt-0.5 text-sm font-medium">{teacher.branch_name ?? '—'}</dd>
                            </div>
                            <div className="rounded-lg border p-3">
                                <dt className="text-xs text-muted-foreground">{t('teacher_portal.label_hire_date')}</dt>
                                <dd className="mt-0.5 text-sm font-medium tabular-nums">
                                    {teacher.hire_date ? formatDate(teacher.hire_date) : '—'}
                                </dd>
                            </div>
                        </dl>
                    </CardContent>
                </Card>

                {/* Preferences Form */}
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">{t('teacher_portal.preferences_title')}</CardTitle>
                        <CardDescription>{t('teacher_portal.preferences_desc')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleSubmit} className="space-y-4">
                            <div className="space-y-1.5">
                                <Label>{t('teacher_portal.field_default_branch')}</Label>
                                <Select
                                    value={form.data.default_branch_id || 'none'}
                                    onValueChange={(v) => form.setData('default_branch_id', v === 'none' ? '' : v)}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder={t('teacher_portal.select_branch_placeholder')} />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">{t('teacher_portal.optional_none')}</SelectItem>
                                        {branches.map((br) => (
                                            <SelectItem key={br.id} value={String(br.id)}>
                                                {br.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="space-y-1.5">
                                <Label>{t('teacher_portal.field_calendar_view')}</Label>
                                <Select
                                    value={form.data.calendar_view}
                                    onValueChange={(v) => form.setData('calendar_view', v as 'day' | 'week')}
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="week">{t('teacher_portal.calendar_view_week')}</SelectItem>
                                        <SelectItem value="day">{t('teacher_portal.calendar_view_day')}</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="flex items-center justify-between gap-4 rounded-lg border p-3.5">
                                <div className="space-y-0.5">
                                    <Label htmlFor="notif-digest">{t('teacher_portal.field_notification_digest')}</Label>
                                    <p className="text-xs text-muted-foreground">
                                        {t('teacher_portal.notification_digest_hint')}
                                    </p>
                                </div>
                                <Switch
                                    id="notif-digest"
                                    checked={form.data.notification_digest}
                                    onCheckedChange={(checked) => form.setData('notification_digest', checked)}
                                />
                            </div>

                            <div className="flex justify-end">
                                <Button type="submit" disabled={form.processing}>
                                    {form.processing ? <Spinner className="me-1.5" /> : <Save className="me-1.5 size-4" />}
                                    {t('teacher_portal.save_preferences')}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>

            {/* Assigned Classes & Subjects + Branches */}
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">{t('teacher_portal.teaching_assignments_title')}</CardTitle>
                    <CardDescription>{t('teacher_portal.teaching_assignments_desc')}</CardDescription>
                </CardHeader>
                <CardContent className="space-y-4">
                    {branches.length > 0 && (
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="text-xs font-medium text-muted-foreground">{t('teacher_portal.assigned_branches_label')}:</span>
                            {branches.map((br) => (
                                <Badge key={br.id} variant="outline">
                                    {br.name}
                                </Badge>
                            ))}
                        </div>
                    )}

                    {assignments.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('teacher_portal.classes_empty_desc')}</p>
                    ) : (
                        <div className="overflow-x-auto rounded-md border">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="text-start">{t('teacher_portal.col_subject')}</TableHead>
                                        <TableHead className="text-start">{t('teacher_portal.col_class')}</TableHead>
                                        <TableHead className="text-start">{t('teacher_portal.col_grade_level')}</TableHead>
                                        <TableHead className="text-start">{t('teacher_portal.col_branch')}</TableHead>
                                        <TableHead className="text-start">{t('teacher_portal.col_weekly_periods')}</TableHead>
                                        <TableHead className="text-start">{t('teacher_portal.col_role')}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {assignments.map((a) => (
                                        <TableRow key={a.id}>
                                            <TableCell className="font-medium">
                                                {a.subject_name}
                                                {a.subject_code && (
                                                    <span className="ms-1.5 font-mono text-xs text-muted-foreground">({a.subject_code})</span>
                                                )}
                                            </TableCell>
                                            <TableCell>{a.class_name}</TableCell>
                                            <TableCell>{a.grade_level_name}</TableCell>
                                            <TableCell>{a.branch_name}</TableCell>
                                            <TableCell className="tabular-nums">{a.weekly_periods ?? '—'}</TableCell>
                                            <TableCell>
                                                <Badge variant="secondary">{a.assignment_role}</Badge>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
