import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowRight,
    Award,
    Camera,
    ClipboardCheck,
    ClipboardList,
    GraduationCap,
    UserCheck,
    Users,
    Wallet,
} from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/feedback/empty-state';
import { OfficialPhotoUploadModal } from '@/components/shared/official-photo-upload-modal';
import { PageHeader } from '@/components/shared/page-header';
import { UserAvatar } from '@/components/shared/user-avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardFooter, CardHeader } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';
import { ChildSwitcherBar } from './components/child-switcher-bar';
import type { AttendanceSummary, ChildFinancialSummary, ParentPortalBaseProps } from './types';
import { formatCurrency, getInitials, pickLocale } from './types';

type ChildOverviewCard = {
    id: number;
    student_number: string | null;
    full_name_en: string;
    full_name_ar: string;
    photo_url: string | null;
    relationship_type: string | null;
    grade_level_en: string | null;
    grade_level_ar: string | null;
    class_name_en: string | null;
    class_name_ar: string | null;
    branch_name_en: string | null;
    branch_name_ar: string | null;
    can_view_financial: boolean;
    can_receive_notifications: boolean;
    attendance_rate: number;
    attendance_summary: AttendanceSummary;
    pending_homework_count: number;
    upcoming_exams_count: number;
    latest_result_percentage: number | null;
    open_summons_count: number;
    financial_summary: ChildFinancialSummary | null;
    switch_url: string;
};

type Props = ParentPortalBaseProps & {
    children_cards: ChildOverviewCard[];
};

