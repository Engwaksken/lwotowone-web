<?php
namespace App\Http\Controllers;

use App\Services\Catalog;
use App\Services\LearningContent;
use App\Services\Workflow;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Staff drag a course's lessons (and its modules) into the order learners should take them. */
class LessonOrderController extends Controller
{
    public function show(Request $r)
    {
        abort_unless(Catalog::allowed($r->user(), 'lessons'), 403);
        $data = $r->validate(['course' => 'nullable|integer', 'language' => 'nullable|in:en,lg']);
        $language = $data['language'] ?? 'en';
        $courses = $this->courses($r)->orderBy('title')->get(['id', 'title', 'title_lg', 'status']);
        $course = isset($data['course']) ? $courses->firstWhere('id', (int) $data['course']) : null;
        abort_if(isset($data['course']) && !$course, 404);

        $groups = collect();
        if ($course) {
            $modules = $this->modules((int) $course->id)->get();
            $moduleIds = $modules->pluck('id')->map(fn ($id) => (int) $id)->all();
            $lessons = $this->lessons((int) $course->id, $language)->get()
                ->each(fn ($lesson) => $lesson->format = LearningContent::format($lesson, 'lessons'))
                ->groupBy(fn ($lesson) => in_array((int) $lesson->module_id, $moduleIds, true) ? (int) $lesson->module_id : 0);
            $groups->push((object) ['module' => null, 'lessons' => $lessons->get(0, collect())]);
            foreach ($modules as $module) {
                $groups->push((object) ['module' => $module, 'lessons' => $lessons->get((int) $module->id, collect())]);
            }
        }

        return view('admin.lesson-order', ['courses' => $courses, 'course' => $course, 'language' => $language, 'groups' => $groups]);
    }

    public function save(Request $r)
    {
        abort_unless(Catalog::allowed($r->user(), 'lessons'), 403);
        $data = $r->validate([
            'course_id' => 'required|integer', 'language' => 'required|in:en,lg',
            'lessons' => 'nullable|array', 'lessons.*' => 'integer|distinct',
            'modules' => 'nullable|array', 'modules.*' => 'integer|distinct',
        ]);
        $course = $this->courses($r)->findOrFail($data['course_id']);
        $lessons = array_map('intval', $data['lessons'] ?? []);
        $modules = array_map('intval', $data['modules'] ?? []);
        $stale = 'The lessons in this course changed while you were reordering. Reload the page and try again.';
        if (!$this->sameIds($lessons, $this->lessons((int) $course->id, $data['language'])->pluck('lessons.id'))) Workflow::invalid('lessons', $stale);
        if (!$this->sameIds($modules, $this->modules((int) $course->id)->pluck('id'))) Workflow::invalid('modules', $stale);

        DB::transaction(function () use ($r, $course, $lessons, $modules) {
            foreach ($modules as $index => $id) DB::table('course_modules')->where('id', $id)->where('course_id', $course->id)->update(['position' => $index + 1, 'updated_at' => now()]);
            foreach ($lessons as $index => $id) DB::table('lessons')->where('id', $id)->where('course_id', $course->id)->update(['position' => $index + 1, 'updated_at' => now()]);
            DB::table('audit_logs')->insert(['user_id' => $r->user()->id, 'module' => 'lessons', 'action' => 'reorder', 'record_id' => $course->id, 'created_at' => now(), 'updated_at' => now()]);
        });

        return redirect('/admin/lessons/order?course='.$course->id.'&language='.$data['language'])->with('success', 'Lesson order saved. Learners now see the lessons in this order.');
    }

    private function courses(Request $r)
    {
        return Catalog::scope(Catalog::query('courses'), $r->user(), 'courses');
    }

    /** Every lesson in one language, drafts included, in the order learners take them. */
    private function lessons(int $courseId, string $language)
    {
        return DB::table('lessons')->leftJoin('course_modules', 'course_modules.id', '=', 'lessons.module_id')
            ->where('lessons.course_id', $courseId)
            ->where(fn ($q) => $q->where('lessons.content_language', $language)->when($language === 'en', fn ($q) => $q->orWhereNull('lessons.content_language')))
            ->select('lessons.*')
            ->orderByRaw('COALESCE(course_modules.position, 0)')->orderBy('course_modules.id')->orderBy('lessons.position')->orderBy('lessons.id');
    }

    private function modules(int $courseId)
    {
        return DB::table('course_modules')->where('course_id', $courseId)->orderBy('position')->orderBy('id');
    }

    private function sameIds(array $submitted, Collection $expected): bool
    {
        sort($submitted);
        return $submitted === $expected->map(fn ($id) => (int) $id)->sort()->values()->all();
    }
}
