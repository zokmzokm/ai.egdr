<?php

namespace App\Services\Ai;

use App\Contracts\AiProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiAiProvider implements AiProvider
{
    protected string $apiKey;

    protected string $model;

    protected float $costPerMillionInput;

    protected float $costPerMillionOutput;

    public function __construct(array $credentials = [], array $settings = [])
    {
        $this->apiKey = !empty($credentials['api_key'])
            ? $credentials['api_key']
            : (config('services.gemini.key') ?: env('GEMINI_API_KEY', ''));
        $this->model = !empty($settings['model'])
            ? $settings['model']
            : (config('services.gemini.model') ?: env('GEMINI_MODEL', 'gemini-3.1-flash-lite'));
        $this->costPerMillionInput = (float) ($settings['cost_input_per_m'] ?? 0.075);
        $this->costPerMillionOutput = (float) ($settings['cost_output_per_m'] ?? 0.30);
    }

    public function generate(string $prompt, array $options = []): array
    {
        if (empty($this->apiKey)) {
            throw new RuntimeException('Gemini API key is not configured.');
        }

        $model = $options['model'] ?? $this->model;
        if (str_contains($model, '1.5')) {
            $model = 'gemini-3.1-flash-lite';
        }
        $candidateModels = array_values(array_filter(array_unique([$model, 'gemini-3.1-flash-lite', 'gemini-2.5-flash', 'gemini-flash-latest']), fn($m) => !str_contains($m, '1.5')));

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => $options['temperature'] ?? 0.7,
                'maxOutputTokens' => $options['max_tokens'] ?? 4096,
            ],
        ];

        if (! empty($options['system_instruction'])) {
            $payload['systemInstruction'] = [
                'parts' => [
                    ['text' => $options['system_instruction']],
                ],
            ];
        }

        $data = null;
        $resolvedModel = $model;
        $lastError = null;

        foreach ($candidateModels as $cm) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$cm}:generateContent?key={$this->apiKey}";
            $response = Http::timeout(30)->post($url, $payload);

            if ($response->successful()) {
                $data = $response->json();
                $resolvedModel = $cm;
                break;
            }
            $lastError = $response->body();
        }

        if (! $data) {
            throw new RuntimeException('Gemini API Error: '.$lastError);
        }

        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $usage = $data['usageMetadata'] ?? [];
        $inputTokens = $usage['promptTokenCount'] ?? 0;
        $outputTokens = $usage['candidatesTokenCount'] ?? 0;

        $costUsd = ($inputTokens / 1_000_000 * $this->costPerMillionInput) +
                   ($outputTokens / 1_000_000 * $this->costPerMillionOutput);

        return [
            'text' => $text,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'cost_usd' => round($costUsd, 6),
            'model' => $resolvedModel,
            'raw' => $data,
        ];
    }

    /**
     * Inspect if a brand / domain is cited in search-grounded Gemini responses.
     */
    public function inspectPresence(string $question, array $targetDomains = [], array $options = []): array
    {
        if (empty($this->apiKey)) {
            throw new RuntimeException('Gemini API key is not configured.');
        }

        $model = $options['model'] ?? $this->model;
        if (str_contains($model, '1.5')) {
            $model = 'gemini-3.1-flash-lite';
        }
        $candidateModels = array_values(array_filter(array_unique([$model, 'gemini-3.1-flash-lite', 'gemini-2.5-flash', 'gemini-flash-latest']), fn($m) => !str_contains($m, '1.5')));

        // First attempt with googleSearch tool
        $payloadWithTool = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $question],
                    ],
                ],
            ],
            'tools' => [
                [
                    'googleSearch' => (object) [],
                ],
            ],
        ];

        $data = null;
        $executedModel = $this->model;
        $usedGroundingTool = false;

        $lastError = null;
        foreach ($candidateModels as $cm) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$cm}:generateContent?key={$this->apiKey}";
            $response = Http::timeout(30)->post($url, $payloadWithTool);

            if ($response->successful()) {
                $data = $response->json();
                $executedModel = $cm;
                $usedGroundingTool = true;
                break;
            }
            $lastError = "Model {$cm} with tool failed: HTTP ".$response->status().' -> '.$response->body();
        }

        // If tools returned 429 quota or 400 not supported, fallback to direct LLM (explicitly marked LLM_ONLY)
        if (! $data) {
            $promptDirect = "أجب بدقة وشمولية على هذا السؤال البحثي: '{$question}'.";
            $payloadDirect = [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $promptDirect],
                        ],
                    ],
                ],
            ];

            foreach ($candidateModels as $cm) {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$cm}:generateContent?key={$this->apiKey}";
                $response = Http::timeout(30)->post($url, $payloadDirect);

                if ($response->successful()) {
                    $data = $response->json();
                    $executedModel = $cm;
                    $usedGroundingTool = false;
                    break;
                }
                $lastError = "Model {$cm} direct failed: HTTP ".$response->status().' -> '.$response->body();
            }
        }

        if (! $data) {
            throw new RuntimeException("فشل استعلام الذكاء الاصطناعي: {$lastError}");
        }

        $answer = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $grounding = $data['candidates'][0]['groundingMetadata'] ?? [];
        $searchChunks = $grounding['groundingChunks'] ?? [];
        $usage = $data['usageMetadata'] ?? [];
        $inTokens = (int) ($usage['promptTokenCount'] ?? 0);
        $outTokens = (int) ($usage['candidatesTokenCount'] ?? 0);
        $costUsd = ModelRegistry::estimateCostUsd($executedModel, $inTokens, $outTokens);

        $brandMentioned = false;
        $urlCited = false;
        $citationUrl = null;
        $verifiedCitations = [];
        $competitors = [];

        // Extract verified citations strictly from provider groundingChunks using URL host parsing
        if ($usedGroundingTool && ! empty($searchChunks)) {
            foreach ($searchChunks as $chunk) {
                $web = $chunk['web'] ?? null;
                if (! $web || empty($web['uri'])) {
                    continue;
                }

                $uri = (string) $web['uri'];
                $title = (string) ($web['title'] ?? '');
                $uriHost = strtolower(preg_replace('/^www\./', '', (string) parse_url($uri, PHP_URL_HOST)));
                $verifiedCitations[] = $uri;

                $isTarget = false;
                foreach ($targetDomains as $td) {
                    $cleanTarget = strtolower(preg_replace('/^www\./', '', (string) (parse_url($td, PHP_URL_HOST) ?: $td)));
                    if ($cleanTarget !== '' && ($uriHost === $cleanTarget || str_ends_with($uriHost, '.'.$cleanTarget))) {
                        $isTarget = true;
                        $urlCited = true;
                        $citationUrl ??= $uri;
                        break;
                    }
                }

                if (! $isTarget) {
                    $competitors[] = [
                        'title' => $title ?: $uriHost,
                        'url' => $uri,
                    ];
                }
            }
        }

        foreach ($targetDomains as $td) {
            $cleanTarget = strtolower(preg_replace('/^www\./', '', (string) (parse_url($td, PHP_URL_HOST) ?: $td)));
            if ($cleanTarget !== '' && str_contains(strtolower($answer), $cleanTarget)) {
                $brandMentioned = true;
                break;
            }
        }

        if ($urlCited) {
            $brandMentioned = true;
        }

        $searchMode = ($usedGroundingTool && ! empty($searchChunks))
            ? 'VERIFIED_SEARCH_GROUNDED'
            : 'LLM_ONLY';

        return [
            'answer' => $answer,
            'search_mode' => $searchMode,
            'model' => $executedModel,
            'cost_usd' => $costUsd,
            'brand_mentioned' => $brandMentioned,
            'url_cited' => $urlCited,
            'citation_url' => $citationUrl,
            'citations' => array_values(array_unique($verifiedCitations)),
            'competitors' => array_slice($competitors, 0, 10),
            'raw_grounding' => $grounding,
        ];
    }
}
