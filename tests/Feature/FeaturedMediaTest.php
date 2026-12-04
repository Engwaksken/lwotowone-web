<?php

namespace Tests\Feature;

use App\Models\InstructorRecord;
use App\Models\Record;
use App\Models\User;
use App\Services\Workflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FeaturedMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        Record::flushEventListeners();
        InstructorRecord::flushEventListeners();
        parent::tearDown();
    }

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => uniqid().'@example.test', 'password' => 'Long-test-password', 'role' => 'admin', 'status' => 'active']);
    }

    private function slug(): string
    {
        return 'hero-'.bin2hex(random_bytes(4));
    }

    private function page(array $extra = []): array
    {
        return array_merge(['title' => 'Hero page', 'slug' => $this->slug(), 'body' => 'Text', 'status' => 'published'], $extra);
    }

    private function course(array $extra = []): array
    {
        $program = Workflow::insert('programs', ['title' => 'Program', 'slug' => uniqid(), 'category' => 'TVET', 'summary' => 'Text', 'body' => 'Text', 'status' => 'published']);
        return array_merge(['title' => 'Tailoring basics', 'program_id' => $program, 'summary' => 'Learn to sew', 'level' => 'Beginner', 'duration_hours' => 4, 'status' => 'published'], $extra);
    }

    private function storedFiles(): array
    {
        return Storage::disk('public')->allFiles();
    }

    public function test_admin_uploads_a_hero_picture_and_the_public_page_gets_its_url(): void
    {
        $admin = $this->admin();
        $page = $this->page(['media' => UploadedFile::fake()->image('hero.jpg', 1600, 900), 'media_alt' => 'Students sewing']);
        $this->actingAs($admin)->post('/admin/pages', $page)->assertSessionHasNoErrors();

        $row = DB::table('pages')->where('slug', $page['slug'])->first();
        $this->assertSame('image', $row->hero_media_type);
        $this->assertMatchesRegularExpression('#^pages/.+\.jpe?g$#', $row->hero_media_path);
        $this->assertNull($row->hero_poster_path);
        $this->assertSame('Students sewing', $row->hero_alt);
        Storage::disk('public')->assertExists($row->hero_media_path);

        $this->get('/pages/'.$page['slug'])->assertOk()
            ->assertViewHas('hero_media_url', Storage::disk('public')->url($row->hero_media_path))
            ->assertViewHas('hero_poster_url', null)
            ->assertViewHas('featured_media_url', null);
    }

    public function test_public_page_without_media_has_no_hero_url(): void
    {
        $page = $this->page();
        $this->actingAs($this->admin())->post('/admin/pages', $page)->assertSessionHasNoErrors();

        $this->get('/pages/'.$page['slug'])->assertOk()
            ->assertViewHas('hero_media_url', null)
            ->assertViewHas('hero_poster_url', null);
        $this->assertSame([], $this->storedFiles());
    }

    public function test_course_video_is_stored_with_its_poster_and_the_detail_page_gets_both_urls(): void
    {
        $course = $this->course(['media' => UploadedFile::fake()->create('intro.mp4', 2048, 'video/mp4'), 'poster' => UploadedFile::fake()->image('poster.png', 1280, 720), 'media_alt' => 'Sewing demo']);
        $this->actingAs($this->admin())->post('/admin/courses', $course)->assertSessionHasNoErrors();

        $row = DB::table('courses')->where('title', 'Tailoring basics')->first();
        $this->assertSame('video', $row->featured_media_type);
        $this->assertMatchesRegularExpression('#^courses/.+\.mp4$#', $row->featured_media_path);
        $this->assertMatchesRegularExpression('#^courses/.+\.png$#', $row->featured_poster_path);
        Storage::disk('public')->assertExists($row->featured_media_path);
        Storage::disk('public')->assertExists($row->featured_poster_path);

        $this->get('/courses/'.$row->id)->assertOk()
            ->assertViewHas('featured_media_url', Storage::disk('public')->url($row->featured_media_path))
            ->assertViewHas('featured_poster_url', Storage::disk('public')->url($row->featured_poster_path))
            ->assertViewHas('hero_media_url', null);
    }

    public function test_course_detail_without_media_has_no_featured_url(): void
    {
        $this->actingAs($this->admin())->post('/admin/courses', $this->course())->assertSessionHasNoErrors();
        $id = DB::table('courses')->value('id');

        $this->get('/courses/'.$id)->assertOk()
            ->assertViewHas('featured_media_url', null)
            ->assertViewHas('featured_poster_url', null);
    }

    public function test_a_poster_sent_with_a_picture_is_ignored(): void
    {
        $page = $this->page(['media' => UploadedFile::fake()->image('hero.png', 800, 600), 'poster' => UploadedFile::fake()->image('poster.png', 800, 600)]);
        $this->actingAs($this->admin())->post('/admin/pages', $page)->assertSessionHasNoErrors();

        $row = DB::table('pages')->where('slug', $page['slug'])->first();
        $this->assertSame('image', $row->hero_media_type);
        $this->assertNull($row->hero_poster_path);
        $this->assertCount(1, Storage::disk('public')->allFiles('pages'));
    }

    public function test_media_must_be_a_picture_or_video_within_its_size_limit(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->post('/admin/pages', $this->page(['media' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('media');
        $this->post('/admin/pages', $this->page(['media' => UploadedFile::fake()->image('huge.jpg')->size(5121)]))->assertSessionHasErrors('media');
        $this->post('/admin/courses', $this->course(['media' => UploadedFile::fake()->create('long.mp4', 51201, 'video/mp4')]))->assertSessionHasErrors('media');
        $this->post('/admin/courses', $this->course(['media' => UploadedFile::fake()->create('clip.mov', 100, 'video/quicktime')]))->assertSessionHasErrors('media');
        $this->post('/admin/courses', $this->course(['media' => UploadedFile::fake()->image('ok.jpg')->size(5120), 'poster' => UploadedFile::fake()->create('poster.gif', 10, 'image/gif')]))->assertSessionHasNoErrors();
    }

    public function test_a_video_poster_must_be_a_small_picture(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/courses', $this->course(['media' => UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4'), 'poster' => UploadedFile::fake()->create('poster.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('poster');
        $this->post('/admin/courses', $this->course(['media' => UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4'), 'poster' => UploadedFile::fake()->image('big.png')->size(5121)]))->assertSessionHasErrors('poster');
    }

    public function test_rejected_uploads_write_no_files_and_no_rows(): void
    {
        $this->actingAs($this->admin());
        $slug = $this->slug();

        $this->post('/admin/pages', $this->page(['slug' => $slug, 'media' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('media');
        $this->post('/admin/courses', $this->course(['media' => UploadedFile::fake()->image('ok.jpg', 800, 600), 'image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('image');

        $this->assertFalse(DB::table('pages')->where('slug', $slug)->exists());
        $this->assertDatabaseCount('courses', 0);
        $this->assertSame([], $this->storedFiles());
    }

    public function test_replacing_and_removing_media_deletes_the_old_files(): void
    {
        $admin = $this->admin();
        $page = $this->page(['media' => UploadedFile::fake()->image('first.jpg', 800, 600), 'poster' => UploadedFile::fake()->image('p.jpg', 800, 600)]);
        $this->actingAs($admin)->post('/admin/pages', $page)->assertSessionHasNoErrors();
        $id = DB::table('pages')->where('slug', $page['slug'])->value('id');
        $first = DB::table('pages')->where('id', $id)->value('hero_media_path');
        Storage::disk('public')->assertExists($first);

        // Saving other fields keeps the media.
        $this->put("/admin/pages/$id", $this->page(['slug' => $page['slug'], 'title' => 'Renamed']))->assertSessionHasNoErrors();
        $this->assertSame($first, DB::table('pages')->where('id', $id)->value('hero_media_path'));
        Storage::disk('public')->assertExists($first);

        // A new upload replaces the file and removes the old one.
        $this->put("/admin/pages/$id", $this->page(['slug' => $page['slug'], 'media' => UploadedFile::fake()->image('second.png', 800, 600)]))->assertSessionHasNoErrors();
        $second = DB::table('pages')->where('id', $id)->value('hero_media_path');
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        // Remove clears the columns and the file.
        $this->put("/admin/pages/$id", $this->page(['slug' => $page['slug'], 'remove_media' => 1]))->assertSessionHasNoErrors();
        $row = DB::table('pages')->where('id', $id)->first();
        $this->assertNull($row->hero_media_path);
        $this->assertNull($row->hero_media_type);
        $this->assertNull($row->hero_alt);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_switching_from_video_to_picture_removes_the_old_poster(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/courses', $this->course(['media' => UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4'), 'poster' => UploadedFile::fake()->image('p.png', 800, 600)]))->assertSessionHasNoErrors();
        $row = DB::table('courses')->first();
        Storage::disk('public')->assertExists($row->featured_poster_path);

        $this->put('/admin/courses/'.$row->id, $this->course(['media' => UploadedFile::fake()->image('still.jpg', 800, 600)]))->assertSessionHasNoErrors();
        $row = DB::table('courses')->first();
        $this->assertSame('image', $row->featured_media_type);
        $this->assertNull($row->featured_poster_path);
        $this->assertCount(1, $this->storedFiles());
    }

    public function test_deleting_a_page_or_course_removes_its_media_files(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->post('/admin/pages', $this->page(['slug' => 'gone-page', 'media' => UploadedFile::fake()->image('a.jpg', 800, 600)]))->assertSessionHasNoErrors();
        $pageId = DB::table('pages')->where('slug', 'gone-page')->value('id');
        $pagePath = DB::table('pages')->where('id', $pageId)->value('hero_media_path');
        $this->delete("/admin/pages/$pageId")->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($pagePath);

        $this->post('/admin/courses', $this->course(['media' => UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4'), 'poster' => UploadedFile::fake()->image('p.png', 800, 600)]))->assertSessionHasNoErrors();
        $course = DB::table('courses')->first();
        $this->post('/admin/courses/bulk-delete', ['record_ids' => [$course->id]])->assertRedirect('/admin/courses');
        Storage::disk('public')->assertMissing($course->featured_media_path);
        Storage::disk('public')->assertMissing($course->featured_poster_path);
    }

    public function test_bulk_deleting_pages_removes_their_media_files(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/pages', $this->page(['slug' => 'bulk-one', 'media' => UploadedFile::fake()->image('a.jpg', 800, 600)]))->assertSessionHasNoErrors();
        $id = DB::table('pages')->where('slug', 'bulk-one')->value('id');
        $path = DB::table('pages')->where('id', $id)->value('hero_media_path');

        $this->post('/admin/pages/bulk-delete', ['record_ids' => [$id]])->assertRedirect('/admin/pages');
        Storage::disk('public')->assertMissing($path);
    }

    public function test_failed_page_save_removes_new_files_and_keeps_the_old_ones(): void
    {
        $admin = $this->admin();
        $page = $this->page(['media' => UploadedFile::fake()->image('old.jpg', 800, 600)]);
        $this->actingAs($admin)->post('/admin/pages', $page)->assertSessionHasNoErrors();
        $id = DB::table('pages')->where('slug', $page['slug'])->value('id');
        $old = DB::table('pages')->where('id', $id)->value('hero_media_path');

        Record::saving(function () {
            throw new \RuntimeException('Simulated save failure.');
        });
        try {
            $this->put("/admin/pages/$id", $this->page(['slug' => $page['slug'], 'media' => UploadedFile::fake()->image('new.png', 800, 600)]));
        } catch (\RuntimeException) {
            // The failure may surface as an exception in the test; the assertions below are what matter.
        }
        Record::flushEventListeners();

        $this->assertSame($old, DB::table('pages')->where('id', $id)->value('hero_media_path'));
        $this->assertSame(['pages/'.basename($old)], $this->storedFiles());
    }

    public function test_failed_course_save_removes_new_files_and_keeps_the_old_ones(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/courses', $this->course(['media' => UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4'), 'poster' => UploadedFile::fake()->image('p.png', 800, 600)]))->assertSessionHasNoErrors();
        $row = DB::table('courses')->first();

        InstructorRecord::saving(function () {
            throw new \RuntimeException('Simulated save failure.');
        });
        try {
            $this->put('/admin/courses/'.$row->id, $this->course(['media' => UploadedFile::fake()->image('new.jpg', 800, 600)]));
        } catch (\RuntimeException) {
            // See the page test above.
        }
        InstructorRecord::flushEventListeners();

        $after = DB::table('courses')->where('id', $row->id)->first();
        $this->assertSame('video', $after->featured_media_type);
        $this->assertSame($row->featured_media_path, $after->featured_media_path);
        Storage::disk('public')->assertExists($row->featured_media_path);
        Storage::disk('public')->assertExists($row->featured_poster_path);
        $this->assertCount(2, $this->storedFiles());
    }

    public function test_public_pages_render_the_hero_picture_and_course_video(): void
    {
        $this->actingAs($this->admin());
        $page = $this->page(['media' => UploadedFile::fake()->image('hero.jpg', 800, 600), 'media_alt' => 'Students sewing']);
        $this->post('/admin/pages', $page)->assertSessionHasNoErrors();
        $heroUrl = Storage::disk('public')->url(DB::table('pages')->where('slug', $page['slug'])->value('hero_media_path'));
        $this->get('/pages/'.$page['slug'])->assertOk()
            ->assertSee('<img src="'.e($heroUrl).'" alt="Students sewing"', false);

        $this->post('/admin/courses', $this->course(['media' => UploadedFile::fake()->create('intro.mp4', 500, 'video/mp4'), 'poster' => UploadedFile::fake()->image('p.png', 800, 600)]))->assertSessionHasNoErrors();
        $course = DB::table('courses')->first();
        $this->get('/courses/'.$course->id)->assertOk()
            ->assertSee('<video src="'.e(Storage::disk('public')->url($course->featured_media_path)).'"', false)
            ->assertSee('poster="'.e(Storage::disk('public')->url($course->featured_poster_path)).'"', false);
    }

    public function test_admin_list_dialogs_offer_media_uploads_for_pages_and_courses(): void
    {
        $this->actingAs($this->admin());
        $page = $this->page(['media' => UploadedFile::fake()->image('hero.jpg', 800, 600)]);
        $this->post('/admin/pages', $page)->assertSessionHasNoErrors();
        $pageId = DB::table('pages')->where('slug', $page['slug'])->value('id');
        $this->post('/admin/courses', $this->course())->assertSessionHasNoErrors();
        $courseId = DB::table('courses')->value('id');

        $this->get('/admin/pages')->assertOk()
            ->assertSee('id="create-record-media"', false)
            ->assertSee('id="edit-record-'.$pageId.'-media"', false)
            ->assertSee('name="remove_media"', false);
        $this->get('/admin/courses')->assertOk()
            ->assertSee('id="create-record-media"', false)
            ->assertSee('id="create-record-course-image"', false)
            ->assertSee('id="edit-record-'.$courseId.'-media"', false)
            ->assertSee('id="edit-record-'.$courseId.'-poster"', false);
    }

    public function test_admin_forms_offer_media_poster_alt_and_remove_fields(): void
    {
        $admin = $this->actingAs($this->admin());
        $admin->get('/admin/pages/create')->assertOk()
            ->assertSee('name="media"', false)->assertSee('name="poster"', false)
            ->assertSee('name="media_alt"', false)->assertSee('Hero media');
        $admin->get('/admin/courses/create')->assertOk()
            ->assertSee('name="media"', false)->assertSee('name="poster"', false)
            ->assertSee('name="media_alt"', false)->assertSee('Featured media');
    }
}
