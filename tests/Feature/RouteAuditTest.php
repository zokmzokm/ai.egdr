<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Keyword;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RouteAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_public_routes_return_200(): void
    {
        $this->get('/')->assertOk();
        $this->get('/pricing')->assertOk();
        $this->get('/analytics')->assertOk();
        $this->get('/health')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_guest_is_redirected_from_authenticated_routes(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/projects/create')->assertRedirect('/login');
        $this->get('/articles')->assertRedirect('/login');
        $this->get('/projects/1/articles/create')->assertRedirect('/login');
        $this->get('/articles/1/edit')->assertRedirect('/login');
        $this->get('/projects/1/geo')->assertRedirect('/login');
        $this->get('/projects/1/llms.txt')->assertRedirect('/login');
        $this->get('/admin/gateways')->assertRedirect('/login');
    }

    public function test_authenticated_owner_can_access_all_app_routes(): void
    {
        $user = User::factory()->create();
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'مشروع فحص المسارات',
            'domain' => 'example.com',
            'niche' => 'medical',
            'country' => 'EG',
            'language' => 'ar',
        ]);
        $keyword = Keyword::create([
            'project_id' => $project->id,
            'keyword' => 'كلمة تجريبية',
            'target_country' => 'EG',
            'target_language' => 'ar',
        ]);
        $article = Article::create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'keyword_id' => $keyword->id,
            'title' => 'مقال فحص',
            'slug' => 'audit-article',
            'content' => '<p>نص المقال</p>',
        ]);

        $this->actingAs($user)->get('/pricing')->assertOk();
        $this->actingAs($user)->get('/analytics')->assertOk();
        $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->actingAs($user)->get('/projects/create')->assertOk();
        $this->actingAs($user)->get('/articles')->assertOk();
        $this->actingAs($user)->get(route('articles.create', ['project' => $project->id, 'keywordId' => $keyword->id]))->assertOk();
        $this->actingAs($user)->get(route('articles.edit', ['article' => $article->id]))->assertOk();
        $this->actingAs($user)->get(route('projects.geo', ['project' => $project->id]))->assertOk();
        $this->actingAs($user)->get(route('projects.llmstxt', ['project' => $project->id]))->assertOk();
    }

    public function test_admin_routes_require_admin_role(): void
    {
        $regularUser = User::factory()->create(['is_admin' => false]);
        $adminUser = User::factory()->create(['is_admin' => true]);

        $this->actingAs($regularUser)->get('/admin/gateways')->assertForbidden();
        $this->actingAs($adminUser)->get('/admin/gateways')->assertOk();
    }
}
