<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_qr_code_link_shows_the_scanned_members_profile(): void
    {
        $member = User::factory()->create(['name' => 'Rahul Kumar']);
        User::factory()->create(['name' => 'Someone Else']);

        $response = $this->get(route('employee.profile', $member));

        $response->assertOk();
        $response->assertSee('Rahul Kumar');
        $response->assertDontSee('Someone Else');
    }

    public function test_contact_details_are_hidden_from_visitors_and_other_members(): void
    {
        $member = User::factory()->create(['phone' => '9123456780', 'email' => 'rahul@example.com']);
        $otherMember = User::factory()->create();

        foreach ([$this->get(route('employee.profile', $member)), $this->actingAs($otherMember)->get(route('employee.profile', $member))] as $response) {
            $response->assertOk();
            $response->assertDontSee('9123456780');
            $response->assertDontSee('rahul@example.com');
        }
    }

    public function test_contact_details_are_visible_to_the_member_and_admins(): void
    {
        $member = User::factory()->create(['phone' => '9123456780', 'email' => 'rahul@example.com']);
        $admin = User::factory()->create(['is_admin' => true]);

        foreach ([$member, $admin] as $viewer) {
            $response = $this->actingAs($viewer)->get(route('employee.profile', $member));

            $response->assertSee('9123456780');
            $response->assertSee('rahul@example.com');
        }
    }

    public function test_unknown_member_returns_not_found(): void
    {
        $this->get(route('employee.profile', 999999))->assertNotFound();
    }
}
