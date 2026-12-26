import { Head, Link } from '@inertiajs/react';
import { CheckCircle2, FileText, Loader2, XCircle } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useLocale } from '@/lib/i18n';

type Props = {
    attemptId: number | null;
    initialStatus: string;
    reference: string | null;
    amount: string | null;
    currency: string | null;
    failureReason: string | null;
    receiptUrl: string | null;
};

export default function ParentPaymentCallbackPage({
    attemptId,
    initialStatus,
    reference,
    amount,
    currency,
    failureReason: initialReason,
    receiptUrl,
}: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';

    const [status, setStatus] = useState(initialStatus);
    const [failureReason, setFailureReason] = useState(initialReason);

    useEffect(() => {
        if (!attemptId || status !== 'pending') return;

        const timer = window.setInterval(async () => {
            try {
                const res = await fetch(`/portal/parent/payments/attempts/${attemptId}/status`, {
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) return;
                const data = (await res.json()) as { status?: string; failure_reason?: string | null };
                if (data.status && data.status !== 'pending') {
                    setStatus(data.status);
                    setFailureReason(data.failure_reason ?? null);
                    window.clearInterval(timer);
                }
            } catch {
                // retry on next tick
            }
        }, 3000);

        return () => window.clearInterval(timer);
    }, [attemptId, status]);

    return (
        <div className="mx-auto max-w-xl py-10">
            <Head title={isAr ? 'حالة الدفع' : 'Payment Verification'} />

            <Card className="bg-white text-center">
                <CardHeader>
                    <CardTitle className="text-xl">
                        {status === 'succeeded'
                            ? isAr
                                ? 'تم تأكيد الدفع بنجاح'
                                : 'Payment Confirmed'
                            : status === 'failed' || status === 'cancelled'
                              ? isAr
                                  ? 'لم تكتمل عملية الدفع'
                                  : 'Payment Not Completed'
                              : isAr
                                ? 'جارٍ التحقق من عملية الدفع...'
                                : 'Verifying Payment...'}
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                    <div className="flex justify-center">
                        {status === 'succeeded' ? (
                            <CheckCircle2 className="h-14 w-14 text-emerald-600" />
                        ) : status === 'failed' || status === 'cancelled' ? (
                            <XCircle className="h-14 w-14 text-destructive" />
                        ) : (
                            <Loader2 className="h-14 w-14 animate-spin text-primary" />
                        )}
                    </div>

                    {reference && (
                        <p className="font-mono text-sm text-muted-foreground" dir="ltr">
                            {reference} {amount ? `· ${amount} ${currency ?? ''}` : ''}
                        </p>
                    )}

                    {failureReason && <p className="text-sm text-destructive">{failureReason}</p>}

                    <div className="flex flex-wrap justify-center gap-2 pt-2">
                        {status === 'succeeded' && receiptUrl && (
                            <Button asChild>
                                <a href={receiptUrl} target="_blank" rel="noreferrer">
                                    <FileText className="me-1.5 h-4 w-4" />
                                    {isAr ? 'تحميل إيصال السداد PDF' : 'Download PDF Receipt'}
                                </a>
                            </Button>
                        )}
                        <Button variant="outline" asChild>
                            <Link href="/portal/parent/fees">
                                {isAr ? 'العودة إلى المصروفات' : 'Back to My Fees'}
                            </Link>
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
