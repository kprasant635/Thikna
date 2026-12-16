<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\CourseSeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertifiedCoursesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
        $this->seed(CourseSeeder::class);
    }

    public function test_catalog_lists_client_categories_and_filters_courses_by_category(): void
    {
        $this->get(route('courses.catalog'))
            ->assertOk()
            ->assertSeeInOrder(['Zumba &amp; Yoga', 'Education', 'Finance &amp; Economy', 'Law &amp; Legal Awareness', 'And More'], false)
            ->assertSee('Yoga (Exercise) Masterclass')
            ->assertSee('Economic Masterclass');

        $this->get(route('courses.catalog', ['category' => 'Zumba & Yoga']))
            ->assertOk()
            ->assertSee('Yoga (Exercise) Masterclass')
            ->assertSee('Zumba (Exercise) Masterclass')
            ->assertDontSee('Economic Masterclass');

        $this->get(route('courses.catalog', ['category' => 'Law & Legal Awareness']))
            ->assertOk()
            ->assertSee('Courses in this category are coming soon.');
    }

    public function test_guests_see_locked_videos_and_a_registration_prompt_without_video_links(): void
    {
        $course = $this->course(2);
        $firstVideo = $course->activeVideos()->first();

        $this->get(route('courses.preview', $course))
            ->assertOk()
            ->assertSee($firstVideo->title)
            ->assertSee('Register to Enroll')
            ->assertSee(route('courses.join', $course))
            ->assertDontSee($firstVideo->video_url, false);
    }

    public function test_guest_registration_returns_to_the_chosen_course_and_records_the_video(): void
    {
        $course = $this->course(2);
        $video = $course->activeVideos()->skip(1)->first();

        $this->get(route('courses.join', [$course, 'video' => $video->id]))
            ->assertRedirect(route('register'))
            ->assertSessionHas('url.intended', route('courses.preview', $course));

        $member = User::factory()->create();

        $this->actingAs($member)->get(route('courses.preview', $course))
            ->assertOk()
            ->assertSee('Course Registration')
            ->assertSee($member->phone)
            ->assertSee('Payment pending');

        $this->assertDatabaseHas('course_enrollments', [
            'user_id' => $member->id,
            'course_id' => $course->id,
            'course_video_id' => $video->id,
        ]);
    }

    public function test_unpaid_member_enrolling_is_sent_to_payment_with_the_course_preselected(): void
    {
        $course = $this->course(5);
        $video = $course->activeVideos()->first();
        $member = User::factory()->create(['status' => User::STATUS_PENDING]);

        $this->actingAs($member)
            ->post(route('courses.enroll', $course), ['video_id' => $video->id])
            ->assertRedirect(route('subscription.show', ['course' => $course->id]));

        $this->assertDatabaseHas('course_enrollments', ['user_id' => $member->id, 'course_id' => $course->id, 'course_video_id' => $video->id]);

        $this->actingAs($member)->get(route('subscription.show', ['course' => $course->id]))
            ->assertOk()
            ->assertSee('value="'.$course->product_id.'" id="prod_'.$course->product_id.'"'."\n".'                                checked', false);
    }

    public function test_paid_member_opens_the_selected_video_directly(): void
    {
        $member = $this->memberWithCourses([2]);
        $course = $this->course(2);
        $video = $course->activeVideos()->skip(2)->first();

        $this->actingAs($member)->get(route('courses.preview', $course))
            ->assertOk()
            ->assertSee('Start learning')
            ->assertSee(route('courses.show', [$course, 'video' => $video->id]), false);

        $this->actingAs($member)
            ->post(route('courses.enroll', $course), ['video_id' => $video->id])
            ->assertRedirect(route('courses.show', [$course, 'video' => $video->id]));

        $this->actingAs($member)->get(route('courses.show', [$course, 'video' => $video->id]))
            ->assertOk()
            ->assertSee('<h1 id="videoTitle" class="player-title">'.e($video->title).'</h1>', false);
    }

    public function test_paid_member_can_unlock_more_courses_but_not_rebuy_owned_ones(): void
    {
        $member = $this->memberWithCourses([2]);

        $this->actingAs($member)->get(route('subscription.show'))
            ->assertOk()
            ->assertSee('Unlock More SKOPX Courses')
            ->assertSee('✓ Unlocked');

        $this->actingAs($member)
            ->postJson(route('subscription.checkout'), ['products' => [2]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('products.0');

        $this->actingAs($member)
            ->postJson(route('subscription.checkout'), ['products' => [5]])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_access_covers_every_paid_purchase(): void
    {
        $member = $this->memberWithCourses([2]);
        $this->addPurchase($member, [5]);

        $this->actingAs($member)->get(route('courses.show', $this->course(2)))->assertOk();
        $this->actingAs($member)->get(route('courses.show', $this->course(5)))->assertOk();
        $this->actingAs($member)->get(route('courses.show', $this->course(9)))
            ->assertRedirect(route('courses.preview', $this->course(9)));
    }

    public function test_learning_dashboard_lists_registrations_awaiting_payment(): void
    {
        $member = $this->memberWithCourses([2]);
        $lockedCourse = $this->course(5);
        CourseEnrollment::create(['user_id' => $member->id, 'course_id' => $lockedCourse->id]);

        $this->actingAs($member)->get(route('courses.index'))
            ->assertOk()
            ->assertSee('Awaiting Payment')
            ->assertSee($lockedCourse->title)
            ->assertSee(route('subscription.show', ['course' => $lockedCourse->id]), false);
    }

    public function test_admin_can_create_a_course_and_add_videos(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post(route('admin.courses.store'), [
            'title' => 'Know Your Legal Rights',
            'name' => 'Legal Awareness',
            'category' => 'Law & Legal Awareness',
            'icon' => '⚖️',
            'is_active' => '1',
        ])->assertRedirect();

        $course = Course::where('slug', 'know-your-legal-rights')->firstOrFail();
        $this->assertSame('Law & Legal Awareness', $course->product->category);

        $this->actingAs($admin)->post(route('admin.courses.videos.store', $course), [
            'title' => 'Consumer Rights Basics',
            'video_url' => 'https://www.youtube.com/watch?v=abcDEF12345',
            'duration_minutes' => '3.5',
            'is_active' => '1',
        ])->assertRedirect(route('admin.courses.edit', $course));

        $this->assertDatabaseHas('course_videos', [
            'course_id' => $course->id,
            'title' => 'Consumer Rights Basics',
            'duration_seconds' => 210,
            'sort_order' => 1,
        ]);

        $this->get(route('courses.catalog', ['category' => 'Law & Legal Awareness']))
            ->assertSee('Know Your Legal Rights');
    }

    public function test_admin_course_category_must_be_one_of_the_client_categories(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post(route('admin.courses.store'), [
            'title' => 'Business Plans',
            'name' => 'Business',
            'category' => 'Business Growth',
            'icon' => '📈',
        ])->assertSessionHasErrors('category');
    }

    public function test_members_cannot_manage_courses(): void
    {
        $member = User::factory()->create();
        $course = $this->course(2);

        $this->actingAs($member)->get(route('admin.courses.index'))->assertRedirect();
        $this->actingAs($member)->post(route('admin.courses.videos.store', $course), [
            'title' => 'Injected',
            'video_url' => 'https://example.com/x.mp4',
            'duration_minutes' => 1,
        ])->assertRedirect();

        $this->assertDatabaseMissing('course_videos', ['title' => 'Injected']);
    }

    public function test_admin_registrations_show_payment_status(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $paidMember = $this->memberWithCourses([2]);
        $pendingMember = User::factory()->create(['name' => 'Pending Learner']);
        CourseEnrollment::create(['user_id' => $paidMember->id, 'course_id' => $this->course(2)->id]);
        CourseEnrollment::create(['user_id' => $pendingMember->id, 'course_id' => $this->course(2)->id]);

        $this->actingAs($admin)->get(route('admin.courses.enrollments'))
            ->assertOk()
            ->assertSeeInOrder(['Pending Learner', 'Pending'])
            ->assertSeeInOrder([$paidMember->name, 'Paid']);
    }

    private function course(int $productId): Course
    {
        return Course::where('product_id', $productId)->firstOrFail();
    }

    /**
     * @param  list<int>  $productIds
     */
    private function memberWithCourses(array $productIds): User
    {
        $member = User::factory()->create(['status' => User::STATUS_ACTIVE]);
        $this->addPurchase($member, $productIds);

        return $member;
    }

    /**
     * @param  list<int>  $productIds
     */
    private function addPurchase(User $member, array $productIds): void
    {
        Subscription::create([
            'user_id' => $member->id,
            'amount' => 200,
            'status' => Subscription::STATUS_ACTIVE,
            'activated_at' => now(),
        ])->products()->sync($productIds);
    }
}
