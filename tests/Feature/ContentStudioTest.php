<?php

namespace Tests\Feature;

use App\Livewire\Articles\ArticleEditor;
use App\Models\Article;
use App\Models\Gateway;
use App\Models\Project;
use App\Models\User;
use App\Services\Content\ContentStudioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ContentStudioTest extends TestCase
{
    use RefreshDatabase;

    public function test_content_quality_score_is_multidimensional_and_flags_ymyl(): void
    {
        $user = User::factory()->create();
        $medicalProject = Project::create([
            'user_id' => $user->id,
            'name' => 'عيادات طبية',
            'domain' => 'clinic.com',
            'niche' => 'medical',
        ]);

        $studio = new ContentStudioService;
        $report = $studio->scoreContentQuality(
            'دليل شامل لعلاج التغذية العلاجية',
            'التغذية العلاجية',
            '<h2>ما هي التغذية العلاجية؟</h2><p>تساعد التغذية العلاجية بنسبة 80% في تحسين الصحة. <a href="/book">احجز الآن</a></p><ul><li>فحص شامل</li></ul>',
            $medicalProject,
            ['التغذية العلاجية']
        );

        $this->assertTrue($report['requires_review']);
        $this->assertArrayHasKey('intent_alignment', $report['dimensions']);
        $this->assertArrayHasKey('structure_and_headings', $report['dimensions']);
        $this->assertGreaterThan(60, $report['total_score']);
        $this->assertStringContainsString('ليست ضماناً', $report['disclaimer']);
    }

    public function test_content_studio_generates_brief_rewrites_and_exports(): void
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
                'candidates' => [['content' => ['parts' => [['text' => 'موجز احترافي منسق']]]]],
                'usageMetadata' => ['promptTokenCount' => 40, 'candidatesTokenCount' => 60],
            ], 200),
        ]);

        $admin = User::factory()->create(['is_admin' => true, 'ai_credits_balance' => 0]);
        $project = Project::create([
            'user_id' => $admin->id,
            'name' => 'Tech Site',
            'domain' => 'tech.com',
            'niche' => 'tech',
        ]);

        Livewire::actingAs($admin)
            ->test(ArticleEditor::class, ['projectId' => $project->id])
            ->set('targetKeyword', 'الذكاء الاصطناعي')
            ->call('generateBrief')
            ->assertSet('briefText', 'موجز احترافي منسق');

        $studio = new ContentStudioService;
        $rewritten = $studio->rewriteParagraph('نص أولي', 'friendly_egyptian', $admin);
        $this->assertSame('موجز احترافي منسق', $rewritten);

        $article = Article::create([
            'user_id' => $admin->id,
            'project_id' => $project->id,
            'title' => 'مقال تصدير',
            'slug' => 'export-test',
            'content' => '<p>محتوى المقال</p>',
            'content_html' => '<p>محتوى المقال</p>',
        ]);
        $this->assertStringContainsString('<html lang="ar" dir="rtl">', $studio->exportAsHtml($article));
        $this->assertStringContainsString('# مقال تصدير', $studio->exportAsMarkdown($article));
    }
}
