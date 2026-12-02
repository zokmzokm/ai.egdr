<?php

namespace App\Services\Seo;

use App\Services\Serp\SerpService;

class KeywordIntelligenceService
{
    public function __construct(
        protected ?SerpService $serpService = null
    ) {
        $this->serpService ??= new SerpService;
    }

    /**
     * Classify Arabic/English search intent, expand long-tail & questions, and compute transparent difficulty.
     */
    public function analyzeKeyword(string $keyword, int $locationCode = 2818, string $languageCode = 'ar'): array
    {
        $clean = trim($keyword);
        $intent = $this->classifyIntent($clean);
        $questions = $this->generateQuestions($clean);
        $longTail = $this->generateLongTail($clean);

        $serp = $this->serpService->fetchSerp($clean, $locationCode, $languageCode);
        $results = $serp['results'] ?? [];

        $exactTitleMatches = 0;
        $authorityHits = 0;
        foreach ($results as $res) {
            $title = mb_strtolower($res['title'] ?? '');
            if ($title !== '' && str_contains($title, mb_strtolower($clean))) {
                $exactTitleMatches++;
            }
            $domain = strtolower($res['domain'] ?? '');
            if (preg_match('/(wikipedia|mawdoo3|webteb|altibbi|youm7|amazon|noon)/', $domain)) {
                $authorityHits++;
            }
        }

        $difficulty = min(100, max(10, ($exactTitleMatches * 8) + ($authorityHits * 10) + (! empty($serp['ai_overview']) ? 12 : 0)));
        $opportunityScore = max(15, 100 - (int) round($difficulty * 0.7));

        return [
            'keyword' => $clean,
            'intent' => $intent,
            'difficulty' => $difficulty,
            'difficulty_methodology' => 'مبني على تطابق العناوين في الصفحة الأولى ('.$exactTitleMatches.')، وجود نطاقات كبرى ('.$authorityHits.')، ووجود AI Overview.',
            'opportunity_score' => $opportunityScore,
            'questions' => $questions,
            'long_tail' => $longTail,
            'is_synthetic' => (bool) ($serp['is_synthetic'] ?? false),
        ];
    }

    public function classifyIntent(string $keyword): string
    {
        $lower = mb_strtolower($keyword);

        if (preg_match('/(سعر|شراء|حجز|احجز|عروض|خصم|كود|ارخص|أرخص|باقات|اشتراك|buy|price|book)/u', $lower)) {
            return 'transactional';
        }
        if (preg_match('/(أفضل|افضل|مقارنة|مقابل|تقييم|تجارب|مراجعة|vs|best|top|review)/u', $lower)) {
            return 'commercial';
        }
        if (preg_match('/(ما هو|ما هي|كيف|لماذا|طريقة|خطوات|دليل|أسباب|اعراض|أعراض|علاج|how|what|why)/u', $lower)) {
            return 'informational';
        }

        return 'commercial';
    }

    /**
     * @return array<int, string>
     */
    public function generateQuestions(string $keyword): array
    {
        return [
            "ما هو {$keyword} وكيف يعمل؟",
            "كم تكلفة أو سعر {$keyword} في مصر؟",
            "ما هي أفضل بدائل وخيارات {$keyword}؟",
            "هل {$keyword} مناسب للمبتدئين؟",
        ];
    }

    /**
     * @return array<int, string>
     */
    public function generateLongTail(string $keyword): array
    {
        return [
            "أفضل {$keyword} في مصر",
            "{$keyword} للمبتدئين خطوة بخطوة",
            "تجربتي مع {$keyword} والنتائج الفعلية",
            "أسعار {$keyword} المحدثة",
        ];
    }

    /**
     * Group a list of keywords into topic clusters by shared root words.
     *
     * @param  array<int, string>  $keywords
     * @return array<string, array<int, string>>
     */
    public function clusterKeywords(array $keywords): array
    {
        $clusters = [];
        foreach ($keywords as $kw) {
            $words = array_values(array_filter(preg_split('/\s+/u', trim($kw)) ?: [], fn ($w) => mb_strlen($w) > 2));
            $topic = $words[0] ?? 'عام';
            $clusters[$topic][] = $kw;
        }

        return $clusters;
    }
}
