<?php

namespace Tests\Feature;

use App\Models\Otp;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\SubscriptionPaymentService;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
    }

    public function test_pending_user_can_access_dashboard(): void
    {
        $user = User::create([
            'name' => 'Pending User',
            'phone' => '9876543210',
            'status' => User::STATUS_PENDING,
            'address' => 'Bhubaneswar',
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Pending (Needs 1 Course)');
    }

    public function test_dashboard_displays_working_referral_share_links(): void
    {
        $user = User::create([
            'name' => 'Referral User',
            'phone' => '9876543210',
            'referral_code' => 'SKOPX12345',
            'status' => User::STATUS_PENDING,
            'address' => 'Bhubaneswar',
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('https://www.facebook.com/sharer/sharer.php?u='.urlencode(route('register', ['ref' => 'SKOPX12345'])), false)
            ->assertSee('https://wa.me/?text='.urlencode("SKOP-X — Skill Today, Better Tomorrow\nJoin SKOP-X using my referral link: ".route('register', ['ref' => 'SKOPX12345'])), false)
            ->assertSee('shareReferralOnInstagram()', false)
            ->assertSee('Facebook')
            ->assertSee('WhatsApp')
            ->assertSee('Instagram');
    }

    public function test_subscription_page_renders_with_16_products(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'phone' => '9876543210',
            'status' => User::STATUS_PENDING,
            'address' => 'Bhubaneswar',
        ]);

        $response = $this->actingAs($user)->get(route('subscription.show'));

        $response->assertStatus(200);
        $response->assertSee('Welcome to SKOP-X!');
        $response->assertSee('Product (Education / Training)');
        $response->assertSee('Story (Billion/Story)');
        $response->assertSee('TOTAL PAYABLE');
        $response->assertSee('₹251.32');
    }

    public function test_selecting_less_than_1_product_fails_validation(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'phone' => '9876543210',
            'status' => User::STATUS_PENDING,
            'address' => 'Bhubaneswar',
        ]);

        // Submit 0 products
        $response = $this->actingAs($user)
            ->postJson(route('subscription.checkout'), [
                'products' => [],
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['products']);
    }

    public function test_selecting_invalid_product_ids_fails_validation(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'phone' => '9876543210',
            'status' => User::STATUS_PENDING,
            'address' => 'Bhubaneswar',
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('subscription.checkout'), [
                'products' => [9999],
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['products.0']);
    }

    public function test_selecting_at_least_1_valid_product_creates_pending_subscription_and_payment(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'phone' => '9876543210',
            'status' => User::STATUS_PENDING,
            'address' => 'Bhubaneswar',
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('subscription.checkout'), [
                'products' => [1, 2, 3],
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'payment' => [
                'amount' => 200,
                'currency' => 'INR',
            ],
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'amount' => 200,
            'status' => Subscription::STATUS_PENDING,
        ]);

        $subscription = Subscription::where('user_id', $user->id)->first();
        $this->assertCount(3, $subscription->products);

        $this->assertDatabaseHas('subscription_payments', [
            'subscription_id' => $subscription->id,
            'user_id' => $user->id,
            'amount' => 200,
            'status' => SubscriptionPayment::STATUS_PENDING,
        ]);
    }

    public function test_successful_payment_verification_activates_user_and_subscription(): void
    {
        $user = User::create([
            'name' => 'Payment User',
            'phone' => '9876543210',
            'status' => User::STATUS_PENDING,
            'address' => 'Bhubaneswar',
        ]);

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'amount' => 200,
            'status' => Subscription::STATUS_PENDING,
        ]);
        $subscription->products()->sync([1, 2, 3, 4]);

        $payment = SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'user_id' => $user->id,
            'order_reference' => 'SUB-TESTORDER123',
            'amount' => 200,
            'status' => SubscriptionPayment::STATUS_PENDING,
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('subscription.payment.verify'), [
                'order_reference' => 'SUB-TESTORDER123',
                'status' => 'success',
                'transaction_id' => 'TXN-RAZORPAY-999',
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'redirect_url' => route('courses.index'),
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscription->id,
            'status' => Subscription::STATUS_ACTIVE,
        ]);

        $this->assertDatabaseHas('subscription_payments', [
            'id' => $payment->id,
            'status' => SubscriptionPayment::STATUS_SUCCESS,
            'gateway_transaction_id' => 'TXN-RAZORPAY-999',
        ]);
    }

    public function test_payment_verification_is_idempotent(): void
    {
        $user = User::create([
            'name' => 'Idempotent User',
            'phone' => '9876543210',
            'status' => User::STATUS_ACTIVE,
            'address' => 'Bhubaneswar',
        ]);

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'amount' => 200,
            'status' => Subscription::STATUS_ACTIVE,
            'activated_at' => now(),
        ]);

        $payment = SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'user_id' => $user->id,
            'order_reference' => 'SUB-IDEMPOTENT1',
            'gateway_transaction_id' => 'TXN-EXISTING-001',
            'amount' => 200,
            'status' => SubscriptionPayment::STATUS_SUCCESS,
            'paid_at' => now(),
        ]);

        // Repeat verification callback
        $response = $this->actingAs($user)
            ->postJson(route('subscription.payment.verify'), [
                'order_reference' => 'SUB-IDEMPOTENT1',
                'status' => 'success',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'status' => User::STATUS_ACTIVE,
        ]);
    }

    public function test_failed_or_cancelled_payment_keeps_user_pending(): void
    {
        $user = User::create([
            'name' => 'Failed Payment User',
            'phone' => '9876543210',
            'status' => User::STATUS_PENDING,
            'address' => 'Bhubaneswar',
        ]);

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'amount' => 200,
            'status' => Subscription::STATUS_PENDING,
        ]);

        $payment = SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'user_id' => $user->id,
            'order_reference' => 'SUB-FAIL12345',
            'amount' => 200,
            'status' => SubscriptionPayment::STATUS_PENDING,
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('subscription.payment.verify'), [
                'order_reference' => 'SUB-FAIL12345',
                'status' => 'cancelled',
            ]);

        $response->assertStatus(422);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'status' => User::STATUS_PENDING,
        ]);

        $this->assertDatabaseHas('subscription_payments', [
            'id' => $payment->id,
            'status' => SubscriptionPayment::STATUS_CANCELLED,
        ]);
    }

    public function test_active_user_accessing_subscription_page_is_redirected_to_dashboard(): void
    {
        $user = User::create([
            'name' => 'Active User',
            'phone' => '9876543210',
            'status' => User::STATUS_ACTIVE,
            'address' => 'Bhubaneswar',
        ]);

        $response = $this->actingAs($user)->get(route('subscription.show'));

        $response->assertRedirect(route('dashboard'));
    }

    public function test_active_user_can_access_dashboard(): void
    {
        $user = User::create([
            'name' => 'Active User',
            'phone' => '9876543210',
            'status' => User::STATUS_ACTIVE,
            'address' => 'Bhubaneswar',
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Welcome to SKOP-X, Active User');
    }

    public function test_simulated_payment_driver_is_refused_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->assertFalse(app(SubscriptionPaymentService::class)->isSimulationEnabled());
    }

    public function test_browser_reported_success_does_not_activate_account_when_simulation_is_disabled(): void
    {
        config(['payment.default' => 'none']);

        $user = User::factory()->create(['status' => User::STATUS_PENDING]);
        $subscription = Subscription::create([
            'user_id' => $user->id,
            'amount' => 200,
            'status' => Subscription::STATUS_PENDING,
        ]);
        $payment = SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'user_id' => $user->id,
            'order_reference' => 'SUB-FORGED12345',
            'amount' => 200,
            'status' => SubscriptionPayment::STATUS_PENDING,
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('subscription.payment.verify'), [
                'order_reference' => 'SUB-FORGED12345',
                'status' => 'success',
                'transaction_id' => 'TXN-FORGED',
            ]);

        $response->assertStatus(422);
        $this->assertSame(User::STATUS_PENDING, $user->fresh()->status);
        $this->assertSame(Subscription::STATUS_PENDING, $subscription->fresh()->status);
        $this->assertSame(SubscriptionPayment::STATUS_PENDING, $payment->fresh()->status);
    }

    public function test_returning_pending_user_login_redirects_to_subscription(): void
    {
        $user = User::create([
            'name' => 'Pending Login User',
            'phone' => '9876543210',
            'status' => User::STATUS_PENDING,
            'address' => 'Bhubaneswar',
        ]);

        Otp::create([
            'phone' => '9876543210',
            'otp_hash' => Hash::make('123456'),
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->post(route('login.submit'), [
            'phone' => '9876543210',
            'otp' => '123456',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertTrue(auth()->check());
    }

    public function test_returning_active_user_login_redirects_to_dashboard(): void
    {
        $user = User::create([
            'name' => 'Active Login User',
            'phone' => '9876543210',
            'status' => User::STATUS_ACTIVE,
            'address' => 'Bhubaneswar',
        ]);

        Otp::create([
            'phone' => '9876543210',
            'otp_hash' => Hash::make('123456'),
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->post(route('login.submit'), [
            'phone' => '9876543210',
            'otp' => '123456',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertTrue(auth()->check());
    }

    public function test_active_user_can_download_subscription_receipt_pdf(): void
    {
        $user = User::create([
            'name' => 'Active PDF User',
            'phone' => '9876543210',
            'status' => User::STATUS_ACTIVE,
            'address' => 'Bhubaneswar',
        ]);

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'amount' => 200,
            'status' => Subscription::STATUS_ACTIVE,
            'activated_at' => now(),
        ]);

        $payment = SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'user_id' => $user->id,
            'order_reference' => 'SUB-PDFTEST123',
            'gateway_transaction_id' => 'TXN-PDF-999',
            'amount' => 200,
            'status' => SubscriptionPayment::STATUS_SUCCESS,
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('subscription.receipt.download'));

        $response->assertStatus(200);
        $this->assertEquals('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('SkopX_Subscription_Receipt_SUB-PDFTEST123.pdf', $response->headers->get('content-disposition'));
    }

    public function test_user_can_upload_profile_photo_and_download_id_card(): void
    {
        Storage::fake('public');

        $user = User::create([
            'name' => 'Profile User',
            'phone' => '9876543210',
            'status' => User::STATUS_ACTIVE,
            'address' => 'Bhubaneswar',
            'referral_code' => 'THK123456',
        ]);

        $file = UploadedFile::fake()->image('avatar.jpg', 300, 300);

        $response = $this->actingAs($user)->put(route('dashboard.profile.update'), [
            'name' => 'Profile User Updated',
            'address' => 'New Address Bhubaneswar',
            'profile_photo' => $file,
        ]);

        $response->assertRedirect(route('dashboard.profile'));

        $user->refresh();
        $this->assertNotNull($user->profile_photo);
        Storage::disk('public')->assertExists($user->profile_photo);

        $downloadResponse = $this->actingAs($user)->get(route('dashboard.idcard.download'));
        $downloadResponse->assertStatus(200);
        $this->assertEquals('application/pdf', $downloadResponse->headers->get('content-type'));
    }

    public function test_user_can_access_referrals_list_page(): void
    {
        $referrer = User::create([
            'name' => 'Referrer User',
            'phone' => '9876543210',
            'status' => User::STATUS_ACTIVE,
            'address' => 'Bhubaneswar',
            'referral_code' => 'THK999888',
        ]);

        $referred1 = User::create([
            'name' => 'Referred Member One',
            'phone' => '9876543211',
            'status' => User::STATUS_ACTIVE,
            'address' => 'Cuttack',
            'referred_by_id' => $referrer->id,
        ]);

        $referred2 = User::create([
            'name' => 'Referred Member Two',
            'phone' => '9876543212',
            'status' => User::STATUS_PENDING,
            'address' => 'Puri',
            'referred_by_id' => $referrer->id,
        ]);

        $response = $this->actingAs($referrer)->get(route('dashboard.referrals'));

        $response->assertStatus(200);
        $response->assertSee('My Referral List');
        $response->assertSee('Referred Member One');
        $response->assertSee('Referred Member Two');
        $response->assertSee('Active (Subscribed)');
        $response->assertSee('Pending (Unsubscribed)');
    }
}
