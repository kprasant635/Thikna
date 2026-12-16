<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseVideo;
use App\Models\User;
use App\Services\LearningService;
use App\Services\SubscriptionPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function __construct(
        protected LearningService $learningService
    ) {}

    /**
     * Learning Dashboard listing user's selected courses, video counts, progress bars, certificate status, and benefits.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $learningData = $this->learningService->getUserCourses($user);

        $pendingEnrollments = $user->courseEnrollments()
            ->with(['course.product', 'video'])
            ->whereNotIn('course_id', $learningData['courses']->pluck('id'))
            ->latest()
            ->get();

        return view('pages.courses.index', array_merge([
            'user' => $user,
            'pendingEnrollments' => $pendingEnrollments,
            'pricing' => SubscriptionPaymentService::getPricingBreakdown(),
        ], $learningData));
    }

    /**
     * "Explore SKOPX Courses": category boxes and every active course, optionally filtered by category.
     */
    public function catalog(Request $request): View
    {
        $courses = Course::query()
            ->where('is_active', true)
            ->with(['product', 'activeVideos'])
            ->orderBy('title')
            ->get();

        $coursesByCategory = $courses->groupBy(fn (Course $course) => $course->categoryMeta()['name']);

        $categories = collect(config('skopx.course_categories'))
            ->map(fn (array $category) => $category + ['count' => $coursesByCategory->get($category['name'], collect())->count()]);

        $selectedCategory = $categories->firstWhere('name', $request->query('category'));

        $ownedProductIds = $request->user()
            ? $this->learningService->ownedProductIds($request->user())
            : [];

        return view('pages.courses.catalog', [
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'courses' => $selectedCategory ? $coursesByCategory->get($selectedCategory['name'], collect()) : $courses,
            'ownedProductIds' => $ownedProductIds,
            'pricing' => SubscriptionPaymentService::getPricingBreakdown(),
        ]);
    }

    /**
     * Public course page: video list, fee, and the next step for guests, unpaid members and paid members.
     */
    public function preview(Request $request, Course $course): View
    {
        abort_unless($course->is_active, 404);

        $course->load(['product', 'activeVideos']);
        $user = $request->user();
        $hasAccess = $user && $this->learningService->isCourseAccessAllowed($user, $course);

        if ($user && ($intent = $request->session()->get('course_intent')) && $intent['course_id'] === $course->id) {
            $request->session()->forget('course_intent');
            $this->recordEnrollment($user, $course, $intent['video_id']);
        }

        $enrollment = $user?->courseEnrollments()->where('course_id', $course->id)->with('video')->first();

        return view('pages.courses.preview', [
            'course' => $course,
            'videos' => $course->activeVideos,
            'user' => $user,
            'hasAccess' => $hasAccess,
            'enrollment' => $enrollment,
            'pricing' => SubscriptionPaymentService::getPricingBreakdown(),
        ]);
    }

    /**
     * Register the member for a course (and the video they picked), then continue to payment or the player.
     */
    public function enroll(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->is_active, 404);

        $validated = $request->validate([
            'video_id' => ['nullable', 'integer'],
        ]);

        $user = $request->user();
        $video = $this->recordEnrollment($user, $course, $validated['video_id'] ?? null);

        if ($this->learningService->isCourseAccessAllowed($user, $course)) {
            return redirect()->route('courses.show', array_filter([$course, 'video' => $video?->id]));
        }

        return redirect()->route('subscription.show', ['course' => $course->id])
            ->with('success', "Complete the payment to unlock \"{$course->title}\".");
    }

    /**
     * Guests picking a course are sent to registration and brought back to that course afterwards.
     */
    public function registerToEnroll(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->is_active, 404);

        $videoId = $request->integer('video') ?: null;

        $request->session()->put('course_intent', ['course_id' => $course->id, 'video_id' => $videoId]);
        $request->session()->put('url.intended', route('courses.preview', $course));

        return redirect()->route($request->query('mode') === 'login' ? 'login' : 'register');
    }

    /**
     * Short-video learning player interface for a specific course.
     */
    public function show(Request $request, Course $course): View|RedirectResponse
    {
        $user = $request->user();

        if (! $this->learningService->isCourseAccessAllowed($user, $course)) {
            return redirect()->route('courses.preview', $course)
                ->with('warning', 'This course is locked. Complete the payment to unlock its videos.');
        }

        $learningData = $this->learningService->getUserCourses($user);

        $courseData = $learningData['courses']->firstWhere('id', $course->id) ?? $course;
        $videos = $course->activeVideos;

        // Fetch user progress for each video
        $videoProgresses = $user->videoProgress()
            ->where('course_id', $course->id)
            ->get()
            ->keyBy('video_id');

        foreach ($videos as $video) {
            $video->user_progress = $videoProgresses->get($video->id);
        }

        $selectedVideo = $videos->firstWhere('id', $request->integer('video')) ?? $videos->first();

        return view('pages.courses.show', [
            'user' => $user,
            'course' => $courseData,
            'videos' => $videos,
            'selectedVideo' => $selectedVideo,
            'learningData' => $learningData,
        ]);
    }

    /**
     * Update video watch progress via AJAX and evaluate completion thresholds.
     */
    public function updateVideoProgress(Request $request, Course $course, CourseVideo $video): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'watch_time_seconds' => ['required', 'integer', 'min:0'],
            'percentage_watched' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        try {
            $result = $this->learningService->updateVideoProgress(
                $user,
                $course,
                $video,
                (int) $validated['watch_time_seconds'],
                (float) $validated['percentage_watched']
            );

            return response()->json(array_merge([
                'success' => true,
                'message' => 'Progress updated.',
            ], $result));
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 403);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Failed to save progress.',
            ], 500);
        }
    }

    private function recordEnrollment(User $user, Course $course, ?int $videoId): ?CourseVideo
    {
        $video = $videoId ? $course->activeVideos()->whereKey($videoId)->first() : null;

        $enrollment = CourseEnrollment::firstOrNew(['user_id' => $user->id, 'course_id' => $course->id]);

        if ($video || ! $enrollment->exists) {
            $enrollment->course_video_id = $video?->id ?? $enrollment->course_video_id;
            $enrollment->save();
        }

        return $video;
    }
}
