import { Head } from '@inertiajs/react';
import { Printer, QrCode } from 'lucide-react';
import { LtrText } from '@/components/shared/ltr-text';
import { PageHeader } from '@/components/shared/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { useLocale } from '@/lib/i18n';

type ClassCardData = {
    enrollment_id: number;
    enrollment_number: string;
    enrollment_status: string;
    student_number: string | null;
    name_en: string;
    name_ar: string;
    academic_year?: { name_en: string; name_ar: string } | null;
    branch?: { name_en: string; name_ar: string } | null;
    stage?: { name_en: string; name_ar: string } | null;
    grade_level?: { name_en: string; name_ar: string } | null;
    school_class?: { name_en: string; name_ar: string; code: string } | null;
    class_teacher?: { en: string; ar: string } | null;
    qr_verify_url: string;
};

type Props = {
    cards: ClassCardData[];
    batchTitle: string | null;
    school: {
        name_en: string;
        name_ar: string;
        logo_url: string | null;
        primary_color: string;
    };
};

export default function StudentClassCardPage({ cards, batchTitle, school }: Props) {
    const { locale, t, localized, enumLabel } = useLocale();

    useBreadcrumbs([
        { title: t('students.section'), href: '/students' },
        { title: t('students.cards.title'), href: '/students/enrollments' },
    ]);

    return (
        <>
            <Head title={t('students.cards.title')} />
            <div className="print:hidden">
                <PageHeader
                    title={batchTitle ? `${t('students.cards.title')} — ${batchTitle}` : t('students.cards.title')}
                    description={t('students.cards.description')}
                    actions={
                        <Button onClick={() => window.print()}>
                            <Printer className="me-1.5 h-4 w-4" />
                            {t('students.cards.print')}
                        </Button>
                    }
                />
            </div>

            <div className="grid gap-6 md:grid-cols-2 print:grid-cols-2 print:gap-4">
                {cards.map((card) => (
                    <Card key={card.enrollment_id} className="break-inside-avoid overflow-hidden border-2">
                        <div
                            className="flex items-center justify-between px-4 py-3 text-white"
                            style={{ backgroundColor: school.primary_color }}
                        >
                            <div className="flex items-center gap-3">
                                {school.logo_url && <img src={school.logo_url} alt={school.name_en} className="h-9 w-9 rounded bg-white p-0.5 object-contain" />}
                                <div>
                                    <div className="text-sm font-bold">{locale === 'ar' ? school.name_ar : school.name_en}</div>
                                    <div className="text-xs opacity-90">{t('students.cards.title')}</div>
                                </div>
                            </div>
                            <Badge variant="secondary">{localized(card.academic_year)}</Badge>
                        </div>

                        <CardContent className="grid gap-3 p-4 text-sm sm:grid-cols-3">
                            <div className="space-y-1.5 sm:col-span-2">
                                <div className="text-base font-bold">{locale === 'ar' ? card.name_ar || card.name_en : card.name_en || card.name_ar}</div>
                                <div>
                                    <span className="text-muted-foreground">{t('students.directory.student_number')}:</span>{' '}
                                    <LtrText className="font-mono font-semibold">{card.student_number ?? '—'}</LtrText>
                                </div>
                                <div>
                                    <span className="text-muted-foreground">{t('academic.offerings.branch')}:</span> {localized(card.branch)}
                                </div>
                                <div>
                                    <span className="text-muted-foreground">{t('navigation.educational_stages')}:</span> {localized(card.stage)}
                                </div>
                                <div>
                                    <span className="text-muted-foreground">{t('navigation.grade_levels')}:</span> {localized(card.grade_level)}
                                </div>
                                <div>
                                    <span className="text-muted-foreground">{t('navigation.academic_classes')}:</span>{' '}
                                    {card.school_class ? localized(card.school_class) : t('students.enrollments.unassigned')}
                                </div>
                                {card.class_teacher && (
                                    <div>
                                        <span className="text-muted-foreground">{t('students.cards.class_teacher')}:</span>{' '}
                                        {locale === 'ar' ? card.class_teacher.ar || card.class_teacher.en : card.class_teacher.en || card.class_teacher.ar}
                                    </div>
                                )}
                                <div>
                                    <Badge variant="outline">{enumLabel('enrollment_status', card.enrollment_status)}</Badge>
                                </div>
                            </div>

                            <div className="flex flex-col items-center justify-center rounded border bg-muted/30 p-3 text-center">
                                <QrCode className="mb-1.5 h-14 w-14 text-foreground" />
                                <span className="text-[11px] font-medium">{t('students.cards.verified_qr')}</span>
                                <LtrText className="mt-1 font-mono text-[10px] text-muted-foreground">{card.enrollment_number}</LtrText>
                            </div>
                        </CardContent>
                    </Card>
                ))}
            </div>
        </>
    );
}
