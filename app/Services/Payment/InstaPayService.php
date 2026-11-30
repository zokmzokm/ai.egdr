<?php

namespace App\Services\Payment;

use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;

class InstaPayService
{
    /**
     * Submit manual InstaPay receipt for admin verification.
     */
    public function submitReceipt(User $user, Plan $plan, array $details): Payment
    {
        return Payment::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'gateway' => 'instapay',
            'gateway_ref' => $details['transfer_ref'] ?? ('instapay_'.uniqid()),
            'amount_egp' => $plan->price_egp,
            'type' => 'subscription',
            'status' => 'pending',
            'receipt_image' => $details['receipt_path'] ?? null,
            'meta' => [
                'sender_name' => $details['sender_name'] ?? '',
                'sender_account' => $details['sender_account'] ?? '',
                'notes' => $details['notes'] ?? '',
                'submitted_at' => now()->toIso8601String(),
            ],
        ]);
    }

    /**
     * Admin approves InstaPay receipt and activates user subscription.
     */
    public function approvePayment(Payment $payment): bool
    {
        if ($payment->status === 'paid') {
            return true;
        }

        PaymobService::fulfillSubscription($payment);

        return true;
    }

    /**
     * Admin rejects InstaPay receipt.
     */
    public function rejectPayment(Payment $payment, string $reason = ''): bool
    {
        $meta = $payment->meta ?? [];
        $meta['rejection_reason'] = $reason;
        $meta['rejected_at'] = now()->toIso8601String();

        $payment->status = 'failed';
        $payment->meta = $meta;
        $payment->save();

        return true;
    }
}
