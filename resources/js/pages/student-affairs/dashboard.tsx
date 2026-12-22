import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    BookOpen,
    Calendar,
    ClipboardList,
    DoorOpen,
    FileSpreadsheet,
    FileText,
    FolderTree,
    GitBranch,
    GraduationCap,
    ListChecks,
    Scale,
    Settings,
    ShieldAlert,
    UserPlus,
    Users,
} from 'lucide-react';
import { PageHeader } from '@/components/shared/page-header';
import { StatCard } from '@/components/shared/stat-card';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type Props = {
    metrics: {
        total_students: number;
        active_students: number;
        open_cases: number;
        unresolved_incidents: number;
        pending_discipline: number;
        pending_summons: number;
        upcoming_meetings: number;
        pending_requests: number;
        issued_certificates: number;
        pending_transfers: number;
        pending_withdrawals: number;
    };
};

export default function StudentAffairsDashboard({ metrics }: Props) {
    const { locale, t, formatNumber } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: t('sa.section'), href: '/student-affairs/dashboard' },
        { title: t('sa.dashboard.title'), href: '/student-affairs/dashboard' },
    ]);

    const hubActions = [
        { href: '/apply?internal=1', icon: UserPlus, title: isAr ? 'تسجيل طالب وولي أمر جديد' : 'Register New Student & Guardian', desc: isAr ? 'إنشاء ملف طالب كامل مع ولي الأمر والمستندات' : 'Full student registration with guardian & documents' },
        { href: '/students/applications', icon: ListChecks, title: isAr ? 'طلبات الالتحاق' : 'Admission Applications', desc: isAr ? 'مراجعة وقبول الطلبات وإصدار الرقم الطلابي' : 'Review applications, accept & generate Student IDs' },
        { href: '/students/class-distribution', icon: Users, title: isAr ? 'توزيع الفصول وتصدير Excel' : 'Class Distribution & Excel Export', desc: isAr ? 'توزيع الطلاب المقبولين على الفصول والقاعات' : 'Create grade classes, distribute students & export sheets' },
        { href: '/students', icon: GraduationCap, title: isAr ? 'دليل الطلاب' : 'Student Directory', desc: isAr ? 'بحث فوري والاطلاع على ملفات الطلاب' : 'Instant search and view student profiles' },
        { href: '/students/guardians', icon: Users, title: isAr ? 'دليل أولياء الأمور' : 'Parent / Guardian Directory', desc: isAr ? 'إدارة بيانات أولياء الأمور وربطهم بالأبناء' : 'Manage guardian records and family links' },
        { href: '/student-affairs/behavior-hub', icon: ShieldAlert, title: isAr ? 'الوقائع السلوكية والتأديب والاستدعاء' : 'Behavioral Incidents, Discipline & Summonses', desc: isAr ? 'صفحة موحدة للوقائع والإجراءات واستدعاء أولياء الأمور' : 'Unified incidents, linked disciplinary actions & summons tracking' },
        { href: '/student-affairs/parent-days', icon: Calendar, title: isAr ? 'يوم أولياء الأمور (Parent Day)' : 'Parent Day & Teacher Slot Booking', desc: isAr ? 'إشعارات البريد الإلكتروني وحجز مواعيد المعلمين' : 'Schedule Parent Day, email parents & book teacher slots' },
        { href: '/student-affairs/transfer-cases', icon: GitBranch, title: isAr ? 'طلبات التحويل الإداري' : 'Administrative Transfers', desc: isAr ? 'متابعة التحويلات الداخلية والخارجية' : 'Track internal and outgoing school transfers' },
        { href: '/student-affairs/withdrawal-cases', icon: DoorOpen, title: isAr ? 'حالات الانسحاب وإخلاء الطرف' : 'Withdrawals & Clearance', desc: isAr ? 'إجراءات الانسحاب وإصدار شهادة حسن السير والسلوك' : 'Manage student withdrawals and clearance checklists' },
        { href: '/student-affairs/cases', icon: FolderTree, title: t('navigation.sa_cases'), desc: isAr ? 'متابعة حالات شؤون الطلاب' : 'Student affairs follow-up cases' },
        { href: '/student-affairs/notes', icon: BookOpen, title: t('navigation.sa_notes'), desc: isAr ? 'ملاحظات شؤون الطلاب المصنفة' : 'Categorized internal student affairs notes' },
        { href: '/student-affairs/requests', icon: ClipboardList, title: t('navigation.sa_requests'), desc: isAr ? 'طلبات أولياء الأمور والطلاب' : 'Guardian and student administrative requests' },
        { href: '/student-affairs/certificates', icon: FileText, title: t('navigation.sa_certificates'), desc: isAr ? 'الشهادات والخطابات الرسمية' : 'Enrollment & good-conduct certificates' },
        { href: '/student-affairs/reports', icon: FileSpreadsheet, title: t('navigation.sa_reports'), desc: isAr ? 'تقارير الوقائع والاستدعاءات والإجراءات' : 'Behavioral, summons & disciplinary reports' },
        { href: '/students/applications/settings', icon: Settings, title: isAr ? 'إعدادات استمارة التقديم والأنظمة' : 'Admission Form & Systems Settings', desc: isAr ? 'الأنظمة التعليمية والصفوف المفتوحة والمستندات والإقرارات' : 'Educational systems, open grades, documents & consents' },
        { href: '/student-affairs/settings', icon: Settings, title: t('navigation.sa_settings'), desc: isAr ? 'إعدادات شؤون الطلاب' : 'Student Affairs workflow settings' },
    ];

    return (
        <>
            <Head title={t('sa.dashboard.title')} />
            <PageHeader
                title={t('sa.dashboard.title')}
                description={isAr ? 'المركز الموحّد لإدارة شؤون الطلاب والقبول وتوزيع الفصول والسلوك ويوم أولياء الأمور.' : 'Unified hub for Student Affairs, Registration, Admissions, Class Distribution, Behavior, and Parent Day.'}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Button asChild size="sm">
                            <Link href="/apply?internal=1">
                                <UserPlus className="me-1.5 h-4 w-4" />
                                {isAr ? 'تسجيل طالب جديد' : 'Register Student'}
                            </Link>
                        </Button>
                        <Button asChild size="sm" variant="outline">
                            <Link href="/student-affairs/behavior-hub">
                                <ShieldAlert className="me-1.5 h-4 w-4" />
                                {isAr ? 'الوقائع والاستدعاءات' : 'Behavior & Summons'}
                            </Link>
                        </Button>
                        <Button asChild size="sm" variant="outline">
                            <Link href="/student-affairs/parent-days">
                                <Calendar className="me-1.5 h-4 w-4" />
                                {isAr ? 'يوم أولياء الأمور' : 'Parent Day'}
                            </Link>
                        </Button>
                    </div>
                }
            />

            <div className="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label={t('students.dashboard.total_students')} value={formatNumber(metrics.total_students)} icon={Users} />
                <StatCard label={t('students.dashboard.active_students')} value={formatNumber(metrics.active_students)} icon={GraduationCap} />
                <StatCard label={t('navigation.sa_incidents')} value={formatNumber(metrics.unresolved_incidents)} icon={ShieldAlert} />
                <StatCard label={t('navigation.sa_discipline')} value={formatNumber(metrics.pending_discipline)} icon={Scale} />
                <StatCard label={t('navigation.sa_summons')} value={formatNumber(metrics.pending_summons)} icon={AlertTriangle} />
                <StatCard label={t('navigation.sa_cases')} value={formatNumber(metrics.open_cases)} icon={FolderTree} />
                <StatCard label={t('navigation.sa_requests')} value={formatNumber(metrics.pending_requests)} icon={ClipboardList} />
                <StatCard label={t('navigation.sa_certificates')} value={formatNumber(metrics.issued_certificates)} icon={FileText} />
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>{isAr ? 'أقسام ووظائف شؤون الطلاب' : 'Student Affairs Functions & Modules'}</CardTitle>
                </CardHeader>
                <CardContent className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    {hubActions.map((item) => {
                        const Icon = item.icon;
                        return (
                            <Link
                                key={item.href}
                                href={item.href}
                                className="flex flex-col gap-1.5 rounded-xl border bg-card p-4 transition hover:border-primary/50 hover:bg-muted/30"
                            >
                                <div className="flex items-center gap-2 font-semibold text-sm">
                                    <Icon className="h-4 w-4 text-primary" />
                                    <span>{item.title}</span>
                                </div>
                                <p className="text-xs text-muted-foreground">{item.desc}</p>
                            </Link>
                        );
                    })}
                </CardContent>
            </Card>
        </>
    );
}
