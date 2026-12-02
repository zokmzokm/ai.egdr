<div class="space-y-8 py-4">
    <!-- Top Header & Live Analyzer Form -->
    <div class="p-6 sm:p-10 rounded-3xl bg-gradient-to-br from-slate-900 via-slate-900 to-indigo-950/60 border border-indigo-500/40 shadow-2xl relative overflow-hidden">
        <div class="absolute -top-24 -left-24 w-72 h-72 bg-cyan-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 space-y-6">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-cyan-500/10 border border-cyan-500/30 text-cyan-300 text-xs sm:text-sm font-bold mb-3">
                        <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
                        <span>لوحة التحليلات والمعاينة الحية (قبل الاشتراك)</span>
                    </span>
                    <h1 class="text-2xl sm:text-4xl font-black text-white leading-tight">
                        تحليلات موقعك ونتائج الـ SEO والـ GEO وسجل الترانزاكشن
                    </h1>
                    <p class="text-sm sm:text-base text-slate-300 mt-2 leading-relaxed max-w-3xl">
                        أدخل رابط موقعك واختر مجالك لترى فوراً أداء موقعك في جوجل وChatGPT وPerplexity، الفجوات التي يستغلها منافسوك، وسجل الفحوصات والمعاملات قبل أن تبدأ معنا.
                    </p>
                </div>
            </div>

            <!-- Interactive Domain + Niche Form -->
            <form wire:submit="analyzeSite" class="grid grid-cols-1 md:grid-cols-12 gap-4 pt-2">
                <div class="md:col-span-5">
                    <label class="block text-sm font-bold text-slate-200 mb-2">رابط موقعك (Domain)</label>
                    <input type="text" wire:model="domain" placeholder="مثال: myclinic.com أو yoursite.eg"
                           class="w-full bg-slate-950 border border-slate-700/80 rounded-2xl px-5 py-3.5 text-sm sm:text-base text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 transition">
                    @error('domain') <span class="text-xs text-rose-400 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div class="md:col-span-4">
                    <label class="block text-sm font-bold text-slate-200 mb-2">مجال الموقع (Niche)</label>
                    <select wire:model="niche"
                            class="w-full bg-slate-950 border border-slate-700/80 rounded-2xl px-4 py-3.5 text-sm sm:text-base text-white focus:outline-none focus:border-indigo-500 transition">
                        @foreach ($niches as $key => $n)
                            <option value="{{ $key }}">{{ $n['icon'] }} {{ $n['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3 flex items-end">
                    <button type="submit" wire:loading.attr="disabled"
                            class="w-full bg-gradient-to-r from-indigo-600 via-indigo-500 to-cyan-500 hover:from-indigo-500 hover:to-cyan-400 text-white font-black py-3.5 px-6 rounded-2xl shadow-xl shadow-indigo-600/30 active:scale-[0.98] transition-all text-sm sm:text-base flex items-center justify-center gap-2 cursor-pointer">
                        <span wire:loading.remove wire:target="analyzeSite">📊 تحليل الموقع الآن</span>
                        <span wire:loading wire:target="analyzeSite">جاري الفحص الحي...</span>
                    </button>
                </div>
            </form>

            <!-- Active Domain Status Bar -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-slate-800/80 text-xs sm:text-sm text-slate-300">
                <div class="flex items-center gap-2">
                    <span class="text-slate-400">الموقع قيد العرض:</span>
                    <span class="font-mono font-bold text-cyan-300 bg-slate-950 px-3 py-1 rounded-lg border border-slate-800">{{ $domain }}</span>
                    <span class="text-slate-500">•</span>
                    <span class="text-indigo-300 font-bold">{{ $niches[$niche]['icon'] ?? '🌐' }} {{ $niches[$niche]['name'] ?? 'عام' }}</span>
                </div>
                <div class="text-slate-400">
                    @if ($hasRunLiveScan)
                        <span class="text-emerald-400 font-bold">✓ تم الفحص الحي للموقع بنجاح</span>
                    @else
                        <span>💡 هذه بيانات معاينة — اضغط «تحليل الموقع الآن» لفحص موقعك الفعلي مجاناً</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="p-6 rounded-3xl bg-slate-900/90 border border-slate-800 space-y-2 shadow-lg">
            <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-slate-300">سكور الظهور في الـ AI</span>
                <span class="text-2xl">🤖</span>
            </div>
            <div class="text-4xl font-black {{ ($metrics['geo_score'] ?? 0) >= 60 ? 'text-emerald-400' : 'text-amber-400' }}">
                {{ $metrics['geo_score'] ?? 0 }}%
            </div>
            <p class="text-xs text-slate-400 leading-relaxed">نسبة استشهاد ChatGPT وPerplexity بموقعك</p>
        </div>

        <div class="p-6 rounded-3xl bg-slate-900/90 border border-slate-800 space-y-2 shadow-lg">
            <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-slate-300">جاهزية السيو والـ Schema</span>
                <span class="text-2xl">📈</span>
            </div>
            <div class="text-4xl font-black text-cyan-400">
                {{ $metrics['seo_score'] ?? 0 }}%
            </div>
            <p class="text-xs text-slate-400 leading-relaxed">اكتمال وسوم الميتا والبيانات المهيكلة</p>
        </div>

        <div class="p-6 rounded-3xl bg-slate-900/90 border border-slate-800 space-y-2 shadow-lg">
            <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-slate-300">زيارات شهرية مهدرة</span>
                <span class="text-2xl">⚡</span>
            </div>
            <div class="text-4xl font-black text-rose-400">
                ~{{ $metrics['missed_traffic'] ?? '0' }}
            </div>
            <p class="text-xs text-slate-400 leading-relaxed">زيارة شهرياً تذهب للمنافسين في إجابات الـ AI</p>
        </div>

        <div class="p-6 rounded-3xl bg-slate-900/90 border border-slate-800 space-y-2 shadow-lg">
            <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-slate-300">فجوات قابلة للإصلاح</span>
                <span class="text-2xl">🛠️</span>
            </div>
            <div class="text-4xl font-black text-indigo-400">
                {{ $metrics['gaps_count'] ?? 0 }}
            </div>
            <p class="text-xs text-slate-400 leading-relaxed">تُصلح تلقائياً بتكلفة ~{{ $metrics['estimated_credits'] ?? 10 }} نقطة AI</p>
        </div>
    </div>

    <!-- Main Analytics Grid: Engine Comparison + Technical Audit -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Engine Visibility Comparison -->
        <div class="p-6 sm:p-8 rounded-3xl bg-slate-900/90 border border-slate-800 space-y-6 shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-800 pb-4">
                <div>
                    <h2 class="text-lg sm:text-xl font-black text-white">مقارنة ظهور موقعك مقابل المنافسين</h2>
                    <p class="text-xs sm:text-sm text-slate-400 mt-1">أداء النطاق عبر محركات البحث التقليدية والذكاء الاصطناعي</p>
                </div>
                <span class="text-xs bg-indigo-500/10 text-indigo-300 border border-indigo-500/20 px-3 py-1 rounded-full font-bold">
                    مقارنة حية
                </span>
            </div>

            <div class="space-y-5">
                @foreach ($engines as $eng)
                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-bold text-white">{{ $eng['name'] }}</span>
                            <span class="text-xs text-slate-400">{{ $eng['status'] }}</span>
                        </div>
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-3 text-xs">
                                <span class="w-20 text-cyan-300 font-bold shrink-0">موقعك ({{ $eng['yours'] }}%)</span>
                                <div class="flex-1 h-3 bg-slate-950 rounded-full overflow-hidden border border-slate-800">
                                    <div class="h-full bg-gradient-to-r from-indigo-500 to-cyan-400 rounded-full transition-all duration-500" style="width: {{ $eng['yours'] }}%"></div>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 text-xs">
                                <span class="w-20 text-slate-400 shrink-0">المنافس ({{ $eng['competitor'] }}%)</span>
                                <div class="flex-1 h-2.5 bg-slate-950 rounded-full overflow-hidden border border-slate-800">
                                    <div class="h-full bg-slate-600 rounded-full" style="width: {{ $eng['competitor'] }}%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Technical GEO & Schema Checklist -->
        <div class="p-6 sm:p-8 rounded-3xl bg-slate-900/90 border border-slate-800 space-y-6 shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-800 pb-4">
                <div>
                    <h2 class="text-lg sm:text-xl font-black text-white">تدقيق البنية التقنية للـ GEO وSchema</h2>
                    <p class="text-xs sm:text-sm text-slate-400 mt-1">العوامل التي يعتمد عليها ChatGPT لاختيار المصادر الموثوقة</p>
                </div>
                <span class="text-xs bg-cyan-500/10 text-cyan-300 border border-cyan-500/20 px-3 py-1 rounded-full font-bold">
                    فحص تقني
                </span>
            </div>

            <div class="space-y-5">
                @php
                    $positives = collect($technicalChecks)->where('passed', true)->values();
                    $negatives = collect($technicalChecks)->where('passed', false)->values();
                @endphp

                <!-- Stage 1: Positives First -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2 text-xs sm:text-sm font-black text-emerald-400">
                        <span>✅</span>
                        <span>أولاً: نقاط القوة والإيجابيات في موقعك</span>
                    </div>
                    @if ($positives->isEmpty())
                        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-xs sm:text-sm text-emerald-200">
                            نطاقك <span class="font-mono font-bold">{{ $domain }}</span> نشط وقابل للتحسين السريع خلال دقائق فور تفعيل الحلول.
                        </div>
                    @else
                        @foreach ($positives as $chk)
                            <div class="p-4 rounded-2xl bg-emerald-500/5 border border-emerald-500/30 flex items-start gap-3.5">
                                <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 text-sm font-black bg-emerald-500/15 text-emerald-400">✓</div>
                                <div>
                                    <h3 class="text-sm sm:text-base font-bold text-white">{{ $chk['label'] }}</h3>
                                    <p class="text-xs sm:text-sm text-slate-300 mt-1 leading-relaxed">{{ $chk['detail'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>

                <!-- Stage 2: Negatives + Fix CTA -> Pricing -->
                @if ($negatives->isNotEmpty())
                    <div class="space-y-3 pt-2 border-t border-slate-800/80">
                        <div class="flex items-center gap-2 text-xs sm:text-sm font-black text-rose-400">
                            <span>⚠️</span>
                            <span>ثانياً: السلبيات والمشاكل التي تمنع تصدّر موقعك</span>
                        </div>
                        @foreach ($negatives as $chk)
                            <div class="p-4 rounded-2xl bg-slate-950 border border-rose-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-start gap-3.5">
                                    <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 text-sm font-black bg-rose-500/15 text-rose-400">✕</div>
                                    <div>
                                        <h3 class="text-sm sm:text-base font-bold text-white">{{ $chk['label'] }}</h3>
                                        <p class="text-xs sm:text-sm text-slate-400 mt-1 leading-relaxed">{{ $chk['detail'] }}</p>
                                    </div>
                                </div>
                                <a href="{{ auth()->check() && auth()->user()->ai_credits_balance > 0 ? route('dashboard') : route('pricing', ['niche' => $niche, 'domain' => $domain]) }}"
                                    class="shrink-0 px-4 py-2 rounded-xl bg-gradient-to-r from-indigo-600 to-cyan-600 hover:from-indigo-500 hover:to-cyan-500 text-white text-xs font-black shadow-lg transition whitespace-nowrap text-center">
                                    🔧 اضغط للإصلاح
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Live Transactions & Audit Operations Log -->
    <div class="p-6 sm:p-8 rounded-3xl bg-slate-900/90 border border-slate-800 space-y-5 shadow-xl">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-800 pb-4">
            <div>
                <h2 class="text-lg sm:text-xl font-black text-white">🧾 سجل الترانزاكشن والعمليات (Transactions & Audit Log)</h2>
                <p class="text-xs sm:text-sm text-slate-400 mt-1">
                    جميع عمليات الفحص، تدقيق الاستشهاد، وتكلفة النقاط المتوقعة أو المدفوعة لحسابك وموقعك.
                </p>
            </div>
            <span class="text-xs font-bold text-emerald-300 bg-emerald-500/10 border border-emerald-500/20 px-3.5 py-1.5 rounded-full w-fit">
                {{ count($transactions) }} عمليات مسجلة
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="border-b border-slate-800 text-xs sm:text-sm text-slate-400">
                        <th class="py-3.5 px-4 font-bold">رقم العملية</th>
                        <th class="py-3.5 px-4 font-bold">نوع المعاملة / الفحص</th>
                        <th class="py-3.5 px-4 font-bold">النطاق / الهدف</th>
                        <th class="py-3.5 px-4 font-bold">الحالة</th>
                        <th class="py-3.5 px-4 font-bold">التكلفة / النقاط</th>
                        <th class="py-3.5 px-4 font-bold">التوقيت</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80 text-xs sm:text-sm">
                    @foreach ($transactions as $trx)
                        <tr class="hover:bg-slate-950/60 transition">
                            <td class="py-4 px-4 font-mono font-bold text-indigo-300">{{ $trx['id'] }}</td>
                            <td class="py-4 px-4 font-bold text-white">{{ $trx['type'] }}</td>
                            <td class="py-4 px-4 font-mono text-slate-300">{{ $trx['target'] }}</td>
                            <td class="py-4 px-4">
                                <span class="px-3 py-1 rounded-full text-xs font-bold
                                    {{ $trx['status_color'] === 'emerald' ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30' : '' }}
                                    {{ $trx['status_color'] === 'rose' ? 'bg-rose-500/15 text-rose-400 border border-rose-500/30' : '' }}
                                    {{ $trx['status_color'] === 'amber' ? 'bg-amber-500/15 text-amber-400 border border-amber-500/30' : '' }}
                                    {{ $trx['status_color'] === 'indigo' ? 'bg-indigo-500/15 text-indigo-300 border border-indigo-500/30' : '' }}">
                                    {{ $trx['status'] }}
                                </span>
                            </td>
                            <td class="py-4 px-4 font-bold text-slate-200">{{ $trx['credits'] }}</td>
                            <td class="py-4 px-4 text-slate-400">{{ $trx['time'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Bottom Pre-Subscription Conversion Banner -->
    <div class="p-8 sm:p-10 rounded-3xl bg-gradient-to-r from-indigo-950 via-slate-900 to-cyan-950/60 border border-indigo-500/50 text-center space-y-5 shadow-2xl">
        <h3 class="text-2xl sm:text-3xl font-black text-white">جاهز لتحويل هذه الفجوات إلى عملاء وزيارات حقيقية؟</h3>
        <p class="text-sm sm:text-base text-slate-200 max-w-2xl mx-auto leading-relaxed">
            ابدأ الآن بـ <strong>10 نقاط ذكاء اصطناعي مجانية</strong> مخصصة لمجال <strong>{{ $niches[$niche]['name'] ?? 'موقعك' }}</strong>، ودع منصة Eyes تولد ملف <code>llms.txt</code>، مخططات الـ Schema، والمقالات المتصدرة لموقعك تلقائياً.
        </p>

        <div class="flex flex-wrap items-center justify-center gap-4 pt-2">
            @auth
                <a href="{{ route('dashboard') }}"
                   class="bg-gradient-to-r from-emerald-600 via-teal-600 to-cyan-600 hover:from-emerald-500 hover:to-cyan-500 text-white font-black text-sm sm:text-base px-8 py-4 rounded-2xl shadow-xl shadow-emerald-600/30 active:scale-[0.98] transition-all">
                    ✍️ ابدأ التنفيذ من لوحة التحكم الآن
                </a>
                <a href="{{ route('pricing', ['niche' => $niche]) }}"
                   class="bg-slate-800 hover:bg-slate-700 text-white font-bold text-sm sm:text-base px-7 py-4 rounded-2xl border border-slate-700 transition">
                    💳 استعراض الباقات والشحن
                </a>
            @else
                <a href="{{ route('register', ['domain' => $domain, 'niche' => $niche]) }}"
                   class="bg-gradient-to-r from-indigo-600 via-indigo-500 to-cyan-500 hover:from-indigo-500 hover:to-cyan-400 text-white font-black text-sm sm:text-base px-8 py-4 rounded-2xl shadow-xl shadow-indigo-600/30 active:scale-[0.98] transition-all">
                    🚀 ابدأ مجاناً لـ {{ $domain }} (10 نقاط هدية)
                </a>
                <a href="{{ route('pricing', ['niche' => $niche]) }}"
                   class="bg-slate-800 hover:bg-slate-700 text-white font-bold text-sm sm:text-base px-7 py-4 rounded-2xl border border-slate-700 transition">
                    💳 مقارنة الباقات والأسعار
                </a>
            @endauth
        </div>
    </div>
</div>
