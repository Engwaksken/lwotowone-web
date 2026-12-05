<?php
namespace App\Http\Controllers;
use App\Services\Catalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Carbon\CarbonImmutable;
class CmsController extends Controller {
  public function siteSettings(Request $r){abort_unless($r->user()->manager(),403);$settings=DB::table('settings')->pluck('value','key')->all();$gateways=DB::table('payment_gateways')->orderBy('name')->paginate(15,['*'],'gateways_page')->withQueryString()->fragment('settings-panel-payments');$aiConfigured=app(\App\Services\AiAssistant::class)->configured();$localBackups=$r->user()->role==='admin'?collect(\Illuminate\Support\Facades\Storage::disk('local')->files('backups'))->map(fn($path)=>['path'=>$path,'name'=>basename($path),'size'=>\Illuminate\Support\Facades\Storage::disk('local')->size($path),'modified'=>\Illuminate\Support\Facades\Storage::disk('local')->lastModified($path)])->sortByDesc('modified')->values():collect();$backupPage=\Illuminate\Pagination\Paginator::resolveCurrentPage('backups_page');$localBackups=(new \Illuminate\Pagination\LengthAwarePaginator($localBackups->forPage($backupPage,10)->values(),$localBackups->count(),10,$backupPage,['path'=>$r->url(),'pageName'=>'backups_page']))->withQueryString()->fragment('backup-panel-local');return view('admin.site-settings',compact('settings','gateways','aiConfigured','localBackups'));}
 public function saveSiteSettings(Request $r){
  abort_unless($r->user()->role==='admin',403);
  $data=$r->validate([
   'primary_color'=>['required','regex:/^#[0-9A-Fa-f]{6}$/'],'accent_color'=>['required','regex:/^#[0-9A-Fa-f]{6}$/'],
   'font_family'=>['required','string','max:120','regex:/^[\pL\pN _-]+$/u'],'font_url'=>['nullable','url:https','max:1000'],'font_size'=>['required','integer','min:14','max:20'],
    'logo'=>['nullable','file','mimetypes:image/png,image/jpeg,image/webp','extensions:png,jpg,jpeg,webp','max:4096'],'favicon'=>['nullable','file','mimetypes:image/png,image/x-icon,image/vnd.microsoft.icon','extensions:png,ico','max:1024'],
  ]);
  foreach(['logo'=>'site_logo','favicon'=>'site_favicon'] as $field=>$key){
   if($r->hasFile($field)){$directory=public_path('site-branding');if(!is_dir($directory)&&!mkdir($directory,0755,true)&&!is_dir($directory))throw new \RuntimeException('The site branding upload directory could not be created.');$file=$r->file($field);$extension=strtolower($file->getClientOriginalExtension());$name=$key.'-'.bin2hex(random_bytes(8)).'.'.$extension;if(!$file->move($directory,$name))throw new \RuntimeException('The uploaded branding file could not be saved.');$data[$key]='/site-branding/'.$name;}
   unset($data[$field]);
  }
  foreach($data as $key=>$value){$exists=DB::table('settings')->where('key',$key)->exists();if($exists)DB::table('settings')->where('key',$key)->update(['value'=>(string)$value,'updated_at'=>now()]);else DB::table('settings')->insert(['key'=>$key,'value'=>(string)$value,'created_at'=>now(),'updated_at'=>now()]);}
  DB::table('audit_logs')->insert(['user_id'=>$r->user()->id,'module'=>'settings','action'=>'update','record_id'=>0,'created_at'=>now(),'updated_at'=>now()]);
  return back()->with('success','Website appearance updated.');
 }
 public static function introVideoMaxKilobytes(): int {
  return \App\Services\UploadLimit::fileKilobytes(200);
 }
 /** Contact details shown beside the enquiry form on the public Contact us page. */
 public function saveContactDetails(Request $r){
  abort_unless($r->user()->role==='admin',403);
  \App\Services\SitePages::saveContact($r->validate(\App\Services\SitePages::CONTACT_RULES));
  DB::table('audit_logs')->insert(['user_id'=>$r->user()->id,'module'=>'settings','action'=>'update-contact','record_id'=>0,'created_at'=>now(),'updated_at'=>now()]);
  return redirect('/admin/site-settings#settings-panel-contact')->with('success','Contact details updated.');
 }
 public function saveIntroVideo(Request $r){
  abort_unless($r->user()->role==='admin',403);
  $data=$r->validate([
   'intro_video_title'=>['nullable','string','max:150'],'intro_video_summary'=>['nullable','string','max:500'],'intro_video_enabled'=>['nullable','boolean'],
    'intro_video'=>['nullable','file','mimetypes:video/mp4,application/mp4,video/webm,video/ogg,application/ogg,video/quicktime,video/x-m4v','extensions:mp4,webm,ogg,ogv,mov,m4v','max:'.self::introVideoMaxKilobytes()],
   'intro_video_poster'=>['nullable','file','mimetypes:image/png,image/jpeg,image/webp','extensions:png,jpg,jpeg,webp','max:'.\App\Services\ImageShrink::MAX_UPLOAD_KB],
   'intro_video_captions'=>['nullable','file','mimetypes:text/vtt,text/plain','extensions:vtt','max:512'],
   'remove_intro_video'=>['nullable','boolean'],
  ]);
  $saved=DB::table('settings')->pluck('value','key');
  $deleteMedia=function(?string $path){if($path&&str_starts_with($path,'/site-media/')&&is_file($file=public_path(ltrim($path,'/'))))@unlink($file);};
  $values=['intro_video_title'=>trim((string)($data['intro_video_title']??'')),'intro_video_summary'=>trim((string)($data['intro_video_summary']??'')),'intro_video_enabled'=>$r->boolean('intro_video_enabled')?'1':'0'];
  if($r->boolean('remove_intro_video')){
   foreach(['intro_video','intro_video_poster','intro_video_captions'] as $key){$deleteMedia($saved->get($key));$values[$key]='';}
  }else{
   foreach(['intro_video','intro_video_poster','intro_video_captions'] as $key){
    if(!$r->hasFile($key))continue;
    $directory=public_path('site-media');if(!is_dir($directory)&&!mkdir($directory,0755,true)&&!is_dir($directory))throw new \RuntimeException('The site media upload directory could not be created.');
     // The cover picture is made web-sized (at most 1600 px) first, so large phone photos are accepted.
     $original=$r->file($key);$file=$key==='intro_video_poster'?\App\Services\ImageShrink::apply($original):$original;
     $compressed=$key==='intro_video'?\App\Services\VideoUpload::compressedTemporaryPath($file):null;$extension=$compressed?'mp4':strtolower($file->getClientOriginalExtension());$name=$key.'-'.bin2hex(random_bytes(8)).'.'.$extension;
     $source=$compressed??$file->getRealPath();if(!@rename($source,$directory.DIRECTORY_SEPARATOR.$name)){if($compressed)@unlink($compressed);\App\Services\ImageShrink::discard($file,$original);throw new \RuntimeException('The uploaded media file could not be saved.');}
    $deleteMedia($saved->get($key));$values[$key]='/site-media/'.$name;
   }
  }
  if($values['intro_video_enabled']==='1'&&empty($values['intro_video']??$saved->get('intro_video')))$values['intro_video_enabled']='0';
  foreach($values as $key=>$value){$exists=DB::table('settings')->where('key',$key)->exists();if($exists)DB::table('settings')->where('key',$key)->update(['value'=>$value,'updated_at'=>now()]);else DB::table('settings')->insert(['key'=>$key,'value'=>$value,'created_at'=>now(),'updated_at'=>now()]);}
  DB::table('audit_logs')->insert(['user_id'=>$r->user()->id,'module'=>'settings','action'=>'update','record_id'=>0,'created_at'=>now(),'updated_at'=>now()]);
  session()->flash('success',$r->boolean('remove_intro_video')?'Introduction video removed.':'Introduction video updated.');
  return $r->expectsJson()?['ok'=>true,'redirect'=>'/admin/site-settings#settings-panel-video']:redirect('/admin/site-settings#settings-panel-video');
 }
 public function saveAiSettings(Request $r){
  abort_unless($r->user()->role==='admin',403);
   $data=$this->aiSettingsData($r);
   $saved=DB::table('settings')->pluck('value','key');
   if(empty($data['ai_api_key'])&&!$r->boolean('clear_api_key')&&$saved->get('ai_api_key')&&($saved->get('ai_provider','openai-compatible')!==$data['ai_provider']||rtrim($saved->get('ai_api_base_url',''),'/')!==rtrim($data['ai_api_base_url'],'/')))
    throw \Illuminate\Validation\ValidationException::withMessages(['ai_api_key'=>'Enter a new API key when changing the provider or API URL, or remove the saved key.']);
  foreach(['ai_provider','ai_api_base_url','ai_api_model'] as $key){$exists=DB::table('settings')->where('key',$key)->exists();if($exists)DB::table('settings')->where('key',$key)->update(['value'=>$data[$key],'updated_at'=>now()]);else DB::table('settings')->insert(['key'=>$key,'value'=>$data[$key],'created_at'=>now(),'updated_at'=>now()]);}
  if($r->boolean('clear_api_key'))DB::table('settings')->where('key','ai_api_key')->delete();
  elseif(!empty($data['ai_api_key'])){$encrypted='enc:'.\Illuminate\Support\Facades\Crypt::encryptString($data['ai_api_key']);$exists=DB::table('settings')->where('key','ai_api_key')->exists();if($exists)DB::table('settings')->where('key','ai_api_key')->update(['value'=>$encrypted,'updated_at'=>now()]);else DB::table('settings')->insert(['key'=>'ai_api_key','value'=>$encrypted,'created_at'=>now(),'updated_at'=>now()]);}
  DB::table('audit_logs')->insert(['user_id'=>$r->user()->id,'module'=>'settings','action'=>'update-ai','record_id'=>0,'created_at'=>now(),'updated_at'=>now()]);
  return redirect('/admin/site-settings#settings-panel-ai')->with('success','AI assistant and mentor matching settings saved.');
 }
  public function testAiConnection(Request $r){
  abort_unless($r->user()->role==='admin',403);
  $data=$this->aiSettingsData($r);
  return response()->json(app(\App\Services\AiAssistant::class)->testConnection($data));
 }
 private function aiSettingsData(Request $r): array {
  return $r->validate(['ai_provider'=>['required',\Illuminate\Validation\Rule::in(array_keys(config('ai.providers')))],'ai_api_base_url'=>'required|url:https|max:500','ai_api_model'=>'required|string|max:120','ai_api_key'=>'nullable|string|max:4096','clear_api_key'=>'nullable|boolean']);
 }
  private function access(Request $r,$module){abort_unless(config("modules.$module"),404);abort_unless(Catalog::allowed($r->user(),$module),403);}
  /** Staff walk through a course exactly as a learner in the chosen language would, with every lesson open. */
  public function learnerView(Request $r,string $id){
   $this->access($r,'courses');
   $course=Catalog::scope(Catalog::query('courses'),$r->user(),'courses')->findOrFail($id);
   $language=$r->validate(['language'=>'nullable|in:en,lg'])['language']??'en';
   $published=fn($table)=>DB::table($table)->where('course_id',$course->id)->where('content_language',$language);
   return view('admin.learner-view',[
     'course'=>$course,'language'=>$language,
     'lessons'=>\App\Services\LearningAccess::lessons((int)$course->id,$language),
     'resources'=>$published('resources')->where('status','published')->orderBy('id')->get(),
     'assignments'=>$published('assignments')->where('status','published')->orderBy('id')->get(),
     'attachments'=>DB::table('learning_attachments')->where('entity_type','assignment')->whereIn('entity_id',$published('assignments')->select('id'))->get()->groupBy('entity_id'),
     'drafts'=>['lessons'=>$published('lessons')->where('status','!=','published')->count(),'resources'=>$published('resources')->where('status','!=','published')->count(),'assignments'=>$published('assignments')->where('status','!=','published')->count()],
     'otherLanguage'=>['lessons'=>DB::table('lessons')->where('course_id',$course->id)->where('status','published')->where('content_language','!=',$language)->count()],
   ]);
  }
  public function batchLessons(Request $r){
   $this->access($r,'lessons');
   if($r->isMethod('get'))return view('admin.lessons-batch',['courses'=>Catalog::options('lessons',$r->user())['course_id']??[]]);
   $input=$r->input('lessons',[]);$uploads=$r->file('lessons',[]);$kept=[];foreach($input as $key=>$lesson){if(trim((string)($lesson['title']??''))!==''||trim((string)($lesson['body']??''))!==''){$lesson['file']=$uploads[$key]['file']??null;$kept[]=$lesson;}}$r->merge(['lessons'=>$kept]);
    $data=$r->validate(['course_id'=>'required|integer|exists:courses,id','status'=>'required|in:draft,published','lessons'=>'required|array|min:1|max:30','lessons.*.title'=>'required|string|max:255','lessons.*.body'=>'required|string|max:50000','lessons.*.file'=>'nullable|file|mimes:pdf,txt,jpg,jpeg,png,webp,mp4,webm,ogg,ogv,mov,m4v,mp3,wav,m4a,aac,flac|max:'.\App\Services\UploadLimit::fileKilobytes()]);
   abort_unless(Catalog::scope(Catalog::query('courses'),$r->user(),'courses')->whereKey($data['course_id'])->exists(),403);
   $position=(int)DB::table('lessons')->where('course_id',$data['course_id'])->max('position');
    DB::transaction(function()use($data,$r,&$position){foreach($data['lessons'] as $lesson){$file=$lesson['file']??null;$path=$file?\App\Services\VideoUpload::store($file,'lessons','local'):null;$id=DB::table('lessons')->insertGetId(['course_id'=>$data['course_id'],'title'=>$lesson['title'],'body'=>$lesson['body'],'position'=>++$position,'status'=>$data['status'],'content_format'=>'text','content_source'=>'write','content_body'=>$lesson['body'],'file_path'=>null,'created_at'=>now(),'updated_at'=>now()]);if($file)DB::table('learning_attachments')->insert(['entity_type'=>'lesson','entity_id'=>$id,'file_path'=>$path,'original_name'=>mb_substr($file->getClientOriginalName(),0,255),'created_at'=>now(),'updated_at'=>now()]);DB::table('audit_logs')->insert(['user_id'=>$r->user()->id,'module'=>'lessons','action'=>'create','record_id'=>$id,'created_at'=>now(),'updated_at'=>now()]);}});
   session()->flash('success',count($data['lessons']).' lessons added.');
   return $r->expectsJson()?['ok'=>true,'redirect'=>'/admin/lessons']:redirect('/admin/lessons');
  }
 public function index(Request $r,string $module){
   $this->access($r,$module);
   $statusOptions=config("modules.$module.fields.status",[]);if(!is_array($statusOptions))$statusOptions=[];
   $filters=$r->validate([
    'status'=>['nullable',\Illuminate\Validation\Rule::in(array_merge(['all'],$statusOptions))],
   'q'=>'nullable|string|max:255','period'=>'sometimes|required|in:all,week,month,year,custom',
   'start_date'=>'exclude_unless:period,custom|required|date_format:Y-m-d',
   'end_date'=>'exclude_unless:period,custom|required|date_format:Y-m-d|after_or_equal:start_date',
  ]);
   $filters+=['q'=>'','status'=>'all','period'=>'all','start_date'=>null,'end_date'=>null];$filters['q']=$filters['q']??'';$filters['status']=$filters['status']??'all';
    $q=Catalog::scope(Catalog::query($module),$r->user(),$module);
    $participantsOnly=$module==='users'&&$r->query('role')==='participant';
    if($participantsOnly)$q->where('role','participant');
   if(in_array($module,['courses','programs']))$q->with('instructors');
   if($filters['status']!=='all')$q->where('status',$filters['status']);
  $field=$module==='users'?'name':($module==='settings'?'key':'title');
  if($filters['q']!==''){$search=str_replace(['!','%','_'],['!!','!%','!_'],$filters['q']);$q->whereRaw("{$field} LIKE ? ESCAPE '!'",['%'.$search.'%']);}
  if($filters['period']!=='all'){
   $today=CarbonImmutable::today(config('app.timezone'));
   [$start,$end]=match($filters['period']){
    'week'=>[$today->startOfWeek(CarbonImmutable::MONDAY),$today->endOfWeek(CarbonImmutable::SUNDAY)],
    'month'=>[$today->startOfMonth(),$today->endOfMonth()],
    'year'=>[$today->startOfYear(),$today->endOfYear()],
    'custom'=>[CarbonImmutable::parse($filters['start_date']),CarbonImmutable::parse($filters['end_date'])],
   };
   $q->whereBetween('created_at',[$start->startOfDay()->toDateTimeString(),$end->endOfDay()->toDateTimeString()]);
  }
     $rows=$q->latest()->paginate(20)->withQueryString();
     $courseLearnerCounts=[];
     if($module==='courses')$courseLearnerCounts=DB::table('enrolments')->whereIn('course_id',$rows->getCollection()->pluck('id'))->select('course_id')->selectRaw('COUNT(DISTINCT user_id) as learner_count')->groupBy('course_id')->pluck('learner_count','course_id')->all();
     $meta=config("modules.$module");
    if($participantsOnly)$meta['title']='Participants';
     return view('admin.index',['module'=>$module,'meta'=>$meta,'participantsOnly'=>$participantsOnly,'rows'=>$rows,'courseLearnerCounts'=>$courseLearnerCounts,'options'=>Catalog::options($module,$r->user()),'filters'=>$filters,'statusOptions'=>$statusOptions]);
 }
 public function form(Request $r,string $module,?string $id=null){$this->access($r,$module);if($module==='courses'&&!$id)abort_unless($r->user()->manager(),403);$record=$id?Catalog::scope(Catalog::query($module),$r->user(),$module)->findOrFail($id):null;return view('admin.form',['module'=>$module,'meta'=>config("modules.$module"),'record'=>$record,'options'=>Catalog::options($module,$r->user())]);}
  public function save(Request $r,string $module,?string $id=null){
    $this->access($r,$module);$record=$id?Catalog::scope(Catalog::query($module),$r->user(),$module)->findOrFail($id):Catalog::model($module);
    if($module==='users'&&!$id&&(!\Illuminate\Support\Facades\Schema::hasColumn('users','requires_email_verification')||!\Illuminate\Support\Facades\Schema::hasColumn('users','must_change_password')))return back()->withErrors(['email'=>'Run the pending database migrations on the live server before adding users.']);
   $assignable=in_array($module,['courses','programs'],true);
   $assignmentChange=$assignable&&($r->exists('instructor_ids')||$r->exists('assignments_present')||$r->exists('lead_instructor_id')||$r->exists('instructor_id'));
   if($assignmentChange)abort_unless($r->user()->role==='admin',403);
   if($module==='courses'&&!$id)abort_unless($r->user()->manager(),403);
     $rules=Catalog::rules($module,$id);if($module==='courses')unset($rules['instructor_id']);
    $lessonLanguage='en';
    // Lessons, assignments and resources are each written in one language; the other language has its own records.
    $languageFields=['lessons'=>['title'=>'string|max:255'],'assignments'=>['title'=>'string|max:255','instructions'=>'string|max:20000'],'resources'=>['title'=>'string|max:255','description'=>'string|max:20000']][$module]??null;
    if($languageFields){$lessonLanguage=$r->validate(['lesson_language'=>'sometimes|in:en,lg'])['lesson_language']??$record->content_language??'en';foreach($languageFields as $field=>$rule){$rules[$field.'_lg']=($lessonLanguage==='lg'?'required|':'nullable|').$rule;if($lessonLanguage==='lg')$rules[$field]='nullable|'.$rule;}}
    if($module==='resources'&&$r->filled('lesson_id')&&!\Illuminate\Support\Facades\DB::table('lessons')->where('id',$r->input('lesson_id'))->where('content_language',$lessonLanguage)->exists())throw \Illuminate\Validation\ValidationException::withMessages(['lesson_id'=>'Choose a lesson in the same language as this resource.']);
    $formattedContent=in_array($module,['lessons','resources'],true)&&$r->exists('content_format');
    if($formattedContent){unset($rules['body'],$rules['video_url'],$rules['file']);}
     $d=$r->validate($rules);
     // The Contact page form also carries the contact details and map location (admins only, as in Site settings).
     $contactDetails=$module==='pages'&&$r->has('contact_details_present')&&$r->user()->role==='admin'&&($d['slug']??$record->slug)==='contact'?$r->validate(\App\Services\SitePages::CONTACT_RULES):null;
     $courseImage=$module==='courses'?$r->validate(['image'=>\App\Services\CourseImage::RULES,'remove_image'=>'nullable|boolean'],['image.max'=>'The course image must be 20 MB or smaller.','image.uploaded'=>'The course image could not be uploaded. It may be larger than the server accepts; try a smaller picture.','image.extensions'=>'Upload the course image as a JPG, PNG or WebP file.','image.mimetypes'=>'Upload the course image as a JPG, PNG or WebP file.']):[];
     if($module==='users'&&!$id&&$r->query('role')==='participant')$d['role']='participant';
     $attachmentFiles=$r->validate(['attachments'=>'nullable|array|max:10','attachments.*'=>'file|mimes:pdf,txt,jpg,jpeg,png,webp,mp4,webm,ogg,ogv,mov,m4v,mp3,wav,m4a,aac,flac|max:'.\App\Services\UploadLimit::fileKilobytes()])['attachments']??[];
    if($languageFields)$d['content_language']=$lessonLanguage;
    $temporaryPassword=null;
    if($module==='users'&&!$id){$temporaryPassword=\Illuminate\Support\Str::random(8);$d['password']=$temporaryPassword;$d['requires_email_verification']=true;$d['must_change_password']=true;}
   if($module==='events'&&!$id)$d['registration_token']=(string)\Illuminate\Support\Str::uuid();
    if($formattedContent)$d=array_merge($d,\App\Services\LearningContent::validate($r,$module,$id?$record:null,$lessonLanguage));
   $assignmentIds=[];$leadId=null;
   if($assignmentChange){
    $assignment=$r->validate(['instructor_ids'=>'sometimes|array','instructor_ids.*'=>'required|integer|min:1|distinct','lead_instructor_id'=>'nullable|integer|min:1','instructor_id'=>'nullable|integer|min:1']);
    $assignmentIds=array_map('intval',$assignment['instructor_ids']??($r->exists('assignments_present')?[]:(!empty($assignment['instructor_id'])?[$assignment['instructor_id']]:$record->assignedInstructorIds())));
    $leadId=isset($assignment['lead_instructor_id'])?(int)$assignment['lead_instructor_id']:null;
   }
   if($module==='courses'&&!empty($d['prerequisite_course_id'])){$previous=(int)$d['prerequisite_course_id'];$seen=[];while($previous){abort_if(isset($seen[$previous])||($id&&(int)$id===$previous),422,'Course prerequisites cannot form a cycle.');$seen[$previous]=true;$previous=(int)DB::table('courses')->where('id',$previous)->value('prerequisite_course_id');}}
   if($module==='lessons'&&!empty($d['module_id'])&&!DB::table('course_modules')->where('id',$d['module_id'])->where('course_id',$d['course_id'])->exists())throw \Illuminate\Validation\ValidationException::withMessages(['module_id'=>'This module belongs to a different course. Choose a module from the selected course, or leave it empty.']);
   if($module==='resources'&&!empty($d['lesson_id'])&&!DB::table('lessons')->where('id',$d['lesson_id'])->where('course_id',$d['course_id'])->exists())throw \Illuminate\Validation\ValidationException::withMessages(['lesson_id'=>'This lesson belongs to a different course. Choose a lesson from the selected course, or leave it empty.']);
  if(!$r->user()->manager()){
   if($module==='slots')$d['mentor_id']=$r->user()->id;
   elseif($module!=='courses')abort_unless(Catalog::query('courses')->assignedToInstructor((int)$r->user()->id)->whereKey($d['course_id'])->exists(),403);
  }
  if($module==='users'){
   if(empty($d['password']))unset($d['password']);else if($id)$record->tokens()->delete();
   if($id && $record->role==='admin' && ($d['role']!=='admin'||$d['status']!=='active') && Catalog::query('users')->where('role','admin')->where('status','active')->count()<=1)return back()->withErrors(['role'=>'Keep at least one active administrator.']);
  }
  if($module==='slots'){
   $overlap=DB::table('slots')->where('mentor_id',$d['mentor_id'])->where('starts_at','<',$d['ends_at'])->where('ends_at','>',$d['starts_at'])->when($id,fn($q)=>$q->where('id','!=',$id))->exists();
   if($overlap)return back()->withInput()->withErrors(['starts_at'=>'This overlaps another mentorship slot.']);
   if($id&&DB::table('bookings')->where('slot_id',$id)->exists())return back()->withErrors(['starts_at'=>'A booked session cannot be edited. Review the booking instead.']);
  }
  $featuredPlan=\App\Services\FeaturedMedia::supports($module)?$this->featuredMediaPlan($r,$module,$record):null;$oldFile=$record->file_path;$newFile=null;
  // Course cover image: a new upload replaces the old one; "remove" clears it.
  $oldImage=$module==='courses'?$record->image_path:null;$newImage=null;
  if(!empty($courseImage['image']))$record->image_path=$newImage=\App\Services\CourseImage::store($courseImage['image']);
  elseif(!empty($courseImage['remove_image']))$record->image_path=null;
   if(isset($d['file'])){$d['file_path']=$newFile=\App\Services\VideoUpload::store($d['file'],$module==='lessons'?'lessons':'resources','local');unset($d['file']);}
  $featured=$featuredPlan?$this->applyFeaturedMedia($featuredPlan,$record,$module):null;try{DB::transaction(function()use($record,$d,$assignmentChange,$assignmentIds,$leadId,$r,$module,$id){
   $record->fill($d)->save();
   if($assignmentChange)\App\Models\InstructorAssignments::sync($record,$assignmentIds,$leadId);
   DB::table('audit_logs')->insert(['user_id'=>$r->user()->id,'module'=>$module,'action'=>$id?'update':'create','record_id'=>$record->id,'created_at'=>now(),'updated_at'=>now()]);
  });}catch(\Throwable $e){if($newFile)\Illuminate\Support\Facades\Storage::disk('local')->delete($newFile);\App\Services\CourseImage::delete($newImage);\App\Services\FeaturedMedia::deleteFiles($featured['new']??[]);throw $e;}
   if($oldImage&&$oldImage!==$record->image_path)\App\Services\CourseImage::delete($oldImage);if($featured)\App\Services\FeaturedMedia::deleteFiles($featured['old']);
   if($contactDetails!==null)\App\Services\SitePages::saveContact($contactDetails);
   if($oldFile&&array_key_exists('file_path',$d)&&$oldFile!==$d['file_path'])\Illuminate\Support\Facades\Storage::disk('local')->delete($oldFile);
    if(in_array($module,['lessons','assignments'],true))foreach($attachmentFiles as $attachment)DB::table('learning_attachments')->insert(['entity_type'=>$module==='lessons'?'lesson':'assignment','entity_id'=>$record->id,'file_path'=>\App\Services\VideoUpload::store($attachment,$module,'local'),'original_name'=>mb_substr($attachment->getClientOriginalName(),0,255),'created_at'=>now(),'updated_at'=>now()]);
    if($module==='users'&&$temporaryPassword!==null){
     try{$record->notify(new \App\Notifications\AccountSetup($temporaryPassword));}
     catch(\Throwable $e){\Illuminate\Support\Facades\Log::error('New user setup email failed.', ['user_id'=>$record->id,'exception'=>$e]);$detail=\Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', $e->getMessage())),220);return redirect('/admin/users')->withErrors(['email'=>'The user was added, but the setup email failed: '.$detail.' Check Email settings, then use “Resend setup email”.']);}
    }
   if($module==='announcements'&&$record->status==='published')\App\Models\User::where('status','active')->chunkById(100,function($users)use($record){foreach($users as $u)$u->notify(new \App\Notifications\PlatformNotice($record->title,$record->body));});
  session()->flash('success','Saved successfully.');
  return $r->expectsJson()?['ok'=>true,'redirect'=>'/admin/'.$module]:redirect('/admin/'.$module);
 }
  public function resendUserSetup(Request $r,string $id){
   abort_unless($r->user()->role==='admin',403);
   $user=\App\Models\User::findOrFail($id);
   abort_unless($user->requires_email_verification||$user->must_change_password,422,'This account does not need setup email.');
   $temporaryPassword=\Illuminate\Support\Str::random(8);
   $user->forceFill(['password'=>$temporaryPassword,'must_change_password'=>true])->save();
   try{$user->notify(new \App\Notifications\AccountSetup($temporaryPassword));}
   catch(\Throwable $e){\Illuminate\Support\Facades\Log::error('User setup email resend failed.', ['user_id'=>$user->id,'exception'=>$e]);$detail=\Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', $e->getMessage())),220);return redirect('/admin/users')->withErrors(['email'=>'The temporary password was reset, but email delivery failed: '.$detail.' Check Email settings and try again.']);}
   return redirect('/admin/users')->with('success','Setup email sent again to '.$user->email.'.');
  }
  public function delete(Request $r,string $module,string $id){$this->access($r,$module);$record=Catalog::scope(Catalog::query($module),$r->user(),$module)->findOrFail($id);if($module==='users'&&($record->id===$r->user()->id||$record->role==='admin'))return back()->withErrors(['delete'=>'Administrators cannot be deleted here.']);try{$record->delete();}catch(QueryException $e){if(in_array((string)$e->getCode(),['23000','23503']))return back()->withErrors(['delete'=>'This record is in use. Archive it using its status instead.']);throw $e;}if($module==='courses')\App\Services\CourseImage::delete($record->image_path);if(\App\Services\FeaturedMedia::supports($module))\App\Services\FeaturedMedia::purge($module,$record);DB::table('audit_logs')->insert(['user_id'=>$r->user()->id,'action'=>'delete','module'=>$module,'record_id'=>$id,'created_at'=>now(),'updated_at'=>now()]);return back()->with('success','Deleted successfully.');}
  public function bulkDelete(Request $r,string $module){
   abort_unless(isset(config('modules')[$module]),404);
   $this->access($r,$module);
   $data=$r->validate(['record_ids'=>'required|array|min:1|max:100','record_ids.*'=>'required|integer|distinct']);
   $ids=array_map('intval',$data['record_ids']);
   $records=Catalog::scope(Catalog::query($module),$r->user(),$module)->whereKey($ids)->get();
   if($records->count()!==count($ids))return back()->withErrors(['record_ids'=>'Some selected records are unavailable. Refresh the table and try again.']);
   if($module==='users'&&$records->contains(fn($record)=>$record->id===$r->user()->id||$record->role==='admin'))return back()->withErrors(['record_ids'=>'Your account and administrator accounts cannot be deleted here.']);
   try{
    DB::transaction(function()use($records,$r,$module){
     foreach($records as $record){
      $id=$record->id;$record->delete();
      DB::table('audit_logs')->insert(['user_id'=>$r->user()->id,'action'=>'delete','module'=>$module,'record_id'=>$id,'created_at'=>now(),'updated_at'=>now()]);
     }
    });
   }catch(QueryException $e){
    if(in_array((string)$e->getCode(),['23000','23503']))return back()->withErrors(['record_ids'=>'One or more selected records are in use and cannot be deleted.']);
    throw $e;
   }
   if($module==='courses')$records->each(fn($record)=>\App\Services\CourseImage::delete($record->image_path));if(\App\Services\FeaturedMedia::supports($module))$records->each(fn($record)=>\App\Services\FeaturedMedia::purge($module,$record));
   return redirect('/admin/'.$module)->with('success',count($ids).' record(s) deleted.');
  }
  public function saveEmailSettings(Request $r){
   abort_unless($r->user()->role==='admin',403);
   $data=$r->validate(['mail_driver'=>'required|in:log,smtp','mail_host'=>'required_if:mail_driver,smtp|nullable|string|max:255','mail_port'=>'required_if:mail_driver,smtp|nullable|integer|min:1|max:65535','mail_scheme'=>'nullable|in:smtp,smtps','mail_username'=>'nullable|string|max:255','mail_password'=>'nullable|string|max:4096','clear_mail_password'=>'nullable|boolean','mail_from_address'=>'required|email|max:190','mail_from_name'=>'required|string|max:190']);
   $clear=$r->boolean('clear_mail_password');unset($data['clear_mail_password']);
   foreach($data as $key=>$value){if($key==='mail_password'){if($clear){$this->saveSetting('mail_password','');}elseif(is_string($value)&&$value!==''){$this->saveSetting('mail_password','enc:'.\Illuminate\Support\Facades\Crypt::encryptString($value));}continue;}$this->saveSetting($key,(string)($value??''));}
   if($clear)$this->saveSetting('mail_password','');
   DB::table('audit_logs')->insert(['user_id'=>$r->user()->id,'module'=>'settings','action'=>'update-email','record_id'=>0,'created_at'=>now(),'updated_at'=>now()]);
   return redirect('/admin/site-settings#email-settings')->with('success','Email settings saved.');
  }
  public function sendTestEmail(Request $r){
   abort_unless($r->user()->role==='admin',403);
   try{\Illuminate\Support\Facades\Mail::raw('This is a test email from '.config('app.name').'. Your email settings are working.',fn($message)=>$message->to($r->user()->email)->subject(config('app.name').' email test'));}
   catch(\Throwable $e){\Illuminate\Support\Facades\Log::error('SMTP test email failed.', ['user_id'=>$r->user()->id,'exception'=>$e]);$detail=\Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', $e->getMessage())),220);return back()->withErrors(['mail_test'=>'Test email failed: '.$detail])->with('open_settings_tab','email');}
   return redirect('/admin/site-settings#email-settings')->with('success','Test email sent to '.$r->user()->email.'.');
  }
  public function saveBackupSettings(Request $r){
   abort_unless($r->user()->role==='admin',403);
   $data=$r->validate(['backup_s3_endpoint'=>'required|url:https|max:500','backup_s3_bucket'=>'required|string|max:255|regex:/^[a-zA-Z0-9._-]+$/','backup_s3_region'=>'required|string|max:100','backup_s3_access_key'=>'required|string|max:255','backup_s3_secret'=>'nullable|string|max:4096','clear_backup_s3_secret'=>'nullable|boolean','backup_s3_prefix'=>'nullable|string|max:255|regex:/^[A-Za-z0-9/_-]*$/']);
   $secret=$data['backup_s3_secret']??'';$clear=$r->boolean('clear_backup_s3_secret');unset($data['backup_s3_secret'],$data['clear_backup_s3_secret']);
   foreach($data as $key=>$value)$this->saveSetting($key,(string)($value??''));
   if($secret!=='')$this->saveSetting('backup_s3_secret','enc:'.\Illuminate\Support\Facades\Crypt::encryptString($secret));elseif($clear)$this->saveSetting('backup_s3_secret','');
   DB::table('audit_logs')->insert(['user_id'=>$r->user()->id,'module'=>'settings','action'=>'update-backup','record_id'=>0,'created_at'=>now(),'updated_at'=>now()]);
   return redirect('/admin/site-settings#backup-settings')->with('success','Remote backup settings saved.');
  }
  public function createBackup(Request $r){
   abort_unless($r->user()->role==='admin',403);
   $data=$r->validate(['destination'=>'required|in:local,remote,both']);
   try{$result=app(\App\Services\BackupManager::class)->create($data['destination']);}
   catch(\Throwable $e){return back()->withErrors(['backup'=>$e->getMessage()])->with('open_settings_tab','backups')->with('open_backup_tab',$data['destination']==='local'?'backup-tab-local':'backup-tab-remote');}
   DB::table('audit_logs')->insert(['user_id'=>$r->user()->id,'module'=>'settings','action'=>'create-backup','record_id'=>0,'created_at'=>now(),'updated_at'=>now()]);
   $target=match($data['destination']){'local'=>'locally','remote'=>'remotely','both'=>'locally and remotely'};
   return redirect('/admin/site-settings#backup-panel-local')->with('success','Backup created '.$target.': '.$result['name']);
  }
  public function downloadBackup(Request $r,string $filename){
   abort_unless($r->user()->role==='admin'&&preg_match('/^backup-[A-Za-z0-9-]+\.zip$/',$filename),404);
   $path='backups/'.$filename;abort_unless(\Illuminate\Support\Facades\Storage::disk('local')->exists($path),404);
   return \Illuminate\Support\Facades\Storage::disk('local')->download($path);
  }
 public function saveFreeAccess(Request $r){
  abort_unless($r->user()->manager(),403);
  $data=$r->validate(['free_access_ends_at'=>['nullable','date'],'end_now'=>['nullable','boolean']]);
  $ends=$r->boolean('end_now')?now():(!empty($data['free_access_ends_at'])?\Carbon\Carbon::parse($data['free_access_ends_at']):null);
  $this->saveSetting(\App\Services\FreeAccess::SETTING,$ends?$ends->toDateTimeString():'');
  DB::table('audit_logs')->insert(['user_id'=>$r->user()->id,'module'=>'settings','action'=>'update-free-access','record_id'=>0,'created_at'=>now(),'updated_at'=>now()]);
  return redirect('/admin/site-settings#free-access')->with('success',$ends?($ends->isFuture()?'Free access will end on '.$ends->format('d M Y, H:i').'.':'Free access has ended. Learners now need to pay to continue.'):'Free access is on with no end date.');
 }
  /**
   * Validates the hero/featured media request for pages (hero_*) and courses (featured_*). Writes nothing.
   * media_source picks one of: none, image, video (uploads) or link (YouTube/Vimeo). Without it, the upload
   * decides the type and remove_media clears it, as older forms do.
   */
  private function featuredMediaPlan(Request $r,string $module,$record): array {
   $columns=\App\Services\FeaturedMedia::columns($module);
   $current=['path'=>$record->{$columns['path']},'type'=>$record->{$columns['type']},'poster'=>$record->{$columns['poster']}];
   $base=$r->validate(['media_source'=>['nullable','in:none,image,video,link'],'media_alt'=>['nullable','string','max:255'],'remove_media'=>['nullable','boolean'],'media_url'=>['nullable','string','max:255']],\App\Services\FeaturedMedia::MESSAGES);
   $source=$base['media_source']??null;
   $alt=trim((string)($base['media_alt']??''));
   $plan=['current'=>$current,'removing'=>false,'kind'=>null,'media'=>null,'link'=>null,'poster'=>null,'alt_given'=>$r->has('media_alt'),'alt'=>$alt===''?null:$alt];
   if($source==='none'){$plan['removing']=(bool)$current['path'];return $plan;}
   if($source==='link'){
    // A file chosen before switching to "link" is ignored rather than validated or stored.
    $url=trim((string)($base['media_url']??''));
    if($url===''&&$current['type']==='link')return $plan;
    if(!\App\Services\VideoEmbed::url($url))throw \Illuminate\Validation\ValidationException::withMessages(['media_url'=>'Paste a YouTube or Vimeo video link, such as https://www.youtube.com/watch?v=…']);
    if($url!==$current['path']||$current['type']!=='link')$plan['link']=$url;
    return $plan;
   }
   $kind=\App\Services\FeaturedMedia::kindOf($r->file('media'));
   if($source&&$kind&&$kind!==$source)throw \Illuminate\Validation\ValidationException::withMessages(['media'=>$source==='video'?'Upload an MP4 or WebM video, or choose "Picture" instead.':'Upload a JPG, PNG or WebP picture, or choose "Video" instead.']);
   if($source&&!$kind&&$current['type']!==$source)throw \Illuminate\Validation\ValidationException::withMessages(['media'=>$source==='video'?'Choose a video to upload.':'Choose a picture to upload.']);
   $r->validate(['media'=>\App\Services\FeaturedMedia::rules($kind)],\App\Services\FeaturedMedia::MESSAGES);
   $plan['removing']=!$source&&$kind===null&&$r->boolean('remove_media');
   $plan['kind']=$kind;$plan['media']=$kind?$r->file('media'):null;
   $type=$kind??($plan['removing']?null:$current['type']);
   // Posters only apply to uploaded videos; a picture or link ignores any poster sent with it.
   $plan['poster']=$type==='video'?($r->validate(['poster'=>\App\Services\FeaturedMedia::POSTER_RULES],\App\Services\FeaturedMedia::MESSAGES)['poster']??null):null;
   return $plan;
  }
  /** Stores validated media, sets the record's columns, and returns new files (undone on failure) and old files (deleted after success). */
  private function applyFeaturedMedia(array $plan,$record,string $module): array {
   $columns=\App\Services\FeaturedMedia::columns($module);$current=$plan['current'];$set=[];$new=[];$old=[];
   try{
    if($plan['removing']){
     $set=[$columns['path']=>null,$columns['type']=>null,$columns['poster']=>null,$columns['alt']=>null];
     $old=[$current['path'],$current['poster']];
    }else{
     if($plan['link']){
      // A video link replaces any uploaded file and its poster.
      $set=[$columns['path']=>$plan['link'],$columns['type']=>'link',$columns['poster']=>null];
      $old=[$current['type']==='link'?null:$current['path'],$current['poster']];
     }
     if($plan['kind']){
      $path=\App\Services\FeaturedMedia::store($plan['media'],$module,$plan['kind']);$new[]=$path;
      $set[$columns['path']]=$path;$set[$columns['type']]=$plan['kind'];$old[]=$current['path'];
     }
     if($plan['poster']){
      $poster=\App\Services\FeaturedMedia::storePoster($plan['poster'],$module);$new[]=$poster;
      $set[$columns['poster']]=$poster;$old[]=$current['poster'];
     }elseif($plan['kind']&&$current['poster']){
      $set[$columns['poster']]=null;$old[]=$current['poster'];
     }
     if($plan['alt_given'])$set[$columns['alt']]=$plan['alt'];
    }
   }catch(\Throwable $e){\App\Services\FeaturedMedia::deleteFiles($new);throw $e;}
   foreach($set as $column=>$value)$record->{$column}=$value;
   return ['new'=>$new,'old'=>array_values(array_unique(array_filter($old)))];
  }
  private function saveSetting(string $key,string $value): void{$exists=DB::table('settings')->where('key',$key)->exists();if($exists)DB::table('settings')->where('key',$key)->update(['value'=>$value,'updated_at'=>now()]);else DB::table('settings')->insert(['key'=>$key,'value'=>$value,'created_at'=>now(),'updated_at'=>now()]);}
 }
