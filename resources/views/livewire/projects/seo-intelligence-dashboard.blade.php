<div class="space-y-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-800">
        <div>
            <div class="flex items-center gap-3 mb-2">
                <a href="{{ route('dashboard') }}" class="text-xs text-slate-400 hover:text-white transition">← العودة للمشاريع</a>
                <span class="text-slate-700">|</span>
                <span class="text-xs font-mono text-indigo-400">{{ $project->domain }}</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-white flex items-center gap-2.5">
                <span>🔎</span>
                <span>منظومة ذكاء السيو (SEO Intelligence Suite)</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1">التدقيق التقني، ذكاء الكلمات العربية، وتحليل بنية صفحات المنافسين.</p>
        </div>

        <button wire:click="runTechnicalAudit" wire:loading.attr="disabled"
            class="bg-gradient-to-r from-indigo-600 to-cyan-600 hover:from-indigo-500 hover:to-cyan-500 text-white font-black text-xs sm:text-sm px-5 py-2.5 rounded-xl shadow-lg transition cursor-pointer">
            <span wire:loading.remove wire:target="runTechnicalAudit">🛠️ تشغيل التدقيق التقني للموقع</span>
            <span wire:loading wire:target="runTechnicalAudit">جاري فحص الموقع...</span>
        </button>
    </div>

    @if (session()->has('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-xs sm:text-sm font-bold">{{ session('success') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-300 text-xs sm:text-sm font-bold">{{ session('error') }}</div>
    @endif

    <!-- Tabs -->
    <div class="flex flex-wrap gap-2 border-b border-slate-800 pb-3">
        <button wire:click="setTab('technical')" class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $activeTab === 'technical' ? 'bg-indigo-600 text-white' : 'bg-slate-900 text-slate-400 hover:text-white' }}">
            🛠️ التدقيق التقني
        </button>
        <button wire:click="setTab('keywords')" class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $activeTab === 'keywords' ? 'bg-indigo-600 text-white' : 'bg-slate-900 text-slate-400 hover:text-white' }}">
            🔑 ذكاء الكلمات والعناقيد
        </button>
        <button wire:click="setTab('competitors')" class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $activeTab === 'competitors' ? 'bg-indigo-600 text-white' : 'bg-slate-900 text-slate-400 hover:text-white' }}">
            ⚔️ تحليل المنافسين
        </button>
        @if (!empty(config('services.google.client_id') ?: env('GOOGLE_CLIENT_ID')))
            <button wire:click="setTab('gsc')" class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $activeTab === 'gsc' ? 'bg-indigo-600 text-white' : 'bg-slate-900 text-slate-400 hover:text-white' }}">
                📈 Google Search Console
            </button>
        @endif
    </div>

    @if ($activeTab === 'technical')
        <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800 space-y-5">
            @if ($latestAudit)
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-black text-white">نتيجة آخر فحص تقني: {{ $latestAudit->score }}%</h2>
                        <p class="text-xs text-slate-400">تاريخ الفحص: {{ $latestAudit->audited_at?->format('Y-m-d H:i') }} • HTTP {{ $latestAudit->summary['http_status'] ?? '—' }}</p>
                    </div>
                </div>
                <div class="space-y-3">
                    @forelse ($latestAudit->issues ?? [] as $issue)
                        <div class="p-4 rounded-2xl bg-slate-950 border border-rose-500/30 space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-bold text-white">{{ $issue['title'] }}</span>
                                <span class="text-[11px] px-2 py-0.5 rounded bg-rose-500/15 text-rose-300 font-bold uppercase">{{ $issue['priority'] }}</span>
                            </div>
                            <p class="text-xs text-slate-400">الدليل: {{ $issue['evidence'] }}</p>
                            <p class="text-xs text-emerald-300">الإصلاح: {{ $issue['fix'] }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-emerald-400 font-bold">✓ لم تُرصد مشاكل تقنية حرجة في الصفحة الرئيسية!</p>
                    @endforelse
                </div>
            @else
                <p class="text-sm text-slate-400">اضغط «🛠️ تشغيل التدقيق التقني للموقع» لفحص HTTPS، العناوين، الميتا، Canonical، H1، Schema، والصور.</p>
            @endif
        </div>
    @elseif ($activeTab === 'keywords')
        <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800 space-y-5">
            <div class="flex flex-col sm:flex-row gap-3">
                <input type="text" wire:model="researchKeyword" placeholder="أدخل كلمة مفتاحية لتحليل النية والصعوبة والأسئلة..."
                    class="flex-1 bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-sm text-white">
                <button wire:click="runKeywordIntelligence" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-black cursor-pointer">
                    🔍 تحليل الكلمة
                </button>
            </div>

            @if ($keywordIntel)
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800">
                        <div class="text-xs text-slate-400">نية البحث (Intent)</div>
                        <div class="text-lg font-black text-indigo-300 mt-1">{{ $keywordIntel['intent'] }}</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800">
                        <div class="text-xs text-slate-400">صعوبة المنافسة (KD)</div>
                        <div class="text-lg font-black text-amber-300 mt-1">{{ $keywordIntel['difficulty'] }}/100</div>
                        <p class="text-[11px] text-slate-500 mt-1">{{ $keywordIntel['difficulty_methodology'] }}</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800">
                        <div class="text-xs text-slate-400">درجة الفرصة (Opportunity)</div>
                        <div class="text-lg font-black text-emerald-400 mt-1">{{ $keywordIntel['opportunity_score'] }}/100</div>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 space-y-1.5">
                        <div class="font-black text-white">❓ أسئلة الجمهور المقترحة</div>
                        @foreach ($keywordIntel['questions'] as $q)
                            <div class="text-slate-300">• {{ $q }}</div>
                        @endforeach
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 space-y-1.5">
                        <div class="font-black text-white">🌿 كلمات Long-Tail</div>
                        @foreach ($keywordIntel['long_tail'] as $lt)
                            <div class="text-slate-300">• {{ $lt }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if (!empty($clusters))
                <div class="pt-4 border-t border-slate-800 space-y-2">
                    <h3 class="text-sm font-black text-white">🧩 عناقيد المواضيع (Topic Clusters)</h3>
                    <div class="flex flex-wrap gap-3">
                        @foreach ($clusters as $topic => $items)
                            <div class="p-3 rounded-2xl bg-slate-950 border border-slate-800 text-xs">
                                <div class="font-bold text-indigo-300 mb-1">{{ $topic }} ({{ count($items) }})</div>
                                @foreach ($items as $k)
                                    <div class="text-slate-400">- {{ $k }}</div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @elseif ($activeTab === 'competitors')
        <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800 space-y-5">
            <div class="flex flex-col sm:flex-row gap-3">
                <input type="text" wire:model="researchKeyword" placeholder="أدخل الكلمة لفحص صفحات المنافسين المتصدرة..."
                    class="flex-1 bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-sm text-white">
                <button wire:click="runCompetitorAnalysis" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-black cursor-pointer">
                    ⚔️ فحص صفحات المنافسين
                </button>
            </div>
            @if ($competitorIntel)
                <div class="space-y-3">
                    @foreach ($competitorIntel['competitors'] as $comp)
                        <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                            <div>
                                <div class="font-bold text-white">#{{ $comp['position'] }} — {{ $comp['title'] }}</div>
                                <div class="font-mono text-indigo-300">{{ $comp['domain'] }}</div>
                            </div>
                            <div class="flex items-center gap-3 text-slate-300">
                                <span>H1: {{ $comp['h1_count'] }}</span>
                                <span>H2: {{ $comp['h2_count'] }}</span>
                                <span>كلمات: {{ $comp['word_count'] }}</span>
                                <span>Schema: {{ $comp['has_schema'] ? '✓' : '✕' }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @elseif ($activeTab === 'gsc')
        <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800 space-y-5">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-black text-white">ربط Google Search Console</h2>
                    <p class="text-xs text-slate-400">الحالة: {{ $gscConnection ? 'متصل ('.$gscConnection->site_url.')' : 'غير متصل بعد' }}</p>
                </div>
                <button wire:click="generateGscAuthLink" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-black cursor-pointer">
                    🔗 ربط حساب Google Search Console
                </button>
            </div>
            @if ($gscAuthUrl)
                <a href="{{ $gscAuthUrl }}" target="_blank" class="inline-block text-xs text-cyan-300 underline font-bold">افتح رابط تفويض Google OAuth الآن ↗</a>
            @endif
            @if (!empty($gscOpportunities['recommendations']))
                <div class="space-y-3">
                    @foreach ($gscOpportunities['recommendations'] as $rec)
                        <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 text-xs space-y-1">
                            <div class="font-bold text-white">{{ $rec['problem'] }}</div>
                            <div class="text-slate-400">الدليل: {{ $rec['evidence'] }} • الصفحة: {{ $rec['affected_page'] }}</div>
                            <div class="text-emerald-300">التوصية: {{ $rec['action'] }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>
