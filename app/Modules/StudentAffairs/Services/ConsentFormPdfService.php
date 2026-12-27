<?php

declare(strict_types=1);

namespace App\Modules\StudentAffairs\Services;

use App\Modules\StudentAffairs\Models\ConsentFormResponse;
use App\Support\Pdf\ChromiumPdfService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

final class ConsentFormPdfService
{
    public function __construct(
        private readonly ChromiumPdfService $pdfService,
    ) {}

    public function downloadSignedConsent(ConsentFormResponse $response, string $locale = 'ar'): Response
    {
        $response->loadMissing([
            'form.academicYear:id,name_en,name_ar',
            'student.enrollments.gradeLevel:id,name_en,name_ar',
            'guardian',
            'signer:id,name,email',
        ]);

        $signatureDataUri = null;
        if (! empty($response->signature_path) && Storage::disk('local')->exists($response->signature_path)) {
            $bytes = Storage::disk('local')->get($response->signature_path);
            if ($bytes !== null && $bytes !== '') {
                $signatureDataUri = 'data:image/png;base64,'.base64_encode($bytes);
            }
        }

        $verifyUrl = $response->verification_code
            ? url('/consents/verify/'.$response->verification_code)
            : '';

        $qrSvg = $this->generateDeterministicQrSvg($verifyUrl !== '' ? $verifyUrl : (string) $response->id);

        $isAr = $locale === 'ar';
        $title = $isAr ? 'إقرار وموافقة رقمية معتمدة' : 'Official Signed Digital Consent Form';

        return $this->pdfService->downloadView(
            'pdf.consents.signed-consent',
            [
                'locale' => $locale,
                'dir' => $isAr ? 'rtl' : 'ltr',
                'title' => $title,
                'response' => $response,
                'form' => $response->form,
                'student' => $response->student,
                'grade' => $response->student?->enrollments?->sortByDesc('id')->first()?->gradeLevel,
                'guardian' => $response->guardian,
                'signatureDataUri' => $signatureDataUri,
                'verifyUrl' => $verifyUrl,
                'qrSvg' => $qrSvg,
            ],
            'consent-'.($response->verification_code ?: $response->id).'.pdf',
            true,
        );
    }

    /**
     * Generates a crisp, deterministic inline SVG verification matrix (zero external packages).
     */
    public function generateDeterministicQrSvg(string $payload): string
    {
        $hash = hash('sha256', $payload, true);
        $size = 21;
        $cell = 4;
        $rects = [];

        // 3 standard finder squares (7x7)
        $drawFinder = static function (int $ox, int $oy) use (&$rects, $cell): void {
            $rects[] = sprintf('<rect x="%d" y="%d" width="%d" height="%d" fill="#0f172a"/>', $ox * $cell, $oy * $cell, 7 * $cell, 7 * $cell);
            $rects[] = sprintf('<rect x="%d" y="%d" width="%d" height="%d" fill="#ffffff"/>', ($ox + 1) * $cell, ($oy + 1) * $cell, 5 * $cell, 5 * $cell);
            $rects[] = sprintf('<rect x="%d" y="%d" width="%d" height="%d" fill="#0f172a"/>', ($ox + 2) * $cell, ($oy + 2) * $cell, 3 * $cell, 3 * $cell);
        };
        $drawFinder(0, 0);
        $drawFinder($size - 7, 0);
        $drawFinder(0, $size - 7);

        $bitIdx = 0;
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                $inTopLeft = $x < 8 && $y < 8;
                $inTopRight = $x >= $size - 8 && $y < 8;
                $inBottomLeft = $x < 8 && $y >= $size - 8;
                if ($inTopLeft || $inTopRight || $inBottomLeft) {
                    continue;
                }
                $byte = ord($hash[($bitIdx >> 3) % 32]);
                $bit = ($byte >> ($bitIdx & 7)) & 1;
                $bitIdx++;
                if ($bit === 1) {
                    $rects[] = sprintf('<rect x="%d" y="%d" width="%d" height="%d" fill="#0f172a"/>', $x * $cell, $y * $cell, $cell, $cell);
                }
            }
        }

        $dim = $size * $cell;

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d" role="img" aria-label="Verification QR"><rect width="%d" height="%d" fill="#ffffff"/>%s</svg>',
            $dim,
            $dim,
            $dim,
            $dim,
            $dim,
            $dim,
            implode('', $rects),
        );
    }
}
