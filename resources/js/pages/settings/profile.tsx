import { Form, Head, usePage } from '@inertiajs/react';
import {
    Briefcase,
    Calendar,
    CheckCircle2,
    Globe,
    GraduationCap,
    KeyRound,
    Laptop,
    Link2,
    Mail,
    Monitor,
    Phone,
    Shield,
    ShieldCheck,
    Smartphone,
    Tablet,
    User as UserIcon,
    Users,
} from 'lucide-react';
import { useRef, useState } from 'react';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { OfficialPhotoUploadModal } from '@/components/shared/official-photo-upload-modal';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useInitials } from '@/hooks/use-initials';
import { useLocale } from '@/lib/i18n';
import { edit as editProfile } from '@/routes/profile';
import type { AccountSummary, ActiveSession, Auth } from '@/types';

type ProfileTab = 'overview' | 'security' | 'links';

type PageProps = {
    auth: Auth;
    account: AccountSummary;
    sessions: ActiveSession[];
    passwordRules?: string;
};

function formatDateTime(iso: string | null | undefined, locale: string): string {
    if (!iso) {
        return '—';
    }
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) {
        return '—';
    }
    return new Intl.DateTimeFormat(locale === 'ar' ? 'ar-EG' : 'en-US', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(date);
}

function DeviceIcon({ device }: { device: string }) {
    const lower = device.toLowerCase();
    if (lower.includes('mobile')) {
        return <Smartphone className="h-4 w-4 text-muted-foreground" />;
    }
    if (lower.includes('tablet')) {
        return <Tablet className="h-4 w-4 text-muted-foreground" />;
    }
    return <Monitor className="h-4 w-4 text-muted-foreground" />;
}

