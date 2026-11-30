<div class="space-y-6">
    <!-- Top Action Bar -->
    <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-4 sticky top-20 z-40 backdrop-blur-xl bg-slate-900/90 shadow-2xl">
        <div class="flex-1">
            <div class="flex items-center gap-2 mb-1.5">
                <a href="{{ route('dashboard') }}" class="text-xs text-slate-400 hover:text-white transition">← العودة للمشاريع</a>
                <span class="text-slate-600">•</span>
                <span class="text-xs font-bold text-indigo-400">{{ $project->name }}</span>
                @if ($targetKeyword)
                    <span class="text-[11px] bg-indigo-500/10 text-indigo-300 border border-indigo-500/20 px-2.5 py-0.5 rounded-full font-semibold">
                        الكلمة: {{ $targetKeyword }}
                    </span>
                @endif
            </div>
            <input type="text" wire:model.live.debounce.300ms="title" placeholder="اكتب عنوان المقال هنا..."
                class="w-full bg-transparent text-lg sm:text-xl font-black text-white placeholder-slate-600 focus:outline-none">
        </div>

        <!-- Score Gauge & Action Buttons -->
        <div class="flex items-center gap-3">
            <!-- Score Gauge -->
            <div class="flex items-center gap-3 px-4 py-2 rounded-2xl bg-slate-950 border border-slate-800">
                <div class="text-right">
                    <span class="text-[10px] text-slate-400 block font-semibold">سكور الصدارة والـ GEO</span>
                    <span class="text-xs font-bold {{ $score >= 80 ? 'text-emerald-400' : ($score >= 60 ? 'text-amber-400' : 'text-rose-400') }}">
                        {{ $score >= 80 ? 'متصدر ومؤهل' : ($score >= 60 ? 'جيد جداً' : 'يحتاج تحسين') }}
                    </span>
                </div>
                <div class="w-12 h-12 rounded-xl flex items-center justify-center font-black text-lg border {{ $score >= 80 ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30' : ($score >= 60 ? 'bg-amber-500/10 text-amber-400 border-amber-500/30' : 'bg-rose-500/10 text-rose-400 border-rose-500/30') }}">
                    {{ $score }}
                </div>
            </div>

            <!-- AI Generate Button -->
            <button wire:click="generateFullArticle" wire:loading.attr="disabled"
                class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs px-4 py-3 rounded-xl shadow-lg shadow-indigo-600/30 transition flex items-center gap-1.5 whitespace-nowrap">
                <span wire:loading.remove wire:target="generateFullArticle">🤖 توليد بالـ AI</span>
                <span wire:loading wire:target="generateFullArticle">جاري الصياغة الذكية...</span>
            </button>

            <!-- Save Draft Button -->
            <button wire:click="saveArticle" wire:loading.attr="disabled"
                class="bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs px-4 py-3 rounded-xl border border-slate-700 transition whitespace-nowrap">
                💾 حفظ
            </button>

            <!-- WordPress Publish Button -->
            @if ($project->wp_url)
                <button wire:click="publishToWordPress" wire:loading.attr="disabled"
                    class="bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs px-4 py-3 rounded-xl shadow-lg shadow-emerald-600/30 transition flex items-center gap-1.5 whitespace-nowrap">
                    <span wire:loading.remove wire:target="publishToWordPress">🚀 نشر على WordPress</span>
                    <span wire:loading wire:target="publishToWordPress">جاري النشر...</span>
                </button>
            @endif
        </div>
    </div>

    <!-- Flash Messages -->
    @if (session()->has('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-xs font-semibold flex items-center justify-between">
            <span>{{ session('success') }}</span>
            @if ($publishedUrl)
                <a href="{{ $publishedUrl }}" target="_blank" class="underline text-emerald-400 font-bold mr-2">عرض المقال المنشور ↗</a>
            @endif
        </div>
    @endif

    @if (session()->has('error'))
        <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-300 text-xs font-semibold">
            {{ session('error') }}
        </div>
    @endif

    <!-- Main Workspace: Editor on Left, SEO/GEO Diagnostics on Right -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Editor Column (2 Cols) -->
        <div class="lg:col-span-2 space-y-4">
            <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800">
                <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-800 text-xs text-slate-400">
                    <span class="font-bold text-slate-300">محتوى المقال (HTML / محرر متكامل)</span>
                    <span class="font-mono">
                        {{ count(explode(' ', strip_tags($content))) }} كلمة
                    </span>
                </div>

                <textarea wire:model.live.debounce.400ms="content" rows="22" placeholder="اكتب محتوى مقالك هنا، أو اضغط زر «توليد بالـ AI» في الأعلى لكتابة مقال متكامل بضغطة زر..."
                    class="w-full bg-slate-950/80 border border-slate-800/80 rounded-2xl p-5 text-sm text-slate-200 placeholder-slate-600 focus:outline-none focus:border-indigo-500 font-mono leading-relaxed resize-y"></textarea>
            </div>
        </div>

        <!-- SEO & GEO Diagnostics Column (1 Col) -->
        <div class="space-y-6">
            <!-- GEO Diagnostics Card -->
            <div class="p-5 rounded-3xl bg-slate-900 border border-slate-800 space-y-4">
                <h3 class="text-sm font-bold text-white flex items-center gap-2">
                    <span>📡 معايير تصدر جوجل والذكاء الاصطناعي</span>
                </h3>

                <div class="space-y-3">
                    @foreach ($scoreBreakdown as $key => $check)
                        <div class="p-3 rounded-2xl bg-slate-950 border {{ $check['passed'] ? 'border-emerald-500/20' : 'border-slate-800' }} text-xs">
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-bold {{ $check['passed'] ? 'text-emerald-400' : 'text-slate-300' }}">
                                    {{ $check['passed'] ? '✓' : '○' }} {{ $check['title'] }}
                                </span>
                                <span class="font-mono text-[11px] {{ $check['passed'] ? 'text-emerald-400' : 'text-slate-500' }}">
                                    {{ $check['points'] }}/{{ $check['max'] }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-400 leading-normal">{{ $check['advice'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Competitor Keyphrases Checklist -->
            @if (!empty($competitorTerms))
                <div class="p-5 rounded-3xl bg-slate-900 border border-slate-800 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-white">🏷️ مصطلحات المنافسين المتصدرين</h3>
                        <span class="text-xs text-slate-400 font-mono">
                            {{ count($coveredTerms) }}/{{ count($competitorTerms) }} مغطى
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-400 leading-relaxed">
                        الكلمات ذات اللون الأخضر موجودة في مقالك، والرمادية يوصى بتضمينها لتعزيز الشمولية الدلالية:
                    </p>

                    <div class="flex flex-wrap gap-1.5 pt-1">
                        @foreach ($competitorTerms as $term => $cnt)
                            @php $isCovered = in_array($term, $coveredTerms); @endphp
                            <span class="text-xs px-2.5 py-1 rounded-lg border font-medium transition {{ $isCovered ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' : 'bg-slate-950 text-slate-400 border-slate-800' }}">
                                {{ $isCovered ? '✓' : '+' }} {{ $term }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
