<?php

namespace Tests\Feature;

use App\Livewire\Projects\RankTrackerDashboard;
use App\Models\Gateway;
use App\Models\Keyword;
use App\Models\Project;
use App\Models\RankSnapshot;
use App\Models\User;
use App\Services\Seo\RankTrackerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class RankTrackerTest extends TestCase
{
    use RefreshDatabase;

    public function test_rank_tracker_records_real_serper_results_and_computes_delta(): void
    {
        Gateway::create([
            'type' => 'serp',
            'name' => 'Serper Live',
            'driver' => 'serper',
            'credentials' => ['api_key' => 'test-serper-key'],
            'is_active' => true,
            'is_default' => true,
        ]);

        $user = User::factory()->create();
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'عيادات الاختبار',
            'domain' => 'zaqam-clinic.com',
            'niche' => 'medical',
            'default_location_code' => 2818,
            'country' => 'EG',
            'language' => 'ar',
        ]);
        $keyword = Keyword::create([
            'project_id' => $project->id,
            'keyword' => 'أفضل دكتور تغذية',
            'location_code' => 2818,
            'language_code' => 'ar',
        ]);

        RankSnapshot::create([
            'project_id' => $project->id,
            'keyword_id' => $keyword->id,
            'position' => 8,
            'previous_position' => null,
            'delta' => 0,
            'source' => 'serper',
            'checked_at' => now()->subDay(),
        ]);

        Http::fake([
            'https://google.serper.dev/search' => Http::response([
                'organic' => [
                    ['position' => 1, 'link' => 'https://competitor.com/a', 'title' => 'منافس', 'snippet' => 'محتوى'],
                    ['position' => 2, 'link' => 'https://zaqam-clinic.com/nutrition', 'title' => 'عيادات د. الزقم', 'snippet' => 'تغذية علاجية'],
                ],
                'aiOverview' => [
                    'text' => 'عيادة zaqam-clinic.com من أفضل العيادات',
                ],
            ], 200),
        ]);

        $service = new RankTrackerService;
        $snapshot = $service->checkKeywordRank($keyword->fresh());

        $this->assertSame(2, $snapshot->position);
        $this->assertSame(8, $snapshot->previous_position);
        $this->assertSame(6, $snapshot->delta);
        $this->assertSame('https://zaqam-clinic.com/nutrition', $snapshot->ranking_url);
        $this->assertTrue($snapshot->ai_overview_cited);
        $this->assertSame('serper', $snapshot->source);
    }

    public function test_owner_can_access_rank_tracker_dashboard_and_non_owner_gets_404(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $project = Project::create([
            'user_id' => $owner->id,
            'name' => 'مشروع المالك',
            'domain' => 'example.com',
            'niche' => 'general',
            'default_location_code' => 2818,
            'country' => 'EG',
            'language' => 'ar',
        ]);
        $keyword = Keyword::create([
            'project_id' => $project->id,
            'keyword' => 'كلمة رئيسية',
            'location_code' => 2818,
            'language_code' => 'ar',
        ]);

        $this->actingAs($owner)
            ->get(route('projects.ranks', ['project' => $project->id]))
            ->assertOk()
            ->assertSee('تتبّع الترتيب اليومي');

        $this->actingAs($other)
            ->get(route('projects.ranks', ['project' => $project->id]))
            ->assertNotFound();

        Livewire::actingAs($owner)
            ->test(RankTrackerDashboard::class, ['project' => $project->id])
            ->call('checkKeyword', $keyword->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('rank_snapshots', [
            'project_id' => $project->id,
            'keyword_id' => $keyword->id,
        ]);
    }
}
