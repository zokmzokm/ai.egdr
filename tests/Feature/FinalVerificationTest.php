<?php

namespace Tests\Feature;

use App\Livewire\Admin\OwnerTestingLab;
use App\Livewire\Billing\PricingPlans;
use App\Models\Gateway;
use App\Models\Keyword;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Project;
use App\Models\Prompt;
use App\Models\RankSnapshot;
use App\Models\User;
use App\Services\Ai\GeminiAiProvider;
use App\Services\Ai\OpenAiProvider;
use App\Services\Geo\GeoAnalyticsService;
use App\Services\Geo\GeoMonitorService;
use App\Services\Payment\PaymobService;
use App\Services\Seo\RankTrackerService;
use App\Services\Serp\SerpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class FinalVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_t01_super_admin_pricing_plans_never_demands_payment_in_unlimited_mode(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'ai_credits_balance' => 0]);
        $plan = Plan::create(['name' => 'Pro', 'slug' => 'pro', 'price_egp' => 799, 'ai_credits_limit' => 200]);

        Livewire::actingAs($admin)
            ->test(PricingPlans::class)
            ->call('selectPlan', $plan->id)
            ->assertSet('showCheckoutModal', false);
    }

    public function test_t02_owner_testing_lab_executes_real_sandbox_activation_invoice_and_refund(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'ai_credits_balance' => 0]);
        $realCustomer = User::factory()->create(['is_admin' => false, 'ai_credits_balance' => 77]);
        Plan::create(['name' => 'Pro', 'slug' => 'pro', 'price_egp' => 799, 'ai_credits_limit' => 200]);

        Livewire::actingAs($admin)
            ->test(OwnerTestingLab::class)
            ->set('selectedPlanSlug', 'pro')
            ->set('sandboxGateway', 'fawaterak')
            ->set('sandboxOutcome', 'success')
            ->call('runSandboxPaymentTest')
            ->assertSet('sandboxMessage', fn ($m) => str_contains((string) $m, 'استرداد كامل'));

        // Isolated sandbox user reconciled back to initial 10 credits after fulfill+refund; real customer untouched
        $sandboxUser = User::where('email', 'sandbox-test@eyes.local')->firstOrFail();
        $this->assertSame(10, $sandboxUser->ai_credits_balance);
        $this->assertSame(77, $realCustomer->fresh()->ai_credits_balance);
        $this->assertDatabaseHas('invoices', ['user_id' => $sandboxUser->id, 'status' => 'refunded']);
    }

    public function test_t03_gemini_fallback_to_direct_prompt_is_marked_llm_only_and_uses_url_host_matching(): void
    {
        Http::fakeSequence()
            ->push(['error' => 'Tool quota'], 429) // googleSearch tool fails
            ->push([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'انظر https://evil-zaqam-clinic.com/fake']]],
                ]],
                'usageMetadata' => ['promptTokenCount' => 20, 'candidatesTokenCount' => 10],
            ], 200);

        $gemini = new GeminiAiProvider(['api_key' => 'test-key']);
        $res = $gemini->inspectPresence('أفضل عيادة', ['zaqam-clinic.com']);

        // Must be LLM_ONLY, and URL inside generated text must NOT count as verified citation
        $this->assertSame('LLM_ONLY', $res['search_mode']);
        $this->assertFalse($res['url_cited']);
        $this->assertEmpty($res['citations']);
    }

    public function test_t03_gemini_verified_grounding_uses_strict_host_parsing(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'توصية طبية']]],
                    'groundingMetadata' => [
                        'groundingChunks' => [
                            ['web' => ['uri' => 'https://not-zaqam-clinic.com/page', 'title' => 'Fake Match']],
                            ['web' => ['uri' => 'https://www.zaqam-clinic.com/services', 'title' => 'Official']],
                        ],
                    ],
                ]],
                'usageMetadata' => ['promptTokenCount' => 30, 'candidatesTokenCount' => 20],
            ], 200),
        ]);

        $gemini = new GeminiAiProvider(['api_key' => 'test-key']);
        $res = $gemini->inspectPresence('أفضل عيادة', ['zaqam-clinic.com']);

        $this->assertSame('VERIFIED_SEARCH_GROUNDED', $res['search_mode']);
        $this->assertTrue($res['url_cited']);
        $this->assertSame('https://www.zaqam-clinic.com/services', $res['citation_url']);
        $this->assertCount(1, $res['competitors']); // not-zaqam-clinic.com is competitor, NOT matched as target!
    }

    public function test_t03_openai_never_claims_verified_search_citation_and_analytics_tracks_failures_separately(): void
    {
        Http::fake([
            'https://api.openai.com/*' => Http::response([
                'choices' => [['message' => ['content' => 'Visit https://zaqam-clinic.com']]],
                'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 10],
            ], 200),
        ]);

        $openai = new OpenAiProvider(['api_key' => 'sk-test']);
        $res = $openai->inspectPresence('test', ['zaqam-clinic.com']);
        $this->assertSame('LLM_ONLY', $res['search_mode']);
        $this->assertFalse($res['url_cited']);

        $user = User::factory()->create();
        $project = Project::create(['user_id' => $user->id, 'name' => 'P', 'domain' => 'p.com', 'niche' => 'general']);
        $prompt = Prompt::create(['project_id' => $project->id, 'question' => 'Q', 'engines' => ['perplexity']]);

        // Unconfigured perplexity -> records FAILED run
        (new GeoMonitorService)->runPrompt($prompt);

        $analytics = (new GeoAnalyticsService)->getProjectAnalytics($project);
        $this->assertSame(0, $analytics['sample_size']);
        $this->assertSame(1, $analytics['failed_runs_count']);
        $this->assertSame(100.0, $analytics['failure_rate']);
    }

    public function test_t04_serp_and_rank_tracker_exclude_synthetic_data_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $user = User::factory()->create();
        $project = Project::create(['user_id' => $user->id, 'name' => 'Prod', 'domain' => 'prod.com', 'niche' => 'general']);
        $kw = Keyword::create(['project_id' => $project->id, 'keyword' => 'كلمة إنتاج']);
        RankSnapshot::create([
            'project_id' => $project->id,
            'keyword_id' => $kw->id,
            'position' => 1,
            'delta' => 0,
            'source' => 'synthetic',
            'checked_at' => now(),
        ]);

        $summary = (new RankTrackerService)->getProjectSummary($project);
        $this->assertSame(0, $summary['ranked_count']);
        $this->assertNull($summary['avg_position']);

        $this->expectException(RuntimeException::class);
        (new SerpService)->fetchSerp('كلمة إنتاج');
    }

    public function test_t05_webhook_rejects_amount_or_currency_mismatch_and_blocks_prod_mock_initiation(): void
    {
        $user = User::factory()->create(['ai_credits_balance' => 0]);
        $plan = Plan::create(['name' => 'Pro', 'slug' => 'pro', 'price_egp' => 799, 'ai_credits_limit' => 200]);
        $payment = Payment::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'gateway' => 'fawaterak',
            'gateway_ref' => 'INV-MISMATCH',
            'amount_egp' => 799,
            'status' => 'pending',
        ]);

        Gateway::create([
            'type' => 'payment',
            'name' => 'Fawaterak',
            'driver' => 'fawaterak',
            'credentials' => ['api_key' => 'live-token'],
            'is_active' => true,
            'is_default' => true,
        ]);

        Http::fake([
            '*/getInvoiceData/INV-MISMATCH' => Http::response([
                'data' => ['paid' => 1, 'status' => 'paid', 'total' => 10, 'currency' => 'EGP'],
            ], 200),
        ]);

        $this->postJson('/webhooks/fawaterak', [
            'invoice_id' => 'INV-MISMATCH',
            'invoice_status' => 'paid',
        ])->assertStatus(400);

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame(0, $user->fresh()->ai_credits_balance);

        // In production, unconfigured gateways must throw instead of returning mock URLs
        $this->app->detectEnvironment(fn () => 'production');
        $this->expectException(RuntimeException::class);
        (new PaymobService(['api_key' => '']))->initiatePayment(100, []);
    }
}
