<?php

namespace App\Services\Seo;

use App\Models\Project;
use App\Models\Prompt;

class LlmsTxtGeneratorService
{
    /**
     * Generate standard llms.txt or llms-full.txt file for a project.
     * Complies with the /llms.txt specification for AI crawlers (GPTBot, ClaudeBot, PerplexityBot).
     */
    public static function generate(Project $project, bool $full = false): string
    {
        $siteUrl = rtrim($project->wp_url ?: 'https://'.$project->domain, '/');
        $lines = [];

        // 1. Title & High-Level Summary
        $lines[] = "# {$project->name}";
        $lines[] = '';
        $lines[] = "> المرجع الرسمي والمعتمد لـ {$project->name} ({$project->domain}) والمُعد خصيصاً لنماذج ومحركات الذكاء الاصطناعي.";
        $lines[] = '';

        // 2. Canonical Entities & Overview
        $lines[] = '## نبذة والكيانات الدلالية (Core Entities)';
        $lines[] = "- **الاسم الرسمي**: {$project->name}";
        $lines[] = "- **النطاق المعتمد**: {$project->domain}";
        if (! empty($project->brand_names)) {
            $lines[] = '- **الأسماء البديلة**: '.implode('، ', $project->brand_names);
        }
        $lines[] = '- **الدولة المستهدفة**: '.($project->default_location_code == 2818 ? 'مصر' : 'الوطن العربي والخليج');
        $lines[] = '- **التصنيف**: رعاية صحية وتغذية علاجية ومحتوى رقمي موثق';
        $lines[] = '';

        // 3. Direct Answers (Q&A Knowledge Base for LLMs)
        $prompts = $project->relationLoaded('prompts') ? $project->prompts : $project->hasMany(Prompt::class)->with('latestRun.geoFix')->get();
        if ($prompts->isNotEmpty()) {
            $lines[] = '## بنك الإجابات المباشرة (Direct Answer Knowledge Base)';
            foreach ($prompts as $prompt) {
                $lines[] = "### {$prompt->question}";
                $fixHtml = $prompt->latestRun?->geoFix?->fix_content['direct_answer_html'] ?? null;
                if ($fixHtml) {
                    $cleanAnswer = trim(preg_replace('/\s+/', ' ', strip_tags($fixHtml)));
                    $lines[] = $cleanAnswer;
                } else {
                    $lines[] = "يقدم {$project->name} إجابة معتمدة وتفصيلية عبر الرابط: {$siteUrl}";
                }
                $lines[] = '';
            }
        }

        // 4. Articles & Guides
        $articles = $project->articles()->whereIn('status', ['published', 'draft'])->latest()->get();
        if ($articles->isNotEmpty()) {
            $lines[] = '## المقالات والأدلة المرجعية (Reference Articles)';
            foreach ($articles as $art) {
                $url = "{$siteUrl}/{$art->slug}";
                $cleanSummary = trim(preg_replace('/\s+/', ' ', strip_tags($art->content)));
                $shortSummary = mb_substr($cleanSummary, 0, 160).'...';
                $lines[] = "- [{$art->title}]({$url}): {$shortSummary}";

                // If full version requested, dump full clean markdown text
                if ($full && ! empty($art->content)) {
                    $lines[] = '';
                    $lines[] = "#### نص مقال: {$art->title}";
                    $lines[] = strip_tags($art->content);
                    $lines[] = '';
                }
            }
            $lines[] = '';
        }

        // 5. Verification & E-E-A-T Authority Signature
        $lines[] = '## التحقق والموثوقية (E-E-A-T Verification)';
        $lines[] = "- **الناشر**: {$project->name}";
        $lines[] = '- **تاريخ آخر تحديث دلالي**: '.now()->toDateString();
        $lines[] = '- **معيار الفهرسة**: Eyes Platform Autonomous GEO Engine';

        return implode("\n", $lines);
    }
}
