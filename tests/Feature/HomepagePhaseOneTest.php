<?php

namespace Tests\Feature;

use App\Models\CompanyVideo;
use App\Models\LandingSlider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HomepagePhaseOneTest extends TestCase
{
    use RefreshDatabase;

    public function test_slide_two_is_replaced_by_category_banners_and_slide_three_is_about_employment(): void
    {
        $this->assertDatabaseMissing('landing_sliders', ['title' => 'Learn, Network & Grow Together']);
        $this->assertDatabaseMissing('landing_sliders', ['title' => 'Unlock High-Income Skills']);
        $this->assertSame(16, LandingSlider::whereNull('image')->whereNotNull('category')->count());

        $this->get('/')
            ->assertOk()
            ->assertSee('Skill Today, Better Tomorrow')
            ->assertSee('Unlock High Salary Job Opportunities')
            ->assertSee('data-course-jump="employee_benefits"', false)
            ->assertSee('24×7 Employee Support')
            ->assertDontSee('Learn, Network &amp; Grow Together', false)
            ->assertDontSee('Business')
            ->assertDontSee('Community');
    }

    public function test_homepage_does_not_show_achievers_or_the_salary_structure(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('7 Level Growth Structure')
            ->assertDontSee('₹50,00,000')
            ->assertDontSee('Gold Achiever')
            ->assertDontSee('Top Achievers');
    }

    public function test_guests_see_the_nine_company_videos_behind_a_registration_prompt(): void
    {
        CompanyVideo::query()->first()->update(['video_url' => 'https://youtu.be/abcDEF12345']);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Registration Required')
            ->assertSee('Complete your registration to explore')
            ->assertSee(route('register'))
            ->assertDontSee('abcDEF12345/', false)
            ->assertDontSee('youtube-nocookie.com/embed', false)
            ->assertDontSee('Growth Onwards')
            ->assertDontSee('Small Learning');

        $this->assertSame(9, substr_count($response->getContent(), 'class="sx-cvideo-card"'));
    }

    public function test_registered_members_get_the_video_player_and_joining_guidance(): void
    {
        CompanyVideo::query()->first()->update(['video_url' => 'https://www.youtube.com/watch?v=abcDEF12345']);
        $member = User::factory()->create(['status' => User::STATUS_PENDING]);

        $this->actingAs($member)->get('/')
            ->assertOk()
            ->assertSee('https://www.youtube-nocookie.com/embed/abcDEF12345', false)
            ->assertSee('Your joining guidance')
            ->assertDontSee('Registration Required');
    }

    public function test_footer_shows_both_offices_support_phone_and_registration_qr(): void
    {
        config()->set('skopx.phone', '9000012345');
        config()->set('skopx.phone_display', '+91 90000 12345');

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Head Office', 'Bengaluru, Karnataka', 'Branch Office', 'Bhubaneswar, Odisha'])
            ->assertSee('tel:+919000012345', false)
            ->assertSee('+91 90000 12345')
            ->assertSee('www.skopx.in')
            ->assertSee('data='.urlencode(route('register')), false);
    }

    public function test_admin_can_update_a_company_video_link_and_thumbnail(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $video = CompanyVideo::query()->first();

        $this->actingAs($admin)->put(route('admin.videos.update', $video), [
            'title' => 'Why Choose SKOPX?',
            'description' => 'Updated description',
            'video_url' => 'https://vimeo.com/123456',
            'thumbnail' => UploadedFile::fake()->image('thumb.jpg', 1280, 720),
            'order' => 1,
            'is_active' => '1',
        ])->assertRedirect(route('admin.videos.index'));

        $video->refresh();
        $this->assertSame('https://vimeo.com/123456', $video->video_url);
        Storage::disk('public')->assertExists($video->thumbnail);
    }

    public function test_company_video_link_must_be_a_web_url(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $video = CompanyVideo::query()->first();

        $this->actingAs($admin)->put(route('admin.videos.update', $video), [
            'title' => 'Why Choose SKOPX?',
            'video_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('video_url');

        $this->assertNull($video->refresh()->video_url);
    }

    public function test_members_cannot_manage_company_videos(): void
    {
        $member = User::factory()->create(['is_admin' => false]);
        $video = CompanyVideo::query()->first();

        $this->actingAs($member)->get(route('admin.videos.index'))->assertRedirect();
        $this->actingAs($member)->put(route('admin.videos.update', $video), [
            'title' => 'Hacked',
        ])->assertRedirect();

        $this->assertNotSame('Hacked', $video->refresh()->title);
    }

    public function test_admin_can_add_a_category_banner_without_an_image(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post(route('admin.sliders.store'), [
            'title' => 'New Training Batch',
            'category' => 'training',
            'is_active' => '1',
        ])->assertRedirect(route('admin.sliders.index'));

        $this->assertDatabaseHas('landing_sliders', [
            'title' => 'New Training Batch',
            'category' => 'training',
            'image' => null,
        ]);

        $this->actingAs($admin)->post(route('admin.sliders.store'), [
            'title' => 'Bad Category',
            'category' => 'business',
        ])->assertSessionHasErrors('category');
    }

    #[DataProvider('videoLinks')]
    public function test_video_links_are_converted_to_players(string $url, ?string $embedUrl, bool $isFile): void
    {
        $video = new CompanyVideo(['video_url' => $url]);

        $this->assertSame($embedUrl, $video->embedUrl());
        $this->assertSame($isFile, $video->isDirectFile());
    }

    /**
     * @return array<string, array{string, ?string, bool}>
     */
    public static function videoLinks(): array
    {
        return [
            'youtube watch' => ['https://www.youtube.com/watch?v=abcDEF12345&t=10', 'https://www.youtube-nocookie.com/embed/abcDEF12345?rel=0&autoplay=1', false],
            'youtube short link' => ['https://youtu.be/abcDEF12345', 'https://www.youtube-nocookie.com/embed/abcDEF12345?rel=0&autoplay=1', false],
            'youtube shorts' => ['https://youtube.com/shorts/abcDEF12345', 'https://www.youtube-nocookie.com/embed/abcDEF12345?rel=0&autoplay=1', false],
            'vimeo' => ['https://vimeo.com/123456', 'https://player.vimeo.com/video/123456?autoplay=1', false],
            'mp4 file' => ['https://cdn.skopx.in/videos/intro.mp4', null, true],
            'other page' => ['https://drive.google.com/file/d/xyz/view', null, false],
        ];
    }
}
