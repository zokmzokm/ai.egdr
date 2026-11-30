<?php

namespace App\Services\Seo;

class ArabicTextService
{
    /**
     * Common Arabic stop words to exclude from keyword density analysis.
     */
    protected static array $stopWords = [
        'في', 'من', 'إلى', 'على', 'عن', 'مع', 'هذا', 'هذه', 'ذلك', 'تلك', 'هؤلاء',
        'التي', 'الذي', 'الذين', 'اللتين', 'اللذين', 'هو', 'هي', 'هم', 'هن', 'أنت',
        'أنا', 'نحن', 'كان', 'كانت', 'يكون', 'تكون', 'ما', 'لا', 'لم', 'لن', 'إن',
        'أن', 'كل', 'بعض', 'غير', 'سوف', 'قد', 'ثم', 'أو', 'أم', 'بل', 'لكن',
        'حيث', 'إذا', 'إذ', 'لو', 'لما', 'بين', 'حول', 'فوق', 'تحت', 'أمام', 'خلف',
        'مثل', 'كما', 'بينما', 'حتى', 'أي', 'أيها', 'أيتها', 'و', 'ف', 'ب', 'ل', 'ك'
    ];

    /**
     * Normalize Arabic text for searching, indexing, and matching.
     * Keeps the original text intact for display, but uses this for comparisons.
     */
    public static function normalize(string $text): string
    {
        // 1. Remove Tashkeel (diacritics: Fatha, Damma, Kasra, Sukun, Tanween, Shadda)
        $text = preg_replace('/[\x{064B}-\x{0652}\x{0670}]/u', '', $text);

        // 2. Remove Tatweel (Kashida)
        $text = preg_replace('/[\x{0640}]/u', '', $text);

        // 3. Normalize Alef variations (أ, إ, آ, ٱ -> ا)
        $text = preg_replace('/[أإآٱ]/u', 'ا', $text);

        // 4. Normalize Taa Marbouta (ة -> ه)
        $text = preg_replace('/ة/u', 'ه', $text);

        // 5. Normalize Yaa / Alef Maksoura (ى -> ي)
        $text = preg_replace('/ى/u', 'ي', $text);

        // 6. Normalize Hamza variants (ؤ -> و, ئ -> ي)
        $text = preg_replace('/ؤ/u', 'و', $text);
        $text = preg_replace('/ئ/u', 'ي', $text);

        // 7. Strip extra whitespaces
        $text = preg_replace('/\s+/u', ' ', $text);

        return trim(mb_strtolower($text, 'UTF-8'));
    }

    /**
     * Extract pure words from text.
     */
    public static function extractWords(string $text, bool $excludeStopWords = true): array
    {
        $normalized = self::normalize($text);
        // Remove punctuation and numbers
        $clean = preg_replace('/[^\p{Arabic}\s]/u', ' ', $normalized);
        $words = array_filter(explode(' ', $clean), fn($w) => mb_strlen(trim($w)) > 1);

        if ($excludeStopWords) {
            $words = array_filter($words, fn($w) => !in_array($w, self::$stopWords));
        }

        return array_values($words);
    }

    /**
     * Calculate keyword density for target keyphrases.
     */
    public static function calculateDensity(string $content, string $keyword): array
    {
        $normalizedContent = self::normalize($content);
        $normalizedKeyword = self::normalize($keyword);

        $totalWords = count(self::extractWords($content, false));
        if ($totalWords === 0) {
            return ['count' => 0, 'density' => 0.0];
        }

        $count = substr_count($normalizedContent, $normalizedKeyword);
        $keywordWordCount = count(explode(' ', $normalizedKeyword));
        $density = ($count * $keywordWordCount / $totalWords) * 100;

        return [
            'count' => $count,
            'density' => round($density, 2),
            'total_words' => $totalWords,
        ];
    }

