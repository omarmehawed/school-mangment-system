import { Head, Link, router } from '@inertiajs/react';
import { CheckSquare, FileSpreadsheet, Filter, Loader2, RotateCcw, Trash2, UserPlus, X } from 'lucide-react';
import { useState } from 'react';
import { LtrText } from '@/components/shared/ltr-text';
import { MobileRecordCard } from '@/components/shared/mobile-record-card';
import { PageHeader } from '@/components/shared/page-header';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type NamedOption = { id: number; name_en: string; name_ar: string };
type AcademicYearOption = NamedOption & { is_current?: boolean };

type StudentRow = {
    id: number;
    student_number: string | null;
    first_name?: string | null;
    last_name?: string | null;
    father_full_name?: string | null;
    first_name_en: string | null;
    last_name_en: string | null;
    first_name_ar: string | null;
    last_name_ar: string | null;
    date_of_birth: string | null;
    status: string;
    year_financial_status?: string | null;
    is_platform_suspended?: boolean;
    platform_suspended_reason?: string | null;
    enrollments?: {
        branch?: { name_en: string; name_ar: string } | null;
        grade_level?: { name_en: string; name_ar: string } | null;
        school_class?: { name_en: string; name_ar: string } | null;
    }[];
    current_year_status?: {
        type: 'currently_in_grade' | 'no_longer_enrolled';
        current_year_en: string;
        current_year_ar: string;
        grade_en?: string | null;
        grade_ar?: string | null;
        status?: string | null;
    } | null;
};

type Props = {
    students: { data: StudentRow[]; links?: Array<{ url: string | null; label: string; active: boolean }>; total: number };
    isViewingHistoricalYear?: boolean;
    trashedCount?: number;
    statuses: string[];
    filters: {
        search: string;
        status: string;
        branch_id?: number | null;
        academic_year_id?: number | null;
        grade_level_id?: number | null;
        school_class_id?: number | null;
        financial_filter?: string | null;
        platform_filter?: string | null;
        unpaid_category_id?: number | null;
    };
    options?: {
        branches: NamedOption[];
        academicYears: AcademicYearOption[];
        grades: NamedOption[];
        classes: NamedOption[];
        feeCategories?: NamedOption[];
    };
    can?: {
        bulk_update: boolean;
        manage_platform_access?: boolean;
        view_trash?: boolean;
        delete?: boolean;
    };
};

