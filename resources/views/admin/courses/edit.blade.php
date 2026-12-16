@extends('layouts.admin')

@section('title', 'Edit '.$course->title.' — SKOP-X Admin')
@section('breadcrumb', 'Courses / Edit')

@section('content')
    <div style="max-width: 960px; margin: 0 auto;">
        <div class="ac-head">
            <div>
                <h1>{{ $course->icon() }} {{ $course->title }}</h1>
                <p>{{ $course->categoryMeta()['name'] }} · {{ $course->videos->count() }} videos</p>
            </div>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="{{ route('courses.preview', $course) }}" target="_blank" class="ac-btn ac-btn-light">👁 View course page</a>
                <a href="{{ route('admin.courses.index') }}" class="ac-btn ac-btn-light">← All Courses</a>
            </div>
        </div>

        @if (session('success'))
            <div class="ac-flash">✓ {{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="ac-errors">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif

        <form method="POST" action="{{ route('admin.courses.update', $course) }}" enctype="multipart/form-data" class="ac-card">
            @csrf
            @method('PUT')
            <h2>Course Details</h2>
            @include('admin.courses._form')
            <div class="ac-actions">
                <button type="submit" class="ac-btn">💾 Save Course</button>
            </div>
        </form>

        <div class="ac-card">
            <h2>Course Videos ({{ $course->videos->count() }})</h2>
            @forelse ($course->videos as $video)
                <details class="ac-video">
                    <summary>
                        <span class="ac-video-num">{{ $video->sort_order }}</span>
                        <span class="ac-video-title">{{ $video->title }}</span>
                        <span class="ac-badge">⏱️ {{ round($video->duration_seconds / 60, 1) }} min</span>
                        @unless ($video->is_active)
                            <span class="ac-badge ac-badge-amber">Hidden</span>
                        @endunless
                        <span class="ac-badge ac-badge-blue">Edit ▾</span>
                    </summary>
                    <form method="POST" action="{{ route('admin.courses.videos.update', [$course, $video]) }}">
                        @csrf
                        @method('PUT')
                        @include('admin.courses._video_fields', ['video' => $video])
                        <div class="ac-actions">
                            <button type="submit" form="delete-video-{{ $video->id }}" class="ac-btn ac-btn-danger ac-btn-sm">🗑 Remove</button>
                            <button type="submit" class="ac-btn ac-btn-sm">💾 Save Video</button>
                        </div>
                    </form>
                    <form id="delete-video-{{ $video->id }}" method="POST"
                        action="{{ route('admin.courses.videos.destroy', [$course, $video]) }}"
                        onsubmit="return confirm('Remove this video from the course? Member progress on it will be deleted.');">
                        @csrf
                        @method('DELETE')
                    </form>
                </details>
            @empty
                <p class="ac-hint" style="margin-bottom: 12px;">No videos yet — add the first one below.</p>
            @endforelse
        </div>

        <form method="POST" action="{{ route('admin.courses.videos.store', $course) }}" class="ac-card">
            @csrf
            <h2>➕ Add Video</h2>
            @include('admin.courses._video_fields', ['video' => null])
            <div class="ac-actions">
                <button type="submit" class="ac-btn">Add Video</button>
            </div>
        </form>
    </div>
@endsection

@include('admin.courses._styles')
