<?php

namespace Tests\Feature;

use App\Livewire\Projects\ProjectsManager;
use App\Models\Keyword;
use App\Models\Project;
use App\Models\SerpSnapshot;
use App\Models\User;
use App\Services\Serp\SerpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProjectsAndSerpTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_project_and_add_keyword_via_livewire(): void
    {
        $user = User::create([
            'name' => 'Dr. Khaled',
            'email' => 'khaled@example.com',
            'password' => bcrypt('secret123'),
        ]);

        Livewire::actingAs($user)
            ->test(ProjectsManager::class)
            ->set('name', 'عيادات النخبة للتخسيس')
            ->set('domain', 'el-nokhba.com')
            ->set('defaultLocationCode', 2818)
            ->set('dialect', 'egyptian')
            ->call('createProject')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('projects', [
            'user_id' => $user->id,
            'name' => 'عيادات النخبة للتخسيس',
            'domain' => 'el-nokhba.com',
            'dialect' => 'egyptian',
        ]);

        $project = Project::where('domain', 'el-nokhba.com')->first();

        // Add a keyword
        Livewire::actingAs($user)
            ->test(ProjectsManager::class)
            ->set('selectedProjectId', $project->id)
            ->set('newKeyword', 'أفضل دكتور تخسيس في القاهرة')
            ->call('addKeyword')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('keywords', [
            'project_id' => $project->id,
            'keyword' => 'أفضل دكتور تخسيس في القاهرة',
        ]);
    }

    public function test_serp_service_24h_shared_cache(): void
    {
        $user = User::create([
            'name' => 'Amr SEO',
            'email' => 'amr@example.com',
            'password' => bcrypt('secret123'),
        ]);

        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'موقع تجريبي',
            'domain' => 'mytest.com',
        ]);

        $keyword = Keyword::create([
            'project_id' => $project->id,
            'keyword' => 'علاج الانزلاق الغضروفي بدون جراحة',
            'location_code' => 2818,
            'language_code' => 'ar',
        ]);

        $serpService = new SerpService();

        // 1. First fetch (creates snapshot & results)
        $firstFetch = $serpService->fetchSerp($keyword->keyword, $keyword->location_code, $keyword->language_code);
        $this->assertFalse($firstFetch['from_cache']);
        $this->assertNotEmpty($firstFetch['results']);

        // Save into DB as livewire does
        $snapshot = SerpSnapshot::create([
            'keyword_id' => $keyword->id,
            'provider' => 'dataforseo',
            'fetched_at' => now(),
        ]);

        // 2. Second fetch within 24 hours (must be served from cache!)
        $secondFetch = $serpService->fetchSerp($keyword->keyword, $keyword->location_code, $keyword->language_code);
        $this->assertTrue($secondFetch['from_cache']);
    }
}
