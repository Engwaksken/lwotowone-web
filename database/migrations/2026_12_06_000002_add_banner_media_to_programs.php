<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Programmes get the same banner options as website pages: a picture, video or video link, and a banner colour. */
return new class extends Migration {
    private array $columns = ['featured_media_path', 'featured_media_type', 'featured_poster_path', 'featured_alt', 'hero_color'];

    public function up(): void
    {
        if (!Schema::hasTable('programs') || Schema::hasColumn('programs', 'featured_media_path')) return;
        Schema::table('programs', function (Blueprint $t) {
            $t->string('featured_media_path', 255)->nullable();
            $t->string('featured_media_type', 10)->nullable();
            $t->string('featured_poster_path', 255)->nullable();
            $t->string('featured_alt', 255)->nullable();
            $t->string('hero_color', 7)->nullable();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('programs') && Schema::hasColumn('programs', 'featured_media_path')) {
            Schema::table('programs', fn (Blueprint $t) => $t->dropColumn($this->columns));
        }
    }
};
