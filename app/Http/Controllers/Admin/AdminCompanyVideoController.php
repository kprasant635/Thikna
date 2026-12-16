<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyVideo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminCompanyVideoController extends Controller
{
    /**
     * List the homepage company videos.
     */
    public function index(): View
    {
        $videos = CompanyVideo::orderBy('order')->orderBy('id')->get();

        return view('admin.videos.index', compact('videos'));
    }

    /**
     * Show the form for editing a company video.
     */
    public function edit(CompanyVideo $video): View
    {
        return view('admin.videos.edit', compact('video'));
    }

    /**
     * Update a company video's details, URL and thumbnail.
     */
    public function update(Request $request, CompanyVideo $video): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'video_url' => ['nullable', 'url:https,http', 'max:500'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'remove_thumbnail' => ['nullable', 'boolean'],
            'order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable'],
        ], [
            'video_url.url' => 'Please enter a full video link starting with https:// (YouTube, Vimeo or an .mp4 file).',
        ]);

        $data = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'video_url' => $validated['video_url'] ?? null,
            'order' => (int) ($validated['order'] ?? $video->order),
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->hasFile('thumbnail') || $request->boolean('remove_thumbnail')) {
            $this->deleteUploadedThumbnail($video);
            $data['thumbnail'] = $request->file('thumbnail')?->store('company-videos', 'public');
        }

        $video->update($data);

        return redirect()->route('admin.videos.index')
            ->with('success', "\"{$video->title}\" video updated successfully.");
    }

    /**
     * Delete an uploaded thumbnail, keeping bundled images and remote URLs.
     */
    private function deleteUploadedThumbnail(CompanyVideo $video): void
    {
        if (empty($video->thumbnail) || str_starts_with($video->thumbnail, 'images/') || str_starts_with($video->thumbnail, 'http')) {
            return;
        }

        Storage::disk('public')->delete($video->thumbnail);
    }
}
