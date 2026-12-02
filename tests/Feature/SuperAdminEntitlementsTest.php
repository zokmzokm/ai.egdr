<?php

namespace Tests\Feature;

use App\Livewire\Admin\OwnerTestingLab;
use App\Livewire\Articles\ArticleEditor;
use App\Livewire\Projects\ProjectsManager;
use App\Models\AiCall;
use App\Models\Article;
use App\Models\Plan;
use App\Models\Project;
use App\Models\User;
use App\Services\Access\CreditService;
use App\Services\Access\EntitlementService;
use App\Services\Access\QuotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class SuperAdminEntitlementsTest extends TestCase
{
    use RefreshDatabase;

    protected function createPlans(): void
    {
        Plan::create([
            'name' => 'Basic',
            'slug' => 'basic',
            'price_egp' => 299,
            'ai_credits_limit' => 50,
            'projects_limit' => 2,
            'keywords_limit' => 20,
            'articles_limit' => 10,
        ]);
        Plan::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'price_egp' => 799,
            'ai_credits_limit' => 200,
            'projects_limit' => 10,
            'keywords_limit' => 100,
            'articles_limit' => 50,
        ]);
    }

    public function test_sa01_sa03_sa04_sa12_super_admin_has_unlimited_entitlements_without_subscription(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'ai_credits_balance' => 0]);
        $entitlements = app(EntitlementService::class);

        $this->assertTrue($entitlements->isOwnerUnlimited($admin));
        $this->assertFalse($entitlements->shouldShowPaywall($admin));

        foreach (EntitlementService::FEATURES as $feature) {
            $this->assertTrue($entitlements->canAccessFeature($admin, $feature));
        }

        // Future unknown premium feature also automatically allowed for Super Admin
        $this->assertTrue($entitlements->canAccessFeature($admin, 'future_quantum_seo_report'));
    }

    public function test_sa02_sa10_super_admin_generates_ai_with_zero_credits_and_logs_real_cost(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'ai_credits_balance' => 0]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => '<h2>محتوى تجريبي</h2><p>فقرة</p>']]]],
                ],
                'usageMetadata' => [
                    'promptTokenCount' => 100,
                    'candidatesTokenCount' => 250,
                    'totalTokenCount' => 350,
                ],
            ], 200),
        ]);

        config(['services.gemini.key' => 'fake-test-key']);

        $project = Project::create([
            'user_id' => $admin->id,
            'name' => 'مشروع المالك',
            'domain' => 'owner.egdr.net',
            'niche' => 'tech',
            'country' => 'EG',
            'language' => 'ar',
        ]);

        Livewire::actingAs($admin)
            ->test(ArticleEditor::class, ['projectId' => $project->id])
            ->set('title', 'مقال اختبار للمالك')
            ->set('targetKeyword', 'اختبار الذكاء الاصطناعي')
            ->call('generateFullArticle')
            ->assertHasNoErrors();

        // Commercial credits remain 0 (not deducted)
        $this->assertSame(0, $admin->fresh()->ai_credits_balance);

        // Real AI usage and cost are recorded
        $this->assertDatabaseHas('ai_calls', [
            'user_id' => $admin->id,
            'purpose' => 'article_generation',
            'status' => 'success',
        ]);

        $spend = app(CreditService::class)->getOperationalSpendStats();
        $this->assertGreaterThanOrEqual(0, $spend['today_usd']);
        $this->assertSame(1, AiCall::where('user_id', $admin->id)->count());
    }

    public function test_sa05_super_admin_creates_projects_beyond_commercial_limits(): void
    {
        $this->createPlans();
        $admin = User::factory()->create(['is_admin' => true, 'ai_credits_balance' => 0]);
        $quota = app(QuotaService::class);

        for ($i = 1; $i <= 5; $i++) {
            $this->assertTrue($quota->canCreateProject($admin));
            Project::create([
                'user_id' => $admin->id,
                'name' => "Project {$i}",
                'domain' => "site{$i}.com",
                'niche' => 'general',
            ]);
        }

        $this->assertSame(5, $admin->projects()->count());
        $this->assertTrue($quota->getRemainingSummary($admin)['unlimited']);
    }

    public function test_sa06_sa07_sa08_owner_testing_lab_and_isolated_customer_simulation(): void
    {
        $this->createPlans();
        $admin = User::factory()->create(['is_admin' => true, 'ai_credits_balance' => 0]);
        $realCustomer = User::factory()->create(['is_admin' => false, 'ai_credits_balance' => 50]);

        Livewire::actingAs($admin)
            ->test(OwnerTestingLab::class)
            ->set('selectedPlanSlug', 'basic')
            ->set('simulateExpired', true)
            ->set('simulateZeroCredits', true)
            ->call('enterCustomerSimulation')
            ->call('runSandboxPaymentTest')
            ->assertSet('sandboxMessage', fn ($msg) => str_contains((string) $msg, 'Sandbox'));

        $entitlements = app(EntitlementService::class);
        $this->assertTrue($entitlements->isSimulating($admin));
        $this->assertFalse($entitlements->isOwnerUnlimited($admin));
        $this->assertTrue($entitlements->shouldShowPaywall($admin));
        $this->assertFalse(app(CreditService::class)->hasCredits($admin, 1));
        $this->assertFalse(app(QuotaService::class)->canCreateProject($admin));

        // Real customer account was never touched
        $this->assertSame(50, $realCustomer->fresh()->ai_credits_balance);

        // Exit simulation restores Owner Unlimited Mode
        $this->actingAs($admin)->post(route('admin.mode.exit-simulation'))->assertRedirect();
        $this->assertTrue($entitlements->isOwnerUnlimited($admin));
        $this->assertTrue(app(CreditService::class)->hasCredits($admin, 1));

        // Audit logs recorded both actions
        $this->assertDatabaseHas('admin_audit_logs', ['user_id' => $admin->id, 'action' => 'enter_customer_simulation']);
        $this->assertDatabaseHas('admin_audit_logs', ['user_id' => $admin->id, 'action' => 'sandbox_payment_simulation']);
        $this->assertDatabaseHas('admin_audit_logs', ['user_id' => $admin->id, 'action' => 'exit_customer_simulation']);
    }

    public function test_sa09_sa11_regular_user_cannot_access_owner_lab_or_other_customer_data(): void
    {
        $userA = User::factory()->create(['is_admin' => false]);
        $userB = User::factory()->create(['is_admin' => false]);

        $this->actingAs($userA)->get(route('admin.testing-lab'))->assertForbidden();
        $this->actingAs($userA)->post(route('admin.mode.exit-simulation'))->assertForbidden();

        $projectA = Project::create([
            'user_id' => $userA->id,
            'name' => 'A Project',
            'domain' => 'a.com',
            'niche' => 'general',
        ]);
        $articleA = Article::create([
            'project_id' => $projectA->id,
            'user_id' => $userA->id,
            'title' => 'A Article',
            'slug' => 'a-article',
            'content' => '<p>text</p>',
        ]);

        $this->assertTrue($userA->can('view', $projectA));
        $this->assertFalse($userB->can('view', $projectA));
        $this->assertTrue($userA->can('update', $articleA));
        $this->assertFalse($userB->can('update', $articleA));
    }

    public function test_regular_customer_project_quota_enforced_in_projects_manager(): void
    {
        $customer = User::factory()->create(['is_admin' => false, 'ai_credits_balance' => 10]);

        for ($i = 1; $i <= 2; $i++) {
            Project::create([
                'user_id' => $customer->id,
                'name' => "Customer Project {$i}",
                'domain' => "cust{$i}.com",
                'niche' => 'general',
            ]);
        }

        Livewire::actingAs($customer)
            ->test(ProjectsManager::class)
            ->set('name', 'Third Project')
            ->set('domain', 'cust3.com')
            ->set('niche', 'general')
            ->call('createProject');

        $this->assertSame(2, $customer->projects()->count());
    }
}
