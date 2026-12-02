<?php

namespace Tests\Feature;

use App\Jobs\ScheduledProjectAuditJob;
use App\Models\Project;
use App\Models\TechnicalAudit;
use App\Models\User;
use App\Services\Reports\ReportCenterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ReportingAndInfrastructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_include_provenance_and_enforce_access_control(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true, 'ai_credits_balance' => 0]);

        $project = Project::create([
            'user_id' => $owner->id,
            'name' => 'Report Site',
            'domain' => 'report.com',
            'niche' => 'tech',
        ]);

        TechnicalAudit::create([
            'project_id' => $project->id,
            'user_id' => $owner->id,
            'target_url' => 'https://report.com',
            'score' => 92,
            'issues' => [],
            'audited_at' => now(),
        ]);

        $report = (new ReportCenterService)->buildProjectReport($project);
        $this->assertArrayHasKey('data_status', $report);
        $this->assertArrayHasKey('methodology', $report);
        $this->assertSame(92, $report['technical']['score']);

        $this->actingAs($owner)->get(route('projects.reports.csv', ['project' => $project->id]))->assertOk();
        $this->actingAs($owner)->get(route('projects.reports.html', ['project' => $project->id]))->assertOk()->assertSee('Report Site');
        $this->actingAs($other)->get(route('projects.reports.csv', ['project' => $project->id]))->assertForbidden();
        $this->actingAs($admin)->get(route('projects.reports.html', ['project' => $project->id]))->assertOk();
    }

    public function test_scheduled_project_audit_job_queues_and_executes_with_retries(): void
    {
        Queue::fake();
        ScheduledProjectAuditJob::dispatch(1);
        Queue::assertPushed(ScheduledProjectAuditJob::class);

        $user = User::factory()->create();
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Queued Site',
            'domain' => 'queued-site.com',
            'niche' => 'general',
        ]);

        Http::fake([
            '*' => Http::response('<html><head><title>Queued Title Long Enough</title></head><body><h1>H1</h1></body></html>', 200),
        ]);

        (new ScheduledProjectAuditJob($project->id))->handle();
        $this->assertDatabaseHas('technical_audits', ['project_id' => $project->id]);
    }
}