export default function StudentsIndex({ students, trashedCount = 0, statuses, filters, options, can }: Props) {
    const { locale, t, localized, enumLabel, formatDate, formatNumber } = useLocale();
    const isAr = locale === 'ar';
    const [search, setSearch] = useState(filters.search ?? '');
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [selectAllMatching, setSelectAllMatching] = useState(false);
    const [showAdvanced, setShowAdvanced] = useState(
        Boolean(
            (filters.financial_filter && filters.financial_filter !== 'all') ||
                (filters.platform_filter && filters.platform_filter !== 'all') ||
                filters.status,
        ),
    );
    const [bulkBusy, setBulkBusy] = useState(false);
    const [bulkStatus, setBulkStatus] = useState<string>('');
    const [suspendType, setSuspendType] = useState<string>('financial');
    const [suspendReason, setSuspendReason] = useState<string>('');
    const [suspendUntil, setSuspendUntil] = useState<string>('');

    const jumpToCurrentYearStudent = (studentId: number, currentYearId?: number) => {
        if (currentYearId) {
            router.post(
                '/context/academic-year',
                { academic_year_id: currentYearId },
                {
                    preserveScroll: true,
                    onSuccess: () => router.visit(`/students/${studentId}`),
                },
            );
            return;
        }
        router.visit(`/students/${studentId}`);
    };

    const executeBulkPlatformAccess = (suspend: boolean) => {
        if (!selectAllMatching && selectedIds.length === 0) return;
        if (selectAllMatching) {
            const msg = isAr
                ? `تأكيد تنفيذ العملية على جميع النتائج المطابقة (${students.total} طالب)؟`
                : `Confirm applying this action to all ${students.total} matching student(s)?`;
            if (!window.confirm(msg)) return;
        }
        setBulkBusy(true);
        router.post(
            '/students/bulk-platform-access',
            {
                ...(selectAllMatching
                    ? { select_all_matching: true, confirmed: true, filters }
                    : { student_ids: selectedIds }),
                suspend,
                suspension_type: suspend ? suspendType : undefined,
                reason: suspend ? suspendReason.trim() || undefined : undefined,
                suspended_until: suspend && suspendUntil ? suspendUntil : undefined,
            },
            {
                preserveScroll: true,
                onFinish: () => setBulkBusy(false),
                onSuccess: () => {
                    setSelectedIds([]);
                    setSelectAllMatching(false);
                    setSuspendReason('');
                    setSuspendUntil('');
                },
            },
        );
    };

    useBreadcrumbs([
        { title: isAr ? 'شؤون الطلاب' : 'Student Affairs', href: '/student-affairs/dashboard' },
        { title: t('students.directory.title'), href: '/students' },
    ]);

    const applyFilters = (patch: Record<string, string | number | null | undefined>) => {
        const merged = { ...filters, search, ...patch };
        const next: Record<string, string | number> = {};
        Object.entries(merged).forEach(([k, v]) => {
            if (v !== null && v !== undefined && v !== '' && v !== 'all') {
                next[k] = v as string | number;
            }
        });
        router.get('/students', next, { preserveState: true, preserveScroll: true });
    };

    const resetFilters = () => {
        setSearch('');
        setSelectedIds([]);
        router.get('/students', {}, { preserveState: true });
    };

    const allPageIds = students.data.map((s) => s.id);
    const allSelected = allPageIds.length > 0 && allPageIds.every((id) => selectedIds.includes(id));

    const toggleSelectAll = (checked: boolean) => {
        setSelectedIds(checked ? allPageIds : []);
        if (!checked) setSelectAllMatching(false);
    };

    const toggleSelectOne = (id: number, checked: boolean) => {
        setSelectAllMatching(false);
        setSelectedIds((prev) => (checked ? Array.from(new Set([...prev, id])) : prev.filter((x) => x !== id)));
    };

    const executeBulkStatus = () => {
        if ((!selectAllMatching && selectedIds.length === 0) || !bulkStatus) return;
        if (selectAllMatching) {
            const msg = isAr
                ? `تأكيد تغيير حالة جميع النتائج المطابقة (${students.total} طالب)؟`
                : `Confirm updating status for all ${students.total} matching student(s)?`;
            if (!window.confirm(msg)) return;
        }
        setBulkBusy(true);
        router.post(
            '/students/bulk-status',
            {
                ...(selectAllMatching
                    ? { select_all_matching: true, confirmed: true, filters }
                    : { student_ids: selectedIds }),
                status: bulkStatus,
            },
            {
                preserveScroll: true,
                onFinish: () => setBulkBusy(false),
                onSuccess: () => {
                    setSelectedIds([]);
                    setSelectAllMatching(false);
                    setBulkStatus('');
                },
            },
        );
    };

    const financialStatusLabel = (code: string | null | undefined): string => {
        switch (code) {
            case 'paid_in_full':
                return isAr ? 'مسدد بالكامل' : 'Paid in Full';
            case 'settled':
                return isAr ? 'مسوى بخصم / إعفاء' : 'Settled by Discount/Waiver';
            case 'outstanding':
                return isAr ? 'رصيد متبقي' : 'Outstanding';
            case 'overdue':
                return isAr ? 'متأخر السداد' : 'Overdue';
            case 'no_charges':
                return isAr ? 'بلا رسوم مسجلة' : 'No Charges';
            case 'no_account':
            default:
                return isAr ? 'بلا حساب مالي' : 'No Account';
        }
    };

    const activeChips: Array<{ key: string; label: string; onClear: () => void }> = [];
    if (filters.search) {
        activeChips.push({
            key: 'search',
            label: `${isAr ? 'بحث' : 'Search'}: ${filters.search}`,
            onClear: () => {
                setSearch('');
                applyFilters({ search: '' });
            },
        });
    }
    if (filters.status) {
        activeChips.push({
            key: 'status',
            label: `${isAr ? 'القيد' : 'Enrollment'}: ${enumLabel('student_status', filters.status)}`,
            onClear: () => applyFilters({ status: '' }),
        });
    }
    if (filters.financial_filter && filters.financial_filter !== 'all') {
        activeChips.push({
            key: 'financial_filter',
            label: `${isAr ? 'الموقف المالي' : 'Financial'}: ${financialStatusLabel(filters.financial_filter)}`,
            onClear: () => applyFilters({ financial_filter: 'all', unpaid_category_id: null }),
        });
    }
    if (filters.platform_filter && filters.platform_filter !== 'all') {
        const platLabel =
            filters.platform_filter === 'suspended'
                ? isAr
                    ? 'موقوف على المنصة'
                    : 'Suspended'
                : filters.platform_filter === 'unblock_requested'
                  ? isAr
                      ? 'طلب فك إيقاف'
                      : 'Unblock Requested'
                  : isAr
                    ? 'نشط على المنصة'
                    : 'Active';
        activeChips.push({
            key: 'platform_filter',
            label: `${isAr ? 'المنصة' : 'Platform'}: ${platLabel}`,
            onClear: () => applyFilters({ platform_filter: 'all' }),
        });
    }

    const studentName = (s: StudentRow): string => {
        if (s.first_name) {
            return `${s.first_name} ${s.father_full_name ?? s.last_name ?? ''}`.trim();
        }
        const ar = `${s.first_name_ar ?? ''} ${s.last_name_ar ?? ''}`.trim();
        const en = `${s.first_name_en ?? ''} ${s.last_name_en ?? ''}`.trim();
        return isAr ? ar || en : en || ar;
    };

    return (
        <>
            <Head title={t('students.directory.title')} />
            <PageHeader
                title={t('students.directory.title')}
                description={
                    isAr
                        ? 'دليل البحث والتصفية وإدارة ملفات الطلاب مع العمليات الجماعية.'
                        : 'Search, filter, and manage student profiles with cascading academic filters and safe bulk actions.'
                }
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        {can?.view_trash && (
                            <Button asChild variant="outline" size="sm" data-test="students-trash-btn">
                                <Link href="/students/trash">
                                    <Trash2 className="me-1.5 h-4 w-4 text-rose-600" />
                                    {isAr ? 'سلة محذوفات الطلاب' : 'Deleted Students Trash'}
                                    {trashedCount > 0 && (
                                        <Badge variant="destructive" className="ms-1.5 px-1.5 py-0 text-[10px]">{trashedCount}</Badge>
                                    )}
                                </Link>
                            </Button>
                        )}
                        <Button asChild variant="outline" size="sm">
                            <a href="/students/class-distribution/export?mode=all_students">
                                <FileSpreadsheet className="me-1.5 h-4 w-4" />
                                {isAr ? 'تصدير Excel' : 'Export Excel'}
                            </a>
                        </Button>
                        <Button asChild size="sm">
                            <Link href="/apply?internal=1">
                                <UserPlus className="me-1.5 h-4 w-4" />
                                {isAr ? 'تسجيل طالب جديد' : 'Register New Student'}
                            </Link>
                        </Button>
                    </div>
                }
            />

            {/* Cascading Server-Side Filters */}
            <Card className="mb-4 bg-white">
                <CardContent className="pt-4 space-y-3">
                    <div className="grid gap-3 md:grid-cols-4">
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && applyFilters({ search })}
                            placeholder={isAr ? 'ابحث باسم الطالب أو الرقم...' : 'Search by student name or number...'}
                            className="md:col-span-2"
                        />
                        <Select
                            value={filters.status || 'all'}
                            onValueChange={(v) => applyFilters({ status: v })}
                        >
                            <SelectTrigger><SelectValue placeholder={isAr ? 'الحالة' : 'All Statuses'} /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{isAr ? 'كل الحالات' : 'All Statuses'}</SelectItem>
                                {statuses.map((st) => (
                                    <SelectItem key={st} value={st}>{enumLabel('student_status', st)}</SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <div className="flex gap-2">
                            <Button variant="secondary" className="flex-1" onClick={() => applyFilters({ search })}>
                                {isAr ? 'بحث' : 'Filter'}
                            </Button>
                            <Button
                                type="button"
                                variant={showAdvanced ? 'default' : 'outline'}
                                size="sm"
                                onClick={() => setShowAdvanced((v) => !v)}
                                data-test="students-advanced-filters-toggle"
                            >
                                <Filter className="me-1 h-3.5 w-3.5" />
                                {isAr ? 'متقدم' : 'Advanced'}
                            </Button>
                            <Button variant="ghost" size="icon" onClick={resetFilters} title={isAr ? 'إعادة ضبط' : 'Reset'}>
                                <RotateCcw className="h-4 w-4" />
                            </Button>
                        </div>
                    </div>

                    {options && (
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <Select
                                value={filters.branch_id ? String(filters.branch_id) : 'all'}
                                onValueChange={(v) => applyFilters({ branch_id: v, school_class_id: null })}
                            >
                                <SelectTrigger><SelectValue placeholder={isAr ? 'الفرع' : 'All Branches'} /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">{isAr ? 'كل الفروع' : 'All Branches'}</SelectItem>
                                    {options.branches.map((b) => (
                                        <SelectItem key={b.id} value={String(b.id)}>{localized(b)}</SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>

                            <Select
                                value={filters.academic_year_id ? String(filters.academic_year_id) : 'all'}
                                onValueChange={(v) => applyFilters({ academic_year_id: v, school_class_id: null })}
                            >
                                <SelectTrigger><SelectValue placeholder={isAr ? 'العام الدراسي' : 'All Years'} /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">{isAr ? 'كل الأعوام' : 'All Academic Years'}</SelectItem>
                                    {options.academicYears.map((y) => (
                                        <SelectItem key={y.id} value={String(y.id)}>
                                            {localized(y)} {y.is_current ? (isAr ? '(الحالي)' : '(Current)') : ''}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>

                            <Select
                                value={filters.grade_level_id ? String(filters.grade_level_id) : 'all'}
                                onValueChange={(v) => applyFilters({ grade_level_id: v, school_class_id: null })}
                            >
                                <SelectTrigger><SelectValue placeholder={isAr ? 'الصف الدراسي' : 'All Grades'} /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">{isAr ? 'كل الصفوف' : 'All Grades'}</SelectItem>
                                    {options.grades.map((g) => (
                                        <SelectItem key={g.id} value={String(g.id)}>{localized(g)}</SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>

                            <Select
                                value={filters.school_class_id ? String(filters.school_class_id) : 'all'}
                                onValueChange={(v) => applyFilters({ school_class_id: v })}
                            >
                                <SelectTrigger><SelectValue placeholder={isAr ? 'الفصل' : 'All Classes'} /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">{isAr ? 'كل الفصول' : 'All Classes'}</SelectItem>
                                    {options.classes.map((c) => (
                                        <SelectItem key={c.id} value={String(c.id)}>{localized(c)}</SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>

                            {showAdvanced && (
                                <>
                                    {/* Separate Financial Status Filter (SA-1, SA-2) */}
                                    <Select
                                        value={filters.financial_filter || 'all'}
                                        onValueChange={(v) =>
                                            applyFilters({
                                                financial_filter: v,
                                                unpaid_category_id:
                                                    v === 'unpaid_category' ? filters.unpaid_category_id : null,
                                            })
                                        }
                                    >
                                        <SelectTrigger data-test="students-financial-status-select">
                                            <SelectValue
                                                placeholder={isAr ? 'الموقف المالي (للعام المحدد)' : 'Financial Status (Selected Year)'}
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">{isAr ? 'كل الحالات المالية' : 'All Financial Statuses'}</SelectItem>
                                            <SelectItem value="paid_in_full">{isAr ? 'مسدد بالكامل' : 'Paid in Full'}</SelectItem>
                                            <SelectItem value="settled">{isAr ? 'مسوى بخصم / إعفاء' : 'Settled by Discount/Waiver'}</SelectItem>
                                            <SelectItem value="outstanding">{isAr ? 'رصيد متبقي' : 'Outstanding Balance'}</SelectItem>
                                            <SelectItem value="overdue">{isAr ? 'متأخر السداد' : 'Overdue'}</SelectItem>
                                            <SelectItem value="no_charges">{isAr ? 'بلا رسوم مسجلة' : 'No Charges Assigned'}</SelectItem>
                                            <SelectItem value="no_account">{isAr ? 'بلا حساب مالي' : 'No Financial Account'}</SelectItem>
                                            <SelectItem value="unpaid_category">{isAr ? 'غير مسدد لفئة رسوم محددة' : 'Unpaid Fee Category'}</SelectItem>
                                        </SelectContent>
                                    </Select>

                                    {/* Separate Platform Access Status Filter (SA-2) */}
                                    <Select
                                        value={filters.platform_filter || 'all'}
                                        onValueChange={(v) => applyFilters({ platform_filter: v })}
                                    >
                                        <SelectTrigger data-test="students-platform-status-select">
                                            <SelectValue placeholder={isAr ? 'حالة حساب المنصة' : 'Platform Access Status'} />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">{isAr ? 'كل حالات المنصة' : 'All Platform Statuses'}</SelectItem>
                                            <SelectItem value="active">{isAr ? 'نشط على المنصة' : 'Platform Active'}</SelectItem>
                                            <SelectItem value="suspended">{isAr ? 'موقوف على المنصة' : 'Platform Suspended'}</SelectItem>
                                            <SelectItem value="unblock_requested">{isAr ? 'طلب فك إيقاف معلق' : 'Unblock Requested'}</SelectItem>
                                        </SelectContent>
                                    </Select>

                                    {filters.financial_filter === 'unpaid_category' &&
                                        options.feeCategories &&
                                        options.feeCategories.length > 0 && (
                                            <Select
                                                value={filters.unpaid_category_id ? String(filters.unpaid_category_id) : 'all'}
                                                onValueChange={(v) => applyFilters({ unpaid_category_id: v })}
                                            >
                                                <SelectTrigger>
                                                    <SelectValue placeholder={isAr ? 'اختر فئة الرسوم...' : 'Select fee category...'} />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {options.feeCategories.map((fc) => (
                                                        <SelectItem key={fc.id} value={String(fc.id)}>
                                                            {localized(fc)}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        )}
                                </>
                            )}
                        </div>
                    )}

                    {/* Active Filter Chips (SA-4) */}
                    {activeChips.length > 0 && (
                        <div className="flex flex-wrap items-center gap-1.5 pt-1" data-test="students-active-filter-chips">
                            {activeChips.map((chip) => (
                                <Badge key={chip.key} variant="secondary" className="gap-1 pe-1.5 text-xs">
                                    <span>{chip.label}</span>
                                    <button
                                        type="button"
                                        onClick={chip.onClear}
                                        className="rounded-full p-0.5 hover:bg-black/10"
                                        aria-label={`Remove ${chip.key}`}
                                    >
                                        <X className="h-3 w-3" />
                                    </button>
                                </Badge>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>

            {/* Bulk Selection Bar (SA-3: Current Page vs All Matching Results) */}
            {(can?.bulk_update || can?.manage_platform_access) && (selectedIds.length > 0 || selectAllMatching) && (
                <div className="mb-4 space-y-2 rounded-lg border border-primary/30 bg-primary/5 px-4 py-2.5">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="flex flex-wrap items-center gap-2 text-sm font-medium">
                            <CheckSquare className="h-4 w-4 text-primary" />
                            <span>
                                {selectAllMatching
                                    ? isAr
                                        ? `تم تحديد جميع النتائج المطابقة (${formatNumber(students.total)} طالب)`
                                        : `All ${formatNumber(students.total)} matching student(s) selected`
                                    : isAr
                                      ? `تم تحديد ${formatNumber(selectedIds.length)} طالب في هذه الصفحة`
                                      : `${formatNumber(selectedIds.length)} student(s) selected on this page`}
                            </span>
                            {allSelected && !selectAllMatching && students.total > students.data.length && (
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="link"
                                    className="h-auto p-0 text-xs font-semibold"
                                    onClick={() => setSelectAllMatching(true)}
                                    data-test="select-all-matching-btn"
                                >
                                    {isAr
                                        ? `تحديد جميع النتائج المطابقة (${formatNumber(students.total)})`
                                        : `Select all ${formatNumber(students.total)} matching results`}
                                </Button>
                            )}
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            {can?.manage_platform_access && (
                                <>
                                    <Select value={suspendType} onValueChange={setSuspendType}>
                                        <SelectTrigger className="h-8 w-44 bg-white text-xs">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="financial">{isAr ? 'مالي (متأخرات)' : 'Financial'}</SelectItem>
                                            <SelectItem value="disciplinary">{isAr ? 'سلوكي / تأديبي' : 'Disciplinary'}</SelectItem>
                                            <SelectItem value="missing_documents">{isAr ? 'نقص مستندات' : 'Missing Documents'}</SelectItem>
                                            <SelectItem value="administrative">{isAr ? 'إداري' : 'Administrative'}</SelectItem>
                                            <SelectItem value="other">{isAr ? 'سبب آخر' : 'Other'}</SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <Input
                                        value={suspendReason}
                                        onChange={(e) => setSuspendReason(e.target.value)}
                                        placeholder={isAr ? 'ملاحظة (اختياري)...' : 'Note (optional)...'}
                                        className="h-8 w-40 bg-white text-xs"
                                    />
                                    {suspendType === 'disciplinary' && (
                                        <Input
                                            type="date"
                                            value={suspendUntil}
                                            onChange={(e) => setSuspendUntil(e.target.value)}
                                            className="h-8 w-36 bg-white text-xs"
                                            title={isAr ? 'ينتهي في' : 'Expires on'}
                                        />
                                    )}
                                    <Button
                                        size="sm"
                                        variant="destructive"
                                        disabled={bulkBusy}
                                        onClick={() => executeBulkPlatformAccess(true)}
                                        data-test="bulk-suspend-platform-btn"
                                    >
                                        {bulkBusy && <Loader2 className="me-1.5 h-3.5 w-3.5 animate-spin" />}
                                        {isAr ? 'إيقاف المنصة للمحددين' : 'Bulk Suspend Platform'}
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="secondary"
                                        disabled={bulkBusy}
                                        onClick={() => executeBulkPlatformAccess(false)}
                                        data-test="bulk-reactivate-platform-btn"
                                    >
                                        {isAr ? 'إعادة تفعيل المنصة' : 'Reactivate Platform'}
                                    </Button>
                                </>
                            )}
                            <Select value={bulkStatus} onValueChange={setBulkStatus}>
                                <SelectTrigger className="h-8 w-44 bg-white">
                                    <SelectValue placeholder={isAr ? 'تغيير الحالة إلى...' : 'Change status to...'} />
                                </SelectTrigger>
                                <SelectContent>
                                    {statuses.map((st) => (
                                        <SelectItem key={st} value={st}>
                                            {enumLabel('student_status', st)}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <Button size="sm" disabled={!bulkStatus || bulkBusy} onClick={executeBulkStatus}>
                                {bulkBusy && <Loader2 className="me-1.5 h-3.5 w-3.5 animate-spin" />}
                                {isAr ? 'تطبيق على المحدد' : 'Apply Bulk Update'}
                            </Button>
                            <Button
                                size="sm"
                                variant="ghost"
                                onClick={() => {
                                    setSelectedIds([]);
                                    setSelectAllMatching(false);
                                }}
                            >
                                {isAr ? 'إلغاء التحديد' : 'Clear'}
                            </Button>
                        </div>
                    </div>
                </div>
            )}

            {/* Mobile Card View (< md) */}
            <div className="space-y-3 pb-16 md:hidden">
                {students.data.length === 0 ? (
                    <Card className="bg-white">
                        <CardContent className="py-10 text-center text-sm text-muted-foreground">
                            {isAr ? 'لا يوجد طلاب مطابقون.' : 'No students match the selected filters.'}
                        </CardContent>
                    </Card>
                ) : (
                    students.data.map((s) => {
                        const enr = s.enrollments?.[0];
                        const placement = enr
                            ? [
                                  enr.branch ? localized(enr.branch) : null,
                                  enr.grade_level ? localized(enr.grade_level) : null,
                                  enr.school_class ? localized(enr.school_class) : null,
                              ]
                                  .filter(Boolean)
                                  .join(' · ')
                            : '—';
                        return (
                            <MobileRecordCard
                                key={s.id}
                                selected={selectedIds.includes(s.id)}
                                checkbox={
                                    can?.bulk_update ? (
                                        <Checkbox
                                            checked={selectedIds.includes(s.id)}
                                            onCheckedChange={(c) => toggleSelectOne(s.id, Boolean(c))}
                                        />
                                    ) : undefined
                                }
                                avatar={
                                    <UserAvatar
                                        src={(s as { avatar_url?: string | null; photo_url?: string | null }).avatar_url ?? (s as { photo_url?: string | null }).photo_url}
                                        name={studentName(s)}
                                        size="sm"
                                    />
                                }
                                title={studentName(s)}
                                subtitle={<span className="font-mono"><LtrText>{s.student_number ?? '—'}</LtrText></span>}
                                status={<Badge variant="outline" className="text-[11px]">{enumLabel('student_status', s.status)}</Badge>}
                                fields={[
                                    { label: isAr ? 'الفرع / الصف / الفصل' : 'Branch / Grade / Class', value: placement, fullWidth: true },
                                    { label: isAr ? 'تاريخ الميلاد' : 'DOB', value: s.date_of_birth ? formatDate(s.date_of_birth) : '—' },
                                ]}
                                actions={
                                    <Button asChild variant="outline" size="sm" className="w-full sm:w-auto">
                                        <Link href={`/students/${s.id}`}>
                                            {isAr ? 'ملف الطالب' : 'Student Profile'}
                                        </Link>
                                    </Button>
                                }
                            >
                                {s.current_year_status && (
                                    s.current_year_status.type === 'currently_in_grade' ? (
                                        <button
                                            type="button"
                                            onClick={() => jumpToCurrentYearStudent(s.id, (s.current_year_status as { current_year_id?: number })?.current_year_id)}
                                            className="inline-flex flex-wrap items-center gap-1 rounded-md border border-emerald-300 bg-emerald-50 px-2 py-1 text-start text-[11px] font-medium text-emerald-800 transition-colors hover:bg-emerald-100"
                                        >
                                            {isAr
                                                ? `كان في ${(s.current_year_status as { historical_grade_ar?: string }).historical_grade_ar ?? '—'} (${(s.current_year_status as { historical_year_ar?: string }).historical_year_ar ?? ''}) ← حالياً في ${s.current_year_status.grade_ar ?? ''} (${s.current_year_status.current_year_ar})`
                                                : `Was in ${(s.current_year_status as { historical_grade_en?: string }).historical_grade_en ?? '—'} (${(s.current_year_status as { historical_year_en?: string }).historical_year_en ?? ''}) → Now in ${s.current_year_status.grade_en ?? ''} (${s.current_year_status.current_year_en})`}
                                        </button>
                                    ) : (
                                        <Badge variant="outline" className="border-rose-300 bg-rose-50 text-[10px] text-rose-800">
                                            {isAr
                                                ? `كان معنا في ${(s.current_year_status as { historical_year_ar?: string }).historical_year_ar ?? ''} — لم يعد بالمدرسة حالياً`
                                                : `Attended in ${(s.current_year_status as { historical_year_en?: string }).historical_year_en ?? ''} — No longer at school`}
                                        </Badge>
                                    )
                                )}
                            </MobileRecordCard>
                        );
                    })
                )}
            </div>

            {/* Desktop Students Table (>= md) */}
            <Card className="hidden bg-white md:block">
                <CardHeader>
                    <CardTitle className="text-base">
                        {isAr ? `الطلاب (${formatNumber(students.total)})` : `Students (${formatNumber(students.total)})`}
                    </CardTitle>
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b bg-muted/40 text-start text-xs uppercase text-muted-foreground">
                                    {can?.bulk_update && (
                                        <th className="w-10 px-4 py-2.5">
                                            <Checkbox checked={allSelected} onCheckedChange={(c) => toggleSelectAll(Boolean(c))} />
                                        </th>
                                    )}
                                    <th className="px-4 py-2.5 text-start">{isAr ? 'الرقم' : 'Student #'}</th>
                                    <th className="px-4 py-2.5 text-start">{isAr ? 'الاسم' : 'Name'}</th>
                                    <th className="px-4 py-2.5 text-start">{isAr ? 'الفرع / الصف / الفصل' : 'Branch / Grade / Class'}</th>
                                    <th className="px-4 py-2.5 text-start">{isAr ? 'تاريخ الميلاد' : 'DOB'}</th>
                                    <th className="px-4 py-2.5 text-start">{isAr ? 'الحالة' : 'Status'}</th>
                                    <th className="px-4 py-2.5 text-end">{isAr ? 'إجراءات' : 'Actions'}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {students.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={can?.bulk_update ? 7 : 6} className="py-10 text-center text-muted-foreground">
                                            {isAr ? 'لا يوجد طلاب مطابقون.' : 'No students match the selected filters.'}
                                        </td>
                                    </tr>
                                ) : (
                                    students.data.map((s) => {
                                        const enr = s.enrollments?.[0];
                                        return (
                                            <tr key={s.id} className="border-b last:border-0 hover:bg-muted/20">
                                                {can?.bulk_update && (
                                                    <td className="px-4 py-2.5">
                                                        <Checkbox
                                                            checked={selectedIds.includes(s.id)}
                                                            onCheckedChange={(c) => toggleSelectOne(s.id, Boolean(c))}
                                                        />
                                                    </td>
                                                )}
                                                <td className="px-4 py-2.5 font-mono text-xs">
                                                    <LtrText>{s.student_number ?? '—'}</LtrText>
                                                </td>
                                                <td className="px-4 py-2.5 font-medium">
                                                    <div className="flex items-center gap-2.5">
                                                        <UserAvatar src={(s as { avatar_url?: string | null; photo_url?: string | null }).avatar_url ?? (s as { photo_url?: string | null }).photo_url} name={studentName(s)} size="sm" />
                                                        <div className="space-y-0.5">
                                                            <div>{studentName(s)}</div>
                                                            {s.current_year_status && (
                                                                s.current_year_status.type === 'currently_in_grade' ? (
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => jumpToCurrentYearStudent(s.id, (s.current_year_status as { current_year_id?: number })?.current_year_id)}
                                                                        className="inline-flex items-center gap-1 rounded-md border border-emerald-300 bg-emerald-50 px-2 py-0.5 text-[10px] font-medium text-emerald-800 transition-colors hover:bg-emerald-100"
                                                                    >
                                                                        {isAr
                                                                            ? `كان في ${(s.current_year_status as { historical_grade_ar?: string }).historical_grade_ar ?? '—'} (${(s.current_year_status as { historical_year_ar?: string }).historical_year_ar ?? ''}) ← حالياً: ${s.current_year_status.grade_ar ?? ''} (${s.current_year_status.current_year_ar})`
                                                                            : `Was in ${(s.current_year_status as { historical_grade_en?: string }).historical_grade_en ?? '—'} → Now: ${s.current_year_status.grade_en ?? ''} (${s.current_year_status.current_year_en})`}
                                                                    </button>
                                                                ) : (
                                                                    <Badge variant="outline" className="border-rose-300 bg-rose-50 text-[10px] text-rose-800">
                                                                        {isAr
                                                                            ? `كان معنا في ${(s.current_year_status as { historical_year_ar?: string }).historical_year_ar ?? ''} — لم يعد بالمدرسة حالياً`
                                                                            : `Attended in ${(s.current_year_status as { historical_year_en?: string }).historical_year_en ?? ''} — No longer at school`}
                                                                    </Badge>
                                                                )
                                                            )}
                                                        </div>
                                                    </div>
                                                </td>
                                                <td className="px-4 py-2.5 text-xs text-muted-foreground">
                                                    {enr
                                                        ? [
                                                              enr.branch ? localized(enr.branch) : null,
                                                              enr.grade_level ? localized(enr.grade_level) : null,
                                                              enr.school_class ? localized(enr.school_class) : null,
                                                          ]
                                                              .filter(Boolean)
                                                              .join(' · ')
                                                        : '—'}
                                                </td>
                                                <td className="px-4 py-2.5 text-xs">{s.date_of_birth ? formatDate(s.date_of_birth) : '—'}</td>
                                                <td className="px-4 py-2.5">
                                                    <Badge variant="outline">{enumLabel('student_status', s.status)}</Badge>
                                                </td>
                                                <td className="px-4 py-2.5 text-end">
                                                    <Button asChild variant="outline" size="sm">
                                                        <Link href={`/students/${s.id}`}>
                                                            {isAr ? 'ملف الطالب' : 'Student Profile'}
                                                        </Link>
                                                    </Button>
                                                </td>
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </>
    );
}
