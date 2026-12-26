import { Head, useForm } from '@inertiajs/react';
import { Bell, Briefcase, Camera, Mail, MapPin, Phone, Save, User, Users } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { OfficialPhotoUploadModal } from '@/components/shared/official-photo-upload-modal';
import { PageHeader } from '@/components/shared/page-header';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { ChildSwitcherBar } from './components/child-switcher-bar';
import type { ParentPortalBaseProps } from './types';
import { getInitials, pickLocale, withChildQuery } from './types';

type NotificationPreferences = {
    digest_enabled: boolean;
    attendance_alerts: boolean;
    homework_alerts: boolean;
    exam_alerts: boolean;
    result_alerts: boolean;
};

type Props = ParentPortalBaseProps & {
    preferences: NotificationPreferences;
};

export default function ParentProfilePage({
    guardian,
    children,
    selectedChild,
    selected_child_id,
    preferences,
}: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const [photoModalOpen, setPhotoModalOpen] = useState(false);

    const prefForm = useForm<NotificationPreferences>({
        digest_enabled: preferences.digest_enabled,
        attendance_alerts: preferences.attendance_alerts,
        homework_alerts: preferences.homework_alerts,
        exam_alerts: preferences.exam_alerts,
        result_alerts: preferences.result_alerts,
    });

    useBreadcrumbs([
        { title: t('portal.parent.title'), href: withChildQuery('/portal/parent', selected_child_id) },
        {
            title: t('portal.parent.profile_title'),
            href: withChildQuery('/portal/parent/profile', selected_child_id),
        },
    ]);

    const guardianName = pickLocale(isAr, guardian.full_name_en, guardian.full_name_ar);

    const handleSavePreferences = (e: FormEvent) => {
        e.preventDefault();
        prefForm.post('/portal/parent/preferences', {
            preserveScroll: true,
        });
    };

    const prefItems: Array<{ key: keyof NotificationPreferences; labelKey: string; descKey: string }> = [
        {
            key: 'digest_enabled',
            labelKey: 'portal.parent.pref_digest',
            descKey: 'portal.parent.pref_digest_desc',
        },
        {
            key: 'attendance_alerts',
            labelKey: 'portal.parent.pref_attendance',
            descKey: 'portal.parent.pref_attendance_desc',
        },
        {
            key: 'homework_alerts',
            labelKey: 'portal.parent.pref_homework',
            descKey: 'portal.parent.pref_homework_desc',
        },
        {
            key: 'exam_alerts',
            labelKey: 'portal.parent.pref_exams',
            descKey: 'portal.parent.pref_exams_desc',
        },
        {
            key: 'result_alerts',
            labelKey: 'portal.parent.pref_results',
            descKey: 'portal.parent.pref_results_desc',
        },
    ];

    return (
        <div className="space-y-6">
            <Head title={t('portal.parent.profile_title')} />

            <PageHeader
                title={t('portal.parent.profile_title')}
                description={t('portal.parent.profile_subtitle')}
            />

            <ChildSwitcherBar childrenList={children} selectedChild={selectedChild} />

            <div className="grid gap-6 lg:grid-cols-2">
                {/* Guardian Profile Details */}
                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <User className="size-4 text-primary" />
                            {t('portal.parent.guardian_info_section')}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="flex flex-wrap items-center justify-between gap-3.5">
                            <div className="flex items-center gap-3.5">
                                <UserAvatar
                                    src={guardian.photo_url}
                                    name={guardianName}
                                    size="xl"
                                    editable
                                    onClick={() => setPhotoModalOpen(true)}
                                />
                                <div className="min-w-0">
                                <h3 className="truncate text-lg font-semibold">{guardianName}</h3>
                                {guardian.occupation && (
                                    <p className="text-xs text-muted-foreground">
                                        {guardian.occupation}
                                        {guardian.workplace ? ` • ${guardian.workplace}` : ''}
                                    </p>
                                )}
                                </div>
                            </div>
                        </div>

                        <div className="space-y-2.5 border-t pt-3 text-sm">
                            {guardian.email && (
                                <div className="flex items-center gap-2.5 text-muted-foreground">
                                    <Mail className="size-4 shrink-0" />
                                    <span className="truncate">{guardian.email}</span>
                                </div>
                            )}
                            {guardian.primary_phone && (
                                <div className="flex items-center gap-2.5 text-muted-foreground">
                                    <Phone className="size-4 shrink-0" />
                                    <span dir="ltr">{guardian.primary_phone}</span>
                                    {guardian.secondary_phone && (
                                        <span dir="ltr" className="text-xs">
                                            ({guardian.secondary_phone})
                                        </span>
                                    )}
                                </div>
                            )}
                            {(guardian.occupation || guardian.workplace) && (
                                <div className="flex items-center gap-2.5 text-muted-foreground">
                                    <Briefcase className="size-4 shrink-0" />
                                    <span>{[guardian.occupation, guardian.workplace].filter(Boolean).join(' — ')}</span>
                                </div>
                            )}
                            {(guardian.address || guardian.city || guardian.country) && (
                                <div className="flex items-center gap-2.5 text-muted-foreground">
                                    <MapPin className="size-4 shrink-0" />
                                    <span>
                                        {[guardian.address, guardian.city, guardian.country]
                                            .filter(Boolean)
                                            .join(', ')}
                                    </span>
                                </div>
                            )}
                        </div>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={() => setPhotoModalOpen(true)}
                            data-test="parent-upload-own-photo-btn"
                        >
                            <Camera className="me-1.5 size-4" />
                            {isAr ? 'رفع / تغيير الصورة الشخصية' : 'Upload / Change Photo'}
                        </Button>
                    </CardContent>
                </Card>

                <OfficialPhotoUploadModal
                    open={photoModalOpen}
                    onOpenChange={setPhotoModalOpen}
                    uploadUrl="/profile/photo"
                    deleteUrl="/profile/photo"
                    currentPhotoUrl={guardian.photo_url}
                    subjectName={guardianName}
                />

                {/* Linked Children Summary */}
                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Users className="size-4 text-primary" />
                            {t('portal.parent.linked_children_section')} ({children.length})
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {children.length === 0 ? (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                {t('portal.parent.no_linked_children_title')}
                            </p>
                        ) : (
                            <div className="space-y-2.5">
                                {children.map((child) => {
                                    const name = pickLocale(isAr, child.full_name_en, child.full_name_ar);
                                    const grade = pickLocale(isAr, child.grade_level_en, child.grade_level_ar);
                                    const cls = pickLocale(isAr, child.class_name_en, child.class_name_ar);
                                    return (
                                        <div
                                            key={child.id}
                                            className="flex items-center justify-between gap-3 rounded-lg border p-3"
                                        >
                                            <div className="flex min-w-0 items-center gap-2.5">
                                                <UserAvatar src={child.photo_url} name={name} size="sm" />
                                                <div className="min-w-0">
                                                    <p className="truncate font-medium">{name}</p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {[child.student_number, grade, cls].filter(Boolean).join(' • ')}
                                                    </p>
                                                </div>
                                            </div>
                                            <div className="flex shrink-0 flex-wrap gap-1.5">
                                                {child.is_primary_contact && (
                                                    <Badge variant="default" className="text-[11px]">
                                                        {t('portal.parent.primary_contact_badge')}
                                                    </Badge>
                                                )}
                                                {child.can_view_financial && (
                                                    <Badge variant="outline" className="text-[11px]">
                                                        {t('portal.parent.financial_access_badge')}
                                                    </Badge>
                                                )}
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* Notification Preferences */}
            <Card>
                <CardHeader className="pb-3">
                    <CardTitle className="flex items-center gap-2 text-base">
                        <Bell className="size-4 text-primary" />
                        {t('portal.parent.notification_preferences_section')}
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <form onSubmit={handleSavePreferences} className="space-y-4">
                        <div className="divide-y rounded-lg border">
                            {prefItems.map((item) => (
                                <div
                                    key={item.key}
                                    className="flex items-center justify-between gap-4 p-3.5"
                                >
                                    <div className="space-y-0.5">
                                        <Label htmlFor={`pref-${item.key}`} className="font-medium">
                                            {t(item.labelKey)}
                                        </Label>
                                        <p className="text-xs text-muted-foreground">{t(item.descKey)}</p>
                                    </div>
                                    <Switch
                                        id={`pref-${item.key}`}
                                        checked={prefForm.data[item.key]}
                                        onCheckedChange={(checked) => prefForm.setData(item.key, checked)}
                                    />
                                </div>
                            ))}
                        </div>

                        <div className="flex justify-end">
                            <Button type="submit" disabled={prefForm.processing}>
                                <Save className="me-1.5 size-4" />
                                {t('portal.parent.save_preferences_btn')}
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    );
}
