<?php

namespace Tests\Feature;

use App\Services\SmsService;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class SmsServiceTest extends TestCase
{
    public function test_log_driver_works_outside_production(): void
    {
        config(['sms.default' => 'log']);

        $this->assertTrue(app(SmsService::class)->send('9876543210', 'Hello'));
    }

    public function test_log_driver_is_refused_in_production(): void
    {
        config(['sms.default' => 'log']);
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);

        app(SmsService::class)->send('9876543210', 'Hello');
    }

    public function test_msg91_driver_sends_otp_through_template_with_country_code(): void
    {
        $this->configureMsg91();
        Http::fake(['control.msg91.com/*' => Http::response(['type' => 'success', 'message' => 'abc'])]);

        $this->assertTrue(app(SmsService::class)->sendOtp('9876543210', '123456'));

        Http::assertSent(fn ($request) => $request->url() === 'https://control.msg91.com/api/v5/flow'
            && $request->hasHeader('authkey', 'test-auth-key')
            && $request['template_id'] === 'test-template'
            && $request['recipients'] === [['mobiles' => '919876543210', 'OTP' => '123456']]);
    }

    public function test_msg91_error_response_is_reported_as_failure(): void
    {
        $this->configureMsg91();
        Http::fake(['control.msg91.com/*' => Http::response(['type' => 'error', 'message' => 'Invalid template'])]);

        $this->expectException(RuntimeException::class);

        app(SmsService::class)->sendOtp('9876543210', '123456');
    }

    public function test_msg91_without_credentials_fails_before_calling_provider(): void
    {
        config(['sms.default' => 'msg91', 'sms.drivers.msg91.auth_key' => null]);
        Http::fake();

        try {
            app(SmsService::class)->sendOtp('9876543210', '123456');
            $this->fail('Expected missing credentials to fail.');
        } catch (RuntimeException) {
            Http::assertNothingSent();
        }
    }

    private function configureMsg91(): void
    {
        config([
            'sms.default' => 'msg91',
            'sms.drivers.msg91.auth_key' => 'test-auth-key',
            'sms.drivers.msg91.otp_template_id' => 'test-template',
            'sms.drivers.msg91.otp_variable' => 'OTP',
        ]);
    }

    public function test_unimplemented_driver_fails_instead_of_logging_the_message(): void
    {
        config(['sms.default' => 'unknown-provider']);

        $this->expectException(RuntimeException::class);

        app(SmsService::class)->send('9876543210', 'Hello');
    }
}
