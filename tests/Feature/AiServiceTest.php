<?php

namespace Tests\Feature;

use App\Models\Gateway;
use App\Models\Setting;
use App\Models\User;
use App\Services\Ai\AiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_service_executes_and_records_tokens_and_cost(): void
    {
        // 1. Setup gateway in DB
        Gateway::create([
            'type' => 'ai',
            'name' => 'Gemini Flash Production',
            'driver' => 'gemini',
            'credentials' => ['api_key' => 'fake_gemini_key'],
            'settings' => ['model' => 'gemini-1.5-flash', 'cost_input_per_m' => 0.075, 'cost_output_per_m' => 0.30],
            'is_active' => true,
            'is_default' => true,
        ]);

        Setting::set('exchange_rate_usd_egp', 50.00);

        $user = User::factory()->create([
            'name' => 'Sara Client',
            'email' => 'sara@example.com',
            'password' => bcrypt('secret123'),
            'ai_credits_balance' => 5,
        ]);

        // 2. Fake Google Gemini API
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'مقال تجريبي تم توليده بنجاح من الذكاء الاصطناعي.'],
                            ],
                        ],
                    ],
                ],
                'usageMetadata' => [
                    'promptTokenCount' => 100,
                    'candidatesTokenCount' => 200,
                ],
            ], 200),
        ]);

        // 3. Execute generation
        $result = AiService::executeGeneration(
            prompt: 'اكتب فقرة عن التغذية السليمة',
            purpose: 'paragraph_rewrite',
            user: $user,
            options: ['credits_cost' => 1]
        );

        $this->assertStringContainsString('مقال تجريبي', $result['text']);
        $this->assertEquals(100, $result['input_tokens']);
        $this->assertEquals(200, $result['output_tokens']);

        // 4. Verify user balance decremented
        $this->assertEquals(4, $user->fresh()->ai_credits_balance);

        // 5. Verify ai_calls ledger record
        $this->assertDatabaseHas('ai_calls', [
            'user_id' => $user->id,
            'provider' => 'gemini',
            'purpose' => 'paragraph_rewrite',
            'input_tokens' => 100,
            'output_tokens' => 200,
            'exchange_rate' => 50.00,
            'status' => 'success',
        ]);
    }

    public function test_ai_service_blocks_when_user_has_no_credits(): void
    {
        Gateway::create([
            'type' => 'ai',
            'name' => 'Gemini Flash',
            'driver' => 'gemini',
            'credentials' => ['api_key' => 'fake_key'],
            'is_active' => true,
            'is_default' => true,
        ]);

        $user = User::factory()->create([
            'name' => 'Zero Balance User',
            'email' => 'zero@example.com',
            'password' => bcrypt('secret123'),
            'ai_credits_balance' => 0,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('رصيدك من نقاط الذكاء الاصطناعي لا يكفي');

        AiService::executeGeneration(
            prompt: 'test prompt',
            user: $user,
            options: ['credits_cost' => 1]
        );
    }
}
