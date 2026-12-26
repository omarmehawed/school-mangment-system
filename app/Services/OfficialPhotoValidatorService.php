<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Validates, compresses (native PHP GD WebP with JPEG fallback), and stores images:
 * - Official Portraits: enforces MIME, >= 250x250px, portrait/square framing, white background
 *   check, center-crops to 512x512 WebP + generates a 128x128 WebP thumbnail (`_thumb.webp`).
 * - General Uploads (POS slips, Lost & Found, student/guardian image docs): caps long side
 *   at 1600px, strips EXIF metadata, encodes WebP (~78 quality) with JPEG fallback.
 */
final class OfficialPhotoValidatorService
{
    public const MIN_DIMENSION = 250;

    public const OUTPUT_SIZE = 512;

    public const THUMB_SIZE = 128;

    public const MIN_WHITE_CHANNEL = 210;

    public const MAX_SATURATION_SPREAD = 35;

    public const MIN_WHITE_RATIO = 0.70;

    /**
     * Validate, center-crop to 512x512 WebP (+ 128x128 `_thumb.webp`), and store on `public` disk.
     *
     * @return string Relative path on `public` disk (e.g. `official-photos/students/uuid.webp`)
     */
    public function validateAndStore(
        UploadedFile $file,
        string $folder,
        bool $allowOffWhiteOverride = false,
        ?string $previousPath = null,
    ): string {
        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_file($realPath)) {
            throw ValidationException::withMessages([
                'photo' => [__('Invalid image file uploaded.')],
            ]);
        }

        $info = @getimagesize($realPath);
        if ($info === false) {
            throw ValidationException::withMessages([
                'photo' => [__('The uploaded file could not be read as a valid image.')],
            ]);
        }

        [$width, $height, $imageType] = $info;

        if (! in_array($imageType, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw ValidationException::withMessages([
                'photo' => [__('Photo must be a JPEG, PNG, or WebP image.')],
            ]);
        }

        if ($width < self::MIN_DIMENSION || $height < self::MIN_DIMENSION) {
            throw ValidationException::withMessages([
                'photo' => [__('Photo dimensions must be at least 250×250 pixels.')],
            ]);
        }

        $aspect = $width / max(1, $height);
        if ($aspect > 1.55 || $aspect < 0.50) {
            throw ValidationException::withMessages([
                'photo' => [__('Please upload a portrait or square photo (wide banners are not accepted).')],
            ]);
        }

        $source = $this->createGdImage($realPath, $imageType);
        if ($source === false) {
            throw ValidationException::withMessages([
                'photo' => [__('Unable to decode the uploaded image.')],
            ]);
        }

        try {
            $normalized = imagecreatetruecolor($width, $height);
            $white = imagecolorallocate($normalized, 255, 255, 255);
            imagefill($normalized, 0, 0, $white);
            imagealphablending($normalized, true);
            imagecopy($normalized, $source, 0, 0, 0, 0, $width, $height);

            if (! $allowOffWhiteOverride) {
                $ratio = $this->measureWhiteBackgroundRatio($normalized, $width, $height);
                if ($ratio < self::MIN_WHITE_RATIO) {
                    $isAr = app()->getLocale() === 'ar';
                    $msg = $isAr
                        ? 'الخلفية ليست بيضاء صافية أو الصورة غير رسمية — يرجى رفع صورة شخصية رسمية بخلفية بيضاء واضحة.'
                        : 'The background is not plain white. Please upload an official portrait photo on a clean white background.';

                    throw ValidationException::withMessages([
                        'photo' => [$msg],
                    ]);
                }
            }

            $cropSize = min($width, $height);
            $srcX = (int) floor(($width - $cropSize) / 2);
            $srcY = (int) floor(($height - $cropSize) * 0.25);

            $useWebp = function_exists('imagewebp');
            $ext = $useWebp ? 'webp' : 'jpg';
            $uuid = Str::uuid()->toString();
            $baseDir = 'official-photos/'.trim($folder, '/');
            $relativePath = "{$baseDir}/{$uuid}.{$ext}";
            $thumbPath = "{$baseDir}/{$uuid}_thumb.{$ext}";

            // 512x512 full portrait
            $fullBytes = $this->renderSquare($normalized, $srcX, $srcY, $cropSize, self::OUTPUT_SIZE, $useWebp, 80);
            // 128x128 tiny thumbnail (< 15 KB)
            $thumbBytes = $this->renderSquare($normalized, $srcX, $srcY, $cropSize, self::THUMB_SIZE, $useWebp, 78);

            imagedestroy($normalized);

            if ($fullBytes === '' || $thumbBytes === '') {
                throw ValidationException::withMessages([
                    'photo' => [__('Failed to process the uploaded photo.')],
                ]);
            }

            Storage::disk('public')->put($relativePath, $fullBytes);
            Storage::disk('public')->put($thumbPath, $thumbBytes);

            $this->deleteStored($previousPath);

            return $relativePath;
        } finally {
            imagedestroy($source);
        }
    }

