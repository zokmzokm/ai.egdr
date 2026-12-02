<?php

namespace App\Livewire\Projects;

use App\Models\AutopilotTask;
use App\Models\Project;
use App\Services\Autopilot\AutopilotService;
use Exception;
use Livewire\Attributes\Locked;
use Livewire\Component;

class AutopilotCenter extends Component
{
    #[Locked]
    public int $projectId;

    public float $monthlyBudgetUsd = 25.00;

    public function mount(int $project): void
    {
        $projectModel = Project::where('id', $project)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $this->projectId = $projectModel->id;
        $config = (new AutopilotService)->getOrCreateConfig($projectModel);
        $this->monthlyBudgetUsd = $config->monthly_budget_usd;
    }

    public function scanNow(): void
    {
        $project = Project::where('id', $this->projectId)->where('user_id', auth()->id())->firstOrFail();
        $created = (new AutopilotService)->scanAndPropose($project);
        session()->flash('success', 'تم فحص الموقع وتجهيز '.count($created).' مهمة جديدة في مركز الموافقات.');
    }

    public function approve(int $taskId): void
    {
        $task = AutopilotTask::where('id', $taskId)->where('project_id', $this->projectId)->firstOrFail();
        (new AutopilotService)->approveTask($task, auth()->user());
        session()->flash('success', 'تمت الموافقة على المهمة.');
    }

    public function reject(int $taskId): void
    {
        $task = AutopilotTask::where('id', $taskId)->where('project_id', $this->projectId)->firstOrFail();
        (new AutopilotService)->rejectTask($task);
        session()->flash('success', 'تم رفض المهمة.');
    }

    public function executeTask(int $taskId): void
    {
        $task = AutopilotTask::with('project')->where('id', $taskId)->where('project_id', $this->projectId)->firstOrFail();
        try {
            (new AutopilotService)->executeApprovedTask($task);
            session()->flash('success', 'تم تنفيذ المهمة المعتمدة بنجاح.');
        } catch (Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function toggleEmergencyPause(): void
    {
        $project = Project::where('id', $this->projectId)->where('user_id', auth()->id())->firstOrFail();
        $service = new AutopilotService;
        $config = $service->getOrCreateConfig($project);
        $updated = $service->setEmergencyPause($project, ! $config->emergency_paused);
        session()->flash('success', $updated->emergency_paused ? 'تم تفعيل إيقاف الطوارئ للأوتوبايلوت.' : 'تم استئناف عمل الأوتوبايلوت.');
    }

    public function saveBudget(): void
    {
        $this->validate(['monthlyBudgetUsd' => 'required|numeric|min:1|max:5000']);
        $project = Project::where('id', $this->projectId)->where('user_id', auth()->id())->firstOrFail();
        $config = (new AutopilotService)->getOrCreateConfig($project);
        $config->update(['monthly_budget_usd' => $this->monthlyBudgetUsd]);
        session()->flash('success', 'تم تحديث ميزانية الأوتوبايلوت الشهرية.');
    }

    public function render()
    {
        $project = Project::where('id', $this->projectId)->where('user_id', auth()->id())->firstOrFail();
        $config = (new AutopilotService)->getOrCreateConfig($project);
        $tasks = AutopilotTask::where('project_id', $project->id)->orderByDesc('priority_score')->latest()->get();

        return view('livewire.projects.autopilot-center', [
            'project' => $project,
            'config' => $config,
            'tasks' => $tasks,
        ])->layout('layouts.app', ['title' => 'Eyes Autopilot - '.$project->name]);
    }
}
