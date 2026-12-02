<?php

namespace Tests\Feature;

use App\Contracts\CmsConnector;
use App\Models\Article;
use App\Models\Project;
use App\Models\PublishingLog;
use App\Models\User;
use App\Services\WordPress\WordPressPublisherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class PublishingCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_wordpress_connector_publishes_with_yoast_meta_and_records_log(): void
    {
        $user = User::factory()->create();
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'WP Site',
            'domain' => 'wp-example.com',
            'niche' => 'medical',
            'wp_url' => 'https://wp-example.com',
            'wp_username' => 'admin',
            'wp_app_password' => 'secret-pass',
        ]);
        $article = Article::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'مقال طبي متكامل',
            'slug' => 'medical-guide',
            'content' => '<p>محتوى</p>',
            'content_html' => '<p>محتوى</p>',
        ]);

        Http::fake([
            'https://wp-example.com/wp-json/wp/v2/posts' => Http::response([
                'id' => 555,
                'link' => 'https://wp-example.com/medical-guide/',
            ], 201),
        ]);

        $connector = new WordPressPublisherService;
        $this->assertInstanceOf(CmsConnector::class, $connector);

        $res = $connector->publish($project, $article, 'publish', [
            'categories' => [4],
            'tags' => [9, 10],
            'seo_title' => 'عنوان سيو مخصص',
            'seo_description' => 'وصف سيو مخصص',
        ]);

        $this->assertSame(555, $res['wp_post_id']);
        $this->assertSame('https://wp-example.com/medical-guide/', $res['link']);
        $this->assertDatabaseHas('publishing_logs', [
            'project_id' => $project->id,
            'article_id' => $article->id,
            'status' => 'success',
            'remote_post_id' => '555',
        ]);
    }

    public function test_wordpress_imports_existing_articles_and_retries_failed_log(): void
    {
        $user = User::factory()->create();
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'WP Sync',
            'domain' => 'wp-sync.com',
            'niche' => 'tech',
            'wp_url' => 'https://wp-sync.com',
            'wp_username' => 'admin',
            'wp_app_password' => 'pass',
        ]);
        $article = Article::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'مقال للمحاولة',
            'slug' => 'retry-slug',
            'content' => '<p>نص</p>',
            'content_html' => '<p>نص</p>',
        ]);

        Http::fakeSequence()
            ->push(['message' => 'Temporary 503'], 503)
            ->push(['id' => 777, 'link' => 'https://wp-sync.com/retry-slug/'], 201)
            ->push([
                ['id' => 888, 'slug' => 'imported-post', 'status' => 'publish', 'title' => ['rendered' => 'مقال مستورد'], 'content' => ['rendered' => '<p>أهلاً</p>']],
            ], 200);

        $service = new WordPressPublisherService;
        try {
            $service->publish($project, $article);
            $this->fail('Expected RuntimeException');
        } catch (RuntimeException $e) {
            // expected
        }

        $failedLog = PublishingLog::where('status', 'failed')->firstOrFail();
        $retryRes = $service->retryFailedLog($failedLog);
        $this->assertSame(777, $retryRes['wp_post_id']);

        $imported = $service->importArticles($project, 5);
        $this->assertCount(1, $imported);
        $this->assertDatabaseHas('articles', ['project_id' => $project->id, 'wp_post_id' => '888']);
    }

    public function test_wordpress_blocks_ssrf_internal_url(): void
    {
        $user = User::factory()->create();
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'SSRF WP',
            'domain' => 'example.com',
            'niche' => 'general',
            'wp_url' => 'http://127.0.0.1',
            'wp_username' => 'admin',
            'wp_app_password' => 'pass',
        ]);

        $this->expectException(InvalidArgumentException::class);
        (new WordPressPublisherService)->testConnection($project);
    }
}
