<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds a banner colour to website pages, and a page for each website section (Programmes, Learn, Opportunities,
 * Apply, Events, Stories, Contact) and About, when missing, so admins can edit its banner headline, intro, picture or video in Website pages.
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('pages')) return;
        if (!Schema::hasColumn('pages', 'hero_color')) {
            Schema::table('pages', fn (Blueprint $t) => $t->string('hero_color', 7)->nullable());
        }
        foreach (\App\Services\SitePages::SECTIONS as $slug => $section) {
            if (DB::table('pages')->where('slug', $slug)->exists()) continue;
            DB::table('pages')->insert([
                'title' => $section['title'],
                'slug' => $slug,
                'body' => $section['lead'],
                'status' => 'published',
                'meta_description' => $section['lead'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        if (!DB::table('pages')->where('slug', 'about')->exists()) {
            DB::table('pages')->insert([
                'title' => 'About us',
                'slug' => 'about',
                'body' => "We are a Ugandan enterprise built around a simple belief: practical education and enterprise development can help people build a livelihood.

Our work brings together vocational learning, entrepreneurship, mentorship and opportunities for young people and communities. We focus on learning people can put to use, ideas they can explore and confidence they can build through experience.",
                'status' => 'published',
                'meta_description' => 'Meet Lwotowone Enterprises Ltd, a Ugandan enterprise connecting practical skills with opportunity.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('pages')) return;
        DB::table('pages')->whereIn('slug', array_keys(\App\Services\SitePages::SECTIONS))->delete();
        if (Schema::hasColumn('pages', 'hero_color')) {
            Schema::table('pages', fn (Blueprint $t) => $t->dropColumn('hero_color'));
        }
    }
};
