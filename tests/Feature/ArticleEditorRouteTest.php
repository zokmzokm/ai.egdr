<?php

namespace Tests\Feature;

use App\Livewire\Articles\ArticleEditor;
use App\Models\Article;
use App\Models\Keyword;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ArticleEditorRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_open_article_create_route_with_keyword_id_query_param(): void
    {
        $user = User::factory()->create();
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'عيادات الاختبار',
            'domain' => 'example.com',
            'niche' => 'medical',
            'country' => 'EG',
            'language' => 'ar',
        ]);
        $keyword = Keyword::create([
            'project_id' => $project->id,
            'keyword' => 'أفضل دكتور تغذية',
            'target_country' => 'EG',
            'target_language' => 'ar',
        ]);

        $this->actingAs($user)
            ->get(route('articles.create', ['project' => $project->id, 'keywordId' => $keyword->id]))
            ->assertOk()
            ->assertSee('أفضل دكتور تغذية');
    }

    public function test_owner_can_open_article_edit_route(): void
    {
        $user = User::factory()->create();
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'عيادات الاختبار',
            'domain' => 'example.com',
            'niche' => 'medical',
            'country' => 'EG',
            'language' => 'ar',
        ]);
        $article = Article::create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'title' => 'مقال تجريبي',
            'slug' => 'test-article',
            'content' => '<p>محتوى</p>',
        ]);

        $this->actingAs($user)
            ->get(route('articles.edit', ['article' => $article->id]))
            ->assertOk();

        Livewire::actingAs($user)
            ->test(ArticleEditor::class, ['article' => $article->id])
            ->assertSet('title', 'مقال تجريبي');
    }

    public function test_non_owner_gets_404_on_article_create_route(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $project = Project::create([
            'user_id' => $owner->id,
            'name' => 'عيادات الاختبار',
            'domain' => 'example.com',
            'niche' => 'medical',
            'country' => 'EG',
            'language' => 'ar',
        ]);

        $this->actingAs($other)
            ->get(route('articles.create', ['project' => $project->id]))
            ->assertNotFound();
    }
}
