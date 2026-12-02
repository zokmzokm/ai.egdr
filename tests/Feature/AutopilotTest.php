<?php

namespace Tests\Feature;

use App\Livewire\Projects\AutopilotCenter;
use App\Models\AutopilotTask;
use App\Models\Keyword;
use App\Models\Project;
use App\Models\RankSnapshot;
use App\Models\User;
use App\Services\Autopilot\AutopilotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class AutopilotTest extends TestCase
{
    use RefreshDatabase;

    public function test_autopilot_proposes_tasks_for_rank_drops_and_requires_approval(): void
    {
        $user = User::factory()->create();
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Autopilot Site',
            'domain' => 'auto.com',
            'niche' => 'tech',
        ]);
        $kw = Keyword::create([
            'project_id' => $project->id,
            'keyword' => 'منصة سيو عربية',
        ]);
        RankSnapshot::create([
            'project_id' => $project->id,
            'keyword_id' => $kw->id,
            'position' => 9,
            'previous_position' => 4,
            'delta' => -5,
            'source' => 'serper',
            'checked_at' => now(),
        ]);

        $service = new AutopilotService;
        $tasks = $service->scanAndPropose($project);

        $this->assertCount(1, $tasks);
        $this->assertSame('pending_approval', $tasks[0]->status);

        // Cannot execute before approval
        try {
            $service->executeApprovedTask($tasks[0]);
            $this->fail('Expected RuntimeException');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('اعتمادها', $e->getMessage());
        }

        // Approve & execute via Livewire
        Livewire::actingAs($user)
            ->test(AutopilotCenter::class, ['project' => $project->id])
            ->call('approve', $tasks[0]->id)
            ->call('executeTask', $tasks[0]->id)
            ->assertHasNoErrors();

        $this->assertSame('executed', $tasks[0]->fresh()->status);
    }

    public function test_emergency_pause_blocks_scan_and_execution_and_enforces_ownership(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $project = Project::create([
            'user_id' => $owner->id,
            'name' => 'Paused Site',
            'domain' => 'paused.com',
            'niche' => 'general',
        ]);

        $this->actingAs($other)->get(route('projects.autopilot', ['project' => $project->id]))->assertNotFound();

        $service = new AutopilotService;
        $service->setEmergencyPause($project, true);
        $this->assertEmpty($service->scanAndPropose($project));

        $task = AutopilotTask::create([
            'project_id' => $project->id,
            'user_id' => $owner->id,
            'cadence' => 'daily',
            'task_type' => 'rank_drop_fix',
            'priority_score' => 80,
            'title' => 'Approved Task',
            'recommendation' => 'Fix',
            'status' => 'approved',
        ]);

        $this->expectException(RuntimeException::class);
        $service->executeApprovedTask($task);
    }
}
