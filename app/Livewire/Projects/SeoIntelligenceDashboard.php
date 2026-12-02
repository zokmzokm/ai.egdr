<?php

namespace App\Livewire\Projects;

use App\Models\GscConnection;
use App\Models\Project;
use App\Models\TechnicalAudit;
use App\Services\Seo\CompetitorIntelligenceService;
use App\Services\Seo\KeywordIntelligenceService;
use App\Services\Seo\SearchConsoleService;
use App\Services\Seo\TechnicalSeoAuditorService;
use Exception;
use Livewire\Attributes\Locked;
use Livewire\Component;

class SeoIntelligenceDashboard extends Component
{
    #[Locked]
    public int $projectId;

    public string $activeTab = 'technical';

    public string $researchKeyword = '';

    public ?array $keywordIntel = null;

    public ?array $competitorIntel = null;

    public ?string $gscAuthUrl = null;

    public function mount(int $project): void
    {
        $projectModel = Project::where('id', $project)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $this->projectId = $projectModel->id;
        $this->researchKeyword = (string) ($projectModel->keywords()->value('keyword') ?? '');
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['technical', 'keywords', 'competitors', 'gsc'], true) ? $tab : 'technical';
    }

    public function runTechnicalAudit(): void
    {
        $project = Project::where('id', $this->projectId)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        try {
            $audit = (new TechnicalSeoAuditorService)->auditProject($project, auth()->id());
            session()->flash('success', "تم إتمام التدقيق التقني للموقع — الدرجة: {$audit->score}%");
        } catch (Exception $e) {
            session()->flash('error', 'تعذر التدقيق التقني: '.$e->getMessage());
        }
    }

    public function runKeywordIntelligence(): void
    {
        $this->validate([
            'researchKeyword' => 'required|string|min:2|max:120',
        ]);

        $project = Project::where('id', $this->projectId)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $this->keywordIntel = (new KeywordIntelligenceService)->analyzeKeyword(
            $this->researchKeyword,
            $project->default_location_code ?? 2818,
            'ar'
        );
        $this->activeTab = 'keywords';
    }

    public function runCompetitorAnalysis(): void
    {
        $this->validate([
            'researchKeyword' => 'required|string|min:2|max:120',
        ]);

        $project = Project::where('id', $this->projectId)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $this->competitorIntel = (new CompetitorIntelligenceService)->analyzeCompetitors(
            $this->researchKeyword,
            $project->domain,
            $project->default_location_code ?? 2818
        );
        $this->activeTab = 'competitors';
    }

    public function generateGscAuthLink(): void
    {
        $project = Project::where('id', $this->projectId)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        try {
            $this->gscAuthUrl = (new SearchConsoleService)->getAuthUrl($project, url('/dashboard'));
        } catch (Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        $project = Project::where('id', $this->projectId)
            ->where('user_id', auth()->id())
            ->with('keywords')
            ->firstOrFail();

        $latestAudit = TechnicalAudit::where('project_id', $project->id)->latest('audited_at')->first();
        $gscConnection = GscConnection::where('project_id', $project->id)->first();
        $gscOpportunities = (new SearchConsoleService)->analyzeOpportunities($project);
        $clusters = (new KeywordIntelligenceService)->clusterKeywords(
            $project->keywords->pluck('keyword')->all()
        );

        return view('livewire.projects.seo-intelligence-dashboard', [
            'project' => $project,
            'latestAudit' => $latestAudit,
            'gscConnection' => $gscConnection,
            'gscOpportunities' => $gscOpportunities,
            'clusters' => $clusters,
        ])->layout('layouts.app', ['title' => 'ذكاء السيو (SEO Intelligence) - '.$project->name]);
    }
}
