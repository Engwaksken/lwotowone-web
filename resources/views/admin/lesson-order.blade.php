@extends('layout')
@php
    $luganda = $language === 'lg';
    $languageName = $luganda ? 'Luganda' : 'English';
    $pick = fn ($row) => $luganda ? ($row->title_lg ?: $row->title) : ($row->title ?: $row->title_lg);
    $lessonTotal = $groups->sum(fn ($group) => $group->lessons->count());
    $modules = $groups->filter(fn ($group) => $group->module)->values();
    $number = 0;
@endphp
@section('title','Lesson order')
@section('content')
<div class="page-wrap">
<a href="/admin/lessons">Back to lessons</a>
<h1 class="page-title">Lesson order</h1>
<p class="page-intro">Drag lessons into the order learners should take them, or use the arrow buttons. Learners unlock lessons one at a time in this order. English and Luganda lessons are ordered separately.</p>

<form class="panel lesson-order-picker" method="get" action="/admin/lessons/order">
    <div class="field"><label for="order-course">Course</label><select id="order-course" name="course" required><option value="">Choose a course</option>@foreach($courses as $option)<option value="{{ $option->id }}" @selected($course&&$course->id===$option->id)>{{ $option->title ?: $option->title_lg }}</option>@endforeach</select></div>
    <div class="field"><label for="order-language">Language</label><select id="order-language" name="language"><option value="en" @selected(!$luganda)>English</option><option value="lg" @selected($luganda)>Luganda</option></select></div>
    <button type="submit">Show lessons</button>
</form>

@if($course)
<form class="lesson-order" method="post" action="/admin/lessons/order" data-lesson-order>
    @csrf
    <input type="hidden" name="course_id" value="{{ $course->id }}">
    <input type="hidden" name="language" value="{{ $language }}">
    <div class="lesson-order-heading">
        <h2>{{ $luganda ? ($course->title_lg ?: $course->title) : ($course->title ?: $course->title_lg) }} <span class="muted">· {{ $languageName }} lessons</span></h2>
        <a class="button small secondary" href="/admin/courses/{{ $course->id }}/learner-view?language={{ $language }}"><i class="fas fa-user-graduate" aria-hidden="true"></i> View as learner</a>
    </div>

    @if($lessonTotal===0)
        <p class="empty">This course has no {{ $languageName }} lessons yet.</p>
    @endif

    <div class="lesson-order-groups" data-order-groups>
    @foreach($groups as $group)
        @continue(!$group->module && $group->lessons->isEmpty())
        <section class="lesson-order-group" @if($group->module) data-order-module="{{ $group->module->id }}" @endif aria-label="{{ $group->module ? 'Module: '.$pick($group->module) : 'Lessons outside a module' }}">
            @if($group->module)
                <div class="lesson-order-group-heading">
                    <input type="hidden" name="modules[]" value="{{ $group->module->id }}">
                    <strong>Module: <span data-order-name>{{ $pick($group->module) ?: 'Untitled module' }}</span></strong>
                    @if($group->module->status!=='published')<span class="status-badge" data-status="{{ $group->module->status }}" title="Learners cannot see lessons in a module that is not published">{{ ucfirst($group->module->status) }} module</span>@endif
                    @if($modules->count()>1)<div class="actions"><button type="button" class="secondary small icon-action" data-order-up aria-label="Move module {{ $pick($group->module) }} up"><i class="fas fa-arrow-up" aria-hidden="true"></i></button><button type="button" class="secondary small icon-action" data-order-down aria-label="Move module {{ $pick($group->module) }} down"><i class="fas fa-arrow-down" aria-hidden="true"></i></button></div>@endif
                </div>
            @elseif($modules->isNotEmpty())
                <div class="lesson-order-group-heading"><strong>Not in a module</strong><span class="muted">Learners take these first.</span></div>
            @endif
            <ol class="lesson-order-list" data-order-list>
            @forelse($group->lessons as $lesson)
                @php $title = $pick($lesson) ?: 'Untitled lesson'; @endphp
                <li class="lesson-order-item" draggable="true" data-order-item>
                    <input type="hidden" name="lessons[]" value="{{ $lesson->id }}">
                    <span class="lesson-order-handle" aria-hidden="true" title="Drag to move"><i class="fas fa-grip-vertical"></i></span>
                    <span class="lesson-order-number" data-order-number>{{ str_pad((string) ++$number, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="lesson-order-title"><strong data-order-name>{{ $title }}</strong><small>{{ ucfirst($lesson->format) }} · Lesson #{{ $lesson->id }}</small></span>
                    @if($lesson->status!=='published')<span class="status-badge" data-status="{{ $lesson->status }}">{{ ucfirst($lesson->status) }}</span>@endif
                    <span class="actions"><button type="button" class="secondary small icon-action" data-order-up aria-label="Move {{ $title }} up"><i class="fas fa-arrow-up" aria-hidden="true"></i></button><button type="button" class="secondary small icon-action" data-order-down aria-label="Move {{ $title }} down"><i class="fas fa-arrow-down" aria-hidden="true"></i></button></span>
                </li>
            @empty
                <li class="lesson-order-none muted">No {{ $languageName }} lessons in this module.</li>
            @endforelse
            </ol>
        </section>
    @endforeach
    </div>

    @if($lessonTotal>0||$modules->count()>1)
    <div class="lesson-order-actions">
        <button type="submit"><i class="fas fa-save" aria-hidden="true"></i> Save order</button>
        <span class="muted" role="status" aria-live="polite" data-order-status></span>
    </div>
    @endif
</form>
@endif
</div>
@endsection
