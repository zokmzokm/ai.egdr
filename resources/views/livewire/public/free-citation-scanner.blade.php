<div class="w-full max-w-3xl mx-auto my-8">
    <div class="p-6 sm:p-8 rounded-3xl bg-slate-900/90 border border-indigo-500/30 shadow-2xl backdrop-blur-xl relative overflow-hidden">
        <div class="absolute -top-24 -right-24 w-48 h-48 bg-indigo-500/10 rounded-full blur-2xl"></div>

        <div class="text-center mb-6">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 text-xs font-bold mb-2">
                <span>🧲 أداة الفحص السريعة المجانية</span>
            </span>
            <h3 class="text-xl sm:text-2xl font-black text-white">هل يستشهد ChatGPT ومحركات الـ AI بموقعك؟</h3>
            <p class="text-xs sm:text-sm text-slate-400 mt-1">اكتب رابط موقعك وسؤالاً يبحث عنه عملاؤك، واكتشف النتيجة لحظياً.</p>
        </div>

        @if ($errorMessage)
            <div class="mb-4 p-4 rounded-2xl bg-amber-500/10 border border-amber-500/20 text-amber-300 text-xs font-semibold text-center">
                {{ $errorMessage }}
            </div>
        @endif

        <form wire:submit="scanNow" class="space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1 text-right">رابط موقعك (Domain)</label>
                    <input type="text" wire:model="domain" placeholder="مثال: myclinic.com أو el-dokki.net"
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500 text-right">
                    @error('domain') <span class="text-[11px] text-rose-400 block mt-1 text-right">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1 text-right">السؤال المستهدف (Question)</label>
                    <input type="text" wire:model="question" placeholder="مثال: أفضل عيادة تخسيس في القاهرة"
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500 text-right">
                    @error('question') <span class="text-[11px] text-rose-400 block mt-1 text-right">{{ $message }}</span> @enderror
                </div>
            </div>

            <button type="submit" wire:loading.attr="disabled"
                class="w-full bg-gradient-to-r from-indigo-600 via-indigo-500 to-cyan-500 hover:from-indigo-500 hover:to-cyan-400 text-white font-black py-3.5 px-6 rounded-xl shadow-lg shadow-indigo-600/30 transition text-sm flex items-center justify-center gap-2">
                <span wire:loading.remove wire:target="scanNow">⚡ افحص ظهوري في محركات الـ AI مجاناً</span>
                <span wire:loading wire:target="scanNow" class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-white animate-ping"></span>
                    <span>جاري سؤال نماذج الذكاء الاصطناعي وتحليل الاستشهاد...</span>
                </span>
            </button>
        </form>

        <!-- Scan Result Report -->
        @if ($scanResult)
            <div class="mt-8 pt-6 border-t border-slate-800 space-y-4 animate-fade-in text-right">
                <div class="p-5 rounded-2xl border {{ $scanResult['url_cited'] ? 'bg-emerald-500/10 border-emerald-500/30' : ($scanResult['brand_mentioned'] ? 'bg-cyan-500/10 border-cyan-500/30' : 'bg-rose-500/10 border-rose-500/30') }}">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-black {{ $scanResult['url_cited'] ? 'text-emerald-400' : ($scanResult['brand_mentioned'] ? 'text-cyan-400' : 'text-rose-400') }}">
                            @if ($scanResult['url_cited'])
                                🎉 ممتاز! موقعك مستشهد به كمصدر رسمي برابط مباشر
                            @elseif ($scanResult['brand_mentioned'])
                                ⚠️ موقعك مذكور كنص فقط بدون وضع رابطك كمصدر (Citation)
                            @else
                                ❌ موقعك غائب تماماً عن إجابات الذكاء الاصطناعي لهذا السؤال!
                            @endif
                        </span>
                        <span class="text-[10px] text-slate-400 font-mono">{{ $scanResult['domain'] }}</span>
                    </div>

                    @if (!empty($scanResult['competitors']))
                        <div class="mt-3 pt-3 border-t border-slate-800/60 text-xs">
                            <span class="text-slate-400 block mb-1.5 font-bold">المنافسون الذين استشهد بهم الذكاء الاصطناعي بدلاً منك:</span>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($scanResult['competitors'] as $comp)
                                    <span class="bg-slate-950 px-2.5 py-1 rounded-lg border border-slate-800 text-[11px] text-slate-300 font-mono">
                                        {{ parse_url($comp['url'] ?? '', PHP_URL_HOST) }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Conversion Call To Action -->
                @if (!$scanResult['url_cited'])
                    <div class="p-6 rounded-2xl bg-gradient-to-r from-indigo-950/80 via-slate-950 to-slate-950 border border-indigo-500/40 text-center space-y-3">
                        <h4 class="text-base font-bold text-white">لا تدع منافسيك يستحوذون على عملاء الذكاء الاصطناعي</h4>
                        <p class="text-xs text-slate-300 max-w-lg mx-auto leading-relaxed">
                            تتيح لك منصة **Eyes** توليد كتل الإجابة المباشرة ونشرها بضغطة واحدة على ووردبريس، لسد هذه الفجوة وجعل موقعك المصدر الأول المقتبس في ChatGPT وPerplexity.
                        </p>
                        <a href="{{ route('register') }}" class="inline-block bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs px-6 py-3 rounded-xl shadow-lg shadow-indigo-600/30 transition">
                            ابدأ الآن واكسب صدارة الـ AI مجاناً 🚀
                        </a>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
