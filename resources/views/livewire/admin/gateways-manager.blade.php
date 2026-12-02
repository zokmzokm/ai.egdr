<div class="space-y-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-800">
        <div>
            <h1 class="text-2xl font-black text-white">إدارة بوابات النظام (Gateways)</h1>
            <p class="text-xs text-slate-400 mt-1">إضافة وتبديل مفاتيح الذكاء الاصطناعي وبوابات الدفع والـ SERP بدون تعديل سطر كود واحد.</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="text-xs text-slate-400">سعر الصرف المعتمد:</span>
            <span class="text-sm font-black text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-3 py-1 rounded-xl">
                1$ = {{ $exchangeRate }} ج.م
            </span>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Gateways List (2 Cols) -->
        <div class="lg:col-span-2 space-y-6">
            <h2 class="text-lg font-bold text-white flex items-center gap-2">
                <span>البوابات الحالية</span>
                <span class="text-xs font-normal text-slate-500">({{ $gateways->count() }} بوابة مسجلة)</span>
            </h2>

            @if ($gateways->isEmpty())
                <div class="p-8 rounded-3xl bg-slate-900/50 border border-dashed border-slate-800 text-center">
                    <span class="text-4xl block mb-3">🔌</span>
                    <p class="text-sm font-semibold text-slate-300">لا توجد بوابات مضافة حتى الآن</p>
                    <p class="text-xs text-slate-500 mt-1">أضف مفتاح Gemini أو DeepSeek أو OpenAI من النموذج باليسار لبدء التشغيل الفعلي.</p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($gateways as $gateway)
                        <div class="p-5 rounded-2xl bg-slate-900/80 border {{ $gateway->is_default ? 'border-indigo-500/40 shadow-lg shadow-indigo-500/5' : 'border-slate-800' }} transition">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="text-base font-bold text-white">{{ $gateway->name }}</span>
                                        <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded-md bg-slate-800 text-slate-300">
                                            {{ $gateway->type }}
                                        </span>
                                        @if ($gateway->is_default)
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">
                                                الافتراضية ⭐
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-400 font-mono">
                                        Driver: {{ $gateway->driver }}
                                        @if (!empty($gateway->settings['model']))
                                            • Model: {{ $gateway->settings['model'] }}
                                        @endif
                                    </p>
                                </div>

                                <div class="flex items-center gap-2">
                                    <button wire:click="testConnection({{ $gateway->id }})" wire:loading.attr="disabled"
                                        class="text-xs bg-slate-800 hover:bg-slate-700 text-slate-200 px-3 py-1.5 rounded-xl border border-slate-700 transition">
                                        <span wire:loading.remove wire:target="testConnection({{ $gateway->id }})">⚡ تجربة الاتصال</span>
                                        <span wire:loading wire:target="testConnection({{ $gateway->id }})">جاري الفحص...</span>
                                    </button>

                                    @if (!$gateway->is_default)
                                        <button wire:click="setDefault({{ $gateway->id }})"
                                            class="text-xs bg-slate-800 hover:bg-indigo-600/20 hover:text-indigo-300 text-slate-400 px-3 py-1.5 rounded-xl border border-slate-700 transition">
                                            اجعلها الافتراضية
                                        </button>
                                    @endif

                                    <button wire:click="toggleActive({{ $gateway->id }})"
                                        class="text-xs px-3 py-1.5 rounded-xl border transition {{ $gateway->is_active ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' : 'bg-rose-500/10 text-rose-400 border-rose-500/20' }}">
                                        {{ $gateway->is_active ? 'مفعلة' : 'معطلة' }}
                                    </button>
                                </div>
                            </div>

                            @if (isset($testStatus[$gateway->id]))
                                <div class="mt-4 p-3 rounded-xl text-xs {{ $testStatus[$gateway->id]['success'] ? 'bg-emerald-500/10 text-emerald-300 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-300 border border-rose-500/20' }}">
                                    {{ $testStatus[$gateway->id]['message'] }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- Pending InstaPay Review Section -->
            @if ($pendingPayments->isNotEmpty())
                <div class="p-6 rounded-3xl bg-slate-900 border border-amber-500/30 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-white flex items-center gap-2">
                            <span>⚡ طلبات تحويل InstaPay في انتظار المراجعة</span>
                            <span class="text-xs bg-amber-500/10 text-amber-300 px-2 py-0.5 rounded-full font-mono">{{ $pendingPayments->count() }} طلب</span>
                        </h3>
                    </div>

                    <div class="space-y-3">
                        @foreach ($pendingPayments as $p)
                            <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-xs">
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="font-bold text-white">{{ $p->user?->name }}</span>
                                        <span class="text-[11px] text-slate-400">({{ $p->user?->email }})</span>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-indigo-500/10 text-indigo-300">
                                            باقة {{ $p->plan?->name }}
                                        </span>
                                    </div>
                                    <p class="text-slate-400 font-mono">
                                        المبلغ: <strong class="text-emerald-400">{{ $p->amount_egp }} ج.م</strong>
                                        • اسم المحول: {{ $p->meta['sender_name'] ?? '—' }}
                                        • المرجع: {{ $p->gateway_ref }}
                                    </p>
                                </div>

                                <div class="flex items-center gap-2">
                                    <button wire:click="approveInstaPay({{ $p->id }})"
                                        class="bg-emerald-600 hover:bg-emerald-500 text-white font-bold px-3 py-1.5 rounded-xl transition">
                                        ✓ اعتماد وتفعيل الباقة
                                    </button>
                                    <button wire:click="rejectInstaPay({{ $p->id }})"
                                        class="bg-slate-800 hover:bg-rose-500/20 text-slate-400 hover:text-rose-300 px-3 py-1.5 rounded-xl border border-slate-700 transition">
                                        ✕ رفض
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Global Settings Card -->
            <div class="mt-8 p-6 rounded-3xl bg-slate-900/60 border border-slate-800">
                <h3 class="text-sm font-bold text-white mb-4">⚙️ الإعدادات العامة للمنصة</h3>

                @if (session()->has('settings_success'))
                    <div class="mb-4 p-3 rounded-xl bg-emerald-500/10 text-emerald-300 text-xs">
                        {{ session('settings_success') }}
                    </div>
                @endif

                <form wire:submit="saveSettings" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">سعر الدولار مقابل الجنيه (USD/EGP)</label>
                        <input type="number" step="0.01" wire:model="exchangeRate"
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-sm text-white focus:outline-none focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">نقاط الـ AI المجانية للمستخدم الجديد</label>
                        <input type="number" wire:model="initialCredits"
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-sm text-white focus:outline-none focus:border-indigo-500">
                    </div>
                    <div class="sm:col-span-2 flex justify-end">
                        <button type="submit" class="bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs px-5 py-2.5 rounded-xl border border-slate-700 transition">
                            حفظ الإعدادات
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Add Gateway Form (1 Col) -->
        <div class="space-y-6">
            <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800">
                <h2 class="text-base font-bold text-white mb-4">➕ إضافة بوابة جديدة</h2>

                <form wire:submit="saveGateway" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">نوع البوابة</label>
                        <select wire:model.live="type"
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2.5 text-xs text-white focus:outline-none focus:border-indigo-500">
                            <option value="ai">مزود ذكاء اصطناعي (AI Provider)</option>
                            <option value="serp">محرك بيانات نتائج البحث (SERP Provider)</option>
                            <option value="payment">بوابة دفع (Payment Gateway)</option>
                            <option value="messaging">بوابة إشعارات (WhatsApp / SMS)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">اسم البوابة المعروض</label>
                        <input type="text" wire:model="name" placeholder="مثال: Google Gemini 2.0"
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500">
                        @error('name') <span class="text-[11px] text-rose-400">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">المحرك (Driver)</label>
                        <select wire:model="driver"
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2.5 text-xs text-white focus:outline-none focus:border-indigo-500">
                            @if ($type === 'ai')
                                <option value="gemini">Google Gemini</option>
                                <option value="openai">OpenAI (ChatGPT)</option>
                                <option value="claude">Anthropic Claude</option>
                                <option value="perplexity">Perplexity AI (Search Grounded)</option>
                                <option value="deepseek">DeepSeek (OpenAI Compatible)</option>
                                <option value="openai_compatible">Custom OpenAI-Compatible</option>
                            @elseif ($type === 'serp')
                                <option value="serper">Serper.dev (Google Search & AI Overviews)</option>
                                <option value="dataforseo">DataForSEO (Google Organic & AI Overviews)</option>
                                <option value="serpapi">SerpAPI</option>
                            @elseif ($type === 'payment')
                                <option value="fawaterak">Fawaterak - فواتيرك (كروت ومحافظ وفوري)</option>
                                <option value="paymob">Paymob (كروت ومحافظ)</option>
                                <option value="fawry">Fawry</option>
                                <option value="instapay">InstaPay (يدوي)</option>
                            @else
                                <option value="whatsapp">WhatsApp Cloud API</option>
                                <option value="email">Email Notification</option>
                            @endif
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">مفتاح الـ API (مشفر تماماً)</label>
                        <input type="password" wire:model="apiKey" placeholder="AIzaSy... أو sk-..."
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500 font-mono">
                        @error('apiKey') <span class="text-[11px] text-rose-400">{{ $message }}</span> @enderror
                    </div>

                    @if ($type === 'ai')
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">الموديل (Model)</label>
                            <input type="text" wire:model="model" placeholder="gemini-1.5-flash أو gpt-4o-mini"
                                class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500 font-mono">
                        </div>
                    @endif

                    <div class="pt-2 space-y-2">
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-300">
                            <input type="checkbox" wire:model="isDefault" class="rounded bg-slate-950 border-slate-800 text-indigo-600">
                            <span>تعيين كبوابة افتراضية لهذا النوع</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-300">
                            <input type="checkbox" wire:model="isActive" class="rounded bg-slate-950 border-slate-800 text-indigo-600">
                            <span>تفعيل البوابة فور الحفظ</span>
                        </label>
                    </div>

                    <button type="submit"
                        class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-2.5 px-4 rounded-xl shadow-lg shadow-indigo-600/30 transition text-xs mt-4">
                        حفظ وتشفير البوابة
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
