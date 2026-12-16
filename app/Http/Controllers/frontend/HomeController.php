<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\CompanyVideo;
use App\Models\Course;
use App\Models\LandingSlider;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $employeeBenefits = [
            ['icon' => '💼', 'title' => 'Employment Opportunities', 'text' => 'Openings for freshers and experienced candidates.', 'color' => '#2563eb'],
            ['icon' => '💰', 'title' => 'Salary & Designation Structure', 'text' => 'Clear designations and a structured salary path.', 'color' => '#059669'],
            ['icon' => '📘', 'title' => 'Training & Development', 'text' => 'Induction and on-the-job skill training.', 'color' => '#7c3aed'],
            ['icon' => '📈', 'title' => 'Career Growth & Promotion', 'text' => 'Regular reviews and promotion to higher roles.', 'color' => '#dc2626'],
            ['icon' => '🎧', 'title' => '24×7 Employee Support', 'text' => 'Round-the-clock help for every employee.', 'color' => '#0891b2'],
            ['icon' => '🎓', 'title' => 'Professional Development', 'text' => 'Leadership, communication and technical programmes.', 'color' => '#d97706'],
        ];

        $sliders = LandingSlider::query()
            ->where('is_active', true)
            ->orderBy('order')
            ->orderBy('id')
            ->get();

        $courses = Course::query()
            ->where('is_active', true)
            ->orderBy('title')
            ->get(['id', 'title', 'description']);

        $recentJoiningsQuery = User::query();

        if ($search !== '') {
            $recentJoiningsQuery->where('name', 'like', '%'.$search.'%');
        }

        $recentJoinings = $recentJoiningsQuery
            ->latest()
            ->limit(5)
            ->where('name', '<>', 'System Admin')
            ->get(['id', 'name', 'address', 'referral_code', 'created_at', 'profile_photo'])
            ->map(fn (User $user): array => [
                'name' => $user->name,
                'id' => $user->referral_code ?? 'SK'.str_pad((string) $user->id, 6, '0', STR_PAD_LEFT),
                'city' => $user->address ?? 'Address not provided',
                'date' => $user->created_at?->format('d M'),
                'avatar' => $user->profile_photo,
            ])
            ->all();

        $companyVideos = CompanyVideo::query()
            ->where('is_active', true)
            ->orderBy('order')
            ->orderBy('id')
            ->get();

        $birthdays = [
            ['name' => 'Ankita Nayak', 'message' => 'Many happy returns!', 'date' => '15 Sep', 'avatar' => 'AN'],
            ['name' => 'Sambit Kumar', 'message' => 'Wishing you a great year!', 'date' => '15 Sep', 'avatar' => 'SK'],
            ['name' => 'Rupa Das', 'message' => 'Stay happy always!', 'date' => '16 Sep', 'avatar' => 'RD'],
            ['name' => 'Vikash Mohanty', 'message' => 'Have a wonderful day!', 'date' => '16 Sep', 'avatar' => 'VM'],
        ];

        $anniversaries = [
            ['names' => 'Rakesh & Priyanka', 'message' => 'Happy Anniversary!', 'date' => '15 Sep', 'avatars' => ['RP', 'PR']],
            ['names' => 'Suresh & Mamata', 'message' => 'Stay blessed together!', 'date' => '17 Sep', 'avatars' => ['SM', 'MA']],
            ['names' => 'Amit & Neha', 'message' => 'Wishing you endless love!', 'date' => '17 Sep', 'avatars' => ['AN', 'NE']],
            ['names' => 'Manoj & Pooja', 'message' => 'Happy Anniversary!', 'date' => '18 Sep', 'avatars' => ['MP', 'PO']],
        ];

        if ($search !== '') {
            $matchesSearch = fn (array $item): bool => str_contains(
                mb_strtolower($item['name'] ?? $item['names']),
                mb_strtolower($search),
            );

            $birthdays = array_values(array_filter($birthdays, $matchesSearch));
            $anniversaries = array_values(array_filter($anniversaries, $matchesSearch));
        }

        return view('pages.home', [
            'sliders' => $sliders,
            'employeeBenefits' => $employeeBenefits,
            'courses' => $courses,
            'recentJoinings' => $recentJoinings,
            'companyVideos' => $companyVideos,
            'birthdays' => $birthdays,
            'anniversaries' => $anniversaries,
        ]);
    }
}
