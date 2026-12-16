@extends('layouts.app')

@section('title', 'SKOP-X — Skill Today, Better Tomorrow')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/skopx.css') }}">
@endpush

@section('content')
    <div class="skopx-page">
        <div class="sx-bg-anim" aria-hidden="true">
            <span class="sx-orb sx-orb-1"></span>
            <span class="sx-orb sx-orb-2"></span>
            <span class="sx-orb sx-orb-3"></span>
            <span class="sx-orb sx-orb-4"></span>
            @for ($bubble = 1; $bubble <= 12; $bubble++)
                <span class="sx-bubble sx-bubble-{{ $bubble }}"></span>
            @endfor
        </div>

        {{-- ====== 1. HERO BANNER ====== --}}
        <section class="sx-hero">
            <div class="sx-container">
                <div class="sx-hero-inner">
                    @php
                        $heroSlides = isset($sliders) && $sliders->isNotEmpty() ? $sliders : $courses ?? collect();
                    @endphp
                    <div class="sx-course-carousel" data-course-carousel role="region" aria-roledescription="carousel"
                        aria-label="Featured Highlights">
                        @forelse ($heroSlides as $slide)
                            @php
                                $isCustomSlider = $slide instanceof \App\Models\LandingSlider;
                                $isBannerArt = $isCustomSlider && !$slide->hasImage();
                                $eyebrow = $isCustomSlider
                                    ? ($slide->eyebrow ?:
                                        ($slide->categoryLabel()
                                            ? mb_strtoupper($slide->categoryLabel())
                                            : 'SKOP-X HIGHLIGHT ' . str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT)))
                                    : 'SKOP-X COURSE ' . str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT);
                                $title = $slide->title;
                                $desc =
                                    $slide->description ?:
                                    'Build practical skills and take your next step with SKOP-X.';
                                $btnUrl = $isCustomSlider
                                    ? ($slide->button_url ?:
                                    route('register'))
                                    : route('register');
                                $btnText = $isCustomSlider ? ($slide->button_text ?: 'Join Now') : 'Join Now';
                                $imgSrc = $isCustomSlider
                                    ? $slide->imageUrl()
                                    : asset('images/hero-female-learner.jpg');
                            @endphp
                            <article class="sx-course-slide" role="group" aria-roledescription="slide"
                                aria-label="Slide {{ $loop->iteration }} of {{ $loop->count }}"
                                @if ($isCustomSlider && $slide->category) data-banner-category="{{ $slide->category }}" @endif
                                @if (!$loop->first) hidden @endif>
                                <div class="sx-course-copy">
                                    <div class="sx-course-eyebrow">{{ $eyebrow }}</div>
                                    <h1>{!! nl2br(e($title)) !!}</h1>
                                    <p class="sx-course-description">{{ $desc }}</p>
                                    <a href="{{ $btnUrl }}" class="sx-btn-yellow">{{ $btnText }} <span
                                            aria-hidden="true">→</span></a>
                                </div>

                                @if ($isBannerArt)
                                    <div class="sx-hero-img sx-banner-art sx-banner-art--{{ $slide->category ?: 'default' }}"
                                        aria-hidden="true">
                                        <span class="sx-banner-art-icon">{{ $slide->categoryIcon() }}</span>
                                        <span class="sx-banner-art-brand">SKOPX</span>
                                        @if ($slide->categoryLabel())
                                            <span class="sx-banner-art-label">{{ $slide->categoryLabel() }}</span>
                                        @endif
                                    </div>
                                @else
                                    <div class="sx-hero-img">
                                        <img src="{{ $imgSrc }}" alt="{{ $title }}"
                                            @if ($loop->first) loading="eager" @else loading="lazy" @endif>
                                    </div>
                                @endif
                            </article>
                        @empty
                            <article class="sx-course-slide sx-course-slide-empty">
                                <div class="sx-course-copy">
                                    <div class="sx-course-eyebrow">SKOP-X LEARNING</div>
                                    <h1>Skill Today<br>Better Tomorrow</h1>
                                    <p class="sx-course-description">Learn practical skills and grow with a supportive
                                        community.</p>
                                    <a href="{{ route('register') }}" class="sx-btn-yellow">Join Now <span
                                            aria-hidden="true">→</span></a>
                                </div>
                                <div class="sx-hero-img">
                                    <img src="{{ asset('images/hero-female-learner.jpg') }}" alt="SKOP-X learner"
                                        loading="eager">
                                </div>
                            </article>
                        @endforelse

                        @if ($heroSlides->count() > 1)
                            <div class="sx-course-controls">
                                <span class="sx-course-count" aria-live="polite"><span data-course-current>01</span> /
                                    {{ str_pad((string) $heroSlides->count(), 2, '0', STR_PAD_LEFT) }}</span>
                                <div class="sx-course-arrows">
                                    <button type="button" data-course-previous aria-label="Previous slide">←</button>
                                    <button type="button" data-course-toggle aria-label="Pause automatic slide rotation"
                                        aria-pressed="false">Ⅱ</button>
                                    <button type="button" data-course-next aria-label="Next slide">→</button>
                                </div>
                            </div>
                        @endif

                        @php
                            $bannerCategories = $heroSlides
                                ->filter(fn ($slide) => $slide instanceof \App\Models\LandingSlider && $slide->categoryLabel())
                                ->unique('category')
                                ->values();
                        @endphp
                        @if ($bannerCategories->count() > 1)
                            <div class="sx-banner-chips" role="group" aria-label="Browse banners by category">
                                @foreach ($bannerCategories as $bannerCategory)
                                    <button type="button" class="sx-banner-chip"
                                        data-course-jump="{{ $bannerCategory->category }}">{{ $bannerCategory->categoryIcon() }}
                                        {{ $bannerCategory->categoryLabel() }}</button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- ====== 2. EMPLOYMENT OPPORTUNITIES ====== --}}
        <section class="sx-employment" id="employment" aria-labelledby="sx-employment-title">
            <div class="sx-container">
                <div class="sx-employment-head">
                    <span class="sx-section-eyebrow">SKOPX EMPLOYMENT</span>
                    <h2 id="sx-employment-title">Unlock High Salary Job Opportunities</h2>
                    <p>Build a stable career with SKOPX — clear designations, structured salaries, training and
                        regular promotion opportunities.</p>
                </div>

                <div class="sx-benefits-grid">
                    @foreach ($employeeBenefits as $benefit)
                        <div class="sx-benefit-card">
                            <div class="sx-benefit-icon" style="background: {{ $benefit['color'] }}1a;">
                                <span aria-hidden="true">{{ $benefit['icon'] }}</span>
                            </div>
                            <div>
                                <h3>{{ $benefit['title'] }}</h3>
                                <p>{{ $benefit['text'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="sx-support-cta">
                    <div class="sx-support-cta-icon" aria-hidden="true">🎧</div>
                    <div class="sx-support-cta-text">
                        <strong>24×7 Employee Support</strong>
                        <span>Our support team is available round the clock for every SKOPX employee.</span>
                    </div>
                    <a href="{{ route('register') }}" class="sx-btn-yellow">Register Now <span
                            aria-hidden="true">→</span></a>
                </div>
            </div>
        </section>

        {{-- ====== 3. MAIN CONTENT ====== --}}
        <section class="sx-main-content">
            <div class="sx-container">
                <div class="sx-main-grid">

                    {{-- CENTER: Promo Banner + Info Cards --}}
                    <div>
                        <a href="{{ route('courses.catalog') }}" class="sx-promo-banner sx-certified-box"
                            aria-label="Explore SKOPX Certified Courses">
                            <div class="sx-promo-text">
                                <span class="sx-certified-badge">🏅 SKOPX CERTIFIED</span>
                                <h2>SKOPX Certified<br>Courses</h2>
                                <p>Video Courses | Practical Training | Certificate on Completion</p>
                                <ul class="sx-certified-cats" aria-hidden="true">
                                    @foreach (array_slice(config('skopx.course_categories'), 0, 6) as $courseCategory)
                                        <li title="{{ $courseCategory['name'] }}">{{ $courseCategory['icon'] }}</li>
                                    @endforeach
                                </ul>
                                <span class="sx-btn-orange">Explore SKOPX Courses →</span>
                            </div>
                            <div class="sx-promo-img">
                                <img src="{{ asset('images/promo-male-learner.jpg') }}" alt="">
                                <div class="sx-play-btn"></div>
                            </div>
                        </a>

                        <div class="sx-info-cards">
                            <div class="sx-info-card">
                                <div class="sx-info-card-icon">💡</div>
                                <h4>Why Choose SKOP-X?</h4>
                                <p>Practical learning for real life success.</p>
                            </div>
                            <div class="sx-info-card">
                                <div class="sx-info-card-icon">⚙️</div>
                                <h4>How It Works?</h4>
                                <p>Simple steps to start your journey.</p>
                            </div>
                            <div class="sx-info-card">
                                <div class="sx-info-card-icon">💼</div>
                                <h4>Salary Opportunities</h4>
                                <p>High salary job opportunities with SKOPX.</p>
                            </div>
                        </div>
                    </div>

                    {{-- RIGHT: Recent Joinings --}}
                    <div class="sx-joinings-card">
                        <div class="sx-card-header">
                            <h3>Recent New Joinings</h3>
                            <a class="sx-view-all" href="#">View All</a>
                        </div>

                        @foreach ($recentJoinings as $joining)
                            <div class="sx-joining-item">
                                <div class="sx-joining-avatar">
                                    @if (!empty($joining['avatar']))
                                        <img src="{{ asset('storage/' . $joining['avatar']) }}"
                                            alt="{{ $joining['name'] }}"
                                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">

                                        <div class="sx-avatar-placeholder" style="display:none;">
                                            {{ strtoupper(substr($joining['name'], 0, 1)) }}
                                        </div>
                                    @else
                                        <div class="sx-avatar-placeholder">
                                            {{ strtoupper(substr($joining['name'], 0, 1)) }}
                                        </div>
                                    @endif
                                </div>
                                <div class="sx-joining-info">
                                    <div class="sx-joining-name">{{ $joining['name'] }}</div>
                                    <div class="sx-joining-id">ID: {{ $joining['id'] }}</div>
                                    <div class="sx-joining-city">{{ $joining['city'] }}</div>
                                </div>
                                <div class="sx-joining-date">{{ $joining['date'] }}</div>
                            </div>
                        @endforeach
                    </div>

                </div>
            </div>
        </section>

        {{-- ====== 4. COMPANY VIDEOS ====== --}}
        <section class="sx-videos-section" id="company-videos" aria-labelledby="sx-videos-title">
            <div class="sx-container">
                <div class="sx-cvideo-header">
                    <h2 id="sx-videos-title">SKOPX Company Videos</h2>
                    <p>
                        @guest
                            🔒 Register with SKOPX to watch these videos.
                        @else
                            Watch and learn how to grow your career with SKOPX.
                        @endguest
                    </p>
                </div>

                <div class="sx-cvideo-grid">
                    @foreach ($companyVideos as $video)
                        <button type="button" class="sx-cvideo-card" data-video-card
                            data-video-title="{{ $video->title }}"
                            @auth
                                @if ($video->embedUrl()) data-video-embed="{{ $video->embedUrl() }}"
                                @elseif ($video->isDirectFile()) data-video-file="{{ $video->video_url }}"
                                @elseif ($video->video_url) data-video-link="{{ $video->video_url }}" @endif
                            @endauth>
                            @php
                                // Guests only see uploaded thumbnails so YouTube IDs of unlisted videos stay private.
                                $thumbnailUrl = $video->thumbnail || auth()->check() ? $video->thumbnailUrl() : null;
                            @endphp
                            <span class="sx-cvideo-thumb">
                                @if ($thumbnailUrl)
                                    <img src="{{ $thumbnailUrl }}" alt="" loading="lazy">
                                @else
                                    <span class="sx-cvideo-icon" aria-hidden="true">{{ $video->icon }}</span>
                                @endif
                                <span class="sx-video-play" aria-hidden="true"></span>
                                @guest
                                    <span class="sx-cvideo-lock">🔒 Register to watch</span>
                                @endguest
                            </span>
                            <span class="sx-cvideo-body">
                                <span class="sx-cvideo-title">{{ $video->title }}</span>
                                @if ($video->description)
                                    <span class="sx-cvideo-desc">{{ $video->description }}</span>
                                @endif
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ====== 5. THREE BOTTOM PANELS ====== --}}
        <section class="sx-bottom-panels">
            <div class="sx-container">
                <div class="sx-panels-grid sx-panels-grid-two">

                    {{-- Birthday Wishes --}}
                    <div class="sx-panel">
                        <div class="sx-card-header">
                            <h3>Birthday Wishes</h3>
                            <a class="sx-view-all" href="#">View All</a>
                        </div>

                        @foreach ($birthdays as $bday)
                            <div class="sx-birthday-item">
                                <div class="sx-birthday-avatar">🎂</div>
                                <div class="sx-birthday-info">
                                    <div class="sx-birthday-name">{{ $bday['name'] }}</div>
                                    <div class="sx-birthday-msg">{{ $bday['message'] }}</div>
                                </div>
                                <div class="sx-birthday-date">{{ $bday['date'] }}</div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Marriage Anniversary --}}
                    <div class="sx-panel">
                        <div class="sx-card-header">
                            <h3>Marriage Anniversary</h3>
                            <a class="sx-view-all" href="#">View All</a>
                        </div>

                        @foreach ($anniversaries as $anniv)
                            <div class="sx-anniv-item">
                                <div class="sx-anniv-avatars">
                                    <div class="sx-anniv-avatar" style="background: var(--sx-blue);">
                                        {{ $anniv['avatars'][0] }}</div>
                                    <div class="sx-anniv-avatar" style="background: var(--sx-pink);">
                                        {{ $anniv['avatars'][1] }}</div>
                                </div>
                                <div class="sx-anniv-info">
                                    <div class="sx-anniv-names">{{ $anniv['names'] }}</div>
                                    <div class="sx-anniv-msg">{{ $anniv['message'] }}</div>
                                </div>
                                <div class="sx-anniv-date">{{ $anniv['date'] }}</div>
                            </div>
                        @endforeach
                    </div>

                </div>
            </div>
        </section>

        {{-- ====== VIDEO ACCESS MODAL ====== --}}
        <div class="sx-modal" id="sx-video-modal" role="dialog" aria-modal="true"
            aria-labelledby="sx-video-modal-title" hidden>
            <div class="sx-modal-backdrop" data-modal-close></div>
            <div class="sx-modal-card" tabindex="-1">
                <button type="button" class="sx-modal-close" data-modal-close aria-label="Close">✕</button>
                @guest
                    <div class="sx-modal-lock" aria-hidden="true">🔒</div>
                    <h3 id="sx-video-modal-title">Registration Required</h3>
                    <p class="sx-modal-video-name" data-modal-video-name></p>
                    <p class="sx-modal-message">Register with SKOPX to access company information, educational videos,
                        employment guidance and training opportunities. Complete your registration to explore
                        opportunities to become a SKOPX employee.</p>
                    <div class="sx-modal-actions">
                        <a href="{{ route('register') }}" class="sx-btn-yellow">Register Now <span
                                aria-hidden="true">→</span></a>
                        <a href="{{ route('login') }}" class="sx-modal-secondary">Already registered? Log in</a>
                    </div>
                @else
                    <h3 id="sx-video-modal-title" data-modal-video-name></h3>
                    <div class="sx-modal-player" data-modal-player></div>
                    @unless (auth()->user()->isActive() || auth()->user()->isAdmin())
                        <div class="sx-joining-guide">
                            <strong>Your joining guidance</strong>
                            <ol>
                                <li>Complete your profile details and photo.</li>
                                <li>Activate your account to unlock training and employee benefits.</li>
                                <li>Finish your training to become eligible for a SKOPX designation.</li>
                            </ol>
                            <a href="{{ route('subscription.show') }}" class="sx-btn-blue">Activate My Account →</a>
                        </div>
                    @endunless
                @endguest
            </div>
        </div>

    </div>

    @push('scripts')
        <script>
            document.querySelectorAll('[data-course-carousel]').forEach((carousel) => {
                const slides = Array.from(carousel.querySelectorAll('.sx-course-slide[aria-roledescription="slide"]'));
                const currentCount = carousel.querySelector('[data-course-current]');
                const rotationToggle = carousel.querySelector('[data-course-toggle]');
                const categoryChips = Array.from(carousel.querySelectorAll('[data-course-jump]'));

                if (slides.length < 2 || !currentCount) return;

                let activeIndex = 0;
                let rotationTimer;
                let rotationPaused = false;
                const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                const pauseRotation = () => {
                    window.clearInterval(rotationTimer);
                    rotationTimer = undefined;
                };

                const showSlide = (nextIndex) => {
                    activeIndex = (nextIndex + slides.length) % slides.length;
                    slides.forEach((slide, index) => {
                        const isActive = index === activeIndex;
                        slide.hidden = !isActive;
                        slide.setAttribute('aria-hidden', String(!isActive));
                    });
                    currentCount.textContent = String(activeIndex + 1).padStart(2, '0');

                    const activeCategory = slides[activeIndex].dataset.bannerCategory || '';
                    categoryChips.forEach((chip) => {
                        const isCurrent = chip.dataset.courseJump === activeCategory;
                        chip.setAttribute('aria-pressed', String(isCurrent));
                        if (isCurrent) {
                            chip.parentElement.scrollTo({ left: chip.offsetLeft - 16, behavior: 'smooth' });
                        }
                    });
                };

                const startRotation = () => {
                    pauseRotation();
                    if (rotationPaused || reducedMotion || document.hidden || carousel.matches(':hover') || carousel
                        .contains(document.activeElement)) return;

                    rotationTimer = window.setInterval(() => showSlide(activeIndex + 1), 5000);
                };

                carousel.querySelector('[data-course-previous]').addEventListener('click', () => {
                    showSlide(activeIndex - 1);
                    startRotation();
                });
                carousel.querySelector('[data-course-next]').addEventListener('click', () => {
                    showSlide(activeIndex + 1);
                    startRotation();
                });
                rotationToggle.addEventListener('click', () => {
                    rotationPaused = !rotationPaused;
                    rotationToggle.setAttribute('aria-pressed', String(rotationPaused));
                    rotationToggle.setAttribute('aria-label', rotationPaused ?
                        'Resume automatic slide rotation' : 'Pause automatic slide rotation');
                    rotationToggle.textContent = rotationPaused ? '▶' : 'Ⅱ';
                    startRotation();
                });

                categoryChips.forEach((chip) => {
                    chip.addEventListener('click', () => {
                        const target = slides.findIndex((slide) => slide.dataset.bannerCategory === chip.dataset.courseJump);
                        if (target >= 0) {
                            showSlide(target);
                        }
                    });
                });

                let touchStartX = null;
                let touchStartY = null;
                carousel.addEventListener('touchstart', (event) => {
                    touchStartX = event.touches[0].clientX;
                    touchStartY = event.touches[0].clientY;
                    pauseRotation();
                }, { passive: true });
                carousel.addEventListener('touchend', (event) => {
                    if (touchStartX === null) return;
                    const deltaX = event.changedTouches[0].clientX - touchStartX;
                    const deltaY = event.changedTouches[0].clientY - touchStartY;
                    touchStartX = null;
                    if (Math.abs(deltaX) > 40 && Math.abs(deltaX) > Math.abs(deltaY)) {
                        showSlide(activeIndex + (deltaX < 0 ? 1 : -1));
                    }
                    startRotation();
                }, { passive: true });

                showSlide(0);
                carousel.addEventListener('mouseenter', pauseRotation);
                carousel.addEventListener('mouseleave', startRotation);
                carousel.addEventListener('focusin', pauseRotation);
                carousel.addEventListener('focusout', (event) => {
                    if (!carousel.contains(event.relatedTarget)) {
                        window.setTimeout(startRotation, 0);
                    }
                });
                document.addEventListener('visibilitychange', startRotation);
                startRotation();
            });

            (() => {
                const modal = document.getElementById('sx-video-modal');
                if (!modal) return;

                const player = modal.querySelector('[data-modal-player]');
                const videoName = modal.querySelector('[data-modal-video-name]');
                const card = modal.querySelector('.sx-modal-card');
                const isGuest = !player;
                let lastTrigger = null;

                const renderPlayer = (trigger) => {
                    player.replaceChildren();
                    const { videoEmbed, videoFile, videoLink } = trigger.dataset;

                    if (videoEmbed) {
                        const frame = document.createElement('iframe');
                        frame.src = videoEmbed;
                        frame.title = trigger.dataset.videoTitle;
                        frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
                        frame.allowFullscreen = true;
                        player.append(frame);
                    } else if (videoFile) {
                        const video = document.createElement('video');
                        video.src = videoFile;
                        video.controls = true;
                        video.autoplay = true;
                        video.playsInline = true;
                        player.append(video);
                    } else {
                        const message = document.createElement('div');
                        message.className = 'sx-modal-soon';
                        if (videoLink) {
                            const link = document.createElement('a');
                            link.href = videoLink;
                            link.target = '_blank';
                            link.rel = 'noopener';
                            link.className = 'sx-btn-blue';
                            link.textContent = 'Open video ↗';
                            message.append(link);
                        } else {
                            message.textContent = '🎬 This video will be available soon.';
                        }
                        player.append(message);
                    }
                };

                const openModal = (trigger) => {
                    lastTrigger = trigger;
                    videoName.textContent = isGuest ?
                        `To watch “${trigger.dataset.videoTitle}”, please register first.` :
                        trigger.dataset.videoTitle;
                    if (!isGuest) renderPlayer(trigger);
                    modal.hidden = false;
                    document.body.classList.add('sx-modal-open');
                    card.focus();
                };

                const closeModal = () => {
                    if (modal.hidden) return;
                    modal.hidden = true;
                    if (player) player.replaceChildren();
                    document.body.classList.remove('sx-modal-open');
                    lastTrigger?.focus();
                };

                document.querySelectorAll('[data-video-card]').forEach((trigger) => {
                    trigger.addEventListener('click', () => openModal(trigger));
                });
                modal.querySelectorAll('[data-modal-close]').forEach((button) => {
                    button.addEventListener('click', closeModal);
                });
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') closeModal();
                });
            })();

            function refreshCaptcha() {
                const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                let captcha = '';
                for (let i = 0; i < 4; i++) {
                    if (i > 0) captcha += ' ';
                    captcha += chars.charAt(Math.floor(Math.random() * chars.length));
                }
                document.getElementById('sx-captcha-text').textContent = captcha;
            }
        </script>
    @endpush
@endsection
