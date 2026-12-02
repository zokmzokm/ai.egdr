<?php

namespace Tests\Feature;

use App\Livewire\Billing\PricingPlans;
use App\Models\Gateway;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use App\Services\Payment\FawaterakService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class FawaterakPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_fawaterak_initiate_payment_mock_mode(): void
    {
        $fawaterak = new FawaterakService;
        $result = $fawaterak->initiatePayment(150.00, [
            'name' => 'أحمد إبراهيم',
            'email' => 'ahmed@example.com',
            'phone' => '01012345678',
        ], ['plan_name' => 'باقة النمو']);

        $this->assertNotEmpty($result['redirect_url']);
        $this->assertNotEmpty($result['payment_id']);
        $this->assertNotEmpty($result['gateway_ref']);
        $this->assertStringContainsString('amount=150', $result['redirect_url']);
    }

    public function test_fawaterak_initiate_payment_with_api_token(): void
    {
        Http::fake([
            'https://app.fawaterk.com/api/v2/createInvoiceLink' => Http::response([
                'status' => 'success',
                'data' => [
                    'url' => 'https://app.fawaterk.com/invoice/INV_TEST_9988',
                    'invoiceId' => 998877,
                    'invoiceKey' => 'key_secret_abc123',
                ],
            ], 200),
        ]);

        $gateway = Gateway::create([
            'type' => 'payment',
            'name' => 'Fawaterak Live',
            'driver' => 'fawaterak',
            'credentials' => ['api_key' => 'test_fawaterak_bearer_token'],
            'settings' => ['sandbox' => false],
            'is_active' => true,
            'is_default' => true,
        ]);

        $fawaterak = new FawaterakService;
        $result = $fawaterak->initiatePayment(299.00, [
            'name' => 'محمود كمال',
            'email' => 'mahmoud@example.com',
            'phone' => '01123456789',
        ], ['plan_name' => 'باقة المحترفين']);

        $this->assertEquals('https://app.fawaterk.com/invoice/INV_TEST_9988', $result['redirect_url']);
        $this->assertEquals('998877', $result['payment_id']);
        $this->assertEquals('key_secret_abc123', $result['invoice_key']);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://app.fawaterk.com/api/v2/createInvoiceLink' &&
                   $request['cartTotal'] === '299' &&
                   $request['customer']['email'] === 'mahmoud@example.com';
        });
    }

    public function test_fawaterak_test_connection(): void
    {
        Http::fake([
            'https://app.fawaterk.com/api/v2/getPaymentmethods' => Http::response([
                'status' => 'success',
                'data' => [
                    ['paymentId' => 1, 'name_ar' => 'فودافون كاش'],
                    ['paymentId' => 2, 'name_ar' => 'فيزا / ماستركارد'],
                    ['paymentId' => 3, 'name_ar' => 'فوري'],
                ],
            ], 200),
        ]);

        $fawaterak = new FawaterakService(['api_key' => 'valid_token']);
        $result = $fawaterak->testConnection();

        $this->assertTrue($result['success']);
        $this->assertEquals(3, $result['methods_count']);
        $this->assertContains('فودافون كاش', $result['methods']);
    }

    public function test_user_can_checkout_with_fawaterak_in_pricing_plans(): void
    {
        Plan::seedDefaultPlans();
        $plan = Plan::where('slug', 'pro')->first();

        $user = User::factory()->create([
            'name' => 'عمرو دياب',
            'email' => 'amr@example.com',
            'password' => bcrypt('password123'),
            'ai_credits_balance' => 10,
        ]);

        Livewire::actingAs($user)
            ->test(PricingPlans::class)
            ->set('selectedPlanId', $plan->id)
            ->set('paymentMethod', 'fawaterak')
            ->call('checkout')
            ->assertRedirect();

        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'gateway' => 'fawaterak',
            'status' => 'pending',
            'amount_egp' => $plan->price_egp,
        ]);
    }

    public function test_fawaterak_webhook_activates_subscription_and_credits(): void
    {
        Plan::seedDefaultPlans();
        $plan = Plan::where('slug', 'basic')->first();

        $user = User::factory()->create([
            'name' => 'طارق يحيى',
            'email' => 'tarek@example.com',
            'password' => bcrypt('password123'),
            'ai_credits_balance' => 0,
        ]);

        $payment = Payment::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'gateway' => 'fawaterak',
            'gateway_ref' => '998811',
            'amount_egp' => $plan->price_egp,
            'type' => 'subscription',
            'status' => 'pending',
        ]);

        // Post to Fawaterak Webhook endpoint
        $response = $this->postJson('/webhooks/fawaterak', [
            'invoice_id' => 998811,
            'invoice_status' => 'paid',
            'paidAmount' => $plan->price_egp,
            'currency' => 'EGP',
            'payment_method' => 'Vodafone Cash',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);

        $payment->refresh();
        $this->assertEquals('paid', $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertNotNull($payment->subscription_id);

        $user->refresh();
        // Plan credits should be incremented
        $this->assertEquals($plan->ai_credits_limit, $user->ai_credits_balance);
    }

    public function test_fawaterak_callback_route_redirects_and_fulfills(): void
    {
        Plan::seedDefaultPlans();
        $plan = Plan::where('slug', 'pro')->first();

        $user = User::factory()->create([
            'name' => 'محمد صلاح',
            'email' => 'salah@example.com',
            'password' => bcrypt('password123'),
            'ai_credits_balance' => 5,
        ]);

        $payment = Payment::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'gateway' => 'fawaterak',
            'gateway_ref' => 'INV_774411',
            'amount_egp' => $plan->price_egp,
            'type' => 'subscription',
            'status' => 'pending',
        ]);

        Gateway::create([
            'type' => 'payment',
            'name' => 'Fawaterak Live',
            'driver' => 'fawaterak',
            'credentials' => ['api_key' => 'test_fawaterak_bearer_token'],
            'settings' => ['sandbox' => false],
            'is_active' => true,
            'is_default' => true,
        ]);

        Http::fake([
            'https://app.fawaterk.com/api/v2/getInvoiceData/INV_774411' => Http::response([
                'status' => 'success',
                'data' => [
                    'paid' => 1,
                    'status' => 'paid',
                    'total' => $plan->price_egp,
                    'currency' => 'EGP',
                ],
            ], 200),
        ]);

        $response = $this->actingAs($user)->get('/billing/fawaterak/callback?status=success&invoice_id=INV_774411');

        $response->assertRedirect(route('dashboard'));

        $payment->refresh();
        $this->assertEquals('paid', $payment->status);

        $user->refresh();
        $this->assertEquals(5 + $plan->ai_credits_limit, $user->ai_credits_balance);
    }
}
