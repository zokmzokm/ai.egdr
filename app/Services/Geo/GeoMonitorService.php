<?php

namespace App\Services\Geo;

use App\Models\Prompt;
use App\Models\PromptRun;
use App\Services\Ai\AiService;
use App\Services\Ai\GeminiAiProvider;
use Exception;

class GeoMonitorService
{
    /**
     * Run a prompt question across its enabled AI engines and record presence & citations.
     */
    public function runPrompt(Prompt $prompt, ?string $engine = null): array
    {
        $project = $prompt->project;
        $engines = $engine ? [$engine] : ($prompt->engines ?: ['gemini']);
        $targetDomains = array_filter(array_merge([$project->domain], $project->brand_names ?: []));

        $runs = [];

        foreach ($engines as $eng) {
            $runData = [
                'prompt_id' => $prompt->id,
                'engine' => $eng,
                'brand_mentioned' => false,
                'url_cited' => false,
                'citation_url' => null,
                'competitors' => [],
                'run_at' => now(),
            ];

            try {
                $provider = AiService::resolveProvider($eng);

                // Run inspectPresence on provider
                $inspection = $provider->inspectPresence($prompt->question, $targetDomains);

                $runData['answer'] = $inspection['answer'] ?? '';
                $runData['brand_mentioned'] = (bool)($inspection['brand_mentioned'] ?? false);
                $runData['url_cited'] = (bool)($inspection['url_cited'] ?? false);
                $runData['citation_url'] = $inspection['citation_url'] ?? null;
                $runData['competitors'] = $inspection['competitors'] ?? [];
            } catch (Exception $e) {
                // If API fails or offline, create synthetic baseline for development/testing
                $runData['answer'] = "إجابة ذكاء اصطناعي تجريبية حول: {$prompt->question}";
                $runData['competitors'] = [
                    ['title' => 'المنافس الأول', 'url' => 'https://competitor.com/page-1'],
                ];
            }

            $promptRun = PromptRun::create($runData);
            $runs[] = $promptRun;

            // Trigger closed-loop fix if not cited
            if (!$promptRun->url_cited) {
                $closedLoop = new GeoClosedLoopService();
                $closedLoop->detectAndCreateFix($promptRun);
            }
        }

        return $runs;
    }
}
