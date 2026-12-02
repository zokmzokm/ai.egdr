<?php

namespace App\Services\Reports;

use App\Models\Project;
use App\Models\TechnicalAudit;
use App\Services\Geo\GeoAnalyticsService;
use App\Services\Seo\RankTrackerService;

class ReportCenterService
{
    public function buildProjectReport(Project $project, string $period = '30d'): array
    {
        $rankSummary = (new RankTrackerService)->getProjectSummary($project);
        $geoAnalytics = (new GeoAnalyticsService)->getProjectAnalytics($project);
        $latestAudit = TechnicalAudit::where('project_id', $project->id)->latest('audited_at')->first();

        return [
            'project' => [
                'id' => $project->id,
                'name' => $project->name,
                'domain' => $project->domain,
                'niche' => $project->niche,
            ],
            'period' => $period,
            'generated_at' => now()->toIso8601String(),
            'data_status' => $rankSummary['is_synthetic'] ? 'contains_synthetic_serp_fallback' : 'verified_live_data',
            'methodology' => 'الأرقام مجمعة من لقطات RankSnapshot الفعلية وفحوصات PromptRun المكتملة والتدقيق التقني المخزن.',
            'seo' => $rankSummary,
            'geo' => $geoAnalytics,
            'technical' => [
                'score' => $latestAudit?->score,
                'audited_at' => $latestAudit?->audited_at?->toIso8601String(),
                'issues_count' => count($latestAudit?->issues ?? []),
            ],
        ];
    }

    public function exportCsv(Project $project): string
    {
        $report = $this->buildProjectReport($project);
        $lines = [
            "\xEF\xBB\xBFMetric,Value,Source,GeneratedAt",
            'Domain,"'.$project->domain.'",Project,"'.$report['generated_at'].'"',
            'Average Rank,'.($report['seo']['avg_position'] ?? 'N/A').',RankTracker,"'.$report['generated_at'].'"',
            'Top 10 Keywords,'.$report['seo']['top_10'].',RankTracker,"'.$report['generated_at'].'"',
            'GEO Visibility Score,'.$report['geo']['ai_visibility_score'].'%,GeoAnalytics,"'.$report['generated_at'].'"',
            'AI Citation Rate,'.$report['geo']['citation_rate'].'%,GeoAnalytics,"'.$report['generated_at'].'"',
            'Technical SEO Score,'.($report['technical']['score'] ?? 'N/A').',TechnicalAuditor,"'.$report['generated_at'].'"',
        ];

        return implode("\n", $lines)."\n";
    }

    public function exportPrintableHtml(Project $project): string
    {
        $r = $this->buildProjectReport($project);
        $avg = $r['seo']['avg_position'] ?? '—';
        $tech = $r['technical']['score'] ?? '—';

        return "<!DOCTYPE html>\n<html lang=\"ar\" dir=\"rtl\">\n<head><meta charset=\"utf-8\"><title>تقرير Eyes — {$project->name}</title></head>\n<body style=\"font-family:Arial,sans-serif;padding:24px;\">\n<h1>تقرير الأداء التنفيذي — {$project->name} ({$project->domain})</h1>\n<p><strong>تاريخ التقرير:</strong> {$r['generated_at']} | <strong>حالة البيانات:</strong> {$r['data_status']}</p>\n<p><strong>المنهجية:</strong> {$r['methodology']}</p>\n<ul>\n<li>متوسط الترتيب: {$avg}</li>\n<li>كلمات Top 10: {$r['seo']['top_10']}</li>\n<li>سكور الظهور في AI: {$r['geo']['ai_visibility_score']}%</li>\n<li>نسبة الاستشهاد: {$r['geo']['citation_rate']}%</li>\n<li>التدقيق التقني: {$tech}%</li>\n</ul>\n</body>\n</html>";
    }
}
