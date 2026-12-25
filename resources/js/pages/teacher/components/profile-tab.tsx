import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/forms/form-field';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import { useLocale } from '@/lib/i18n';
import type { OptionItem, TeacherPreferences, TeacherSummary } from '../types';

type ProfileTabProps = {
    teacher: TeacherSummary;
    preferences: TeacherPreferences;
    branches: OptionItem[];
};

export function ProfileTab({ teacher, preferences, branches }: ProfileTabProps) {
    const { t } = useLocale();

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
        <div className="grid gap-6 lg:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle>{t('teacher_portal.profile_info_title')}</CardTitle>
                    <CardDescription>{t('teacher_portal.profile_info_desc')}</CardDescription>
                </CardHeader>
                <CardContent>
                    <dl className="grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt className="text-xs text-muted-foreground">{t('teacher_portal.label_name')}</dt>
                            <dd className="font-medium">{teacher.name}</dd>
                        </div>
                        <div>
                            <dt className="text-xs text-muted-foreground">{t('teacher_portal.label_email')}</dt>
                            <dd className="font-medium">{teacher.email}</dd>
                        </div>
                        <div>
                            <dt className="text-xs text-muted-foreground">
                                {t('teacher_portal.label_employee_number')}
                            </dt>
                            <dd className="font-mono">{teacher.employee_number ?? '—'}</dd>
                        </div>
                        <div>
                            <dt className="text-xs text-muted-foreground">{t('teacher_portal.label_teacher_code')}</dt>
                            <dd className="font-mono">{teacher.teacher_code ?? '—'}</dd>
                        </div>
                        <div>
                            <dt className="text-xs text-muted-foreground">{t('teacher_portal.label_job_title')}</dt>
                            <dd>{teacher.job_title ?? '—'}</dd>
                        </div>
                        <div>
                            <dt className="text-xs text-muted-foreground">
                                {t('teacher_portal.label_specialization')}
                            </dt>
                            <dd>{teacher.specialization ?? '—'}</dd>
                        </div>
                        <div>
                            <dt className="text-xs text-muted-foreground">{t('teacher_portal.label_branch')}</dt>
                            <dd>{teacher.branch_name ?? '—'}</dd>
                        </div>
                    </dl>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{t('teacher_portal.preferences_title')}</CardTitle>
                    <CardDescription>{t('teacher_portal.preferences_desc')}</CardDescription>
                </CardHeader>
                <CardContent>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <FormField
                            label={t('teacher_portal.field_default_branch')}
                            error={form.errors.default_branch_id}
                        >
                            <Select
                                value={form.data.default_branch_id || 'none'}
                                onValueChange={(value) =>
                                    form.setData('default_branch_id', value === 'none' ? '' : value)
                                }
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder={t('teacher_portal.optional_placeholder')} />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">{t('teacher_portal.optional_none')}</SelectItem>
                                    {branches.map((branch) => (
                                        <SelectItem key={branch.id} value={String(branch.id)}>
                                            {branch.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </FormField>

                        <FormField
                            label={t('teacher_portal.field_calendar_view')}
                            required
                            error={form.errors.calendar_view}
                        >
                            <Select
                                value={form.data.calendar_view}
                                onValueChange={(value) => form.setData('calendar_view', value as 'day' | 'week')}
                            >
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="week">{t('teacher_portal.calendar_view_week')}</SelectItem>
                                    <SelectItem value="day">{t('teacher_portal.calendar_view_day')}</SelectItem>
                                </SelectContent>
                            </Select>
                        </FormField>

                        <div className="flex items-center justify-between rounded-lg border p-3">
                            <div className="space-y-0.5">
                                <Label htmlFor="notification_digest">
                                    {t('teacher_portal.field_notification_digest')}
                                </Label>
                                <p className="text-xs text-muted-foreground">
                                    {t('teacher_portal.notification_digest_hint')}
                                </p>
                            </div>
                            <Switch
                                id="notification_digest"
                                checked={form.data.notification_digest}
                                onCheckedChange={(checked) => form.setData('notification_digest', checked)}
                            />
                        </div>

                        <div className="flex justify-end">
                            <Button type="submit" disabled={form.processing}>
                                {form.processing && <Spinner />}
                                {t('teacher_portal.save_preferences')}
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    );
}
