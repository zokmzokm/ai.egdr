<?php

namespace App\Services\Ai;

use App\Contracts\AiProvider;
use App\Models\AiCall;
use App\Models\Gateway;
use App\Models\Setting;
use App\Models\User;
use App\Services\Access\CreditService;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

class AiService
{
    public const CIRCUIT_FAILURE_THRESHOLD = 3;

    public const CIRCUIT_OPEN_SECONDS = 120;

    /**
     * Resolve the active AI Provider instance from database gateways or environment.
     */
    public static function resolveProvider(?string $driverName = null): AiProvider
    {
        if ($driverName) {
            $gateway = Gateway::where('type', 'ai')->where('driver', $driverName)->where('is_active', true)->first();
        } else {
            $gateway = Gateway::getDefault('ai');
        }

        if ($gateway) {
            return self::buildProviderFromGateway($gateway);
        }

        // Fallback to configuration or environment when specific or default gateway is not in DB
        $candidates = $driverName ? [$driverName] : ['gemini', 'openai', 'perplexity', 'claude', 'deepseek'];
        foreach ($candidates as $candidate) {
            $envKey = match ($candidate) {
                'gemini' => config('services.gemini.key') ?: env('GEMINI_API_KEY'),
                'openai' => config('services.openai.key') ?: env('OPENAI_API_KEY'),
                'perplexity' => config('services.perplexity.key') ?: env('PERPLEXITY_API_KEY'),
                'claude' => config('services.claude.key') ?: env('CLAUDE_API_KEY'),
                'deepseek' => config('services.deepseek.key') ?: env('DEEPSEEK_API_KEY'),
                default => null,
            };
            if (! empty($envKey)) {
                return self::instantiateDriver($candidate, ['api_key' => $envKey], []);
            }
        }

        throw new RuntimeException('No active AI Gateway is configured in system. Please configure one from the Admin Panel.');
    }

    protected static function buildProviderFromGateway(Gateway $gateway): AiProvider
    {
        $credentials = $gateway->credentials ?? [];
        $settings = $gateway->settings ?? [];

        if (empty($credentials['api_key'])) {
            $credentials['api_key'] = match ($gateway->driver) {
                'gemini' => config('services.gemini.key') ?: env('GEMINI_API_KEY'),
                'openai' => config('services.openai.key') ?: env('OPENAI_API_KEY'),
                'perplexity' => config('services.perplexity.key') ?: env('PERPLEXITY_API_KEY'),
                'claude' => config('services.claude.key') ?: env('CLAUDE_API_KEY'),
                'deepseek' => config('services.deepseek.key') ?: env('DEEPSEEK_API_KEY'),
                default => null,
            };
        }

        return self::instantiateDriver($gateway->driver, $credentials, $settings);
    }

    protected static function instantiateDriver(string $driver, array $credentials, array $settings): AiProvider
    {
        return match ($driver) {
            'gemini' => new GeminiAiProvider($credentials, $settings),
            'deepseek' => new OpenAiProvider($credentials, array_merge($settings, [
                'base_url' => $settings['base_url'] ?? 'https://api.deepseek.com',
                'model' => $settings['model'] ?? 'deepseek-chat',
            ])),
            'perplexity' => new OpenAiProvider($credentials, array_merge($settings, [
                'base_url' => $settings['base_url'] ?? 'https://api.perplexity.ai',
                'model' => $settings['model'] ?? 'sonar-pro',
            ])),
            'claude' => new ClaudeAiProvider($credentials, $settings),
            'openai', 'openai_compatible' => new OpenAiProvider($credentials, $settings),
            default => new GeminiAiProvider($credentials, $settings),
        };
    }

    public static function isCircuitOpen(string $driver): bool
    {
        return Cache::get("ai_circuit_open:{$driver}", false) === true;
    }

    public static function recordProviderFailure(string $driver): void
    {
        $failures = (int) Cache::get("ai_circuit_failures:{$driver}", 0) + 1;
        Cache::put("ai_circuit_failures:{$driver}", $failures, now()->addMinutes(5));
        if ($failures >= self::CIRCUIT_FAILURE_THRESHOLD) {
            Cache::put("ai_circuit_open:{$driver}", true, now()->addSeconds(self::CIRCUIT_OPEN_SECONDS));
        }
    }

    public static function recordProviderSuccess(string $driver): void
    {
        Cache::forget("ai_circuit_failures:{$driver}");
        Cache::forget("ai_circuit_open:{$driver}");
    }

