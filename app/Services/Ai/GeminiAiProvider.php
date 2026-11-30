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
            $response = Http::withoutVerifying()->timeout(30)->post($url, $payload);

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

        $lastError = null;
        foreach ($candidateModels as $cm) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$cm}:generateContent?key={$this->apiKey}";
            $response = Http::withoutVerifying()->timeout(30)->post($url, $payloadWithTool);

            if ($response->successful()) {
                $data = $response->json();
                break;
            }
            $lastError = "Model {$cm} with tool failed: HTTP " . $response->status() . " -> " . $response->body();
        }

        // If tools returned 429 quota or 400 not supported, fallback to asking Gemini directly to research and cite web sources
        if (! $data) {
            $promptDirect = "أجب بدقة وشمولية على هذا السؤال البحثي: '{$question}'. واذكر أهم المواقع والعيادات والمصادر العربية الموثوقة ذات الصلة.";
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
                $response = Http::withoutVerifying()->timeout(30)->post($url, $payloadDirect);

                if ($response->successful()) {
                    $data = $response->json();
                    break;
                }
                $lastError = "Model {$cm} direct failed: HTTP " . $response->status() . " -> " . $response->body();
            }
        }

        if (! $data) {
            throw new RuntimeException("فشل استعلام الذكاء الاصطناعي: {$lastError}");
        }

        $answer = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $grounding = $data['candidates'][0]['groundingMetadata'] ?? [];
        $searchChunks = $grounding['groundingChunks'] ?? [];

        $brandMentioned = false;
        $urlCited = false;
        $citationUrl = null;
        $competitors = [];

        // Check citations in grounding metadata
        foreach ($searchChunks as $chunk) {
            $web = $chunk['web'] ?? null;
            if ($web) {
                $uri = $web['uri'] ?? '';
                $title = $web['title'] ?? '';

                $isTarget = false;
                foreach ($targetDomains as $td) {
                    if (str_contains(strtolower($uri), strtolower($td))) {
                        $isTarget = true;
                        $urlCited = true;
                        $citationUrl = $uri;
                        break;
                    }
                }

                if (! $isTarget && ! empty($uri)) {
                    $competitors[] = [
                        'title' => $title,
                        'url' => $uri,
                    ];
                }
            }
        }

        // If grounding chunks didn't yield competitors, extract web links or named domains from answer text
        if (empty($competitors) && ! empty($answer)) {
            preg_match_all('#https?://[a-zA-Z0-9.-]+(?:/[^\s)\]<>"\'`]+)?#i', $answer, $urlMatches);
            if (! empty($urlMatches[0])) {
                foreach (array_unique($urlMatches[0]) as $foundUrl) {
                    $isTarget = false;
                    foreach ($targetDomains as $td) {
                        if (str_contains(strtolower($foundUrl), strtolower($td))) {
                            $isTarget = true;
                            $urlCited = true;
                            $citationUrl = $foundUrl;
                            break;
                        }
                    }
                    if (! $isTarget) {
                        $parsedHost = parse_url($foundUrl, PHP_URL_HOST) ?: $foundUrl;
                        $competitors[] = [
                            'title' => $parsedHost,
                            'url' => $foundUrl,
                        ];
                    }
                }
            }
        }
        foreach ($targetDomains as $td) {
            if (str_contains(strtolower($answer), strtolower($td))) {
                $brandMentioned = true;
                break;
            }
        }

        if ($urlCited) {
            $brandMentioned = true;
        }

        return [
            'answer' => $answer,
            'brand_mentioned' => $brandMentioned,
            'url_cited' => $urlCited,
            'citation_url' => $citationUrl,
            'competitors' => array_slice($competitors, 0, 10),
            'raw_grounding' => $grounding,
        ];
    }
}
