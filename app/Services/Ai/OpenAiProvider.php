<?php

namespace App\Services\Ai;

use App\Contracts\AiProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiProvider implements AiProvider
{
    protected string $apiKey;

    protected string $baseUrl;

    protected string $model;

    protected float $costPerMillionInput;

    protected float $costPerMillionOutput;

    public function __construct(array $credentials = [], array $settings = [])
    {
        $this->apiKey = $credentials['api_key'] ?? config('services.openai.key', env('OPENAI_API_KEY', ''));
        $this->baseUrl = $settings['base_url'] ?? 'https://api.openai.com/v1';
        $this->model = $settings['model'] ?? 'gpt-4o-mini';
        $this->costPerMillionInput = (float) ($settings['cost_input_per_m'] ?? 0.15); // $0.15 / 1M tokens
        $this->costPerMillionOutput = (float) ($settings['cost_output_per_m'] ?? 0.60); // $0.60 / 1M tokens
    }

    public function generate(string $prompt, array $options = []): array
    {
        if (empty($this->apiKey)) {
            throw new RuntimeException('API key is not configured.');
        }

        $model = $options['model'] ?? $this->model;
        $messages = [];

        if (! empty($options['system_instruction'])) {
            $messages[] = [
                'role' => 'system',
                'content' => $options['system_instruction'],
            ];
        }

        $messages[] = [
            'role' => 'user',
            'content' => $prompt,
        ];

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => $options['temperature'] ?? 0.7,
            'max_tokens' => $options['max_tokens'] ?? 4096,
        ];

        $response = Http::timeout(120)
            ->withToken($this->apiKey)
            ->post("{$this->baseUrl}/chat/completions", $payload);

        if (! $response->successful()) {
            throw new RuntimeException('OpenAI Compatible API Error: '.$response->body());
        }

        $data = $response->json();
        $text = $data['choices'][0]['message']['content'] ?? '';
        $usage = $data['usage'] ?? [];
        $inputTokens = $usage['prompt_tokens'] ?? 0;
        $outputTokens = $usage['completion_tokens'] ?? 0;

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

    public function inspectPresence(string $question, array $targetDomains = [], array $options = []): array
    {
        // Standard chat completions without search tool cannot verify live web citations
        $res = $this->generate($question, $options);
        $answer = $res['text'];

        $brandMentioned = false;
        foreach ($targetDomains as $td) {
            $clean = strtolower(preg_replace('/^www\./', '', (string) (parse_url($td, PHP_URL_HOST) ?: $td)));
            if ($clean !== '' && str_contains(strtolower($answer), $clean)) {
                $brandMentioned = true;
                break;
            }
        }

        return [
            'answer' => $answer,
            'search_mode' => 'LLM_ONLY',
            'model' => $res['model'],
            'cost_usd' => $res['cost_usd'],
            'brand_mentioned' => $brandMentioned,
            'url_cited' => false,
            'citation_url' => null,
            'citations' => [],
            'competitors' => [],
            'raw' => $res['raw'],
        ];
    }
}