    /**
     * Extract top terms / n-grams (bigrams and trigrams) from competitors text.
     */
    public static function extractKeyphrases(string $content, int $limit = 30): array
    {
        $words = self::extractWords($content, true);
        $frequencies = [];

        // 1. Unigrams
        foreach ($words as $word) {
            if (mb_strlen($word) > 2) {
                $frequencies[$word] = ($frequencies[$word] ?? 0) + 1;
            }
        }

        // 2. Bigrams
        $wordCount = count($words);
        for ($i = 0; $i < $wordCount - 1; $i++) {
            $bigram = $words[$i] . ' ' . $words[$i + 1];
            $frequencies[$bigram] = ($frequencies[$bigram] ?? 0) + 1;
        }

        // 3. Trigrams
        for ($i = 0; $i < $wordCount - 2; $i++) {
            $trigram = $words[$i] . ' ' . $words[$i + 1] . ' ' . $words[$i + 2];
            $frequencies[$trigram] = ($frequencies[$trigram] ?? 0) + 1;
        }

        arsort($frequencies);
        return array_slice($frequencies, 0, $limit, true);
    }

    /**
     * Audit GEO (Generative Engine Optimization) readiness for ChatGPT, Claude & Perplexity.
     * Evaluates:
     * 1. Direct answer presence in first 100 words (40-60 words definition/solution).
     * 2. Question-based headings (H2/H3 like "ما هو...", "كيف يتم...", "أفضل طريقة...").
     * 3. Bullet points and structured enumeration.
     * 4. Factual density (numbers, statistics, steps).
     */
    public static function auditGeoReadiness(string $contentHtml, string $title, string $targetKeyword): array
    {
        $text = strip_tags($contentHtml);
        $words = self::extractWords($text, false);
        $totalWords = count($words);

        $checks = [];
        $score = 0;

        // Check 1: Target Keyword in Title (20 pts)
        $normalizedTitle = self::normalize($title);
        $normalizedKeyword = self::normalize($targetKeyword);
        $keywordInTitle = str_contains($normalizedTitle, $normalizedKeyword);
        $checks['keyword_in_title'] = [
            'title' => 'الكلمة المفتاحية في العنوان الرئيسي',
            'passed' => $keywordInTitle,
            'points' => $keywordInTitle ? 20 : 0,
            'max' => 20,
            'advice' => $keywordInTitle ? 'ممتاز' : 'أضف الكلمة المفتاحية في بداية العنوان لتعزيز الفهم الدلالي للـ LLMs',
        ];
        $score += $checks['keyword_in_title']['points'];

        // Check 2: Direct Answer Block in First Paragraph (25 pts)
        // LLMs love pulling answers from the very first paragraph if it directly defines or solves the query.
        $firstParagraph = '';
        if (preg_match('/<p>(.*?)<\/p>/ius', $contentHtml, $matches)) {
            $firstParagraph = strip_tags($matches[1]);
        } else {
            $firstParagraph = implode(' ', array_slice($words, 0, 60));
        }
        $firstParaWords = count(self::extractWords($firstParagraph, false));
        $hasDirectAnswer = $firstParaWords >= 20 && $firstParaWords <= 80 && str_contains(self::normalize($firstParagraph), $normalizedKeyword);

        $checks['direct_answer_block'] = [
            'title' => 'كتلة الإجابة المباشرة (Direct Answer Block)',
            'passed' => $hasDirectAnswer,
            'points' => $hasDirectAnswer ? 25 : ($firstParaWords >= 20 ? 10 : 0),
            'max' => 25,
            'advice' => $hasDirectAnswer ? 'صيغة إجابة مباشرة مثالية للاقتباس في ChatGPT وPerplexity' : 'ابدأ المقال بفقرة إجابة مباشرة ومحددة بين 40 إلى 60 كلمة تجيب عن السؤال مباشرة مع ذكر الكلمة المفتاحية',
        ];
        $score += $checks['direct_answer_block']['points'];

        // Check 3: Question-based Headings (H2 / H3) (20 pts)
        preg_match_all('/<h[23][^>]*>(.*?)<\/h[23]>/ius', $contentHtml, $headingMatches);
        $questionWords = ['ما هو', 'ما هي', 'كيف', 'لماذا', 'متى', 'اين', 'أين', 'كم', 'هل', 'طريقة', 'خطوات', 'افضل', 'أفضل'];
        $questionHeadingsCount = 0;
        foreach ($headingMatches[1] ?? [] as $heading) {
            $normHeading = self::normalize($heading);
            foreach ($questionWords as $qw) {
                if (str_contains($normHeading, self::normalize($qw))) {
                    $questionHeadingsCount++;
                    break;
                }
            }
        }
        $hasQuestionHeadings = $questionHeadingsCount >= 2;
        $checks['question_headings'] = [
            'title' => 'عناوين فرعية بصيغة أسئلة واستفسارات (Q&A Style)',
            'passed' => $hasQuestionHeadings,
            'points' => $hasQuestionHeadings ? 20 : ($questionHeadingsCount > 0 ? 10 : 0),
            'max' => 20,
            'advice' => $hasQuestionHeadings ? "يوجد {$questionHeadingsCount} عناوين بصيغة أسئلة تفيد محركات البحث الذكية" : 'استخدم على الأقل عنوانين فرعيين بصيغة أسئلة مثل (كيف يتم... أو ما هو...)',
        ];
        $score += $checks['question_headings']['points'];

        // Check 4: Structured Lists (ul/ol) (15 pts)
        $hasLists = preg_match('/<(ul|ol)[^>]*>/i', $contentHtml) === 1;
        $checks['structured_lists'] = [
            'title' => 'قوائم نقطية أو رقمية منظمة (Bulleted / Numbered Lists)',
            'passed' => $hasLists,
            'points' => $hasLists ? 15 : 0,
            'max' => 15,
            'advice' => $hasLists ? 'وجود القوائم يسهل استخراج الخطوات بواسطة نماذج الذكاء الاصطناعي' : 'أضف قوائم نقطية أو خطوات مرقمة لزيادة فرص الاقتباس في إجابات الـ AI',
        ];
        $score += $checks['structured_lists']['points'];

        // Check 5: Factual Data & Numbers (10 pts)
        $hasNumbers = preg_match('/\d+/u', $text) === 1;
        $checks['factual_density'] = [
            'title' => 'كثافة البيانات والأرقام والنسب الإحصائية',
            'passed' => $hasNumbers,
            'points' => $hasNumbers ? 10 : 0,
            'max' => 10,
            'advice' => $hasNumbers ? 'المحتوى يحتوي على أرقام وحقائق تزيد من مصداقيته' : 'دعّم محتواك بأرقام وإحصائيات دقيقة لتصبح مصدراً موثوقاً للذكاء الاصطناعي',
        ];
        $score += $checks['factual_density']['points'];

        // Check 6: Content Length Sufficiency (10 pts)
        $hasGoodLength = $totalWords >= 600;
        $checks['content_depth'] = [
            'title' => 'عمق وتغطية المحتوى (عدد الكلمات)',
            'passed' => $hasGoodLength,
            'points' => $hasGoodLength ? 10 : ($totalWords >= 300 ? 5 : 0),
            'max' => 10,
            'advice' => $hasGoodLength ? "المقال عميق ووافي ({$totalWords} كلمة)" : "طول المقال الحالي {$totalWords} كلمة، يُفضل ألا يقل عن 600 كلمة لتغطية شاملة",
        ];
        $score += $checks['content_depth']['points'];

        return [
            'total_score' => $score, // out of 100
            'total_words' => $totalWords,
            'checks' => $checks,
            'readiness_grade' => $score >= 80 ? 'ممتاز (جاهز للتصدر والاقتباس)' : ($score >= 60 ? 'جيد (يحتاج تحسينات بسيطة)' : 'ضعيف (يحتاج إعادة هيكلة)'),
        ];
    }
}
