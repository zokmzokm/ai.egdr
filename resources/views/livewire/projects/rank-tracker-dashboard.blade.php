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
                <span>📊</span>
                <span>تتبّع الترتيب اليومي (Rank Tracker)</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1">راقب ترتيب موقعك في نتائج Google وAI Overviews وقارن الصعود والهبوط عبر الزمن.</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('projects.geo', ['project' => $project->id]) }}"
                class="bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-xs sm:text-sm px-4 py-2.5 rounded-xl border border-slate-700 transition">
                📡 رصد الـ GEO
            </a>
            <button wire:click="checkAll" wire:loading.attr="disabled"
                class="bg-gradient-to-r from-indigo-600 to-cyan-600 hover:from-indigo-500 hover:to-cyan-500 text-white font-black text-xs sm:text-sm px-5 py-2.5 rounded-xl shadow-lg shadow-indigo-600/30 transition cursor-pointer active:scale-95">
                <span wire:loading.remove wire:target="checkAll">🔄 تحديث ترتيب كل الكلمات</span>
                <span wire:loading wire:target="checkAll">جاري فحص Google...</span>
            </button>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-xs sm:text-sm font-bold">
            {{ session('success') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-300 text-xs sm:text-sm font-bold">
            {{ session('error') }}
        </div>
    @endif

    @if ($summary['is_synthetic'])
        <div class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-200 text-xs sm:text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <span class="font-black">تنبيه:</span>
                <span>النتائج المعروضة حالياً تجريبية لعدم تفعيل مفتاح SERP حقيقي (Serper.dev أو DataForSEO) في بوابات النظام.</span>
            </div>
            @if (auth()->user()?->is_admin)
                <a href="{{ route('admin.gateways') }}" class="px-3.5 py-1.5 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 text-amber-200 font-bold text-xs border border-amber-500/30 whitespace-nowrap">
                    إضافة مفتاح SERP الآن ←
                </a>
            @endif
        </div>
    @endif

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="p-5 rounded-2xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400 font-semibold">متوسط الترتيب</div>
            <div class="text-2xl font-black text-white mt-2">
                {{ $summary['avg_position'] !== null ? '#'.$summary['avg_position'] : '—' }}
            </div>
        </div>
        <div class="p-5 rounded-2xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400 font-semibold">أول 3 نتائج (Top 3)</div>
            <div class="text-2xl font-black text-emerald-400 mt-2">{{ $summary['top_3'] }}</div>
        </div>
        <div class="p-5 rounded-2xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400 font-semibold">الصفحة الأولى (Top 10)</div>
            <div class="text-2xl font-black text-indigo-400 mt-2">{{ $summary['top_10'] }}</div>
        </div>
        <div class="p-5 rounded-2xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400 font-semibold">صعود / هبوط</div>
            <div class="text-2xl font-black mt-2 flex items-center gap-3">
                <span class="text-emerald-400">▲ {{ $summary['improved'] }}</span>
                <span class="text-rose-400">▼ {{ $summary['dropped'] }}</span>
            </div>
        </div>
        <div class="p-5 rounded-2xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400 font-semibold">اقتباس AI Overview</div>
            <div class="text-2xl font-black text-cyan-400 mt-2">{{ $summary['ai_cited'] }}</div>
        </div>
    </div>

    <!-- Biggest Movers -->
    @if (!empty($summary['biggest_gainers']) || !empty($summary['biggest_losers']))
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="p-5 rounded-2xl bg-slate-900 border border-emerald-500/20">
                <h2 class="text-sm font-black text-emerald-400 mb-3">🚀 أكبر الكلمات صعوداً</h2>
                @if (empty($summary['biggest_gainers']))
                    <p class="text-xs text-slate-500">لا توجد تغيرات صاعدة مسجلة بعد.</p>
                @else
                    <div class="space-y-2">
                        @foreach ($summary['biggest_gainers'] as $item)
                            <div class="flex items-center justify-between text-xs bg-slate-950/70 px-3 py-2 rounded-xl border border-slate-800">
                                <span class="font-bold text-slate-200">{{ $item['keyword'] }}</span>
                                <span class="font-mono text-emerald-400 font-black">#{{ $item['position'] }} (▲ +{{ $item['delta'] }})</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="p-5 rounded-2xl bg-slate-900 border border-rose-500/20">
                <h2 class="text-sm font-black text-rose-400 mb-3">⚠️ كلمات تحتاج تدخلاً (هبوط)</h2>
                @if (empty($summary['biggest_losers']))
                    <p class="text-xs text-slate-500">لا توجد تراجعات مسجلة.</p>
                @else
                    <div class="space-y-2">
                        @foreach ($summary['biggest_losers'] as $item)
                            <div class="flex items-center justify-between text-xs bg-slate-950/70 px-3 py-2 rounded-xl border border-slate-800">
                                <span class="font-bold text-slate-200">{{ $item['keyword'] }}</span>
                                <span class="font-mono text-rose-400 font-black">#{{ $item['position'] }} (▼ {{ $item['delta'] }})</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- Keywords Rank Table -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl overflow-hidden">
        <div class="p-5 border-b border-slate-800 flex items-center justify-between">
            <h2 class="text-base font-black text-white">جدول ترتيب الكلمات المفتاحية ({{ $project->keywords->count() }})</h2>
            <span class="text-xs text-slate-400">اضغط على أي كلمة لعرض سجلها التاريخي</span>
        </div>

        @if ($project->keywords->isEmpty())
            <div class="p-10 text-center text-sm text-slate-400">
                لا توجد كلمات مفتاحية لهذا المشروع. أضف كلماتك من <a href="{{ route('dashboard') }}" class="text-indigo-400 underline">لوحة المشاريع</a>.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-right text-xs sm:text-sm">
                    <thead class="bg-slate-950 text-slate-400 text-xs">
                        <tr>
                            <th class="py-3.5 px-4 font-bold">الكلمة المفتاحية</th>
                            <th class="py-3.5 px-4 font-bold">الترتيب الحالي</th>
                            <th class="py-3.5 px-4 font-bold">السابق</th>
                            <th class="py-3.5 px-4 font-bold">التغيّر</th>
                            <th class="py-3.5 px-4 font-bold">AI Overview</th>
                            <th class="py-3.5 px-4 font-bold">الرابط المتصدر</th>
                            <th class="py-3.5 px-4 font-bold">الإجراء الفعلي</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @foreach ($project->keywords as $kw)
                            @php
                                $snap = $kw->latestRankSnapshot;
                            @endphp
                            <tr class="hover:bg-slate-800/40 transition {{ $selectedKeyword?->id === $kw->id ? 'bg-indigo-500/5' : '' }}">
                                <td class="py-3.5 px-4">
                                    <button type="button" wire:click="selectKeyword({{ $kw->id }})" class="font-bold text-white hover:text-indigo-400 text-right cursor-pointer">
                                        {{ $kw->keyword }}
                                    </button>
                                </td>
                                <td class="py-3.5 px-4 font-mono font-black">
                                    @if ($snap && $snap->position)
                                        <span class="px-2.5 py-1 rounded-lg {{ $snap->position <= 3 ? 'bg-emerald-500/15 text-emerald-300' : ($snap->position <= 10 ? 'bg-indigo-500/15 text-indigo-300' : 'bg-slate-800 text-slate-300') }}">
                                            #{{ $snap->position }}
                                        </span>
                                    @elseif ($snap)
                                        <span class="text-slate-500">خارج Top 20</span>
                                    @else
                                        <span class="text-slate-600">لم يُفحص</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 font-mono text-slate-400">
                                    {{ $snap && $snap->previous_position ? '#'.$snap->previous_position : '—' }}
                                </td>
                                <td class="py-3.5 px-4 font-mono font-bold">
                                    @if ($snap && $snap->delta > 0)
                                        <span class="text-emerald-400">▲ +{{ $snap->delta }}</span>
                                    @elseif ($snap && $snap->delta < 0)
                                        <span class="text-rose-400">▼ {{ $snap->delta }}</span>
                                    @else
                                        <span class="text-slate-500">• 0</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4">
                                    @if ($snap && $snap->ai_overview_cited)
                                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-cyan-500/15 text-cyan-300 border border-cyan-500/30">مُقتبس ✓</span>
                                    @else
                                        <span class="text-xs text-slate-500">—</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 max-w-[220px] truncate font-mono text-xs text-slate-400">
                                    @if ($snap && $snap->ranking_url)
                                        <a href="{{ $snap->ranking_url }}" target="_blank" class="hover:text-indigo-300 underline">{{ $snap->ranking_url }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-2">
                                        <button type="button" wire:click="checkKeyword({{ $kw->id }})" wire:loading.attr="disabled"
                                            class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold border border-slate-700 transition cursor-pointer">
                                            <span wire:loading.remove wire:target="checkKeyword({{ $kw->id }})">🔍 فحص</span>
                                            <span wire:loading wire:target="checkKeyword({{ $kw->id }})">...</span>
                                        </button>
                                        <a href="{{ route('articles.create', ['project' => $project->id, 'keywordId' => $kw->id]) }}"
                                            class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold transition whitespace-nowrap">
                                            ✍️ تحسين / مقال
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Historical Snapshots for Selected Keyword -->
    @if ($selectedKeyword)
        <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800">
            <h3 class="text-base font-black text-white mb-4">
                🕒 السجل التاريخي للكلمة: <span class="text-indigo-400">{{ $selectedKeyword->keyword }}</span>
            </h3>
            @if ($history->isEmpty())
                <p class="text-xs text-slate-500">لم تُسجل لقطات لهذه الكلمة بعد. اضغط «🔍 فحص» لبدء التسجيل.</p>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($history as $item)
                        <div class="p-3.5 rounded-2xl bg-slate-950 border border-slate-800 flex items-center justify-between text-xs">
                            <div>
                                <div class="font-mono font-black text-white">
                                    {{ $item->position ? '#'.$item->position : 'خارج Top 20' }}
                                    @if ($item->delta > 0)
                                        <span class="text-emerald-400 mr-1">(▲ +{{ $item->delta }})</span>
                                    @elseif ($item->delta < 0)
                                        <span class="text-rose-400 mr-1">(▼ {{ $item->delta }})</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-500 mt-1">{{ $item->checked_at?->format('Y-m-d H:i') }} • {{ $item->source }}</div>
                            </div>
                            @if ($item->ai_overview_cited)
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-cyan-500/15 text-cyan-300">AI ✓</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>
