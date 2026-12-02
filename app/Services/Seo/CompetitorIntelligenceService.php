<?php

namespace App\Services\Seo;

use App\Services\Security\UrlSafetyValidator;
use App\Services\Serp\SerpService;
use Illuminate\Support\Facades\Http;
use Throwable;

class CompetitorIntelligenceService
{
    public function __construct(
        protected ?SerpService $serpService = null
    ) {
        $this->serpService ??= new SerpService;
    }

    /**
     * Analyze top SERP competitors with real page structure fetching (H1/H2/Schema/WordCount) guarded by SSRF validation.
     */
    public function analyzeCompetitors(string $keyword, string $projectDomain, int $locationCode = 2818, int $limit = 3): array
    {
        $serp = $this->serpService->fetchSerp($keyword, $locationCode, 'ar');
        $cleanOwn = strtolower(preg_replace('/^www\./', '', $projectDomain));
        $competitors = [];

        foreach ($serp['results'] ?? [] as $res) {
            $domain = strtolower(preg_replace('/^www\./', '', (string) ($res['domain'] ?? '')));
            if ($domain === '' || $domain === $cleanOwn) {
                continue;
            }

            $structure = $this->inspectPageStructure((string) ($res['url'] ?? ''));

            $competitors[] = [
                'position' => (int) ($res['position'] ?? 0),
                'domain' => $domain,
                'url' => $res['url'] ?? '',
                'title' => $res['title'] ?? '',
                'h1_count' => $structure['h1_count'],
                'h2_count' => $structure['h2_count'],
                'word_count' => $structure['word_count'],
                'has_schema' => $structure['has_schema'],
                'fetched_live' => $structure['fetched_live'],
            ];

            if (count($competitors) >= $limit) {
                break;
            }
        }

        return [
            'keyword' => $keyword,
            'is_synthetic' => (bool) ($serp['is_synthetic'] ?? false),
            'competitors' => $competitors,
        ];
    }

    protected function inspectPageStructure(string $url): array
    {
        $fallback = [
            'h1_count' => 0,
            'h2_count' => 0,
            'word_count' => 0,
            'has_schema' => false,
            'fetched_live' => false,
        ];

        try {
            $safeUrl = UrlSafetyValidator::assertSafeExternalUrl($url);
            $response = Http::timeout(5)
                ->withHeaders(['User-Agent' => 'Eyes-Competitor-Analyzer/1.0 (+https://ai.egdr.net)'])
                ->get($safeUrl);

            if (! $response->successful()) {
                return $fallback;
            }

            $html = $response->body();
            preg_match_all('/<h1\b/i', $html, $h1Matches);
            preg_match_all('/<h2\b/i', $html, $h2Matches);
            $text = trim(preg_replace('/\s+/u', ' ', strip_tags($html)) ?? '');

            return [
                'h1_count' => count($h1Matches[0] ?? []),
                'h2_count' => count($h2Matches[0] ?? []),
                'word_count' => $text === '' ? 0 : count(explode(' ', $text)),
                'has_schema' => str_contains($html, 'application/ld+json'),
                'fetched_live' => true,
            ];
        } catch (Throwable $e) {
            return $fallback;
        }
    }
}
