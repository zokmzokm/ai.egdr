<div class="space-y-8">
    <!-- Top Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-800">
        <div>
            <h1 class="text-2xl font-black text-white">إدارة المواقع والكلمات المستهدفة</h1>
            <p class="text-xs text-slate-400 mt-1">تتبع ترتيب مواقعك، حلل منافسي جوجل وذكاء الـ AI، واستخرج المصطلحات المتصدرة.</p>
        </div>
        <button wire:click="$toggle('showCreateModal')"
            class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-lg shadow-indigo-600/30 transition flex items-center gap-2 w-fit">
            <span>➕</span>
            <span>إضافة موقع جديد</span>
        </button>
    </div>

    @if (session()->has('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif

    <!-- Create Project Modal / Drawer -->
    @if ($showCreateModal)
        <div class="p-6 rounded-3xl bg-slate-900 border border-indigo-500/30 shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-white">🌐 إضافة موقع / مدونة جديدة</h2>
                <button wire:click="$set('showCreateModal', false)" class="text-slate-400 hover:text-white text-sm">✕</button>
            </div>

            <form wire:submit="createProject" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">اسم الموقع أو البراند</label>
                    <input type="text" wire:model="name" placeholder="مثال: مدونة الصحة والجمال"
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500">
                    @error('name') <span class="text-[11px] text-rose-400">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">الدومين (Domain)</label>
                    <input type="text" wire:model="domain" placeholder="example.com"
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500">
                    @error('domain') <span class="text-[11px] text-rose-400">{{ $message }}</span> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-indigo-300 mb-2">🎯 اختر مجال وتخصص الموقع (لتخصيص صياغة الـ AI ومخططات الـ Schema والـ GEO):</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        @foreach ($niches as $key => $n)
                            <label class="relative flex flex-col p-2.5 rounded-2xl border cursor-pointer transition text-right {{ $niche === $key ? 'bg-indigo-600/20 border-indigo-500 text-white shadow-md' : 'bg-slate-950/70 border-slate-800 text-slate-400 hover:border-slate-700 hover:text-slate-200' }}">
                                <input type="radio" wire:model.live="niche" value="{{ $key }}" class="sr-only">
                                <div class="flex items-center gap-1.5 mb-1">
                                    <span class="text-base">{{ $n['icon'] }}</span>
                                    <span class="text-xs font-bold leading-tight">{{ $n['name'] }}</span>
                                </div>
                                <span class="text-[10px] text-slate-500 leading-tight line-clamp-1">{{ $n['desc'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('niche') <span class="text-[11px] text-rose-400 block mt-1">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">الدولة المستهدفة افتراضياً</label>
                    <select wire:model="defaultLocationCode"
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-indigo-500">
                        <option value="2818">مصر (Egypt - 2818)</option>
                        <option value="2682">السعودية (Saudi Arabia - 2682)</option>
                        <option value="2784">الإمارات (UAE - 2784)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">أسلوب الصياغة واللهجة</label>
                    <select wire:model="dialect"
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-indigo-500">
                        <option value="fusha">لغة عربية فصحى معاصرة</option>
                        <option value="egyptian">فصحى بلمسة لهجة مصرية ودودة</option>
                    </select>
                </div>

                <!-- WordPress Direct Publishing Integration -->
                <div class="sm:col-span-2 pt-2 border-t border-slate-800/80">
                    <span class="text-xs font-bold text-indigo-400 block mb-2">⚡ ربط WordPress (اختياري للنشر الفوري)</span>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <input type="url" wire:model="wpUrl" placeholder="رابط ووردبريس: https://myblog.com"
                            class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500">
                        <input type="text" wire:model="wpUsername" placeholder="اسم مستخدم ووردبريس"
                            class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500">
                        <input type="password" wire:model="wpAppPassword" placeholder="Application Password (مشفر)"
                            class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500 font-mono">
                    </div>
                </div>

                <div class="sm:col-span-2 flex justify-end gap-3 pt-2">
                    <button type="button" wire:click="$set('showCreateModal', false)"
                        class="text-xs px-4 py-2 text-slate-400 hover:text-white transition">إلغاء</button>
                    <button type="submit"
                        class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs px-6 py-2.5 rounded-xl shadow-lg shadow-indigo-600/30 transition">
                        حفظ الموقع
                    </button>
                </div>
            </form>
        </div>
    @endif

    @if ($projects->isEmpty())
        <div class="p-12 rounded-3xl bg-slate-900/50 border border-dashed border-slate-800 text-center">
            <span class="text-4xl block mb-3">🌐</span>
            <h3 class="text-base font-bold text-white mb-1">ابدأ بإضافة أول موقع</h3>
            <p class="text-xs text-slate-400 max-w-md mx-auto mb-6">
                أضف دومين موقعك لتبدأ في استخراج الكلمات المفتاحية وتحليل نتائج أول 10 منافسين وتجهيز مقالاتك للتصدر.
            </p>
            <button wire:click="$set('showCreateModal', true)"
                class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs px-6 py-2.5 rounded-xl shadow-lg shadow-indigo-600/30 transition">
                إضافة موقعك الآن
            </button>
        </div>
    @else
        <!-- Main Project Layout: Left Navigation + Right Content -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            <!-- Projects Tabs (1 Col) -->
            <div class="space-y-2">
                <span class="text-xs font-bold text-slate-400 block px-2 mb-2">مواقعي المسجلة</span>
                @foreach ($projects as $proj)
                    <button wire:click="selectProject({{ $proj->id }})"
                        class="w-full text-right p-4 rounded-2xl border transition flex items-center justify-between {{ $selectedProject && $selectedProject->id === $proj->id ? 'bg-indigo-600/10 border-indigo-500 text-white shadow-lg shadow-indigo-500/5' : 'bg-slate-900/60 border-slate-800 text-slate-300 hover:bg-slate-900' }}">
                        <div>
                            <div class="flex items-center gap-1.5">
                                <span class="text-xs">{{ $proj->niche_icon }}</span>
                                <span class="text-sm font-bold">{{ $proj->name }}</span>
                            </div>
                            <div class="text-[11px] text-slate-500 font-mono mt-0.5">{{ $proj->domain }} • {{ $proj->niche_label }}</div>
                        </div>
                        <span class="text-xs bg-slate-800 text-slate-400 px-2 py-0.5 rounded-md font-mono">
                            {{ $proj->keywords_count }} كلمة
                        </span>
                    </button>
                @endforeach
            </div>

            <!-- Project Details & Keywords (3 Cols) -->
            @if ($selectedProject)
                <div class="lg:col-span-3 space-y-6">
                    <!-- Project Info Header -->
                    <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <h2 class="text-lg font-black text-white">{{ $selectedProject->name }}</h2>
                                <span class="text-[11px] font-bold text-indigo-400 bg-indigo-500/10 border border-indigo-500/20 px-2.5 py-0.5 rounded-full flex items-center gap-1">
                                    <span>{{ $selectedProject->niche_icon }}</span>
                                    <span>{{ $selectedProject->niche_label }}</span>
                                </span>
                                @if ($selectedProject->wp_url)
                                    <span class="text-[10px] font-bold text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-2 py-0.5 rounded-full flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                        WordPress متصل
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-400 font-mono">{{ $selectedProject->domain }} • الدولة: {{ $selectedProject->default_location_code == 2818 ? 'مصر' : 'الخليج' }}</p>
                        </div>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('projects.llmstxt', ['project' => $selectedProject->id]) }}" target="_blank"
                                class="bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white font-bold text-xs px-3.5 py-2 rounded-xl border border-slate-700 transition flex items-center gap-1.5 whitespace-nowrap">
                                <span>🤖</span>
                                <span>عرض llms.txt</span>
                            </a>
                            <a href="{{ route('projects.geo', ['project' => $selectedProject->id]) }}"
                                class="bg-indigo-600/20 hover:bg-indigo-600 text-indigo-300 hover:text-white font-bold text-xs px-4 py-2 rounded-xl border border-indigo-500/30 transition flex items-center gap-1.5 whitespace-nowrap">
                                <span>📡</span>
                                <span>رصد الـ GEO والذكاء الاصطناعي</span>
                            </a>
                        </div>
                    </div>

                    <!-- Keywords List -->
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-4">
                            <h3 class="text-sm font-bold text-white flex items-center gap-2">
                                <span>الكلمات المفتاحية للموقع</span>
                                <span class="text-xs font-normal text-slate-500">({{ $selectedProject->keywords->count() }})</span>
                            </h3>

                            <form wire:submit="addKeyword" class="flex items-center gap-2">
                                <input type="text" wire:model="newKeyword" placeholder="أضف كلمة مفتاحية..."
                                    class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-1.5 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500">
                                <button type="submit" class="bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs px-3 py-1.5 rounded-xl border border-slate-700 transition">
                                    ➕ إضافة
                                </button>
                            </form>
                        </div>

                        @if ($selectedProject->keywords->isEmpty())
                            <div class="p-8 rounded-2xl bg-slate-900/40 border border-dashed border-slate-800 text-center text-xs text-slate-500">
                                لم تضف أي كلمات مفتاحية لهذا الموقع بعد. اكتب أول كلمة بالأعلى للبدء!
                            </div>
                        @else
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                @foreach ($selectedProject->keywords as $kw)
                                    <div class="p-4 rounded-2xl bg-slate-900 border border-slate-800 flex items-center justify-between gap-3">
                                        <div>
                                            <span class="text-sm font-bold text-white block">{{ $kw->keyword }}</span>
                                            <span class="text-[10px] text-slate-500">
                                                {{ $kw->last_checked_at ? 'آخر فحص: ' . $kw->last_checked_at->diffForHumans() : 'لم تُفحص بعد' }}
                                            </span>
                                        </div>

                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('articles.create', ['project' => $selectedProject->id, 'keywordId' => $kw->id]) }}"
                                                class="text-xs bg-indigo-600 hover:bg-indigo-500 text-white font-bold px-3 py-1.5 rounded-xl transition shadow-sm">
                                                ✍️ كتابة مقال
                                            </a>
                                            <button wire:click="analyzeKeyword({{ $kw->id }})" wire:loading.attr="disabled"
                                                class="text-xs bg-slate-800 hover:bg-slate-700 text-slate-300 px-3 py-1.5 rounded-xl border border-slate-700 transition flex items-center gap-1.5">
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
                        <div class="p-6 rounded-3xl bg-slate-900/90 border border-cyan-500/30 shadow-2xl space-y-6">
                            <div class="flex items-center justify-between pb-4 border-b border-slate-800">
                                <div class="flex items-center gap-2">
                                    <span class="text-xl">📊</span>
                                    <h3 class="text-sm font-bold text-white">تقرير فحص المنافسين (SERP Analysis)</h3>
                                    @if (!empty($serpAnalysis['from_cache']))
                                        <span class="text-[10px] bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 px-2 py-0.5 rounded-full">
                                            مُسترجع من الكاش المشترك (توفير تكلفة)
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if (!empty($serpAnalysis['ai_overview']))
                                <div class="p-4 rounded-2xl bg-indigo-950/40 border border-indigo-500/20 text-xs">
                                    <span class="font-bold text-indigo-300 block mb-1">🤖 لقطة Google AI Overview المتصدرة:</span>
                                    <p class="text-slate-300 leading-relaxed">{{ $serpAnalysis['ai_overview']['text'] ?? 'تم رصد إجابة ذكاء اصطناعي في صدارة البحث.' }}</p>
                                </div>
                            @endif

                            <!-- Top Organic Competitors -->
                            <div>
                                <span class="text-xs font-bold text-slate-300 block mb-3">أول 5 منافسين متصدرين في جوجل:</span>
                                <div class="space-y-2">
                                    @foreach (array_slice($serpAnalysis['results'], 0, 5) as $res)
                                        <div class="p-3 rounded-xl bg-slate-950 border border-slate-800/80 flex items-center justify-between text-xs">
                                            <div class="flex items-center gap-3">
                                                <span class="w-6 h-6 rounded-lg bg-slate-800 flex items-center justify-center font-bold text-indigo-400 text-xs">
                                                    #{{ $res['position'] }}
                                                </span>
                                                <div>
                                                    <span class="font-bold text-white block">{{ $res['title'] }}</span>
                                                    <span class="text-[11px] text-slate-500 font-mono">{{ $res['domain'] }}</span>
                                                </div>
                                            </div>
                                            <a href="{{ $res['url'] }}" target="_blank" class="text-indigo-400 hover:underline text-[11px]">زيارة ↗</a>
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
