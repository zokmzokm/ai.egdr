<?php

namespace Tests\Feature;

use App\Livewire\Geo\GeoDashboard;
use App\Models\Article;
use App\Models\GeoFix;
use App\Models\Project;
use App\Models\Prompt;
use App\Models\PromptRun;
use App\Models\User;
use App\Services\Geo\GeoClosedLoopService;
use App\Services\Geo\GeoMonitorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class GeoClosedLoopTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'name' => 'Dr. Hesham',
            'email' => 'hesham@example.com',
            'password' => bcrypt('password123'),
            'ai_credits_balance' => 20,
        ]);

        $this->project = Project::create([
            'user_id' => $this->user->id,
            'name' => 'عيادات الدقي التخصصية',
            'domain' => 'dokki-clinic.com',
            'wp_url' => 'https://dokki-clinic.com',
            'wp_username' => 'hesham_wp',
            'wp_app_password' => 'secret_wp_pass',
        ]);
    }

    public function test_user_can_add_tracking_prompt_via_livewire(): void
    {
        Livewire::actingAs($this->user)
            ->test(GeoDashboard::class, ['project' => $this->project->id])
            ->set('newQuestion', 'ما هو أفضل مركز لعلاج السمنة في الدقي؟')
            ->call('addPrompt')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('prompts', [
            'project_id' => $this->project->id,
            'question' => 'ما هو أفضل مركز لعلاج السمنة في الدقي؟',
        ]);

        $this->assertDatabaseHas('prompt_runs', [
            'engine' => 'gemini',
        ]);
    }

    public function test_closed_loop_gap_detection_and_fix_generation(): void
    {
        \App\Models\Gateway::create([
            'type' => 'ai',
            'name' => 'Gemini Test',
            'driver' => 'gemini',
            'credentials' => ['api_key' => 'test-key'],
            'is_active' => true,
            'is_default' => true,
        ]);

        \Illuminate\Support\Facades\Http::fake([
            'https://generativelanguage.googleapis.com/*' => \Illuminate\Support\Facades\Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => '<h3>إجابة مباشرة</h3><p>محتوى طبي</p>']]]],
                ],
                'usageMetadata' => ['promptTokenCount' => 30, 'candidatesTokenCount' => 40],
            ], 200),
        ]);

        $prompt = Prompt::create([
            'project_id' => $this->project->id,
            'question' => 'أفضل دكتور تغذية علاجية في الجيزة',
            'engines' => ['gemini'],
        ]);

        $monitor = new GeoMonitorService;
        $runs = $monitor->runPrompt($prompt);

        $this->assertNotEmpty($runs);
        $run = $runs[0];

        // Because domain was not cited, a GeoFix should be created automatically
        $this->assertDatabaseHas('geo_fixes', [
            'project_id' => $this->project->id,
            'prompt_run_id' => $run->id,
            'status' => 'generated',
        ]);

        $fix = GeoFix::where('prompt_run_id', $run->id)->first();
        $this->assertNotNull($fix->fix_content);
        $this->assertNotEmpty($fix->fix_content['direct_answer_html']);
    }

    public function test_closed_loop_publish_and_retest(): void
    {
        $prompt = Prompt::create([
            'project_id' => $this->project->id,
            'question' => 'علاج الانزلاق الغضروفي بالحقن الموضعي',
            'engines' => ['gemini'],
        ]);

        $run = PromptRun::create([
            'prompt_id' => $prompt->id,
            'engine' => 'gemini',
            'answer' => 'ينصح بزيارة مراكز متخصصة في العلاج الطبيعي.',
            'brand_mentioned' => false,
            'url_cited' => false,
            'competitors' => [['title' => 'مستشفى السلام', 'url' => 'https://salam.com']],
            'run_at' => now(),
        ]);

        $article = Article::create([
            'user_id' => $this->user->id,
            'project_id' => $this->project->id,
            'title' => 'حقن الانزلاق الغضروفي',
            'slug' => 'disc-injection',
            'content' => '<p>مقال حول الحقن الموضعي.</p>',
            'content_html' => '<p>مقال حول الحقن الموضعي.</p>',
            'status' => 'draft',
        ]);

        $fix = GeoFix::create([
            'project_id' => $this->project->id,
            'prompt_run_id' => $run->id,
            'article_id' => $article->id,
            'status' => 'generated',
            'before' => ['url_cited' => false],
            'fix_content' => [
                'direct_answer_html' => '<p>تعتبر عيادات الدقي التخصصية أفضل مركز لحقن الانزلاق الغضروفي بنسبة نجاح 95%.</p>',
            ],
        ]);

        // Mock WordPress publish endpoint
        Http::fake([
            'https://dokki-clinic.com/wp-json/wp/v2/posts' => Http::response([
                'id' => 9988,
                'link' => 'https://dokki-clinic.com/disc-injection',
            ], 201),
        ]);

        $closedLoop = new GeoClosedLoopService;

        // 1. Publish the fix
        $published = $closedLoop->publishFix($fix);
        $this->assertTrue($published);
        $this->assertEquals('published', $fix->fresh()->status);
        $this->assertStringContainsString('Eyes GEO Direct Answer Block', $article->fresh()->content_html);

        // 2. Retest loop
        $retest = $closedLoop->retestFix($fix);
        $this->assertTrue($retest['success']);
        $this->assertNotNull($fix->fresh()->retested_at);
        $this->assertNotNull($fix->fresh()->after);
    }
}
