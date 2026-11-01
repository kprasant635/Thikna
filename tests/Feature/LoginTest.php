<?php

namespace Tests\Feature;

use App\Models\Otp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = '9876543210';

    private const OTP = '123456';

    private function createOtp(string $phone = self::PHONE): Otp
    {
        return Otp::create([
            'phone' => $phone,
            'otp_hash' => Hash::make(self::OTP),
            'expires_at' => now()->addMinutes(5),
        ]);
    }

    public function test_phone_number_alone_does_not_log_in(): void
    {
        User::factory()->create(['phone' => self::PHONE]);

        $response = $this->post(route('login.submit'), ['phone' => self::PHONE]);

        $response->assertSessionHasErrors('otp');
        $this->assertGuest();
    }

    public function test_wrong_otp_does_not_log_in(): void
    {
        User::factory()->create(['phone' => self::PHONE]);
        $this->createOtp();

        $response = $this->post(route('login.submit'), ['phone' => self::PHONE, 'otp' => '000000']);

        $response->assertSessionHasErrors('otp');
        $this->assertGuest();
    }

    public function test_otp_issued_for_another_phone_does_not_log_in(): void
    {
        User::factory()->create(['phone' => self::PHONE]);
        $this->createOtp('9123456780');

        $response = $this->post(route('login.submit'), ['phone' => self::PHONE, 'otp' => self::OTP]);

        $response->assertSessionHasErrors('otp');
        $this->assertGuest();
    }

    public function test_correct_otp_logs_in_and_cannot_be_reused(): void
    {
        $user = User::factory()->create(['phone' => self::PHONE]);
        $this->createOtp();

        $this->post(route('login.submit'), ['phone' => self::PHONE, 'otp' => self::OTP])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        auth()->logout();

        $this->post(route('login.submit'), ['phone' => self::PHONE, 'otp' => self::OTP])
            ->assertSessionHasErrors('otp');
        $this->assertGuest();
    }

    public function test_login_otp_is_sent_to_registered_phone(): void
    {
        User::factory()->create(['phone' => self::PHONE]);

        $this->postJson(route('login.otp.send'), ['phone' => self::PHONE])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('otps', ['phone' => self::PHONE]);
    }

    public function test_failed_sms_delivery_does_not_keep_the_otp_or_start_cooldown(): void
    {
        User::factory()->create(['phone' => self::PHONE]);
        config(['sms.default' => 'unknown-provider']);

        $this->postJson(route('login.otp.send'), ['phone' => self::PHONE])
            ->assertStatus(500);

        $this->assertDatabaseMissing('otps', ['phone' => self::PHONE]);
    }

    public function test_login_otp_is_not_sent_to_unregistered_phone(): void
    {
        $this->postJson(route('login.otp.send'), ['phone' => self::PHONE])
            ->assertNotFound();

        $this->assertDatabaseMissing('otps', ['phone' => self::PHONE]);
    }
}
