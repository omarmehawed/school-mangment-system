import { router } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeft,
    ArrowRight,
    Camera,
    Check,
    CheckCircle2,
    Loader2,
    ShieldCheck,
    Trash2,
    Upload,
    X,
} from 'lucide-react';
import { useRef, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { useLocale } from '@/lib/i18n';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    uploadUrl: string;
    deleteUrl?: string | null;
    currentPhotoUrl?: string | null;
    subjectName?: string | null;
    canOverrideOffWhite?: boolean;
};

type PreCheckResult = {
    status: 'idle' | 'checking' | 'valid' | 'invalid';
    message: string;
    whiteRatio?: number;
    dimensions?: { w: number; h: number };
};

const MIN_DIM = 250;
const MIN_WHITE_CHANNEL = 210;
const MAX_SATURATION = 35;
const MIN_WHITE_RATIO = 0.7;

async function runClientWhiteBgCheck(file: File, isAr: boolean): Promise<PreCheckResult> {
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        return {
            status: 'invalid',
            message: isAr
                ? 'يرجى اختيار صورة بصيغة JPEG أو PNG أو WebP فقط.'
                : 'Please select a JPEG, PNG, or WebP image.',
        };
    }

    if (file.size > 5 * 1024 * 1024) {
        return {
            status: 'invalid',
            message: isAr
                ? 'حجم الصورة يتجاوز الحد الأقصى المسموح (5 ميجابايت).'
                : 'Image file exceeds the 5MB maximum size limit.',
        };
    }

    const bitmapUrl = URL.createObjectURL(file);
    try {
        const img = await new Promise<HTMLImageElement>((resolve, reject) => {
            const el = new Image();
            el.onload = () => resolve(el);
            el.onerror = () => reject(new Error('load failed'));
            el.src = bitmapUrl;
        });

        const w = img.naturalWidth;
        const h = img.naturalHeight;

        if (w < MIN_DIM || h < MIN_DIM) {
            return {
                status: 'invalid',
                dimensions: { w, h },
                message: isAr
                    ? `دقة الصورة منخفضة جداً (${w}×${h}). الحد الأدنى المطلوب 250×250 بكسل.`
                    : `Image resolution is too low (${w}×${h}). Minimum required is 250×250px.`,
            };
        }

        const aspect = w / Math.max(1, h);
        if (aspect > 1.55 || aspect < 0.5) {
            return {
                status: 'invalid',
                dimensions: { w, h },
                message: isAr
                    ? 'يرجى رفع صورة شخصية مربعة أو طولية (الصور العريضة جداً غير مقبولة).'
                    : 'Please upload a portrait or square photo (wide banners are not accepted).',
            };
        }

        // Sample upper corners & top/side borders on an offscreen canvas
        const sampleW = Math.min(w, 240);
        const sampleH = Math.min(h, Math.round((h / w) * sampleW));
        const canvas = document.createElement('canvas');
        canvas.width = sampleW;
        canvas.height = sampleH;
        const ctx = canvas.getContext('2d');
        if (!ctx) {
            return {
                status: 'valid',
                dimensions: { w, h },
                message: isAr ? 'جاهزة للفحص والحفظ' : 'Ready to verify and save',
            };
        }

        // Fill white canvas first so transparent PNG corners count as white
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, sampleW, sampleH);
        ctx.drawImage(img, 0, 0, sampleW, sampleH);

        const data = ctx.getImageData(0, 0, sampleW, sampleH).data;
        const topBandH = Math.max(4, Math.floor(sampleH * 0.14));
        const sideBandW = Math.max(4, Math.floor(sampleW * 0.14));
        const upperLimitY = Math.max(topBandH, Math.floor(sampleH * 0.55));
        const step = 2;

        let total = 0;
        let whiteHits = 0;

        for (let y = 0; y < upperLimitY; y += step) {
            for (let x = 0; x < sampleW; x += step) {
                const inTop = y < topBandH;
                const inSide = x < sideBandW || x >= sampleW - sideBandW;
                if (!inTop && !inSide) continue;

                const idx = (y * sampleW + x) * 4;
                const r = data[idx];
                const g = data[idx + 1];
                const b = data[idx + 2];
                const maxC = Math.max(r, g, b);
                const minC = Math.min(r, g, b);

                total++;
                if (minC >= MIN_WHITE_CHANNEL && maxC - minC <= MAX_SATURATION) {
                    whiteHits++;
                }
            }
        }

        const ratio = total > 0 ? whiteHits / total : 0;
        if (ratio < MIN_WHITE_RATIO) {
            return {
                status: 'invalid',
                whiteRatio: ratio,
                dimensions: { w, h },
                message: isAr
                    ? 'الخلفية ليست بيضاء صافية أو الصورة غير رسمية — يرجى رفع صورة شخصية بخلفية بيضاء واضحة.'
                    : 'Background is not plain white. Please upload an official portrait photo on a clean white background.',
            };
        }

        return {
            status: 'valid',
            whiteRatio: ratio,
            dimensions: { w, h },
            message: isAr
                ? 'خلفية بيضاء صالحة — جاهزة للحفظ'
                : 'Valid white background — ready to save',
        };
    } catch {
        return {
            status: 'invalid',
            message: isAr ? 'تعذر قراءة ملف الصورة.' : 'Unable to read the selected image file.',
        };
    } finally {
        URL.revokeObjectURL(bitmapUrl);
    }
}

