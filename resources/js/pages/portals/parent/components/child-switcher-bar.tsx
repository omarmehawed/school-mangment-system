import { router, usePage } from '@inertiajs/react';
import { GraduationCap, Users } from 'lucide-react';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useLocale } from '@/lib/i18n';
import type { ChildSwitcherItem } from '../types';
import { getInitials, pickLocale } from '../types';

type ChildSwitcherBarProps = {
    childrenList: ChildSwitcherItem[];
    selectedChild: ChildSwitcherItem | null;
    extraParams?: Record<string, string | number | undefined>;
    allowAll?: boolean;
    isAllSelected?: boolean;
};

export function ChildSwitcherBar({
    childrenList,
    selectedChild,
    extraParams,
    allowAll = false,
    isAllSelected = false,
}: ChildSwitcherBarProps) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const page = usePage();

    if (childrenList.length === 0) {
        return (
            <Card className="border-amber-200 bg-amber-50/70">
                <CardContent className="flex items-center gap-3 p-4">
                    <div className="flex size-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-800">
                        <Users className="size-5" />
                    </div>
                    <div className="min-w-0">
                        <p className="font-semibold text-amber-950">{t('portal.parent.no_linked_children_title')}</p>
                        <p className="text-xs text-amber-800">{t('portal.parent.no_linked_children_desc')}</p>
                    </div>
                </CardContent>
            </Card>
        );
    }

    const activeChild = selectedChild ?? childrenList[0];
    const childName = pickLocale(isAr, activeChild.full_name_en, activeChild.full_name_ar);
    const gradeLabel = pickLocale(isAr, activeChild.grade_level_en, activeChild.grade_level_ar);
    const classLabel = pickLocale(isAr, activeChild.class_name_en, activeChild.class_name_ar);
    const branchLabel = pickLocale(isAr, activeChild.branch_name_en, activeChild.branch_name_ar);

    const handleChildChange = (nextChildId: string) => {
        const pathname = page.url.split('?')[0] || '/portal/parent';
        const query: Record<string, string | number> = {
            child_id: nextChildId === 'all' ? 'all' : Number(nextChildId),
        };
        if (extraParams) {
            for (const [k, v] of Object.entries(extraParams)) {
                if (v !== undefined && v !== '') {
                    query[k] = v;
                }
            }
        }
        router.get(pathname, query, {
            preserveState: false,
            preserveScroll: true,
        });
    };

    return (
        <Card className="border-primary/20 bg-primary/5 print:hidden">
            <CardContent className="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div className="flex min-w-0 items-center gap-3.5">
                    <UserAvatar src={activeChild.photo_url} name={childName} size="lg" />

                    <div className="min-w-0 space-y-1">
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="truncate text-base font-semibold tracking-tight">{childName}</span>
                            {activeChild.student_number && (
                                <Badge variant="outline" className="font-mono text-xs">
                                    {activeChild.student_number}
                                </Badge>
                            )}
                        </div>
                        <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                            {(gradeLabel || classLabel) && (
                                <span className="inline-flex items-center gap-1">
                                    <GraduationCap className="size-3.5" />
                                    {[gradeLabel, classLabel].filter(Boolean).join(' • ')}
                                </span>
                            )}
                            {branchLabel && (
                                <Badge variant="secondary" className="text-[11px] font-normal">
                                    {branchLabel}
                                </Badge>
                            )}
                        </div>
                    </div>
                </div>

                {childrenList.length > 1 && (
                    <div className="flex shrink-0 items-center gap-2 sm:min-w-60">
                        <span className="text-xs font-medium whitespace-nowrap text-muted-foreground">
                            {t('portal.parent.switch_child')}
                        </span>
                        <Select value={isAllSelected ? 'all' : String(activeChild.id)} onValueChange={handleChildChange}>
                            <SelectTrigger className="bg-background">
                                <SelectValue placeholder={t('portal.parent.select_child_placeholder')} />
                            </SelectTrigger>
                            <SelectContent>
                                {allowAll && (
                                    <SelectItem value="all">
                                        {isAr ? 'جميع الأبناء' : 'All Children'}
                                    </SelectItem>
                                )}
                                {childrenList.map((child) => {
                                    const name = pickLocale(isAr, child.full_name_en, child.full_name_ar);
                                    const grade = pickLocale(isAr, child.grade_level_en, child.grade_level_ar);
                                    return (
                                        <SelectItem key={child.id} value={String(child.id)}>
                                            <span className="inline-flex items-center gap-2">
                                                <UserAvatar src={child.photo_url} name={name} size="xs" />
                                                <span>
                                                    {name}
                                                    {grade ? ` — ${grade}` : ''}
                                                </span>
                                            </span>
                                        </SelectItem>
                                    );
                                })}
                            </SelectContent>
                        </Select>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
