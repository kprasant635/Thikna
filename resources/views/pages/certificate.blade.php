@extends('layouts.app')

@section('title', 'Official Certificate — SkopX')

@php
    $courseTitle = is_array($certificate->payload['courses'] ?? null)
        ? implode(', ', $certificate->payload['courses'])
        : 'Selected Subscription Masterclasses';
    $courseSizeClass = match (true) {
        mb_strlen($courseTitle) > 90 => 'is-long',
        mb_strlen($courseTitle) > 42 => 'is-medium',
        default => '',
    };
    $nameSizeClass = mb_strlen($user->name) > 26 ? 'is-long' : '';

    $sealEdgePoints = collect(range(0, 71))->map(function (int $step): string {
        $angle = deg2rad($step * 5);
        $radius = $step % 3 === 0 ? 127 : 120;

        return round(128 + $radius * cos($angle), 2).','.round(128 + $radius * sin($angle), 2);
    })->implode(' ');
@endphp

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700&family=Montserrat:wght@400;500&family=Source+Sans+3:wght@400;600;700&family=Source+Serif+4:wght@700&display=swap" rel="stylesheet">
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }

        .cert-page-wrapper {
            max-width: 1120px;
            margin: 30px auto 60px;
            padding: 0 20px;
        }

        .cert-actions-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 24px;
            padding: 16px 24px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .04);
        }

        /* The artwork is laid out on a fixed 1536 x 1024 canvas and scaled to fit. */
        .certificate-card {
            position: relative;
            width: 100%;
            aspect-ratio: 3 / 2;
            overflow: hidden;
            box-shadow: 0 20px 50px rgba(0, 0, 0, .15);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .certificate-inner {
            position: absolute;
            top: 0;
            left: 0;
            width: 1536px;
            height: 1024px;
            overflow: hidden;
            transform-origin: top left;
            font-family: 'Source Sans 3', sans-serif;
            color: #2e241b;
            background: radial-gradient(ellipse at 50% 45%, #fefaf1 0%, #fbf5e7 65%, #f7eedb 100%);
        }

        .cert-frame {
            position: absolute;
            border: 2px solid #b8935a;
            pointer-events: none;
        }

        .cert-frame.outer {
            inset: 26px;
            border-width: 3px;
        }

        .cert-frame.inner {
            inset: 36px;
            border-width: 1px;
        }

        .cert-corner {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            pointer-events: none;
        }

        .cert-watermark {
            position: absolute;
            top: 330px;
            left: 375px;
            width: 880px;
            opacity: .11;
            clip-path: inset(0 0 14% 0);
            filter: grayscale(1) sepia(1) saturate(1.6) brightness(1.5);
        }

        .cert-logo {
            position: absolute;
            top: 40px;
            left: 132px;
            width: 462px;
        }

        .cert-tagline {
            position: absolute;
            top: 74px;
            left: 1035px;
            width: 400px;
            text-align: center;
            font-family: 'Montserrat', sans-serif;
            font-size: 28px;
            line-height: 37px;
            letter-spacing: 4px;
            color: #3d2c1d;
        }

        .cert-tagline-rule {
            position: absolute;
            top: 156px;
            left: 1175px;
            width: 240px;
            height: 2px;
            background: linear-gradient(90deg, #b8935a 0 50%, transparent 50% 54%, #b8935a 54% 100%);
        }

        .cert-text {
            position: absolute;
            left: 368px;
            width: 800px;
            text-align: center;
            transform: translateY(-50%);
        }

        .cert-title {
            top: 250px;
            font-family: 'Cinzel', Georgia, serif;
            font-size: 94px;
            font-weight: 700;
            line-height: 1;
            letter-spacing: 7px;
            color: #4a2f19;
        }

        .cert-subtitle {
            top: 320px;
            font-family: 'Montserrat', sans-serif;
            font-size: 33px;
            line-height: 1;
            letter-spacing: 10px;
            color: #3d2c1d;
        }

        .cert-subtitle-rule {
            position: absolute;
            top: 319px;
            width: 110px;
            height: 2px;
            background: #9c8058;
        }

        .cert-body-line {
            font-size: 27px;
            line-height: 1.3;
            color: #2e241b;
        }

        .cert-name {
            top: 450px;
            left: 448px;
            width: 640px;
            font-family: 'Source Serif 4', Georgia, serif;
            font-size: 56px;
            font-weight: 700;
            line-height: 1.1;
            color: #452c17;
        }

        .cert-name.is-long {
            font-size: 40px;
        }

        .cert-name-rule {
            position: absolute;
            top: 490px;
            left: 448px;
            width: 640px;
            height: 2px;
            background: #8c7355;
        }

        .cert-course {
            top: 574px;
            font-family: 'Source Serif 4', Georgia, serif;
            font-size: 36px;
            font-weight: 700;
            line-height: 1.1;
            color: #452c17;
        }

        .cert-course.is-medium {
            font-size: 25px;
        }

        .cert-course.is-long {
            font-size: 18px;
        }

        .cert-registration strong {
            font-weight: 600;
            letter-spacing: .5px;
        }

        .cert-photo {
            position: absolute;
            top: 262px;
            left: 73px;
            width: 278px;
            height: 382px;
            box-sizing: border-box;
            overflow: hidden;
            border: 4px solid #b08d57;
            background: #e8e6e1;
        }

        .cert-photo img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .cert-photo-initials {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            font-family: 'Source Serif 4', Georgia, serif;
            font-size: 96px;
            font-weight: 700;
            color: #8a6a3f;
        }

        .cert-seal {
            position: absolute;
            top: 199px;
            left: 1226px;
            width: 256px;
            height: 256px;
        }

        .cert-date {
            position: absolute;
            top: 778px;
            left: 120px;
            width: 240px;
            text-align: center;
        }

        .cert-date-value {
            padding-bottom: 4px;
            font-size: 23px;
            line-height: 32px;
            border-bottom: 1px solid #5f4931;
        }

        .cert-date-label {
            margin-top: 5px;
            font-size: 20px;
        }

        .cert-signature {
            position: absolute;
            top: 735px;
            left: 644px;
            width: 248px;
            text-align: center;
        }

        .cert-signature-image {
            display: block;
            width: 200px;
            height: 84px;
            margin: 0 auto;
            object-fit: contain;
        }

        .cert-signature-role {
            padding-top: 6px;
            font-size: 22px;
            line-height: 28px;
            border-top: 1px solid #3f3226;
        }

        .cert-signature-name {
            font-size: 27px;
            line-height: 32px;
            font-weight: 700;
        }

        .cert-qr {
            position: absolute;
            top: 697px;
            left: 1269px;
            width: 146px;
            text-align: center;
        }

        .cert-qr img {
            display: block;
            width: 146px;
            height: 146px;
            background: #fff;
        }

        .cert-qr-label {
            margin-top: 2px;
            font-size: 19px;
            white-space: nowrap;
        }

        .cert-values {
            position: absolute;
            top: 900px;
            left: 318px;
            display: flex;
            align-items: center;
            height: 46px;
            font-family: 'Montserrat', sans-serif;
            font-size: 18px;
            letter-spacing: 1.5px;
            color: #5c4630;
        }

        .cert-value {
            display: flex;
            align-items: center;
            gap: 18px;
            padding: 0 22px 0 0;
        }

        .cert-value + .cert-value {
            padding-left: 34px;
            border-left: 2px solid #9c8058;
            height: 32px;
        }

        .cert-value svg {
            width: 44px;
            height: 40px;
            fill: #6a4a26;
        }

        .cert-motto {
            position: absolute;
            top: 958px;
            left: 368px;
            width: 800px;
            text-align: center;
            font-family: 'Montserrat', sans-serif;
            font-size: 17px;
            letter-spacing: 3px;
            color: #5c4630;
        }

        @media print {
            body * {
                visibility: hidden;
            }

            html,
            body {
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
            }

            .certificate-card,
            .certificate-card * {
                visibility: visible;
            }

            .certificate-card {
                position: fixed;
                top: 6mm;
                left: 0;
                width: 297mm;
                height: 198mm;
                box-shadow: none;
            }

            /* 297mm is 1122.5 CSS pixels: 1122.5 / 1536 */
            .certificate-inner {
                transform: scale(.7308) !important;
            }
        }
    </style>
@endpush

@section('content')
    <div class="cert-page-wrapper">
        <div class="cert-actions-bar">
            <div>
                <span style="font-weight:700;font-size:16px;color:var(--ink);">Official SkopX Certificate</span>
                <span style="font-size:13px;color:var(--ink-soft);margin-left:10px;">ID: {{ $certificate->certificate_number }}</span>
            </div>

            <div style="display:flex;gap:10px;">
                <button type="button" onclick="window.print()" class="btn btn-outline"
                    style="padding:9px 18px;font-size:13.5px;border-radius:6px;">
                    🖨️ Print Certificate
                </button>
                <a href="{{ route('benefits.index') }}" class="btn btn-primary"
                    style="padding:9px 18px;font-size:13.5px;border-radius:6px;">
                    Explore Member Benefits →
                </a>
            </div>
        </div>

        <div class="certificate-card" id="certificateCard" role="img" aria-label="Certificate of Completion">
            <div class="certificate-inner" id="certificateInner">
                <img src="{{ asset('images/skopx-logo.png') }}" alt="" class="cert-watermark">

                <svg class="cert-corner" viewBox="0 0 1536 1024" aria-hidden="true">
                    <defs>
                        <linearGradient id="certGold" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0" stop-color="#e8cf9f" />
                            <stop offset=".5" stop-color="#c49a5e" />
                            <stop offset="1" stop-color="#9c7338" />
                        </linearGradient>
                        <linearGradient id="certBrown" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0" stop-color="#7a5128" />
                            <stop offset="1" stop-color="#4f3216" />
                        </linearGradient>
                    </defs>
                    <polygon points="0,0 190,0 0,205" fill="url(#certGold)" />
                    <polygon points="0,0 132,0 0,134" fill="url(#certBrown)" />
                    <polygon points="0,0 62,0 0,62" fill="url(#certGold)" />
                    <polygon points="1536,772 1536,1024 1300,1024" fill="url(#certGold)" />
                    <polygon points="1536,812 1536,1024 1340,1024" fill="#f6edda" />
                    <polygon points="1536,838 1536,1024 1366,1024" fill="url(#certGold)" />
                    <polygon points="1536,880 1536,1024 1408,1024" fill="url(#certBrown)" />
                    <polygon points="1536,962 1536,1024 1476,1024" fill="url(#certGold)" />
                </svg>

                <div class="cert-frame outer"></div>
                <div class="cert-frame inner"></div>

                <img src="{{ asset('images/skopx-logo.png') }}" alt="SKOP-X Logo" class="cert-logo">

                <div class="cert-tagline">SKILL TODAY<br>BETTER TOMORROW</div>
                <div class="cert-tagline-rule"></div>

                <div class="cert-text cert-title">CERTIFICATE</div>
                <div class="cert-text cert-subtitle">OF COMPLETION</div>
                <div class="cert-subtitle-rule" style="left:425px;"></div>
                <div class="cert-subtitle-rule" style="left:997px;"></div>

                <div class="cert-photo">
                    @if ($user->profilePhotoUrl())
                        <img src="{{ $user->profilePhotoUrl() }}" alt="{{ $user->name }}">
                    @else
                        <div class="cert-photo-initials">{{ $user->initials() }}</div>
                    @endif
                </div>

                <svg class="cert-seal" viewBox="0 0 256 256" aria-label="SKOP-X Seal">
                    <defs>
                        <linearGradient id="sealGold" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0" stop-color="#f0d9ab" />
                            <stop offset=".45" stop-color="#c0935a" />
                            <stop offset="1" stop-color="#8f6a35" />
                        </linearGradient>
                    </defs>
                    <polygon points="{{ $sealEdgePoints }}" fill="url(#sealGold)" stroke-linejoin="round" />
                    <circle cx="128" cy="128" r="104" fill="#4a2f19" />
                    <circle cx="128" cy="128" r="97" fill="none" stroke="#d2ab6f" stroke-width="2" />
                    @foreach (range(0, 8) as $leaf)
                        <ellipse cx="{{ round(128 - 84 * cos(deg2rad(-52 + $leaf * 14)), 1) }}" cy="{{ round(128 - 84 * sin(deg2rad(-52 + $leaf * 14)), 1) }}"
                            rx="3" ry="7" fill="#d2ab6f" transform="rotate({{ -52 + $leaf * 14 + 20 }} {{ round(128 - 84 * cos(deg2rad(-52 + $leaf * 14)), 1) }} {{ round(128 - 84 * sin(deg2rad(-52 + $leaf * 14)), 1) }})" />
                        <ellipse cx="{{ round(128 + 84 * cos(deg2rad(-52 + $leaf * 14)), 1) }}" cy="{{ round(128 - 84 * sin(deg2rad(-52 + $leaf * 14)), 1) }}"
                            rx="3" ry="7" fill="#d2ab6f" transform="rotate({{ 52 - $leaf * 14 - 20 }} {{ round(128 + 84 * cos(deg2rad(-52 + $leaf * 14)), 1) }} {{ round(128 - 84 * sin(deg2rad(-52 + $leaf * 14)), 1) }})" />
                    @endforeach
                    <g text-anchor="middle" font-family="'Source Sans 3', sans-serif" fill="#e3c48f">
                        <text x="128" y="94" font-size="30" font-weight="700">SKOP-X</text>
                        <text x="128" y="122" font-size="15.5" letter-spacing=".5">PEOPLE</text>
                        <text x="128" y="141" font-size="15.5" letter-spacing=".5">SKILLS</text>
                        <text x="128" y="160" font-size="14.5" letter-spacing=".3">OPPORTUNITIES</text>
                        <text x="128" y="179" font-size="15.5" letter-spacing=".5">PROGRESS</text>
                        <text x="128" y="211" font-size="15" letter-spacing="3">★★★</text>
                    </g>
                </svg>

                <div class="cert-text cert-body-line" style="top:384px;">This is to certify that</div>
                <div class="cert-text cert-name {{ $nameSizeClass }}">{{ $user->name }}</div>
                <div class="cert-name-rule"></div>
                <div class="cert-text cert-body-line" style="top:525px;">has successfully completed the course</div>
                <div class="cert-text cert-course {{ $courseSizeClass }}">{{ $courseTitle }}</div>
                <div class="cert-text cert-body-line cert-registration" style="top:620px;">
                    Registration No.: <strong>{{ $certificate->certificate_number }}</strong>
                </div>
                <div class="cert-text cert-body-line" style="top:683px;">
                    We appreciate your commitment to learning<br>
                    and your effort towards skill development.
                </div>

                <div class="cert-date">
                    <div class="cert-date-value">{{ $certificate->issued_at->format('d F Y') }}</div>
                    <div class="cert-date-label">Date of Issue</div>
                </div>

                <div class="cert-signature">
                    @if (file_exists(public_path('images/skopx-signature.png')))
                        <img src="{{ asset('images/skopx-signature.png') }}" alt="Authorized Signature" class="cert-signature-image">
                    @else
                        <svg class="cert-signature-image" viewBox="0 0 200 84" aria-hidden="true">
                            <path d="M22 78 C44 58 66 26 86 10 C92 6 90 20 78 36 C70 46 56 56 62 58 C78 58 92 36 104 34 C108 34 100 52 106 52 C114 50 118 38 124 38 C128 40 122 52 128 52 C134 50 140 36 146 34 C150 14 152 6 156 8 C160 12 150 40 154 50 C160 54 182 46 196 38"
                                fill="none" stroke="#14306e" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    @endif
                    <div class="cert-signature-role">Authorized Signatory</div>
                    <div class="cert-signature-name">SKOP-X</div>
                </div>

                <div class="cert-qr">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=292x292&amp;qzone=1&amp;ecc=M&amp;data={{ urlencode(route('certificate.verify', $certificate)) }}"
                        alt="Scan to verify this certificate">
                    <div class="cert-qr-label">Scan to Verify</div>
                </div>

                <div class="cert-values">
                    <div class="cert-value">
                        <svg viewBox="0 0 44 40" aria-hidden="true"><path d="M22 5 1 15l21 10 17-8v12h3V15.500zM10 23v8c0 3 6 6 12 6s12-3 12-6v-8l-12 6z" /></svg>
                        LEARN
                    </div>
                    <div class="cert-value">
                        <svg viewBox="0 0 44 40" aria-hidden="true"><path d="M4 27h7v11H4zM15 21h7v17h-7zM26 15h7v23h-7zM37 9h6v29h-6zM3 19 16 9l7 4L36 3l-2-2h9v9l-3-3-16 12-7-4-12 8z" /></svg>
                        GROW
                    </div>
                    <div class="cert-value">
                        <svg viewBox="0 0 44 40" aria-hidden="true"><circle cx="22" cy="11" r="7" /><circle cx="8" cy="15" r="5" /><circle cx="36" cy="15" r="5" /><path d="M10 34c0-9 5-14 12-14s12 5 12 14zM0 32c0-7 3-11 8-11 1 0 2 0 3 1-3 3-4 6-4 10zM44 32c0-7-3-11-8-11-1 0-2 0-3 1 3 3 4 6 4 10z" /></svg>
                        ACHIEVE
                    </div>
                    <div class="cert-value">
                        <svg viewBox="0 0 44 40" aria-hidden="true"><path fill-rule="evenodd" d="M22 1a19 19 0 1 0 0 38 19 19 0 0 0 0-38zm-2 3v8h-7c1-4 4-7 7-8zm4 0c3 1 6 4 7 8h-7zM9 12H6c2-3 4-5 7-6-2 2-3 4-4 6zm29 0h-3c-1-2-2-4-4-6 3 1 5 3 7 6zM5 16h7v8H5zm11 0h12v8H16zm16 0h7v8h-7zM6 28h3c1 2 2 4 4 6-3-1-5-3-7-6zm7 0h7v8c-3-1-6-4-7-8zm11 0h7c-1 4-4 7-7 8zm11 0h3c-2 3-4 5-7 6 2-2 3-4 4-6z" /></svg>
                        TOGETHER
                    </div>
                </div>

                <div class="cert-motto">BUILDING A BRIGHTER TOMORROW</div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function() {
            const card = document.getElementById('certificateCard');
            const inner = document.getElementById('certificateInner');
            const scaleCertificate = () => {
                inner.style.transform = `scale(${card.clientWidth / 1536})`;
            };

            scaleCertificate();
            new ResizeObserver(scaleCertificate).observe(card);
        })();
    </script>
@endpush
