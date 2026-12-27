import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/shared/page-header';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { PayrollTab, type PayrollRunRow, type SalaryProfileRow } from './components/payroll-tab';
import type { BranchLookup } from './types';

type Props = {
    currencyCode: string;
    profiles: SalaryProfileRow[];
    runs: PayrollRunRow[];
    branches: BranchLookup[];
};

export default function FinancePayrollPage({ currencyCode, profiles, runs, branches }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    useBreadcrumbs([
        { title: isAr ? 'الشؤون المالية' : 'Finance', href: '/finance' },
        { title: isAr ? 'المرتبات والرواتب' : 'Payroll & Salaries', href: '/finance/payroll' },
    ]);

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={isAr ? 'المرتبات والرواتب' : 'Payroll & Salaries'} />
            <PageHeader
                title={isAr ? 'المرتبات والرواتب' : 'Payroll & Salaries'}
                description={
                    isAr
                        ? 'إدارة هياكل رواتب المعلمين والموظفين، إنشاء كشوف المرتبات الشهرية، واعتماد وصرف القسائم.'
                        : 'Manage staff & teacher salary profiles, generate monthly payroll runs, approve, disburse, and print payslips.'
                }
            />
            <PayrollTab profiles={profiles} runs={runs} branches={branches} currencyCode={currencyCode} />
        </div>
    );
}
