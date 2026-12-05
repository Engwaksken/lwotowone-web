<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Workflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CourseDetailsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => uniqid().'@example.test', 'password' => 'Long-test-password', 'role' => 'admin', 'status' => 'active']);
    }

    private function course(array $extra = []): array
    {
        $program = Workflow::insert('programs', ['title' => 'Enterprise skills', 'slug' => uniqid(), 'category' => 'Entrepreneurship', 'summary' => 'Text', 'body' => 'Text', 'status' => 'published']);
        return array_merge(['title' => 'Marketing, Selling and Branding', 'program_id' => $program, 'summary' => 'Sell more of what you make.', 'level' => 'Beginner', 'duration_hours' => 6, 'status' => 'published'], $extra);
    }

    public function test_admin_form_offers_the_course_page_sections(): void
    {
        $this->actingAs($this->admin())->get('/admin/courses')->assertOk()
            ->assertSee('Course description')
            ->assertSee('What learners will be able to do')
            ->assertSee('Who this course is for')
            ->assertSee('What learners need')
            ->assertSee('name="outcomes"', false)
            ->assertSee('placeholder="One outcome per line"', false);
    }

    public function test_course_page_shows_description_outcomes_audience_and_requirements(): void
    {
        $this->actingAs($this->admin())->post('/admin/courses', $this->course([
            'description' => "Learn how small traders win and keep customers.\n\nWe cover pricing, display and word of mouth.",
            'outcomes' => "- Price your products for profit\n2. Design a simple brand\n\n• Sell confidently on WhatsApp",
            'audience' => 'Young traders and makers who already sell or want to start.',
            'requirements' => "A mobile phone\nBasic reading in English",
        ]))->assertSessionHasNoErrors();
        $course = DB::table('courses')->first();
        $this->assertSame('A mobile phone'."\n".'Basic reading in English', $course->requirements);
        auth()->logout();

        $this->get('/courses/'.$course->id)->assertOk()
            ->assertSeeInOrder(['<h1 id="course-title">', 'About this course', 'Learn how small traders win and keep customers.',
                'What you’ll be able to do', '<span>Price your products for profit</span>', '<span>Design a simple brand</span>', '<span>Sell confidently on WhatsApp</span>',
                'Who this course is for', 'Young traders and makers', 'What you’ll need', '<li>A mobile phone</li>', '<li>Basic reading in English</li>',
                'Course at a glance', 'Beginner', '6 hours', 'Enterprise skills'], false)
            ->assertDontSee('<span></span>', false)
            ->assertDontSee('Certificate</dt>', false);
    }

    public function test_empty_sections_are_left_out_and_the_glance_card_links_prerequisites(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/courses', $this->course(['title' => 'Bookkeeping basics']))->assertSessionHasNoErrors();
        $first = DB::table('courses')->where('title', 'Bookkeeping basics')->value('id');
        $this->post('/admin/courses', $this->course())->assertSessionHasNoErrors();
        $second = DB::table('courses')->where('title', 'Marketing, Selling and Branding')->value('id');
        DB::table('courses')->where('id', $second)->update(['prerequisite_course_id' => $first]);
        auth()->logout();

        $this->get('/courses/'.$second)->assertOk()
            ->assertDontSee('About this course')->assertDontSee('What you’ll be able to do')
            ->assertDontSee('Who this course is for')->assertDontSee('What you’ll need')
            ->assertSee('<dt>Complete first</dt><dd><a href="/courses/'.$first.'">Bookkeeping basics</a></dd>', false);
    }

    public function test_admin_form_has_a_luganda_tab_for_course_fields(): void
    {
        $this->actingAs($this->admin())->get('/admin/courses')->assertOk()
            ->assertSee('>Luganda</button>', false)
            ->assertSee('Title (Luganda)')->assertSee('Course description (Luganda)')
            ->assertSee('What learners will be able to do (Luganda)')
            ->assertSee('id="create-record-outcomes_lg-help"', false)
            ->assertSee('id="create-record-title_lg-help"', false);
        $this->assertMatchesRegularExpression('/<textarea id="create-record-outcomes_lg" name="outcomes_lg"\s+lang="lg"/', $this->get('/admin/courses')->getContent());
    }

    public function test_luganda_learners_see_the_luganda_course_text_and_english_where_it_is_blank(): void
    {
        $this->actingAs($this->admin())->post('/admin/courses', $this->course([
            'description' => 'Learn how small traders win customers.', 'outcomes' => "Price your products\nDesign a brand",
            'audience' => 'Young traders.', 'requirements' => 'A mobile phone',
            'title_lg' => 'Okutunda n’okumanyisa', 'summary_lg' => 'Tunda bingi.',
            'description_lg' => 'Yiga engeri abasuubuzi gye bafunamu bakasitoma.', 'outcomes_lg' => "Teekawo emiwendo\nKola akabonero",
            'audience_lg' => '', 'requirements_lg' => '',
        ]))->assertSessionHasNoErrors();
        $course = DB::table('courses')->first();
        $this->assertSame('Okutunda n’okumanyisa', $course->title_lg);

        $learner = User::create(['name' => 'Learner', 'email' => uniqid().'@example.test', 'password' => 'Long-test-password', 'role' => 'participant', 'status' => 'active', 'preferred_language' => 'lg']);
        $this->actingAs($learner)->get('/courses/'.$course->id)->assertOk()
            ->assertSee('<h1 id="course-title">Okutunda n’okumanyisa</h1>', false)
            ->assertSee('Tunda bingi.')
            ->assertSee('Yiga engeri abasuubuzi gye bafunamu bakasitoma.')
            ->assertSee('<span>Teekawo emiwendo</span>', false)->assertDontSee('<span>Price your products</span>', false)
            // Blank translations fall back to English.
            ->assertSee('Young traders.')->assertSee('<li>A mobile phone</li>', false);

        auth()->logout();
        $this->get('/courses/'.$course->id)->assertOk()
            ->assertSee('<h1 id="course-title">Marketing, Selling and Branding</h1>', false)
            ->assertSee('<span>Price your products</span>', false)->assertDontSee('Teekawo emiwendo');
    }

    public function test_search_finds_courses_by_description_and_outcomes(): void
    {
        $this->actingAs($this->admin())->post('/admin/courses', $this->course(['description' => 'Covers market stall displays.', 'outcomes' => 'Write a sales pitch']))->assertSessionHasNoErrors();
        auth()->logout();

        $this->get('/search?q=stall')->assertOk()->assertSee('Marketing, Selling and Branding');
        $this->get('/search?q=pitch')->assertOk()->assertSee('Marketing, Selling and Branding');
    }
}
