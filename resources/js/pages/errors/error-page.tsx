import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    Clock,
    Home,
    RefreshCw,
    SearchX,
    ServerCrash,
    ShieldOff,
    Wrench,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useLocale } from '@/lib/i18n';

type Props = {
    status: number;
    message?: string | null;
    homeUrl?: string;
};

const ERROR_META: Record<
    number,
    {
        icon: typeof AlertTriangle;
        titleEn: string;
        titleAr: string;
        descEn: string;
        descAr: string;
    }
> = {
    403: {
        icon: ShieldOff,
        titleEn: 'Access Restricted',
        titleAr: 'غير مصرح بالوصول',
        descEn: 'You do not have permission to view this page or perform this action.',
        descAr: 'عذراً، ليس لديك الصلاحية اللازمة لعرض هذه الصفحة أو تنفيذ هذا الإجراء.',
    },
    404: {
        icon: SearchX,
        titleEn: 'Page Not Found',
        titleAr: 'الصفحة غير موجودة',
        descEn: 'The page or record you are looking for could not be found or may have been moved.',
        descAr: 'الصفحة أو السجل الذي تبحث عنه غير موجود أو ربما تم نقله.',
    },
    419: {
        icon: Clock,
        titleEn: 'Session Expired',
        titleAr: 'انتهت صلاحية الجلسة',
        descEn: 'Your session has expired for security reasons. Please reload the page and try again.',
        descAr: 'انتهت صلاحية جلستك لأسباب أمنية. يرجى إعادة تحميل الصفحة والمحاولة مرة أخرى.',
    },
    429: {
        icon: AlertTriangle,
        titleEn: 'Too Many Requests',
        titleAr: 'طلبات كثيرة جداً',
        descEn: 'You have sent too many requests in a short period. Please wait a moment and try again.',
        descAr: 'لقد أرسلت عدداً كبيراً من الطلبات في وقت قصير. يرجى الانتظار قليلاً ثم المحاولة مرة أخرى.',
    },
    500: {
        icon: ServerCrash,
        titleEn: 'Unexpected Server Error',
        titleAr: 'خطأ غير متوقع في الخادم',
        descEn: 'Something went wrong on our end. Our technical team has been notified.',
        descAr: 'حدث خطأ غير متوقع أثناء معالجة طلبك. يرجى المحاولة مرة أخرى بعد قليل.',
    },
    503: {
        icon: Wrench,
        titleEn: 'Service Temporarily Unavailable',
        titleAr: 'النظام تحت الصيانة مؤقتاً',
        descEn: 'The school platform is currently undergoing scheduled maintenance. Please check back shortly.',
        descAr: 'المنصة المدرسية قيد الصيانة المجدولة حالياً. يرجى المحاولة مرة أخرى بعد قليل.',
    },
};

export default function ErrorPage({ status, message, homeUrl = '/dashboard' }: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';
    const meta = ERROR_META[status] ?? ERROR_META[500];
    const Icon = meta.icon;

    return (
        <div
            className="flex min-h-screen items-center justify-center bg-muted/30 p-4"
            dir={isAr ? 'rtl' : 'ltr'}
        >
            <Head title={`${status} — ${isAr ? meta.titleAr : meta.titleEn}`} />

            <Card className="w-full max-w-md border-border/80 bg-white shadow-sm" data-test={`error-page-${status}`}>
                <CardContent className="space-y-5 p-6 text-center sm:p-8">
                    <div className="mx-auto flex size-16 items-center justify-center rounded-2xl bg-primary/10 text-primary">
                        <Icon className="size-8" />
                    </div>

                    <div className="space-y-2">
                        <Badge variant="outline" className="font-mono text-xs">
                            HTTP {status}
                        </Badge>
                        <h1 className="text-xl font-bold text-foreground">
                            {isAr ? meta.titleAr : meta.titleEn}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {isAr ? meta.descAr : meta.descEn}
                        </p>
                        {message && (
                            <p className="rounded-md bg-muted/50 px-3 py-1.5 text-xs text-muted-foreground">
                                {message}
                            </p>
                        )}
                    </div>

                    <div className="flex flex-wrap items-center justify-center gap-2 pt-2">
                        <Button asChild size="sm">
                            <Link href={homeUrl}>
                                <Home className="me-1.5 size-4" />
                                {isAr ? 'العودة للرئيسية' : 'Back to Dashboard'}
                            </Link>
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={() => window.history.back()}
                        >
                            <ArrowLeft className="me-1.5 size-4" />
                            {isAr ? 'رجوع' : 'Go Back'}
                        </Button>
                        {(status === 419 || status === 500 || status === 503) && (
                            <Button
                                type="button"
                                size="sm"
                                variant="secondary"
                                onClick={() => window.location.reload()}
                            >
                                <RefreshCw className="me-1.5 size-4" />
                                {isAr ? 'إعادة التحميل' : 'Reload'}
                            </Button>
                        )}
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
