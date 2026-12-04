<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

/**
 * Makes large pictures web-sized before they are stored: at most MAX_EDGE pixels on the longest side,
 * re-encoded so phone photos of several MB become a few hundred KB. JPEGs are turned upright from their
 * EXIF orientation (re-encoding drops EXIF, including any location data). PNGs become WebP, which keeps
 * transparency at a fraction of the size. Small pictures, and anything GD cannot read, are kept as uploaded.
 */
class ImageShrink
{
    public const MAX_EDGE = 1600;
    /** Largest picture accepted before shrinking, in kilobytes. Browsers usually shrink first, so this mainly covers uploads without JavaScript. */
    public const MAX_UPLOAD_KB = 20480;
    private const SMALL_BYTES = 1536 * 1024;
    private const MAX_PIXELS = 50_000_000;
    private const QUALITY = 82;

    /** Returns a web-sized copy as a new upload, or the original file when no change is needed or possible. */
    public static function apply(UploadedFile $file): UploadedFile
    {
        if (!extension_loaded('gd')) {
            return $file;
        }
        $info = @getimagesize($file->getRealPath());
        if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > self::MAX_PIXELS) {
            return $file;
        }
        [$width, $height] = $info;
        $mime = $info['mime'] ?? '';
        if (max($width, $height) <= self::MAX_EDGE && (int) $file->getSize() <= self::SMALL_BYTES) {
            return $file;
        }

        $memory = ini_get('memory_limit');
        if ($memory !== '-1' && UploadLimit::bytes((string) $memory) < 512 * 1024 * 1024) {
            @ini_set('memory_limit', '512M');
        }
        try {
            $source = match ($mime) {
                'image/jpeg' => @imagecreatefromjpeg($file->getRealPath()),
                'image/png' => @imagecreatefrompng($file->getRealPath()),
                'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file->getRealPath()) : false,
                default => false,
            };
            if (!$source) {
                return $file;
            }
            if ($mime === 'image/jpeg') {
                $source = self::upright($source, $file->getRealPath());
            }
            $width = imagesx($source);
            $height = imagesy($source);
            $scale = min(1, self::MAX_EDGE / max($width, $height));
            $newWidth = max(1, (int) round($width * $scale));
            $newHeight = max(1, (int) round($height * $scale));

            $target = imagecreatetruecolor($newWidth, $newHeight);
            imagealphablending($target, false);
            imagesavealpha($target, true);
            imagecopyresampled($target, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            unset($source);

            $webp = $mime !== 'image/jpeg' && function_exists('imagewebp');
            $temporary = tempnam(sys_get_temp_dir(), 'shrink');
            $written = $webp ? imagewebp($target, $temporary, self::QUALITY) : ($mime === 'image/png' ? imagepng($target, $temporary, 9) : imagejpeg($target, $temporary, self::QUALITY));
            unset($target);
            if (!$written || !is_file($temporary) || filesize($temporary) === 0) {
                @unlink($temporary);
                return $file;
            }

            [$type, $extension] = $webp ? ['image/webp', 'webp'] : ($mime === 'image/png' ? ['image/png', 'png'] : ['image/jpeg', 'jpg']);
            $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME).'.'.$extension;
            return new UploadedFile($temporary, $name, $type, null, true);
        } finally {
            if ($memory !== false) {
                @ini_set('memory_limit', $memory);
            }
        }
    }

    /** Deletes a temporary copy made by apply(); the original upload is left to PHP. */
    public static function discard(UploadedFile $shrunk, UploadedFile $original): void
    {
        if ($shrunk !== $original && is_file($shrunk->getPathname())) {
            @unlink($shrunk->getPathname());
        }
    }

    /** Applies the JPEG's EXIF orientation so the stored picture is upright without its metadata. */
    private static function upright(\GdImage $image, string $path): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $image;
        }
        $orientation = (int) ((@exif_read_data($path))['Orientation'] ?? 1);
        $angle = match ($orientation) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };
        if ($angle === 0) {
            return $image;
        }
        $rotated = imagerotate($image, $angle, 0);
        if ($rotated === false) {
            return $image;
        }
        return $rotated;
    }
}
