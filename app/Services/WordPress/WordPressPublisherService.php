<?php

namespace App\Services\WordPress;

use App\Models\Article;
use App\Models\Project;
use App\Services\Seo\SchemaBuilderService;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WordPressPublisherService
{
    /**
     * Test connection to WordPress REST API using Application Passwords.
     */
    public function testConnection(Project $project): array
    {
        if (empty($project->wp_url) || empty($project->wp_username) || empty($project->wp_app_password)) {
            throw new RuntimeException('بيانات ربط ووردبريس غير مكتملة لهذا الموقع.');
        }

        $endpoint = rtrim($project->wp_url, '/') . '/wp-json/wp/v2/users/me';

        $response = Http::withBasicAuth($project->wp_username, $project->wp_app_password)
            ->timeout(20)
            ->get($endpoint);

        if (!$response->successful()) {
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
     * Publish or update an article directly on WordPress with rich JSON-LD Schema.
     */
    public function publishArticle(Project $project, Article $article, string $status = 'publish'): array
    {
        if (empty($project->wp_url) || empty($project->wp_username) || empty($project->wp_app_password)) {
            throw new RuntimeException('بيانات ربط ووردبريس غير متوفرة لهذا الموقع.');
        }

        $baseUrl = rtrim($project->wp_url, '/');
        $endpoint = $baseUrl . '/wp-json/wp/v2/posts';
        $isUpdate = !empty($article->wp_post_id);

        if ($isUpdate) {
            $endpoint .= '/' . $article->wp_post_id;
        }

        // Build Schema if not already generated
        $schemaJson = $article->schema_json;
        if (empty($schemaJson)) {
            $schemaRaw = SchemaBuilderService::buildArticleGraph([
                'title' => $article->title,
                'url' => $baseUrl . '/' . ($article->slug ?: 'post-' . $article->id),
                'site_name' => $project->name,
                'site_url' => $project->domain,
            ]);
            $schemaJson = json_decode($schemaRaw, true);
            $article->schema_json = $schemaJson;
            $article->save();
        }

        // Prepare content with injected Schema tag
        $schemaScript = '<script type="application/ld+json">' . json_encode($schemaJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
        $finalContentHtml = ($article->content_html ?: $article->content) . "\n\n" . $schemaScript;

        $payload = [
            'title' => $article->title,
            'content' => $finalContentHtml,
            'status' => $status,
            'slug' => $article->slug,
        ];

        $response = Http::withBasicAuth($project->wp_username, $project->wp_app_password)
            ->timeout(60)
            ->post($endpoint, $payload);

        if (!$response->successful()) {
            throw new RuntimeException("فشل النشر على ووردبريس: " . $response->body());
        }

        $data = $response->json();
        $wpPostId = $data['id'] ?? null;
        $publishedLink = $data['link'] ?? ($baseUrl . '/' . $article->slug);

        // Update local article record
        $article->update([
            'wp_post_id' => $wpPostId,
            'status' => $status === 'publish' ? 'published' : 'draft',
            'published_at' => $status === 'publish' ? now() : $article->published_at,
        ]);

        return [
            'success' => true,
            'wp_post_id' => $wpPostId,
            'link' => $publishedLink,
            'status' => $status,
        ];
    }
}