export default function ParentChildrenPage({ children, selectedChild, selected_child_id, children_cards }: Props) {
    const { t, locale } = useLocale();
    const isAr = locale === 'ar';
    const [photoChild, setPhotoChild] = useState<ChildOverviewCard | null>(null);

    useBreadcrumbs([
        { title: t('portal.parent.title'), href: '/portal/parent' },
        { title: t('portal.parent.children_title'), href: '/portal/parent/children' },
    ]);

    return (
        <div className="space-y-6">
            <Head title={t('portal.parent.children_title')} />

            <PageHeader
                title={t('portal.parent.children_title')}
                description={t('portal.parent.children_subtitle')}
            />

            <ChildSwitcherBar childrenList={children} selectedChild={selectedChild} />

            {children_cards.length === 0 ? (
                <EmptyState
                    icon={Users}
                    title={t('portal.parent.no_linked_children_title')}
                    description={t('portal.parent.no_linked_children_desc')}
                />
            ) : (
                <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    {children_cards.map((card) => {
                        const childName = pickLocale(isAr, card.full_name_en, card.full_name_ar);
                        const gradeLabel = pickLocale(isAr, card.grade_level_en, card.grade_level_ar);
                        const classLabel = pickLocale(isAr, card.class_name_en, card.class_name_ar);
                        const branchLabel = pickLocale(isAr, card.branch_name_en, card.branch_name_ar);
                        const isSelected = selected_child_id === card.id;

                        return (
                            <Card
                                key={card.id}
                                className={isSelected ? 'border-primary/40 ring-1 ring-primary/20' : undefined}
                            >
                                <CardHeader className="pb-3">
                                    <div className="flex items-start gap-3.5">
                                        <UserAvatar
                                            src={card.photo_url}
                                            name={childName}
                                            size="lg"
                                            editable
                                            onClick={() => setPhotoChild(card)}
                                            ariaLabel={isAr ? 'رفع صورة الطالب' : 'Upload Child Photo'}
                                        />
                                        <div className="min-w-0 flex-1 space-y-1">
                                            <div className="flex items-center justify-between gap-2">
                                                <h3 className="truncate text-base font-semibold">{childName}</h3>
                                                {isSelected && (
                                                    <Badge variant="default" className="shrink-0 text-[11px]">
                                                        {t('portal.parent.active_child_badge')}
                                                    </Badge>
                                                )}
                                            </div>
                                            <div className="flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground">
                                                {card.student_number && (
                                                    <span className="font-mono">{card.student_number}</span>
                                                )}
                                                {(gradeLabel || classLabel) && (
                                                    <span className="inline-flex items-center gap-1">
                                                        <GraduationCap className="size-3.5" />
                                                        {[gradeLabel, classLabel].filter(Boolean).join(' • ')}
                                                    </span>
                                                )}
                                            </div>
                                            {branchLabel && (
                                                <Badge variant="secondary" className="text-[11px] font-normal">
                                                    {branchLabel}
                                                </Badge>
                                            )}
                                        </div>
                                    </div>
                                </CardHeader>

                                <CardContent className="space-y-3">
                                    <div className="grid grid-cols-2 gap-2.5">
                                        <div className="rounded-lg border bg-muted/20 p-2.5">
                                            <p className="flex items-center gap-1 text-[11px] text-muted-foreground">
                                                <UserCheck className="size-3.5 text-primary" />
                                                {t('portal.parent.kpi_attendance_rate')}
                                            </p>
                                            <p className="mt-1 text-base font-bold text-primary">
                                                {card.attendance_rate}%
                                            </p>
                                        </div>

                                        <div className="rounded-lg border bg-muted/20 p-2.5">
                                            <p className="flex items-center gap-1 text-[11px] text-muted-foreground">
                                                <ClipboardList className="size-3.5 text-blue-600" />
                                                {t('portal.parent.kpi_upcoming_homework')}
                                            </p>
                                            <p className="mt-1 text-base font-bold">{card.pending_homework_count}</p>
                                        </div>

                                        <div className="rounded-lg border bg-muted/20 p-2.5">
                                            <p className="flex items-center gap-1 text-[11px] text-muted-foreground">
                                                <ClipboardCheck className="size-3.5 text-violet-600" />
                                                {t('portal.parent.kpi_upcoming_exams')}
                                            </p>
                                            <p className="mt-1 text-base font-bold">{card.upcoming_exams_count}</p>
                                        </div>

                                        <div className="rounded-lg border bg-muted/20 p-2.5">
                                            <p className="flex items-center gap-1 text-[11px] text-muted-foreground">
                                                <AlertTriangle className="size-3.5 text-rose-600" />
                                                {t('portal.parent.kpi_open_summons')}
                                            </p>
                                            <p className="mt-1 text-base font-bold">{card.open_summons_count}</p>
                                        </div>
                                    </div>

                                    {card.latest_result_percentage !== null && (
                                        <div className="flex items-center justify-between rounded-lg border px-3 py-2 text-xs">
                                            <span className="flex items-center gap-1.5 text-muted-foreground">
                                                <Award className="size-3.5 text-primary" />
                                                {t('portal.parent.latest_result')}
                                            </span>
                                            <span className="font-semibold">{card.latest_result_percentage}%</span>
                                        </div>
                                    )}

                                    {card.financial_summary !== null && (
                                        <div className="flex items-center justify-between rounded-lg border border-emerald-200/70 bg-emerald-50/40 px-3 py-2 text-xs">
                                            <span className="flex items-center gap-1.5 text-muted-foreground">
                                                <Wallet className="size-3.5 text-emerald-700" />
                                                {t('portal.parent.kpi_financial_balance')}
                                            </span>
                                            <span className="font-semibold">
                                                {formatCurrency(
                                                    card.financial_summary.outstanding_balance,
                                                    card.financial_summary.currency_code,
                                                    locale,
                                                )}
                                            </span>
                                        </div>
                                    )}
                                </CardContent>

                                <CardFooter className="flex flex-col gap-2 pt-0">
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        className="w-full"
                                        onClick={() => setPhotoChild(card)}
                                        data-test={`parent-upload-child-photo-${card.id}`}
                                    >
                                        <Camera className="me-1.5 size-4" />
                                        {isAr ? 'رفع / تحديث صورة الطالب' : 'Upload / Update Child Photo'}
                                    </Button>
                                    <Button variant={isSelected ? 'secondary' : 'default'} className="w-full" asChild>
                                        <Link href={card.switch_url}>
                                            {t('portal.parent.switch_to_child_btn')}
                                            <ArrowRight className="ms-1.5 size-4 rtl:rotate-180" />
                                        </Link>
                                    </Button>
                                </CardFooter>
                            </Card>
                        );
                    })}
                </div>
            )}

            {photoChild && (
                <OfficialPhotoUploadModal
                    open={Boolean(photoChild)}
                    onOpenChange={(open) => {
                        if (!open) setPhotoChild(null);
                    }}
                    uploadUrl={`/portal/parent/children/${photoChild.id}/photo`}
                    currentPhotoUrl={photoChild.photo_url}
                    subjectName={pickLocale(isAr, photoChild.full_name_en, photoChild.full_name_ar)}
                    canOverrideOffWhite={false}
                />
            )}
        </div>
    );
}
