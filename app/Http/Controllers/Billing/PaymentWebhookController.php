<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\Payment\FawaterakService;
use App\Services\Payment\PaymobService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PaymentWebhookController extends Controller
{
    /**
     * Handle Fawaterak IPN / Webhook notification.
     */
    public function handleFawaterak(Request $request): JsonResponse
    {
        $payload = $request->all();
        $fawaterak = new FawaterakService;
        $result = $fawaterak->verifyWebhook($payload);

        if (! $result['verified'] || $result['status'] !== 'paid') {
            return response()->json([
                'status' => 'ignored',
                'message' => 'Payment verification failed or status not paid',
            ], 400);
        }

        $payment = Payment::where('gateway', 'fawaterak')
            ->where(function ($query) use ($result) {
                $query->where('gateway_ref', $result['payment_id'])
                    ->orWhere('id', $result['payment_id']);
            })
            ->first();

        $check = $this->applyVerifiedFulfillment($payment, $result);
        if (! $check['ok']) {
            return response()->json(['status' => 'rejected', 'message' => $check['message']], $check['code']);
        }

        return response()->json([
            'status' => 'success',
            'payment_id' => $result['payment_id'],
        ]);
    }

    /**
     * Handle Paymob Webhook transaction callback.
     */
    public function handlePaymob(Request $request): JsonResponse
    {
        $payload = $request->all();
        $hmac = $request->query('hmac', $request->header('X-Paymob-Signature'));

        $paymob = new PaymobService;
        $result = $paymob->verifyWebhook($payload, $hmac);

        if (! $result['verified'] || $result['status'] !== 'paid') {
            return response()->json([
                'status' => 'ignored',
                'message' => 'Paymob signature verification failed or transaction not captured',
            ], 400);
        }

        $payment = Payment::where('gateway', 'paymob')
            ->where('gateway_ref', $result['payment_id'])
            ->first();

        $check = $this->applyVerifiedFulfillment($payment, $result);
        if (! $check['ok']) {
            return response()->json(['status' => 'rejected', 'message' => $check['message']], $check['code']);
        }

        return response()->json([
            'status' => 'success',
            'order_id' => $result['payment_id'],
        ]);
    }

    /**
     * Return URL after Fawaterak hosted checkout completes.
     * Applies identical verification rules as the webhook path.
     */
    public function fawaterakCallback(Request $request): RedirectResponse
    {
        $invoiceId = $request->query('invoice_id');
        $status = $request->query('status', 'pending');

        if ($status === 'success' && $invoiceId) {
            $payment = Payment::where('gateway', 'fawaterak')
                ->where('gateway_ref', $invoiceId)
                ->first();

            if ($payment && $payment->status === 'paid') {
                session()->flash('success', '🎉 تم استلام وسداد اشتراكك عبر فواتيرك بنجاح! تم شحن نقاط الذكاء الاصطناعي وتفعيل خطتك.');
            } elseif ($payment && $payment->status === 'refunded') {
                session()->flash('error', 'تم استرداد هذه العملية ولا يمكن إعادة تفعيلها.');
            } elseif ($payment) {
                $fawaterak = new FawaterakService;
                $verified = $fawaterak->verifyWebhook(['invoice_id' => $invoiceId, 'status' => $status]);
                $check = $this->applyVerifiedFulfillment($payment, $verified);
                if ($check['ok']) {
                    session()->flash('success', '🎉 تم التحقق من سداد اشتراكك عبر فواتيرك وتفعيل خطتك بنجاح!');
                } else {
                    session()->flash('info', '⏳ تم استلام طلب الدفع، وجاري تأكيد العملية من بوابة فواتيرك.');
                }
            } else {
                session()->flash('error', 'لم يتم العثور على سجل الدفع المطلوب.');
            }
        } else {
            session()->flash('error', 'تم إلغاء عملية الدفع أو لم تكتمل.');
        }

        return redirect()->route('dashboard');
    }

    /**
     * Shared strict verification guard for webhook & callback paths.
     *
     * @return array{ok: bool, code: int, message: string}
     */
    protected function applyVerifiedFulfillment(?Payment $payment, array $result): array
    {
        if (app()->isProduction() && Setting::get('commercial_payments_enabled', '0') !== '1') {
            return ['ok' => false, 'code' => 503, 'message' => 'Commercial payments are disabled pending sandbox verification'];
        }

        if (! ($result['verified'] ?? false) || ($result['status'] ?? '') !== 'paid') {
            return ['ok' => false, 'code' => 400, 'message' => 'Payment not verified as paid'];
        }

        if (! $payment) {
            return ['ok' => false, 'code' => 404, 'message' => 'Matching local payment not found'];
        }

        if ($payment->status === 'refunded') {
            return ['ok' => false, 'code' => 409, 'message' => 'Refunded payment cannot be reactivated'];
        }

        // Reject when verified amount or currency is unavailable or mismatched
        $verifiedAmount = $result['amount_egp'] ?? null;
        $verifiedCurrency = $result['currency'] ?? null;
        if ($verifiedAmount === null || empty($verifiedCurrency)) {
            return ['ok' => false, 'code' => 400, 'message' => 'Verified amount or currency unavailable'];
        }

        if (abs((float) $verifiedAmount - (float) $payment->amount_egp) >= 0.01) {
            return ['ok' => false, 'code' => 400, 'message' => 'Amount mismatch'];
        }

        if (strtoupper((string) $verifiedCurrency) !== 'EGP') {
            return ['ok' => false, 'code' => 400, 'message' => 'Currency mismatch'];
        }

        if ($payment->status !== 'paid') {
            PaymobService::fulfillSubscription($payment);
        }

        return ['ok' => true, 'code' => 200, 'message' => 'OK'];
    }

    /**
     * Mock payment checkout page for local development / testing without live keys.
     */
    public function mockCheckout(Request $request): Response|RedirectResponse
    {
        abort_if(app()->isProduction(), 404);

        $gateway = $request->query('gateway', 'fawaterak');
        $amount = $request->query('amount', 99);
        $invoiceId = $request->query('invoice_id', 'mock_'.rand(100000, 999999));

        if ($request->isMethod('post')) {
            $payment = Payment::where('gateway', $gateway)
                ->where('gateway_ref', $invoiceId)
                ->first();

            if ($payment) {
                PaymobService::fulfillSubscription($payment);
            }

            session()->flash('success', "🎉 (بيئة تجريبية) تم سداد {$amount} ج.م بنجاح وتفعيل الاشتراك!");

            return redirect()->route('dashboard');
        }

        $html = <<<HTML
        <!DOCTYPE html>
        <html lang="ar" dir="rtl">
        <head>
            <meta charset="UTF-8">
            <title>بوابة الدفع التجريبية — فواتيرك / Eyes</title>
            <script src="https://cdn.tailwindcss.com"></script>
        </head>
        <body class="bg-slate-950 text-white min-h-screen flex items-center justify-center p-4 font-sans">
            <div class="max-w-md w-full bg-slate-900 border border-slate-800 rounded-3xl p-8 text-center space-y-6 shadow-2xl">
                <div class="w-16 h-16 bg-indigo-600/20 text-indigo-400 rounded-2xl flex items-center justify-center text-3xl mx-auto">
                    💳
                </div>
                <div>
                    <span class="text-xs font-bold text-indigo-400 uppercase tracking-widest block mb-1">بيئة الدفع التجريبية (Sandbox)</span>
                    <h1 class="text-xl font-black text-white">إتمام السداد عبر فواتيرك</h1>
                    <p class="text-xs text-slate-400 mt-2">المبلغ المطلوب سداده: <strong class="text-white text-base">{$amount} ج.م</strong></p>
                    <p class="text-[11px] text-slate-500 font-mono mt-1">Invoice ID: {$invoiceId}</p>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="_token" value="{$request->session()->token()}">
                    <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-500 text-white font-bold py-3 px-4 rounded-xl shadow-lg shadow-emerald-600/30 transition text-sm">
                        ✓ محاكاة سداد ناجح الآن
                    </button>
                </form>
                <a href="/pricing" class="block text-xs text-slate-500 hover:text-slate-300">إلغاء والعودة لصفحة الأسعار</a>
            </div>
        </body>
        </html>
HTML;

        return response($html);
    }
}
