<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminCourseController extends Controller
{
    /**
     * List every certified course with its category, videos and registrations.
     */
    public function index(): View
    {
        $courses = Course::query()
            ->with('product')
            ->withCount(['videos', 'enrollments'])
            ->orderBy('title')
            ->get();

        return view('admin.courses.index', compact('courses'));
    }

    public function create(): View
    {
        return view('admin.courses.create', ['course' => new Course]);
    }

    /**
     * Create a course together with the product members select at checkout.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCourse($request);

        $course = DB::transaction(function () use ($request, $validated) {
            $product = Product::create([
                'name' => $validated['name'],
                'category' => $validated['category'],
                'icon' => $validated['icon'],
                'is_active' => $request->boolean('is_active'),
            ]);

            return Course::create([
                'product_id' => $product->id,
                'title' => $validated['title'],
                'slug' => $this->uniqueSlug($validated['title']),
                'description' => $validated['description'] ?? null,
                'thumbnail' => $request->file('image')?->store('courses', 'public'),
                'is_active' => $request->boolean('is_active'),
            ]);
        });

        return redirect()->route('admin.courses.edit', $course)
            ->with('success', 'Course created. Add its videos below.');
    }

    public function edit(Course $course): View
    {
        $course->load(['product', 'videos']);

        return view('admin.courses.edit', compact('course'));
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $validated = $this->validateCourse($request);

        DB::transaction(function () use ($request, $validated, $course) {
            $course->product->update([
                'name' => $validated['name'],
                'category' => $validated['category'],
                'icon' => $validated['icon'],
                'is_active' => $request->boolean('is_active'),
            ]);

            $data = [
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ];

            if ($request->hasFile('image')) {
                if ($course->thumbnail && ! str_starts_with($course->thumbnail, 'http')) {
                    Storage::disk('public')->delete($course->thumbnail);
                }

                $data['thumbnail'] = $request->file('image')->store('courses', 'public');
            }

            $course->update($data);
        });

        return redirect()->route('admin.courses.edit', $course)
            ->with('success', 'Course details saved.');
    }

    /**
     * @return array{name: string, title: string, category: string, icon: string, description?: ?string}
     */
    private function validateCourse(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(collect(config('skopx.course_categories'))->pluck('name'))],
            'icon' => ['required', 'string', 'max:16'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'is_active' => ['nullable'],
        ], [
            'name.required' => 'Enter the short course name members pick at checkout.',
        ]);
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'course';
        $slug = $base;
        $suffix = 2;

        while (Course::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
