<?php

namespace App\Livewire\Projects;

use App\Models\Keyword;
use App\Models\Project;
use App\Services\Seo\RankTrackerService;
use Exception;
use Livewire\Attributes\Locked;
use Livewire\Component;

class RankTrackerDashboard extends Component
{
    #[Locked]
    public int $projectId;

    public ?int $selectedKeywordId = null;

    public ?int $checkingKeywordId = null;

    public bool $isCheckingAll = false;

    public function mount(int $project): void
    {
        $projectModel = Project::where('id', $project)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $this->projectId = $projectModel->id;
        $this->selectedKeywordId = $projectModel->keywords()->value('id');
    }

    public function selectKeyword(int $keywordId): void
    {
        $exists = Keyword::where('id', $keywordId)
            ->where('project_id', $this->projectId)
            ->exists();

        if ($exists) {
            $this->selectedKeywordId = $keywordId;
        }
    }

    public function checkKeyword(int $keywordId): void
    {
        $project = Project::where('id', $this->projectId)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $keyword = Keyword::where('id', $keywordId)
            ->where('project_id', $project->id)
            ->firstOrFail();

        $this->checkingKeywordId = $keyword->id;

        try {
            $service = new RankTrackerService;
            $snapshot = $service->checkKeywordRank($keyword);
            $this->selectedKeywordId = $keyword->id;

            $posText = $snapshot->position ? "#{$snapshot->position}" : 'خارج أول 20 نتيجة';
            session()->flash('success', "تم تحديث ترتيب \"{$keyword->keyword}\": {$posText}");
        } catch (Exception $e) {
            session()->flash('error', 'تعذر فحص الترتيب: '.$e->getMessage());
        } finally {
            $this->checkingKeywordId = null;
        }
    }

    public function checkAll(): void
    {
        $project = Project::with('keywords')
            ->where('id', $this->projectId)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if ($project->keywords->isEmpty()) {
            session()->flash('error', 'لا توجد كلمات مفتاحية في هذا المشروع بعد.');

            return;
        }

        $this->isCheckingAll = true;

        try {
            $service = new RankTrackerService;
            $snapshots = $service->checkProjectRanks($project);
            session()->flash('success', 'تم تحديث ترتيب '.count($snapshots).' كلمة مفتاحية بنجاح!');
        } catch (Exception $e) {
            session()->flash('error', 'تعذر تحديث الترتيب: '.$e->getMessage());
        } finally {
            $this->isCheckingAll = false;
        }
    }

    public function render()
    {
        $project = Project::where('id', $this->projectId)
            ->where('user_id', auth()->id())
            ->with(['keywords' => function ($q) {
                $q->with('latestRankSnapshot')->latest();
            }])
            ->firstOrFail();

        $service = new RankTrackerService;
        $summary = $service->getProjectSummary($project);

        $selectedKeyword = $this->selectedKeywordId
            ? $project->keywords->firstWhere('id', $this->selectedKeywordId)
            : $project->keywords->first();

        $history = $selectedKeyword
            ? $selectedKeyword->rankSnapshots()->take(15)->get()
            : collect();

        return view('livewire.projects.rank-tracker-dashboard', [
            'project' => $project,
            'summary' => $summary,
            'selectedKeyword' => $selectedKeyword,
            'history' => $history,
        ])->layout('layouts.app', ['title' => 'تتبّع الترتيب (Rank Tracker) - '.$project->name]);
    }
}
