import { Head, useForm } from '@inertiajs/react';
import { Bell, Save, User } from 'lucide-react';
import type { FormEvent } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import type { TranslationKey } from '@/i18n/en';
import { useLocale } from '@/lib/i18n';
import type { StudentProfile } from './types';
import { formatShortDate, pickLocale } from './types';

type NotificationPreferences = {
    digest_enabled: boolean;
    attendance_alerts: boolean;
    homework_alerts: boolean;
    exam_alerts: boolean;
    result_alerts: boolean;
};

type Props = {
    student: StudentProfile;
    preferences: NotificationPreferences;
};

export default function StudentProfilePage({ student, preferences }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';

    const form = useForm<NotificationPreferences>({
        digest_enabled: preferences.digest_enabled,
        attendance_alerts: preferences.attendance_alerts,
        homework_alerts: preferences.homework_alerts,
        exam_alerts: preferences.exam_alerts,
        result_alerts: preferences.result_alerts,
    });

    useBreadcrumbs([
        { title: t('student_portal.title'), href: '/portal/student' },
        { title: t('student_portal.profile_title'), href: '/portal/student/profile' },
    ]);

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/portal/student/preferences', {
            preserveScroll: true,
        });
    };

    const prefItems: Array<{
        key: keyof NotificationPreferences;
        labelKey: TranslationKey;
        descKey: TranslationKey;
    }> = [
        { key: 'digest_enabled', labelKey: 'student_portal.pref_digest', descKey: 'student_portal.pref_digest_desc' },
        {
            key: 'attendance_alerts',
            labelKey: 'student_portal.pref_attendance',
            descKey: 'student_portal.pref_attendance_desc',
        },
        {
            key: 'homework_alerts',
            labelKey: 'student_portal.pref_homework',
            descKey: 'student_portal.pref_homework_desc',
        },
        { key: 'exam_alerts', labelKey: 'student_portal.pref_exams', descKey: 'student_portal.pref_exams_desc' },
        { key: 'result_alerts', labelKey: 'student_portal.pref_results', descKey: 'student_portal.pref_results_desc' },
    ];

    return (
        <div className="space-y-6">
            <Head title={t('student_portal.profile_title')} />

            <PageHeader
                title={t('student_portal.profile_title')}
                description={t('student_portal.profile_subtitle')}
            />

            <div className="grid gap-6 lg:grid-cols-2">
                {/* Read-only Student Profile */}
                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <User className="size-4 text-primary" />
                            {t('student_portal.personal_info')}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="flex items-center gap-4 border-b pb-4">
                            <UserAvatar
                                src={student.photo_url}
                                name={pickLocale(isAr, student.full_name_en, student.full_name_ar)}
                                size="xl"
                                shape="square"
                            />
                            <div>
                                <p className="text-base font-semibold">
                                    {pickLocale(isAr, student.full_name_en, student.full_name_ar)}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {isAr
                                        ? 'الصورة الشخصية الرسمية — يتم تحديثها بواسطة ولي الأمر أو إدارة المدرسة فقط.'
                                        : 'Official portrait photo — updated only by your parent or school administration.'}
                                </p>
                            </div>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                        <div>
                            <p className="text-xs text-muted-foreground">{t('student_portal.full_name')}</p>
                            <p className="mt-0.5 font-medium">
                                {pickLocale(isAr, student.full_name_en, student.full_name_ar)}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">{t('student_portal.student_number')}</p>
                            <p className="mt-0.5 font-mono font-medium">{student.student_number ?? '—'}</p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">{t('student_portal.academic_year')}</p>
                            <p className="mt-0.5 font-medium">
                                {pickLocale(isAr, student.academic_year_en, student.academic_year_ar) || '—'}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">{t('student_portal.stage_label')}</p>
                            <p className="mt-0.5 font-medium">
                                {pickLocale(isAr, student.stage_name_en, student.stage_name_ar) || '—'}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">{t('student_portal.grade_class')}</p>
                            <p className="mt-0.5 font-medium">
                                {[
                                    pickLocale(isAr, student.grade_level_en, student.grade_level_ar),
                                    pickLocale(isAr, student.class_name_en, student.class_name_ar),
                                ]
                                    .filter(Boolean)
                                    .join(' • ') || '—'}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">{t('student_portal.date_of_birth')}</p>
                            <p className="mt-0.5 font-medium">{formatShortDate(student.date_of_birth, locale)}</p>
                        </div>
                        </div>
                    </CardContent>
                </Card>

                {/* Notification Preferences Form */}
                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Bell className="size-4 text-primary" />
                            {t('student_portal.notification_preferences')}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleSubmit} className="space-y-4">
                            <div className="space-y-3">
                                {prefItems.map((item) => (
                                    <div key={item.key} className="flex items-start gap-3 rounded-lg border p-3">
                                        <Checkbox
                                            id={item.key}
                                            checked={form.data[item.key]}
                                            onCheckedChange={(checked) => form.setData(item.key, Boolean(checked))}
                                            className="mt-0.5"
                                        />
                                        <div className="space-y-0.5">
                                            <Label htmlFor={item.key} className="cursor-pointer font-medium">
                                                {t(item.labelKey)}
                                            </Label>
                                            <p className="text-xs text-muted-foreground">{t(item.descKey)}</p>
                                        </div>
                                    </div>
                                ))}
                            </div>

                            <Button type="submit" disabled={form.processing}>
                                <Save className="me-1.5 size-4" />
                                {t('student_portal.save_preferences')}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}
