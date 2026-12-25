<?php

declare(strict_types=1);

namespace App\Support\Pdf;

use App\Modules\SchoolSetup\Models\SchoolProfile;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\View;
use Symfony\Component\Process\Process;

/**
 * Unified native-Ubuntu PDF engine powered by headless Chromium (reusing the Playwright Chromium binary).
 * Supports full Arabic HarfBuzz shaping, RTL/LTR layout, CSS @page rules, and school branding.
 */
final class ChromiumPdfService
{
    /**
     * Renders a Blade view into a genuine binary PDF string.
     *
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     */
    public function renderViewToPdf(string $view, array $data = []): string
    {
        $branding = $this->schoolBrandingData();
        $html = View::make($view, array_merge($branding, $data))->render();

        return $this->renderHtmlToPdf($html);
    }

    /**
     * Renders a Blade view and returns an HTTP application/pdf response.
     *
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     */
    public function downloadView(string $view, array $data, string $filename, bool $inline = true): Response
    {
        $binary = $this->renderViewToPdf($view, $data);
        $safeName = str_ends_with(strtolower($filename), '.pdf') ? $filename : "{$filename}.pdf";
        $disposition = $inline ? 'inline' : 'attachment';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$safeName}\"",
            'Content-Length' => (string) strlen($binary),
        ]);
    }

    /**
     * Converts raw HTML to a genuine PDF binary using headless Chromium.
     */
    public function renderHtmlToPdf(string $html): string
    {
        $chrome = $this->resolveChromiumBinary();
        $tmpBase = tempnam(sys_get_temp_dir(), 'school_pdf_');
        if ($tmpBase === false) {
            throw new \RuntimeException('Unable to create temporary file for PDF generation.');
        }

        $htmlPath = $tmpBase.'.html';
        $pdfPath = $tmpBase.'.pdf';
        @unlink($tmpBase);

        try {
            file_put_contents($htmlPath, $html);

            $process = new Process([
                $chrome,
                '--headless=new',
                '--disable-gpu',
                '--no-sandbox',
                '--disable-dev-shm-usage',
                '--no-pdf-header-footer',
                '--print-to-pdf='.$pdfPath,
                'file://'.$htmlPath,
            ]);
            $process->setTimeout(30);
            $process->run();

            if (! $process->isSuccessful() || ! is_file($pdfPath) || filesize($pdfPath) === 0) {
                throw new \RuntimeException('Chromium PDF generation failed: '.$process->getErrorOutput());
            }

            $bytes = file_get_contents($pdfPath);
            if ($bytes === false || ! str_starts_with($bytes, '%PDF-')) {
                throw new \RuntimeException('Generated output is not a valid PDF document.');
            }

            return $bytes;
        } finally {
            @unlink($htmlPath);
            @unlink($pdfPath);
        }
    }

    /**
     * Resolves the Chromium binary (Playwright cache or system Chrome/Chromium).
     */
    public function resolveChromiumBinary(): string
    {
        $envBin = (string) config('services.pdf.chromium_binary', '');
        if ($envBin !== '' && is_executable($envBin)) {
            return $envBin;
        }

        $candidates = array_merge(
            glob('/home/*/.cache/ms-playwright/chromium-*/chrome-linux64/chrome') ?: [],
            glob('/root/.cache/ms-playwright/chromium-*/chrome-linux64/chrome') ?: [],
            ['/usr/bin/chromium', '/usr/bin/chromium-browser', '/usr/bin/google-chrome'],
        );

        foreach ($candidates as $path) {
            if (is_executable($path)) {
                return $path;
            }
        }

        throw new \RuntimeException('No headless Chromium binary found. Install Playwright Chromium or set PDF_CHROMIUM_BINARY.');
    }

    /**
     * @return array{locale: string, dir: string, schoolName: string, primaryColor: string}
     */
    private function schoolBrandingData(): array
    {
        $locale = app()->getLocale();
        $school = SchoolProfile::query()->with('branding')->first();
        $schoolName = $locale === 'ar'
            ? ($school !== null ? $school->name_ar : 'المدرسة')
            : ($school !== null ? $school->name_en : 'School');
        $primaryColor = ($school !== null && $school->branding !== null && $school->branding->primary_color !== '')
            ? $school->branding->primary_color
            : '#1e3a8a';

        return [
            'locale' => $locale,
            'dir' => $locale === 'ar' ? 'rtl' : 'ltr',
            'schoolName' => $schoolName,
            'primaryColor' => $primaryColor,
        ];
    }
}
