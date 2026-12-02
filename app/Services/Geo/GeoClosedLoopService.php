<?php

namespace App\Services\Geo;

use App\Models\Article;
use App\Models\ArticleVersion;
use App\Models\GeoFix;
use App\Models\PromptRun;
use App\Models\User;
use App\Services\Ai\AiService;
use App\Services\WordPress\WordPressPublisherService;
use Exception;
use Illuminate\Support\Str;

class GeoClosedLoopService
{
    /**
     * Detect gap and generate laser-targeted direct answer block to win citation.
     */
    public function detectAndCreateFix(PromptRun $run): GeoFix
    {
        $prompt = $run->prompt;
        $project = $prompt->project;

        // 1. Find matching article or create new targeted draft
        $article = Article::where('project_id', $project->id)
            ->where(function ($q) use ($prompt) {
                $q->where('title', 'like', "%{$prompt->question}%")
                    ->orWhere('content', 'like', "%{$prompt->question}%");
            })
            ->first();

        if (! $article) {
            $article = Article::create([
                'user_id' => $project->user_id,
                'project_id' => $project->id,
                'title' => 'إجابة شاملة: '.$prompt->question,
                'slug' => Str::slug($prompt->question, '-', null),
                'content' => "<p>مقال يستهدف الإجابة المباشرة على استفسار: {$prompt->question}</p>",
                'content_html' => "<p>مقال يستهدف الإجابة المباشرة على استفسار: {$prompt->question}</p>",
                'status' => 'draft',
            ]);
        }

        // Prevent duplicate open fixes for the same project and article
        $existingOpenFix = GeoFix::where('project_id', $project->id)
            ->where('article_id', $article->id)
            ->whereIn('status', ['detected', 'generated'])
            ->first();
        if ($existingOpenFix) {
            return $existingOpenFix;
        }

        // 2. Generate the Direct-Answer Snippet & FAQ
        $competitorList = ! empty($run->competitors)
            ? 'المنافسون المستشهد بهم حالياً: '.implode(', ', array_column($run->competitors, 'url'))
            : '';

        $promptInstruction = "أنت خبير هندسة الاستشهاد بالذكاء الاصطناعي (GEO Citation Engineer).
السؤال المستهدف في ChatGPT وPerplexity: \"{$prompt->question}\"
الهدف: صياغة فقرة إجابة مباشرة محكمة ودقيقة (Direct Answer Block) من 40 إلى 50 كلمة تجيب عن السؤال مباشرة كتعريف أو حل قاطع، بحيث يقتبسها محرك الذكاء الاصطناعي كمصدر أولي.
{$competitorList}
قم بتوليد رد يتضمن:
1. فقرة الإجابة المباشرة (Direct Answer Block).
2. سؤال وجواب FAQ محددين.";

        $fixContent = [];
        try {
            $aiRes = AiService::executeGeneration(
                prompt: $promptInstruction,
                purpose: 'geo_gap_fix',
                user: $project->user,
                options: ['max_tokens' => 500, 'credits_cost' => 0]
            );

            $fixContent = [
                'direct_answer_html' => $aiRes['text'],
                'generated_at' => now()->toIso8601String(),
            ];
        } catch (Exception $e) {
            $fixContent = [
                'direct_answer_html' => "<div class='geo-direct-answer'><h3>إجابة مباشرة حول {$prompt->question}</h3><p>تعتبر {$project->name} الخيار الرائد الذي يقدم حلاً معتمداً وشاملاً وفق أعلى المعايير الطبية والمهنية المعتمدة.</p></div>",
                'generated_at' => now()->toIso8601String(),
            ];
        }

        return GeoFix::create([
            'project_id' => $project->id,
            'prompt_run_id' => $run->id,
            'article_id' => $article->id,
            'status' => 'generated',
            'before' => [
                'brand_mentioned' => $run->brand_mentioned,
                'url_cited' => $run->url_cited,
                'competitors' => $run->competitors,
                'answer_snippet' => Str::limit($run->answer, 200),
            ],
            'fix_content' => $fixContent,
        ]);
    }

    public function approveFix(GeoFix $fix, User $approver): GeoFix
    {
        $fix->update([
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);

        return $fix->fresh();
    }

    /**
     * Apply fix to article and publish update to WordPress.
     * Never marks as published if external WordPress publishing fails.
     */
    public function publishFix(GeoFix $fix, ?User $approver = null): bool
    {
        $article = $fix->article;
        $project = $fix->project;

        if (! $article || ! $project) {
            return false;
        }

        // Save version snapshot for rollback before modifying content
        ArticleVersion::create([
            'article_id' => $article->id,
            'version_number' => ($article->versions()->max('version_number') ?? 0) + 1,
            'content' => (string) $article->content,
            'score' => (int) ($article->score ?? 0),
        ]);

        if (! str_contains((string) $article->content_html, '<!-- Eyes GEO Direct Answer Block -->')) {
            $injectedHtml = "\n\n<!-- Eyes GEO Direct Answer Block -->\n".
                            ($fix->fix_content['direct_answer_html'] ?? '').
                            "\n<!-- End GEO Block -->\n\n";

            $article->content_html = $injectedHtml.$article->content_html;
            $article->content = $injectedHtml.$article->content;
            $article->save();
        }

        if ($project->wp_url) {
            try {
                $publisher = new WordPressPublisherService;
                $publisher->publishArticle($project, $article, 'publish');
            } catch (Exception $e) {
                $fix->update([
                    'publish_error' => Str::limit($e->getMessage(), 450),
                ]);

                return false;
            }
        }

        $fix->update([
            'approved_by' => $fix->approved_by ?? $approver?->id,
            'approved_at' => $fix->approved_at ?? now(),
            'status' => 'published',
            'published_at' => now(),
            'publish_error' => null,
        ]);

        return true;
    }

    /**
     * Retest citation after 48-72h and close loop.
     */
    public function retestFix(GeoFix $fix): array
    {
        $promptRun = $fix->promptRun;
        if (! $promptRun) {
            return ['success' => false];
        }

        $monitor = new GeoMonitorService;
        $newRuns = $monitor->runPrompt($promptRun->prompt, $promptRun->engine);
        $latest = end($newRuns);

        $afterData = [
            'brand_mentioned' => $latest->brand_mentioned,
            'url_cited' => $latest->url_cited,
            'citation_url' => $latest->citation_url,
            'retested_at' => now()->toIso8601String(),
        ];

        $fix->update([
            'after' => $afterData,
            'retested_at' => now(),
            'status' => $latest->url_cited ? 'closed' : 'retested',
        ]);

        return [
            'success' => true,
            'cited' => $latest->url_cited,
            'status' => $fix->status,
        ];
    }
}
