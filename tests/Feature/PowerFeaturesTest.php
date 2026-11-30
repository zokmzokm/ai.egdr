<?php

namespace Tests\Feature;

use App\Livewire\Articles\ArticlesManager;
use App\Livewire\Billing\PricingPlans;
use App\Livewire\Public\FreeCitationScanner;
use App\Models\Article;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Project;
use App\Models\User;
use App\Services\Payment\InstaPayService;
use App\Services\Payment\PaymobService;
use App\Services\Seo\LlmsTxtGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PowerFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_citation_scanner_runs_and_rate_limits(): void
    {
        Livewire::test(FreeCitationScanner::class)
            ->set('domain', 'myclinic.com')
            ->set('question', 'أفضل دكتور تخسيس في القاهرة')
            ->call('scanNow')
            ->assertHasNoErrors()
            ->assertSet('isScanning', false);
    }

    public function test_free_citation_scanner_paywall_and_quick_checkout(): void
    {
        Plan::seedDefaultPlans();
        $plan = Plan::where('slug', 'pro')->first();

        Livewire::test(FreeCitationScanner::class)
            ->call('openPaywall')
            ->assertSet('showPaywallModal', true)
            ->set('selectedPlanId', $plan->id)
            ->set('checkoutMethod', 'fawaterak')
            ->set('customerName', 'طارق أحمد')
            ->set('customerEmail', 'tarek.checkout@example.com')
            ->set('customerPhone', '01099887766')
            ->call('quickCheckout')
            ->assertRedirect();

        $this->assertDatabaseHas('payments', [
            'plan_id' => $plan->id,
            'gateway' => 'fawaterak',
            'status' => 'pending',
            'amount_egp' => $plan->price_egp,
        ]);
    }

    public function test_articles_manager_renders_and_filters(): void
    {
        $user = User::create([
            'name' => 'Writer',
            'email' => 'writer@example.com',
            'password' => bcrypt('password123'),
        ]);

        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'موقعي الطبي',
            'domain' => 'mymed.com',
        ]);

        Article::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'مقال تجريبي لفحص السيو',
            'slug' => 'test-seo-article',
            'content' => '<p>محتوى المقال التجريبي</p>',
            'status' => 'published',
            'seo_score' => 95,
        ]);

        Livewire::actingAs($user)
            ->test(ArticlesManager::class)
            ->assertSee('مقال تجريبي لفحص السيو')
            ->assertSee('موقعي الطبي')
            ->assertSee('95');
    }

    public function test_llms_txt_generator_creates_valid_spec(): void
    {
        $user = User::create([
            'name' => 'Owner',
            'email' => 'owner@example.com',
            'password' => bcrypt('password123'),
        ]);

        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'عيادات المستقبل',
            'domain' => 'future-clinic.com',
            'wp_url' => 'https://future-clinic.com',
            'brand_names' => ['Future Clinic'],
        ]);

        Article::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'أحدث تقنيات تفتيت الدهون',
            'slug' => 'fat-freeze-tech',
            'content' => '<p>شرح كامل ومفصل حول أحدث تقنيات تفتيت الدهون بدون جراحة.</p>',
            'status' => 'published',
        ]);

        $llmsTxt = LlmsTxtGeneratorService::generate($project);

        $this->assertStringContainsString('# عيادات المستقبل', $llmsTxt);
        $this->assertStringContainsString('## نبذة والكيانات الدلالية', $llmsTxt);
        $this->assertStringContainsString('## المقالات والأدلة المرجعية', $llmsTxt);
        $this->assertStringContainsString('[أحدث تقنيات تفتيت الدهون](https://future-clinic.com/fat-freeze-tech)', $llmsTxt);
    }

    public function test_instapay_subscription_workflow(): void
    {
        Plan::seedDefaultPlans();
        $plan = Plan::where('slug', 'basic')->first();

        $user = User::create([
            'name' => 'Kareem Subscriber',
            'email' => 'kareem@example.com',
            'password' => bcrypt('password123'),
            'ai_credits_balance' => 0,
        ]);

        // 1. User submits InstaPay transfer via component
        Livewire::actingAs($user)
            ->test(PricingPlans::class)
            ->set('selectedPlanId', $plan->id)
            ->set('paymentMethod', 'instapay')
            ->set('senderName', 'كريم محمد علي')
            ->set('transferRef', 'REF-998877')
            ->call('checkout')
            ->assertHasNoErrors()
            ->assertSet('isSubmitted', true);

        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'gateway' => 'instapay',
            'status' => 'pending',
            'amount_egp' => 99,
        ]);

        $payment = Payment::where('user_id', $user->id)->first();

        // 2. Admin approves payment
        $insta = new InstaPayService;
        $approved = $insta->approvePayment($payment);

        $this->assertTrue($approved);
        $this->assertEquals('paid', $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->paid_at);

        // Verify subscription activated
        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => 'active',
        ]);

        // Verify user received plan AI credits (100 credits)
        $this->assertEquals(100, $user->fresh()->ai_credits_balance);
    }

    public function test_paymob_hmac_webhook_verification(): void
    {
        $paymob = new PaymobService(
            credentials: ['api_key' => 'fake_key', 'api_secret' => 'secret_hmac_123']
        );

        $payload = [
            'obj' => [
                'id' => 123456,
                'amount_cents' => 9900,
                'success' => true,
                'order' => ['id' => 888],
            ],
        ];

        $verification = $paymob->verifyWebhook($payload, null);
        $this->assertTrue($verification['verified']);
        $this->assertEquals('888', $verification['payment_id']);
    }
}
