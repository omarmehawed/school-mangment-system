import { createInertiaApp } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AdministrationLayout from '@/layouts/administration/layout';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import ParentLayout from '@/layouts/parent/layout';
import SettingsLayout from '@/layouts/settings/layout';
import StudentLayout from '@/layouts/student/layout';
import TeacherLayout from '@/layouts/teacher/layout';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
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
            case name.startsWith('student/learning/'):
            case name.startsWith('portals/student/'):
                return [AppLayout, StudentLayout];
            case name.startsWith('teacher/'):
                return [AppLayout, TeacherLayout];
            case name.startsWith('admin/'):
            case name.startsWith('school-setup/'):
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
            case name.startsWith('guardian/'):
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

// This will set light / dark mode on load...
initializeTheme();
