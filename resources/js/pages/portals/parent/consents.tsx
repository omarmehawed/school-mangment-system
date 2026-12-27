import { Head, router, useForm } from '@inertiajs/react';
import {
    CheckCircle2,
    Clock,
    FileSignature,
    FileText,
} from 'lucide-react';
import { useState } from 'react';
import { FormDialog } from '@/components/forms/form-dialog';
import { PageHeader } from '@/components/shared/page-header';
import { SignaturePad } from '@/components/shared/signature-pad';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { useLocale } from '@/lib/i18n';

type ConsentItem = {
    id: number;
    student_id: number;
    student_name_en: string;
    student_name_ar: string;
    title_en: string;
    title_ar: string;
    body_en: string;
    body_ar: string;
    response_mode: 'approve_or_decline' | 'acknowledge_only';
    form_status: string;
    deadline_at: string | null;
    other_fee: { name_en: string; name_ar: string; amount: string; currency_code: string } | null;
    decision: 'pending' | 'approved' | 'declined' | 'acknowledged';
    notes: string | null;
    signed_at: string | null;
    verification_code: string | null;
    pdf_url: string | null;
};

type Props = {
    children: Array<{ id: number; name_en: string; name_ar: string; grade_en: string; grade_ar: string }>;
    selectedChildId: string;
    responses: ConsentItem[];
};

