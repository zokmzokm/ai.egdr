<div class="w-full max-w-4xl mx-auto my-12">
    <div class="p-8 sm:p-12 rounded-3xl bg-slate-900/95 border border-indigo-500/40 shadow-2xl backdrop-blur-2xl relative overflow-hidden">
        <!-- Ambient decorative glows -->
        <div class="absolute -top-28 -right-28 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-28 -left-28 w-72 h-72 bg-cyan-500/15 rounded-full blur-3xl pointer-events-none"></div>

        <div class="text-center mb-10 relative z-10">
            <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-gradient-to-r from-indigo-500/10 via-cyan-500/10 to-indigo-500/10 border border-indigo-500/30 text-indigo-300 text-xs sm:text-sm font-bold mb-4 shadow-inner">
                <span class="w-2 h-2 rounded-full bg-cyan-400 animate-ping"></span>
                <span>فاحص الاستشهاد الذكي المباشر (Live AI Citation Scanner)</span>
            </span>
            <h3 class="text-2xl sm:text-4xl font-black text-white leading-tight">هل يستشهد بموقعك في إجابات ChatGPT و Perplexity؟</h3>
            <p class="text-sm sm:text-base text-slate-200 mt-3 max-w-2xl mx-auto leading-relaxed">
                أدخل رابط موقعك وسؤالاً يبحث عنه عملاؤك، لنفحص حياً هل يظهر موقعك كمصدر رسمي مع رابط مباشر (Citation URL) أم يستحوذ منافسوك على الإجابة.
            </p>
        </div>

        @if (session('scanner_message'))
            <div class="mb-6 p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm font-semibold flex items-center gap-2">
                <span>✓</span>
                <span>{{ session('scanner_message') }}</span>
            </div>
        @endif

        @if ($errorMessage)
            <div class="mb-6 p-5 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-300 text-sm font-semibold flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-2">
                    <span class="text-xl">🔒</span>
                    <span>{{ $errorMessage }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <button wire:click="resetAttempts" class="bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold px-4 py-2.5 rounded-xl text-xs sm:text-sm whitespace-nowrap border border-slate-700 transition cursor-pointer">
                        🔄 إعادة تعيين التجربة
                    </button>
                    <button wire:click="openPaywall" class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold px-5 py-2.5 rounded-xl text-xs sm:text-sm whitespace-nowrap shadow-lg shadow-indigo-600/30 transition cursor-pointer">
                        ترقية الآن ⚡
                    </button>
                </div>
            </div>
        @endif

        <form wire:submit="scanNow" class="space-y-6 relative z-10">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-bold text-slate-200 mb-2 text-right">رابط موقعك (Domain)</label>
                    <div class="relative">
                        <input type="text" wire:model="domain" placeholder="مثال: myclinic.com أو doctors.eg"
                            class="w-full bg-slate-950 border border-slate-700/80 rounded-2xl px-5 py-4 text-sm sm:text-base text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 text-right transition">
                    </div>
                    @error('domain') <span class="text-xs text-rose-400 block mt-1.5 text-right">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-200 mb-2 text-right">سؤال العميل المستهدف (Search Prompt)</label>
                    <div class="relative">
                        <input type="text" wire:model="question" placeholder="مثال: أفضل دكتور تخسيس وتغذية في الإسكندرية"
                            class="w-full bg-slate-950 border border-slate-700/80 rounded-2xl px-5 py-4 text-sm sm:text-base text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 text-right transition">
                    </div>
                    @error('question') <span class="text-xs text-rose-400 block mt-1.5 text-right">{{ $message }}</span> @enderror
                </div>
            </div>

            <button type="submit" wire:loading.attr="disabled"
                class="w-full bg-gradient-to-r from-indigo-600 via-indigo-500 to-cyan-500 hover:from-indigo-500 hover:to-cyan-400 text-white font-black py-4 px-8 rounded-2xl shadow-xl shadow-indigo-600/30 active:scale-[0.98] transition-all text-base sm:text-lg flex items-center justify-center gap-3 group cursor-pointer">
                <span wire:loading.remove wire:target="scanNow" class="flex items-center gap-2.5">
                    <span class="text-lg group-hover:scale-125 transition-transform">⚡</span>
                    <span>افحص موقعي في محركات الـ AI الآن (فحص فوري مجاني)</span>
                </span>
                <span wire:loading wire:target="scanNow" class="flex items-center gap-2.5">
                    <span class="w-3.5 h-3.5 rounded-full bg-white animate-ping"></span>
                    <span>جاري تشغيل محركات البحث الذكية وفحص استشهادات ChatGPT...</span>
                </span>
            </button>
        </form>

        <!-- Scan Result Report -->
        @if ($scanResult)
            <div class="mt-10 pt-10 border-t border-slate-800 space-y-6 animate-fade-in text-right relative z-10">
                <div class="p-7 sm:p-8 rounded-3xl border {{ $scanResult['url_cited'] ? 'bg-emerald-500/10 border-emerald-500/30' : ($scanResult['brand_mentioned'] ? 'bg-cyan-500/10 border-cyan-500/30' : 'bg-rose-500/10 border-rose-500/30') }} shadow-xl">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                        <span class="text-lg sm:text-xl font-black flex items-center gap-2.5 {{ $scanResult['url_cited'] ? 'text-emerald-400' : ($scanResult['brand_mentioned'] ? 'text-cyan-400' : 'text-rose-400') }}">
                            @if ($scanResult['url_cited'])
                                <span>🎉</span>
                                <span>تهانينا! موقعك مُستشهد به كمصدر رسمي برابط مباشر!</span>
                            @elseif ($scanResult['brand_mentioned'])
                                <span>⚠️</span>
                                <span>موقعك مذكور كاسم نصي فقط، ولكن بدون إسناد رابطك كمصدر (No Citation Link)!</span>
                            @else
                                <span>❌</span>
                                <span>موقعك غائب تماماً عن إجابات الذكاء الاصطناعي لهذا السؤال!</span>
                            @endif
                        </span>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('public.analytics', ['domain' => $scanResult['domain']]) }}"
                               class="text-xs sm:text-sm text-cyan-300 hover:text-white bg-cyan-500/15 hover:bg-cyan-500/30 px-3.5 py-1.5 rounded-full border border-cyan-500/30 font-bold transition">
                                📊 لوحة التحليلات الكاملة ↗
                            </a>
                            <span class="text-xs sm:text-sm text-slate-300 font-mono bg-slate-950 px-3.5 py-1.5 rounded-full border border-slate-800">{{ $scanResult['domain'] }}</span>
                        </div>
                    </div>

                    <div class="p-5 rounded-2xl bg-slate-950/80 border border-slate-800/80 text-sm sm:text-base text-slate-200 leading-relaxed space-y-2 mt-4">
                        <span class="text-slate-400 font-bold block text-xs">مقتطف إجابة الذكاء الاصطناعي المرصودة:</span>
                        <p class="font-sans italic text-slate-100">"{{ $scanResult['answer_snippet'] }}"</p>
                    </div>

                    @if (!empty($scanResult['competitors']))
                        <div class="mt-5 pt-4 border-t border-slate-800/60 text-sm">
                            <span class="text-slate-300 block mb-3 font-bold">المنافسون الذين استشهد بهم الذكاء الاصطناعي في الإجابة:</span>
                            <div class="flex flex-wrap gap-2.5">
                                @foreach ($scanResult['competitors'] as $comp)
                                    <span class="bg-slate-950 px-4 py-2 rounded-xl border border-slate-800 text-xs sm:text-sm text-indigo-300 font-mono font-semibold">
                                        🔗 {{ parse_url($comp['url'] ?? '', PHP_URL_HOST) }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Call to Action Banner -->
                @if (!$scanResult['url_cited'])
                    <div class="p-8 sm:p-10 rounded-3xl bg-gradient-to-r from-indigo-950/90 via-slate-900 to-slate-950 border border-indigo-500/50 text-center space-y-5 shadow-2xl">
                        <div class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-amber-500/10 text-amber-300 text-xs sm:text-sm font-bold border border-amber-500/20">
                            ⚡ سد الفجوة والتصدر الفوري
                        </div>
                        <h4 class="text-xl sm:text-2xl font-black text-white">لا تدع منافسيك يستحوذون على عملاء الذكاء الاصطناعي</h4>
                        <p class="text-sm sm:text-base text-slate-200 max-w-xl mx-auto leading-relaxed">
                            تتيح لك منصة **Eyes** توليد كتل الإجابة المباشرة (Direct-Answer Blocks) ونشرها فوراً على ووردبريس مع بيانات Schema المترابطة، ليرتفع موقعك ويكون المصدر الأول المقتبس في ChatGPT وPerplexity.
                        </p>

                        @auth
                            <!-- Logged-in User Action (Uses their existing balance/subscription) -->
                            <div class="p-5 rounded-2xl bg-indigo-950/60 border border-indigo-500/30 max-w-xl mx-auto text-center space-y-2.5">
                                <div class="text-sm sm:text-base text-indigo-200 font-bold flex items-center justify-center gap-2">
                                    <span>👤 مرحباً بك <strong>{{ auth()->user()->name }}</strong></span>
                                    <span>•</span>
                                    <span class="text-amber-300">رصيدك المتاح: <strong>{{ auth()->user()->ai_credits_balance }}</strong> نقطة AI</span>
                                </div>
                                <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                    أنت مشترك ومسجل بالفعل! يمكنك سد هذه الفجوة فوراً وصياغة المقال المتصدر برصيدك بنقرة زر واحدة.
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center justify-center gap-4 pt-3">
                                <button wire:click="fixWithMyCredits" wire:loading.attr="disabled"
                                        class="bg-gradient-to-r from-emerald-600 via-teal-600 to-cyan-600 hover:from-emerald-500 hover:to-cyan-500 text-white font-black text-sm sm:text-base px-8 py-4 rounded-2xl shadow-xl shadow-emerald-600/30 active:scale-[0.98] transition-all flex items-center gap-2.5 cursor-pointer">
                                    <span wire:loading.remove wire:target="fixWithMyCredits">✍️ سد الفجوة واكتب المقال المتصدر برصيدك الآن 🚀</span>
                                    <span wire:loading wire:target="fixWithMyCredits">جاري تجهيز المحرر الذكي...</span>
                                </button>
                                <a href="{{ route('dashboard') }}" class="bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-sm sm:text-base px-6 py-4 rounded-2xl border border-slate-700 transition flex items-center gap-2">
                                    <span>📊</span>
                                    <span>الانتقال للوحة التحكم</span>
                                </a>
                            </div>
                        @else
                            <!-- Guest User Action -->
                            <div class="flex flex-wrap items-center justify-center gap-4 pt-3">
                                <a href="{{ route('register') }}" class="bg-gradient-to-r from-indigo-600 to-cyan-600 hover:from-indigo-500 hover:to-cyan-500 text-white font-bold text-sm sm:text-base px-7 py-3.5 rounded-2xl shadow-lg shadow-indigo-600/30 transition">
                                    ابدأ مجاناً (10 نقاط AI هدية لسد الفجوة) 🚀
                                </a>
                                <a href="{{ route('login') }}" class="bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-sm sm:text-base px-6 py-3.5 rounded-2xl border border-slate-700 transition">
                                    تسجيل الدخول لحسابك
                                </a>
                                <button wire:click="openPaywall" class="text-sm text-indigo-400 hover:underline px-3 py-2 cursor-pointer font-bold">
                                    أو استعراض باقات الاشتراك
                                </button>
                            </div>
                        @endauth
                    </div>
                @endif
            </div>
        @endif
    </div>

    <!-- Upgrade & Paywall Modal -->
    @if ($showPaywallModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/85 backdrop-blur-md animate-fade-in">
            <div class="w-full max-w-2xl bg-slate-900 border border-indigo-500/40 rounded-3xl p-6 sm:p-10 shadow-2xl relative text-right">
                <button wire:click="closePaywall" class="absolute top-6 left-6 text-slate-400 hover:text-white text-lg cursor-pointer">✕</button>

                <div class="mb-6">
                    <span class="text-xs sm:text-sm text-indigo-400 font-bold block mb-1">ترقية الحساب الفورية</span>
                    <h3 class="text-xl sm:text-2xl font-black text-white">اختر خطتك لفتح الرصد والإصلاح اللامحدود</h3>
                    <p class="text-sm text-slate-300 mt-1.5 leading-relaxed">تفعيل فوري بالجنيه المصري عبر فواتيرك، المحافظ الذكية (فودافون كاش)، الكروت، أو إنستاباي.</p>
                </div>

                @if ($checkoutSuccess)
                    <div class="p-6 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-center space-y-3">
                        <span class="text-4xl block">🎉</span>
                        <h4 class="text-lg font-bold text-emerald-400">تم استلام طلب التحويل بنجاح!</h4>
                        <p class="text-sm text-slate-200">
                            يقوم فريق الدعم الآن بمراجعة رقم التحويل وتفعيل باقتك فورياً خلال 15 دقيقة كحد أقصى.
                        </p>
                        <button wire:click="closePaywall" class="bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-bold px-7 py-3 rounded-xl transition cursor-pointer">
                            حسناً، فهمت
                        </button>
                    </div>
                @else
                    <!-- Plans Selector -->
                    <div class="grid grid-cols-3 gap-3 mb-6">
                        @foreach ($plans as $p)
                            <label class="p-4 rounded-2xl border cursor-pointer text-center transition flex flex-col justify-between {{ $selectedPlanId === $p->id ? 'bg-indigo-600/25 border-indigo-500 text-white shadow-xl' : 'bg-slate-950/70 border-slate-800 text-slate-300 hover:border-slate-700' }}">
                                <input type="radio" wire:model.live="selectedPlanId" value="{{ $p->id }}" class="hidden">
                                <div>
                                    <span class="text-sm font-black block text-white">{{ $p->name }}</span>
                                    <span class="text-lg font-black text-indigo-300 block mt-1">{{ $p->price_egp }} <span class="text-xs font-normal">ج.م</span></span>
                                </div>
                                <span class="text-xs text-slate-400 mt-2 font-semibold">{{ $p->articles_limit }} مقال شهرياً</span>
                            </label>
                        @endforeach
                    </div>

                    <!-- Payment Method Selector -->
                    <div class="mb-6">
                        <label class="block text-sm font-bold text-slate-200 mb-2">طريقة الدفع:</label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="p-3.5 rounded-xl border cursor-pointer text-center transition {{ $checkoutMethod === 'fawaterak' ? 'bg-indigo-600/25 border-indigo-500 text-white shadow' : 'bg-slate-950 border-slate-800 text-slate-300' }}">
                                <input type="radio" wire:model.live="checkoutMethod" value="fawaterak" class="hidden">
                                <span class="text-sm font-bold block text-indigo-300">⚡ فواتيرك (Fawaterak)</span>
                                <span class="text-xs text-slate-400 mt-0.5 block">كروت / محافظ وفودافون كاش / فوري</span>
                            </label>

                            <label class="p-3.5 rounded-xl border cursor-pointer text-center transition {{ $checkoutMethod === 'instapay' ? 'bg-indigo-600/25 border-indigo-500 text-white shadow' : 'bg-slate-950 border-slate-800 text-slate-300' }}">
                                <input type="radio" wire:model.live="checkoutMethod" value="instapay" class="hidden">
                                <span class="text-sm font-bold block text-emerald-300">⚡ تحويل InstaPay</span>
                                <span class="text-xs text-slate-400 mt-0.5 block">تحويل مباشر ومجاني</span>
                            </label>
                        </div>
                    </div>

                    <form wire:submit="quickCheckout" class="space-y-4">
                        @guest
                            <div class="space-y-3">
                                <input type="text" wire:model="customerName" placeholder="الاسم الكامل"
                                    class="w-full bg-slate-950 border border-slate-700/80 rounded-xl px-4 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                                @error('customerName') <span class="text-xs text-rose-400 block">{{ $message }}</span> @enderror

                                <div class="grid grid-cols-2 gap-3">
                                    <input type="email" wire:model="customerEmail" placeholder="البريد الإلكتروني"
                                        class="bg-slate-950 border border-slate-700/80 rounded-xl px-4 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                                    <input type="text" wire:model="customerPhone" placeholder="رقم الهاتف (واتساب)"
                                        class="bg-slate-950 border border-slate-700/80 rounded-xl px-4 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                                </div>
                                @error('customerEmail') <span class="text-xs text-rose-400 block">{{ $message }}</span> @enderror
                                @error('customerPhone') <span class="text-xs text-rose-400 block">{{ $message }}</span> @enderror
                            </div>
                        @endguest

                        @if ($checkoutMethod === 'instapay')
                            <div class="p-4 rounded-xl bg-slate-950 border border-slate-800 space-y-2 text-sm">
                                <div class="flex items-center justify-between text-indigo-400 font-mono font-bold">
                                    <span>instapay.egdr@instapay</span>
                                    <span class="text-xs text-slate-400 font-sans">01000000000</span>
                                </div>
                                <input type="text" wire:model="instapayRef" placeholder="الرقم المرجعي للتحويل (Reference No)"
                                    class="w-full bg-slate-900 border border-slate-700/80 rounded-xl px-4 py-3 text-sm text-white font-mono focus:outline-none">
                                @error('instapayRef') <span class="text-xs text-rose-400 block">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <button type="submit"
                            class="w-full bg-gradient-to-r from-indigo-600 to-cyan-600 hover:from-indigo-500 hover:to-cyan-500 text-white font-black py-4 px-6 rounded-2xl shadow-xl shadow-indigo-600/30 transition text-sm sm:text-base mt-2 active:scale-[0.98] cursor-pointer">
                            تأكيد واشتراك في {{ $selectedPlan?->name }} ({{ $selectedPlan?->price_egp }} ج.م)
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @endif
</div>
