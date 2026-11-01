<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RazorpayPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const ORDER_ID = 'order_TEST123';

    private const PAYMENT_ID = 'pay_TEST123';

    private const KEY_SECRET = 'test-key-secret';

    private const WEBHOOK_SECRET = 'test-webhook-secret';

    private const AMOUNT_PAISE = 25132;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'payment.default' => 'razorpay',
            'payment.razorpay.key_id' => 'rzp_test_key',
            'payment.razorpay.key_secret' => self::KEY_SECRET,
            'payment.razorpay.webhook_secret' => self::WEBHOOK_SECRET,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPendingPayment(?User $user = null, array $attributes = []): SubscriptionPayment
    {
        $user ??= User::factory()->create(['status' => User::STATUS_PENDING]);
        $subscription = Subscription::create([
            'user_id' => $user->id,
            'amount' => 200,
            'status' => Subscription::STATUS_PENDING,
        ]);

        return SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'user_id' => $user->id,
            'order_reference' => 'SUB-RAZORPAY'.$subscription->id,
            'amount' => 200,
            'status' => SubscriptionPayment::STATUS_PENDING,
            ...$attributes,
        ]);
    }

    private function createPaymentWithOrder(?User $user = null): SubscriptionPayment
    {
        return $this->createPendingPayment($user, [
            'gateway_order_id' => self::ORDER_ID,
            'gateway_amount_paise' => self::AMOUNT_PAISE,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function gatewayPayment(array $overrides = []): array
    {
        return [
            'id' => self::PAYMENT_ID,
            'order_id' => self::ORDER_ID,
            'status' => 'captured',
            'amount' => self::AMOUNT_PAISE,
            'currency' => 'INR',
            'method' => 'upi',
            ...$overrides,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function checkoutResponse(?string $signature = null): array
    {
        return [
            'razorpay_order_id' => self::ORDER_ID,
            'razorpay_payment_id' => self::PAYMENT_ID,
            'razorpay_signature' => $signature ?? hash_hmac('sha256', self::ORDER_ID.'|'.self::PAYMENT_ID, self::KEY_SECRET),
        ];
    }

    private function postWebhook(array $body, ?string $signature = null): TestResponse
    {
        $rawBody = json_encode($body);

        return $this->call('POST', route('webhooks.razorpay'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $signature ?? hash_hmac('sha256', $rawBody, self::WEBHOOK_SECRET),
        ], $rawBody);
    }

    private function assertActivated(SubscriptionPayment $payment): void
    {
        $payment->refresh();
        $this->assertSame(SubscriptionPayment::STATUS_SUCCESS, $payment->status);
        $this->assertSame(self::PAYMENT_ID, $payment->gateway_transaction_id);
        $this->assertSame(User::STATUS_ACTIVE, $payment->user->status);
    }

    private function assertNotActivated(SubscriptionPayment $payment): void
    {
        $payment->refresh();
        $this->assertSame(SubscriptionPayment::STATUS_PENDING, $payment->status);
        $this->assertSame(User::STATUS_PENDING, $payment->user->status);
    }

    public function test_order_is_created_for_the_displayed_total_without_exposing_the_secret(): void
    {
        Http::fake(['api.razorpay.com/v1/orders' => Http::response(['id' => self::ORDER_ID])]);
        $payment = $this->createPendingPayment();

        $response = $this->actingAs($payment->user)
            ->postJson(route('subscription.razorpay.order'), ['order_reference' => $payment->order_reference]);

        $response->assertOk()->assertJsonPath('checkout.order_id', self::ORDER_ID)
            ->assertJsonPath('checkout.amount', self::AMOUNT_PAISE)
            ->assertJsonPath('checkout.key', 'rzp_test_key');
        $this->assertStringNotContainsString(self::KEY_SECRET, $response->getContent());
        Http::assertSent(fn ($request) => $request['amount'] === self::AMOUNT_PAISE && $request['currency'] === 'INR');
    }

    public function test_existing_order_is_reused(): void
    {
        Http::fake();
        $payment = $this->createPaymentWithOrder();

        $this->actingAs($payment->user)
            ->postJson(route('subscription.razorpay.order'), ['order_reference' => $payment->order_reference])
            ->assertOk()
            ->assertJsonPath('checkout.order_id', self::ORDER_ID);

        Http::assertNothingSent();
    }

    public function test_gateway_failure_when_creating_order_returns_error(): void
    {
        Http::fake(['api.razorpay.com/*' => Http::response(['error' => []], 500)]);
        $payment = $this->createPendingPayment();

        $this->actingAs($payment->user)
            ->postJson(route('subscription.razorpay.order'), ['order_reference' => $payment->order_reference])
            ->assertStatus(502);
    }

    public function test_user_cannot_create_order_for_another_users_payment(): void
    {
        Http::fake();
        $payment = $this->createPendingPayment();
        $otherUser = User::factory()->create(['status' => User::STATUS_PENDING]);

        $this->actingAs($otherUser)
            ->postJson(route('subscription.razorpay.order'), ['order_reference' => $payment->order_reference])
            ->assertNotFound();

        Http::assertNothingSent();
    }

    public function test_razorpay_routes_are_unavailable_when_driver_is_not_razorpay(): void
    {
        config(['payment.default' => 'simulation']);
        $payment = $this->createPaymentWithOrder();

        $this->actingAs($payment->user)
            ->postJson(route('subscription.razorpay.confirm'), $this->checkoutResponse())
            ->assertNotFound();
    }

    public function test_captured_payment_with_valid_signature_activates_account(): void
    {
        Http::fake(['api.razorpay.com/v1/payments/*' => Http::response($this->gatewayPayment())]);
        $payment = $this->createPaymentWithOrder();

        $this->actingAs($payment->user)
            ->postJson(route('subscription.razorpay.confirm'), $this->checkoutResponse())
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertActivated($payment);
    }

    public function test_forged_signature_does_not_activate_account(): void
    {
        Http::fake();
        $payment = $this->createPaymentWithOrder();

        $this->actingAs($payment->user)
            ->postJson(route('subscription.razorpay.confirm'), $this->checkoutResponse('forged-signature'))
            ->assertStatus(422);

        $this->assertNotActivated($payment);
        Http::assertNothingSent();
    }

    public function test_user_cannot_confirm_another_users_order(): void
    {
        Http::fake();
        $payment = $this->createPaymentWithOrder();
        $otherUser = User::factory()->create(['status' => User::STATUS_PENDING]);

        $this->actingAs($otherUser)
            ->postJson(route('subscription.razorpay.confirm'), $this->checkoutResponse())
            ->assertNotFound();

        $this->assertNotActivated($payment);
    }

    public function test_uncaptured_or_mismatched_payment_does_not_activate_account(): void
    {
        foreach ([['status' => 'authorized'], ['amount' => 100], ['order_id' => 'order_OTHER'], ['currency' => 'USD']] as $overrides) {
            Http::fake(['api.razorpay.com/v1/payments/*' => Http::response($this->gatewayPayment($overrides))]);
            $payment = SubscriptionPayment::where('gateway_order_id', self::ORDER_ID)->first() ?? $this->createPaymentWithOrder();

            $this->actingAs($payment->user)
                ->postJson(route('subscription.razorpay.confirm'), $this->checkoutResponse())
                ->assertStatus(202);

            $this->assertNotActivated($payment);
        }
    }

    public function test_captured_webhook_activates_account_and_duplicates_are_harmless(): void
    {
        $payment = $this->createPaymentWithOrder();
        $body = ['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => $this->gatewayPayment()]]];

        $this->postWebhook($body)->assertOk();
        $this->assertActivated($payment);

        $this->postWebhook($body)->assertOk();
        $this->assertActivated($payment);
    }

    public function test_webhook_with_invalid_signature_is_rejected(): void
    {
        $payment = $this->createPaymentWithOrder();
        $body = ['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => $this->gatewayPayment()]]];

        $this->postWebhook($body, 'forged-signature')->assertUnauthorized();

        $this->assertNotActivated($payment);
    }

    public function test_webhook_is_rejected_when_secret_is_not_configured(): void
    {
        config(['payment.razorpay.webhook_secret' => null]);
        $payment = $this->createPaymentWithOrder();
        $body = ['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => $this->gatewayPayment()]]];

        $this->postWebhook($body, hash_hmac('sha256', json_encode($body), ''))->assertUnauthorized();

        $this->assertNotActivated($payment);
    }

    public function test_webhook_with_mismatched_amount_does_not_activate_account(): void
    {
        $payment = $this->createPaymentWithOrder();
        $body = ['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => $this->gatewayPayment(['amount' => 100])]]];

        $this->postWebhook($body)->assertOk();

        $this->assertNotActivated($payment);
    }

    public function test_other_webhook_events_do_not_activate_account(): void
    {
        $payment = $this->createPaymentWithOrder();
        $body = ['event' => 'payment.failed', 'payload' => ['payment' => ['entity' => $this->gatewayPayment()]]];

        $this->postWebhook($body)->assertOk();

        $this->assertNotActivated($payment);
    }
}
