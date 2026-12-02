<?php

namespace App\Services\Ai;

class ModelRegistry
{
    /**
     * Central catalog of supported AI providers & models with pricing and capabilities.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'gemini-2.5-flash' => [
                'provider' => 'gemini',
                'label' => 'Gemini 2.5 Flash',
                'search_grounding' => true,
                'structured_json' => true,
                'quality_tier' => 'high',
                'speed_tier' => 'fast',
                'input_per_1m_usd' => 0.15,
                'output_per_1m_usd' => 0.60,
            ],
            'gemini-2.5-pro' => [
                'provider' => 'gemini',
                'label' => 'Gemini 2.5 Pro',
                'search_grounding' => true,
                'structured_json' => true,
                'quality_tier' => 'premium',
                'speed_tier' => 'medium',
                'input_per_1m_usd' => 1.25,
                'output_per_1m_usd' => 5.00,
            ],
            'gpt-4o-mini' => [
                'provider' => 'openai',
                'label' => 'OpenAI GPT-4o Mini',
                'search_grounding' => false,
                'structured_json' => true,
                'quality_tier' => 'high',
                'speed_tier' => 'fast',
                'input_per_1m_usd' => 0.15,
                'output_per_1m_usd' => 0.60,
            ],
            'gpt-4o' => [
                'provider' => 'openai',
                'label' => 'OpenAI GPT-4o',
                'search_grounding' => false,
                'structured_json' => true,
                'quality_tier' => 'premium',
                'speed_tier' => 'medium',
                'input_per_1m_usd' => 2.50,
                'output_per_1m_usd' => 10.00,
            ],
            'deepseek-chat' => [
                'provider' => 'deepseek',
                'label' => 'DeepSeek Chat',
                'search_grounding' => false,
                'structured_json' => true,
                'quality_tier' => 'high',
                'speed_tier' => 'fast',
                'input_per_1m_usd' => 0.14,
                'output_per_1m_usd' => 0.28,
            ],
            'sonar-pro' => [
                'provider' => 'perplexity',
                'label' => 'Perplexity Sonar Pro',
                'search_grounding' => true,
                'structured_json' => false,
                'quality_tier' => 'premium',
                'speed_tier' => 'medium',
                'input_per_1m_usd' => 3.00,
                'output_per_1m_usd' => 15.00,
            ],
            'claude-3-5-sonnet-latest' => [
                'provider' => 'claude',
                'label' => 'Anthropic Claude 3.5 Sonnet',
                'search_grounding' => false,
                'structured_json' => true,
                'quality_tier' => 'premium',
                'speed_tier' => 'medium',
                'input_per_1m_usd' => 3.00,
                'output_per_1m_usd' => 15.00,
            ],
        ];
    }

    /**
     * Ordered fallback list of drivers suited for a given task purpose.
     *
     * @return array<int, string>
     */
    public static function driversForPurpose(string $purpose): array
    {
        return match ($purpose) {
            'geo_presence_check', 'ai_visibility_scan' => ['perplexity', 'gemini', 'openai'],
            'article_generation', 'content_brief' => ['gemini', 'claude', 'openai', 'deepseek'],
            default => ['gemini', 'openai', 'deepseek', 'claude'],
        };
    }

    public static function estimateCostUsd(string $model, int $inputTokens, int $outputTokens): float
    {
        $info = self::all()[$model] ?? null;
        if (! $info) {
            return round((($inputTokens * 0.15) + ($outputTokens * 0.60)) / 1_000_000, 6);
        }

        $inCost = ($inputTokens / 1_000_000) * $info['input_per_1m_usd'];
        $outCost = ($outputTokens / 1_000_000) * $info['output_per_1m_usd'];

        return round($inCost + $outCost, 6);
    }
}
