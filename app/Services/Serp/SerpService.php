<?php

namespace App\Services\Serp;

use App\Contracts\SerpProvider;
use App\Models\Gateway;
use App\Models\SerpSnapshot;
use App\Services\Seo\ArabicTextService;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SerpService implements SerpProvider
{
    protected ?string $driver = null;

    protected ?string $login = null;

    protected ?string $password = null;

    protected ?string $apiKey = null;

    public function __construct(?array $credentials = null)
    {
        if ($credentials) {
            $this->driver = $credentials['driver'] ?? null;
            $this->apiKey = $credentials['api_key'] ?? null;
            $this->login = $credentials['login'] ?? ($credentials['api_key'] ?? null);
            $this->password = $credentials['password'] ?? ($credentials['api_secret'] ?? null);
        } else {
            $gateway = Gateway::getDefault('serp');
            $creds = $gateway?->credentials ?? [];
            $this->driver = $gateway?->driver;
            $this->apiKey = $creds['api_key'] ?? env('SERPER_API_KEY');
            $this->login = $creds['login'] ?? ($creds['api_key'] ?? env('DATAFORSEO_LOGIN'));
            $this->password = $creds['password'] ?? ($creds['api_secret'] ?? env('DATAFORSEO_PASSWORD'));
        }
    }

    /**
     * Fetch Google SERP with 24-hour shared caching.
     */
    public function fetchSerp(string $keyword, int $locationCode = 2818, string $languageCode = 'ar'): array
    {
        // 1. Check for recent snapshot within 24 hours
        $cachedSnapshot = SerpSnapshot::whereHas('keyword', function ($q) use ($keyword, $locationCode, $languageCode) {
            $q->where('keyword', $keyword)
                ->where('location_code', $locationCode)
                ->where('language_code', $languageCode);
        })
            ->where('fetched_at', '>=', now()->subHours(24))
            ->latest('fetched_at')
            ->with('results')
            ->first();

        if ($cachedSnapshot && ! (app()->isProduction() && $cachedSnapshot->provider === 'synthetic')) {
            return [
                'from_cache' => true,
                'snapshot_id' => $cachedSnapshot->id,
                'provider' => $cachedSnapshot->provider ?? 'cache',
                'is_synthetic' => ($cachedSnapshot->provider === 'synthetic'),
                'ai_overview' => $cachedSnapshot->ai_overview,
                'results' => $cachedSnapshot->results->toArray(),
            ];
        }

        // 2. Fetch from Serper.dev if configured
        if (($this->driver === 'serper' || (empty($this->password) && ! empty($this->apiKey))) && ! empty($this->apiKey)) {
            return $this->fetchFromSerper($keyword, $locationCode, $languageCode);
        }

        // 3. Fetch from DataForSEO API
        if (empty($this->login) || empty($this->password)) {
            if (app()->isProduction()) {
                throw new RuntimeException('مزود بيانات نتائج البحث (SERP Provider) غير مُعد في بيئة الإنتاج.');
            }

            // Local / testing fallback only
            return $this->generateSyntheticSerp($keyword, $locationCode, $languageCode);
        }

        $url = 'https://api.dataforseo.com/v3/serp/google/organic/live/advanced';
        $postData = [
            [
                'keyword' => $keyword,
                'location_code' => $locationCode,
                'language_code' => $languageCode,
                'depth' => 20,
            ],
        ];

        $response = Http::withBasicAuth($this->login, $this->password)
            ->timeout(60)
            ->post($url, $postData);

        if (! $response->successful()) {
            throw new RuntimeException('DataForSEO API Error: '.$response->body());
        }

        $data = $response->json();
        $items = $data['tasks'][0]['result'][0]['items'] ?? [];
        $aiOverview = null;

        $results = [];
        $position = 1;

        foreach ($items as $item) {
            $type = $item['type'] ?? '';
            if ($type === 'ai_overview') {
                $aiOverview = $item;

                continue;
            }

            if ($type === 'organic') {
                $itemUrl = $item['url'] ?? '';
                $parsedUrl = parse_url($itemUrl);
                $domain = $parsedUrl['host'] ?? '';

                $results[] = [
                    'position' => $position++,
                    'url' => $itemUrl,
                    'domain' => $domain,
                    'title' => $item['title'] ?? '',
                    'headings' => [],
                    'terms' => ArabicTextService::extractKeyphrases($item['description'] ?? '', 10),
                    'faq' => [],
                    'word_count' => 0,
                ];

                if ($position > 20) {
                    break;
                }
            }
        }

        return [
            'from_cache' => false,
            'provider' => 'dataforseo',
            'is_synthetic' => false,
            'ai_overview' => $aiOverview,
            'results' => $results,
            'raw' => $data,
        ];
    }

    /**
     * Fetch live Google SERP from Serper.dev.
     */
    protected function fetchFromSerper(string $keyword, int $locationCode, string $languageCode): array
    {
        $gl = match ($locationCode) {
            2682 => 'sa',
            2784 => 'ae',
            2414 => 'kw',
            2400 => 'jo',
            default => 'eg',
        };

        $response = Http::withHeaders([
            'X-API-KEY' => $this->apiKey,
            'Content-Type' => 'application/json',
        ])
            ->timeout(30)
            ->post('https://google.serper.dev/search', [
                'q' => $keyword,
                'gl' => $gl,
                'hl' => $languageCode,
                'num' => 20,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Serper API Error: '.$response->body());
        }

        $data = $response->json();
        $results = [];

        foreach ($data['organic'] ?? [] as $index => $item) {
            $itemUrl = $item['link'] ?? '';
            $parsedUrl = parse_url($itemUrl);
            $domain = $parsedUrl['host'] ?? '';

            $results[] = [
                'position' => (int) ($item['position'] ?? ($index + 1)),
                'url' => $itemUrl,
                'domain' => $domain,
                'title' => $item['title'] ?? '',
                'headings' => [],
                'terms' => ArabicTextService::extractKeyphrases($item['snippet'] ?? '', 10),
                'faq' => [],
                'word_count' => 0,
            ];
        }

        $aiOverview = $data['aiOverview'] ?? ($data['answerBox'] ?? null);

        return [
            'from_cache' => false,
            'provider' => 'serper',
            'is_synthetic' => false,
            'ai_overview' => $aiOverview,
            'results' => $results,
            'raw' => $data,
        ];
    }

    /**
     * Check rank position (1-100) and ranking metadata for a target URL or domain.
     */
    public function checkRankDetails(string $keyword, string $targetUrl, int $locationCode = 2818, string $languageCode = 'ar'): array
    {
        $serp = $this->fetchSerp($keyword, $locationCode, $languageCode);
        $targetDomain = strtolower((string) (parse_url($targetUrl, PHP_URL_HOST) ?: $targetUrl));
        $targetDomain = preg_replace('/^www\./', '', $targetDomain);

        $position = null;
        $rankingUrl = null;

        foreach ($serp['results'] ?? [] as $res) {
            $resDomain = strtolower((string) ($res['domain'] ?? ''));
            $resDomain = preg_replace('/^www\./', '', $resDomain);
            if ($resDomain === $targetDomain || ($resDomain !== '' && str_contains($resDomain, $targetDomain)) || str_contains($res['url'] ?? '', $targetDomain)) {
                $position = (int) $res['position'];
                $rankingUrl = $res['url'] ?? null;
                break;
            }
        }

        $aiOverviewJson = json_encode($serp['ai_overview'] ?? [], JSON_UNESCAPED_UNICODE);
        $aiCited = $targetDomain !== '' && $aiOverviewJson !== false && str_contains(strtolower($aiOverviewJson), $targetDomain);

        $features = [];
        if (! empty($serp['ai_overview'])) {
            $features[] = 'ai_overview';
        }

        return [
            'position' => $position,
            'ranking_url' => $rankingUrl,
            'ai_overview_cited' => $aiCited,
            'serp_features' => $features,
            'provider' => $serp['provider'] ?? 'synthetic',
            'is_synthetic' => (bool) ($serp['is_synthetic'] ?? false),
            'serp' => $serp,
        ];
    }

    /**
     * Check rank position (1-100) for a target URL or domain.
     */
    public function checkRank(string $keyword, string $targetUrl, int $locationCode = 2818): ?int
    {
        $serp = $this->fetchSerp($keyword, $locationCode);
        $targetDomain = strtolower(parse_url($targetUrl, PHP_URL_HOST) ?? $targetUrl);

        foreach ($serp['results'] ?? [] as $res) {
            $resDomain = strtolower($res['domain'] ?? '');
            if ($resDomain === $targetDomain || str_contains($res['url'] ?? '', $targetUrl)) {
                return (int) $res['position'];
            }
        }

        return null;
    }

    /**
     * Fallback synthetic SERP for local testing before API keys are input.
     */
    protected function generateSyntheticSerp(string $keyword, int $locationCode, string $languageCode): array
    {
        $results = [];
        $domains = ['mawdoo3.com', 'elconsolto.com', 'webteb.com', 'youm7.com', 'altibbi.com'];

        for ($i = 1; $i <= 5; $i++) {
            $domain = $domains[$i - 1] ?? "competitor{$i}.com";
            $results[] = [
                'position' => $i,
                'url' => "https://{$domain}/article-{$i}",
                'domain' => $domain,
                'title' => "دليل شامل عن {$keyword} - {$domain}",
                'headings' => [
                    'h1' => ["كل ما يخص {$keyword}"],
                    'h2' => ["ما هي أهم فوائد {$keyword}؟", "كيف تبدأ مع {$keyword}؟"],
                    'h3' => ['نصائح وتجارب عملية'],
                ],
                'terms' => [
                    $keyword => 8,
                    'طريقة العلاج' => 5,
                    'نصائح طبية' => 4,
                ],
                'faq' => [
                    ['question' => "هل {$keyword} آمن؟", 'answer' => 'نعم، يعتبر آمناً وفعالاً عند اتباع الإرشادات.'],
                ],
                'word_count' => 850 + ($i * 70),
            ];
        }

        return [
            'from_cache' => false,
            'provider' => 'synthetic',
            'is_synthetic' => true,
            'ai_overview' => [
                'text' => "إجابة مباشرة مقترحة حول {$keyword} من محركات الذكاء الاصطناعي.",
                'references' => ["https://{$domains[0]}/article-1"],
            ],
            'results' => $results,
        ];
    }
}
