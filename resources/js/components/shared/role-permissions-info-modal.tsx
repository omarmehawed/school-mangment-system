import { Info, Search, Shield, ShieldCheck } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useLocale } from '@/lib/i18n';

export type RoleWithPermissionsInfo = {
    id: number;
    name: string;
    display_name_en?: string | null;
    display_name_ar?: string | null;
    description_en?: string | null;
    description_ar?: string | null;
    is_protected?: boolean;
    permissions?: string[];
};

export type PermissionLabelItem = {
    id: number;
    name: string;
    module: string;
    display_name_en?: string | null;
    display_name_ar?: string | null;
};

type RolePermissionsInfoButtonProps = {
    role: RoleWithPermissionsInfo;
    availablePermissions: PermissionLabelItem[];
    className?: string;
};

const MODULE_LABELS: Record<string, { en: string; ar: string }> = {
    core: { en: 'Core Platform & Audit', ar: 'المنصة الأساسية وسجل التدقيق' },
    users: { en: 'Users Management', ar: 'إدارة المستخدمين' },
    roles: { en: 'Roles & Permissions', ar: 'الأدوار والصلاحيات' },
    school_setup: { en: 'School Setup & Branches', ar: 'إعدادات المدرسة والفروع' },
    academic: { en: 'Academic Structure', ar: 'الهيكل الأكاديمي' },
    staff: { en: 'Staff & Teachers', ar: 'الموظفون والمعلمون' },
    students: { en: 'Students & Admissions', ar: 'الطلاب والقبول' },
    student_affairs: { en: 'Student Affairs & Consents', ar: 'شؤون الطلاب والإقرارات' },
    timetable: { en: 'Timetable', ar: 'الجداول الدراسية' },
    attendance: { en: 'Attendance', ar: 'الحضور والغياب' },
    learning: { en: 'Learning (LMS)', ar: 'التعليم والواجبات' },
    examinations: { en: 'Examinations', ar: 'الامتحانات' },
    results: { en: 'Results & Promotion', ar: 'النتائج والترقية' },
    finance: { en: 'Finance & Payroll', ar: 'الشؤون المالية والرواتب' },
    reports: { en: 'Reports & Ministry', ar: 'التقارير وإحصاء الوزارة' },
    communication: { en: 'Announcements & Communication', ar: 'الإعلانات والتواصل' },
    portals: { en: 'Portals', ar: 'البوابات' },
    library: { en: 'Library', ar: 'المكتبة' },
    transportation: { en: 'Transportation', ar: 'النقل المدرسي' },
    clinic: { en: 'Clinic', ar: 'العيادة' },
    activities: { en: 'Activities', ar: 'الأنشطة' },
    inventory: { en: 'Inventory', ar: 'المخزون' },
};

