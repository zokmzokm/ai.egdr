<?php

namespace Tests\Feature;

use App\Livewire\Articles\ArticleEditor;
use App\Models\Article;
use App\Models\Gateway;
use App\Models\Keyword;
use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use App\Services\WordPress\WordPressPublisherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ArticleEditorAndPublishTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Project $project;

    protected Keyword $keyword;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'name' => 'Dr. Ahmed',
            'email' => 'ahmed.doc@example.com',
            'password' => bcrypt('password123'),
            'ai_credits_balance' => 10,
        ]);

        $this->project = Project::create([
            'user_id' => $this->user->id,
            'name' => 'عيادة التغذية',
            'domain' => 'nutrition-clinic.com',
            'wp_url' => 'https://nutrition-clinic.com',
            'wp_username' => 'admin_wp',
            'wp_app_password' => 'secret_app_pass',
            'dialect' => 'fusha',
        ]);

        $this->keyword = Keyword::create([
            'project_id' => $this->project->id,
            'keyword' => 'نظام الكيتو دايت للمبتدئين',
            'location_code' => 2818,
            'language_code' => 'ar',
        ]);
    }

    public function test_editor_recalculates_score_live(): void
    {
        $component = Livewire::actingAs($this->user)
            ->test(ArticleEditor::class, [
                'projectId' => $this->project->id,
                'keywordId' => $this->keyword->id,
            ]);

        $this->assertEquals('نظام الكيتو دايت للمبتدئين', $component->get('targetKeyword'));

        // Input content with direct answer block and headings
        $content = '
            <p>نظام الكيتو دايت للمبتدئين هو حمية غذائية منخفضة الكربوهيدرات وعالية الدهون الصحية تحفز الجسم على حرق الدهون المخزنة بدقة وأمان.</p>
            <h2>كيف تبدأ نظام الكيتو دايت للمبتدئين؟</h2>
            <p>يتم تقليل النشويات لأقل من 50 جرام يومياً وزيادة الدهون المفيدة كزيت الزيتون والأفوكادو لتعزيز صحة 100% من أعضاء الجسم.</p>
            <ul>
                <li>تناول البيض واللحوم الطبيعية</li>
                <li>تجنب السكريات والمخبوزات</li>
            </ul>
        ';

        $component->set('title', 'دليلك الشامل: نظام الكيتو دايت للمبتدئين')
            ->set('content', $content);

        $score = $component->get('score');
        $this->assertGreaterThanOrEqual(60, $score);

        // Save article
        $component->call('saveArticle')->assertHasNoErrors();

        $this->assertDatabaseHas('articles', [
            'project_id' => $this->project->id,
            'user_id' => $this->user->id,
            'title' => 'دليلك الشامل: نظام الكيتو دايت للمبتدئين',
        ]);

        $this->assertDatabaseHas('article_versions', [
            'created_by' => 'user',
        ]);
    }

    public function test_1_click_ai_generation_writes_article_and_deducts_credit(): void
    {
        Gateway::create([
            'type' => 'ai',
            'name' => 'Gemini Flash Test',
            'driver' => 'gemini',
            'credentials' => ['api_key' => 'fake_api_key'],
            'settings' => ['model' => 'gemini-1.5-flash'],
            'is_active' => true,
            'is_default' => true,
        ]);

        Setting::set('exchange_rate_usd_egp', 50.00);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => '<p>نظام الكيتو دايت للمبتدئين هو برنامج غذائي متطور يعتمد على تقليل النشويات لرفع كفاءة حرق الدهون في الجسم بنسبة تفوق 70%.</p><h2>ما هي أهم مميزات نظام الكيتو دايت للمبتدئين؟</h2><ul><li>طاقة مستمرة طوال اليوم</li><li>إنقاص الوزن بسرعة وأمان</li></ul>'],
                            ],
                        ],
                    ],
                ],
                'usageMetadata' => [
                    'promptTokenCount' => 150,
                    'candidatesTokenCount' => 400,
                ],
            ], 200),
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(ArticleEditor::class, [
                'projectId' => $this->project->id,
                'keywordId' => $this->keyword->id,
            ]);

        $component->call('generateFullArticle')->assertHasNoErrors();

        // Credit should be decremented from 10 to 9
        $this->assertEquals(9, $this->user->fresh()->ai_credits_balance);

        // Content should be populated and score recalculated
        $this->assertStringContainsString('نظام الكيتو دايت', $component->get('content'));
        $this->assertGreaterThan(0, $component->get('score'));
    }

    public function test_wordpress_publisher_injects_schema_and_publishes_post(): void
    {
        $article = Article::create([
            'user_id' => $this->user->id,
            'project_id' => $this->project->id,
            'keyword_id' => $this->keyword->id,
            'title' => 'مقال تجريبي للنشر على ووردبريس',
            'slug' => 'test-wp-post',
            'content' => '<p>محتوى المقال التجريبي الجاهز للنشر.</p>',
            'content_html' => '<p>محتوى المقال التجريبي الجاهز للنشر.</p>',
            'status' => 'draft',
        ]);

        Http::fake([
            'https://nutrition-clinic.com/wp-json/wp/v2/posts' => Http::response([
                'id' => 1054,
                'link' => 'https://nutrition-clinic.com/test-wp-post',
                'status' => 'publish',
            ], 201),
        ]);

        $publisher = new WordPressPublisherService;
        $result = $publisher->publishArticle($this->project, $article, 'publish');

        $this->assertTrue($result['success']);
        $this->assertEquals(1054, $result['wp_post_id']);
        $this->assertEquals('https://nutrition-clinic.com/test-wp-post', $result['link']);

        $this->assertEquals('published', $article->fresh()->status);
        $this->assertEquals(1054, $article->fresh()->wp_post_id);
        $this->assertNotNull($article->fresh()->schema_json);
    }
}
