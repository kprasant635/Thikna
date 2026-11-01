<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPayment;
use App\Services\RazorpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RazorpayController extends Controller
{
    public function __construct(
        protected RazorpayService $razorpay
    ) {}

    /**
     * Create the gateway order and return the options for Razorpay Checkout.
     */
    public function createOrder(Request $request): JsonResponse
    {
        abort_unless($this->razorpay->isEnabled(), 404);

        $validated = $request->validate([
            'order_reference' => ['required', 'string'],
        ]);

        $user = $request->user();
        $payment = SubscriptionPayment::where('order_reference', $validated['order_reference'])
            ->where('user_id', $user->id)
            ->where('status', SubscriptionPayment::STATUS_PENDING)
            ->firstOrFail();

        try {
            $payment = $this->razorpay->ensureOrder($payment);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Unable to start the payment. Please try again.',
            ], 502);
        }

        return response()->json([
            'success' => true,
            'checkout' => [
                'key' => config('payment.razorpay.key_id'),
                'order_id' => $payment->gateway_order_id,
                'amount' => $payment->gateway_amount_paise,
                'currency' => RazorpayService::CURRENCY,
                'name' => 'SKOP-X',
                'description' => 'Course subscription',
                'prefill' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'contact' => '+91'.$user->phone,
                ],
            ],
        ]);
    }

    /**
     * Confirm a Checkout payment with Razorpay before activating the account.
     */
    public function confirm(Request $request): JsonResponse
    {
        abort_unless($this->razorpay->isEnabled(), 404);

        $validated = $request->validate([
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
        ]);

        $payment = SubscriptionPayment::where('gateway_order_id', $validated['razorpay_order_id'])
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if (! $this->razorpay->isValidPaymentSignature($payment, $validated['razorpay_payment_id'], $validated['razorpay_signature'])) {
            return response()->json([
                'success' => false,
                'message' => 'Payment could not be verified. Your account has not been activated.',
            ], 422);
        }

        try {
            $isSettled = $this->razorpay->settle($payment, $this->razorpay->fetchPayment($validated['razorpay_payment_id']));
        } catch (\Throwable $e) {
            report($e);
            $isSettled = false;
        }

        if (! $isSettled) {
            return response()->json([
                'success' => false,
                'message' => 'Your payment is being confirmed. Your account will activate automatically once it completes.',
                'redirect_url' => route('subscription.show'),
            ], 202);
        }

        $request->session()->flash('activation_success', true);
        $request->session()->flash('success', '🎉 Congratulations! Your SkopX account is now active.');

        return response()->json([
            'success' => true,
            'message' => 'Payment verified successfully! Your account is now active.',
            'redirect_url' => route('courses.index'),
        ]);
    }

    /**
     * Handle Razorpay webhooks, which activate accounts even if the browser never returns.
     */
    public function webhook(Request $request): JsonResponse
    {
        if (! $this->razorpay->isValidWebhookSignature($request->getContent(), (string) $request->header('X-Razorpay-Signature'))) {
            abort(401, 'Invalid webhook signature.');
        }

        if ($request->input('event') !== 'payment.captured') {
            return response()->json(['ok' => true]);
        }

        $gatewayPayment = $request->input('payload.payment.entity', []);
        $payment = SubscriptionPayment::where('gateway_order_id', $gatewayPayment['order_id'] ?? null)->first();

        if ($payment && ! $this->razorpay->settle($payment, $gatewayPayment)) {
            report(new \RuntimeException("Razorpay payment does not match order {$payment->order_reference}."));
        }

        return response()->json(['ok' => true]);
    }
}
