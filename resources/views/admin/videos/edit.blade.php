@extends('layouts.admin')

@section('title', 'Edit Company Video — SKOP-X Admin')
@section('breadcrumb', 'Company Videos / Edit')

@section('content')

    <div style="max-width: 780px; margin: 0 auto;">

        <div style="margin-bottom: 24px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
            <div>
                <h1 style="font-family: 'Poppins', sans-serif; font-size: 22px; font-weight: 700; color: #0f172a;">
                    {{ $video->icon }} Edit Company Video
                </h1>
                <p style="color: #64748b; font-size: 13.5px; margin-top: 3px;">
                    Paste a YouTube, Vimeo or direct .mp4 link and upload a thumbnail.
                </p>
            </div>

            <a href="{{ route('admin.videos.index') }}" style="color: #64748b; text-decoration: none; font-size: 13.5px; font-weight: 600;">
                ← Back to Videos
            </a>
        </div>

        @if ($errors->any())
            <div style="background: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; padding: 12px 18px; border-radius: 10px; margin-bottom: 20px; font-size: 13px;">
                <strong>Please correct the following errors:</strong>
                <ul style="margin-left: 20px; margin-top: 6px;">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="form-container-card">
            <form method="POST" action="{{ route('admin.videos.update', $video) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="form-field">
                    <label for="title" class="field-label">Video Title <span style="color: #ef4444;">*</span></label>
                    <input type="text" id="title" name="title" class="form-input" value="{{ old('title', $video->title) }}" required>
                </div>

                <div class="form-field">
                    <label for="description" class="field-label">Short Description</label>
                    <input type="text" id="description" name="description" class="form-input" maxlength="255"
                        value="{{ old('description', $video->description) }}">
                </div>

                <div class="form-field">
                    <label for="video_url" class="field-label">Video Link</label>
                    <input type="url" id="video_url" name="video_url" class="form-input"
                        value="{{ old('video_url', $video->video_url) }}" placeholder="https://www.youtube.com/watch?v=...">
                    <div class="field-hint">YouTube (watch, youtu.be or Shorts), Vimeo, or a direct .mp4 / .webm link. Leave empty to show “coming soon”.</div>
                </div>

                <div class="form-field">
                    <label class="field-label">Thumbnail</label>
                    @if ($video->thumbnailUrl())
                        <div style="margin-bottom: 10px; max-width: 320px;">
                            <img src="{{ $video->thumbnailUrl() }}" alt="Current thumbnail" style="width: 100%; aspect-ratio: 16/9; object-fit: cover; border-radius: 8px; border: 1px solid #e2e8f0;">
                            @unless ($video->thumbnail)
                                <div class="field-hint">Using the YouTube thumbnail automatically.</div>
                            @endunless
                        </div>
                    @endif
                    <input type="file" name="thumbnail" accept="image/*" class="form-input" style="padding: 7px 10px;">
                    <div class="field-hint">16:9 image recommended (e.g. 1280×720), up to 5MB.</div>
                    @if ($video->thumbnail)
                        <label style="display: flex; align-items: center; gap: 8px; margin-top: 8px; font-size: 13px; color: #475569;">
                            <input type="checkbox" name="remove_thumbnail" value="1"> Remove uploaded thumbnail
                        </label>
                    @endif
                </div>

                <div style="display: flex; gap: 20px; align-items: flex-end; flex-wrap: wrap;">
                    <div class="form-field" style="margin-bottom: 0; max-width: 160px;">
                        <label for="order" class="field-label">Display Order</label>
                        <input type="number" id="order" name="order" class="form-input" min="0" value="{{ old('order', $video->order) }}">
                    </div>
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13.5px; font-weight: 600; color: #1e293b; padding-bottom: 10px;">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $video->is_active)) style="width: 18px; height: 18px; accent-color: #2563eb;">
                        Show on homepage
                    </label>
                </div>

                <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 28px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
                    <a href="{{ route('admin.videos.index') }}" class="btn-cancel">Cancel</a>
                    <button type="submit" class="btn-submit-slide">💾 Save Video</button>
                </div>
            </form>
        </div>
    </div>

@endsection

@push('styles')
    <style>
        .form-container-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 28px; box-shadow: 0 1px 3px rgba(0,0,0,.05); }
        .form-field { margin-bottom: 20px; }
        .field-label { display: block; font-size: 13px; font-weight: 600; color: #1e293b; margin-bottom: 7px; }
        .form-input { width: 100%; border: 1.5px solid #cbd5e1; border-radius: 9px; padding: 10px 14px; font-size: 13.5px; color: #0f172a; font-family: inherit; outline: none; }
        .form-input:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,.12); }
        .field-hint { color: #64748b; font-size: 12px; margin-top: 5px; }
        .btn-submit-slide { background: linear-gradient(135deg, #2563eb, #1d4ed8); border: none; color: #fff; font-size: 13.5px; font-weight: 600; padding: 10px 20px; border-radius: 8px; cursor: pointer; }
        .btn-cancel { background: #f1f5f9; border: 1px solid #cbd5e1; color: #475569; font-size: 13px; font-weight: 600; padding: 9px 18px; border-radius: 8px; text-decoration: none; }
        @media (max-width: 640px) { .form-container-card { padding: 18px; } }
    </style>
@endpush
