<?php

namespace Tests\Feature;

use App\Livewire\Admin\GatewaysManager;
use App\Models\Gateway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuthAndAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_register_and_receives_free_credits(): void
    {
        $response = $this->post('/register', [
            'name' => 'Mohamed User',
            'email' => 'mohamed@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::where('email', 'mohamed@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals(10, $user->ai_credits_balance);
        $this->assertFalse($user->is_admin);
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::create([
            'name' => 'Tarek User',
            'email' => 'tarek@example.com',
            'password' => bcrypt('secret123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'tarek@example.com',
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $logoutResponse = $this->post('/logout');
        $logoutResponse->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_regular_user_cannot_access_admin_gateways(): void
    {
        $user = User::create([
            'name' => 'Regular User',
            'email' => 'regular@example.com',
            'password' => bcrypt('secret123'),
            'is_admin' => false,
        ]);

        $response = $this->actingAs($user)->get('/admin/gateways');
        $response->assertStatus(403);
    }

    public function test_admin_can_access_and_save_gateway_via_livewire(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('secret123'),
            'is_admin' => true,
        ]);

        $response = $this->actingAs($admin)->get('/admin/gateways');
        $response->assertStatus(200);

        Livewire::actingAs($admin)
            ->test(GatewaysManager::class)
            ->set('type', 'ai')
            ->set('name', 'Gemini Flash Pro')
            ->set('driver', 'gemini')
            ->set('apiKey', 'my_secret_api_key_xyz')
            ->set('model', 'gemini-1.5-flash')
            ->set('isDefault', true)
            ->call('saveGateway')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('gateways', [
            'name' => 'Gemini Flash Pro',
            'driver' => 'gemini',
            'is_default' => true,
        ]);

        $saved = Gateway::where('name', 'Gemini Flash Pro')->first();
        $this->assertEquals('my_secret_api_key_xyz', $saved->credentials['api_key']);
    }
}
