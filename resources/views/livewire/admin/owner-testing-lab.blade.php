<div class="space-y-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-800">
        <div>
            <h1 class="text-2xl font-black text-white flex items-center gap-2">
                <span>🧪</span>
                <span>مختبر المالك (Owner Testing Lab)</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1">التبديل الآمن بين وضع المالك غير المحدود ومحاكاة باقات العملاء، واختبار الدفع وتكاليف الـ AI الفعلية.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.gateways') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-slate-200 border border-slate-700 transition">
                ⚙️ إدارة البوابات
            </a>
            @if (!$isUnlimited)
                <button wire:click="switchToOwnerUnlimited" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-xs font-black text-white shadow-lg transition cursor-pointer">
                    👑 العودة لوضع المالك غير المحدود
                </button>
            @endif
        </div>
    </div>

    @if (session()->has('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-xs sm:text-sm font-bold">
            {{ session('success') }}
        </div>
    @endif

    <!-- Mode Banner -->
    <div class="p-6 rounded-3xl border {{ $isUnlimited ? 'bg-emerald-500/10 border-emerald-500/30' : 'bg-amber-500/10 border-amber-500/30' }} flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-base font-black {{ $isUnlimited ? 'text-emerald-300' : 'text-amber-300' }}">
                {{ $isUnlimited ? '👑 الوضع النشط: Owner Unlimited Mode' : '🧪 الوضع النشط: Customer Simulation Mode' }}
            </div>
            <p class="text-xs sm:text-sm text-slate-300 mt-1">
                @if ($isUnlimited)
                    جميع المشاريع، الكلمات، المقالات، فحوصات GEO، التقارير، ونماذج الذكاء الاصطناعي مفتوحة لك بدون قيود اشتراك أو خصم رصيد تجاري.
                @else
                    تحاكي حالياً الباقة ({{ $simulation['plan_name'] ?? $simulation['plan_slug'] }}) — الرصيد المحاكى: {{ $simulation['simulated_credits'] ?? 0 }} — دون المساس بحسابات العملاء الحقيقية.
                @endif
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Customer Simulation Controls -->
        <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800 space-y-4">
            <h2 class="text-base font-black text-white">🎭 محاكاة تجربة العميل والباقات (معزولة)</h2>

            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1.5">اختر الباقة للمعاينة</label>
                <select wire:model="selectedPlanSlug" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2.5 text-sm text-white">
                    <option value="free">الباقة المجانية (Free)</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->slug }}">{{ $plan->name }} ({{ $plan->price_egp }} ج.م • {{ $plan->ai_credits_limit }} نقطة)</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-wrap gap-4 text-xs text-slate-300">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="simulateExpired" class="rounded bg-slate-950 border-slate-700 text-indigo-600">
                    <span>محاكاة اشتراك منتهي</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="simulateZeroCredits" class="rounded bg-slate-950 border-slate-700 text-indigo-600">
                    <span>محاكاة نفاد الرصيد (0 نقطة)</span>
                </label>
            </div>

            <div class="flex flex-wrap gap-3 pt-2">
                <button wire:click="enterCustomerSimulation" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-black transition cursor-pointer">
                    🧪 تشغيل محاكاة العميل
                </button>
                <button wire:click="switchToOwnerUnlimited" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-emerald-300 text-xs font-bold border border-slate-700 transition cursor-pointer">
                    👑 وضع المالك غير المحدود
                </button>
            </div>
        </div>

        <!-- Sandbox Payment Tester -->
        <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800 space-y-4">
            <h2 class="text-base font-black text-white">💳 اختبار بوابات الدفع في Sandbox</h2>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">البوابة</label>
                    <select wire:model="sandboxGateway" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                        <option value="fawaterak">Fawaterak</option>
                        <option value="paymob">Paymob</option>
                        <option value="instapay">InstaPay</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">نتيجة الاختبار</label>
                    <select wire:model="sandboxOutcome" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white">
                        <option value="success">نجاح الدفع (Success)</option>
                        <option value="failed">فشل الدفع (Failed)</option>
                    </select>
                </div>
            </div>
            <button wire:click="runSandboxPaymentTest" class="px-5 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-black transition cursor-pointer">
                ⚡ تنفيذ محاكاة الدفع (بدون خصم مالي)
            </button>

            @if ($sandboxMessage)
                <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-200">
                    {{ $sandboxMessage }}
                </div>
            @endif
        </div>
    </div>

    <!-- Real AI Operational Cost Monitor -->
    <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-base font-black text-white">💰 مراقبة تكاليف مزودي الذكاء الاصطناعي الفعلية</h2>
                <p class="text-xs text-slate-400">استخدام السوبر أدمن لا يخصم رصيداً تجارياً، لكنه يسجل التكلفة التشغيلية الحقيقية لكل نموذج.</p>
            </div>
            <form wire:submit="saveSpendThreshold" class="flex items-center gap-2">
                <span class="text-xs text-slate-400">حد التنبيه اليومي ($):</span>
                <input type="number" step="0.5" wire:model="dailySpendAlertUsd" class="w-24 bg-slate-950 border border-slate-800 rounded-xl px-3 py-1.5 text-xs text-white font-mono">
                <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-white border border-slate-700 cursor-pointer">حفظ</button>
            </form>
        </div>

        @if ($spendStats['alert_triggered'])
            <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs font-bold">
                ⚠️ تنبيه: تكلفة الـ AI اليوم (${{ $spendStats['today_usd'] }}) تجاوزت الحد التشغيلي (${{ $spendStats['alert_threshold_usd'] }}).
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800">
                <div class="text-xs text-slate-400">إنفاق اليوم</div>
                <div class="text-xl font-black text-white mt-1">${{ $spendStats['today_usd'] }}</div>
            </div>
            <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800">
                <div class="text-xs text-slate-400">إجمالي التكلفة (USD)</div>
                <div class="text-xl font-black text-cyan-400 mt-1">${{ $spendStats['total_usd'] }}</div>
            </div>
            <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800">
                <div class="text-xs text-slate-400">إجمالي التكلفة (EGP)</div>
                <div class="text-xl font-black text-emerald-400 mt-1">{{ $spendStats['total_egp'] }} ج.م</div>
            </div>
        </div>
    </div>

    <!-- Audit Logs -->
    <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800 space-y-3">
        <h2 class="text-base font-black text-white">🧾 سجل تدقيق المالك (Admin Audit Logs)</h2>
        @if ($recentLogs->isEmpty())
            <p class="text-xs text-slate-500">لا توجد سجلات بعد.</p>
        @else
            <div class="space-y-2">
                @foreach ($recentLogs as $log)
                    <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 flex items-center justify-between text-xs">
                        <div>
                            <span class="font-bold text-indigo-300">{{ $log->action }}</span>
                            <span class="text-slate-500 mx-2">•</span>
                            <span class="text-slate-300">{{ $log->mode }}</span>
                        </div>
                        <span class="text-slate-500 font-mono">{{ $log->created_at?->format('Y-m-d H:i') }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
