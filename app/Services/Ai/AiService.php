<?php

namespace App\Services\Ai;

use App\Contracts\AiProvider;
use App\Models\AiCall;
use App\Models\Gateway;
use App\Models\Setting;
use App\Models\User;
use Exception;
use RuntimeException;

class AiService
{
    /**
     * Resolve the active AI Provider instance from database gateways or environment.
     */
    public static function resolveProvider(?string $driverName = null): AiProvider
    {
        $gateway = null;
        if ($driverName) {
            $gateway = Gateway::where('type', 'ai')->where('driver', $driverName)->where('is_active', true)->first();
        } else {
            $gateway = Gateway::getDefault('ai');
        }

        if ($gateway) {
            $credentials = $gateway->credentials ?? [];
            $settings = $gateway->settings ?? [];

            // If database credentials have empty key, fallback to config/env
            if (empty($credentials['api_key'])) {
                if ($gateway->driver === 'gemini') {
                    $credentials['api_key'] = config('services.gemini.key') ?: env('GEMINI_API_KEY');
                } elseif ($gateway->driver === 'openai') {
                    $credentials['api_key'] = config('services.openai.key') ?: env('OPENAI_API_KEY');
                }
            }

            return match ($gateway->driver) {
                'gemini' => new GeminiAiProvider($credentials, $settings),
                'deepseek' => new OpenAiProvider($credentials, array_merge($settings, [
                    'base_url' => 'https://api.deepseek.com',
                    'model' => $settings['model'] ?? 'deepseek-chat',
                ])),
                'openai' => new OpenAiProvider($credentials, $settings),
                default => new GeminiAiProvider($credentials, $settings),
            };
        }

        // Fallback to configuration or environment
        $geminiKey = config('services.gemini.key') ?: env('GEMINI_API_KEY');
        if ($geminiKey) {
            return new GeminiAiProvider(['api_key' => $geminiKey]);
        }

        $openaiKey = config('services.openai.key') ?: env('OPENAI_API_KEY');
        if ($openaiKey) {
            return new OpenAiProvider(['api_key' => $openaiKey]);
        }

        throw new RuntimeException('No active AI Gateway is configured in system. Please configure one from the Admin Panel.');
    }

    /**
     * Generate content with automated quota check, execution, latency tracking, and ledger recording.
     */
    public static function executeGeneration(
        string $prompt,
        string $purpose = 'article_generation',
        ?User $user = null,
        array $options = []
    ): array {
        // 1. Quota check
        $requiredCredits = $options['credits_cost'] ?? 1;
        if ($user && ! $user->hasAiCredits($requiredCredits)) {
            throw new RuntimeException('رصيدك من نقاط الذكاء الاصطناعي لا يكفي لإتمام هذه العملية.');
        }

        $provider = self::resolveProvider($options['provider'] ?? null);
        $providerName = $options['provider'] ?? ($provider instanceof GeminiAiProvider ? 'gemini' : 'openai');
        $model = $options['model'] ?? ($provider instanceof GeminiAiProvider ? 'gemini-1.5-flash' : 'gpt-4o-mini');

        $startTime = microtime(true);
        $status = 'success';
        $error = null;
        $result = [];

        try {
            $result = $provider->generate($prompt, $options);
        } catch (Exception $e) {
            $status = 'failed';
            $error = $e->getMessage();
            throw $e;
        } finally {
            $durationMs = (int) ((microtime(true) - $startTime) * 1000);
            $exchangeRate = (float) Setting::get('exchange_rate_usd_egp', 50.00);

            $costUsd = $result['cost_usd'] ?? 0.0;
            $costEgp = round($costUsd * $exchangeRate, 4);

            // Record into ai_calls ledger
            AiCall::create([
                'user_id' => $user?->id,
                'provider' => $providerName,
                'model' => $result['model'] ?? $model,
                'purpose' => $purpose,
                'input_tokens' => $result['input_tokens'] ?? 0,
                'output_tokens' => $result['output_tokens'] ?? 0,
                'cost_usd' => $costUsd,
                'cost_egp' => $costEgp,
                'exchange_rate' => $exchangeRate,
                'duration_ms' => $durationMs,
                'status' => $status,
                'error' => $error,
            ]);

            // Deduct user credits upon success
            if ($status === 'success' && $user) {
                $user->deductAiCredits($requiredCredits);
            }
        }

        return $result;
    }
}
