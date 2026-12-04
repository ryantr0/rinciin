<?php

namespace App\Services\Media;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageUploadService
{
    /**
     * Resize and compress any uploaded photo into a lightweight WebP/JPEG asset
     * before persisting on the public disk so large phone photos always succeed
     * while keeping storage compact.
     */
    public function storeCompressed(
        UploadedFile $file,
        string $directory,
        int $maxDimension = 1200,
        int $quality = 80,
    ): string {
        $directory = trim($directory, '/');
        $rawPath = $file->getRealPath();

        if (! $rawPath || ! is_readable($rawPath) || ! function_exists('imagecreatefromstring')) {
            return $file->store($directory, 'public');
        }

        $rawBytes = @file_get_contents($rawPath);
        if ($rawBytes === false || $rawBytes === '') {
            return $file->store($directory, 'public');
        }

        $source = @imagecreatefromstring($rawBytes);
        if (! $source instanceof GdImage) {
            return $file->store($directory, 'public');
        }

        $source = $this->applyExifOrientation($source, $rawPath, $file->getMimeType());
        $origW = imagesx($source);
        $origH = imagesy($source);

        if ($origW <= 0 || $origH <= 0) {
            imagedestroy($source);

            return $file->store($directory, 'public');
        }

        [$targetW, $targetH] = $this->targetDimensions($origW, $origH, $maxDimension);
        $canvas = $this->resizeToCanvas($source, $origW, $origH, $targetW, $targetH);
        imagedestroy($source);

        if (! $canvas instanceof GdImage) {
            return $file->store($directory, 'public');
        }

        $encoded = $this->encodeLightweight($canvas, $quality);
        imagedestroy($canvas);

        if ($encoded === null) {
            return $file->store($directory, 'public');
        }

        $path = $directory.'/'.Str::uuid()->toString().'.'.$encoded['ext'];
        Storage::disk('public')->put($path, $encoded['bytes']);

        return $path;
    }

    protected function applyExifOrientation(GdImage $image, string $filePath, ?string $mimeType): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $isJpeg = $mimeType && str_contains(strtolower($mimeType), 'jpeg');
        if (! $isJpeg) {
            $detected = @exif_imagetype($filePath);
            $isJpeg = $detected === IMAGETYPE_JPEG;
        }

        if (! $isJpeg) {
            return $image;
        }

        $exif = @exif_read_data($filePath);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = @imagerotate($image, $angle, 0);
        if ($rotated instanceof GdImage) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }

    /**
     * @return array{0: int, 1: int}
     */
    protected function targetDimensions(int $origW, int $origH, int $maxDimension): array
    {
        if ($origW <= $maxDimension && $origH <= $maxDimension) {
            return [$origW, $origH];
        }

        $ratio = min($maxDimension / $origW, $maxDimension / $origH);

        return [
            max(1, (int) round($origW * $ratio)),
            max(1, (int) round($origH * $ratio)),
        ];
    }

    protected function resizeToCanvas(
        GdImage $source,
        int $origW,
        int $origH,
        int $targetW,
        int $targetH,
    ): ?GdImage {
        if ($origW === $targetW && $origH === $targetH) {
            imagepalettetotruecolor($source);
            imagealphablending($source, true);
            imagesavealpha($source, true);

            $clone = imagecreatetruecolor($targetW, $targetH);
            if (! $clone instanceof GdImage) {
                return null;
            }
            imagealphablending($clone, false);
            imagesavealpha($clone, true);
            $transparent = imagecolorallocatealpha($clone, 0, 0, 0, 127);
            imagefilledrectangle($clone, 0, 0, $targetW, $targetH, $transparent);
            imagecopy($clone, $source, 0, 0, 0, 0, $targetW, $targetH);

            return $clone;
        }

        $canvas = imagecreatetruecolor($targetW, $targetH);
        if (! $canvas instanceof GdImage) {
            return null;
        }

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $targetW, $targetH, $transparent);

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);

        return $canvas;
    }

    /**
     * @return array{ext: string, bytes: string}|null
     */
    protected function encodeLightweight(GdImage $canvas, int $quality): ?array
    {
        $maxBytes = 400 * 1024;
        $steps = [$quality, max(58, $quality - 12), 50];

        if (function_exists('imagewebp')) {
            foreach ($steps as $q) {
                ob_start();
                $ok = @imagewebp($canvas, null, $q);
                $bytes = ob_get_clean();

                if ($ok && is_string($bytes) && $bytes !== '') {
                    if (strlen($bytes) <= $maxBytes || $q === end($steps)) {
                        return ['ext' => 'webp', 'bytes' => $bytes];
                    }
                }
            }
        }

        if (function_exists('imagejpeg')) {
            $width = imagesx($canvas);
            $height = imagesy($canvas);
            $opaque = imagecreatetruecolor($width, $height);
            if ($opaque instanceof GdImage) {
                $white = imagecolorallocate($opaque, 255, 255, 255);
                imagefilledrectangle($opaque, 0, 0, $width, $height, $white);
                imagecopy($opaque, $canvas, 0, 0, 0, 0, $width, $height);

                foreach ($steps as $q) {
                    ob_start();
                    $ok = @imagejpeg($opaque, null, $q);
                    $bytes = ob_get_clean();

                    if ($ok && is_string($bytes) && $bytes !== '') {
                        if (strlen($bytes) <= $maxBytes || $q === end($steps)) {
                            imagedestroy($opaque);

                            return ['ext' => 'jpg', 'bytes' => $bytes];
                        }
                    }
                }
                imagedestroy($opaque);
            }
        }

        return null;
    }
}
