@extends('layouts.app')

@section('title', $course->title.' — SKOPX Certified Course')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/courses.css') }}">
@endpush

@php
    $category = $course->categoryMeta();
    $image = $course->imageUrl();
    $totalMinutes = (int) ceil($videos->sum('duration_seconds') / 60);
@endphp

@section('content')
    <div class="cx-page">
        <div class="cx-wrap cx-preview">
            <nav class="cx-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('courses.catalog') }}">Courses</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('courses.catalog', ['category' => $category['name']]) }}#cx-courses">{{ $category['name'] }}</a>
            </nav>

            @foreach (['warning' => 'cx-alert-warn', 'success' => 'cx-alert-ok'] as $flashKey => $flashClass)
                @if (session($flashKey))
                    <div class="cx-alert {{ $flashClass }}" role="status">{{ session($flashKey) }}</div>
                @endif
            @endforeach

            <section class="cx-course-hero" style="--from: {{ $category['from'] }}; --to: {{ $category['to'] }};">
                <div class="cx-course-hero-media">
                    @if ($image)
                        <img src="{{ $image }}" alt="">
                    @endif
                    <span class="cx-course-icon" aria-hidden="true">{{ $course->icon() }}</span>
                </div>

                <div class="cx-course-hero-body">
                    <span class="cx-course-category">{{ $category['icon'] }} {{ $category['name'] }}</span>
                    <h1>{{ $course->title }}</h1>
                    <p>{{ $course->description ?: 'Watch the video lessons in this course and earn your SKOPX certificate.' }}</p>
                    <ul class="cx-course-facts">
                        <li>🎬 {{ $videos->count() }} videos</li>
                        <li>⏱️ {{ $totalMinutes }} min</li>
                        <li>🏅 SKOPX certificate</li>
                    </ul>

                    <div class="cx-access-box">
                        @if ($hasAccess)
                            <div class="cx-access-status is-unlocked">✓ Course unlocked</div>
                            <a href="{{ route('courses.show', $course) }}" class="cx-btn">▶ Start learning</a>
                        @else
                            <div class="cx-fee">
                                <span class="cx-fee-label">Course fee</span>
                                <span class="cx-fee-mrp">{{ $pricing['formatted']['course_mrp'] }}</span>
                                <strong>{{ $pricing['formatted']['total_payable'] }}</strong>
                                <span class="cx-fee-note">incl. GST &amp; charges · one-time</span>
                            </div>
                            @guest
                                <a href="{{ route('courses.join', $course) }}" class="cx-btn">Register to Enroll</a>
                                <a href="{{ route('courses.join', [$course, 'mode' => 'login']) }}" class="cx-link">Already
                                    registered? Log in</a>
                            @else
                                <button type="button" class="cx-btn" data-enroll-open
                                    data-video-id="{{ $enrollment?->course_video_id ?? $videos->first()?->id }}"
                                    data-video-title="{{ $enrollment?->video?->title ?? $videos->first()?->title }}">
                                    Enroll &amp; Pay
                                </button>
                            @endguest
                        @endif
                    </div>

                    @if (!$hasAccess && $enrollment)
                        <p class="cx-enrolled-note">📝 You registered for this course on
                            {{ $enrollment->created_at->format('d M Y') }}. Payment is pending.</p>
                    @endif
                </div>
            </section>

            <section class="cx-video-section" aria-labelledby="cx-videos-title">
                <h2 id="cx-videos-title" class="cx-section-title">Course Videos</h2>
                @if ($videos->isEmpty())
                    <div class="cx-empty"><p>Videos for this course will be added soon.</p></div>
                @else
                    <ol class="cx-video-list">
                        @foreach ($videos as $video)
                            <li>
                                @if ($hasAccess)
                                    <a href="{{ route('courses.show', [$course, 'video' => $video->id]) }}" class="cx-video-row">
                                        <span class="cx-video-num">{{ $loop->iteration }}</span>
                                        <span class="cx-video-info">
                                            <span class="cx-video-title">{{ $video->title }}</span>
                                            <span class="cx-video-meta">⏱️ {{ max(1, (int) round($video->duration_seconds / 60)) }} min</span>
                                        </span>
                                        <span class="cx-video-action is-play" aria-hidden="true">▶</span>
                                    </a>
                                @else
                                    <button type="button" class="cx-video-row" data-enroll-open
                                        data-video-id="{{ $video->id }}" data-video-title="{{ $video->title }}">
                                        <span class="cx-video-num">{{ $loop->iteration }}</span>
                                        <span class="cx-video-info">
                                            <span class="cx-video-title">{{ $video->title }}</span>
                                            <span class="cx-video-meta">⏱️ {{ max(1, (int) round($video->duration_seconds / 60)) }} min</span>
                                        </span>
                                        <span class="cx-video-action" aria-hidden="true">🔒</span>
                                    </button>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        @unless ($hasAccess)
            <div class="cx-modal" id="cx-enroll-modal" role="dialog" aria-modal="true" aria-labelledby="cx-enroll-title" hidden>
                <div class="cx-modal-backdrop" data-enroll-close></div>
                <div class="cx-modal-card" tabindex="-1">
                    <button type="button" class="cx-modal-close" data-enroll-close aria-label="Close">✕</button>
                    <div class="cx-modal-head" style="--from: {{ $category['from'] }}; --to: {{ $category['to'] }};">
                        <span class="cx-course-icon" aria-hidden="true">{{ $course->icon() }}</span>
                        <div>
                            <h3 id="cx-enroll-title">{{ auth()->check() ? 'Course Registration' : 'Register to Watch' }}</h3>
                            <p>{{ $course->title }}</p>
                        </div>
                    </div>

                    @guest
                        <p class="cx-modal-text">To watch <strong data-enroll-video-name></strong>, register with SKOPX.
                            After registering you can pay {{ $pricing['formatted']['total_payable'] }} to unlock every video
                            in this course and earn your certificate.</p>
                        <div class="cx-modal-actions">
                            <a href="{{ route('courses.join', $course) }}" class="cx-btn" data-enroll-link="register">Register
                                Now →</a>
                            <a href="{{ route('courses.join', [$course, 'mode' => 'login']) }}" class="cx-link"
                                data-enroll-link="login">Already registered? Log in</a>
                        </div>
                    @else
                        <form method="POST" action="{{ route('courses.enroll', $course) }}">
                            @csrf
                            <input type="hidden" name="video_id" value="" data-enroll-video-input>
                            <dl class="cx-details">
                                <div><dt>Full Name</dt><dd>{{ $user->name }}</dd></div>
                                <div><dt>Mobile Number</dt><dd>{{ $user->phone ?: '—' }}</dd></div>
                                <div><dt>Email Address</dt><dd>{{ $user->email ?: '—' }}</dd></div>
                                <div><dt>User ID</dt><dd>{{ $user->referral_code ?: 'SK'.str_pad((string) $user->id, 6, '0', STR_PAD_LEFT) }}</dd></div>
                                <div><dt>Course Name</dt><dd>{{ $course->title }}</dd></div>
                                <div><dt>Video Name</dt><dd data-enroll-video-name></dd></div>
                                <div><dt>Registration</dt><dd>Registered member since {{ $user->created_at?->format('d M Y') }}</dd></div>
                                <div><dt>Payment Status</dt><dd><span class="cx-pill cx-pill-warn">Payment pending</span></dd></div>
                            </dl>
                            <div class="cx-modal-actions">
                                <button type="submit" class="cx-btn">Proceed to Payment · {{ $pricing['formatted']['total_payable'] }}</button>
                                <button type="button" class="cx-link" data-enroll-close>Not now</button>
                            </div>
                        </form>
                    @endguest
                </div>
            </div>
        @endunless
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const modal = document.getElementById('cx-enroll-modal');
            if (!modal) return;

            const card = modal.querySelector('.cx-modal-card');
            const videoInput = modal.querySelector('[data-enroll-video-input]');
            let lastTrigger = null;

            const open = (trigger) => {
                lastTrigger = trigger;
                const { videoId, videoTitle } = trigger.dataset;
                modal.querySelectorAll('[data-enroll-video-name]').forEach((el) => {
                    el.textContent = videoTitle || 'this course';
                });
                if (videoInput) videoInput.value = videoId || '';
                modal.querySelectorAll('[data-enroll-link]').forEach((link) => {
                    const url = new URL(link.href);
                    videoId ? url.searchParams.set('video', videoId) : url.searchParams.delete('video');
                    link.href = url.toString();
                });
                modal.hidden = false;
                document.body.classList.add('cx-modal-open');
                card.focus();
            };

            const close = () => {
                if (modal.hidden) return;
                modal.hidden = true;
                document.body.classList.remove('cx-modal-open');
                lastTrigger?.focus();
            };

            document.querySelectorAll('[data-enroll-open]').forEach((trigger) => {
                trigger.addEventListener('click', () => open(trigger));
            });
            modal.querySelectorAll('[data-enroll-close]').forEach((button) => button.addEventListener('click', close));
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') close();
            });
        })();
    </script>
@endpush
