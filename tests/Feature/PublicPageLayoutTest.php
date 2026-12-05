<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Workflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PublicPageLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_open_with_a_full_width_banner(): void
    {
        $this->get('/')->assertOk()->assertSee('class="page-hero page-hero-large has-aside home-hero"', false)->assertSee('Happening now')->assertSee('class="home-perks-band"', false);
        $this->get('/about')->assertOk()->assertSee('page-hero page-hero-medium about-hero', false);
        $this->get('/courses')->assertOk()->assertSee('page-hero page-hero-compact list-hero', false);
    }

    public function test_home_banner_plays_an_uploaded_video_behind_the_text(): void
    {
        DB::table('pages')->where('slug', 'home')->update(['status' => 'published', 'hero_media_type' => 'video', 'hero_media_path' => 'pages/intro.mp4', 'hero_alt' => 'Learners at a workshop']);

        $this->get('/')->assertOk()
            ->assertSee('class="page-hero page-hero-large has-media has-aside home-hero"', false)
            ->assertSee('class="page-hero-media"', false)->assertSee('data-hero-video', false)
            ->assertSee('aria-label="Learners at a workshop"', false)->assertSee('data-hero-video-toggle', false);
    }

    public function test_programme_page_lists_its_published_courses_and_event_page_shows_the_facts(): void
    {
        $teacher = User::create(['name' => 'Teacher', 'email' => 'teacher-layout@example.test', 'password' => Hash::make('A-long-test-password'), 'role' => 'instructor', 'status' => 'active']);
        $program = Workflow::insert('programs', ['title' => 'Farm skills', 'slug' => 'farm-skills-layout', 'category' => 'Agribusiness', 'summary' => 'Grow and sell.', 'body' => 'All about farming.', 'status' => 'published']);
        Workflow::insert('courses', ['program_id' => $program, 'instructor_id' => $teacher->id, 'title' => 'Poultry basics', 'summary' => 'Raise healthy birds.', 'level' => 'Beginner', 'duration_hours' => 6, 'status' => 'published']);
        Workflow::insert('courses', ['program_id' => $program, 'instructor_id' => $teacher->id, 'title' => 'Hidden draft course', 'summary' => 'Not yet.', 'level' => 'Beginner', 'duration_hours' => 2, 'status' => 'draft']);

        $this->get('/programs/'.$program)->assertOk()
            ->assertSee('page-hero page-hero-medium detail-hero', false)
            ->assertSeeInOrder(['<h1>Farm skills</h1>', 'About this programme', 'Courses in this programme', 'Poultry basics'], false)
            ->assertDontSee('Hidden draft course');

        $event = DB::table('events')->insertGetId(['title' => 'Open day', 'description' => 'Come along.', 'starts_at' => now()->addWeek()->setTime(10, 0), 'ends_at' => now()->addWeek()->setTime(13, 0), 'location' => 'Gulu', 'capacity' => 50, 'status' => 'published', 'created_at' => now(), 'updated_at' => now()]);
        $this->get('/events/'.$event)->assertOk()
            ->assertSeeInOrder(['All events', '<h1>Open day</h1>', 'About this event', 'At a glance', 'Gulu', '50'], false);
    }

    public function test_every_website_section_has_a_page_admins_can_edit(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-sections@example.test', 'password' => Hash::make('A-long-test-password'), 'role' => 'admin', 'status' => 'active']);
        foreach (['programs', 'courses', 'opportunities', 'calls', 'events', 'posts', 'contact', 'about', 'home'] as $slug) {
            $this->assertTrue(DB::table('pages')->where('slug', $slug)->exists(), "Website pages should include $slug.");
        }
        $this->actingAs($admin)->get('/admin/pages')->assertOk()
            ->assertSee('href="/events"', false)->assertSee('href="/calls"', false)->assertSee('href="/contact"', false)
            ->assertSee('Banner colour')->assertSee('data-color-picker', false);

        $events = DB::table('pages')->where('slug', 'events')->first();
        $this->get('/admin/pages/'.$events->id.'/edit')->assertOk()->assertSee('This page sets the banner at the top of');
        $this->put('/admin/pages/'.$events->id, ['title' => 'Meet us in person', 'slug' => 'events', 'status' => 'published', 'body' => 'Workshops near you.', 'meta_description' => '', 'hero_color' => '#5A1F3D', 'media_source' => 'none'])->assertSessionHasNoErrors();
        $this->put('/admin/pages/'.$events->id, ['title' => 'Meet us in person', 'slug' => 'events', 'status' => 'published', 'body' => 'Workshops near you.', 'hero_color' => 'red', 'media_source' => 'none'])->assertSessionHasErrors('hero_color');
        auth()->logout();

        $this->get('/events')->assertOk()
            ->assertSee('style="--hero-color:#5a1f3d"', false)
            ->assertSee('<h1>Meet us in person</h1>', false)->assertSee('Workshops near you.');
        $this->get('/pages/events')->assertRedirect('/events');
        $this->get('/calls')->assertOk()->assertSee('page-hero page-hero-compact list-hero', false)->assertSee('<h1>Apply</h1>', false);
        $this->get('/contact')->assertOk()->assertSee('page-hero page-hero-compact list-hero', false)->assertSee('<h1>Contact us</h1>', false)->assertSee('Send us a message');

        // An unpublished section page falls back to the standard banner instead of hiding the listing.
        DB::table('pages')->where('slug', 'events')->update(['status' => 'draft']);
        $this->get('/events')->assertOk()->assertSee('<h1>Events</h1>', false)->assertDontSee('--hero-color', false);
    }

    public function test_about_banner_uses_the_page_title(): void
    {
        DB::table('pages')->updateOrInsert(['slug' => 'about'], ['title' => 'Who we are', 'body' => 'Our story so far.', 'status' => 'published', 'meta_description' => 'We teach practical skills.', 'hero_color' => '#123456', 'created_at' => now(), 'updated_at' => now()]);
        $this->get('/about')->assertOk()->assertSee('<h1>Who we are</h1>', false)->assertSee('We teach practical skills.')->assertSee('style="--hero-color:#123456"', false);
    }

    public function test_admin_edits_contact_details_and_map_on_the_contact_page_form(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-contact@example.test', 'password' => Hash::make('A-long-test-password'), 'role' => 'admin', 'status' => 'active']);
        $contact = DB::table('pages')->where('slug', 'contact')->first();
        $page = ['title' => 'Contact us', 'slug' => 'contact', 'status' => 'published', 'body' => 'Ask us anything.', 'media_source' => 'none', 'contact_details_present' => 1];

        $this->actingAs($admin)->get('/admin/pages/'.$contact->id.'/edit')->assertOk()
            ->assertSee('Contact details and map')->assertSee('name="contact_whatsapp"', false)->assertSee('name="contact_map_location"', false);
        $this->get('/admin/pages/'.DB::table('pages')->where('slug', 'events')->value('id').'/edit')->assertOk()->assertDontSee('Contact details and map');

        $this->put('/admin/pages/'.$contact->id, $page + ['contact_email' => 'not-an-email'])->assertSessionHasErrors('contact_email');
        $this->assertNull(DB::table('settings')->where('key', 'contact_email')->value('value'));

        $this->put('/admin/pages/'.$contact->id, $page + ['contact_phone' => '+256 700 111 222', 'contact_whatsapp' => '+256 772 333 444', 'contact_email' => 'hello@example.test', 'contact_address' => 'Plot 5, Gulu', 'contact_hours' => '', 'contact_map_location' => 'Gulu, Uganda'])->assertSessionHasNoErrors();
        $this->get('/admin/site-settings')->assertOk()->assertSee('value="+256 772 333 444"', false);
        auth()->logout();

        $this->get('/contact')->assertOk()
            ->assertSeeInOrder(['contact-form', 'contact-details', 'https://wa.me/256772333444', '</aside>', 'class="contact-map"', 'Find us', 'Get directions', 'https://www.google.com/maps?q=Gulu%2C+Uganda&amp;output=embed'], false)
            ->assertSee('mailto:hello@example.test', false)
            ->assertSeeInOrder(['class="contact-quick-actions"', 'href="tel:+256700111222"', 'Call us', 'https://wa.me/256772333444', 'WhatsApp', 'Email us'], false);
    }

    public function test_approach_page_shows_its_statement_pathway_and_principles(): void
    {
        $body = "Our vision for TVET is skills with purpose.\n\nTraining should respond to real-world needs.\n\nLEARN → PRACTICE → CREATE → EARN\nWe want learners to leave with more than a certificate.\n\nOUR YOUTH DEVELOPMENT PHILOSOPHY\nEvery young person has potential.\n\nLearn a practical skill. Develop a strong work ethic. Think entrepreneurially. Solve real problems.";
        DB::table('pages')->updateOrInsert(['slug' => 'approach'], ['title' => 'Our Approach to TVET', 'body' => $body, 'status' => 'published', 'meta_description' => 'Our Approach to TVET', 'created_at' => now(), 'updated_at' => now()]);

        $this->get('/approach')->assertOk()
            ->assertSee('page-hero page-hero-medium approach-hero', false)
            ->assertSeeInOrder([
                '<h1>Our Approach to TVET</h1>',
                'class="approach-statement">Our vision for TVET is skills with purpose.</h2>',
                'Training should respond to real-world needs.',
                'class="approach-steps"', 'fa-book-open', 'Learn', 'Practice', 'Create', 'fa-coins', 'Earn',
                'We want learners to leave with more than a certificate.',
                '>Our youth development philosophy</h2>', 'Every young person has potential.',
                'class="approach-principles"', 'Learn a practical skill', 'Develop a strong work ethic', 'Think entrepreneurially', 'Solve real problems',
                'class="page-band approach-cta"',
            ], false)
            ->assertDontSee('LEARN → PRACTICE')
            ->assertDontSee('<p class="page-hero-lead">Our Approach to TVET</p>', false);

        $admin = User::create(['name' => 'Admin', 'email' => 'admin-approach@example.test', 'password' => Hash::make('A-long-test-password'), 'role' => 'admin', 'status' => 'active']);
        $this->actingAs($admin)->get('/admin/pages/'.DB::table('pages')->where('slug', 'approach')->value('id').'/edit')->assertOk()->assertSee('This is the Our approach page.');
    }

    public function test_page_blocks_keep_ordinary_text_as_paragraphs(): void
    {
        $parsed = \App\Services\PageBlocks::parse("We train young people.\n\nIt works. It is practical. We like it. You will too, we hope, if you try it for a while and keep going.\n\nThis line has no arrows.");
        $this->assertSame('We train young people.', $parsed['intro']);
        $this->assertSame(['paragraph', 'paragraph'], array_column($parsed['sections'][0]['blocks'], 'type'));
    }
}