export function OfficialPhotoUploadModal({
    open,
    onOpenChange,
    uploadUrl,
    deleteUrl = null,
    currentPhotoUrl = null,
    subjectName = null,
    canOverrideOffWhite = false,
}: Props) {
    const { locale } = useLocale();
    const isAr = locale === 'ar';
    const fileInputRef = useRef<HTMLInputElement | null>(null);

    const [step, setStep] = useState<1 | 2>(1);
    const [selectedFile, setSelectedFile] = useState<File | null>(null);
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);
    const [preCheck, setPreCheck] = useState<PreCheckResult>({ status: 'idle', message: '' });
    const [allowOverride, setAllowOverride] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [serverError, setServerError] = useState<string | null>(null);

    const resetState = () => {
        setStep(1);
        setSelectedFile(null);
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        setPreviewUrl(null);
        setPreCheck({ status: 'idle', message: '' });
        setAllowOverride(false);
        setServerError(null);
    };

    const handleOpenChange = (next: boolean) => {
        if (!next) resetState();
        onOpenChange(next);
    };

    const handleFilePicked = async (file: File | null) => {
        if (!file) return;
        setServerError(null);
        setSelectedFile(file);
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        setPreviewUrl(URL.createObjectURL(file));
        setPreCheck({ status: 'checking', message: isAr ? 'جارٍ فحص الخلفية البيضاء...' : 'Checking white background...' });
        const result = await runClientWhiteBgCheck(file, isAr);
        setPreCheck(result);
    };

    const handleSave = () => {
        if (!selectedFile) return;
        if (preCheck.status === 'invalid' && !(canOverrideOffWhite && allowOverride)) {
            return;
        }
        setSubmitting(true);
        setServerError(null);
        router.post(
            uploadUrl,
            {
                photo: selectedFile,
                ...(canOverrideOffWhite && allowOverride ? { allow_off_white_override: 1 } : {}),
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    handleOpenChange(false);
                },
                onError: (errors) => {
                    setServerError(errors.photo ?? (isAr ? 'تعذر حفظ الصورة.' : 'Failed to save photo.'));
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const handleRemove = () => {
        if (!deleteUrl) return;
        setSubmitting(true);
        router.delete(deleteUrl, {
            preserveScroll: true,
            onSuccess: () => handleOpenChange(false),
            onFinish: () => setSubmitting(false),
        });
    };

    const canSubmit =
        selectedFile !== null &&
        !submitting &&
        (preCheck.status === 'valid' || (canOverrideOffWhite && allowOverride));

    return (
        <Dialog open={open} onOpenChange={handleOpenChange}>
            <DialogContent
                className="flex max-h-[90dvh] flex-col gap-0 overflow-hidden p-0 sm:max-w-2xl"
                data-test="official-photo-upload-modal"
            >
                <DialogHeader className="shrink-0 border-b px-4 py-3.5 sm:px-6 sm:py-4">
                    <DialogTitle className="flex items-center gap-2">
                        <Camera className="size-5 text-primary" />
                        {step === 1
                            ? isAr
                                ? 'تعليمات الصورة الشخصية الرسمية'
                                : 'Official Photo Guidelines'
                            : isAr
                              ? 'رفع ومعاينة الصورة الرسمية'
                              : 'Upload & Verify Official Photo'}
                    </DialogTitle>
                    <DialogDescription>
                        {subjectName ? (
                            <span className="font-medium text-foreground">{subjectName} — </span>
                        ) : null}
                        {step === 1
                            ? isAr
                                ? 'يجب أن تكون الصورة رسمية واضحة على خلفية بيضاء صافية (#FFFFFF). يمكنك استخدام صورة استوديو أو تعديل الخلفية لأبيض قبل الرفع.'
                                : 'Photo must be a formal portrait on a plain white background (#FFFFFF). You may use a studio photo or set a white background beforehand.'
                            : isAr
                              ? 'اختر الصورة للتحقق الفوري من الخلفية البيضاء ومعاينة ظهورها في الحساب وكارنيه الامتحانات.'
                              : 'Select your photo for instant white-background verification and live profile & exam card preview.'}
                    </DialogDescription>
                </DialogHeader>

                {step === 1 ? (
                    <div className="flex min-h-0 flex-1 flex-col">
                        <div className="flex-1 space-y-3 overflow-y-auto px-4 py-3 sm:px-6 sm:py-4">
                        {/* Animated Illustrated Do vs Don't Cards */}
                        <div className="grid grid-cols-2 gap-2.5 sm:gap-3">
                            {/* 1. DO: Official Portrait on White Background */}
                            <div className="relative overflow-hidden rounded-xl border-2 border-emerald-500/50 bg-emerald-50/40 p-2.5 transition-all duration-300 hover:shadow-sm sm:p-3.5">
                                <div className="mb-1.5 flex items-center justify-between gap-1">
                                    <Badge className="gap-1 bg-emerald-600 text-[10px] text-white hover:bg-emerald-600 sm:text-xs">
                                        <Check className="size-3 animate-bounce" />
                                        {isAr ? 'مقبول' : 'Accepted'}
                                    </Badge>
                                    <span className="hidden text-[10px] font-mono text-emerald-800 sm:inline">#FFFFFF</span>
                                </div>
                                <div className="mx-auto my-2 flex h-28 w-24 items-end justify-center overflow-hidden rounded-lg border border-slate-200 bg-white shadow-inner">
                                    <svg viewBox="0 0 100 115" className="h-24 w-24">
                                        <rect width="100" height="115" fill="#ffffff" />
                                        <circle cx="50" cy="40" r="18" fill="#e2b49a" />
                                        <path d="M32 36 C32 20 68 20 68 36 C64 28 36 28 32 36 Z" fill="#1e293b" />
                                        <circle cx="44" cy="40" r="2" fill="#0f172a" />
                                        <circle cx="56" cy="40" r="2" fill="#0f172a" />
                                        <path d="M44 48 Q50 53 56 48" stroke="#7c2d12" strokeWidth="2" fill="none" strokeLinecap="round" />
                                        <path d="M22 115 C22 82 32 72 50 72 C68 72 78 82 78 115 Z" fill="#1d4ed8" />
                                        <path d="M43 72 L50 85 L57 72 Z" fill="#ffffff" />
                                    </svg>
                                </div>
                                <p className="text-center text-xs font-semibold text-emerald-950">
                                    {isAr ? 'صورة رسمية واضحة بخلفية بيضاء' : 'Official Portrait on Plain White'}
                                </p>
                                <p className="mt-0.5 text-center text-[11px] text-emerald-800">
                                    {isAr ? 'وجه مستقيم وإضاءة واضحة وخلفية بيضاء صافية' : 'Front-facing head & shoulders on clean white'}
                                </p>
                            </div>

                            {/* 2. DON'T: Busy / Colored Background */}
                            <div className="relative overflow-hidden rounded-xl border border-rose-300 bg-rose-50/40 p-3.5 transition-all duration-300 hover:border-rose-400">
                                <div className="mb-2 flex items-center justify-between">
                                    <Badge variant="destructive" className="gap-1 text-[10px] sm:text-xs">
                                        <X className="size-3" />
                                        {isAr ? 'مرفوض' : 'Rejected'}
                                    </Badge>
                                </div>
                                <div className="relative mx-auto my-2 flex h-28 w-24 items-end justify-center overflow-hidden rounded-lg border border-rose-200 bg-gradient-to-br from-sky-400 via-amber-200 to-emerald-400">
                                    <svg viewBox="0 0 100 115" className="h-24 w-24">
                                        <circle cx="18" cy="22" r="10" fill="#fde047" opacity="0.85" />
                                        <rect x="68" y="14" width="22" height="40" fill="#0284c7" opacity="0.5" />
                                        <circle cx="50" cy="42" r="17" fill="#e2b49a" />
                                        <path d="M24 115 C24 84 34 74 50 74 C66 74 76 84 76 115 Z" fill="#334155" />
                                        <line x1="12" y1="12" x2="88" y2="103" stroke="#e11d48" strokeWidth="5" strokeLinecap="round" opacity="0.8" />
                                    </svg>
                                </div>
                                <p className="text-center text-xs font-semibold text-rose-950">
                                    {isAr ? 'خلفية ملونة أو مزدحمة' : 'Busy or Colored Background'}
                                </p>
                                <p className="mt-0.5 text-center text-[11px] text-rose-800">
                                    {isAr ? 'يُرفض تلقائياً أي خلفية غير بيضاء' : 'Colored walls, outdoors, or clutter are rejected'}
                                </p>
                            </div>

                            {/* 3. DON'T: Casual Selfie / Tilted Angle */}
                            <div className="relative overflow-hidden rounded-xl border border-rose-300 bg-rose-50/40 p-3.5 transition-all duration-300 hover:border-rose-400">
                                <div className="mb-2 flex items-center justify-between">
                                    <Badge variant="destructive" className="gap-1 text-[10px] sm:text-xs">
                                        <X className="size-3" />
                                        {isAr ? 'مرفوض' : 'Rejected'}
                                    </Badge>
                                </div>
                                <div className="mx-auto my-2 flex h-24 w-24 items-end justify-center overflow-hidden rounded-lg border border-rose-200 bg-slate-100">
                                    <svg viewBox="0 0 100 100" className="h-22 w-22">
                                        <g transform="rotate(-18 50 55)">
                                            <circle cx="50" cy="40" r="16" fill="#e2b49a" />
                                            <path d="M28 100 C28 74 36 66 50 66 C64 66 72 74 72 100 Z" fill="#475569" />
                                        </g>
                                        <line x1="14" y1="14" x2="86" y2="86" stroke="#e11d48" strokeWidth="5" strokeLinecap="round" opacity="0.8" />
                                    </svg>
                                </div>
                                <p className="text-center text-xs font-semibold text-rose-950">
                                    {isAr ? 'سيلفي أو زاوية مائلة' : 'Casual Selfie / Tilted Angle'}
                                </p>
                            </div>

                            {/* 4. DON'T: Sunglasses / Filters / Blurry */}
                            <div className="relative overflow-hidden rounded-xl border border-rose-300 bg-rose-50/40 p-3.5 transition-all duration-300 hover:border-rose-400">
                                <div className="mb-2 flex items-center justify-between">
                                    <Badge variant="destructive" className="gap-1 text-[10px] sm:text-xs">
                                        <X className="size-3" />
                                        {isAr ? 'مرفوض' : 'Rejected'}
                                    </Badge>
                                </div>
                                <div className="mx-auto my-2 flex h-24 w-24 items-end justify-center overflow-hidden rounded-lg border border-rose-200 bg-slate-100">
                                    <svg viewBox="0 0 100 100" className="h-22 w-22">
                                        <circle cx="50" cy="42" r="17" fill="#e2b49a" />
                                        <rect x="35" y="36" width="13" height="8" rx="2" fill="#0f172a" />
                                        <rect x="52" y="36" width="13" height="8" rx="2" fill="#0f172a" />
                                        <line x1="48" y1="40" x2="52" y2="40" stroke="#0f172a" strokeWidth="2" />
                                        <path d="M26 100 C26 76 34 68 50 68 C66 68 74 76 74 100 Z" fill="#475569" />
                                        <line x1="14" y1="14" x2="86" y2="86" stroke="#e11d48" strokeWidth="5" strokeLinecap="round" opacity="0.8" />
                                    </svg>
                                </div>
                                <p className="text-center text-xs font-semibold text-rose-950">
                                    {isAr ? 'نظارة شمس أو فلاتر أو غير واضحة' : 'Sunglasses, Filters, or Blurry'}
                                </p>
                            </div>
                        </div>
                        </div>

                        <DialogFooter className="shrink-0 flex flex-col-reverse gap-2 border-t bg-muted/20 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div>
                                {deleteUrl && currentPhotoUrl && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        className="text-rose-600 hover:text-rose-700"
                                        onClick={handleRemove}
                                        disabled={submitting}
                                    >
                                        <Trash2 className="me-1.5 size-4" />
                                        {isAr ? 'حذف الصورة الحالية' : 'Remove Current Photo'}
                                    </Button>
                                )}
                            </div>
                            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:items-center">
                                <Button type="button" variant="outline" onClick={() => handleOpenChange(false)}>
                                    {isAr ? 'إلغاء' : 'Cancel'}
                                </Button>
                                <Button
                                    type="button"
                                    onClick={() => setStep(2)}
                                    data-test="photo-guidelines-continue-btn"
                                >
                                    {isAr ? 'فهمت التعليمات — اختر الصورة' : 'I Understand — Choose Photo'}
                                    {isAr ? <ArrowLeft className="ms-1.5 size-4" /> : <ArrowRight className="ms-1.5 size-4" />}
                                </Button>
                            </div>
                        </DialogFooter>
                    </div>
                ) : (
                    <div className="flex min-h-0 flex-1 flex-col">
                        <div className="flex-1 space-y-4 overflow-y-auto px-4 py-3 sm:px-6 sm:py-4">
                        {/* Drag & Drop / File Picker */}
                        <div
                            onClick={() => fileInputRef.current?.click()}
                            onDragOver={(e) => e.preventDefault()}
                            onDrop={(e) => {
                                e.preventDefault();
                                void handleFilePicked(e.dataTransfer.files?.[0] ?? null);
                            }}
                            className="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-primary/30 bg-muted/20 px-4 py-6 text-center transition-colors hover:border-primary/60 hover:bg-muted/40"
                        >
                            <Upload className="mb-2 size-7 text-primary" />
                            <p className="text-sm font-medium">
                                {isAr ? 'اضغط لاختيار صورة أو اسحبها هنا' : 'Click to choose a photo or drag & drop here'}
                            </p>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                {isAr ? 'JPEG, PNG, WebP — بحد أقصى 5 ميجابايت (خلفية بيضاء)' : 'JPEG, PNG, WebP — max 5MB (plain white background)'}
                            </p>
                            <input
                                ref={fileInputRef}
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                className="hidden"
                                onChange={(e) => void handleFilePicked(e.target.files?.[0] ?? null)}
                                data-test="official-photo-file-input"
                            />
                        </div>

                        {/* Live Previews (Circle Profile + Square Exam Card) */}
                        {previewUrl && (
                            <div className="flex flex-wrap items-center justify-center gap-8 rounded-xl border bg-white p-4">
                                <div className="flex flex-col items-center gap-1.5">
                                    <img
                                        src={previewUrl}
                                        alt="Circle Preview"
                                        className="size-24 rounded-full border-2 border-primary/20 object-cover object-top shadow-xs"
                                    />
                                    <span className="text-[11px] text-muted-foreground">
                                        {isAr ? 'معاينة الحساب الشخصي' : 'Profile Avatar'}
                                    </span>
                                </div>
                                <div className="flex flex-col items-center gap-1.5">
                                    <img
                                        src={previewUrl}
                                        alt="Exam Card Preview"
                                        className="size-24 rounded-xl border-2 border-slate-200 object-cover object-top shadow-xs"
                                    />
                                    <span className="text-[11px] text-muted-foreground">
                                        {isAr ? 'معاينة كارنيه الامتحانات' : 'Exam ID Card'}
                                    </span>
                                </div>
                            </div>
                        )}

                        {/* Live White-Background Validation Status */}
                        {preCheck.status === 'checking' && (
                            <div className="flex items-center gap-2 rounded-lg border bg-muted/30 p-3 text-xs">
                                <Loader2 className="size-4 animate-spin text-primary" />
                                <span>{preCheck.message}</span>
                            </div>
                        )}
                        {preCheck.status === 'valid' && (
                            <div
                                className="flex items-center gap-2 rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-xs font-medium text-emerald-900"
                                data-test="photo-precheck-valid"
                            >
                                <CheckCircle2 className="size-4 shrink-0 text-emerald-600" />
                                <span>{preCheck.message}</span>
                            </div>
                        )}
                        {preCheck.status === 'invalid' && (
                            <div
                                className="flex items-start gap-2 rounded-lg border border-rose-300 bg-rose-50 p-3 text-xs font-medium text-rose-900"
                                data-test="photo-precheck-invalid"
                            >
                                <AlertCircle className="mt-0.5 size-4 shrink-0 text-rose-600" />
                                <span>{preCheck.message}</span>
                            </div>
                        )}

                        {serverError && (
                            <div className="flex items-start gap-2 rounded-lg border border-rose-300 bg-rose-50 p-3 text-xs font-medium text-rose-900">
                                <AlertCircle className="mt-0.5 size-4 shrink-0 text-rose-600" />
                                <span>{serverError}</span>
                            </div>
                        )}

                        {/* Admin-Only Soft Override */}
                        {canOverrideOffWhite && preCheck.status === 'invalid' && (
                            <label className="flex items-center gap-2 rounded-lg border border-amber-300 bg-amber-50/70 p-2.5 text-xs text-amber-950">
                                <input
                                    type="checkbox"
                                    checked={allowOverride}
                                    onChange={(e) => setAllowOverride(e.target.checked)}
                                    className="size-4 rounded border-amber-400"
                                />
                                <ShieldCheck className="size-4 shrink-0 text-amber-700" />
                                <span>
                                    {isAr
                                        ? 'تجاوز إداري: قبول صورة استوديو بإضاءة دافئة قليلاً (صلاحية الإدارة فقط)'
                                        : 'Admin Override: Accept studio photo with slightly warm/off-white lighting'}
                                </span>
                            </label>
                        )}

                        </div>

                        <DialogFooter className="shrink-0 flex flex-col-reverse gap-2 border-t bg-muted/20 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <Button type="button" variant="ghost" size="sm" onClick={() => setStep(1)} disabled={submitting}>
                                {isAr ? 'العودة للتعليمات' : 'Back to Guidelines'}
                            </Button>
                            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:items-center">
                                <Button type="button" variant="outline" onClick={() => handleOpenChange(false)} disabled={submitting}>
                                    {isAr ? 'إلغاء' : 'Cancel'}
                                </Button>
                                <Button
                                    type="button"
                                    onClick={handleSave}
                                    disabled={!canSubmit}
                                    data-test="official-photo-save-btn"
                                >
                                    {submitting && <Loader2 className="me-1.5 size-4 animate-spin" />}
                                    {isAr ? 'حفظ الصورة الرسمية' : 'Save Official Photo'}
                                </Button>
                            </div>
                        </DialogFooter>
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}
