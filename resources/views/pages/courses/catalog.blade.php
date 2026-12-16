@extends('layouts.app')

@section('title', ($selectedCategory ? $selectedCategory['name'].' — ' : '').'Explore SKOPX Certified Courses')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/courses.css') }}">
@endpush

@section('content')
    <div class="cx-page">
        <header class="cx-hero">
            <div class="cx-wrap">
                <span class="cx-eyebrow">🎓 SKOPX CERTIFIED COURSES</span>
                <h1>Explore SKOPX Courses</h1>
                <p>Pick a course, register, unlock its videos for {{ $pricing['formatted']['total_payable'] }} and earn
                    your SKOPX certificate when you finish.</p>
                <ol class="cx-steps" aria-label="How it works">
                    <li><span>1</span> Choose a course</li>
                    <li><span>2</span> Register</li>
                    <li><span>3</span> Pay &amp; unlock</li>
                    <li><span>4</span> Watch &amp; get certified</li>
                </ol>
            </div>
        </header>

        <div class="cx-wrap">
            <section aria-labelledby="cx-categories-title">
                <h2 id="cx-categories-title" class="cx-section-title">Course Categories</h2>
                <div class="cx-category-grid">
                    @foreach ($categories as $category)
                        @php $isCurrent = $selectedCategory && $selectedCategory['name'] === $category['name']; @endphp
                        <a href="{{ $isCurrent ? route('courses.catalog') : route('courses.catalog', ['category' => $category['name']]) }}#cx-courses"
                            class="cx-category {{ $isCurrent ? 'is-current' : '' }}"
                            style="--from: {{ $category['from'] }}; --to: {{ $category['to'] }};"
                            @if ($isCurrent) aria-current="true" @endif>
                            <span class="cx-category-icon" aria-hidden="true">{{ $category['icon'] }}</span>
                            <span class="cx-category-name">{{ $category['name'] }}</span>
                            <span class="cx-category-count">
                                {{ $category['count'] > 0 ? $category['count'].' '.\Illuminate\Support\Str::plural('course', $category['count']) : 'Coming soon' }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>

            <section id="cx-courses" class="cx-courses" aria-labelledby="cx-courses-title">
                <div class="cx-courses-head">
                    <h2 id="cx-courses-title" class="cx-section-title">
                        {{ $selectedCategory ? $selectedCategory['icon'].' '.$selectedCategory['name'] : 'All Courses' }}
                        <span>({{ $courses->count() }})</span>
                    </h2>
                    @if ($selectedCategory)
                        <a href="{{ route('courses.catalog') }}#cx-courses" class="cx-link">Show all courses</a>
                    @endif
                </div>

                @if ($courses->isEmpty())
                    <div class="cx-empty">
                        <div aria-hidden="true">{{ $selectedCategory['icon'] ?? '🎓' }}</div>
                        <p>Courses in this category are coming soon.</p>
                        <a href="{{ route('courses.catalog') }}#cx-courses" class="cx-btn cx-btn-outline">Browse all courses</a>
                    </div>
                @else
                    <div class="cx-course-grid">
                        @foreach ($courses as $course)
                            @php
                                $category = $course->categoryMeta();
                                $isOwned = in_array($course->product_id, $ownedProductIds, true);
                                $image = $course->imageUrl();
                            @endphp
                            <a href="{{ route('courses.preview', $course) }}" class="cx-course-card"
                                style="--from: {{ $category['from'] }}; --to: {{ $category['to'] }};">
                                <span class="cx-course-media">
                                    @if ($image)
                                        <img src="{{ $image }}" alt="" loading="lazy">
                                    @endif
                                    <span class="cx-course-icon" aria-hidden="true">{{ $course->icon() }}</span>
                                    <span class="cx-course-status {{ $isOwned ? 'is-unlocked' : '' }}">
                                        {{ $isOwned ? '✓ Unlocked' : '🔒 Locked' }}
                                    </span>
                                </span>
                                <span class="cx-course-body">
                                    <span class="cx-course-category">{{ $category['name'] }}</span>
                                    <span class="cx-course-title">{{ $course->title }}</span>
                                    <span class="cx-course-meta">
                                        <span>🎬 {{ $course->activeVideos->count() }} videos</span>
                                        <span>🏅 Certificate</span>
                                    </span>
                                    <span class="cx-course-cta">{{ $isOwned ? 'Continue learning →' : 'View course →' }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
