@extends('layouts.admin')

@section('title', 'Company Videos — SKOP-X Admin')
@section('breadcrumb', 'Settings / Company Videos')

@section('content')

    <div style="margin-bottom: 24px;">
        <h1 style="font-family: 'Poppins', sans-serif; font-size: 24px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 10px;">
            <span>🎬</span>
            <span>Homepage Company Videos</span>
        </h1>
        <p style="color: #64748b; font-size: 14px; margin-top: 4px;">
            Update the video link (YouTube, Vimeo or .mp4) and thumbnail for each category. Visitors must register before they can watch.
        </p>
    </div>

    @if (session('success'))
        <div style="background: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 12px 18px; border-radius: 10px; margin-bottom: 20px; font-size: 13.5px; display: flex; align-items: center; gap: 10px;">
            <span>✓</span>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    <div class="video-admin-grid">
        @foreach ($videos as $video)
            <div class="video-admin-card {{ $video->is_active ? '' : 'is-hidden' }}">
                <div class="video-admin-thumb">
                    @if ($video->thumbnailUrl())
                        <img src="{{ $video->thumbnailUrl() }}" alt="">
                    @else
                        <span class="video-admin-icon">{{ $video->icon }}</span>
                    @endif
                    <span class="video-admin-order">#{{ $video->order }}</span>
                </div>
                <div class="video-admin-body">
                    <h3>{{ $video->title }}</h3>
                    <p>{{ $video->description }}</p>
                    <div class="video-admin-status">
                        @if ($video->video_url)
                            <span class="badge badge-ok">Video link set</span>
                        @else
                            <span class="badge badge-warn">No video link yet</span>
                        @endif
                        @unless ($video->is_active)
                            <span class="badge badge-off">Hidden</span>
                        @endunless
                    </div>
                    <a href="{{ route('admin.videos.edit', $video) }}" class="video-admin-edit">✏️ Edit video</a>
                </div>
            </div>
        @endforeach
    </div>

@endsection

@push('styles')
    <style>
        .video-admin-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 18px; }
        .video-admin-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.05); display: flex; flex-direction: column; }
        .video-admin-card.is-hidden { opacity: .6; }
        .video-admin-thumb { position: relative; aspect-ratio: 16 / 9; background: linear-gradient(135deg, #1e3a8a, #2563eb); display: flex; align-items: center; justify-content: center; }
        .video-admin-thumb img { width: 100%; height: 100%; object-fit: cover; }
        .video-admin-icon { font-size: 40px; }
        .video-admin-order { position: absolute; top: 8px; left: 8px; background: rgba(15,23,42,.75); color: #fff; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; }
        .video-admin-body { padding: 14px 16px 16px; display: flex; flex-direction: column; gap: 8px; flex: 1; }
        .video-admin-body h3 { font-size: 14.5px; font-weight: 700; color: #0f172a; margin: 0; }
        .video-admin-body p { font-size: 12.5px; color: #64748b; margin: 0; }
        .video-admin-status { display: flex; gap: 6px; flex-wrap: wrap; }
        .badge { font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 999px; }
        .badge-ok { background: #dcfce7; color: #166534; }
        .badge-warn { background: #fef3c7; color: #92400e; }
        .badge-off { background: #f1f5f9; color: #475569; }
        .video-admin-edit { margin-top: auto; align-self: flex-start; background: #eff6ff; color: #1d4ed8; font-size: 13px; font-weight: 600; padding: 7px 14px; border-radius: 8px; text-decoration: none; }
        .video-admin-edit:hover { background: #dbeafe; }
    </style>
@endpush