export default function ParentConsentsPage({ children, selectedChildId, responses }: Props) {
    const { locale, formatDateTime } = useLocale();
    const isAr = locale === 'ar';
    const [activeItem, setActiveItem] = useState<ConsentItem | null>(null);

    const signForm = useForm({
        decision: 'approved',
        signature: '',
        notes: '',
    });

    const openSignModal = (item: ConsentItem) => {
        setActiveItem(item);
        signForm.setData({
            decision: item.response_mode === 'acknowledge_only' ? 'acknowledged' : 'approved',
            signature: '',
            notes: '',
        });
    };

    const submitSign = () => {
        if (!activeItem) return;
        signForm.post(`/portal/parent/consents/${activeItem.id}/sign`, {
            preserveScroll: true,
            onSuccess: () => setActiveItem(null),
        });
    };

    const pending = responses.filter((r) => r.decision === 'pending');
    const completed = responses.filter((r) => r.decision !== 'pending');

    return (
        <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={isAr ? 'الإقرارات والموافقات الرقمية' : 'Digital Consent Forms'} />

            <PageHeader
                title={isAr ? 'الإقرارات والموافقات الرقمية' : 'Digital Consent Forms'}
                description={
                    isAr
                        ? 'راجع ووقّع الإقرارات المدرسية إلكترونياً لأبنائك وحمّل النسخة المعتمدة PDF في أي وقت.'
                        : 'Review and digitally sign school consent forms for your children and download official PDFs.'
                }
            />

            {children.length > 1 && (
                <div className="flex flex-wrap gap-2">
                    <Button
                        size="sm"
                        variant={selectedChildId === 'all' ? 'default' : 'outline'}
                        onClick={() => router.get('/portal/parent/consents', {}, { preserveState: true })}
                    >
                        {isAr ? 'جميع الأبناء' : 'All Children'}
                    </Button>
                    {children.map((c) => (
                        <Button
                            key={c.id}
                            size="sm"
                            variant={selectedChildId === String(c.id) ? 'default' : 'outline'}
                            onClick={() => router.get('/portal/parent/consents', { child_id: c.id }, { preserveState: true })}
                        >
                            {isAr ? c.name_ar : c.name_en}
                        </Button>
                    ))}
                </div>
            )}

            {/* Pending Forms */}
            <div className="space-y-3">
                <h2 className="flex items-center gap-2 text-sm font-semibold text-amber-800">
                    <Clock className="size-4" />
                    {isAr ? `بانتظار التوقيع (${pending.length})` : `Pending Your Signature (${pending.length})`}
                </h2>
                {pending.length === 0 ? (
                    <Card className="bg-white">
                        <CardContent className="p-6 text-center text-sm text-muted-foreground">
                            {isAr ? 'لا توجد إقرارات معلقة حالياً.' : 'No pending consent forms at the moment.'}
                        </CardContent>
                    </Card>
                ) : (
                    pending.map((item) => (
                        <Card key={item.id} className="border-amber-200 bg-amber-50/40">
                            <CardHeader className="pb-2">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <CardTitle className="text-base">{isAr ? item.title_ar : item.title_en}</CardTitle>
                                    <Badge variant="outline">{isAr ? item.student_name_ar : item.student_name_en}</Badge>
                                </div>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                <p className="text-sm text-slate-700 whitespace-pre-line">{isAr ? item.body_ar : item.body_en}</p>
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                        {item.deadline_at && <Badge variant="secondary" dir="ltr">{isAr ? 'آخر موعد:' : 'Deadline:'} {item.deadline_at}</Badge>}
                                        {item.other_fee && (
                                            <Badge variant="outline" dir="ltr">
                                                {isAr ? item.other_fee.name_ar : item.other_fee.name_en}: {item.other_fee.amount} {item.other_fee.currency_code}
                                            </Badge>
                                        )}
                                    </div>
                                    <Button size="sm" onClick={() => openSignModal(item)} disabled={item.form_status !== 'published'}>
                                        <FileSignature className="me-1.5 size-4" />
                                        {isAr ? 'مراجعة وتوقيع الآن' : 'Review & Sign Now'}
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>

            {/* Completed / Signed Forms */}
            {completed.length > 0 && (
                <div className="space-y-3">
                    <h2 className="flex items-center gap-2 text-sm font-semibold text-emerald-800">
                        <CheckCircle2 className="size-4" />
                        {isAr ? `الإقرارات الموقّعة (${completed.length})` : `Signed Consent Forms (${completed.length})`}
                    </h2>
                    {completed.map((item) => (
                        <Card key={item.id} className="bg-white">
                            <CardContent className="flex flex-col justify-between gap-3 p-4 sm:flex-row sm:items-center">
                                <div className="space-y-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="font-semibold">{isAr ? item.title_ar : item.title_en}</span>
                                        <Badge variant="outline">{isAr ? item.student_name_ar : item.student_name_en}</Badge>
                                        <Badge className={item.decision === 'declined' ? 'bg-rose-600 text-white' : 'bg-emerald-600 text-white'}>
                                            {item.decision === 'approved'
                                                ? (isAr ? 'موافق' : 'Approved')
                                                : item.decision === 'declined'
                                                  ? (isAr ? 'غير موافق' : 'Declined')
                                                  : (isAr ? 'تم العلم والتوقيع' : 'Acknowledged')}
                                        </Badge>
                                    </div>
                                    <p className="text-xs text-muted-foreground" dir="ltr">
                                        {item.signed_at ? formatDateTime(item.signed_at) : ''} · {item.verification_code}
                                    </p>
                                </div>
                                {item.pdf_url && (
                                    <Button asChild size="sm" variant="outline">
                                        <a href={item.pdf_url} target="_blank" rel="noreferrer">
                                            <FileText className="me-1.5 size-4" />
                                            {isAr ? 'تحميل الإقرار الموقع PDF' : 'Download Signed PDF'}
                                        </a>
                                    </Button>
                                )}
                            </CardContent>
                        </Card>
                    ))}
                </div>
            )}

            {/* Live Signature Modal */}
            <FormDialog
                open={activeItem !== null}
                onOpenChange={(open) => !open && setActiveItem(null)}
                title={activeItem ? (isAr ? activeItem.title_ar : activeItem.title_en) : ''}
                submitLabel={isAr ? 'اعتماد التوقيع والإرسال' : 'Confirm & Submit Signature'}
                processing={signForm.processing}
                onSubmit={submitSign}
            >
                {activeItem && (
                    <div className="space-y-4">
                        <div className="rounded-lg border bg-slate-50 p-3 text-xs text-slate-700 whitespace-pre-line">
                            {isAr ? activeItem.body_ar : activeItem.body_en}
                        </div>

                        <div className="space-y-2">
                            <Label>{isAr ? 'قرار ولي الأمر' : 'Guardian Decision'}</Label>
                            {activeItem.response_mode === 'acknowledge_only' ? (
                                <div className="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-800">
                                    {isAr ? 'أقر بالعلم والموافقة على ما ورد أعلاه' : 'I acknowledge and confirm the above notice'}
                                </div>
                            ) : (
                                <div className="grid grid-cols-2 gap-2">
                                    <Button
                                        type="button"
                                        variant={signForm.data.decision === 'approved' ? 'default' : 'outline'}
                                        onClick={() => signForm.setData('decision', 'approved')}
                                    >
                                        {isAr ? 'موافق' : 'Approve'}
                                    </Button>
                                    <Button
                                        type="button"
                                        variant={signForm.data.decision === 'declined' ? 'destructive' : 'outline'}
                                        onClick={() => signForm.setData('decision', 'declined')}
                                    >
                                        {isAr ? 'غير موافق' : 'Decline'}
                                    </Button>
                                </div>
                            )}
                        </div>

                        <div className="space-y-1.5">
                            <Label>{isAr ? 'التوقيع الإلكتروني (باللمس أو القلم أو الفأرة)' : 'Digital Signature (Touch, Stylus, or Mouse)'}</Label>
                            <SignaturePad
                                onChange={(dataUrl) => signForm.setData('signature', dataUrl)}
                                clearLabel={isAr ? 'مسح وإعادة التوقيع' : 'Clear & Re-Sign'}
                                placeholder={isAr ? 'وقّع هنا بإصبعك أو القلم أو الفأرة...' : 'Sign here with finger, stylus, or mouse...'}
                            />
                            {signForm.errors.signature && (
                                <p className="text-xs text-rose-600">{signForm.errors.signature}</p>
                            )}
                        </div>

                        <div className="space-y-1.5">
                            <Label>{isAr ? 'ملاحظات إضافية (اختياري)' : 'Additional Notes (Optional)'}</Label>
                            <textarea
                                rows={2}
                                className="w-full rounded-md border border-input bg-background p-2 text-sm"
                                value={signForm.data.notes}
                                onChange={(e) => signForm.setData('notes', e.target.value)}
                            />
                        </div>
                    </div>
                )}
            </FormDialog>
        </div>
    );
}
