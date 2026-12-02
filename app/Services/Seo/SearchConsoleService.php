<?php

namespace App\Services\Seo;

use App\Models\GscConnection;
use App\Models\GscMetric;
use App\Models\Project;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SearchConsoleService
{
    public function getAuthUrl(Project $project, string $redirectUri): string
    {
        $clientId = config('services.google.client_id') ?: env('GOOGLE_CLIENT_ID');
        if (empty($clientId)) {
            throw new RuntimeException('معرّف Google OAuth غير مضبوط في الإعدادات (GOOGLE_CLIENT_ID).');
        }

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/webmasters.readonly',
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => (string) $project->id,
        ]);

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.$query;
    }

    public function syncSearchAnalytics(GscConnection $connection, int $days = 28): int
    {
        if (empty($connection->access_token)) {
            throw new RuntimeException('لا يوجد Access Token صالح لاتصال Search Console.');
        }

        $siteEncoded = rawurlencode($connection->site_url);
        $response = Http::withToken($connection->access_token)
            ->timeout(30)
            ->post("https://www.googleapis.com/webmasters/v3/sites/{$siteEncoded}/searchAnalytics/query", [
                'startDate' => now()->subDays($days)->toDateString(),
                'endDate' => now()->subDay()->toDateString(),
                'dimensions' => ['query', 'page', 'device', 'country'],
                'rowLimit' => 250,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Google Search Console API Error: '.$response->body());
        }

        $rows = $response->json('rows') ?? [];
        $inserted = 0;

        foreach ($rows as $row) {
            $keys = $row['keys'] ?? [];
            GscMetric::create([
                'project_id' => $connection->project_id,
                'query' => mb_substr((string) ($keys[0] ?? ''), 0, 255),
                'page_url' => mb_substr((string) ($keys[1] ?? ''), 0, 500),
                'device' => (string) ($keys[2] ?? 'desktop'),
                'country' => (string) ($keys[3] ?? 'egy'),
                'clicks' => (int) ($row['clicks'] ?? 0),
                'impressions' => (int) ($row['impressions'] ?? 0),
                'ctr' => round((float) ($row['ctr'] ?? 0), 4),
                'position' => round((float) ($row['position'] ?? 0), 2),
                'date' => now()->subDay()->toDateString(),
            ]);
            $inserted++;
        }

        $connection->update(['last_synced_at' => now()]);

        return $inserted;
    }

    /**
     * Analyze imported GSC metrics into Low CTR, Quick Wins, Cannibalization, and concrete recommendations.
     */
    public function analyzeOpportunities(Project $project): array
    {
        $metrics = GscMetric::where('project_id', $project->id)->get();

        $lowCtr = [];
        $quickWins = [];
        $byQuery = [];
        $recommendations = [];

        foreach ($metrics as $m) {
            $byQuery[$m->query][] = $m;

            if ($m->impressions >= 100 && $m->ctr < 0.025 && $m->position <= 15) {
                $lowCtr[] = $m;
                $recommendations[] = [
                    'type' => 'low_ctr',
                    'priority' => 'high',
                    'problem' => "نسبة النقر (CTR) منخفضة ({$this->formatPct($m->ctr)}) رغم الظهور المرتفع",
                    'evidence' => "{$m->impressions} ظهور بمتوسط ترتيب #{$m->position}",
                    'affected_page' => $m->page_url,
                    'action' => "أعد صياغة Title وMeta Description لاستهداف «{$m->query}» بعرض قيمة أوضح.",
                    'measurement' => 'مراقبة ارتفاع CTR خلال 14 يوماً في Search Console.',
                ];
            }

            if ($m->position >= 4 && $m->position <= 15 && $m->impressions >= 50) {
                $quickWins[] = $m;
                $recommendations[] = [
                    'type' => 'quick_win',
                    'priority' => 'high',
                    'problem' => "كلمة قريبة من أول 3 نتائج («{$m->query}»)",
                    'evidence' => "الترتيب الحالي #{$m->position} مع {$m->impressions} ظهور",
                    'affected_page' => $m->page_url,
                    'action' => 'أضف فقرة إجابة مباشرة، روابط داخلية، ووسوم FAQPage Schema للصفحة.',
                    'measurement' => 'تحسّن الترتيب إلى Top 3 في Rank Tracker وGSC.',
                ];
            }
        }

        $cannibalization = [];
        foreach ($byQuery as $query => $items) {
            $pages = collect($items)->pluck('page_url')->unique()->values();
            if ($pages->count() >= 2) {
                $cannibalization[] = [
                    'query' => $query,
                    'pages' => $pages->all(),
                ];
                $recommendations[] = [
                    'type' => 'cannibalization',
                    'priority' => 'medium',
                    'problem' => "تضارب صفحات (Cannibalization) على كلمة «{$query}»",
                    'evidence' => $pages->count().' صفحات تتنافس على نفس الاستعلام',
                    'affected_page' => $pages->first(),
                    'action' => 'ادمج المحتوى في صفحة رئيسية واحدة واستخدم Canonical أو 301 للصفحات الفرعية.',
                    'measurement' => 'استقرار صفحة واحدة في GSC وارتفاع متوسط الترتيب.',
                ];
            }
        }

        return [
            'total_clicks' => $metrics->sum('clicks'),
            'total_impressions' => $metrics->sum('impressions'),
            'low_ctr' => array_slice($lowCtr, 0, 10),
            'quick_wins' => array_slice($quickWins, 0, 10),
            'cannibalization' => array_slice($cannibalization, 0, 10),
            'recommendations' => array_slice($recommendations, 0, 15),
        ];
    }

    protected function formatPct(float $ctr): string
    {
        return round($ctr * 100, 2).'%';
    }
}
