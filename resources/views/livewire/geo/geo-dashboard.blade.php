<div class="space-y-8">
    <!-- Top Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-800">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <a href="{{ route('dashboard') }}" class="text-xs text-slate-400 hover:text-white transition">← العودة للمشاريع</a>
                <span class="text-slate-600">•</span>
                <span class="text-xs font-bold text-indigo-400">{{ $project->name }}</span>
            </div>
            <h1 class="text-2xl font-black text-white">رصد محركات الذكاء الاصطناعي (GEO) & الدايرة المقفولة</h1>
            <p class="text-xs text-slate-400 mt-1">هل يرشح ChatGPT وPerplexity وGemini موقعك كمصدر موثوق؟ راقب الاستشهاد وأصلح الفجوات تلقائياً.</p>
        </div>
    </div>

    <!-- Flash Alerts -->
    @if (session()->has('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif

    @if (session()->has('info'))
        <div class="p-4 rounded-2xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-300 text-xs font-semibold">
            {{ session('info') }}
        </div>
    @endif

    <!-- Stats Row -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- Citation Rate -->
        <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-slate-400 block mb-1">نسبة الاستشهاد بالرابط (Citation Rate)</span>
                <div class="text-3xl font-black {{ $citationRate >= 50 ? 'text-emerald-400' : 'text-amber-400' }}">
                    {{ $citationRate }}%
                </div>
                <span class="text-[11px] text-slate-500 mt-1 block">في محركات ChatGPT وPerplexity وGemini</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-2xl">
                🎯
            </div>
        </div>

        <!-- Total Prompts -->
        <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-slate-400 block mb-1">الأسئلة المرصودة</span>
                <div class="text-3xl font-black text-white">
                    {{ $totalPrompts }}
                </div>
                <span class="text-[11px] text-slate-500 mt-1 block">تُفحص دورياً لاكتشاف أي تراجع</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center text-2xl">
                📡
            </div>
        </div>

        <!-- Closed Loop Fixes -->
        <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-slate-400 block mb-1">حالات الإصلاح التلقائي (الدايرة المقفولة)</span>
                <div class="text-3xl font-black text-cyan-400">
                    {{ $fixes->count() }}
                </div>
                <span class="text-[11px] text-slate-500 mt-1 block">توليد إجابات مباشرة وسد الفجوات</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-cyan-500/10 border border-cyan-500/20 flex items-center justify-center text-2xl">
                🔄
            </div>
        </div>
    </div>

    <!-- Add Tracking Prompt Card -->
    <div class="p-6 rounded-3xl bg-slate-900/90 border border-slate-800">
        <h2 class="text-sm font-bold text-white mb-2">➕ إضافة سؤال لرصده في محركات الذكاء الاصطناعي</h2>
        <p class="text-xs text-slate-400 mb-4">اكتب السؤال بنفس الصيغة التي يسألها عملاؤك لـ ChatGPT (مثال: "ما هي أفضل عيادة تخسيس في القاهرة؟").</p>

        <form wire:submit="addPrompt" class="flex flex-col sm:flex-row gap-3">
            <input type="text" wire:model="newQuestion" placeholder="اكتب سؤال البحث هنا..."
                class="flex-1 bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500">

            <select wire:model="frequency" class="bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-xs text-white focus:outline-none">
                <option value="daily">رصد يومي (Daily)</option>
                <option value="weekly">رصد أسبوعي (Weekly)</option>
            </select>

            <button type="submit"
                class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs px-6 py-3 rounded-xl shadow-lg shadow-indigo-600/30 transition whitespace-nowrap">
                بدء الرصد الآن
            </button>
        </form>
        @error('newQuestion') <span class="text-xs text-rose-400 block mt-2">{{ $message }}</span> @enderror
    </div>

    <!-- Prompts List -->
    <div class="space-y-4">
        <h2 class="text-base font-bold text-white flex items-center gap-2">
            <span>الأسئلة المرصودة وحالة الاستشهاد</span>
            <span class="text-xs font-normal text-slate-500">({{ $prompts->count() }})</span>
        </h2>

        @if ($prompts->isEmpty())
            <div class="p-8 rounded-3xl bg-slate-900/50 border border-dashed border-slate-800 text-center text-xs text-slate-500">
                لم تقم بإضافة أي أسئلة رصد حتى الآن. أضف سؤالك الأول بالأعلى ليبدأ الرصد الفوري!
            </div>
        @else
            <div class="space-y-3">
                @foreach ($prompts as $p)
                    @php $latest = $p->latestRun; @endphp
                    <div class="p-5 rounded-2xl bg-slate-900 border border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-bold text-white">{{ $p->question }}</span>
                                @if ($latest)
                                    @if ($latest->url_cited)
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                            ✓ مستشهَد برابطك (Cited)
                                        </span>
                                    @elseif ($latest->brand_mentioned)
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-cyan-500/10 text-cyan-400 border border-cyan-500/20">
                                            مذكور كنص (Mentioned)
                                        </span>
                                    @else
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-rose-500/10 text-rose-400 border border-rose-500/20">
                                            ✕ غير مذكور (فجوة ظهور)
                                        </span>
                                    @endif
                                @else
                                    <span class="text-[10px] bg-slate-800 text-slate-400 px-2 py-0.5 rounded-md">قيد الانتظار</span>
                                @endif
                            </div>

                            @if ($latest && !empty($latest->competitors))
                                <div class="text-xs text-slate-400">
                                    <span class="text-slate-500">المنافسون المقتبسون:</span>
                                    @foreach (array_slice($latest->competitors, 0, 3) as $comp)
                                        <span class="bg-slate-950 px-2 py-0.5 rounded border border-slate-800 text-[11px] mr-1">{{ parse_url($comp['url'] ?? '', PHP_URL_HOST) }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center gap-3">
                            <span class="text-[11px] text-slate-500 font-mono">
                                {{ $latest ? $latest->run_at->diffForHumans() : '' }}
                            </span>
                            <button wire:click="runPromptNow({{ $p->id }})" wire:loading.attr="disabled"
                                class="text-xs bg-slate-800 hover:bg-slate-700 text-white font-bold px-3 py-1.5 rounded-xl border border-slate-700 transition flex items-center gap-1.5 whitespace-nowrap">
                                <span wire:loading.remove wire:target="runPromptNow({{ $p->id }})">⚡ فحص فوري</span>
                                <span wire:loading wire:target="runPromptNow({{ $p->id }})">جاري الفحص...</span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Closed-Loop Fixes Panel -->
    @if ($fixes->isNotEmpty())
        <div class="pt-6 border-t border-slate-800 space-y-4">
            <h2 class="text-base font-bold text-white flex items-center gap-2">
                <span>🔄 الدايرة المقفولة: حالات الإصلاح التلقائي وسد الفجوات</span>
                <span class="text-xs font-normal text-slate-500">({{ $fixes->count() }})</span>
            </h2>

            <div class="space-y-4">
                @foreach ($fixes as $fix)
                    <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-800">
                            <div>
                                <span class="text-xs text-slate-500">السؤال المستهدف:</span>
                                <span class="text-sm font-bold text-white block">{{ $fix->promptRun?->prompt?->question }}</span>
                            </div>
                            <span class="text-xs px-2.5 py-1 rounded-full font-bold w-fit
                                {{ $fix->status === 'closed' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' :
                                   ($fix->status === 'published' ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/20' :
                                   'bg-amber-500/10 text-amber-400 border border-amber-500/20') }}">
                                حالة الدورة: {{ $fix->status }}
                            </span>
                        </div>

                        <!-- Fix Content Preview -->
                        <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800/80 text-xs text-slate-300 leading-relaxed font-mono">
                            <span class="text-[10px] text-indigo-400 font-bold block mb-1">⚡ كتلة الإجابة المباشرة المولدة للظهور (Direct Answer Fix):</span>
                            {!! $fix->fix_content['direct_answer_html'] ?? '' !!}
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex items-center justify-end gap-3 pt-2">
                            @if ($fix->status === 'generated')
                                <button wire:click="publishFixNow({{ $fix->id }})" wire:loading.attr="disabled"
                                    class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs px-4 py-2 rounded-xl transition">
                                    🚀 تطبيق ونشر التعديل على WordPress
                                </button>
                            @elseif ($fix->status === 'published' || $fix->status === 'retested')
                                <button wire:click="retestFixNow({{ $fix->id }})" wire:loading.attr="disabled"
                                    class="bg-cyan-600 hover:bg-cyan-500 text-white font-bold text-xs px-4 py-2 rounded-xl transition">
                                    🔄 إعادة فحص الاستشهاد (Retest Loop)
                                </button>
                            @else
                                <span class="text-xs text-emerald-400 font-bold flex items-center gap-1">
                                    <span>✓ اكتملت الدورة بنجاح وحُسم الاستشهاد لموقعك</span>
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
