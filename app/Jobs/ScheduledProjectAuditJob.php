<?php

namespace App\Jobs;

use App\Models\Project;
use App\Services\Seo\TechnicalSeoAuditorService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ScheduledProjectAuditJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 90;

    /**
     * @var array<int, int>
     */
    public array $backoff = [30, 120];

    public function __construct(
        public int $projectId
    ) {}

    public function handle(): void
    {
        $project = Project::find($this->projectId);
        if (! $project) {
            return;
        }

        (new TechnicalSeoAuditorService)->auditProject($project, $project->user_id);
    }
}
