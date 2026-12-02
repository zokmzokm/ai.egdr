<?php

namespace App\Livewire\Public;

use App\Models\AiCall;
use App\Models\Keyword;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use App\Services\Ai\AiService;
use App\Services\Payment\FawaterakService;
use App\Services\Payment\InstaPayService;
use Exception;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Component;

class FreeCitationScanner extends Component
{
    public string $domain = '';

    public string $question = '';

    public bool $isScanning = false;

    public ?array $scanResult = null;

    public ?string $errorMessage = null;

    public bool $showPaywallModal = false;

    // Checkout inside modal
    public int $selectedPlanId = 2; // Pro by default

    public string $checkoutMethod = 'fawaterak'; // fawaterak, instapay

    public string $customerName = '';

    public string $customerEmail = '';

    public string $customerPhone = '';

    public string $instapayRef = '';

    public bool $checkoutSuccess = false;

    protected $rules = [
        'domain' => 'required|string|min:3|max:100',
        'question' => 'required|string|min:5|max:200',
    ];

    public function mount()
    {
        if (Schema::hasTable('plans')) {
            Plan::seedDefaultPlans();
            $pro = Plan::where('slug', 'pro')->first();
            if ($pro) {
                $this->selectedPlanId = $pro->id;
            }
        }
    }

    public function scanNow()
    {
        $this->validate();
        $this->errorMessage = null;
        $this->scanResult = null;

        // Rate limit for guests only: 15 scans per IP per day (authenticated users have unlimited scanning)
        if (! auth()->check()) {
            $ip = request()->ip() ?: '127.0.0.1';
            $key = 'free-scanner:'.$ip;

            if (RateLimiter::tooManyAttempts($key, 15)) {
                $seconds = RateLimiter::availableIn($key);
                $this->errorMessage = 'لقد استنفدت الحد المجاني الفوري لهذا اليوم كزائر. سجل دخولك الآن أو اشترك للاستخدام اللامحدود.';
                $this->showPaywallModal = true;

                return;
            }

            RateLimiter::hit($key, 86400); // 24 hours
        }

        $this->isScanning = true;
        $cleanDomain = strtolower(trim(preg_replace('#^https?://#', '', rtrim($this->domain, '/'))));

        $startTime = microtime(true);
        try {
            $provider = AiService::resolveProvider('gemini');
            $inspection = $provider->inspectPresence($this->question, [$cleanDomain]);

            $costUsd = (float) ($inspection['cost_usd'] ?? 0);
            $rate = (float) Setting::get('exchange_rate_usd_egp', 50.00);
            AiCall::create([
                'user_id' => auth()->id(),
                'provider' => 'gemini',
                'model' => $inspection['model'] ?? 'gemini-2.5-flash',
                'purpose' => 'free_citation_scan',
                'input_tokens' => 0,
                'output_tokens' => 0,
                'cost_usd' => $costUsd,
                'cost_egp' => round($costUsd * $rate, 4),
                'exchange_rate' => $rate,
                'duration_ms' => (int) ((microtime(true) - $startTime) * 1000),
                'status' => 'success',
            ]);

            $this->scanResult = [
                'domain' => $cleanDomain,
                'question' => $this->question,
                'search_mode' => $inspection['search_mode'] ?? 'LLM_ONLY',
                'brand_mentioned' => $inspection['brand_mentioned'] ?? false,
                'url_cited' => $inspection['url_cited'] ?? false,
                'citation_url' => $inspection['citation_url'] ?? null,
                'competitors' => $inspection['competitors'] ?? [],
                'answer_snippet' => $inspection['answer'] ?? '',
                'scanned_at' => now()->toIso8601String(),
            ];
        } catch (Exception $e) {
            AiCall::create([
                'user_id' => auth()->id(),
                'provider' => 'gemini',
                'model' => 'gemini-2.5-flash',
                'purpose' => 'free_citation_scan',
                'input_tokens' => 0,
                'output_tokens' => 0,
                'cost_usd' => 0,
                'cost_egp' => 0,
                'exchange_rate' => (float) Setting::get('exchange_rate_usd_egp', 50.00),
                'duration_ms' => (int) ((microtime(true) - $startTime) * 1000),
                'status' => 'failed',
                'error' => $e->getMessage(),
            ]);

            $this->scanResult = null;
            $this->errorMessage = 'تعذر إتمام الفحص المباشر حالياً: '.$e->getMessage();
        } finally {
            $this->isScanning = false;
        }
    }

