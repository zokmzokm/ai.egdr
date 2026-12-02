<?php

namespace App\Services\Seo;

use App\Models\Keyword;
use App\Models\Project;
use App\Models\RankSnapshot;
use App\Services\Serp\SerpService;

class RankTrackerService
{
    public function __construct(
        protected ?SerpService $serpService = null
    ) {
        $this->serpService ??= new SerpService;
    }

    /**
     * Check current SERP rank for a keyword and record a RankSnapshot with delta vs previous snapshot.
     */
    public function checkKeywordRank(Keyword $keyword): RankSnapshot
    {
        $project = $keyword->project;
        $previous = $keyword->latestRankSnapshot;

        $details = $this->serpService->checkRankDetails(
            $keyword->keyword,
            $project->domain,
            $keyword->location_code ?? 2818,
            $keyword->language_code ?? 'ar'
        );

        $currentPos = $details['position'];
        $previousPos = $previous?->position;

        // Positive delta = rank improved (e.g., 10 -> 3 = +7). Negative delta = rank dropped.
        $delta = 0;
        if ($currentPos !== null && $previousPos !== null) {
            $delta = $previousPos - $currentPos;
        }

        $snapshot = RankSnapshot::create([
            'project_id' => $project->id,
            'keyword_id' => $keyword->id,
            'position' => $currentPos,
            'previous_position' => $previousPos,
            'delta' => $delta,
            'ranking_url' => $details['ranking_url'],
            'ai_overview_cited' => $details['ai_overview_cited'],
            'serp_features' => $details['serp_features'],
            'source' => $details['provider'],
            'checked_at' => now(),
        ]);

        $keyword->update(['last_checked_at' => now()]);

        return $snapshot;
    }

    /**
     * Check ranks for all keywords in a project.
     *
     * @return array<int, RankSnapshot>
     */
    public function checkProjectRanks(Project $project): array
    {
        $snapshots = [];
        foreach ($project->keywords as $keyword) {
            $snapshots[] = $this->checkKeywordRank($keyword);
        }

        return $snapshots;
    }

    /**
     * Summarize ranking KPIs and biggest movers for a project.
     *
     * @return array{
     *     total_keywords: int,
     *     ranked_count: int,
     *     avg_position: float|null,
     *     top_3: int,
     *     top_10: int,
     *     improved: int,
     *     dropped: int,
     *     ai_cited: int,
     *     is_synthetic: bool,
     *     biggest_gainers: array<int, array<string, mixed>>,
     *     biggest_losers: array<int, array<string, mixed>>
     * }
     */
    public function getProjectSummary(Project $project): array
    {
        $keywords = $project->keywords()->with('latestRankSnapshot')->get();

        $positions = [];
        $top3 = 0;
        $top10 = 0;
        $improved = 0;
        $dropped = 0;
        $aiCited = 0;
        $isSynthetic = false;
        $gainers = [];
        $losers = [];

        foreach ($keywords as $kw) {
            $snap = $kw->latestRankSnapshot;
            if (! $snap) {
                continue;
            }

            if ($snap->source === 'synthetic') {
                $isSynthetic = true;
                if (app()->isProduction()) {
                    continue;
                }
            }

            if ($snap->ai_overview_cited) {
                $aiCited++;
            }

            if ($snap->position !== null) {
                $positions[] = $snap->position;
                if ($snap->position <= 3) {
                    $top3++;
                }
                if ($snap->position <= 10) {
                    $top10++;
                }
            }

            if ($snap->delta > 0) {
                $improved++;
                $gainers[] = [
                    'keyword' => $kw->keyword,
                    'position' => $snap->position,
                    'delta' => $snap->delta,
                ];
            } elseif ($snap->delta < 0) {
                $dropped++;
                $losers[] = [
                    'keyword' => $kw->keyword,
                    'position' => $snap->position,
                    'delta' => $snap->delta,
                ];
            }
        }

        usort($gainers, fn ($a, $b) => $b['delta'] <=> $a['delta']);
        usort($losers, fn ($a, $b) => $a['delta'] <=> $b['delta']);

        return [
            'total_keywords' => $keywords->count(),
            'ranked_count' => count($positions),
            'avg_position' => count($positions) > 0 ? round(array_sum($positions) / count($positions), 1) : null,
            'top_3' => $top3,
            'top_10' => $top10,
            'improved' => $improved,
            'dropped' => $dropped,
            'ai_cited' => $aiCited,
            'is_synthetic' => $isSynthetic,
            'biggest_gainers' => array_slice($gainers, 0, 3),
            'biggest_losers' => array_slice($losers, 0, 3),
        ];
    }
}
