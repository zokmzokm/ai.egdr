<?php

namespace App\Contracts;

use App\Models\Article;
use App\Models\Project;

interface CmsConnector
{
    /**
     * @return array<string, mixed>
     */
    public function testConnection(Project $project): array;

    /**
     * Publish or update an article on the remote CMS.
     *
     * @param  array<string, mixed>  $options
     * @return array{remote_id: string|int, link: string, status: string}
     */
    public function publish(Project $project, Article $article, string $status = 'publish', array $options = []): array;

    /**
     * Import existing articles from the remote CMS into Eyes.
     *
     * @return array<int, Article>
     */
    public function importArticles(Project $project, int $limit = 10): array;
}
