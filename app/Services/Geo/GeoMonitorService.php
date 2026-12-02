<?php

namespace App\Services\Geo;

use App\Models\AiCall;
use App\Models\Prompt;
use App\Models\PromptRun;
use App\Models\Setting;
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
            $runData = [
                'prompt_id' => $prompt->id,
                'engine' => $eng,
                'model' => null,
                'search_mode' => 'UNAVAILABLE',
                'data_source' => 'UNAVAILABLE',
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
                $startTime = microtime(true);
                $provider = AiService::resolveProvider($eng);
                $inspection = $provider->inspectPresence($prompt->question, $targetDomains);

                $actualMode = $inspection['search_mode'] ?? 'LLM_ONLY';
                $runData['search_mode'] = $actualMode;
                $runData['data_source'] = $actualMode;
                $runData['answer'] = $inspection['answer'] ?? ($inspection['response_text'] ?? '');
                $runData['brand_mentioned'] = (bool) ($inspection['brand_mentioned'] ?? false);
                $runData['url_cited'] = $actualMode === 'VERIFIED_SEARCH_GROUNDED'
                    ? (bool) ($inspection['url_cited'] ?? false)
                    : false;
                $runData['citation_url'] = $runData['url_cited'] ? ($inspection['citation_url'] ?? null) : null;
                $runData['competitors'] = $inspection['competitors'] ?? [];
                $runData['verified_citations'] = $actualMode === 'VERIFIED_SEARCH_GROUNDED'
                    ? ($inspection['citations'] ?? ($runData['citation_url'] ? [$runData['citation_url']] : []))
                    : [];
                $runData['model'] = $inspection['model'] ?? null;
                $runData['api_cost_usd'] = (float) ($inspection['cost_usd'] ?? 0);

                $rate = (float) Setting::get('exchange_rate_usd_egp', 50.00);
                $aiCall = AiCall::create([
                    'user_id' => $project->user_id,
                    'provider' => $eng,
                    'model' => $runData['model'] ?? $eng,
                    'purpose' => 'geo_presence_scan',
                    'input_tokens' => 0,
                    'output_tokens' => 0,
                    'cost_usd' => $runData['api_cost_usd'],
                    'cost_egp' => round($runData['api_cost_usd'] * $rate, 4),
                    'exchange_rate' => $rate,
                    'duration_ms' => (int) ((microtime(true) - $startTime) * 1000),
                    'status' => 'success',
                ]);
                $runData['ai_call_id'] = $aiCall->id;
            } catch (Exception $e) {
                $runData['run_status'] = 'failed';
                $runData['search_mode'] = 'FAILED';
                $runData['data_source'] = 'FAILED';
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
