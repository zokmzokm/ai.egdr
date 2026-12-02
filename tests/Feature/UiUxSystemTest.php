<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiUxSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_layout_renders_rtl_theme_toggle_and_mobile_navigation(): void
    {
        $user = User::factory()->create();
        Project::create([
            'user_id' => $user->id,
            'name' => 'UI Project',
            'domain' => 'ui-test.com',
            'niche' => 'tech',
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('toggleTheme()', false)
            ->assertSee('خطة البدء السريع');
    }
}
