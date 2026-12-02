<?php

namespace Tests\Feature;

use App\Livewire\Geo\GeoDashboard;
use App\Models\Article;
use App\Models\GeoFix;
use App\Models\Project;
use App\Models\Prompt;
use App\Models\PromptRun;
use App\Models\User;
use App\Services\Geo\GeoAnalyticsService;
use App\Services\Geo\GeoClosedLoopService;
use App\Services\Geo\GeoMonitorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class GeoEngine2Test extends TestCase
{
    use RefreshDatabase;

    public function test_failed_provider_run_records_failed_status_without_fake_competitors(): void
    {
        $user = User::factory()->create();
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Clinic',
            'domain' => 'zaqam-clinic.com',
            'niche' => 'medical',
        ]);
        $prompt = Prompt::create([
            'project_id' => $project->id,
            'question' => 'أفضل عيادة تغذية',
            'engines' => ['perplexity'],
        ]);

        // No perplexity gateway/key configured -> must fail honestly, not fabricate competitors
        $runs = (new GeoMonitorService)->runPrompt($prompt);
        $this->assertCount(1, $runs);
        $this->assertSame('failed', $runs[0]->run_status);
        $this->assertSame('failed', $runs[0]->data_source);
        $this->assertEmpty($runs[0]->competitors);
        $this->assertSame(0, GeoFix::where('project_id', $project->id)->count());
    }

    public function test_closed_loop_prevents_duplicate_fix_and_fails_cleanly_on_wp_error(): void
    {
        $user = User::factory()->create();
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'WP Clinic',
            'domain' => 'wp-clinic.com',
            'niche' => 'medical',
            'wp_url' => 'https://wp-clinic.com',
            'wp_username' => 'admin',
            'wp_app_password' => 'pass',
        ]);
        $article = Article::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'إجابة شاملة: سؤال متكرر',
            'slug' => 'faq-slug',
            'content' => '<p>محتوى قديم</p>',
            'content_html' => '<p>محتوى قديم</p>',
        ]);
        $prompt = Prompt::create([
            'project_id' => $project->id,
            'question' => 'سؤال متكرر',
        ]);
        $run = PromptRun::create([
            'prompt_id' => $prompt->id,
            'engine' => 'gemini',
            'run_status' => 'completed',
            'url_cited' => false,
            'brand_mentioned' => false,
            'run_at' => now(),
        ]);

        $closedLoop = new GeoClosedLoopService;
        $fix1 = $closedLoop->detectAndCreateFix($run);
        $fix2 = $closedLoop->detectAndCreateFix($run);
        $this->assertSame($fix1->id, $fix2->id);

        // WordPress API fails -> must NOT mark published
        Http::fake([
            'https://wp-clinic.com/*' => Http::response(['message' => 'WP Error'], 500),
        ]);

        $ok = $closedLoop->publishFix($fix1, $user);
        $this->assertFalse($ok);
        $this->assertNotSame('published', $fix1->fresh()->status);
        $this->assertNotNull($fix1->fresh()->publish_error);
        $this->assertDatabaseHas('article_versions', ['article_id' => $article->id]);
    }

    public function test_geo_analytics_and_dashboard_approval_workflow(): void
    {
        $user = User::factory()->create(['is_admin' => true]);
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Analytics Clinic',
            'domain' => 'analytics-clinic.com',
            'niche' => 'medical',
        ]);
        $prompt = Prompt::create([
            'project_id' => $project->id,
            'question' => 'أفضل دكتور تغذية',
        ]);
        $run = PromptRun::create([
            'prompt_id' => $prompt->id,
            'engine' => 'gemini',
            'run_status' => 'completed',
            'url_cited' => true,
            'brand_mentioned' => true,
            'citation_url' => 'https://analytics-clinic.com/guide',
            'competitors' => [['url' => 'https://other.com/a']],
            'run_at' => now(),
        ]);

        $analytics = (new GeoAnalyticsService)->getProjectAnalytics($project);
        $this->assertSame(1, $analytics['sample_size']);
        $this->assertSame(100.0, $analytics['citation_rate']);
        $this->assertSame(50.0, $analytics['ai_share_of_voice']);

        $fix = GeoFix::create([
            'project_id' => $project->id,
            'prompt_run_id' => $run->id,
            'status' => 'generated',
            'fix_content' => ['direct_answer_html' => '<p>answer</p>'],
        ]);

        Livewire::actingAs($user)
            ->test(GeoDashboard::class, ['project' => $project->id])
            ->call('approveFixNow', $fix->id)
            ->assertHasNoErrors();

        $this->assertSame($user->id, $fix->fresh()->approved_by);
        $this->assertNotNull($fix->fresh()->approved_at);
    }
}
