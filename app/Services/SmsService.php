<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SmsService
{
    /**
     * Send an SMS message to a phone number.
     */
    public function send(string $phone, string $message): bool
    {
        $driver = config('sms.default', 'log');

        if (in_array($driver, ['log', 'null'], true) && app()->isProduction()) {
            throw new RuntimeException("SMS driver '{$driver}' cannot be used in production. Set SMS_DRIVER to a real provider.");
        }

        return match ($driver) {
            'log' => $this->sendViaLog($phone, $message),
            'null' => true,
            default => throw new RuntimeException("SMS driver '{$driver}' is not implemented."),
        };
    }

    /**
     * Send OTP SMS helper.
     */
    public function sendOtp(string $phone, string $otp): bool
    {
        if (config('sms.default') === 'msg91') {
            return $this->sendOtpViaMsg91($phone, $otp);
        }

        $message = "Your SkopX verification code is: {$otp}. Valid for 5 minutes. Do not share this code with anyone.";

        return $this->send($phone, $message);
    }

    /**
     * Send an OTP through an approved MSG91 template.
     *
     * @throws RuntimeException
     */
    protected function sendOtpViaMsg91(string $phone, string $otp): bool
    {
        $authKey = config('sms.drivers.msg91.auth_key');
        $templateId = config('sms.drivers.msg91.otp_template_id');

        if (! $authKey || ! $templateId) {
            throw new RuntimeException('MSG91 requires MSG91_AUTH_KEY and MSG91_OTP_TEMPLATE_ID.');
        }

        $response = Http::withHeaders(['authkey' => $authKey])
            ->acceptJson()
            ->timeout(10)
            ->post('https://control.msg91.com/api/v5/flow', [
                'template_id' => $templateId,
                'short_url' => '0',
                'recipients' => [
                    ['mobiles' => '91'.$phone, config('sms.drivers.msg91.otp_variable') => $otp],
                ],
            ]);

        if ($response->failed() || $response->json('type') !== 'success') {
            throw new RuntimeException('MSG91 rejected the OTP message: '.$response->body());
        }

        return true;
    }

    /**
     * Log SMS driver for local development & testing.
     */
    protected function sendViaLog(string $phone, string $message): bool
    {
        Log::channel(config('sms.drivers.log.channel'))->info('[SMS Driver] Message dispatched', [
            'to' => $phone,
            'message' => $message,
            'timestamp' => now()->toIso8601String(),
        ]);

        return true;
    }
}
