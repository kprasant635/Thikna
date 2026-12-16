<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseVideo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminCourseVideoController extends Controller
{
    public function store(Request $request, Course $course): RedirectResponse
    {
        $course->videos()->create($this->validated($request) + [
            'sort_order' => $request->integer('sort_order') ?: ((int) $course->videos()->max('sort_order') + 1),
        ]);

        return redirect()->route('admin.courses.edit', $course)
            ->with('success', 'Video added to the course.');
    }

    public function update(Request $request, Course $course, CourseVideo $video): RedirectResponse
    {
        abort_unless($video->course_id === $course->id, 404);

        $video->update($this->validated($request) + [
            'sort_order' => $request->integer('sort_order') ?: $video->sort_order,
        ]);

        return redirect()->route('admin.courses.edit', $course)
            ->with('success', "\"{$video->title}\" updated.");
    }

    public function destroy(Course $course, CourseVideo $video): RedirectResponse
    {
        abort_unless($video->course_id === $course->id, 404);

        $video->delete();

        return redirect()->route('admin.courses.edit', $course)
            ->with('success', 'Video removed from the course.');
    }

    /**
     * @return array{title: string, description: ?string, video_url: string, duration_seconds: int, required_watch_percentage: int, is_active: bool}
     */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'video_url' => ['required', 'url:https,http', 'max:500'],
            'duration_minutes' => ['required', 'numeric', 'min:0.1', 'max:600'],
            'required_watch_percentage' => ['nullable', 'integer', 'min:10', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['nullable'],
        ], [
            'video_url.url' => 'Enter a full video link starting with https:// (YouTube or .mp4).',
        ]);

        return [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'video_url' => $validated['video_url'],
            'duration_seconds' => (int) round($validated['duration_minutes'] * 60),
            'required_watch_percentage' => (int) ($validated['required_watch_percentage'] ?? 80),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
