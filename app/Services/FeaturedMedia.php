<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Optional hero (pages) and featured (courses) media: a picture or a video, with an optional video poster.
 * Files live on the public disk under pages/ or courses/. Videos go through VideoUpload (FFmpeg when installed).
 */
class FeaturedMedia
{
    public const DISK = 'public';
    public const IMAGE_MAX_KB = 5120;
    public const VIDEO_MAX_KB = 51200;

    public const POSTER_RULES = ['nullable', 'file', 'mimetypes:image/png,image/jpeg,image/webp', 'extensions:png,jpg,jpeg,webp', 'max:5120'];

    public const MESSAGES = [
        'media.max' => 'Upload a picture of 5 MB or smaller, or a video of 50 MB or smaller.',
        'media.mimetypes' => 'Upload a JPG, PNG or WebP picture, or an MP4 or WebM video.',
        'media.extensions' => 'Upload a JPG, PNG or WebP picture, or an MP4 or WebM video.',
        'poster.max' => 'The video poster must be 5 MB or smaller.',
        'poster.mimetypes' => 'Upload the video poster as a JPG, PNG or WebP picture.',
        'poster.extensions' => 'Upload the video poster as a JPG, PNG or WebP picture.',
    ];

    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];
    private const VIDEO_EXTENSIONS = ['mp4', 'webm'];

    /** Column names per module. Pages use hero_*, courses use featured_*. */
    private const COLUMNS = [
        'pages' => ['path' => 'hero_media_path', 'type' => 'hero_media_type', 'poster' => 'hero_poster_path', 'alt' => 'hero_alt'],
        'courses' => ['path' => 'featured_media_path', 'type' => 'featured_media_type', 'poster' => 'featured_poster_path', 'alt' => 'featured_alt'],
    ];

    public static function supports(string $module): bool
    {
        return isset(self::COLUMNS[$module]);
    }

    /** @return array{path:string,type:string,poster:string,alt:string} */
    public static function columns(string $module): array
    {
        return self::COLUMNS[$module];
    }

    /** 'image', 'video', 'invalid' (wrong extension), or null when no file was sent. */
    public static function kindOf(?UploadedFile $file): ?string
    {
        if (!$file) {
            return null;
        }
        $extension = strtolower($file->getClientOriginalExtension());
        return match (true) {
            in_array($extension, self::IMAGE_EXTENSIONS, true) => 'image',
            in_array($extension, self::VIDEO_EXTENSIONS, true) => 'video',
            default => 'invalid',
        };
    }

    /** Validation rules for the main media file. Video and image limits differ; 'invalid' fails on extension. */
    public static function rules(?string $kind): array
    {
        return match ($kind) {
            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm', 'extensions:mp4,webm', 'max:'.self::VIDEO_MAX_KB],
            null => ['nullable', 'file'],
            default => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'extensions:jpg,jpeg,png,webp', 'max:'.self::IMAGE_MAX_KB],
        };
    }

    /** Stores a validated image or video in the module folder and returns its path on the public disk. */
    public static function store(UploadedFile $file, string $folder, string $kind): string
    {
        if ($kind === 'video') {
            return VideoUpload::store($file, $folder, self::DISK);
        }
        return self::put($file, $folder);
    }

    public static function storePoster(UploadedFile $file, string $folder): string
    {
        return self::put($file, $folder);
    }

    /** Public URL for a stored path, or null when there is no media. */
    public static function url(?string $path): ?string
    {
        return $path ? Storage::disk(self::DISK)->url($path) : null;
    }

    /** Template data for a page or course record. Keys that do not apply to the module are null. */
    public static function urls(?object $record, ?string $module): array
    {
        $hero = $module === 'pages';
        $featured = $module === 'courses';

        return [
            'hero_media_url' => $hero ? self::url($record->hero_media_path ?? null) : null,
            'hero_poster_url' => $hero ? self::url($record->hero_poster_path ?? null) : null,
            'featured_media_url' => $featured ? self::url($record->featured_media_path ?? null) : null,
            'featured_poster_url' => $featured ? self::url($record->featured_poster_path ?? null) : null,
        ];
    }

    /** Removes the media and poster files a record points at. */
    public static function purge(string $module, object $record): void
    {
        if (!self::supports($module)) {
            return;
        }
        $columns = self::COLUMNS[$module];
        self::delete($record->{$columns['path']} ?? null);
        self::delete($record->{$columns['poster']} ?? null);
    }

    /** @param array<int, string|null> $paths */
    public static function deleteFiles(array $paths): void
    {
        foreach ($paths as $path) {
            self::delete($path);
        }
    }

    public static function delete(?string $path): void
    {
        if ($path && self::owned($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /** Only files inside the pages/ or courses/ folders may be deleted. */
    private static function owned(string $path): bool
    {
        if (str_contains($path, '..')) {
            return false;
        }
        foreach (array_keys(self::COLUMNS) as $folder) {
            if (str_starts_with($path, $folder.'/')) {
                return true;
            }
        }
        return false;
    }

    private static function put(UploadedFile $file, string $folder): string
    {
        $path = $file->store($folder, self::DISK);
        if (!is_string($path) || $path === '') {
            throw new \RuntimeException('The featured media file could not be saved.');
        }
        return $path;
    }
}
