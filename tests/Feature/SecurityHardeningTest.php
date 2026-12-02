<?php

namespace Tests\Feature;

use App\Livewire\Geo\GeoDashboard;
use App\Livewire\Projects\ProjectsManager;
use App\Livewire\Public\FreeCitationScanner;
use App\Livewire\Public\PublicAnalyticsDashboard;
use App\Models\Gateway;
use App\Models\GeoFix;
use App\Models\Keyword;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Project;
use App\Models\Prompt;
use App\Models\PromptRun;
use App\Models\User;
use App\Services\Payment\FawaterakService;
use App\Services\Payment\PaymobService;
use App\Services\Security\UrlSafetyValidator;
use App\Services\Serp\SerpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_sec01_existing_account_cannot_be_accessed_via_quick_checkout_without_auth(): void
    {
        $admin = User::factory()->create([
            'email' => 'owner@ai.egdr.net',
            'is_admin' => true,
        ]);
        $plan = Plan::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'price_egp' => 799,
            'ai_credits_limit' => 200,
        ]);

        Livewire::test(FreeCitationScanner::class)
            ->set('selectedPlanId', $plan->id)
            ->set('customerName', 'Attacker')
            ->set('customerEmail', 'owner@ai.egdr.net')
            ->set('customerPhone', '01012345678')
            ->call('quickCheckout')
            ->assertHasErrors(['customerEmail']);

        $this->assertGuest();
    }

    public function test_mass_assignment_cannot_set_is_admin_or_credits_on_registration(): void
    {
        $this->post('/register', [
            'name' => 'Hacker',
            'email' => 'hacker@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'is_admin' => 1,
            'ai_credits_balance' => 999999,
        ])->assertRedirect('/dashboard');

        $user = User::where('email', 'hacker@example.com')->firstOrFail();
        $this->assertFalse($user->is_admin);
        $this->assertSame(10, $user->ai_credits_balance);
    }

    public function test_sec02_fawaterak_redirect_callback_cannot_activate_unpaid_subscription(): void
    {
        $user = User::factory()->create(['ai_credits_balance' => 0]);
        $plan = Plan::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'price_egp' => 799,
            'ai_credits_limit' => 200,
        ]);
        $payment = Payment::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'gateway' => 'fawaterak',
            'gateway_ref' => 'INV-UNPAID-123',
            'amount_egp' => 799,
            'status' => 'pending',
        ]);

        // Even with real API token configured, server returns unpaid
        Gateway::create([
            'type' => 'payment',
            'name' => 'Fawaterak',
            'driver' => 'fawaterak',
            'credentials' => ['api_key' => 'live-token'],
            'is_active' => true,
            'is_default' => true,
        ]);

        Http::fake([
            '*/getInvoiceData/INV-UNPAID-123' => Http::response([
                'data' => ['paid' => 0, 'status' => 'pending'],
            ], 200),
        ]);

        $this->actingAs($user)
            ->get('/billing/fawaterak/callback?status=success&invoice_id=INV-UNPAID-123')
            ->assertRedirect('/dashboard');

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame(0, $user->fresh()->ai_credits_balance);
    }

    public function test_sec03_unverified_paymob_and_fawaterak_webhooks_cannot_activate_payment(): void
    {
        $paymob = new PaymobService(['api_key' => 'k', 'hmac_secret' => 'secret123']);
        $res = $paymob->verifyWebhook(['obj' => ['success' => true, 'order' => ['id' => 999]]], null);
        $this->assertFalse($res['verified']);

        // Fawaterak must fail closed if remote verification throws
        Http::fake([
            '*' => Http::response('Gateway Down', 500),
        ]);
        $fawaterak = new FawaterakService(['api_key' => 'live-token']);
        $fawRes = $fawaterak->verifyWebhook(['invoice_id' => '999', 'invoice_status' => 'paid']);
        $this->assertFalse($fawRes['verified']);
    }

    public function test_sec04_duplicate_payment_fulfillment_cannot_duplicate_credits(): void
    {
        $user = User::factory()->create(['ai_credits_balance' => 10]);
        $plan = Plan::create([
            'name' => 'Basic',
            'slug' => 'basic',
            'price_egp' => 299,
            'ai_credits_limit' => 50,
        ]);
        $payment = Payment::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'gateway' => 'paymob',
            'gateway_ref' => 'ORD-101',
            'amount_egp' => 299,
            'status' => 'pending',
        ]);

        PaymobService::fulfillSubscription($payment);
        PaymobService::fulfillSubscription($payment);

        $this->assertSame(60, $user->fresh()->ai_credits_balance);
    }

    public function test_sec05_sec06_cross_user_project_and_geo_fix_access_is_denied(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        $project = Project::create([
            'user_id' => $owner->id,
            'name' => 'Owner Site',
            'domain' => 'owner.com',
            'niche' => 'general',
        ]);
        $keyword = Keyword::create([
            'project_id' => $project->id,
            'keyword' => 'owner keyword',
        ]);
        $prompt = Prompt::create([
            'project_id' => $project->id,
            'question' => 'Who is best?',
        ]);
        $run = PromptRun::create([
            'prompt_id' => $prompt->id,
            'engine' => 'gemini',
            'response_text' => 'test',
            'url_cited' => false,
            'brand_mentioned' => false,
            'run_at' => now(),
        ]);
        $fix = GeoFix::create([
            'project_id' => $project->id,
            'prompt_run_id' => $run->id,
            'fix_content' => ['block' => 'test'],
            'status' => 'detected',
        ]);

        // Cross-user GeoDashboard route denied
        $this->actingAs($attacker)
            ->get(route('projects.geo', ['project' => $project->id]))
            ->assertNotFound();

        // Cross-user keyword analysis denied
        Livewire::actingAs($attacker)
            ->test(ProjectsManager::class)
            ->call('analyzeKeyword', $keyword->id)
            ->assertForbidden();

        // Cross-user GeoFix publish denied
        $this->assertFalse($attacker->can('publish', $fix));
    }

    public function test_sec07_mock_payment_endpoint_is_disabled_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->get('/billing/mock-fawaterak?invoice_id=123')->assertNotFound();
        $this->withoutMiddleware()->post('/billing/mock-fawaterak?invoice_id=123')->assertNotFound();
    }

    public function test_sec08_ssrf_blocks_internal_and_metadata_urls(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UrlSafetyValidator::assertSafeExternalUrl('http://169.254.169.254/latest/meta-data/');
    }

    public function test_sec08_public_analytics_rejects_localhost_ssrf(): void
    {
        Livewire::test(PublicAnalyticsDashboard::class)
            ->set('domain', '127.0.0.1')
            ->call('analyzeSite')
            ->assertHasErrors(['domain']);
    }

    public function test_sec09_gemini_provider_does_not_disable_tls_verification(): void
    {
        $source = file_get_contents(app_path('Services/Ai/GeminiAiProvider.php'));
        $this->assertStringNotContainsString('withoutVerifying', $source);
    }

    public function test_sec10_failed_serp_provider_request_throws_instead_of_fake_success(): void
    {
        Gateway::create([
            'type' => 'serp',
            'name' => 'Serper',
            'driver' => 'serper',
            'credentials' => ['api_key' => 'bad-key'],
            'is_active' => true,
            'is_default' => true,
        ]);

        Http::fake([
            'https://google.serper.dev/search' => Http::response(['message' => 'Unauthorized'], 401),
        ]);

        $this->expectException(RuntimeException::class);
        (new SerpService)->fetchSerp('test keyword');
    }

    public function test_health_endpoint_does_not_leak_internal_versions(): void
    {
        $res = $this->getJson('/health')->assertOk();
        $res->assertJsonMissing(['php' => PHP_VERSION]);
        $res->assertJsonStructure(['app', 'status', 'database', 'cache', 'timestamp']);
    }
}
