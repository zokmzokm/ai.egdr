<div class="space-y-8">
    <!-- Top Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-800">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-white">إدارة المواقع والكلمات المستهدفة</h1>
            <p class="text-sm text-slate-300 mt-1.5">تتبع ترتيب مواقعك، حلل منافسي جوجل وذكاء الـ AI، واستخرج المصطلحات المتصدرة.</p>
        </div>
        <button wire:click="$toggle('showCreateModal')"
            class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-sm px-6 py-3 rounded-2xl shadow-xl shadow-indigo-600/30 active:scale-[0.98] transition flex items-center gap-2 w-fit cursor-pointer">
            <span class="text-base">➕</span>
            <span>إضافة موقع جديد</span>
        </button>
    </div>

    @if (session()->has('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-sm font-semibold">
            {{ session('success') }}
        </div>
    @endif

    @if ($selectedProject && $selectedProject->keywords->isEmpty())
        <!-- Onboarding Guide -->
        <div class="p-5 rounded-3xl bg-gradient-to-r from-indigo-950/60 via-slate-900 to-cyan-950/40 border border-indigo-500/30 space-y-3">
            <div class="text-sm font-black text-white">🚀 خطة البدء السريع (Onboarding)</div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                <div class="p-3 rounded-2xl bg-slate-950/80 border border-emerald-500/30 text-emerald-300 font-bold">✓ 1. تم إضافة موقعك ({{ $selectedProject->domain }})</div>
                <div class="p-3 rounded-2xl bg-slate-950/80 border border-indigo-500/30 text-indigo-200 font-bold">2. أضف أول كلمة مفتاحية مستهدفة بالأسفل</div>
                <div class="p-3 rounded-2xl bg-slate-950/80 border border-slate-800 text-slate-300 font-bold">3. شغّل التدقيق التقني ورصد GEO واكتشف الفرص</div>
            </div>
        </div>
    @endif

    <!-- Create Project Modal / Drawer -->
    @if ($showCreateModal)
        <div class="p-6 sm:p-8 rounded-3xl bg-slate-900 border border-indigo-500/40 shadow-2xl">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-lg sm:text-xl font-black text-white">🌐 إضافة موقع / مدونة جديدة</h2>
                <button wire:click="$set('showCreateModal', false)" class="text-slate-400 hover:text-white text-base cursor-pointer">✕</button>
            </div>

            <form wire:submit="createProject" class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-bold text-slate-200 mb-2">اسم الموقع أو البراند</label>
                    <input type="text" wire:model="name" placeholder="مثال: مدونة الصحة والجمال"
                        class="w-full bg-slate-950 border border-slate-700/80 rounded-2xl px-4 py-3.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                    @error('name') <span class="text-xs text-rose-400 block mt-1">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-200 mb-2">الدومين (Domain)</label>
                    <input type="text" wire:model="domain" placeholder="example.com"
                        class="w-full bg-slate-950 border border-slate-700/80 rounded-2xl px-4 py-3.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                    @error('domain') <span class="text-xs text-rose-400 block mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-bold text-indigo-300 mb-3">🎯 اختر مجال وتخصص الموقع (لتخصيص صياغة الـ AI ومخططات الـ Schema والـ GEO):</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach ($niches as $key => $n)
                            <label class="relative flex flex-col p-3.5 rounded-2xl border cursor-pointer transition text-right {{ $niche === $key ? 'bg-indigo-600/25 border-indigo-500 text-white shadow-xl' : 'bg-slate-950/70 border-slate-800 text-slate-300 hover:border-slate-700 hover:text-white' }}">
                                <input type="radio" wire:model.live="niche" value="{{ $key }}" class="sr-only">
                                <div class="flex items-center gap-2 mb-1.5">
                                    <span class="text-xl">{{ $n['icon'] }}</span>
                                    <span class="text-sm font-bold leading-tight">{{ $n['name'] }}</span>
                                </div>
                                <span class="text-xs text-slate-400 leading-snug line-clamp-1">{{ $n['desc'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('niche') <span class="text-xs text-rose-400 block mt-1">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-200 mb-2">الدولة المستهدفة افتراضياً</label>
                    <select wire:model="defaultLocationCode"
                        class="w-full bg-slate-950 border border-slate-700/80 rounded-2xl px-4 py-3.5 text-sm text-white focus:outline-none focus:border-indigo-500">
                        <option value="2818">مصر (Egypt - 2818)</option>
                        <option value="2682">السعودية (Saudi Arabia - 2682)</option>
                        <option value="2784">الإمارات (UAE - 2784)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-200 mb-2">أسلوب الصياغة واللهجة</label>
                    <select wire:model="dialect"
                        class="w-full bg-slate-950 border border-slate-700/80 rounded-2xl px-4 py-3.5 text-sm text-white focus:outline-none focus:border-indigo-500">
                        <option value="fusha">لغة عربية فصحى معاصرة</option>
                        <option value="egyptian">فصحى بلمسة لهجة مصرية ودودة</option>
                    </select>
                </div>

                <!-- WordPress Direct Publishing Integration -->
                <div class="sm:col-span-2 pt-3 border-t border-slate-800/80">
                    <span class="text-sm font-bold text-indigo-400 block mb-3">⚡ ربط WordPress (اختياري للنشر الفوري)</span>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <input type="url" wire:model="wpUrl" placeholder="رابط ووردبريس: https://myblog.com"
                            class="bg-slate-950 border border-slate-700/80 rounded-2xl px-4 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                        <input type="text" wire:model="wpUsername" placeholder="اسم مستخدم ووردبريس"
                            class="bg-slate-950 border border-slate-700/80 rounded-2xl px-4 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                        <input type="password" wire:model="wpAppPassword" placeholder="Application Password (مشفر)"
                            class="bg-slate-950 border border-slate-700/80 rounded-2xl px-4 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 font-mono">
                    </div>
                </div>

                <div class="sm:col-span-2 flex justify-end gap-3 pt-4">
                    <button type="button" wire:click="$set('showCreateModal', false)"
                        class="text-sm px-5 py-3 text-slate-400 hover:text-white transition cursor-pointer">إلغاء</button>
                    <button type="submit"
                        class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-sm px-7 py-3 rounded-2xl shadow-xl shadow-indigo-600/30 transition active:scale-[0.98] cursor-pointer">
                        حفظ الموقع
                    </button>
                </div>
            </form>
        </div>
    @endif

    @if ($projects->isEmpty())
        <div class="p-12 sm:p-16 rounded-3xl bg-slate-900/50 border border-dashed border-slate-800 text-center">
            <span class="text-5xl block mb-4">🌐</span>
            <h3 class="text-lg font-bold text-white mb-2">ابدأ بإضافة أول موقع</h3>
            <p class="text-sm text-slate-300 max-w-md mx-auto mb-6 leading-relaxed">
                أضف دومين موقعك لتبدأ في استخراج الكلمات المفتاحية وتحليل نتائج أول 10 منافسين وتجهيز مقالاتك للتصدر.
            </p>
            <button wire:click="$set('showCreateModal', true)"
                class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-sm px-7 py-3.5 rounded-2xl shadow-xl shadow-indigo-600/30 transition active:scale-[0.98] cursor-pointer">
                إضافة موقعك الآن
            </button>
        </div>
    @else
        <!-- Main Project Layout: Left Navigation + Right Content -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            <!-- Projects Tabs (1 Col) -->
            <div class="space-y-3">
                <span class="text-sm font-bold text-slate-300 block px-2 mb-2">مواقعي المسجلة</span>
                @foreach ($projects as $proj)
                    <button wire:click="selectProject({{ $proj->id }})"
                        class="w-full text-right p-4 rounded-2xl border transition flex items-center justify-between {{ $selectedProject && $selectedProject->id === $proj->id ? 'bg-indigo-600/15 border-indigo-500 text-white shadow-xl shadow-indigo-500/10' : 'bg-slate-900/70 border-slate-800 text-slate-300 hover:bg-slate-900 hover:text-white' }} cursor-pointer active:scale-[0.98]">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-base">{{ $proj->niche_icon }}</span>
                                <span class="text-sm font-black">{{ $proj->name }}</span>
                            </div>
                            <div class="text-xs text-slate-400 font-mono mt-1">{{ $proj->domain }} • {{ $proj->niche_label }}</div>
                        </div>
                        <span class="text-xs bg-slate-800 text-indigo-300 font-bold px-2.5 py-1 rounded-lg font-mono">
                            {{ $proj->keywords_count }} كلمة
                        </span>
                    </button>
                @endforeach
            </div>

            <!-- Project Details & Keywords (3 Cols) -->
            @if ($selectedProject)
                <div class="lg:col-span-3 space-y-6">
                    <!-- Project Info Header -->
                    <div class="p-6 sm:p-7 rounded-3xl bg-slate-900 border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2.5 mb-2">
                                <h2 class="text-xl sm:text-2xl font-black text-white">{{ $selectedProject->name }}</h2>
                                <select wire:change="updateProjectNiche($event.target.value)"
                                        class="text-xs font-bold text-indigo-300 bg-indigo-500/15 border border-indigo-500/30 px-3 py-1 rounded-full focus:outline-none focus:border-indigo-400 cursor-pointer">
                                    @foreach ($niches as $key => $n)
                                        <option value="{{ $key }}" class="bg-slate-900 text-white" {{ $selectedProject->niche === $key ? 'selected' : '' }}>
                                            {{ $n['icon'] }} المجال: {{ $n['name'] }}
                                        </option>
                                    @endforeach
                                </select>
                                @if ($selectedProject->wp_url)
                                    <span class="text-xs font-bold text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-3 py-1 rounded-full flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                        WordPress متصل
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs sm:text-sm text-slate-400 font-mono">{{ $selectedProject->domain }} • الدولة: {{ $selectedProject->default_location_code == 2818 ? 'مصر' : 'الخليج' }}</p>
                        </div>

                        <div class="flex items-center gap-3">
                            <a href="{{ route('projects.llmstxt', ['project' => $selectedProject->id]) }}" target="_blank"
                                class="bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white font-bold text-xs sm:text-sm px-4 py-2.5 rounded-xl border border-slate-700 transition flex items-center gap-1.5 whitespace-nowrap active:scale-95">
                                <span>🤖</span>
                                <span>عرض llms.txt</span>
                            </a>
                            <a href="{{ route('projects.geo', ['project' => $selectedProject->id]) }}"
                                class="bg-indigo-600/20 hover:bg-indigo-600 text-indigo-300 hover:text-white font-bold text-xs sm:text-sm px-4 py-2.5 rounded-xl border border-indigo-500/30 transition flex items-center gap-1.5 whitespace-nowrap active:scale-95">
                                <span>📡</span>
                                <span>رصد الـ GEO والذكاء الاصطناعي</span>
                            </a>
                            <a href="{{ route('projects.ranks', ['project' => $selectedProject->id]) }}"
                                class="bg-emerald-600/20 hover:bg-emerald-600 text-emerald-300 hover:text-white font-bold text-xs sm:text-sm px-4 py-2.5 rounded-xl border border-emerald-500/30 transition flex items-center gap-1.5 whitespace-nowrap active:scale-95">
                                <span>📊</span>
                                <span>تتبّع الترتيب</span>
                            </a>
                            <a href="{{ route('projects.seo', ['project' => $selectedProject->id]) }}"
                                class="bg-cyan-600/20 hover:bg-cyan-600 text-cyan-300 hover:text-white font-bold text-xs sm:text-sm px-4 py-2.5 rounded-xl border border-cyan-500/30 transition flex items-center gap-1.5 whitespace-nowrap active:scale-95">
                                <span>🔎</span>
                                <span>ذكاء السيو</span>
                            </a>
                            <a href="{{ route('projects.autopilot', ['project' => $selectedProject->id]) }}"
                                class="bg-amber-600/20 hover:bg-amber-600 text-amber-300 hover:text-white font-bold text-xs sm:text-sm px-4 py-2.5 rounded-xl border border-amber-500/30 transition flex items-center gap-1.5 whitespace-nowrap active:scale-95">
                                <span>🤖</span>
                                <span>Autopilot</span>
                            </a>
                        </div>
                    </div>

                    <!-- Ready-to-Deploy Actionable Fixes Box (For Paid Subscribers) -->
                    @php
                        $schemaJson = json_encode([
                            '@context' => 'https://schema.org',
                            '@type' => $selectedProject->niche === 'medical' ? 'MedicalClinic' : 'Organization',
                            'name' => $selectedProject->name,
                            'url' => 'https://' . ltrim($selectedProject->domain, 'https://'),
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
                    @endphp
                    <div class="mb-6 p-5 rounded-2xl bg-gradient-to-r from-emerald-950/40 via-slate-950 to-indigo-950/40 border border-emerald-500/30 space-y-3"
                         x-data="{ copiedSchema: false, showSchema: false }">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h3 class="text-sm sm:text-base font-black text-emerald-300 flex items-center gap-2">
                                    <span>🛠️</span>
                                    <span>حلول فورية جاهزة للتطبيق على {{ $selectedProject->domain }}</span>
                                </h3>
                                <p class="text-xs text-slate-400 mt-0.5">انسخ ملفات التحسين الجاهزة أو نفّذها تلقائياً من الأدوات التالية:</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" @click="showSchema = !showSchema"
                                    class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-cyan-300 border border-slate-700 transition cursor-pointer">
                                    🏷️ عرض كود Schema الجاهز
                                </button>
                                <a href="{{ route('projects.llmstxt', ['project' => $selectedProject->id, 'full' => 1]) }}" target="_blank"
                                    class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-emerald-300 border border-slate-700 transition">
                                    📄 فتح llms-full.txt
                                </a>
                            </div>
                        </div>

                        <div x-show="showSchema" x-cloak class="pt-2 space-y-2">
                            <div class="flex items-center justify-between text-xs text-slate-400">
                                <span>أضف هذا الكود داخل وسم <code>&lt;head&gt;</code> في موقعك:</span>
                                <button type="button"
                                    @click="navigator.clipboard.writeText($refs.schemaBox.innerText); copiedSchema = true; setTimeout(() => copiedSchema = false, 2000)"
                                    class="px-3 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white font-bold cursor-pointer">
                                    <span x-show="!copiedSchema">📋 نسخ الكود</span>
                                    <span x-show="copiedSchema">✓ تم النسخ</span>
                                </button>
                            </div>
                            <pre x-ref="schemaBox" dir="ltr" class="p-3 rounded-xl bg-slate-950 border border-slate-800 text-[11px] text-emerald-300 overflow-x-auto font-mono">&lt;script type="application/ld+json"&gt;
{!! $schemaJson !!}
&lt;/script&gt;</pre>
                        </div>
                    </div>

                    <!-- Keywords List -->
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-4">
                            <h3 class="text-base font-bold text-white flex items-center gap-2">
                                <span>الكلمات المفتاحية للموقع</span>
                                <span class="text-xs font-bold text-slate-400">({{ $selectedProject->keywords->count() }})</span>
                            </h3>

                            <form wire:submit="addKeyword" class="flex items-center gap-2.5">
                                <input type="text" wire:model="newKeyword" placeholder="أضف كلمة مفتاحية..."
                                    class="bg-slate-950 border border-slate-700/80 rounded-xl px-4 py-2 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                                <button type="submit" class="bg-slate-800 hover:bg-slate-700 text-white font-bold text-sm px-4 py-2 rounded-xl border border-slate-700 transition cursor-pointer active:scale-95">
                                    ➕ إضافة
                                </button>
                            </form>
                        </div>

                        @if ($selectedProject->keywords->isEmpty())
                            <div class="p-8 rounded-2xl bg-slate-900/40 border border-dashed border-slate-800 text-center text-sm text-slate-400">
                                لم تضف أي كلمات مفتاحية لهذا الموقع بعد. اكتب أول كلمة بالأعلى للبدء!
                            </div>
                        @else
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                                @foreach ($selectedProject->keywords as $kw)
                                    <div class="p-4 sm:p-5 rounded-2xl bg-slate-900 border border-slate-800 flex items-center justify-between gap-3 shadow-md">
                                        <div>
                                            <span class="text-sm sm:text-base font-bold text-white block">{{ $kw->keyword }}</span>
                                            <span class="text-xs text-slate-400 mt-0.5 block">
                                                {{ $kw->last_checked_at ? 'آخر فحص: ' . $kw->last_checked_at->diffForHumans() : 'لم تُفحص بعد' }}
                                            </span>
                                        </div>

                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('articles.create', ['project' => $selectedProject->id, 'keywordId' => $kw->id]) }}"
                                                class="text-xs sm:text-sm bg-indigo-600 hover:bg-indigo-500 text-white font-bold px-3.5 py-2 rounded-xl transition shadow-md active:scale-95">
                                                ✍️ كتابة مقال
                                            </a>
                                            <button wire:click="analyzeKeyword({{ $kw->id }})" wire:loading.attr="disabled"
                                                class="text-xs sm:text-sm bg-slate-800 hover:bg-slate-700 text-slate-200 px-3.5 py-2 rounded-xl border border-slate-700 transition flex items-center gap-1.5 cursor-pointer active:scale-95">
                                                <span wire:loading.remove wire:target="analyzeKeyword({{ $kw->id }})">🔍 فحص</span>
                                                <span wire:loading wire:target="analyzeKeyword({{ $kw->id }})">...</span>
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- Live SERP & Competitor Intelligence Analysis Panel -->
                    @if ($serpAnalysis)
                        <div class="p-6 sm:p-8 rounded-3xl bg-slate-900/90 border border-cyan-500/30 shadow-2xl space-y-6">
                            <div class="flex items-center justify-between pb-4 border-b border-slate-800">
                                <div class="flex items-center gap-2.5">
                                    <span class="text-2xl">📊</span>
                                    <h3 class="text-base font-bold text-white">تقرير فحص المنافسين (SERP Analysis)</h3>
                                    @if (!empty($serpAnalysis['from_cache']))
                                        <span class="text-xs bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 px-2.5 py-0.5 rounded-full font-bold">
                                            مُسترجع من الكاش المشترك (توفير تكلفة)
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if (!empty($serpAnalysis['ai_overview']))
                                <div class="p-5 rounded-2xl bg-indigo-950/40 border border-indigo-500/20 text-sm">
                                    <span class="font-bold text-indigo-300 block mb-1.5">🤖 لقطة Google AI Overview المتصدرة:</span>
                                    <p class="text-slate-200 leading-relaxed">{{ $serpAnalysis['ai_overview']['text'] ?? 'تم رصد إجابة ذكاء اصطناعي في صدارة البحث.' }}</p>
                                </div>
                            @endif

                            <!-- Top Organic Competitors -->
                            <div>
                                <span class="text-sm font-bold text-slate-300 block mb-3">أول 5 منافسين متصدرين في جوجل:</span>
                                <div class="space-y-2.5">
                                    @foreach (array_slice($serpAnalysis['results'], 0, 5) as $res)
                                        <div class="p-4 rounded-xl bg-slate-950 border border-slate-800/80 flex items-center justify-between text-sm">
                                            <div class="flex items-center gap-3">
                                                <span class="w-7 h-7 rounded-lg bg-slate-800 flex items-center justify-center font-bold text-indigo-400 text-xs">
                                                    #{{ $res['position'] }}
                                                </span>
                                                <div>
                                                    <span class="font-bold text-white block">{{ $res['title'] }}</span>
                                                    <span class="text-xs text-slate-400 font-mono">{{ $res['domain'] }}</span>
                                                </div>
                                            </div>
                                            <a href="{{ $res['url'] }}" target="_blank" class="text-indigo-400 hover:text-indigo-300 text-xs font-bold">زيارة ↗</a>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    @endif
</div>
