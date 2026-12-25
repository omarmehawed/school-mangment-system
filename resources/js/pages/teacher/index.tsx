import { Head, router } from '@inertiajs/react';
import {
    Calendar,
    FileText,
    LayoutDashboard,
    School,
    StickyNote,
    UserCheck,
    UserCog,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useCallback } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { ClassesTab } from './components/classes-tab';
import { DashboardTab } from './components/dashboard-tab';
import { NotesTab } from './components/notes-tab';
import { ProfileTab } from './components/profile-tab';
import { ReferralsTab } from './components/referrals-tab';
import { RequestsTab } from './components/requests-tab';
import { ScheduleTab } from './components/schedule-tab';
import { StudentsTab } from './components/students-tab';
import type { TeacherPortalPageProps, TeacherTab } from './types';

type TabDefinition = {
    id: TeacherTab;
    labelKey: string;
    icon: LucideIcon;
};

const TABS: TabDefinition[] = [
    { id: 'dashboard', labelKey: 'teacher_portal.tab_dashboard', icon: LayoutDashboard },
    { id: 'schedule', labelKey: 'teacher_portal.tab_schedule', icon: Calendar },
    { id: 'classes', labelKey: 'teacher_portal.tab_classes', icon: School },
    { id: 'students', labelKey: 'teacher_portal.tab_students', icon: Users },
    { id: 'notes', labelKey: 'teacher_portal.tab_notes', icon: StickyNote },
    { id: 'referrals', labelKey: 'teacher_portal.tab_referrals', icon: UserCheck },
    { id: 'requests', labelKey: 'teacher_portal.tab_requests', icon: FileText },
    { id: 'profile', labelKey: 'teacher_portal.tab_profile', icon: UserCog },
];

