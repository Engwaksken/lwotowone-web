<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\File;

/**
 * Hero/featured media moved from storage/app/public (served only through the storage:link symlink, which cPanel
 * hosts often lack) to public/featured-media. Stored paths such as courses/abc.jpg are unchanged, so only the
 * files move. Files already at the destination are left alone.
 */
return new class extends Migration {
    private const FOLDERS = ['pages', 'courses'];

    public function up(): void
    {
        $this->move(storage_path('app/public'), public_path('featured-media'));
    }

    public function down(): void
    {
        $this->move(public_path('featured-media'), storage_path('app/public'));
    }

    private function move(string $fromRoot, string $toRoot): void
    {
        foreach (self::FOLDERS as $folder) {
            $from = $fromRoot.DIRECTORY_SEPARATOR.$folder;
            if (!is_dir($from)) {
                continue;
            }
            foreach (File::allFiles($from) as $file) {
                $target = $toRoot.DIRECTORY_SEPARATOR.$folder.DIRECTORY_SEPARATOR.$file->getRelativePathname();
                if (is_file($target)) {
                    continue;
                }
                File::ensureDirectoryExists(dirname($target), 0755);
                File::move($file->getPathname(), $target);
            }
        }
    }
};
