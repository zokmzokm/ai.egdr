<?php

namespace App\Services\Autopilot;

use App\Models\AutopilotConfig;
use App\Models\AutopilotTask;
use App\Models\Project;
use App\Models\RankSnapshot;
use App\Models\TechnicalAudit;
use App\Models\User;
use RuntimeException;

class AutopilotService
{
    public function getOrCreateConfig(Project $project): AutopilotConfig
    {
        return AutopilotConfig::firstOrCreate(
            ['project_id' => $project->id],
            [
                'user_id' => $project->user_id,
                'is_enabled' => true,
                'emergency_paused' => false,
                'auto_publish_approved' => false,
                'monthly_budget_usd' => 25.00,
                'spent_this_month_usd' => 0,
                'rules' => [
                    'require_approval_for_publish' => true,
                    'detect_rank_drops' => true,
                    'detect_technical_issues' => true,
                ],
            ]
        );
    }

    /**
     * Scan project signals (rank drops, technical issues, keyword gaps) and queue tasks for approval.
     *
     * @return array<int, AutopilotTask>
     */
    public function scanAndPropose(Project $project): array
    {
        $config = $this->getOrCreateConfig($project);
        if (! $config->is_enabled || $config->emergency_paused) {
            return [];
        }

        $created = [];

        // 1. Detect recent rank drops
        $drops = RankSnapshot::with('keyword')
            ->where('project_id', $project->id)
            ->where('delta', '<', 0)
            ->latest('checked_at')
            ->take(5)
            ->get();

        foreach ($drops as $drop) {
            if (! $drop->keyword) {
                continue;
            }
            $title = "إصلاح تراجع الترتيب: {$drop->keyword->keyword}";
            if (! AutopilotTask::where('project_id', $project->id)->where('title', $title)->where('status', 'pending_approval')->exists()) {
                $created[] = AutopilotTask::create([
                    'project_id' => $project->id,
                    'user_id' => $project->user_id,
                    'cadence' => 'daily',
                    'task_type' => 'rank_drop_fix',
                    'priority_score' => min(100, 70 + abs($drop->delta) * 5),
                    'title' => $title,
                    'recommendation' => "تراجع ترتيب الكلمة بمقدار {$drop->delta} مركزاً إلى #{$drop->position}. يُنصح بتحديث المقال بكتلة إجابة مباشرة وروابط داخلية.",
                    'status' => 'pending_approval',
                ]);
            }
        }

        // 2. Detect high-priority technical audit issues
        $latestAudit = TechnicalAudit::where('project_id', $project->id)->latest('audited_at')->first();
        if ($latestAudit && ! empty($latestAudit->issues)) {
            foreach ($latestAudit->issues as $issue) {
                if (($issue['priority'] ?? '') !== 'high') {
                    continue;
                }
                $title = 'إصلاح تقني: '.($issue['title'] ?? 'مشكلة تقنية');
                if (! AutopilotTask::where('project_id', $project->id)->where('title', $title)->where('status', 'pending_approval')->exists()) {
                    $created[] = AutopilotTask::create([
                        'project_id' => $project->id,
                        'user_id' => $project->user_id,
                        'cadence' => 'weekly',
                        'task_type' => 'technical_fix',
                        'priority_score' => 85,
                        'title' => $title,
                        'recommendation' => (string) ($issue['fix'] ?? 'راجع التدقيق التقني.'),
                        'status' => 'pending_approval',
                    ]);
                }
            }
        }

        $config->update(['last_run_at' => now()]);

        return $created;
    }

    public function approveTask(AutopilotTask $task, User $approver): AutopilotTask
    {
        $task->update([
            'status' => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);

        return $task->fresh();
    }

    public function rejectTask(AutopilotTask $task): AutopilotTask
    {
        $task->update(['status' => 'rejected']);

        return $task->fresh();
    }

    public function executeApprovedTask(AutopilotTask $task): AutopilotTask
    {
        $config = $this->getOrCreateConfig($task->project);
        if ($config->emergency_paused) {
            throw new RuntimeException('الأوتوبايلوت متوقف مؤقتاً عبر زر إيقاف الطوارئ.');
        }

        if ($task->status !== 'approved') {
            throw new RuntimeException('لا يمكن تنفيذ مهمة قبل اعتمادها من مركز الموافقات.');
        }

        if ($config->spent_this_month_usd >= $config->monthly_budget_usd) {
            throw new RuntimeException('تم الوصول للحد الأقصى لميزانية الأوتوبايلوت الشهرية.');
        }

        $task->update([
            'status' => 'executed',
            'executed_at' => now(),
            'result' => [
                'executed_safely' => true,
                'summary' => 'تم تجهيز خطة التنفيذ واعتمادها في الجدول الزمني.',
            ],
        ]);

        return $task->fresh();
    }

    public function setEmergencyPause(Project $project, bool $paused): AutopilotConfig
    {
        $config = $this->getOrCreateConfig($project);
        $config->update(['emergency_paused' => $paused]);

        return $config->fresh();
    }
}
