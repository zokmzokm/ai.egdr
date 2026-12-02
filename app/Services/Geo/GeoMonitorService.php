<?php

namespace App\Services\Geo;

use App\Models\Prompt;
use App\Models\PromptRun;
use App\Services\Ai\AiService;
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
            $searchMode = in_array($eng, ['perplexity', 'gemini'], true) ? 'search_grounded' : 'llm_only';
            $runData = [
                'prompt_id' => $prompt->id,
                'engine' => $eng,
                'model' => null,
                'search_mode' => $searchMode,
                'data_source' => $searchMode === 'search_grounded' ? 'live_grounded' : 'live_llm',
                'run_status' => 'completed',
                'api_cost_usd' => 0,
                'brand_mentioned' => false,
                'url_cited' => false,
                'citation_url' => null,
                'competitors' => [],
                'verified_citations' => [],
                'run_at' => now(),
            ];

            try {
                $provider = AiService::resolveProvider($eng);
                $inspection = $provider->inspectPresence($prompt->question, $targetDomains);

                $runData['answer'] = $inspection['answer'] ?? ($inspection['response_text'] ?? '');
                $runData['brand_mentioned'] = (bool) ($inspection['brand_mentioned'] ?? false);
                $runData['url_cited'] = (bool) ($inspection['url_cited'] ?? false);
                $runData['citation_url'] = $inspection['citation_url'] ?? null;
                $runData['competitors'] = $inspection['competitors'] ?? [];
                $runData['verified_citations'] = $inspection['citations'] ?? ($runData['citation_url'] ? [$runData['citation_url']] : []);
                $runData['model'] = $inspection['model'] ?? null;
                $runData['api_cost_usd'] = (float) ($inspection['cost_usd'] ?? 0);
            } catch (Exception $e) {
                $runData['run_status'] = 'failed';
                $runData['data_source'] = 'failed';
                $runData['answer'] = 'تعذر إتمام الفحص: '.$e->getMessage();
            }

            $promptRun = PromptRun::create($runData);
            $runs[] = $promptRun;

            // Only trigger closed-loop fix if run succeeded and site was not cited
            if ($promptRun->run_status === 'completed' && ! $promptRun->url_cited) {
                $closedLoop = new GeoClosedLoopService;
                $closedLoop->detectAndCreateFix($promptRun);
            }
        }

        return $runs;
    }
}