export default function Profile() {
    const { auth, account: propAccount, sessions = [], passwordRules } = usePage<PageProps>().props;
    const { locale, t } = useLocale();
    const isAr = locale === 'ar';
    const [activeTab, setActiveTab] = useState<ProfileTab>('overview');
    const [photoModalOpen, setPhotoModalOpen] = useState(false);
    const passwordInput = useRef<HTMLInputElement>(null);
    const currentPasswordInput = useRef<HTMLInputElement>(null);

    const account: AccountSummary = propAccount ?? auth.account ?? {
        full_name: auth.user.name,
        email: auth.user.email,
        username: auth.user.username,
        phone: auth.user.phone ?? null,
        status: auth.user.status,
        avatar_url: auth.user.avatar ?? null,
        account_number: auth.user.username,
        role_type: auth.is_school_administrator ? 'administrator' : 'staff',
        role_label: auth.roles?.[0] ?? 'User',
        role_names: auth.roles ?? [],
        grade_name: null,
        class_name: null,
        student_class_label: null,
        job_title: null,
        department_name: null,
        linked_children_count: null,
        last_login_at: auth.user.last_login_at ?? null,
        created_at: auth.user.created_at ?? null,
        profile_url: '/settings/profile',
    };

    useBreadcrumbs([{ title: t('profile.my_profile'), href: editProfile() }]);

    const tabs: { id: ProfileTab; label: string; icon: typeof UserIcon }[] = [
        { id: 'overview', label: t('profile.tab_overview'), icon: UserIcon },
        { id: 'security', label: t('profile.tab_security'), icon: Shield },
        { id: 'links', label: t('profile.tab_links'), icon: Link2 },
    ];

    const hasMoreThanSevenSessions = sessions.length > 7;

    return (
        <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={t('profile.my_profile')} />

            {/* Prominent Profile Header Card */}
            <Card className="overflow-hidden border-border/80 bg-white shadow-xs" data-test="profile-header-card">
                <div className="h-20 bg-gradient-to-r from-primary/15 via-primary/8 to-transparent" />
                <CardContent className="-mt-10 pb-6">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-end">
                            <UserAvatar
                                src={account.avatar_url ?? auth.user.avatar}
                                name={account.full_name}
                                size="2xl"
                                shape="square"
                                editable={account.role_type !== 'student'}
                                onClick={account.role_type !== 'student' ? () => setPhotoModalOpen(true) : undefined}
                                className="border-4 border-white shadow-sm"
                                ariaLabel={isAr ? 'رفع صورة شخصية' : 'Upload profile photo'}
                            />

                            <div className="space-y-1.5 pt-1">
                                <div className="flex flex-wrap items-center gap-2">
                                    <h1 className="text-2xl font-bold tracking-tight text-foreground">
                                        {account.full_name}
                                    </h1>
                                    <Badge variant="secondary" className="gap-1 font-medium">
                                        <ShieldCheck className="h-3.5 w-3.5" />
                                        {account.role_label}
                                    </Badge>
                                </div>

                                <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted-foreground">
                                    {account.email ? (
                                        <span className="inline-flex items-center gap-1.5" dir="ltr">
                                            <Mail className="h-3.5 w-3.5" />
                                            {account.email}
                                        </span>
                                    ) : null}
                                    {account.account_number ? (
                                        <span className="inline-flex items-center gap-1.5" dir="ltr">
                                            <KeyRound className="h-3.5 w-3.5" />
                                            {account.account_number}
                                        </span>
                                    ) : null}
                                    {account.student_class_label ? (
                                        <span className="inline-flex items-center gap-1.5">
                                            <GraduationCap className="h-3.5 w-3.5" />
                                            {account.student_class_label}
                                        </span>
                                    ) : null}
                                    {account.job_title ? (
                                        <span className="inline-flex items-center gap-1.5">
                                            <Briefcase className="h-3.5 w-3.5" />
                                            {account.job_title}
                                            {account.department_name ? ` · ${account.department_name}` : ''}
                                        </span>
                                    ) : null}
                                </div>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            {account.role_type !== 'student' && (
                <OfficialPhotoUploadModal
                    open={photoModalOpen}
                    onOpenChange={setPhotoModalOpen}
                    uploadUrl="/profile/photo"
                    deleteUrl="/profile/photo"
                    currentPhotoUrl={account.avatar_url ?? auth.user.avatar}
                    subjectName={account.full_name}
                    canOverrideOffWhite={auth.is_school_administrator}
                />
            )}

            {/* Section Tabs */}
            <div className="flex items-center gap-2 border-b border-border pb-0" role="tablist" aria-label={t('profile.my_profile')}>
                {tabs.map((tab) => {
                    const Icon = tab.icon;
                    const isActive = activeTab === tab.id;
                    return (
                        <button
                            key={tab.id}
                            type="button"
                            role="tab"
                            aria-selected={isActive}
                            onClick={() => setActiveTab(tab.id)}
                            data-test={`profile-tab-${tab.id}`}
                            className={`inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-medium transition-colors ${
                                isActive
                                    ? 'border-primary text-primary'
                                    : 'border-transparent text-muted-foreground hover:border-border hover:text-foreground'
                            }`}
                        >
                            <Icon className="h-4 w-4" />
                            <span>{tab.label}</span>
                        </button>
                    );
                })}
            </div>

            {/* A. Overview */}
            {activeTab === 'overview' && (
                <div className="grid gap-6 md:grid-cols-2" data-test="profile-section-overview">
                    <Card className="bg-white">
                        <CardHeader>
                            <CardTitle className="text-base">{t('profile.account_details')}</CardTitle>
                            <CardDescription>{t('profile.account_details_desc')}</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 text-sm">
                            <div className="flex items-center justify-between gap-4 border-b border-border/60 pb-3">
                                <span className="text-muted-foreground">{t('users.name')}</span>
                                <span className="font-medium text-foreground">{account.full_name}</span>
                            </div>
                            <div className="flex items-center justify-between gap-4 border-b border-border/60 pb-3">
                                <span className="text-muted-foreground">{t('auth.email_address')}</span>
                                <span className="font-medium text-foreground" dir="ltr">
                                    {account.email || '—'}
                                </span>
                            </div>
                            <div className="flex items-center justify-between gap-4 border-b border-border/60 pb-3">
                                <span className="text-muted-foreground">{t('profile.account_identifier')}</span>
                                <span className="font-medium text-foreground" dir="ltr">
                                    {account.account_number || account.username}
                                </span>
                            </div>
                            <div className="flex items-center justify-between gap-4 border-b border-border/60 pb-3">
                                <span className="text-muted-foreground">{t('profile.phone')}</span>
                                <span className="inline-flex items-center gap-1.5 font-medium text-foreground" dir="ltr">
                                    <Phone className="h-3.5 w-3.5 text-muted-foreground" />
                                    {account.phone || '—'}
                                </span>
                            </div>
                            <div className="flex items-center justify-between gap-4">
                                <span className="text-muted-foreground">{t('profile.current_role')}</span>
                                <Badge variant="outline">{account.role_label}</Badge>
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="bg-white">
                        <CardHeader>
                            <CardTitle className="text-base">{t('profile.workspace_details')}</CardTitle>
                            <CardDescription>{t('profile.workspace_details_desc')}</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 text-sm">
                            {account.role_type === 'student' && (
                                <>
                                    <div className="flex items-center justify-between gap-4 border-b border-border/60 pb-3">
                                        <span className="text-muted-foreground">{t('profile.student_number')}</span>
                                        <span className="font-medium text-foreground" dir="ltr">
                                            {account.account_number || '—'}
                                        </span>
                                    </div>
                                    <div className="flex items-center justify-between gap-4 border-b border-border/60 pb-3">
                                        <span className="text-muted-foreground">{t('profile.grade_class')}</span>
                                        <span className="font-medium text-foreground">
                                            {account.student_class_label || '—'}
                                        </span>
                                    </div>
                                </>
                            )}

                            {account.role_type === 'parent' && (
                                <div className="flex items-center justify-between gap-4 border-b border-border/60 pb-3">
                                    <span className="inline-flex items-center gap-1.5 text-muted-foreground">
                                        <Users className="h-3.5 w-3.5" />
                                        {t('profile.linked_children')}
                                    </span>
                                    <span className="font-medium text-foreground">
                                        {account.linked_children_count ?? 0}
                                    </span>
                                </div>
                            )}

                            {(account.role_type === 'teacher' || account.role_type === 'administrator' || account.role_type === 'staff') && (
                                <>
                                    {account.job_title ? (
                                        <div className="flex items-center justify-between gap-4 border-b border-border/60 pb-3">
                                            <span className="text-muted-foreground">{t('profile.job_title')}</span>
                                            <span className="font-medium text-foreground">{account.job_title}</span>
                                        </div>
                                    ) : null}
                                    {account.department_name ? (
                                        <div className="flex items-center justify-between gap-4 border-b border-border/60 pb-3">
                                            <span className="text-muted-foreground">{t('profile.department')}</span>
                                            <span className="font-medium text-foreground">{account.department_name}</span>
                                        </div>
                                    ) : null}
                                </>
                            )}

                            <div className="flex items-center justify-between gap-4 border-b border-border/60 pb-3">
                                <span className="inline-flex items-center gap-1.5 text-muted-foreground">
                                    <Calendar className="h-3.5 w-3.5" />
                                    {t('profile.last_login')}
                                </span>
                                <span className="font-medium text-foreground">
                                    {formatDateTime(account.last_login_at, locale)}
                                </span>
                            </div>
                            <div className="flex items-center justify-between gap-4">
                                <span className="inline-flex items-center gap-1.5 text-muted-foreground">
                                    <Calendar className="h-3.5 w-3.5" />
                                    {t('profile.member_since')}
                                </span>
                                <span className="font-medium text-foreground">
                                    {formatDateTime(account.created_at, locale)}
                                </span>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            )}

            {/* B. Security */}
            {activeTab === 'security' && (
                <div className="grid gap-6 lg:grid-cols-2" data-test="profile-section-security">
                    {/* Change Password */}
                    <Card className="bg-white">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <KeyRound className="h-4 w-4 text-primary" />
                                {t('profile.change_password')}
                            </CardTitle>
                            <CardDescription>{t('profile.change_password_desc')}</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <Form
                                {...SecurityController.update.form()}
                                options={{ preserveScroll: true }}
                                resetOnError={['password', 'password_confirmation', 'current_password']}
                                resetOnSuccess
                                onError={(errors) => {
                                    if (errors.password) {
                                        passwordInput.current?.focus();
                                    }
                                    if (errors.current_password) {
                                        currentPasswordInput.current?.focus();
                                    }
                                }}
                                className="space-y-4"
                            >
                                {({ errors, processing, recentlySuccessful }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="current_password">{t('profile.current_password')}</Label>
                                            <PasswordInput
                                                id="current_password"
                                                ref={currentPasswordInput}
                                                name="current_password"
                                                autoComplete="current-password"
                                                required
                                            />
                                            <InputError message={errors.current_password} />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="password">{t('profile.new_password')}</Label>
                                            <PasswordInput
                                                id="password"
                                                ref={passwordInput}
                                                name="password"
                                                autoComplete="new-password"
                                                passwordrules={passwordRules}
                                                required
                                            />
                                            <InputError message={errors.password} />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="password_confirmation">{t('profile.confirm_new_password')}</Label>
                                            <PasswordInput
                                                id="password_confirmation"
                                                name="password_confirmation"
                                                autoComplete="new-password"
                                                required
                                            />
                                            <InputError message={errors.password_confirmation} />
                                        </div>

                                        <div className="flex items-center gap-3 pt-2">
                                            <Button disabled={processing} data-test="profile-update-password-button">
                                                {t('profile.update_password')}
                                            </Button>
                                            {recentlySuccessful && (
                                                <span className="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700">
                                                    <CheckCircle2 className="h-4 w-4" />
                                                    {t('profile.password_updated')}
                                                </span>
                                            )}
                                        </div>
                                    </>
                                )}
                            </Form>
                        </CardContent>
                    </Card>

                    {/* Logged-in Devices / Active Sessions */}
                    <Card className="bg-white">
                        <CardHeader>
                            <div className="flex items-center justify-between gap-2">
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <Laptop className="h-4 w-4 text-primary" />
                                    {t('profile.active_sessions')}
                                </CardTitle>
                                <Badge variant="outline" className="text-xs">
                                    {sessions.length}
                                </Badge>
                            </div>
                            <CardDescription>{t('profile.active_sessions_desc')}</CardDescription>
                        </CardHeader>
                        <CardContent>
                            {sessions.length === 0 ? (
                                <p className="py-6 text-center text-sm text-muted-foreground">
                                    {t('profile.no_active_sessions')}
                                </p>
                            ) : (
                                <div
                                    className={
                                        hasMoreThanSevenSessions
                                            ? 'max-h-[462px] space-y-2.5 overflow-y-auto pe-1'
                                            : 'space-y-2.5'
                                    }
                                    data-test="profile-sessions-list"
                                >
                                    {sessions.map((session) => (
                                        <div
                                            key={session.id}
                                            className="flex items-start justify-between gap-3 rounded-lg border border-border/70 bg-muted/20 p-3"
                                            data-test="profile-session-item"
                                        >
                                            <div className="flex items-start gap-3 min-w-0">
                                                <div className="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-background border border-border/60">
                                                    <DeviceIcon device={session.device} />
                                                </div>
                                                <div className="min-w-0 space-y-0.5">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <span className="truncate text-sm font-medium text-foreground">
                                                            {session.browser} · {session.platform}
                                                        </span>
                                                        {session.is_current && (
                                                            <Badge className="h-5 bg-emerald-100 px-1.5 text-[10px] font-medium text-emerald-800 hover:bg-emerald-100">
                                                                {t('profile.current_session')}
                                                            </Badge>
                                                        )}
                                                    </div>
                                                    <div className="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-muted-foreground">
                                                        {session.ip_address ? (
                                                            <span className="inline-flex items-center gap-1" dir="ltr">
                                                                <Globe className="h-3 w-3" />
                                                                {session.ip_address}
                                                            </span>
                                                        ) : null}
                                                        <span>
                                                            {t('profile.last_activity')}: {formatDateTime(session.last_activity_at, locale)}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                            {hasMoreThanSevenSessions && (
                                <p className="mt-2.5 text-xs text-muted-foreground">
                                    {t('profile.sessions_scroll_hint')}
                                </p>
                            )}
                        </CardContent>
                    </Card>
                </div>
            )}

            {/* C. Links (Placeholder Section) */}
            {activeTab === 'links' && (
                <Card className="bg-white" data-test="profile-section-links">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Link2 className="h-4 w-4 text-primary" />
                            {t('profile.tab_links')}
                        </CardTitle>
                        <CardDescription>{t('profile.links_placeholder_desc')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="flex flex-col items-center justify-center rounded-lg border border-dashed border-border py-12 text-center">
                            <Link2 className="mb-3 h-8 w-8 text-muted-foreground/60" />
                            <p className="text-sm font-medium text-foreground">{t('profile.links_placeholder_title')}</p>
                            <p className="mt-1 max-w-md text-xs text-muted-foreground">
                                {t('profile.links_placeholder_note')}
                            </p>
                        </div>
                    </CardContent>
                </Card>
            )}
        </div>
    );
}
