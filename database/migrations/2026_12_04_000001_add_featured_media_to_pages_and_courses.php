<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Optional hero/featured media (image or video, with poster and alt text) for pages and courses. Types are enforced in app code. */
return new class extends Migration {
    private array $pageColumns = ['hero_media_path', 'hero_media_type', 'hero_poster_path', 'hero_alt'];
    private array $courseColumns = ['featured_media_path', 'featured_media_type', 'featured_poster_path', 'featured_alt'];

    public function up(): void
    {
        Schema::table('pages', function (Blueprint $t) {
            $t->string('hero_media_path', 255)->nullable();
            $t->string('hero_media_type', 10)->nullable();
            $t->string('hero_poster_path', 255)->nullable();
            $t->string('hero_alt', 255)->nullable();
        });

        Schema::table('courses', function (Blueprint $t) {
            $t->string('featured_media_path', 255)->nullable();
            $t->string('featured_media_type', 10)->nullable();
            $t->string('featured_poster_path', 255)->nullable();
            $t->string('featured_alt', 255)->nullable();
        });
    }

    public function down(): void
    {
        $pageDrop = array_filter($this->pageColumns, fn (string $c) => Schema::hasColumn('pages', $c));
        if ($pageDrop) {
            Schema::table('pages', fn (Blueprint $t) => $t->dropColumn($pageDrop));
        }

        $courseDrop = array_filter($this->courseColumns, fn (string $c) => Schema::hasColumn('courses', $c));
        if ($courseDrop) {
            Schema::table('courses', fn (Blueprint $t) => $t->dropColumn($courseDrop));
        }
    }
};
