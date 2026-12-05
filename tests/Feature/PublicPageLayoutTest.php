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
}
