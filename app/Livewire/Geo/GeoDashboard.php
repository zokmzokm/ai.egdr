<?php

namespace App\Livewire\Geo;

use App\Models\GeoFix;
use App\Models\Project;
use App\Models\Prompt;
use App\Services\Geo\GeoAnalyticsService;
use App\Services\Geo\GeoClosedLoopService;
use App\Services\Geo\GeoMonitorService;
use Livewire\Attributes\Locked;
use Livewire\Component;

class GeoDashboard extends Component
{
    #[Locked]
    public int $projectId;

    public string $newQuestion = '';

    public string $frequency = 'daily';

    public ?int $runningPromptId = null;

    public ?int $publishingFixId = null;

    public ?int $retestingFixId = null;

    public function mount(int $project)
    {
        $projectModel = Project::where('id', $project)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $this->projectId = $projectModel->id;
    }

    public function addPrompt()
    {
        $this->validate([
            'newQuestion' => 'required|string|min:5|max:255',
        ]);

        $project = Project::where('id', $this->projectId)->where('user_id', auth()->id())->firstOrFail();

        $prompt = Prompt::create([
            'project_id' => $project->id,
            'question' => trim($this->newQuestion),
            'engines' => ['gemini', 'openai'],
            'frequency' => $this->frequency,
            'is_active' => true,
        ]);

        $this->reset('newQuestion');

        // Immediately trigger first monitor run
        $monitor = new GeoMonitorService;
        $monitor->runPrompt($prompt);

        session()->flash('success', 'تمت إضافة سؤال الرصد وتشغيل أول فحص ذكي بنجاح!');
    }

    public function runPromptNow(int $promptId)
    {
        $this->runningPromptId = $promptId;
        $prompt = Prompt::where('id', $promptId)->where('project_id', $this->projectId)->firstOrFail();

        $monitor = new GeoMonitorService;
        $monitor->runPrompt($prompt);

        $this->runningPromptId = null;
        session()->flash('success', "تم فحص السؤال \"{$prompt->question}\" بنجاح عبر محركات الـ AI!");
    }

    public function approveFixNow(int $fixId): void
    {
        $fix = GeoFix::with('project')
            ->where('project_id', $this->projectId)
            ->where('id', $fixId)
            ->firstOrFail();

        abort_unless($fix->project && $fix->project->user_id === auth()->id(), 403);

        (new GeoClosedLoopService)->approveFix($fix, auth()->user());
        session()->flash('success', 'تم اعتماد التعديل للمراجعة البشرية بنجاح.');
    }

    public function publishFixNow(int $fixId)
    {
        $this->publishingFixId = $fixId;
        $fix = GeoFix::with(['article', 'project'])
            ->where('project_id', $this->projectId)
            ->where('id', $fixId)
            ->firstOrFail();

        abort_unless($fix->project && $fix->project->user_id === auth()->id(), 403);

        $closedLoop = new GeoClosedLoopService;
        $ok = $closedLoop->publishFix($fix, auth()->user());

        $this->publishingFixId = null;
        if ($ok) {
            session()->flash('success', 'تم تطبيق كتلة الإجابة المباشرة ونشر التحديث بنجاح!');
        } else {
            session()->flash('error', 'فشل النشر الخارجي على WordPress: '.($fix->fresh()->publish_error ?? 'تحقق من إعدادات الربط.'));
        }
    }

    public function retestFixNow(int $fixId)
    {
        $this->retestingFixId = $fixId;
        $fix = GeoFix::with(['promptRun.prompt', 'project'])
            ->where('project_id', $this->projectId)
            ->where('id', $fixId)
            ->firstOrFail();

        abort_unless($fix->project && $fix->project->user_id === auth()->id(), 403);

        $closedLoop = new GeoClosedLoopService;
        $res = $closedLoop->retestFix($fix);

        $this->retestingFixId = null;
        if ($res['cited']) {
            session()->flash('success', 'مبروك! 🎉 الذكاء الاصطناعي استشهد برابط موقعك الآن كمصدر رسمي.');
        } else {
            session()->flash('info', 'تم إعادة الفحص، النتيجة مسجلة في التقرير.');
        }
    }

    public function render()
    {
        $project = Project::where('id', $this->projectId)->where('user_id', auth()->id())->firstOrFail();

        $prompts = Prompt::where('project_id', $this->projectId)
            ->with(['latestRun'])
            ->latest()
            ->get();

        $fixes = GeoFix::where('project_id', $this->projectId)
            ->with(['promptRun.prompt', 'article'])
            ->latest()
            ->get();

        // Calculate Presence & Citation Stats
        $totalRunsCount = 0;
        $citedRunsCount = 0;
        foreach ($prompts as $p) {
            if ($p->latestRun) {
                $totalRunsCount++;
                if ($p->latestRun->url_cited) {
                    $citedRunsCount++;
                }
            }
        }

        $citationRate = $totalRunsCount > 0 ? round(($citedRunsCount / $totalRunsCount) * 100) : 0;
        $geoAnalytics = (new GeoAnalyticsService)->getProjectAnalytics($project);

        return view('livewire.geo.geo-dashboard', [
            'project' => $project,
            'prompts' => $prompts,
            'fixes' => $fixes,
            'citationRate' => $citationRate,
            'totalPrompts' => $prompts->count(),
            'geoAnalytics' => $geoAnalytics,
        ])->layout('layouts.app', ['title' => 'رصد محركات الذكاء الاصطناعي (GEO)']);
    }
}
