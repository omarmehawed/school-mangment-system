import { createInertiaApp, router } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import { loadLocaleMessages, type LocaleCode } from '@/i18n/messages';
import { initResponsiveMobileTables } from '@/lib/responsive-tables';
import AdministrationLayout from '@/layouts/administration/layout';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import ParentLayout from '@/layouts/parent/layout';
import SchoolSettingsLayout from '@/layouts/school-settings-layout';
import SettingsLayout from '@/layouts/settings/layout';
import StudentLayout from '@/layouts/student/layout';
import TeacherLayout from '@/layouts/teacher/layout';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

function detectInitialLocale(): LocaleCode {
    const htmlLang = document.documentElement.lang?.toLowerCase();
    if (htmlLang === 'ar') {
        return 'ar';
    }
    const appEl = document.getElementById('app');
    const rawPage = appEl?.dataset?.page;
    if (rawPage) {
        try {
            const parsed = JSON.parse(rawPage) as { props?: { locale?: string } };
            if (parsed.props?.locale === 'ar') {
                return 'ar';
            }
        } catch {
            // fallback to en
        }
    }
    return 'en';
}

// Guardrail #1: Await active locale chunk before mounting React so t() is 100% synchronous with zero key flash.
async function bootstrap() {
    const initialLocale = detectInitialLocale();
    await loadLocaleMessages(initialLocale);
    initResponsiveMobileTables();

    // Ensure any Inertia navigation that changes locale preloads that locale chunk cleanly
    router.on('before', () => {
        const currentLang = document.documentElement.lang === 'ar' ? 'ar' : 'en';
        void loadLocaleMessages(currentLang);
    });

    await createInertiaApp({
        title: (title) => (title ? `${title} - ${appName}` : appName),
        layout: (name) => {
            switch (true) {
                case name === 'welcome':
                    return null;
                case name.startsWith('auth/'):
                    return AuthLayout;
                case name === 'settings/profile':
                    return AppLayout;
                case name.startsWith('settings/'):
                    return [AppLayout, SettingsLayout];
                case name.startsWith('examinations/online/'):
                case name.startsWith('portals/student/'):
                    return [AppLayout, StudentLayout];
                case name.startsWith('teacher/'):
                    return [AppLayout, TeacherLayout];
                case name.startsWith('school-setup/'):
                    return [AppLayout, AdministrationLayout, SchoolSettingsLayout];
                case name.startsWith('admin/'):
                case name.startsWith('academic/'):
                case name.startsWith('staff/'):
                case name.startsWith('students/'):
                case name.startsWith('student-affairs/'):
                case name.startsWith('timetable/'):
                case name.startsWith('attendance/'):
                case name.startsWith('learning/'):
                case name.startsWith('examinations/'):
                case name.startsWith('results/'):
                case name.startsWith('finance/'):
                    return [AppLayout, AdministrationLayout];
                case name.startsWith('portals/parent/'):
                    return [AppLayout, ParentLayout];
                default:
                    return AppLayout;
            }
        },
        strictMode: true,
        withApp(app) {
            return (
                <TooltipProvider delayDuration={0}>
                    {app}
                    <Toaster />
                </TooltipProvider>
            );
        },
        progress: {
            color: '#4B5563',
        },
    });
}

// Enforce Light Mode on load
initializeTheme();
void bootstrap();
