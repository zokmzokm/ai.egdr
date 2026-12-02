<?php

namespace App\Services\Content;

use App\Models\Article;
use App\Models\Project;
use App\Models\User;
use App\Services\Ai\AiService;
use Exception;

class ContentStudioService
{
    public const YMYL_NICHES = ['medical', 'legal'];

    public function requiresProfessionalReview(Project $project): bool
    {
        return in_array($project->niche, self::YMYL_NICHES, true);
    }

    /**
     * Generate a structured Arabic Content Brief & Outline for a target keyword.
     */
    public function generateBrief(Project $project, string $keyword, ?User $user = null): array
    {
        $ymylNote = $this->requiresProfessionalReview($project)
            ? 'تنبيه YMYL: هذا المجال يتطلب مراجعة مهنية دقيقة ومنع اختلاق أي مصادر أو شهادات غير موثقة.'
            : '';

        $prompt = "أنت مخطط محتوى SEO & GEO محترف.\n"
            ."أنشئ موجز مقال (Content Brief + Outline) باللغة العربية للكلمة المفتاحية: «{$keyword}» لموقع «{$project->name}» ({$project->domain}).\n"
            ."اذكر: 1) نية البحث، 2) 5 عناوين H2 مقترحة، 3) 3 أسئلة FAQ، 4) مصادر مقترحة للتحقق.\n{$ymylNote}";

        try {
            $res = AiService::executeGeneration($prompt, 'content_brief', $user, [
                'max_tokens' => 700,
                'credits_cost' => 1,
            ]);

            return [
                'brief_text' => trim($res['text']),
                'requires_review' => $this->requiresProfessionalReview($project),
                'model' => $res['model'] ?? null,
            ];
        } catch (Exception $e) {
            return [
                'brief_text' => "موجز مقترح لـ «{$keyword}»:\n- H1: الدليل الشامل حول {$keyword}\n- H2: ما هو {$keyword}؟\n- H2: المميزات والمعايير العملية\n- H2: الأسئلة الشائعة",
                'requires_review' => $this->requiresProfessionalReview($project),
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Rewrite a paragraph according to a selected brand tone of voice.
     */
    public function rewriteParagraph(string $paragraph, string $tone = 'professional', ?User $user = null): string
    {
        $toneLabel = match ($tone) {
            'friendly_egyptian' => 'لهجة مصرية مهذبة وواضحة قريبة من القارئ',
            'concise' => 'أسلوب موجز ومباشر للإجابات السريعة',
            'authoritative' => 'أسلوب علمي ومهني موثوق',
            default => 'فصحى احترافية واضحة',
        };

        $res = AiService::executeGeneration(
            "أعد صياغة الفقرة التالية بـ ({$toneLabel}) مع الحفاظ على دقة المعنى وعدم إضافة أي معلومات مختلقة:\n\n{$paragraph}",
            'paragraph_rewrite',
            $user,
            ['max_tokens' => 500, 'credits_cost' => 1]
        );

        return trim($res['text']);
    }

    /**
     * Multi-dimensional Content Quality Score (not based mainly on keyword density or length).
     *
     * @param  array<int, string>  $competitorTerms
     * @return array<string, mixed>
     */
    public function scoreContentQuality(
        string $title,
        string $keyword,
        string $content,
        Project $project,
        array $competitorTerms = []
    ): array {
        $plain = trim(strip_tags($content));
        $wordCount = $plain === '' ? 0 : count(preg_split('/\s+/u', $plain) ?: []);

        // 1. Search Intent Alignment (20)
        $intentScore = ($keyword !== '' && mb_stripos($title.' '.$plain, $keyword) !== false) ? 20 : 6;

        // 2. Structure & Headings (20)
        preg_match_all('/<h[23]\b|^#{2,3}\s/im', $content, $hMatches);
        $hasLists = preg_match('/<ul|<ol|^[-*]\s/im', $content) === 1;
        $structureScore = min(20, (count($hMatches[0] ?? []) >= 2 ? 14 : 6) + ($hasLists ? 6 : 0));

        // 3. Semantic & Question Coverage (20)
        $hasQuestions = str_contains($plain, '؟') || str_contains($plain, '?');
        $covered = 0;
        foreach ($competitorTerms as $term) {
            if ($term !== '' && mb_stripos($plain, (string) $term) !== false) {
                $covered++;
            }
        }
        $termRatio = count($competitorTerms) > 0 ? ($covered / count($competitorTerms)) : 0.7;
        $semanticScore = (int) round(($hasQuestions ? 8 : 2) + (12 * min(1, $termRatio)));

        // 4. Readability & Clarity (15)
        $readabilityScore = $wordCount >= 150 ? 15 : ($wordCount >= 50 ? 10 : 4);

        // 5. Technical SEO & Links (15)
        $hasLinks = preg_match('/<a\s+href=|\[.+\]\(.+\)/i', $content) === 1;
        $techScore = (mb_strlen(trim($title)) >= 20 ? 10 : 4) + ($hasLinks ? 5 : 0);

        // 6. GEO Readiness & Evidence (10)
        $hasNumbers = preg_match('/\d+%|\d{2,}/', $plain) === 1;
        $geoScore = ($hasNumbers ? 6 : 2) + (str_contains($content, 'geo-direct-answer') || $hasQuestions ? 4 : 1);

        $total = min(100, $intentScore + $structureScore + $semanticScore + $readabilityScore + $techScore + $geoScore);

        $improvements = [];
        if ($structureScore < 20) {
            $improvements[] = 'أضف عناوين فرعية (H2/H3) وقوائم نقطية لتسهيل القراءة والاقتباس.';
        }
        if (! $hasQuestions) {
            $improvements[] = 'أضف قسم أسئلة شائعة (FAQ) بصيغة سؤال وجواب.';
        }
        if (! $hasLinks) {
            $improvements[] = 'أضف روابط داخلية لصفحات ذات صلة أو مصادر موثوقة.';
        }
        if ($this->requiresProfessionalReview($project)) {
            $improvements[] = 'محتوى YMYL (طبي/قانوني): يتطلب مراجعة متخصصة قبل النشر الخارجي.';
        }

        return [
            'total_score' => $total,
            'dimensions' => [
                'intent_alignment' => ['score' => $intentScore, 'max' => 20],
                'structure_and_headings' => ['score' => $structureScore, 'max' => 20],
                'semantic_coverage' => ['score' => $semanticScore, 'max' => 20],
                'readability' => ['score' => $readabilityScore, 'max' => 15],
                'technical_seo' => ['score' => $techScore, 'max' => 15],
                'geo_readiness' => ['score' => $geoScore, 'max' => 10],
            ],
            'requires_review' => $this->requiresProfessionalReview($project),
            'improvements' => $improvements,
            'disclaimer' => 'درجة الجودة تقيس بنية المقال واكتماله التحريري وليست ضماناً للترتيب.',
        ];
    }

    public function exportAsHtml(Article $article): string
    {
        $body = $article->content_html ?: $article->content;

        return "<!DOCTYPE html>\n<html lang=\"ar\" dir=\"rtl\">\n<head><meta charset=\"utf-8\"><title>{$article->title}</title></head>\n<body>\n<h1>{$article->title}</h1>\n{$body}\n</body>\n</html>";
    }

    public function exportAsMarkdown(Article $article): string
    {
        $plain = trim(strip_tags((string) ($article->content ?: $article->content_html)));

        return "# {$article->title}\n\n{$plain}\n";
    }
}
