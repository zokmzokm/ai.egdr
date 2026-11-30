<div class="space-y-12 py-8">
    <!-- Header -->
    <div class="text-center max-w-3xl mx-auto space-y-4">
        <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 text-xs sm:text-sm font-bold">
            💰 دفع محلي بالجنيه المصري بدون كروت دولارية
        </span>
        <h1 class="text-3xl sm:text-5xl font-black text-white leading-tight">اختر مجالك والخطة المناسبة لنمو موقعك</h1>
        <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
            من المقال الفردي وحتى إدارة عشرات المواقع للشركات والوكالات. حدد مجالك أولاً لنخصص لك قواعد الـ SEO والـ Schema والـ GEO.
        </p>
    </div>

    <!-- Step 1: Choose Your Niche Before Subscribing -->
    <div class="max-w-5xl mx-auto p-6 sm:p-8 rounded-3xl bg-slate-900/90 border border-indigo-500/40 shadow-2xl space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <span class="text-xs sm:text-sm font-extrabold text-indigo-400 block mb-1">الخطوة الأولى (قبل الاشتراك)</span>
                <h2 class="text-xl sm:text-2xl font-black text-white">🎯 اختر مجال تخصص موقعك</h2>
            </div>
            <span class="text-xs sm:text-sm text-emerald-300 bg-emerald-500/10 border border-emerald-500/30 px-4 py-1.5 rounded-full font-bold w-fit">
                المجال المختار: {{ $niches[$selectedNiche]['icon'] ?? '🌐' }} {{ $niches[$selectedNiche]['name'] ?? 'عام' }}
            </span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-3 gap-3.5">
            @foreach ($niches as $key => $n)
                <label class="relative flex flex-col p-4 rounded-2xl border cursor-pointer transition-all text-right active:scale-[0.98] {{ $selectedNiche === $key ? 'bg-indigo-600/25 border-indigo-500 text-white shadow-xl shadow-indigo-500/10' : 'bg-slate-950/70 border-slate-800 text-slate-300 hover:border-slate-700 hover:text-white' }}">
                    <input type="radio" wire:model.live="selectedNiche" value="{{ $key }}" class="sr-only">
                    <div class="flex items-center gap-2.5 mb-1.5">
                        <span class="text-2xl">{{ $n['icon'] }}</span>
                        <span class="text-sm sm:text-base font-black leading-tight">{{ $n['name'] }}</span>
                    </div>
                    <span class="text-xs text-slate-400 leading-relaxed">{{ $n['desc'] }}</span>
                </label>
            @endforeach
        </div>
    </div>

    <!-- Step 2: Plans Grid -->
    <div class="max-w-6xl mx-auto space-y-6">
        <div class="text-center">
            <span class="text-xs sm:text-sm font-extrabold text-cyan-400 block mb-1">الخطوة الثانية</span>
            <h2 class="text-2xl sm:text-3xl font-black text-white">اختر باقة الاشتراك المناسبة لمجالك</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-stretch">
            @foreach ($plans as $plan)
                @php $isPro = $plan->slug === 'pro'; @endphp
                <div class="p-8 rounded-3xl border flex flex-col justify-between transition relative {{ $isPro ? 'bg-gradient-to-b from-indigo-950/80 to-slate-900 border-2 border-indigo-500 shadow-2xl shadow-indigo-500/20 lg:scale-105 z-10' : 'bg-slate-900/70 border-slate-800' }}">
                    @if ($isPro)
                        <div class="absolute -top-3.5 right-1/2 translate-x-1/2 bg-gradient-to-r from-indigo-500 to-cyan-500 text-white font-black text-xs px-5 py-1 rounded-full shadow-lg">
                            الأكثر طلباً ⭐
                        </div>
                    @endif

                    <div class="space-y-6">
                        <div>
                            <h3 class="text-xl font-black text-white mb-1">{{ $plan->name }}</h3>
                            <div class="flex items-baseline gap-1.5 mt-4">
                                <span class="text-5xl font-black text-white">{{ $plan->price_egp }}</span>
                                <span class="text-sm text-slate-400 font-bold">جنيه مصري / شهر</span>
                            </div>
                        </div>

                        <div class="pt-5 border-t border-slate-800 space-y-3.5 text-sm text-slate-200">
                            <div class="flex items-center gap-2.5">
                                <span class="text-indigo-400 font-bold">✓</span>
                                <span><strong>{{ $plan->articles_limit }}</strong> مقال متصدر شهرياً</span>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <span class="text-indigo-400 font-bold">✓</span>
                                <span><strong>{{ $plan->ai_credits_limit }}</strong> نقطة ذكاء اصطناعي</span>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <span class="text-indigo-400 font-bold">✓</span>
                                <span><strong>{{ $plan->projects_limit }}</strong> موقع/مدونة متصلة</span>
                            </div>

                            @foreach ($plan->features ?? [] as $feat)
                                <div class="flex items-center gap-2.5">
                                    <span class="text-indigo-400 font-bold">✓</span>
                                    <span>{{ $feat }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="pt-8">
                        <button wire:click="selectPlan({{ $plan->id }})"
                            class="w-full py-4 px-5 rounded-2xl font-black text-sm transition shadow-xl active:scale-[0.98] cursor-pointer {{ $isPro ? 'bg-gradient-to-r from-indigo-600 via-indigo-500 to-cyan-500 hover:from-indigo-500 hover:to-cyan-400 text-white shadow-indigo-600/30' : 'bg-slate-800 hover:bg-slate-700 text-white border border-slate-700' }}">
                            اشترك في هذه الباقة لمجال {{ $niches[$selectedNiche]['name'] ?? '' }}
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Checkout Modal -->
    @if ($showCheckoutModal && $selectedPlan)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-md">
            <div class="w-full max-w-lg bg-slate-900 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-2xl relative">
                <button wire:click="$set('showCheckoutModal', false)" class="absolute top-6 left-6 text-slate-400 hover:text-white text-sm">✕</button>

                <div class="text-right mb-6">
                    <span class="text-xs text-indigo-400 font-bold block mb-1">إتمام الاشتراك</span>
                    <h2 class="text-xl font-black text-white">{{ $selectedPlan->name }} — {{ $selectedPlan->price_egp }} ج.م</h2>
                </div>

                @if ($isSubmitted)
                    <div class="p-6 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-center space-y-3">
                        <span class="text-4xl block">🎉</span>
                        <h3 class="text-base font-bold text-emerald-400">تم استلام طلبك بنجاح!</h3>
                        <p class="text-xs text-slate-300 leading-relaxed">
                            يقوم فريق الدعم الآن بمراجعة رقم التحويل وإيداع الرصيد وتفعيل باقتك خلال 15 دقيقة كحد أقصى.
                        </p>
                        <button wire:click="$set('showCheckoutModal', false)" class="bg-emerald-600 text-white text-xs font-bold px-6 py-2 rounded-xl">
                            حسناً، فهمت
                        </button>
                    </div>
                @else
                    <form wire:submit="checkout" class="space-y-4 text-right">
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-2">اختر طريقة الدفع المفضلة:</label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <label class="p-3 rounded-xl border cursor-pointer text-center transition {{ $paymentMethod === 'fawaterak' ? 'bg-indigo-600/20 border-indigo-500 text-white shadow-lg shadow-indigo-600/10' : 'bg-slate-950 border-slate-800 text-slate-400' }}">
                                    <input type="radio" wire:model.live="paymentMethod" value="fawaterak" class="hidden">
                                    <span class="text-xs font-bold block text-indigo-400">⚡ فواتيرك</span>
                                    <span class="text-[10px] text-slate-400 block mt-0.5">كروت ومحافظ وفوري</span>
                                </label>

                                <label class="p-3 rounded-xl border cursor-pointer text-center transition {{ $paymentMethod === 'card' ? 'bg-indigo-600/20 border-indigo-500 text-white' : 'bg-slate-950 border-slate-800 text-slate-400' }}">
                                    <input type="radio" wire:model.live="paymentMethod" value="card" class="hidden">
                                    <span class="text-xs font-bold block">💳 كروت Paymob</span>
                                    <span class="text-[10px] text-slate-500 block mt-0.5">ميزة / فيزا</span>
                                </label>

                                <label class="p-3 rounded-xl border cursor-pointer text-center transition {{ $paymentMethod === 'wallet' ? 'bg-indigo-600/20 border-indigo-500 text-white' : 'bg-slate-950 border-slate-800 text-slate-400' }}">
                                    <input type="radio" wire:model.live="paymentMethod" value="wallet" class="hidden">
                                    <span class="text-xs font-bold block">📱 محفظة ذكية</span>
                                    <span class="text-[10px] text-slate-500 block mt-0.5">فودافون كاش</span>
                                </label>

                                <label class="p-3 rounded-xl border cursor-pointer text-center transition {{ $paymentMethod === 'instapay' ? 'bg-indigo-600/20 border-indigo-500 text-white' : 'bg-slate-950 border-slate-800 text-slate-400' }}">
                                    <input type="radio" wire:model.live="paymentMethod" value="instapay" class="hidden">
                                    <span class="text-xs font-bold block">⚡ تحويل InstaPay</span>
                                    <span class="text-[10px] text-slate-500 block mt-0.5">فوري ومجاني</span>
                                </label>
                            </div>
                        </div>

                        @if ($paymentMethod === 'fawaterak')
                            <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 space-y-2 text-xs">
                                <p class="text-slate-300 leading-relaxed">
                                    سيتم تحويلك إلى صفحة الدفع الآمنة لبوابة <strong>فواتيرك (Fawaterak)</strong> لإتمام السداد عبر:
                                </p>
                                <div class="flex flex-wrap gap-2 text-[11px] text-indigo-300 font-semibold pt-1">
                                    <span class="px-2.5 py-1 rounded-lg bg-indigo-500/10 border border-indigo-500/20">💳 كروت فيزا وميزة وماستركارد</span>
                                    <span class="px-2.5 py-1 rounded-lg bg-indigo-500/10 border border-indigo-500/20">📱 فودافون كاش ومحافظ المحمول</span>
                                    <span class="px-2.5 py-1 rounded-lg bg-indigo-500/10 border border-indigo-500/20">🏪 كود دفع فوري وأمان</span>
                                </div>
                            </div>
                        @endif

                        @if ($paymentMethod === 'instapay')
                            <!-- InstaPay Manual Instructions -->
                            <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 space-y-3 text-xs">
                                <p class="text-slate-300 leading-relaxed font-bold">
                                    حول مبلغ <strong>{{ $selectedPlan->price_egp }} ج.م</strong> عبر تطبيق InstaPay إلى:
                                </p>
                                <div class="p-2.5 rounded-xl bg-slate-900 border border-slate-800 flex items-center justify-between font-mono text-indigo-400 font-bold">
                                    <span>instapay.egdr@instapay</span>
                                    <span class="text-[11px] text-slate-500 font-sans">أو رقم: 01000000000</span>
                                </div>

                                <div class="space-y-2 pt-2">
                                    <input type="text" wire:model="senderName" placeholder="اسم صاحب الحساب المحول منه"
                                        class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-600 focus:outline-none">
                                    @error('senderName') <span class="text-[11px] text-rose-400 block">{{ $message }}</span> @enderror

                                    <input type="text" wire:model="transferRef" placeholder="الرقم المرجعي للتحويل (Reference No)"
                                        class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-600 focus:outline-none font-mono">
                                    @error('transferRef') <span class="text-[11px] text-rose-400 block">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        @endif

                        <button type="submit"
                            class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-3 px-4 rounded-xl shadow-lg shadow-indigo-600/30 transition text-xs mt-4">
                            تأكيد ودفع {{ $selectedPlan->price_egp }} ج.م
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @endif
</div>
