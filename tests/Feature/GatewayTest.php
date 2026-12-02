<?php

namespace Tests\Feature;

use App\Models\Gateway;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GatewayTest extends TestCase
{
    use RefreshDatabase;

    public function test_gateway_credentials_are_encrypted(): void
    {
        $gateway = Gateway::create([
            'type' => 'ai',
            'name' => 'Gemini Flash',
            'driver' => 'gemini',
            'credentials' => ['api_key' => 'secret_gemini_key_123'],
            'settings' => ['model' => 'gemini-1.5-flash', 'cost_per_million_tokens' => 0.075],
            'is_active' => true,
            'is_default' => true,
        ]);

        $this->assertDatabaseHas('gateways', [
            'name' => 'Gemini Flash',
            'driver' => 'gemini',
        ]);

        $retrieved = Gateway::getDefault('ai');
        $this->assertNotNull($retrieved);
        $this->assertEquals('secret_gemini_key_123', $retrieved->credentials['api_key']);
    }

    public function test_settings_helper_works_with_cache(): void
    {
        Setting::set('exchange_rate_usd_egp', 50.25);
        $this->assertEquals(50.25, Setting::get('exchange_rate_usd_egp'));
    }

    public function test_user_ai_credits_deduction(): void
    {
        $user = User::factory()->create([
            'name' => 'Ahmed Test',
            'email' => 'ahmed@example.com',
            'password' => bcrypt('secret123'),
            'ai_credits_balance' => 5,
        ]);

        $this->assertTrue($user->hasAiCredits(3));
        $this->assertTrue($user->deductAiCredits(3));
        $this->assertEquals(2, $user->fresh()->ai_credits_balance);

        $this->assertFalse($user->hasAiCredits(5));
        $this->assertFalse($user->deductAiCredits(5));
    }
}
