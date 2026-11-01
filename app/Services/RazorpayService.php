<?php

namespace App\Services;

use App\Models\SubscriptionPayment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class RazorpayService
{
    public const CURRENCY = 'INR';

    public function __construct(
        protected SubscriptionPaymentService $paymentService
    ) {}

    public function isEnabled(): bool
    {
        return config('payment.default') === 'razorpay';
    }

    /**
     * Create the Razorpay order for a payment, reusing one that matches the current price.
     */
    public function ensureOrder(SubscriptionPayment $payment): SubscriptionPayment
    {
        $amountPaise = (int) round(SubscriptionPaymentService::getPricingBreakdown()['total_payable'] * 100);

        if ($payment->gateway_order_id && $payment->gateway_amount_paise === $amountPaise) {
            return $payment;
        }

        $order = $this->client()
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => $amountPaise,
                'currency' => self::CURRENCY,
                'receipt' => $payment->order_reference,
            ])
            ->throw()
            ->json();

        $payment->update([
            'gateway_order_id' => $order['id'],
            'gateway_amount_paise' => $amountPaise,
        ]);

        return $payment;
    }

    /**
     * Check the signature Razorpay Checkout returns to the browser.
     */
    public function isValidPaymentSignature(SubscriptionPayment $payment, string $paymentId, string $signature): bool
    {
        $expected = hash_hmac('sha256', $payment->gateway_order_id.'|'.$paymentId, $this->requireSetting('key_secret'));

        return hash_equals($expected, $signature);
    }

    /**
     * Check a webhook signature against the raw request body.
     */
    public function isValidWebhookSignature(string $rawBody, string $signature): bool
    {
        $secret = config('payment.razorpay.webhook_secret');

        return $secret && hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature);
    }

    /**
     * Fetch a payment directly from Razorpay.
     *
     * @return array<string, mixed>
     */
    public function fetchPayment(string $paymentId): array
    {
        return $this->client()
            ->get('https://api.razorpay.com/v1/payments/'.urlencode($paymentId))
            ->throw()
            ->json();
    }

    /**
     * Activate the account if a Razorpay payment is captured and matches the order.
     *
     * @param  array<string, mixed>  $gatewayPayment
     */
    public function settle(SubscriptionPayment $payment, array $gatewayPayment): bool
    {
        $isCapturedForOrder = ($gatewayPayment['status'] ?? null) === 'captured'
            && ($gatewayPayment['order_id'] ?? null) === $payment->gateway_order_id
            && (int) ($gatewayPayment['amount'] ?? 0) === $payment->gateway_amount_paise
            && ($gatewayPayment['currency'] ?? null) === self::CURRENCY;

        if (! $isCapturedForOrder) {
            return false;
        }

        $this->paymentService->verify($payment, [
            'status' => 'success',
            'transaction_id' => $gatewayPayment['id'],
            'gateway' => 'razorpay',
            'amount_paise' => $gatewayPayment['amount'],
            'method' => $gatewayPayment['method'] ?? null,
        ]);

        return true;
    }

    protected function client(): PendingRequest
    {
        return Http::withBasicAuth($this->requireSetting('key_id'), $this->requireSetting('key_secret'))
            ->acceptJson()
            ->timeout(15);
    }

    protected function requireSetting(string $setting): string
    {
        return config("payment.razorpay.{$setting}")
            ?: throw new RuntimeException("Razorpay setting '{$setting}' is not configured.");
    }
}
