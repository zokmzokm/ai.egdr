<?php

namespace Tests\Feature;

use App\Livewire\Admin\AdminDashboard;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_requires_admin_and_displays_kpis(): void
    {
        $regular = User::factory()->create(['is_admin' => false]);
        $admin = User::factory()->create(['is_admin' => true, 'ai_credits_balance' => 0]);

        $this->actingAs($regular)->get(route('admin.dashboard'))->assertForbidden();

        $plan = Plan::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'price_egp' => 799,
            'ai_credits_limit' => 200,
        ]);
        Subscription::create([
            'user_id' => $regular->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);
        Payment::create([
            'user_id' => $regular->id,
            'plan_id' => $plan->id,
            'gateway' => 'paymob',
            'gateway_ref' => 'ORD-1',
            'amount_egp' => 799,
            'status' => 'paid',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Owner Unlimited Mode')
            ->assertSee('Customer Simulation');

        Livewire::actingAs($admin)
            ->test(AdminDashboard::class)
            ->call('adjustCredits', $regular->id, 25)
            ->assertHasNoErrors();

        $this->assertSame(35, $regular->fresh()->ai_credits_balance);
        $this->assertDatabaseHas('admin_audit_logs', [
            'user_id' => $admin->id,
            'action' => 'admin_adjust_credits',
        ]);
    }
}
