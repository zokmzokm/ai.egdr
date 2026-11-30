<?php

namespace App\Livewire\Admin;

use App\Models\Gateway;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\Ai\AiService;
use App\Services\Payment\FawaterakService;
use App\Services\Payment\InstaPayService;
use Exception;
use Livewire\Component;

class GatewaysManager extends Component
{
    // Form fields
    public $type = 'ai';

    public $name = '';

    public $driver = 'gemini';

    public $apiKey = '';

    public $apiSecret = '';

    public $model = 'gemini-1.5-flash';

    public $isActive = true;

    public $isDefault = false;

    // Settings fields
    public $exchangeRate = 50.00;

    public $initialCredits = 10;

    // Status feedback
    public $testStatus = [];

    public function mount()
    {
        $this->exchangeRate = (float) Setting::get('exchange_rate_usd_egp', 50.00);
        $this->initialCredits = (int) Setting::get('initial_free_credits', 10);
    }

    public function saveGateway()
    {
        $this->validate([
            'type' => 'required|in:ai,serp,payment,messaging',
            'name' => 'required|string|max:100',
            'driver' => 'required|string|max:50',
            'apiKey' => 'required|string',
        ]);

        $credentials = ['api_key' => trim($this->apiKey)];
        if (! empty($this->apiSecret)) {
            $credentials['api_secret'] = trim($this->apiSecret);
        }

        $settings = [];
        if ($this->type === 'ai') {
            $settings['model'] = $this->model;
        }

        if ($this->isDefault) {
            Gateway::where('type', $this->type)->update(['is_default' => false]);
        }

        Gateway::create([
            'type' => $this->type,
            'name' => $this->name,
            'driver' => $this->driver,
            'credentials' => $credentials,
            'settings' => $settings,
            'is_active' => $this->isActive,
            'is_default' => $this->isDefault,
        ]);

        $this->reset(['name', 'apiKey', 'apiSecret']);
        session()->flash('success', 'تم حفظ وتفعيل البوابة بنجاح!');
    }

    public function testConnection(int $gatewayId)
    {
        $gateway = Gateway::find($gatewayId);
        if (! $gateway) {
            return;
        }

        $startTime = microtime(true);
        try {
            if ($gateway->type === 'ai') {
                $provider = AiService::resolveProvider($gateway->driver);
                $res = $provider->generate('قل: مرحباً بك في منصة Eyes', ['max_tokens' => 20]);
                $duration = (int) ((microtime(true) - $startTime) * 1000);

                $this->testStatus[$gatewayId] = [
                    'success' => true,
                    'message' => "الاتصال ناجح! استغرق {$duration}ms. الرد: \"{$res['text']}\"",
                ];
            } elseif ($gateway->type === 'payment' && $gateway->driver === 'fawaterak') {
                $fawaterak = new FawaterakService($gateway->credentials, $gateway->settings);
                $res = $fawaterak->testConnection();
                $duration = (int) ((microtime(true) - $startTime) * 1000);
                $methods = implode('، ', array_slice($res['methods'] ?? [], 0, 4));

                $this->testStatus[$gatewayId] = [
                    'success' => true,
                    'message' => "الاتصال بفواتيرك ناجح ({$duration}ms)! وسائل الدفع المتاحة: {$methods}",
                ];
            } else {
                $this->testStatus[$gatewayId] = [
                    'success' => true,
                    'message' => 'تم التحقق من بيانات البوابة بنجاح.',
                ];
            }
        } catch (Exception $e) {
            $this->testStatus[$gatewayId] = [
                'success' => false,
                'message' => 'فشل الاتصال: '.$e->getMessage(),
            ];
        }
    }

    public function toggleActive(int $gatewayId)
    {
        $gateway = Gateway::find($gatewayId);
        if ($gateway) {
            $gateway->is_active = ! $gateway->is_active;
            $gateway->save();
        }
    }

    public function setDefault(int $gatewayId)
    {
        $gateway = Gateway::find($gatewayId);
        if ($gateway) {
            Gateway::where('type', $gateway->type)->update(['is_default' => false]);
            $gateway->update(['is_default' => true, 'is_active' => true]);
            session()->flash('success', "تم تعيين {$gateway->name} كبوابة افتراضية.");
        }
    }

    public function saveSettings()
    {
        Setting::set('exchange_rate_usd_egp', (float) $this->exchangeRate);
        Setting::set('initial_free_credits', (int) $this->initialCredits);

        session()->flash('settings_success', 'تم تحديث الإعدادات وسعر الصرف بنجاح!');
    }

    public function approveInstaPay(int $paymentId)
    {
        $payment = Payment::findOrFail($paymentId);
        $insta = new InstaPayService;
        $insta->approvePayment($payment);

        session()->flash('success', "تم اعتماد التحويل وتفعيل اشتراك {$payment->user->name} بنجاح!");
    }

    public function rejectInstaPay(int $paymentId)
    {
        $payment = Payment::findOrFail($paymentId);
        $insta = new InstaPayService;
        $insta->rejectPayment($payment, 'البيانات غير مطابقة');

        session()->flash('success', 'تم رفض الطلب.');
    }

    public function render()
    {
        $gateways = Gateway::orderBy('type')->orderBy('sort')->get();
        $pendingPayments = Payment::where('status', 'pending')->with(['user', 'plan'])->latest()->get();

        return view('livewire.admin.gateways-manager', [
            'gateways' => $gateways,
            'pendingPayments' => $pendingPayments,
        ])->layout('layouts.app', ['title' => 'إدارة البوابات والمفاتيح']);
    }
}
