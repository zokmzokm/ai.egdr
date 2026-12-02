<?php

namespace App\Services\Ai;

use App\Contracts\AiProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ClaudeAiProvider implements AiProvider
{
    protected ?string $apiKey;

    protected string $model;

    public function __construct(?array $credentials = null, ?array $settings = null)
    {
        $this->apiKey = $credentials['api_key'] ?? config('services.claude.key');
        $this->model = $settings['model'] ?? 'claude-3-5-sonnet-latest';
    }

    public function generate(string $prompt, array $options = []): array
    {
        if (empty($this->apiKey)) {
            throw new RuntimeException('Anthropic Claude API Key is not configured.');
        }

        $model = $options['model'] ?? $this->model;
        $payload = [
            'model' => $model,
            'max_tokens' => $options['max_tokens'] ?? 4096,
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
        ];

        if (! empty($options['system_instruction'])) {
            $payload['system'] = $options['system_instruction'];
        }

        $response = Http::withHeaders([
            'x-api-key' => $this->apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ])
            ->timeout($options['timeout'] ?? 45)
            ->post('https://api.anthropic.com/v1/messages', $payload);

        if (! $response->successful()) {
            throw new RuntimeException('Claude API Error: '.$response->body());
        }

        $data = $response->json();
        $text = $data['content'][0]['text'] ?? '';
        $inputTokens = (int) ($data['usage']['input_tokens'] ?? 0);
        $outputTokens = (int) ($data['usage']['output_tokens'] ?? 0);

        return [
            'text' => $text,
            'model' => $data['model'] ?? $model,
            'provider' => 'claude',
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'cost_usd' => ModelRegistry::estimateCostUsd($model, $inputTokens, $outputTokens),
            'raw' => $data,
        ];
    }

    public function inspectPresence(string $question, array $targetDomains = [], array $options = []): array
    {
        $res = $this->generate($question, ['max_tokens' => 800]);
        $text = $res['text'];
        $brandMentioned = false;
        foreach ($targetDomains as $brand) {
            if ($brand !== '' && str_contains(strtolower($text), strtolower($brand))) {
                $brandMentioned = true;
                break;
            }
        }

        return [
            'response_text' => $text,
            'brand_mentioned' => $brandMentioned,
            'url_cited' => false,
            'citations' => [],
            'competitors' => [],
            'model' => $res['model'],
            'cost_usd' => $res['cost_usd'],
        ];
    }
}
