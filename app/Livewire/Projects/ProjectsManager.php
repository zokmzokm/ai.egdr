<?php

namespace App\Livewire\Projects;

use App\Models\Keyword;
use App\Models\Project;
use App\Models\SerpResult;
use App\Models\SerpSnapshot;
use App\Services\Access\QuotaService;
use App\Services\Serp\SerpService;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProjectsManager extends Component
{
    public $showCreateModal = false;

    #[Locked]
    public $selectedProjectId = null;

    // New project fields
    public $name = '';

    public $domain = '';

    public $niche = 'general';

    public $defaultLocationCode = 2818; // Egypt

    public $dialect = 'fusha';

    public $wpUrl = '';

    public $wpUsername = '';

    public $wpAppPassword = '';

    // New keyword field
    public $newKeyword = '';

    // Selected keyword SERP analysis data
    public $analyzingKeywordId = null;

    public $serpAnalysis = null;

    protected $rules = [
        'name' => 'required|string|max:100',
        'domain' => 'required|string|max:150',
        'niche' => 'required|string|in:medical,ecommerce,realestate,legal,tech,local_services,tourism,education,general',
        'defaultLocationCode' => 'required|integer',
        'dialect' => 'required|in:fusha,egyptian',
    ];

    public function createProject()
    {
        $this->validate();

        if (! (new QuotaService)->canCreateProject(auth()->user())) {
            session()->flash('error', 'وصلت للحد الأقصى للمشاريع في باقتك الحالية. قم بالترقية لإضافة المزيد.');

            return;
        }

        $project = Project::create([
            'user_id' => auth()->id(),
            'name' => $this->name,
            'domain' => strtolower(trim($this->domain)),
            'niche' => $this->niche,
            'default_location_code' => $this->defaultLocationCode,
            'dialect' => $this->dialect,
            'wp_url' => $this->wpUrl ? rtrim($this->wpUrl, '/') : null,
            'wp_username' => $this->wpUsername ? trim($this->wpUsername) : null,
            'wp_app_password' => $this->wpAppPassword ? trim($this->wpAppPassword) : null,
        ]);

        $this->reset(['name', 'domain', 'niche', 'wpUrl', 'wpUsername', 'wpAppPassword', 'showCreateModal']);
        $this->selectedProjectId = $project->id;
        session()->flash('success', 'تم إنشاء الموقع بنجاح!');
    }

    public function selectProject(int $id)
    {
        $project = Project::where('id', $id)->where('user_id', auth()->id())->firstOrFail();
        $this->selectedProjectId = $project->id;
        $this->serpAnalysis = null;
    }

    public function updateProjectNiche(string $newNiche)
    {
        if (! array_key_exists($newNiche, Project::NICHES) || ! $this->selectedProjectId) {
            return;
        }

        $project = Project::where('id', $this->selectedProjectId)
            ->where('user_id', auth()->id())
            ->first();

        if ($project) {
            $project->update(['niche' => $newNiche]);
            session()->flash('success', 'تم تحديث مجال الموقع إلى: ' . Project::NICHES[$newNiche]['name']);
        }
    }

    public function addKeyword()
    {
        $this->validate([
            'newKeyword' => 'required|string|min:2|max:100',
            'selectedProjectId' => 'required|exists:projects,id',
        ]);

        $project = Project::where('id', $this->selectedProjectId)->where('user_id', auth()->id())->firstOrFail();

        if (! (new QuotaService)->canAddKeyword(auth()->user(), $project->keywords()->count())) {
            session()->flash('error', 'وصلت للحد الأقصى للكلمات المفتاحية في باقتك الحالية.');

            return;
        }

        $keyword = Keyword::create([
            'project_id' => $project->id,
            'keyword' => trim($this->newKeyword),
            'location_code' => $project->default_location_code,
            'language_code' => 'ar',
        ]);

        $this->reset('newKeyword');
        $this->analyzeKeyword($keyword->id);
    }

    public function analyzeKeyword(int $keywordId)
    {
        $keyword = Keyword::with('project')->findOrFail($keywordId);
        abort_unless($keyword->project && $keyword->project->user_id === auth()->id(), 403);
        $this->analyzingKeywordId = $keywordId;

        $serpService = new SerpService;
        $serpData = $serpService->fetchSerp($keyword->keyword, $keyword->location_code, $keyword->language_code);

        // Store snapshot if not from cache
        if (empty($serpData['from_cache'])) {
            $snapshot = SerpSnapshot::create([
                'keyword_id' => $keyword->id,
                'provider' => 'dataforseo',
                'raw' => $serpData['raw'] ?? [],
                'ai_overview' => $serpData['ai_overview'] ?? null,
                'fetched_at' => now(),
            ]);

            foreach ($serpData['results'] as $res) {
                SerpResult::create([
                    'serp_snapshot_id' => $snapshot->id,
                    'position' => $res['position'],
                    'url' => $res['url'],
                    'domain' => $res['domain'],
                    'title' => $res['title'],
                    'headings' => $res['headings'] ?? [],
                    'terms' => $res['terms'] ?? [],
                    'faq' => $res['faq'] ?? [],
                    'word_count' => $res['word_count'] ?? 0,
                ]);
            }

            $keyword->update(['last_checked_at' => now()]);
        }

        $this->serpAnalysis = $serpData;
        $this->analyzingKeywordId = null;
    }

    public function render()
    {
        $projects = Project::where('user_id', auth()->id())
            ->withCount(['keywords', 'articles'])
            ->with(['keywords' => function ($q) {
                $q->latest()->take(10);
            }])
            ->get();

        $selectedProject = $this->selectedProjectId
            ? $projects->firstWhere('id', $this->selectedProjectId)
            : $projects->first();

        if ($selectedProject && ! $this->selectedProjectId) {
            $this->selectedProjectId = $selectedProject->id;
        }

        return view('livewire.projects.projects-manager', [
            'projects' => $projects,
            'selectedProject' => $selectedProject,
            'niches' => Project::NICHES,
        ])->layout('layouts.app', ['title' => 'مشاريعي والكلمات المفتاحية']);
    }
}
