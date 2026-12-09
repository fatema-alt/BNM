<?php

namespace App\Services\Media;

use App\Models\MediaItem;
use Illuminate\Support\Facades\Storage;

class MediaProcessorService
{
    /** @var array<string, int> */
    private const SIZES = [
        'thumb' => 400,
        'medium' => 800,
        'large' => 1200,
    ];

    public function processMediaItem(MediaItem $item): MediaItem
    {
        $disk = Storage::disk('public');
        $path = $item->file_path;

        if (blank($path) || ! $disk->exists($path)) {
            return $item;
        }

        $fullPath = $disk->path($path);
        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $fileSize = @filesize($fullPath) ?: 0;
        $mimeType = $disk->mimeType($path) ?: ($ext === 'svg' ? 'image/svg+xml' : 'application/octet-stream');

        $width = null;
        $height = null;
        $webpPath = null;
        $variants = [];

        if ($ext !== 'svg' && function_exists('getimagesize')) {
            $info = @getimagesize($fullPath);
            if (is_array($info)) {
                $width = (int) $info[0];
                $height = (int) $info[1];
            }
        }

        if ($ext !== 'svg' && extension_loaded('gd') && function_exists('imagecreatefromstring')) {
            $raw = @file_get_contents($fullPath);
            $source = $raw !== false ? @imagecreatefromstring($raw) : false;

            if ($source !== false) {
                $origW = imagesx($source);
                $origH = imagesy($source);
                $width = $width ?: $origW;
                $height = $height ?: $origH;

                $dir = trim(pathinfo($path, PATHINFO_DIRNAME), '.');
                $baseName = pathinfo($path, PATHINFO_FILENAME);
                $prefix = ($dir !== '' ? $dir . '/' : '') . $baseName;

                if (function_exists('imagewebp') && $ext !== 'webp') {
                    $mainWebp = "{$prefix}.webp";
                    if (@imagewebp($source, $disk->path($mainWebp), 82)) {
                        $webpPath = $mainWebp;
                    }
                }

                foreach (self::SIZES as $sizeKey => $targetWidth) {
                    if ($origW <= $targetWidth && $sizeKey !== 'thumb') {
                        continue;
                    }

                    $newW = min($origW, $targetWidth);
                    $newH = max(1, (int) round(($origH / max(1, $origW)) * $newW));

                    $resized = imagecreatetruecolor($newW, $newH);
                    imagealphablending($resized, false);
                    imagesavealpha($resized, true);
                    imagecopyresampled($resized, $source, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

                    $variantPath = "{$prefix}-{$sizeKey}.{$ext}";
                    $saved = match ($ext) {
                        'png' => @imagepng($resized, $disk->path($variantPath), 6),
                        'gif' => @imagegif($resized, $disk->path($variantPath)),
                        'webp' => function_exists('imagewebp') ? @imagewebp($resized, $disk->path($variantPath), 82) : false,
                        default => @imagejpeg($resized, $disk->path($variantPath), 85),
                    };

                    $variantWebp = null;
                    if (function_exists('imagewebp')) {
                        $webpCandidate = "{$prefix}-{$sizeKey}.webp";
                        if (@imagewebp($resized, $disk->path($webpCandidate), 82)) {
                            $variantWebp = $webpCandidate;
                        }
                    }

                    imagedestroy($resized);

                    if ($saved || $variantWebp) {
                        $variants[$sizeKey] = [
                            'path' => $saved ? $variantPath : $variantWebp,
                            'webp' => $variantWebp,
                            'width' => $newW,
                            'height' => $newH,
                        ];
                    }
                }

                imagedestroy($source);
            }
        }

        $item->update([
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'width' => $width,
            'height' => $height,
            'webp_path' => $webpPath,
            'variants' => ! empty($variants) ? $variants : null,
        ]);

        return $item;
    }
}