    public function fixWithMyCredits()
    {
        if (! auth()->check()) {
            return redirect()->route('login');
        }

        if (! $this->scanResult) {
            return;
        }

        $user = auth()->user();
        $cleanDomain = $this->scanResult['domain'];
        $cleanQuestion = $this->scanResult['question'];

        // Find or create project for user
        $project = Project::firstOrCreate(
            ['user_id' => $user->id, 'domain' => $cleanDomain],
            [
                'name' => $cleanDomain,
                'default_location_code' => 2818,
                'dialect' => 'fusha',
            ]
        );

        // Find or create keyword for project
        $keyword = Keyword::firstOrCreate(
            ['project_id' => $project->id, 'keyword' => $cleanQuestion],
            [
                'location_code' => $project->default_location_code,
                'language_code' => 'ar',
                'last_checked_at' => now(),
            ]
        );

        session()->flash('status', 'تم نقل بيانات الفحص إلى المحرر الذكي بنجاح! يمكنك الآن صياغة المقال المتصدر واستخدام رصيدك.');

        return redirect()->route('articles.create', [
            'project' => $project->id,
            'keywordId' => $keyword->id,
        ]);
    }

    public function openPaywall()
    {
        $this->showPaywallModal = true;
    }

    public function resetAttempts()
    {
        abort_unless(auth()->user()?->is_admin, 403);

        $ip = request()->ip() ?: '127.0.0.1';
        RateLimiter::clear('free-scanner:'.$ip);
        $this->errorMessage = null;
        $this->showPaywallModal = false;
        session()->flash('scanner_message', 'تم إعادة تعيين محاولات الفحص بنجاح! يمكنك الفحص الآن.');
    }

    public function closePaywall()
    {
        $this->showPaywallModal = false;
    }

    public function quickCheckout()
    {
        if (app()->isProduction() && Setting::get('commercial_payments_enabled', '0') !== '1') {
            $this->errorMessage = 'المدفوعات التجارية غير مفعلة حالياً حتى نجاح اختبار Sandbox واعتماد الإطلاق.';

            return null;
        }

        $plan = Plan::find($this->selectedPlanId) ?? Plan::where('slug', 'pro')->first();
        if (! $plan) {
            return;
        }

        if (auth()->check()) {
            $user = auth()->user();
        } else {
            $this->validate([
                'customerName' => 'required|string|min:3',
                'customerEmail' => 'required|email',
                'customerPhone' => 'required|string|min:10',
            ]);

            if (User::where('email', $this->customerEmail)->exists()) {
                $this->addError('customerEmail', 'هذا البريد الإلكتروني مسجل بالفعل. يرجى تسجيل الدخول أولاً بكلمة المرور للمتابعة.');

                return;
            }

            $user = User::create([
                'name' => $this->customerName,
                'email' => $this->customerEmail,
                'phone' => $this->customerPhone,
                'password' => bcrypt(Str::random(24)),
            ]);
            $user->forceFill(['ai_credits_balance' => 10])->save();
            auth()->login($user);
        }

        if ($this->checkoutMethod === 'instapay') {
            $this->validate([
                'instapayRef' => 'required|string|min:4',
            ]);

            $insta = new InstaPayService;
            $insta->submitReceipt($user, $plan, [
                'sender_name' => $this->customerName ?: $user->name,
                'transfer_ref' => $this->instapayRef,
                'notes' => 'طلب ترقية من الفاحص المجاني لـ '.$this->domain,
            ]);

            $this->checkoutSuccess = true;

            return;
        }

        // Fawaterak Instant Hosted Checkout
        $fawaterak = new FawaterakService;
        $checkout = $fawaterak->initiatePayment($plan->price_egp, [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?: '01000000000',
        ], [
            'plan_name' => $plan->name,
            'plan_id' => $plan->id,
        ]);

        Payment::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'gateway' => 'fawaterak',
            'gateway_ref' => $checkout['gateway_ref'] ?? null,
            'amount_egp' => $plan->price_egp,
            'type' => 'subscription',
            'status' => 'pending',
            'meta' => [
                'source' => 'free_scanner',
                'target_domain' => $this->domain,
            ],
        ]);

        return redirect()->away($checkout['redirect_url']);
    }

    public function render()
    {
        $plans = collect();
        $selectedPlan = null;

        if (Schema::hasTable('plans')) {
            $plans = Plan::where('is_active', true)->orderBy('sort')->get();
            $selectedPlan = Plan::find($this->selectedPlanId) ?? $plans->first();
        }

        return view('livewire.public.free-citation-scanner', [
            'plans' => $plans,
            'selectedPlan' => $selectedPlan,
        ]);
    }
}
