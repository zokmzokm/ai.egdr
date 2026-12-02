<?php

namespace Tests\Feature;

use App\Models\AiCall;
use App\Models\CreditTransaction;
use App\Models\Gateway;
use App\Models\User;
use App\Services\Access\CreditService;
use App\Services\Ai\AiService;
use App\Services\Ai\ClaudeAiProvider;
use App\Services\Ai\ModelRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class AiEngine2Test extends TestCase
{
    use RefreshDatabase;

    public function test_model_registry_provides_cost_and_purpose_routing(): void
    {
        $models = ModelRegistry::all();
        $this->assertArrayHasKey('gemini-2.5-flash', $models);
        $this->assertArrayHasKey('sonar-pro', $models);
        $this->assertArrayHasKey('claude-3-5-sonnet-latest', $models);

        $geoDrivers = ModelRegistry::driversForPurpose('geo_presence_check');
        $this->assertSame('perplexity', $geoDrivers[0]);

        $cost = ModelRegistry::estimateCostUsd('gpt-4o-mini', 1000, 1000);
        $this->assertGreaterThan(0, $cost);
    }

    public function test_claude_provider_executes_and_logs_actual_model(): void
    {
        Gateway::create([
            'type' => 'ai',
            'name' => 'Claude Sonnet',
            'driver' => 'claude',
            'credentials' => ['api_key' => 'sk-ant-test'],
            'is_active' => true,
            'is_default' => true,
        ]);

        $user = User::factory()->create(['ai_credits_balance' => 10]);

        Http::fake([
            'https://api.anthropic.com/v1/messages' => Http::response([
                'model' => 'claude-3-5-sonnet-20241022',
                'content' => [['text' => 'محتوى عربي من كلود']],
                'usage' => ['input_tokens' => 120, 'output_tokens' => 80],
            ], 200),
        ]);

        $provider = AiService::resolveProvider('claude');
        $this->assertInstanceOf(ClaudeAiProvider::class, $provider);

        $res = AiService::executeGeneration('اكتب فقرة', 'article_generation', $user, ['credits_cost' => 2]);

        $this->assertSame('محتوى عربي من كلود', $res['text']);
        $this->assertSame('claude', $res['provider']);
        $this->assertSame(8, $user->fresh()->ai_credits_balance);

        $this->assertDatabaseHas('ai_calls', [
            'user_id' => $user->id,
            'provider' => 'claude',
            'model' => 'claude-3-5-sonnet-20241022',
            'status' => 'success',
        ]);
        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $user->id,
            'type' => 'reserve',
            'amount' => -2,
            'balance_after' => 8,
        ]);
    }

    public function test_fallback_switches_to_healthy_provider_and_logs_actual_provider(): void
    {
        Gateway::create([
            'type' => 'ai',
            'name' => 'Primary OpenAI',
            'driver' => 'openai',
            'credentials' => ['api_key' => 'sk-openai'],
            'is_active' => true,
            'is_default' => true,
        ]);
        Gateway::create([
            'type' => 'ai',
            'name' => 'Fallback Gemini',
            'driver' => 'gemini',
            'credentials' => ['api_key' => 'gem-key'],
            'is_active' => true,
            'is_default' => false,
        ]);

        $user = User::factory()->create(['ai_credits_balance' => 5]);

        Http::fake([
            'https://api.openai.com/*' => Http::response(['error' => 'Rate limit'], 429),
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'نجح البديل']]]]],
                'usageMetadata' => ['promptTokenCount' => 50, 'candidatesTokenCount' => 40],
            ], 200),
        ]);

        $res = AiService::executeGeneration('سؤال', 'article_generation', $user, [
            'provider' => 'openai',
            'allow_fallback' => true,
        ]);

        $this->assertSame('نجح البديل', $res['text']);
        $this->assertSame('gemini', $res['provider']);
        $this->assertSame('openai', $res['fallback_from']);
        $this->assertDatabaseHas('ai_calls', [
            'user_id' => $user->id,
            'provider' => 'gemini',
            'status' => 'success',
        ]);
    }

    public function test_failed_execution_refunds_reserved_credits_and_trips_circuit_breaker(): void
    {
        Cache::flush();
        Gateway::create([
            'type' => 'ai',
            'name' => 'Broken OpenAI',
            'driver' => 'openai',
            'credentials' => ['api_key' => 'sk-openai'],
            'is_active' => true,
            'is_default' => true,
        ]);

        $user = User::factory()->create(['ai_credits_balance' => 10]);

        Http::fake([
            'https://api.openai.com/*' => Http::response(['error' => 'Server Error'], 500),
        ]);

        for ($i = 0; $i < 3; $i++) {
            try {
                AiService::executeGeneration('test', 'article_generation', $user, [
                    'provider' => 'openai',
                    'allow_fallback' => false,
                    'credits_cost' => 2,
                ]);
                $this->fail('Expected RuntimeException');
            } catch (RuntimeException $e) {
                // expected
            }
        }

        // All 3 failed calls were refunded atomically -> balance remains 10
        $this->assertSame(10, $user->fresh()->ai_credits_balance);
        $this->assertTrue(AiService::isCircuitOpen('openai'));
        $this->assertSame(3, CreditTransaction::where('user_id', $user->id)->where('type', 'refund')->count());
        $this->assertSame(3, AiCall::where('user_id', $user->id)->where('status', 'failed')->count());
    }

    public function test_idempotent_credit_reservation_prevents_double_deduction(): void
    {
        $user = User::factory()->create(['ai_credits_balance' => 10]);
        $creditService = app(CreditService::class);

        $first = $creditService->reserve($user, 3, 'article_generation', 'idem-key-001');
        $second = $creditService->reserve($user, 3, 'article_generation', 'idem-key-001');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(7, $user->fresh()->ai_credits_balance);
    }
}
