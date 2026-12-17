<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SalaryLevelService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalaryLevelTest extends TestCase
{
    use RefreshDatabase;

    public function test_ten_active_direct_joinings_make_a_junior_executive_earning_1000(): void
    {
        $member = $this->member();
        $this->team($member, 10);

        $standing = app(SalaryLevelService::class)->standing($member);

        $this->assertSame(1, $standing['current']['level']);
        $this->assertSame('Junior Executive', $standing['current']['title']);
        $this->assertSame('JE', $standing['current']['short']);
        $this->assertSame(1000, $standing['current']['salary']);
        $this->assertSame(2, $standing['next']['level']);
        $this->assertSame(0, $standing['next']['active_members']);
    }

    public function test_unpaid_joinings_do_not_count_towards_a_level(): void
    {
        $member = $this->member();
        $this->team($member, 9);
        $this->team($member, 1, User::STATUS_PENDING);

        $standing = app(SalaryLevelService::class)->standing($member);

        $this->assertNull($standing['current']);
        $this->assertSame(1, $standing['next']['level']);
        $this->assertSame(9, $standing['next']['active_members']);
        $this->assertSame(90, $standing['next']['progress']);
    }

    public function test_level_two_needs_one_hundred_active_members_on_the_second_row(): void
    {
        $member = $this->member();

        foreach ($this->team($member, 10) as $directJoining) {
            $this->team($directJoining, 10);
        }

        $standing = app(SalaryLevelService::class)->standing($member);

        $this->assertSame(2, $standing['current']['level']);
        $this->assertSame(2000, $standing['current']['salary']);
        $this->assertSame(3, $standing['next']['level']);
    }

    public function test_a_level_is_not_reached_while_a_lower_level_is_incomplete(): void
    {
        $member = $this->member();
        $directJoinings = $this->team($member, 9);
        $directJoinings->push(...$this->team($member, 1, User::STATUS_PENDING));

        foreach ($directJoinings as $directJoining) {
            $this->team($directJoining, 10);
        }

        $standing = app(SalaryLevelService::class)->standing($member);

        $this->assertNull($standing['current']);
        $this->assertFalse($standing['levels'][1]['achieved']);
        $this->assertSame(100, $standing['levels'][1]['active_members']);
    }

    public function test_rupees_use_indian_digit_grouping(): void
    {
        $this->assertSame('₹1,000', SalaryLevelService::formatRupees(1000));
        $this->assertSame('₹2,00,000', SalaryLevelService::formatRupees(200000));
        $this->assertSame('₹50,00,000', SalaryLevelService::formatRupees(5000000));
        $this->assertSame('50 Lakh', SalaryLevelService::lakhLabel(5000000));
        $this->assertNull(SalaryLevelService::lakhLabel(50000));
    }

    public function test_dashboard_shows_the_members_level_and_next_target(): void
    {
        $member = $this->member();
        $this->team($member, 10);

        $this->actingAs($member)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('MY DESIGNATION')
            ->assertSee('Junior Executive (JE)')
            ->assertSee('Next: Senior Executive (SE)')
            ->assertSeeInOrder(['Assistant Manager', 'Deputy Manager', 'Manager', 'Chief Operational Officer', 'Chief Executive Officer'])
            ->assertSee('0 / 100 active members');
    }

    private function member(string $status = User::STATUS_ACTIVE): User
    {
        return User::factory()->create(['status' => $status]);
    }

    /**
     * @return Collection<int, User>
     */
    private function team(User $sponsor, int $count, string $status = User::STATUS_ACTIVE): Collection
    {
        return User::factory()->count($count)->create([
            'status' => $status,
            'referred_by_id' => $sponsor->id,
        ]);
    }
}
