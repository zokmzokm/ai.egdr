<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Services\Billing\SaasBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SaasAndAgencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_coupons_invoices_plan_switch_and_account_export(): void
    {
        $user = User::factory()->create();
        $basic = Plan::create(['name' => 'Basic', 'slug' => 'basic', 'price_egp' => 200, 'ai_credits_limit' => 50]);
        $pro = Plan::create(['name' => 'Pro', 'slug' => 'pro', 'price_egp' => 800, 'ai_credits_limit' => 200]);

        Coupon::create([
            'code' => 'EYES25',
            'discount_percent' => 25,
            'max_uses' => 10,
            'is_active' => true,
        ]);

        $billing = new SaasBillingService;
        $applied = $billing->applyCoupon('eyes25', 800);
        $this->assertSame(200.0, $applied['discount_egp']);
        $this->assertSame(600.0, $applied['final_egp']);

        $payment = Payment::create([
            'user_id' => $user->id,
            'plan_id' => $pro->id,
            'gateway' => 'paymob',
            'gateway_ref' => 'ORD-202',
            'amount_egp' => 600,
            'status' => 'paid',
        ]);

        $invoice = $billing->issueInvoice($payment, 200, 'annual');
        $this->assertStringStartsWith('EYES-', $invoice->invoice_number);
        $this->assertSame(600.0, $invoice->total_egp);

        $sub = $billing->switchPlan($user, $basic, 'annual');
        $this->assertSame('active', $sub->status);

        Project::create(['user_id' => $user->id, 'name' => 'Export Site', 'domain' => 'exp.com', 'niche' => 'general']);
        $export = $billing->exportAccountData($user);
        $this->assertCount(1, $export['projects']);
        $this->assertCount(1, $export['invoices']);
    }

    public function test_expired_coupon_fails_and_agency_workspace_isolates_tenants(): void
    {
        Coupon::create([
            'code' => 'EXPIRED',
            'discount_percent' => 50,
            'expires_at' => now()->subDay(),
            'is_active' => true,
        ]);

        $billing = new SaasBillingService;
        try {
            $billing->applyCoupon('EXPIRED', 500);
            $this->fail('Expected RuntimeException');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('صلاحية', $e->getMessage());
        }

        $agencyOwner = User::factory()->create();
        $editor = User::factory()->create();
        $outsider = User::factory()->create();
        $superAdmin = User::factory()->create(['is_admin' => true]);

        $ws = Workspace::create([
            'owner_id' => $agencyOwner->id,
            'name' => 'Digital Agency',
            'brand_name' => 'Agency WhiteLabel',
        ]);
        WorkspaceMember::create([
            'workspace_id' => $ws->id,
            'user_id' => $editor->id,
            'role' => 'editor',
        ]);

        $this->assertTrue($billing->canAccessWorkspace($ws, $agencyOwner));
        $this->assertTrue($billing->canAccessWorkspace($ws, $editor, ['editor']));
        $this->assertFalse($billing->canAccessWorkspace($ws, $outsider));
        $this->assertTrue($billing->canAccessWorkspace($ws, $superAdmin));
    }
}
