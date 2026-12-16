<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseEnrollment;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminCourseEnrollmentController extends Controller
{
    /**
     * Course registrations: who picked which course and video, and whether they have paid.
     */
    public function index(Request $request): View
    {
        $enrollments = CourseEnrollment::query()
            ->with([
                'course',
                'video',
                'user.subscriptions' => fn ($query) => $query->where('status', Subscription::STATUS_ACTIVE)->with('products:id'),
            ])
            ->when($request->integer('course'), fn ($query, int $courseId) => $query->where('course_id', $courseId))
            ->latest()
            ->paginate(50)
            ->withQueryString();

        $enrollments->getCollection()->each(function (CourseEnrollment $enrollment): void {
            $paidProductIds = $enrollment->user->subscriptions->flatMap->products->pluck('id');
            $enrollment->setAttribute('is_paid', $paidProductIds->contains($enrollment->course->product_id));
        });

        return view('admin.courses.enrollments', compact('enrollments'));
    }
}
