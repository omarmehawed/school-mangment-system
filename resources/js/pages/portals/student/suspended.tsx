import { Head, router } from '@inertiajs/react';
import { CalendarClock, FileWarning, Lock, LogOut, Mail, Phone, ShieldAlert, Wallet } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useLocale } from '@/lib/i18n';

type Props = {
    suspensionType?: string | null;
    reason?: string | null;
    suspendedUntil?: string | null;
    suspendedAt?: string | null;
    school: {
        name_en: string;
        name_ar: string;
        phone?: string | null;
        email?: string | null;
    };
};

const TYPE_META: Record<
    string,
    { labelEn: string; labelAr: string; msgEn: string; msgAr: string; icon: typeof Lock }
> = {
    financial: {
        labelEn: 'Financial Hold',
        labelAr: 'إيقاف مالي',
        msgEn: 'Your account is temporarily suspended due to outstanding tuition or platform fees. Please ask your parent/guardian to settle the balance and request reactivation from the school.',
        msgAr: 'حسابك موقوف مؤقتاً لوجود مصروفات دراسية / رسوم منصة مستحقة. يرجى مراجعة ولي الأمر لسداد المصروفات وطلب إعادة التفعيل من إدارة المدرسة.',
        icon: Wallet,
    },
    disciplinary: {
        labelEn: 'Disciplinary Suspension',
        labelAr: 'إيقاف سلوكي / تأديبي',
        msgEn: 'Your account is temporarily suspended for disciplinary reasons. Please contact Student Affairs for details.',
        msgAr: 'تم إيقاف حسابك مؤقتاً لأسباب سلوكية أو تأديبية. يرجى مراجعة شؤون الطلاب للتفاصيل.',
        icon: ShieldAlert,
    },
    missing_documents: {
        labelEn: 'Missing Official Documents',
        labelAr: 'نقص مستندات وأوراق رسمية',
        msgEn: 'Your account is temporarily paused until required official student documents are submitted by your guardian to Student Affairs.',
        msgAr: 'حسابك موقوف مؤقتاً لحين استكمال الأوراق والمستندات الرسمية المطلوبة عبر ولي الأمر أو شؤون الطلاب.',
        icon: FileWarning,
    },
    administrative: {
        labelEn: 'Administrative Hold',
        labelAr: 'إيقاف إداري',
        msgEn: 'Your account is currently paused for administrative reasons (transfer, withdrawal, or enrollment freeze). Please contact school administration.',
        msgAr: 'حسابك موقوف حالياً لأسباب إدارية (تحويل أو سحب ملف أو تجميد قيد). يرجى مراجعة إدارة المدرسة.',
        icon: Lock,
    },
    other: {
        labelEn: 'Account Paused',
        labelAr: 'إيقاف مؤقت للحساب',
        msgEn: 'Your account is temporarily suspended. Please contact the school administration for assistance.',
        msgAr: 'حسابك موقوف مؤقتاً. يرجى مراجعة إدارة المدرسة للمساعدة.',
        icon: Lock,
    },
};

export default function StudentSuspendedPage({ suspensionType, reason, suspendedUntil, school }: Props) {
    const { locale, formatDateTime } = useLocale();
    const isAr = locale === 'ar';
    const meta = TYPE_META[suspensionType || 'financial'] ?? TYPE_META.other;
    const Icon = meta.icon;

    return (
        <div className="flex min-h-[75vh] items-center justify-center p-4" dir={isAr ? 'rtl' : 'ltr'}>
            <Head title={isAr ? 'الحساب موقوف مؤقتاً' : 'Account Temporarily Suspended'} />

            <Card className="w-full max-w-lg border-amber-300 shadow-sm" data-test="student-suspended-lock-card">
                <CardContent className="space-y-5 p-6 text-center sm:p-8">
                    <div className="mx-auto flex size-16 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                        <Icon className="size-8" />
                    </div>

                    <div className="space-y-2">
                        <Badge variant="outline" className="border-amber-400 bg-amber-50 text-amber-900">
                            {isAr ? meta.labelAr : meta.labelEn}
                        </Badge>
                        <h1 className="text-xl font-bold text-foreground">
                            {isAr ? 'حسابك موقوف مؤقتاً' : 'Your Account is Temporarily Suspended'}
                        </h1>
                        <p className="text-sm leading-relaxed text-muted-foreground">
                            {isAr ? meta.msgAr : meta.msgEn}
                        </p>
                        {reason && (
                            <p className="rounded-md bg-muted/60 px-3 py-1.5 text-xs text-muted-foreground">
                                {isAr ? 'ملاحظة الإدارة:' : 'Administration Note:'} {reason}
                            </p>
                        )}
                        {suspendedUntil && (
                            <p className="inline-flex items-center gap-1.5 rounded-md bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-900">
                                <CalendarClock className="size-3.5" />
                                {isAr ? 'ينتهي الإيقاف تلقائياً في:' : 'Automatically expires on:'}{' '}
                                <span dir="ltr">{formatDateTime(suspendedUntil)}</span>
                            </p>
                        )}
                    </div>

                    <div className="rounded-xl border bg-muted/20 p-4 text-sm">
                        <p className="font-semibold text-foreground">{isAr ? school.name_ar : school.name_en}</p>
                        <div className="mt-2 flex flex-wrap items-center justify-center gap-4 text-xs text-muted-foreground">
                            {school.phone && (
                                <span className="inline-flex items-center gap-1" dir="ltr">
                                    <Phone className="size-3.5" />
                                    {school.phone}
                                </span>
                            )}
                            {school.email && (
                                <span className="inline-flex items-center gap-1" dir="ltr">
                                    <Mail className="size-3.5" />
                                    {school.email}
                                </span>
                            )}
                        </div>
                    </div>

                    <div className="pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => router.post('/logout')}
                            data-test="suspended-logout-btn"
                        >
                            <LogOut className="me-2 size-4" />
                            {isAr ? 'تسجيل الخروج' : 'Sign Out'}
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
