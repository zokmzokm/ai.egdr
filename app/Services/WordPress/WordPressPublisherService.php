<?php

namespace App\Services\WordPress;

use App\Contracts\CmsConnector;
use App\Models\Article;
use App\Models\Project;
use App\Models\PublishingLog;
use App\Services\Security\UrlSafetyValidator;
use App\Services\Seo\SchemaBuilderService;
use Exception;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WordPressPublisherService implements CmsConnector
{
    /**
     * Test connection to WordPress REST API using Application Passwords.
     */
    public function testConnection(Project $project): array
    {
        if (empty($project->wp_url) || empty($project->wp_username) || empty($project->wp_app_password)) {
            throw new RuntimeException('بيانات ربط ووردبريس غير مكتملة لهذا الموقع.');
        }

        $safeBase = rtrim(UrlSafetyValidator::assertSafeExternalUrl($project->wp_url), '/');
        $endpoint = $safeBase.'/wp-json/wp/v2/users/me';

        $response = Http::withBasicAuth($project->wp_username, $project->wp_app_password)
            ->timeout(20)
            ->get($endpoint);

        if (! $response->successful()) {
            throw new RuntimeException("فشل الاتصال بـ WordPress: {$response->status()} - {$response->body()}");
        }

        $data = $response->json();

        return [
            'success' => true,
            'user_id' => $data['id'] ?? null,
            'user_name' => $data['name'] ?? '',
            'site_url' => $project->wp_url,
        ];
    }

    /**
     * Backward-compatible wrapper delegating to CmsConnector::publish().
     */
    public function publishArticle(Project $project, Article $article, string $status = 'publish', array $options = []): array
    {
        return $this->publish($project, $article, $status, $options);
    }

    /**
     * Publish, draft, schedule, or update an article on WordPress with Schema & Yoast/RankMath meta.
     */
    public function publish(Project $project, Article $article, string $status = 'publish', array $options = []): array
    {
        if (empty($project->wp_url) || empty($project->wp_username) || empty($project->wp_app_password)) {
            throw new RuntimeException('بيانات ربط ووردبريس غير متوفرة لهذا الموقع.');
        }

        $baseUrl = rtrim(UrlSafetyValidator::assertSafeExternalUrl($project->wp_url), '/');
        $endpoint = $baseUrl.'/wp-json/wp/v2/posts';
        $isUpdate = ! empty($article->wp_post_id);

        if ($isUpdate) {
            $endpoint .= '/'.$article->wp_post_id;
        }

        $schemaJson = $article->schema_json;
        if (empty($schemaJson)) {
            $schemaRaw = SchemaBuilderService::buildArticleGraph([
                'title' => $article->title,
                'url' => $baseUrl.'/'.($article->slug ?: 'post-'.$article->id),
                'site_name' => $project->name,
                'site_url' => $project->domain,
                'niche' => $project->niche ?? 'general',
            ]);
            $schemaJson = json_decode($schemaRaw, true);
            $article->schema_json = $schemaJson;
            $article->save();
        }

        $schemaScript = '<script type="application/ld+json">'.json_encode($schemaJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).'</script>';
        $finalContentHtml = ($article->content_html ?: $article->content)."\n\n".$schemaScript;

        $payload = [
            'title' => $article->title,
            'content' => $finalContentHtml,
            'status' => $status,
            'slug' => $article->slug,
        ];

        if (! empty($options['categories'])) {
            $payload['categories'] = (array) $options['categories'];
        }
        if (! empty($options['tags'])) {
            $payload['tags'] = (array) $options['tags'];
        }
        if (! empty($options['featured_media'])) {
            $payload['featured_media'] = (int) $options['featured_media'];
        }
        if (! empty($options['author'])) {
            $payload['author'] = (int) $options['author'];
        }
        if ($status === 'future' && ! empty($options['date_gmt'])) {
            $payload['date_gmt'] = $options['date_gmt'];
        }

        $seoTitle = $options['seo_title'] ?? $article->title;
        $seoDesc = $options['seo_description'] ?? '';
        if ($seoTitle || $seoDesc) {
            $payload['meta'] = array_filter([
                '_yoast_wpseo_title' => $seoTitle,
                '_yoast_wpseo_metadesc' => $seoDesc,
                'rank_math_title' => $seoTitle,
                'rank_math_description' => $seoDesc,
            ]);
        }

        try {
            $response = Http::withBasicAuth($project->wp_username, $project->wp_app_password)
                ->timeout(60)
                ->post($endpoint, $payload);

            if (! $response->successful()) {
                throw new RuntimeException('فشل النشر على ووردبريس: '.$response->body());
            }

            $data = $response->json();
            $wpPostId = $data['id'] ?? null;
            $publishedLink = $data['link'] ?? ($baseUrl.'/'.$article->slug);

            $localStatus = match ($status) {
                'publish' => 'published',
                'future' => 'scheduled',
                default => 'draft',
            };

            $article->update([
                'wp_post_id' => $wpPostId,
                'status' => $localStatus,
                'published_at' => $status === 'publish' ? now() : $article->published_at,
            ]);

            PublishingLog::create([
                'project_id' => $project->id,
                'article_id' => $article->id,
                'user_id' => $article->user_id ?? $project->user_id,
                'cms_driver' => 'wordpress',
                'action' => $isUpdate ? 'update' : $status,
                'status' => 'success',
                'remote_post_id' => (string) $wpPostId,
                'remote_url' => $publishedLink,
                'payload' => $payload,
                'published_at' => now(),
            ]);

            return [
                'success' => true,
                'remote_id' => $wpPostId,
                'wp_post_id' => $wpPostId,
                'link' => $publishedLink,
                'status' => $status,
            ];
        } catch (Exception $e) {
            PublishingLog::create([
                'project_id' => $project->id,
                'article_id' => $article->id,
                'user_id' => $article->user_id ?? $project->user_id,
                'cms_driver' => 'wordpress',
                'action' => $isUpdate ? 'update' : $status,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'payload' => $payload,
            ]);

            throw $e;
        }
    }

    /**
     * Import existing posts from WordPress for two-way synchronization.
     *
     * @return array<int, Article>
     */
    public function importArticles(Project $project, int $limit = 10): array
    {
        if (empty($project->wp_url) || empty($project->wp_username) || empty($project->wp_app_password)) {
            throw new RuntimeException('بيانات ربط ووردبريس غير مكتملة.');
        }

        $baseUrl = rtrim(UrlSafetyValidator::assertSafeExternalUrl($project->wp_url), '/');
        $response = Http::withBasicAuth($project->wp_username, $project->wp_app_password)
            ->timeout(30)
            ->get($baseUrl.'/wp-json/wp/v2/posts', ['per_page' => $limit]);

        if (! $response->successful()) {
            throw new RuntimeException('فشل استيراد المقالات من ووردبريس: '.$response->body());
        }

        $imported = [];
        foreach ($response->json() ?? [] as $post) {
            $wpId = (string) ($post['id'] ?? '');
            if ($wpId === '') {
                continue;
            }

            $title = html_entity_decode(strip_tags((string) ($post['title']['rendered'] ?? 'مقال مستورد')));
            $html = (string) ($post['content']['rendered'] ?? '');

            $article = Article::updateOrCreate(
                ['project_id' => $project->id, 'wp_post_id' => $wpId],
                [
                    'user_id' => $project->user_id,
                    'title' => $title,
                    'slug' => (string) ($post['slug'] ?? 'wp-'.$wpId),
                    'content' => $html,
                    'content_html' => $html,
                    'status' => ($post['status'] ?? '') === 'publish' ? 'published' : 'draft',
                ]
            );
            $imported[] = $article;
        }

        PublishingLog::create([
            'project_id' => $project->id,
            'user_id' => $project->user_id,
            'cms_driver' => 'wordpress',
            'action' => 'import',
            'status' => 'success',
            'payload' => ['imported_count' => count($imported)],
            'published_at' => now(),
        ]);

        return $imported;
    }

    public function retryFailedLog(PublishingLog $log): array
    {
        $project = $log->project;
        $article = $log->article;
        if (! $project || ! $article) {
            throw new RuntimeException('المشروع أو المقال غير موجود لإعادة المحاولة.');
        }

        return $this->publish($project, $article, $log->action === 'draft' ? 'draft' : 'publish');
    }
}