export default function TeacherPortalIndex({
    active_tab,
    filters,
    teacher,
    summary,
    quick_links,
    today_sessions,
    schedule,
    classes,
    students,
    notes,
    referrals,
    requests,
    upcoming_exams,
    preferences,
    options,
    selected_student_profile,
}: TeacherPortalPageProps) {
    const { t } = useLocale();

    useBreadcrumbs([{ title: t('teacher_portal.title'), href: '/teacher' }]);

    const navigateWorkspace = useCallback(
        (params: Record<string, string | number | null | undefined>) => {
            const clean: Record<string, string | number> = {};
            for (const [key, value] of Object.entries(params)) {
                if (value !== null && value !== undefined && value !== '') {
                    clean[key] = value;
                }
            }

            router.get('/teacher', clean, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            });
        },
        [],
    );

    const handleTabChange = (tab: TeacherTab) => {
        navigateWorkspace({ tab });
    };

    return (
        <>
            <Head title={t('teacher_portal.title')} />

            <div className="space-y-6">
                <PageHeader
                    title={t('teacher_portal.title')}
                    description={t('teacher_portal.subtitle')}
                    badge={
                        teacher.teacher_code ? (
                            <Badge variant="outline" className="font-mono">
                                {teacher.teacher_code}
                            </Badge>
                        ) : undefined
                    }
                />

                <div className="flex flex-wrap gap-1.5 border-b pb-3">
                    {TABS.map((tab) => {
                        const Icon = tab.icon;
                        const active = active_tab === tab.id;

                        return (
                            <button
                                key={tab.id}
                                type="button"
                                onClick={() => handleTabChange(tab.id)}
                                className={cn(
                                    'inline-flex items-center gap-2 rounded-md px-3 py-1.5 text-sm font-medium transition-colors',
                                    active
                                        ? 'bg-primary text-primary-foreground shadow-xs'
                                        : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                                )}
                            >
                                <Icon className="size-4" />
                                <span>{t(tab.labelKey)}</span>
                            </button>
                        );
                    })}
                </div>

                {active_tab === 'dashboard' && (
                    <DashboardTab
                        summary={summary}
                        todaySessions={today_sessions}
                        upcomingExams={upcoming_exams}
                        quickLinks={quick_links}
                    />
                )}

                {active_tab === 'schedule' && <ScheduleTab schedule={schedule} />}

                {active_tab === 'classes' && <ClassesTab classes={classes} />}

                {active_tab === 'students' && (
                    <StudentsTab
                        students={students}
                        classes={options.classes}
                        search={filters.search}
                        selectedClassId={filters.school_class_id}
                        initialSelectedProfile={selected_student_profile}
                        onSearchChange={(value) =>
                            navigateWorkspace({
                                tab: 'students',
                                search: value,
                                school_class_id: filters.school_class_id,
                            })
                        }
                        onClassFilterChange={(classId) =>
                            navigateWorkspace({
                                tab: 'students',
                                search: filters.search,
                                school_class_id: classId,
                            })
                        }
                        onPageChange={(page) =>
                            navigateWorkspace({
                                tab: 'students',
                                search: filters.search,
                                school_class_id: filters.school_class_id,
                                students_page: page,
                            })
                        }
                    />
                )}

                {active_tab === 'notes' && (
                    <NotesTab
                        notes={notes}
                        students={students.data}
                        classes={options.classes}
                        subjects={options.subjects}
                        categories={options.note_categories}
                        visibilities={options.note_visibilities}
                        search={filters.search}
                        selectedCategory={filters.category}
                        onSearchChange={(value) =>
                            navigateWorkspace({
                                tab: 'notes',
                                search: value,
                                category: filters.category,
                            })
                        }
                        onCategoryFilterChange={(category) =>
                            navigateWorkspace({
                                tab: 'notes',
                                search: filters.search,
                                category,
                            })
                        }
                        onPageChange={(page) =>
                            navigateWorkspace({
                                tab: 'notes',
                                search: filters.search,
                                category: filters.category,
                                notes_page: page,
                            })
                        }
                    />
                )}

                {active_tab === 'referrals' && (
                    <ReferralsTab
                        referrals={referrals}
                        students={students.data}
                        classes={options.classes}
                        subjects={options.subjects}
                        targets={options.referral_targets}
                        statuses={options.referral_statuses}
                        priorities={options.priorities}
                        search={filters.search}
                        selectedStatus={filters.status}
                        onSearchChange={(value) =>
                            navigateWorkspace({
                                tab: 'referrals',
                                search: value,
                                status: filters.status,
                            })
                        }
                        onStatusFilterChange={(status) =>
                            navigateWorkspace({
                                tab: 'referrals',
                                search: filters.search,
                                status,
                            })
                        }
                        onPageChange={(page) =>
                            navigateWorkspace({
                                tab: 'referrals',
                                search: filters.search,
                                status: filters.status,
                                referrals_page: page,
                            })
                        }
                    />
                )}

                {active_tab === 'requests' && (
                    <RequestsTab
                        requests={requests}
                        branches={options.branches}
                        categories={options.request_categories}
                        statuses={options.request_statuses}
                        priorities={options.priorities}
                        search={filters.search}
                        selectedCategory={filters.category}
                        selectedStatus={filters.status}
                        onSearchChange={(value) =>
                            navigateWorkspace({
                                tab: 'requests',
                                search: value,
                                category: filters.category,
                                status: filters.status,
                            })
                        }
                        onCategoryFilterChange={(category) =>
                            navigateWorkspace({
                                tab: 'requests',
                                search: filters.search,
                                category,
                                status: filters.status,
                            })
                        }
                        onStatusFilterChange={(status) =>
                            navigateWorkspace({
                                tab: 'requests',
                                search: filters.search,
                                category: filters.category,
                                status,
                            })
                        }
                        onPageChange={(page) =>
                            navigateWorkspace({
                                tab: 'requests',
                                search: filters.search,
                                category: filters.category,
                                status: filters.status,
                                requests_page: page,
                            })
                        }
                    />
                )}

                {active_tab === 'profile' && (
                    <ProfileTab teacher={teacher} preferences={preferences} branches={options.branches} />
                )}
            </div>
        </>
    );
}
