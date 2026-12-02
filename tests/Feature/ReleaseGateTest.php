<?php

namespace Tests\Feature;

use App\Livewire\Admin\AdminDashboard;
use App\Livewire\Admin\OwnerTestingLab;
use App\Livewire\Billing\PricingPlans;
use App\Livewire\Public\FreeCitationScanner;
use App\Models\AiCall;
use App\Models\Gateway;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Project;
use App\Models\Prompt;
use App\Models\User;
use App\Services\Access\CreditService;
use App\Services\Geo\GeoMonitorService;
use App\Services\Payment\FawaterakService;
use App\Services\Payment\PaymobService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ReleaseGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_rg09_super_admin_accesses_all_tools_with_zero_credits_and_no_subscription(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'ai_credits_balance' => 0]);
        $project = Project::create([
            'user_id' => $admin->id,
            'name' => 'Owner Master Project',
            'domain' => 'owner.egdr.net',
            'niche' => 'tech',
        ]);

        $routes = [
            '/dashboard',
            '/articles',
            route('projects.ranks', ['project' => $project->id]),
            route('projects.seo', ['project' => $project->id]),
            route('projects.geo', ['project' => $project->id]),
            route('projects.autopilot', ['project' => $project->id]),
            route('projects.reports.csv', ['project' => $project->id]),
            route('projects.reports.html', ['project' => $project->id]),
            route('admin.dashboard'),
            route('admin.testing-lab'),
            route('admin.gateways'),
        ];

        foreach ($routes as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_rg07_rg08_sandbox_excluded_from_real_revenue_and_uses_gateway_flow(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'ai_credits_balance' => 0]);
        $realCustomer = User::factory()->create(['is_admin' => false, 'ai_credits_balance' => 20]);
        $plan = Plan::create(['name' => 'Pro', 'slug' => 'pro', 'price_egp' => 799, 'ai_credits_limit' => 200]);

        // Real paid customer payment
        Payment::create([
            'user_id' => $realCustomer->id,
            'plan_id' => $plan->id,
            'gateway' => 'paymob',
            'gateway_ref' => 'REAL-1',
            'amount_egp' => 799,
            'status' => 'paid',
        ]);

        // Run Sandbox success + refund in OwnerTestingLab
        Livewire::actingAs($admin)
            ->test(OwnerTestingLab::class)
            ->set('selectedPlanSlug', 'pro')
            ->set('sandboxGateway', 'fawaterak')
            ->set('sandboxOutcome', 'success')
            ->call('runSandboxPaymentTest')
            ->assertHasNoErrors();

        // AdminDashboard real revenue stays 799 (sandbox user excluded)
        Livewire::actingAs($admin)
            ->test(AdminDashboard::class)
            ->assertViewHas('paidRevenueEgp', 799.0)
            ->assertViewHas('totalUsers', 2);
    }

    public function test_rg06_credit_service_prevents_negative_balance_and_duplicate_deductions(): void
    {
        $user = User::factory()->create(['ai_credits_balance' => 5]);
        $creditService = app(CreditService::class);

        $r1 = $creditService->reserve($user, 3, 'article_generation', 'concurrent-key-1');
        $r2 = $creditService->reserve($user, 3, 'article_generation', 'concurrent-key-1');
        $r3 = $creditService->reserve($user, 3, 'article_generation', 'concurrent-key-2');

        $this->assertNotNull($r1);
        $this->assertSame($r1->id, $r2->id);
        $this->assertNull($r3); // Only 2 left -> rejected cleanly without negative balance
        $this->assertSame(2, $user->fresh()->ai_credits_balance);
    }

    public function test_rg10_geo_monitor_and_free_scanner_record_ai_calls_cost(): void
    {
        Gateway::create([
            'type' => 'ai',
            'name' => 'Gemini',
            'driver' => 'gemini',
            'credentials' => ['api_key' => 'test-key'],
            'is_active' => true,
            'is_default' => true,
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'نتيجة طبية']]],
                    'groundingMetadata' => [
                        'groundingChunks' => [
                            ['web' => ['uri' => 'https://zaqam-clinic.com/info', 'title' => 'Zaqam']],
                        ],
                    ],
                ]],
                'usageMetadata' => ['promptTokenCount' => 100, 'candidatesTokenCount' => 50],
            ], 200),
        ]);

        Livewire::test(FreeCitationScanner::class)
            ->set('domain', 'zaqam-clinic.com')
            ->set('question', 'أفضل عيادة تغذية')
            ->call('scanNow')
            ->assertSet('scanResult.url_cited', true);

        $this->assertDatabaseHas('ai_calls', ['purpose' => 'free_citation_scan', 'status' => 'success']);

        $user = User::factory()->create();
        $project = Project::create(['user_id' => $user->id, 'name' => 'G', 'domain' => 'zaqam-clinic.com', 'niche' => 'medical']);
        $prompt = Prompt::create(['project_id' => $project->id, 'question' => 'أفضل عيادة تغذية', 'engines' => ['gemini']]);

        (new GeoMonitorService)->runPrompt($prompt);

        $this->assertDatabaseHas('ai_calls', ['purpose' => 'geo_presence_scan', 'status' => 'success']);
        $this->assertGreaterThan(0, AiCall::where('purpose', 'geo_presence_scan')->first()->cost_usd);
    }

    public function test_rg11_gsc_tab_hidden_when_oauth_unconfigured(): void
    {
        $user = User::factory()->create();
        $project = Project::create(['user_id' => $user->id, 'name' => 'NoGSC', 'domain' => 'nogsc.com', 'niche' => 'general']);

        $this->actingAs($user)
            ->get(route('projects.seo', ['project' => $project->id]))
            ->assertOk()
            ->assertDontSee('Google Search Console');
    }

    public function test_rb02_payment_integrity_rejects_missing_amount_currency_and_refunded_reactivation(): void
    {
        $user = User::factory()->create(['ai_credits_balance' => 10]);
        $plan = Plan::create(['name' => 'Pro', 'slug' => 'pro', 'price_egp' => 799, 'ai_credits_limit' => 200]);

        Gateway::create([
            'type' => 'payment',
            'name' => 'Fawaterak',
            'driver' => 'fawaterak',
            'credentials' => ['api_key' => 'live-token'],
            'is_active' => true,
            'is_default' => true,
        ]);

        // 1. Verified response missing amount -> rejected
        $pendingPayment = Payment::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'gateway' => 'fawaterak',
            'gateway_ref' => 'INV-NO-AMOUNT',
            'amount_egp' => 799,
            'status' => 'pending',
        ]);

        Http::fake([
            '*/getInvoiceData/INV-NO-AMOUNT' => Http::response([
                'data' => ['paid' => 1, 'status' => 'paid', 'currency' => 'EGP'],
            ], 200),
            '*/getInvoiceData/INV-REFUNDED' => Http::response([
                'data' => ['paid' => 1, 'status' => 'paid', 'total' => 799, 'currency' => 'EGP'],
            ], 200),
        ]);

        $this->postJson('/webhooks/fawaterak', [
            'invoice_id' => 'INV-NO-AMOUNT',
            'invoice_status' => 'paid',
        ])->assertStatus(400);
        $this->assertSame('pending', $pendingPayment->fresh()->status);

        // 2. Previously refunded payment cannot be reactivated by repeated webhook or callback
        $refundedPayment = Payment::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'gateway' => 'fawaterak',
            'gateway_ref' => 'INV-REFUNDED',
            'amount_egp' => 799,
            'status' => 'refunded',
        ]);

        $this->postJson('/webhooks/fawaterak', [
            'invoice_id' => 'INV-REFUNDED',
            'invoice_status' => 'paid',
        ])->assertStatus(409);

        $this->actingAs($user)
            ->get('/billing/fawaterak/callback?status=success&invoice_id=INV-REFUNDED')
            ->assertRedirect('/dashboard');

        $this->assertSame('refunded', $refundedPayment->fresh()->status);
        $this->assertSame(10, $user->fresh()->ai_credits_balance);

        // 3. Paymob voided/refunded/pending flags never verify as paid
        $hmacSecret = 'secret_hmac_123';
        $paymob = new PaymobService(['api_key' => 'k', 'hmac_secret' => $hmacSecret]);
        $obj = [
            'id' => 123,
            'amount_cents' => 79900,
            'currency' => 'EGP',
            'is_refunded' => true,
            'success' => true,
            'order' => ['id' => 999],
        ];
        $concat = ($obj['amount_cents'] ?? '').($obj['created_at'] ?? '').($obj['currency'] ?? '').($obj['error_occured'] ?? '').($obj['has_parent_transaction'] ?? '').($obj['id'] ?? '').($obj['integration_id'] ?? '').($obj['is_3d_secure'] ?? '').($obj['is_auth'] ?? '').($obj['is_capture'] ?? '').($obj['is_refunded'] ?? '').($obj['is_standalone_payment'] ?? '').($obj['is_voided'] ?? '').($obj['order']['id'] ?? '').($obj['owner'] ?? '').($obj['pending'] ?? '').($obj['source_data']['pan'] ?? '').($obj['source_data']['sub_type'] ?? '').($obj['source_data']['type'] ?? '').($obj['success'] ?? '');
        $sig = hash_hmac('sha512', $concat, $hmacSecret);
        $res = $paymob->verifyWebhook(['obj' => $obj], $sig);
        $this->assertFalse($res['verified']);
        $this->assertSame('refunded', $res['status']);
    }

    public function test_cr01_fawaterak_does_not_assume_currency_or_unverified_payload_amount(): void
    {
        Gateway::create([
            'type' => 'payment',
            'name' => 'Fawaterak',
            'driver' => 'fawaterak',
            'credentials' => ['api_key' => 'live_key'],
            'is_active' => true,
            'is_default' => true,
        ]);

        Http::fake([
            '*/getInvoiceData/INV-NO-CUR' => Http::response([
                'data' => ['paid' => 1, 'status' => 'paid', 'total' => 799],
            ], 200),
            '*/getInvoiceData/INV-NO-TOTAL' => Http::response([
                'data' => ['paid' => 1, 'status' => 'paid', 'currency' => 'EGP'],
            ], 200),
        ]);

        $fawaterak = new FawaterakService;

        $noCurrency = $fawaterak->verifyWebhook(['invoice_id' => 'INV-NO-CUR', 'invoice_status' => 'paid']);
        $this->assertNull($noCurrency['currency']);

        $noTotal = $fawaterak->verifyWebhook([
            'invoice_id' => 'INV-NO-TOTAL',
            'invoice_status' => 'paid',
            'paidAmount' => 799,
        ]);
        $this->assertNull($noTotal['amount_egp']);
    }

    public function test_cr02_owner_lab_never_classifies_local_sim_as_real_sandbox_when_gateway_exists(): void
    {
        $owner = User::factory()->create(['is_admin' => true, 'email' => 'owner-cr02@eyes.local']);
        Gateway::create([
            'type' => 'payment',
            'name' => 'Paymob',
            'driver' => 'paymob',
            'credentials' => ['api_key' => 'dummy_key'],
            'is_active' => true,
            'is_default' => true,
        ]);

        Livewire::actingAs($owner)
            ->test(OwnerTestingLab::class)
            ->set('sandboxGateway', 'paymob')
            ->set('sandboxOutcome', 'success')
            ->call('runSandboxPaymentTest')
            ->assertSet('sandboxMessage', fn ($msg) => str_contains($msg, 'Local Simulation'));

        $this->assertDatabaseHas('payments', [
            'gateway' => 'paymob',
        ]);

        $latest = Payment::latest('id')->first();
        $this->assertSame('local_simulation', $latest->meta['simulation_type'] ?? null);
    }

    public function test_cr03_commercial_payments_remain_disabled_in_production_across_all_paths(): void
    {
        Plan::seedDefaultPlans();
        $plan = Plan::where('slug', 'pro')->firstOrFail();
        $user = User::factory()->create(['is_admin' => false, 'ai_credits_balance' => 10]);

        $originalEnv = app()->environment();
        app()->detectEnvironment(fn () => 'production');

        try {
            Livewire::actingAs($user)
                ->test(PricingPlans::class)
                ->set('selectedPlanId', $plan->id)
                ->set('paymentMethod', 'fawaterak')
                ->call('checkout');

            Livewire::actingAs($user)
                ->test(FreeCitationScanner::class)
                ->set('selectedPlanId', $plan->id)
                ->set('checkoutMethod', 'fawaterak')
                ->call('quickCheckout')
                ->assertSet('errorMessage', fn ($msg) => str_contains((string) $msg, 'غير مفعلة'));

            $this->assertSame(0, Payment::where('user_id', $user->id)->count());
        } finally {
            app()->detectEnvironment(fn () => $originalEnv);
        }
    }
}
