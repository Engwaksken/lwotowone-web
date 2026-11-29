<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LearningAccess;
use App\Services\Workflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LessonOrderTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create(['name'=>ucfirst($role),'email'=>uniqid().'@example.test','password'=>'Long-test-password','role'=>$role,'status'=>'active']);
    }

    private function course(?User $instructor=null): int
    {
        $program=Workflow::insert('programs',['title'=>'Program','slug'=>uniqid(),'category'=>'TVET','summary'=>'Text','body'=>'Text','status'=>'published']);
        $instructor??=$this->user('instructor');
        $course=Workflow::insert('courses',['program_id'=>$program,'title'=>'Poultry basics','summary'=>'Text','instructor_id'=>$instructor->id,'duration_hours'=>1,'status'=>'published']);
        Workflow::insert('course_instructors',['course_id'=>$course,'user_id'=>$instructor->id]);
        return $course;
    }

    private function lesson(int $course,string $title,int $position,string $language='en',?int $module=null,string $status='published'): int
    {
        return Workflow::insert('lessons',['course_id'=>$course,'title'=>$title,'body'=>'Text','content_format'=>'text','content_source'=>'write','content_body'=>'Text','content_language'=>$language,'position'=>$position,'status'=>$status,'module_id'=>$module]);
    }

    public function test_staff_see_lessons_in_learner_order_and_save_a_new_order(): void
    {
        $course=$this->course();
        $first=$this->lesson($course,'Housing',1);
        $second=$this->lesson($course,'Feeding',2,'en',null,'draft');
        $third=$this->lesson($course,'Vaccination',3);
        $luganda=$this->lesson($course,'Okuliisa',1,'lg');
        $admin=$this->user('admin');

        $this->actingAs($admin)->get('/admin/lessons')->assertOk()->assertSee('href="/admin/lessons/order"',false);
        $this->get('/admin/courses')->assertOk()->assertSee('/admin/lessons/order?course='.$course,false);
        $this->get('/admin/lessons/order')->assertOk()->assertSee('Choose a course')->assertDontSee('data-lesson-order',false);
        $this->get('/admin/lessons/order?course='.$course)->assertOk()
            ->assertSeeInOrder(['Housing','Feeding','Vaccination'])->assertDontSee('Okuliisa')
            ->assertSee('data-status="draft"',false);

        $this->post('/admin/lessons/order',['course_id'=>$course,'language'=>'en','lessons'=>[$third,$first,$second]])
            ->assertRedirect('/admin/lessons/order?course='.$course.'&language=en')->assertSessionHas('success');

        $positions=DB::table('lessons')->pluck('position','id')->map(fn($position)=>(int)$position);
        $this->assertSame([1,2,3,1],[$positions[$third],$positions[$first],$positions[$second],$positions[$luganda]]);
        $this->assertSame([$third,$first],LearningAccess::lessons($course,'en')->pluck('id')->all());
        $this->assertDatabaseHas('audit_logs',['module'=>'lessons','action'=>'reorder','record_id'=>$course]);
    }

    public function test_modules_can_be_reordered_and_lessons_stay_in_their_module(): void
    {
        $course=$this->course();
        $intro=Workflow::insert('course_modules',['course_id'=>$course,'title'=>'Introduction','position'=>1,'status'=>'published']);
        $advanced=Workflow::insert('course_modules',['course_id'=>$course,'title'=>'Advanced','position'=>2,'status'=>'published']);
        $loose=$this->lesson($course,'Welcome',1);
        $a=$this->lesson($course,'Intro lesson',1,'en',$intro);
        $b=$this->lesson($course,'Advanced lesson',1,'en',$advanced);

        $this->actingAs($this->user('admin'))->get('/admin/lessons/order?course='.$course)->assertOk()
            ->assertSeeInOrder(['Welcome','Module: <span data-order-name>Introduction','Intro lesson','Module: <span data-order-name>Advanced','Advanced lesson'],false);

        $this->post('/admin/lessons/order',['course_id'=>$course,'language'=>'en','lessons'=>[$loose,$b,$a],'modules'=>[$advanced,$intro]])->assertSessionHasNoErrors();

        $this->assertSame([$loose,$b,$a],LearningAccess::lessons($course,'en')->pluck('id')->all());
        $this->assertSame($intro,(int)DB::table('lessons')->where('id',$a)->value('module_id'));
    }

    public function test_an_outdated_or_tampered_list_is_rejected_without_changes(): void
    {
        $course=$this->course();
        $first=$this->lesson($course,'Housing',1);
        $second=$this->lesson($course,'Feeding',2);
        $other=$this->lesson($this->course(),'Elsewhere',1);
        $this->actingAs($this->user('admin'));

        foreach([[$second],[$second,$first,$other],[$second,$first,$first]] as $lessons){
            $this->post('/admin/lessons/order',['course_id'=>$course,'language'=>'en','lessons'=>$lessons])->assertSessionHasErrors();
        }
        $this->assertSame(1,(int)DB::table('lessons')->where('id',$first)->value('position'));
        $this->assertSame(1,(int)DB::table('lessons')->where('id',$other)->value('position'));
    }

    public function test_instructors_only_reorder_their_own_courses_and_learners_cannot_reorder(): void
    {
        $instructor=$this->user('instructor');
        $own=$this->course($instructor);
        $foreign=$this->course();
        $lesson=$this->lesson($own,'Housing',1);
        $foreignLesson=$this->lesson($foreign,'Feeding',1);

        $this->actingAs($instructor)->get('/admin/lessons/order?course='.$own)->assertOk();
        $this->get('/admin/lessons/order?course='.$foreign)->assertNotFound();
        $this->post('/admin/lessons/order',['course_id'=>$foreign,'language'=>'en','lessons'=>[$foreignLesson]])->assertNotFound();

        $this->actingAs($this->user('participant'))->get('/admin/lessons/order?course='.$own)->assertForbidden();
        $this->post('/admin/lessons/order',['course_id'=>$own,'language'=>'en','lessons'=>[$lesson]])->assertForbidden();
    }
}
