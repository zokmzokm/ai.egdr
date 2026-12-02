<?php

namespace App\Services\Geo;

use App\Models\Article;
use App\Models\Project;
use App\Models\PromptRun;

class GeoAnalyticsService
{
    /**
     * Compute grounded GEO visibility metrics, AI Share of Voice, and competitor citation share.
     */
    public function getProjectAnalytics(Project $project): array
    {
        $allRuns = PromptRun::whereHas('prompt', fn ($q) => $q->where('project_id', $project->id))
            ->latest('run_at')
            ->get();

        $failedRunsCount = $allRuns->where('run_status', 'failed')->count();
        $totalAll = $allRuns->count();
        $failureRate = $totalAll > 0 ? round(($failedRunsCount / $totalAll) * 100, 1) : 0.0;

        $runs = $allRuns->where('run_status', 'completed')->where('search_mode', '!=', 'DEMO')->values();

        $totalRuns = $runs->count();
        $citedCount = $runs->where('url_cited', true)->count();
        $mentionedCount = $runs->where('brand_mentioned', true)->count();

        $citationRate = $totalRuns > 0 ? round(($citedCount / $totalRuns) * 100, 1) : 0.0;
        $mentionRate = $totalRuns > 0 ? round(($mentionedCount / $totalRuns) * 100, 1) : 0.0;

        $competitorHits = [];
        $topCitedPages = [];
        $byEngine = [];

        foreach ($runs as $run) {
            $eng = $run->engine ?? 'gemini';
            if (! isset($byEngine[$eng])) {
                $byEngine[$eng] = ['runs' => 0, 'cited' => 0, 'mentioned' => 0];
            }
            $byEngine[$eng]['runs']++;
            if ($run->url_cited) {
                $byEngine[$eng]['cited']++;
                if ($run->citation_url) {
                    $topCitedPages[$run->citation_url] = ($topCitedPages[$run->citation_url] ?? 0) + 1;
                }
            }
            if ($run->brand_mentioned) {
                $byEngine[$eng]['mentioned']++;
            }

            foreach ($run->competitors ?? [] as $comp) {
                $host = strtolower((string) (parse_url($comp['url'] ?? '', PHP_URL_HOST) ?: ($comp['domain'] ?? '')));
                if ($host !== '') {
                    $competitorHits[$host] = ($competitorHits[$host] ?? 0) + 1;
                }
            }
        }

        arsort($competitorHits);
        arsort($topCitedPages);

        $totalCitationsAcrossMarket = $citedCount + array_sum($competitorHits);
        $shareOfVoice = $totalCitationsAcrossMarket > 0
            ? round(($citedCount / $totalCitationsAcrossMarket) * 100, 1)
            : 0.0;

        return [
            'sample_size' => $totalRuns,
            'failed_runs_count' => $failedRunsCount,
            'failure_rate' => $failureRate,
            'measured_at' => $runs->first()?->run_at?->toIso8601String(),
            'methodology' => 'مبني حصرياً على الفحوصات المكتملة (run_status=completed) واستبعاد الفحوص الفاشلة والتجريبية.',
            'ai_visibility_score' => (int) round(($citationRate * 0.7) + ($mentionRate * 0.3)),
            'citation_rate' => $citationRate,
            'brand_mention_rate' => $mentionRate,
            'ai_share_of_voice' => $shareOfVoice,
            'competitor_shares' => array_slice($competitorHits, 0, 5, true),
            'top_cited_pages' => array_slice($topCitedPages, 0, 5, true),
            'by_engine' => $byEngine,
        ];
    }

    /**
     * Evaluate an article's GEO content readiness without claiming llms.txt or any score guarantees ranking.
     */
    public function scoreContentReadiness(Article $article): array
    {
        $html = (string) ($article->content_html ?: $article->content ?: '');
        $plain = trim(strip_tags($html));

        $hasDirectAnswer = preg_match('/geo-direct-answer|<h2[^>]*>.*?(ما هو|كيف|أفضل)/iu', $html) === 1;
        $hasFaq = preg_match('/faq|الأسئلة الشائعة|؟/u', $plain) === 1;
        $hasNumbers = preg_match('/\d+%|\d{2,}/', $plain) === 1;
        $hasSchema = ! empty($article->schema_json);
        $wordCount = $plain === '' ? 0 : count(preg_split('/\s+/u', $plain) ?: []);

        $score = ($hasDirectAnswer ? 25 : 5)
            + ($hasFaq ? 20 : 0)
            + ($hasNumbers ? 20 : 5)
            + ($hasSchema ? 20 : 0)
            + ($wordCount >= 500 ? 15 : 5);

        return [
            'readiness_score' => min(100, $score),
            'direct_answer_quality' => $hasDirectAnswer,
            'question_coverage' => $hasFaq,
            'evidence_density' => $hasNumbers,
            'structured_data' => $hasSchema,
            'word_count' => $wordCount,
            'note' => 'مؤشر جاهزية للاقتباس بناءً على البنية والوضوح، وليس ضماناً للظهور في إجابات الـ AI.',
        ];
    }
}
