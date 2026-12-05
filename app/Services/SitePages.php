<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Website sections whose banner is edited in Website pages. The page with the section's slug supplies the banner
 * headline (title), the intro under it (body), the picture or video, and the banner colour; the listings below are
 * added automatically. The defaults here are used until an admin edits the page, or when it is not published.
 */
class SitePages
{
    public const SECTIONS = [
        'programs' => ['path' => '/programs', 'title' => 'Programmes', 'lead' => 'Pathways in farming, trades and enterprise. Each programme brings together short courses, mentoring and support.'],
        'courses' => ['path' => '/courses', 'title' => 'Learn', 'lead' => 'Short, hands-on courses built around real work. Learn at your pace and earn a certificate when you finish.'],
        'opportunities' => ['path' => '/opportunities', 'title' => 'Opportunities', 'lead' => 'Jobs, placements and enterprise openings from our partners. Apply before the deadline.'],
        'calls' => ['path' => '/calls', 'title' => 'Apply', 'lead' => 'Open calls for courses and opportunities. Read what each one offers and apply before it closes.'],
        'events' => ['path' => '/events', 'title' => 'Events', 'lead' => 'Open days, workshops and meet-ups where you can learn, ask questions and meet others.'],
        'posts' => ['path' => '/posts', 'title' => 'Stories', 'lead' => 'Stories from learners, mentors and communities putting new skills to work.'],
        'contact' => ['path' => '/contact', 'title' => 'Contact us', 'lead' => 'Ask about training, mentorship, partnerships or enterprise development.'],
    ];

    /** Contact details shown on the Contact us page; edited in Site settings or on the Contact page in Website pages. */
    public const CONTACT_RULES = [
        'contact_phone' => ['nullable', 'string', 'max:60'],
        'contact_whatsapp' => ['nullable', 'string', 'max:60'],
        'contact_email' => ['nullable', 'email', 'max:190'],
        'contact_address' => ['nullable', 'string', 'max:500'],
        'contact_hours' => ['nullable', 'string', 'max:300'],
        'contact_map_location' => ['nullable', 'string', 'max:300'],
    ];

    /** Saves validated contact details to the settings table. */
    public static function saveContact(array $data): void
    {
        foreach (array_intersect_key($data, self::CONTACT_RULES) as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => trim((string) $value), 'updated_at' => now(), 'created_at' => now()]);
        }
    }

    /** Where a page is shown on the website: its section address, / for home, /about, else /pages/{slug}. */
    public static function path(string $slug): string
    {
        return self::SECTIONS[$slug]['path'] ?? match ($slug) {
            'home' => '/',
            'about' => '/about',
            default => '/pages/'.$slug,
        };
    }

    /**
     * Banner content for a section: title, lead, colour and the hero media URLs, ready for the page-hero component.
     *
     * @return array{sitePage:?object,heroTitle:string,heroLead:string,heroColor:?string,hero_media_url:?string,hero_poster_url:?string}
     */
    public static function banner(string $slug): array
    {
        $section = self::SECTIONS[$slug];
        $page = Schema::hasTable('pages') ? DB::table('pages')->where('slug', $slug)->where('status', 'published')->first() : null;
        $lead = trim((string) ($page->body ?? ''));
        return [
            'sitePage' => $page,
            'heroTitle' => trim((string) ($page->title ?? '')) ?: $section['title'],
            'heroLead' => $lead !== '' ? $lead : $section['lead'],
            'heroColor' => self::color($page),
        ] + FeaturedMedia::urls($page, 'pages');
    }

    /** The page's banner colour when it is a valid #rrggbb value. */
    public static function color(?object $page): ?string
    {
        $color = (string) ($page->hero_color ?? '');
        return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? strtolower($color) : null;
    }
}