export function RolePermissionsInfoButton({
    role,
    availablePermissions,
    className = '',
}: RolePermissionsInfoButtonProps) {
    const { locale, localized } = useLocale();
    const isAr = locale === 'ar';
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');

    const rolePermSet = useMemo(() => new Set(role.permissions ?? []), [role.permissions]);

    const grouped = useMemo(() => {
        const q = query.trim().toLowerCase();
        const map = new Map<string, PermissionLabelItem[]>();

        for (const perm of availablePermissions) {
            if (!rolePermSet.has(perm.name)) continue;
            if (q) {
                const hay = `${perm.name} ${perm.module} ${perm.display_name_en ?? ''} ${perm.display_name_ar ?? ''}`.toLowerCase();
                if (!hay.includes(q)) continue;
            }
            const bucket = map.get(perm.module) ?? [];
            bucket.push(perm);
            map.set(perm.module, bucket);
        }

        return Array.from(map.entries());
    }, [availablePermissions, rolePermSet, query]);

    const roleTitle = localized(role, 'display_name') || role.name;
    const roleDescription = localized(role, 'description');
    const totalCount = rolePermSet.size;
    const isCustomOther = role.name === 'custom_other' || totalCount === 0;

    return (
        <>
            <button
                type="button"
                title={isAr ? `عرض صلاحيات دور: ${roleTitle}` : `View permissions for: ${roleTitle}`}
                aria-label={isAr ? `عرض صلاحيات دور ${roleTitle}` : `View permissions for ${roleTitle}`}
                onClick={(e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    setOpen(true);
                }}
                className={`inline-flex size-6 shrink-0 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-primary/10 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring ${className}`}
            >
                <Info className="size-4" />
            </button>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent
                    className="flex max-h-[90dvh] flex-col gap-4 overflow-hidden sm:max-w-2xl"
                    onClick={(e) => e.stopPropagation()}
                >
                    <DialogHeader>
                        <div className="flex flex-wrap items-center gap-2">
                            <div className="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <Shield className="size-4" />
                            </div>
                            <DialogTitle className="text-base">{roleTitle}</DialogTitle>
                            <Badge variant="secondary" className="text-xs">
                                {totalCount} {isAr ? 'صلاحية' : 'permissions'}
                            </Badge>
                        </div>
                        {roleDescription && (
                            <DialogDescription className="text-start text-xs">
                                {roleDescription}
                            </DialogDescription>
                        )}
                    </DialogHeader>

                    {isCustomOther ? (
                        <div className="rounded-lg border border-dashed bg-muted/20 p-6 text-center">
                            <ShieldCheck className="mx-auto mb-2 size-8 text-primary/60" />
                            <p className="text-sm font-semibold">
                                {isAr ? 'هذا الدور لا يحتوي على صلاحيات افتراضية' : 'Zero Default Permissions'}
                            </p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                {isAr
                                    ? 'دور «أخرى — صلاحيات مخصصة» مخصص للمستخدمين الذين يتم تحديد صلاحياتهم يدوياً عبر قسم الصلاحيات الإضافية المباشرة فقط.'
                                    : 'The "Other / Custom" role carries zero default permissions and relies exclusively on the direct/external permissions you assign below.'}
                            </p>
                        </div>
                    ) : (
                        <>
                            <div className="relative">
                                <Search className="pointer-events-none absolute start-3 top-2.5 size-4 text-muted-foreground" />
                                <Input
                                    className="ps-9"
                                    placeholder={isAr ? 'ابحث داخل صلاحيات هذا الدور...' : 'Search permissions in this role...'}
                                    value={query}
                                    onChange={(e) => setQuery(e.target.value)}
                                />
                            </div>

                            <div className="flex-1 space-y-3 overflow-y-auto pe-1">
                                {grouped.length === 0 ? (
                                    <p className="py-8 text-center text-sm text-muted-foreground">
                                        {isAr ? 'لا توجد صلاحيات مطابقة للبحث.' : 'No permissions match your search.'}
                                    </p>
                                ) : (
                                    grouped.map(([moduleKey, perms]) => {
                                        const modMeta = MODULE_LABELS[moduleKey];
                                        const modTitle = modMeta ? (isAr ? modMeta.ar : modMeta.en) : moduleKey;
                                        return (
                                            <div key={moduleKey} className="rounded-lg border bg-white p-3">
                                                <div className="mb-2 flex items-center justify-between gap-2 border-b pb-1.5">
                                                    <span className="text-xs font-semibold uppercase tracking-wide text-foreground">
                                                        {modTitle}
                                                    </span>
                                                    <Badge variant="outline" className="text-[11px]">
                                                        {perms.length}
                                                    </Badge>
                                                </div>
                                                <div className="grid gap-1.5 sm:grid-cols-2">
                                                    {perms.map((p) => (
                                                        <div
                                                            key={p.name}
                                                            className="flex items-start gap-2 rounded-md bg-muted/30 px-2.5 py-1.5 text-xs"
                                                        >
                                                            <ShieldCheck className="mt-0.5 size-3.5 shrink-0 text-emerald-600" />
                                                            <div className="min-w-0">
                                                                <p className="font-medium leading-snug text-foreground">
                                                                    {localized(p, 'display_name') || p.name}
                                                                </p>
                                                                <p className="truncate font-mono text-[10px] text-muted-foreground">
                                                                    {p.name}
                                                                </p>
                                                            </div>
                                                        </div>
                                                    ))}
                                                </div>
                                            </div>
                                        );
                                    })
                                )}
                            </div>
                        </>
                    )}

                    <div className="flex justify-end border-t pt-3">
                        <Button type="button" variant="outline" size="sm" onClick={() => setOpen(false)}>
                            {isAr ? 'إغلاق' : 'Close'}
                        </Button>
                    </div>
                </DialogContent>
            </Dialog>
        </>
    );
}
