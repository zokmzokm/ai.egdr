<?php

namespace Tests\Feature;

use App\Livewire\Projects\SeoIntelligenceDashboard;
use App\Models\GscConnection;
use App\Models\GscMetric;
use App\Models\Project;
use App\Models\User;
use App\Services\Seo\CompetitorIntelligenceService;
use App\Services\Seo\KeywordIntelligenceService;
use App\Services\Seo\SearchConsoleService;
use App\Services\Seo\TechnicalSeoAuditorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class SeoIntelligenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_technical_seo_auditor_scores_page_and_blocks_ssrf(): void
    {
        $user = User::factory()->create();
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Clinic',
            'domain' => 'zaqam-clinic.com',
            'niche' => 'medical',
        ]);

        Http::fake([
            'https://zaqam-clinic.com' => Http::response(
                '<html><head><title>عيادات د. الزقم للتغذية والعلاج</title><meta name="description" content="وصف طبي احترافي شامل"><link rel="canonical" href="https://zaqam-clinic.com"><script type="application/ld+json">{}</script></head><body><h1>عيادات الزقم</h1><img src="a.jpg" alt="صورة"></body></html>',
                200
            ),
            'https://zaqam-clinic.com/robots.txt' => Http::response("User-agent: *\nAllow: /", 200),
        ]);

        $audit = (new TechnicalSeoAuditorService)->auditProject($project);
        $this->assertSame(100, $audit->score);
        $this->assertEmpty($audit->issues);

        $ssrfProject = Project::create([
            'user_id' => $user->id,
            'name' => 'Bad',
            'domain' => '127.0.0.1',
            'niche' => 'general',
        ]);
        $this->expectException(InvalidArgumentException::class);
        (new TechnicalSeoAuditorService)->auditProject($ssrfProject);
    }

    public function test_keyword_intelligence_classifies_intent_questions_and_clusters(): void
    {
        $service = new KeywordIntelligenceService;
        $intel = $service->analyzeKeyword('أفضل دكتور تغذية في مصر');

        $this->assertSame('commercial', $intel['intent']);
        $this->assertNotEmpty($intel['questions']);
        $this->assertNotEmpty($intel['long_tail']);
        $this->assertGreaterThan(0, $intel['difficulty']);

        $clusters = $service->clusterKeywords(['تغذية علاجية', 'تغذية رياضية', 'علاج طبيعي']);
        $this->assertArrayHasKey('تغذية', $clusters);
        $this->assertCount(2, $clusters['تغذية']);
    }

    public function test_competitor_intelligence_fetches_live_structure(): void
    {
        Http::fake([
            'https://mawdoo3.com/*' => Http::response('<html><body><h1>عنوان</h1><h2>فرعي 1</h2><h2>فرعي 2</h2><p>محتوى طبي مفيد جداً</p><script type="application/ld+json">{}</script></body></html>', 200),
            '*' => Http::response('<html><body><h1>منافس</h1></body></html>', 200),
        ]);

        $res = (new CompetitorIntelligenceService)->analyzeCompetitors('علاج الانزلاق الغضروفي', 'myclinic.com', 2818, 2);
        $this->assertCount(2, $res['competitors']);
        $this->assertTrue($res['competitors'][0]['fetched_live']);
        $this->assertSame(1, $res['competitors'][0]['h1_count']);
    }

    public function test_search_console_sync_and_opportunities_detection(): void
    {
        $user = User::factory()->create();
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'GSC Site',
            'domain' => 'example.com',
            'niche' => 'general',
        ]);

        $conn = GscConnection::create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'site_url' => 'https://example.com',
            'access_token' => 'fake-gsc-token',
        ]);

        Http::fake([
            'https://www.googleapis.com/webmasters/v3/*' => Http::response([
                'rows' => [
                    ['keys' => ['كلمة سريعة', 'https://example.com/p1', 'mobile', 'egy'], 'clicks' => 5, 'impressions' => 500, 'ctr' => 0.01, 'position' => 7.4],
                    ['keys' => ['كلمة سريعة', 'https://example.com/p2', 'desktop', 'egy'], 'clicks' => 3, 'impressions' => 200, 'ctr' => 0.015, 'position' => 9.1],
                ],
            ], 200),
        ]);

        $gsc = new SearchConsoleService;
        $count = $gsc->syncSearchAnalytics($conn);
        $this->assertSame(2, $count);
        $this->assertSame(2, GscMetric::where('project_id', $project->id)->count());

        $ops = $gsc->analyzeOpportunities($project);
        $this->assertNotEmpty($ops['low_ctr']);
        $this->assertNotEmpty($ops['quick_wins']);
        $this->assertNotEmpty($ops['cannibalization']);
        $this->assertNotEmpty($ops['recommendations']);
    }

    public function test_seo_intelligence_dashboard_enforces_ownership_and_super_admin_access(): void
    {
        $owner = User::factory()->create(['is_admin' => true, 'ai_credits_balance' => 0]);
        $other = User::factory()->create();
        $project = Project::create([
            'user_id' => $owner->id,
            'name' => 'Owner SEO',
            'domain' => 'zaqam-clinic.com',
            'niche' => 'medical',
        ]);

        $this->actingAs($owner)->get(route('projects.seo', ['project' => $project->id]))->assertOk();
        $this->actingAs($other)->get(route('projects.seo', ['project' => $project->id]))->assertNotFound();

        Livewire::actingAs($owner)
            ->test(SeoIntelligenceDashboard::class, ['project' => $project->id])
            ->set('researchKeyword', 'أفضل دكتور تخسيس')
            ->call('runKeywordIntelligence')
            ->assertSet('activeTab', 'keywords')
            ->assertHasNoErrors();
    }
}