    /**
     * Optimize general uploaded images (POS slips, Lost & Found, image documents):
     * caps long side at `$maxLongSide`, strips EXIF via GD re-encode, encodes WebP (fallback JPEG).
     */
    public function optimizeGeneralImage(
        UploadedFile $file,
        string $disk,
        string $folder,
        int $maxLongSide = 1600,
    ): string {
        $realPath = $file->getRealPath();
        $info = $realPath !== false ? @getimagesize($realPath) : false;

        if ($realPath === false || $info === false) {
            return (string) $file->store($folder, $disk);
        }

        [$width, $height, $imageType] = $info;
        if (! in_array($imageType, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return (string) $file->store($folder, $disk);
        }

        $source = $this->createGdImage($realPath, $imageType);
        if ($source === false) {
            return (string) $file->store($folder, $disk);
        }

        try {
            $longSide = max($width, $height);
            $scale = $longSide > $maxLongSide ? ($maxLongSide / $longSide) : 1.0;
            $outW = max(1, (int) round($width * $scale));
            $outH = max(1, (int) round($height * $scale));

            $canvas = imagecreatetruecolor($outW, $outH);
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $white);
            imagealphablending($canvas, true);
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $outW, $outH, $width, $height);

            $useWebp = function_exists('imagewebp');
            $ext = $useWebp ? 'webp' : 'jpg';
            $bytes = $this->encodeGd($canvas, $useWebp, 78);
            imagedestroy($canvas);

            if ($bytes === '') {
                return (string) $file->store($folder, $disk);
            }

            $relativePath = trim($folder, '/').'/'.Str::uuid()->toString().'.'.$ext;
            Storage::disk($disk)->put($relativePath, $bytes);

            return $relativePath;
        } finally {
            imagedestroy($source);
        }
    }

    public static function thumbPathFor(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }
        if (preg_match('/^(.*)\.(webp|jpg|jpeg)$/i', $path, $m) === 1) {
            return $m[1].'_thumb.'.$m[2];
        }

        return null;
    }

    public function deleteStored(?string $path): void
    {
        if ($path !== null && $path !== '' && str_starts_with($path, 'official-photos/')) {
            Storage::disk('public')->delete($path);
            $thumb = self::thumbPathFor($path);
            if ($thumb !== null) {
                Storage::disk('public')->delete($thumb);
            }
        }
    }

    private function createGdImage(string $realPath, int $imageType): \GdImage|false
    {
        return match ($imageType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($realPath),
            IMAGETYPE_PNG => @imagecreatefrompng($realPath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($realPath),
            default => false,
        };
    }

    private function renderSquare(\GdImage $src, int $srcX, int $srcY, int $cropSize, int $targetSize, bool $useWebp, int $quality): string
    {
        $output = imagecreatetruecolor($targetSize, $targetSize);
        $outWhite = imagecolorallocate($output, 255, 255, 255);
        imagefill($output, 0, 0, $outWhite);
        imagecopyresampled($output, $src, 0, 0, $srcX, $srcY, $targetSize, $targetSize, $cropSize, $cropSize);
        $bytes = $this->encodeGd($output, $useWebp, $quality);
        imagedestroy($output);

        return $bytes;
    }

    private function encodeGd(\GdImage $img, bool $useWebp, int $quality): string
    {
        ob_start();
        if ($useWebp) {
            imagewebp($img, null, $quality);
        } else {
            imagejpeg($img, null, $quality);
        }
        $bytes = ob_get_clean();

        return is_string($bytes) ? $bytes : '';
    }

    private function measureWhiteBackgroundRatio(\GdImage $img, int $width, int $height): float
    {
        $topBandH = max(4, (int) floor($height * 0.14));
        $sideBandW = max(4, (int) floor($width * 0.14));
        $upperLimitY = max($topBandH, (int) floor($height * 0.55));
        $stepX = max(1, (int) floor($width / 60));
        $stepY = max(1, (int) floor($height / 60));

        $total = 0;
        $whiteHits = 0;

        for ($y = 0; $y < $upperLimitY; $y += $stepY) {
            for ($x = 0; $x < $width; $x += $stepX) {
                $inTopBand = $y < $topBandH;
                $inSideBand = $x < $sideBandW || $x >= ($width - $sideBandW);
                if (! $inTopBand && ! $inSideBand) {
                    continue;
                }

                $rgb = imagecolorat($img, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;

                $maxC = max($r, $g, $b);
                $minC = min($r, $g, $b);

                $total++;
                if ($minC >= self::MIN_WHITE_CHANNEL && ($maxC - $minC) <= self::MAX_SATURATION_SPREAD) {
                    $whiteHits++;
                }
            }
        }

        return $total > 0 ? ($whiteHits / $total) : 0.0;
    }
}
