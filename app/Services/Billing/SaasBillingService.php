<?php

namespace App\Services\Billing;

use App\Models\Coupon;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SaasBillingService
{
    public function applyCoupon(string $code, float $amountEgp): array
    {
        $coupon = Coupon::where('code', strtoupper(trim($code)))
            ->where('is_active', true)
            ->first();

        if (! $coupon) {
            throw new RuntimeException('كود الخصم غير صالح.');
        }

        if ($coupon->expires_at && $coupon->expires_at->isPast()) {
            throw new RuntimeException('انتهت صلاحية كود الخصم.');
        }

        if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
            throw new RuntimeException('تم استهلاك الحد الأقصى لاستخدام هذا الكود.');
        }

        $discount = round($amountEgp * ($coupon->discount_percent / 100), 2);
        $final = max(0, round($amountEgp - $discount, 2));

        return [
            'coupon' => $coupon,
            'discount_egp' => $discount,
            'final_egp' => $final,
        ];
    }

    public function issueInvoice(Payment $payment, float $discountEgp = 0, string $billingCycle = 'monthly'): Invoice
    {
        return Invoice::create([
            'user_id' => $payment->user_id,
            'payment_id' => $payment->id,
            'invoice_number' => 'EYES-'.date('Y').'-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT),
            'amount_egp' => $payment->amount_egp + $discountEgp,
            'discount_egp' => $discountEgp,
            'total_egp' => $payment->amount_egp,
            'billing_cycle' => $billingCycle,
            'status' => $payment->status === 'paid' ? 'paid' : 'pending',
            'issued_at' => now(),
        ]);
    }

    public function cancelSubscription(Subscription $subscription): Subscription
    {
        $subscription->update([
            'status' => 'canceled',
            'canceled_at' => now(),
            'auto_renew' => false,
        ]);

        return $subscription->fresh();
    }

    public function refundPayment(Payment $payment): Payment
    {
        return DB::transaction(function () use ($payment) {
            $locked = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'refunded') {
                return $locked;
            }

            $locked->update(['status' => 'refunded']);

            if ($locked->subscription_id) {
                Subscription::where('id', $locked->subscription_id)->update([
                    'status' => 'canceled',
                    'canceled_at' => now(),
                    'auto_renew' => false,
                ]);
            }

            Invoice::where('payment_id', $locked->id)->update(['status' => 'refunded']);

            if ($locked->plan && $locked->user && ! $locked->user->is_admin) {
                $deduct = min($locked->user->ai_credits_balance, $locked->plan->ai_credits_limit);
                if ($deduct > 0) {
                    $locked->user->decrement('ai_credits_balance', $deduct);
                }
            }

            return $locked->fresh();
        });
    }

    public function switchPlan(User $user, Plan $newPlan, string $cycle = 'monthly'): Subscription
    {
        Subscription::where('user_id', $user->id)
            ->where('status', 'active')
            ->update(['status' => 'replaced', 'auto_renew' => false]);

        $days = $cycle === 'annual' ? 365 : ($newPlan->billing_cycle_days ?: 30);

        return Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $newPlan->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => now()->addDays($days),
            'auto_renew' => true,
        ]);
    }

    public function exportAccountData(User $user): array
    {
        return [
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'projects' => $user->projects()->select(['id', 'name', 'domain', 'niche', 'created_at'])->get()->toArray(),
            'invoices' => Invoice::where('user_id', $user->id)->select(['invoice_number', 'total_egp', 'billing_cycle', 'status', 'issued_at'])->get()->toArray(),
        ];
    }

    public function canAccessWorkspace(Workspace $workspace, User $user, array $allowedRoles = ['owner', 'editor', 'reviewer', 'viewer']): bool
    {
        if ($user->isOwnerUnlimited()) {
            return true;
        }

        if ($workspace->owner_id === $user->id) {
            return true;
        }

        return WorkspaceMember::where('workspace_id', $workspace->id)
            ->where('user_id', $user->id)
            ->whereIn('role', $allowedRoles)
            ->exists();
    }
}