    /**
     * Generate content with smart routing, circuit breaker, fallback, atomic credit reservation, and cost ledger.
     */
    public static function executeGeneration(
        string $prompt,
        string $purpose = 'article_generation',
        ?User $user = null,
        array $options = []
    ): array {
        $requiredCredits = (int) ($options['credits_cost'] ?? 1);
        $creditService = app(CreditService::class);
        $reservation = null;

        if ($user && $requiredCredits > 0) {
            if (! $user->isOwnerUnlimited()) {
                $rateKey = 'ai-exec:'.$user->id;
                if (RateLimiter::tooManyAttempts($rateKey, 30)) {
                    throw new RuntimeException('تم تجاوز حد طلبات الذكاء الاصطناعي في الدقيقة. يرجى الانتظار قليلاً.');
                }
                RateLimiter::hit($rateKey, 60);
            }

            if (! $creditService->hasCredits($user, $requiredCredits)) {
                throw new RuntimeException('رصيدك من نقاط الذكاء الاصطناعي لا يكفي لإتمام هذه العملية.');
            }
            $reservation = $creditService->reserve(
                $user,
                $requiredCredits,
                $purpose,
                $options['idempotency_key'] ?? null
            );
        }

        $requestedDriver = $options['provider'] ?? null;
        $allowFallback = (bool) ($options['allow_fallback'] ?? true);

        $driversToTry = [];
        if ($requestedDriver) {
            $driversToTry[] = $requestedDriver;
        } else {
            $defaultGateway = Gateway::getDefault('ai');
            if ($defaultGateway) {
                $driversToTry[] = $defaultGateway->driver;
            }
            foreach (ModelRegistry::driversForPurpose($purpose) as $candidate) {
                if (! in_array($candidate, $driversToTry, true)) {
                    $driversToTry[] = $candidate;
                }
            }
        }

        if ($allowFallback && $requestedDriver) {
            foreach (ModelRegistry::driversForPurpose($purpose) as $candidate) {
                if (! in_array($candidate, $driversToTry, true)) {
                    $driversToTry[] = $candidate;
                }
            }
        }

        $startTime = microtime(true);
        $status = 'success';
        $error = null;
        $result = [];
        $actualDriver = $requestedDriver ?? 'gemini';
        $actualModel = $options['model'] ?? 'gemini-2.5-flash';
        $lastException = null;
        $attemptedAny = false;

        try {
            foreach ($driversToTry as $driver) {
                if (self::isCircuitOpen($driver)) {
                    continue;
                }

                try {
                    $provider = self::resolveProvider($driver);
                } catch (Exception $e) {
                    continue;
                }

                $attemptedAny = true;
                $actualDriver = $driver;
                $actualModel = $options['model'] ?? self::defaultModelForDriver($driver);

                try {
                    $result = $provider->generate($prompt, $options);
                    self::recordProviderSuccess($driver);
                    if ($requestedDriver && $driver !== $requestedDriver) {
                        $result['fallback_from'] = $requestedDriver;
                    }
                    $result['provider'] = $driver;
                    $lastException = null;
                    break;
                } catch (Exception $e) {
                    self::recordProviderFailure($driver);
                    $lastException = $e;
                    if (! $allowFallback) {
                        throw $e;
                    }
                }
            }

            if ($lastException) {
                throw $lastException;
            }

            if (! $attemptedAny) {
                throw new RuntimeException('لا يوجد مزود ذكاء اصطناعي متاح حالياً (جميع المزودين معطلون أو مفتوح لهم Circuit Breaker).');
            }
        } catch (Exception $e) {
            $status = 'failed';
            $error = $e->getMessage();
            if ($user && $reservation) {
                $creditService->refund($user, $requiredCredits, $purpose, (string) $reservation->id);
            }
            throw $e;
        } finally {
            $durationMs = (int) ((microtime(true) - $startTime) * 1000);
            $exchangeRate = (float) Setting::get('exchange_rate_usd_egp', 50.00);
            $resolvedModel = $result['model'] ?? $actualModel;
            $inTokens = (int) ($result['input_tokens'] ?? 0);
            $outTokens = (int) ($result['output_tokens'] ?? 0);
            $costUsd = (float) ($result['cost_usd'] ?? ModelRegistry::estimateCostUsd($resolvedModel, $inTokens, $outTokens));
            $costEgp = round($costUsd * $exchangeRate, 4);

            AiCall::create([
                'user_id' => $user?->id,
                'provider' => $result['provider'] ?? $actualDriver,
                'model' => $resolvedModel,
                'purpose' => $purpose,
                'input_tokens' => $inTokens,
                'output_tokens' => $outTokens,
                'cost_usd' => $costUsd,
                'cost_egp' => $costEgp,
                'exchange_rate' => $exchangeRate,
                'duration_ms' => $durationMs,
                'status' => $status,
                'error' => $error,
            ]);
        }

        return $result;
    }

    protected static function defaultModelForDriver(string $driver): string
    {
        return match ($driver) {
            'openai' => 'gpt-4o-mini',
            'deepseek' => 'deepseek-chat',
            'perplexity' => 'sonar-pro',
            'claude' => 'claude-3-5-sonnet-latest',
            default => 'gemini-2.5-flash',
        };
    }
}
