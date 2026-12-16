@extends('layouts.admin')

@section('title', 'Courses — SKOP-X Admin')
@section('breadcrumb', 'Courses / Courses & Videos')

@section('content')
    <div class="ac-head">
        <div>
            <h1><span>🎓</span><span>SKOPX Certified Courses</span></h1>
            <p>Each course appears on “Explore SKOPX Courses” under its category. Members pay to unlock its videos.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('admin.courses.enrollments') }}" class="ac-btn ac-btn-light">📝 Registrations</a>
            <a href="{{ route('admin.courses.create') }}" class="ac-btn">➕ Add Course</a>
        </div>
    </div>

    @if (session('success'))
        <div class="ac-flash">✓ {{ session('success') }}</div>
    @endif

    <div class="ac-grid">
        @foreach ($courses as $course)
            <div class="ac-course {{ $course->is_active ? '' : 'is-off' }}">
                <div class="ac-course-img">
                    @if ($course->imageUrl())
                        <img src="{{ $course->imageUrl() }}" alt="">
                    @else
                        <span>{{ $course->icon() }}</span>
                    @endif
                </div>
                <div class="ac-course-body">
                    <h3>{{ $course->icon() }} {{ $course->title }}</h3>
                    <div class="ac-meta">
                        <span class="ac-badge ac-badge-blue">{{ $course->categoryMeta()['name'] }}</span>
                        <span class="ac-badge">🎬 {{ $course->videos_count }} videos</span>
                        <span class="ac-badge">📝 {{ $course->enrollments_count }} registrations</span>
                        @unless ($course->is_active)
                            <span class="ac-badge ac-badge-amber">Hidden</span>
                        @endunless
                    </div>
                    <div style="display: flex; gap: 8px; margin-top: auto; padding-top: 8px; flex-wrap: wrap;">
                        <a href="{{ route('admin.courses.edit', $course) }}" class="ac-btn ac-btn-light ac-btn-sm">✏️ Edit course &amp; videos</a>
                        <a href="{{ route('courses.preview', $course) }}" target="_blank" class="ac-btn ac-btn-light ac-btn-sm">👁 View</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection

@include('admin.courses._styles')
