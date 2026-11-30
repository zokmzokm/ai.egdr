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
        $this->apiKey = $credentials['api_key'] ?? config('services.gemini.key', env('GEMINI_API_KEY', ''));
        $this->model = $settings['model'] ?? 'gemini-1.5-flash';
        $this->costPerMillionInput = (float) ($settings['cost_input_per_m'] ?? 0.075); // $0.075 / 1M tokens
        $this->costPerMillionOutput = (float) ($settings['cost_output_per_m'] ?? 0.30); // $0.30 / 1M tokens
    }

    public function generate(string $prompt, array $options = []): array
    {
        if (empty($this->apiKey)) {
            throw new RuntimeException('Gemini API key is not configured.');
        }

        $model = $options['model'] ?? $this->model;
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$this->apiKey}";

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

        $response = Http::timeout(120)->post($url, $payload);

        if (! $response->successful()) {
            throw new RuntimeException('Gemini API Error: '.$response->body());
        }

        $data = $response->json();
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
            'model' => $model,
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

        $model = $options['model'] ?? 'gemini-1.5-flash';
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$this->apiKey}";

        // Enable Google Search Grounding tool
        $payload = [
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

        $response = Http::timeout(120)->post($url, $payload);
        if (! $response->successful()) {
            throw new RuntimeException('Gemini Search Grounding Error: '.$response->body());
        }

        $data = $response->json();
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

        // Check if brand is mentioned in answer text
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
