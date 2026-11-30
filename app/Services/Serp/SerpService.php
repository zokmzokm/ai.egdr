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
    protected ?string $login;

    protected ?string $password;

    public function __construct(?array $credentials = null)
    {
        if ($credentials) {
            $this->login = $credentials['login'] ?? ($credentials['api_key'] ?? null);
            $this->password = $credentials['password'] ?? ($credentials['api_secret'] ?? null);
        } else {
            $gateway = Gateway::getDefault('serp');
            $creds = $gateway?->credentials ?? [];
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

        if ($cachedSnapshot) {
            return [
                'from_cache' => true,
                'snapshot_id' => $cachedSnapshot->id,
                'ai_overview' => $cachedSnapshot->ai_overview,
                'results' => $cachedSnapshot->results->toArray(),
            ];
        }

        // 2. Fetch from DataForSEO API
        if (empty($this->login) || empty($this->password)) {
            // If no credentials configured yet, generate realistic synthetic SERP for offline testing
            return $this->generateSyntheticSerp($keyword, $locationCode, $languageCode);
        }

        $url = 'https://api.dataforseo.com/v3/serp/google/organic/live/advanced';
        $postData = [
            [
                'keyword' => $keyword,
                'location_code' => $locationCode,
                'language_code' => $languageCode,
                'depth' => 10,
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

                if ($position > 10) {
                    break;
                }
            }
        }

        return [
            'from_cache' => false,
            'ai_overview' => $aiOverview,
            'results' => $results,
            'raw' => $data,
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
            'ai_overview' => [
                'text' => "إجابة مباشرة مقترحة حول {$keyword} من محركات الذكاء الاصطناعي.",
                'references' => ["https://{$domains[0]}/article-1"],
            ],
            'results' => $results,
        ];
    }
}
