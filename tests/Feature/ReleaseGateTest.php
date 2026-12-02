<?php

namespace Tests\Feature;

use App\Livewire\Admin\AdminDashboard;
use App\Livewire\Admin\OwnerTestingLab;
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
}
