<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Eyes — آيز | عينك الذكية على صدارة البحث وإجابات الذكاء الاصطناعي</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">

        <style>
            body { font-family: 'Cairo', system-ui, -apple-system, sans-serif; }
            .glow-mesh {
                background: radial-gradient(circle at 50% 0%, rgba(99, 102, 241, 0.25) 0%, rgba(14, 165, 233, 0.1) 40%, transparent 70%);
            }
            [x-cloak] { display: none !important; }
        </style>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
        @livewireStyles
    </head>
    <body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col justify-between selection:bg-indigo-500 selection:text-white antialiased"
          x-data="{
              activeTab: 'medical',
              selectedNiche: 'medical',
              activeStepModal: null,
              activeArticleModal: null,
              showWpModal: false,
              copied: false,
              copyCode(text) {
                  navigator.clipboard.writeText(text);
                  this.copied = true;
                  setTimeout(() => this.copied = false, 2000);
              },
              scrollToScanner() {
                  const el = document.getElementById('scanner');
                  if (el) {
                      el.scrollIntoView({ behavior: 'smooth' });
                      setTimeout(() => {
                          const input = document.querySelector('input[wire\\:model=domain]');
                          if (input) input.focus();
                      }, 600);
                  }
              },
              samples: {
                  medical: {
                      title: 'الدليل الشامل لأحدث تقنيات تفتيت الدهون بالتبريد وتنسيق القوام',
                      badge: 'طبي / تغذية علاجية',
                      score: 96,
                      scoreText: 'متصدر ممتاز',
                      words: 48,
                      snippet: 'تعد تقنية تفتيت الدهون بالتبريد (Cryolipolysis) إجراءً غير جراحي معتمد من هيئة الغذاء والدواء، يعمل على تجميد الخلايا الدهنية عند درجة حرارة محددة وتصريفها طبيعياً عبر الجهاز الليمفاوي، محققاً نسبة انخفاض في سمك الدهون تتراوح بين 20% إلى 25% دون الحاجة إلى فترات نقاهة.',
                      terms: [
                          { name: 'تفتيت الدهون بالتبريد', count: '✓ مغطى (3x)' },
                          { name: 'نسبة انخفاض الدهون', count: '✓ مغطى (2x)' },
                          { name: 'فترة النقاهة والآثار', count: '✓ مغطى (1x)' }
                      ],
                      schemas: ['Article Schema ✓', 'FAQPage Schema ✓', 'MedicalEntity ✓']
                  },
                  payment: {
                      title: 'أفضل بوابات الدفع الإلكتروني في مصر للمتاجر والشركات (فواتيرك vs Paymob)',
                      badge: 'سيو وتجارة إلكترونية',
                      score: 94,
                      scoreText: 'مقارنة قوية',
                      words: 45,
                      snippet: 'تتصدر بوابة فواتيرك وPaymob خيارات الدفع الإلكتروني في مصر للمتاجر والشركات، حيث تقدم فواتيرك دعماً متفوقاً للمحافظ الذكية كفودافون كاش وعمولات تبدأ من 2% مع تسوية سريعة، بينما تتميز Paymob بالانتشار الواسع لبطاقات ميزة والبطاقات الدولية والتقسيط البنكي.',
                      terms: [
                          { name: 'عمولات بوابات الدفع', count: '✓ مغطى (4x)' },
                          { name: 'فودافون كاش والمحافظ', count: '✓ مغطى (3x)' },
                          { name: 'فواتيرك vs Paymob', count: '✓ مغطى (2x)' }
                      ],
                      schemas: ['Article Schema ✓', 'Product Comparison ✓', 'Organization Graph ✓']
                  },
                  geo: {
                      title: 'ما هو الـ GEO وكيف تؤهل موقعك للاستشهاد في ChatGPT و Perplexity؟',
                      badge: 'تقنية وذكاء اصطناعي',
                      score: 98,
                      scoreText: 'معياري للـ LLMs',
                      words: 42,
                      snippet: 'الـ GEO (Generative Engine Optimization) هو علم تحسين المحتوى ليتم اقتباسه واستشهاده كمصدر رسمي في محركات الذكاء الاصطناعي، ويعتمد على الإجابات المباشرة (Direct-Answer Blocks)، وبيانات Schema JSON-LD الغنية، وملف llms.txt القياسي.',
                      terms: [
                          { name: 'Generative Engine Optimization', count: '✓ مغطى (5x)' },
                          { name: 'ملف llms.txt القياسي', count: '✓ مغطى (3x)' },
                          { name: 'Direct-Answer Blocks', count: '✓ مغطى (4x)' }
                      ],
                      schemas: ['Article Schema ✓', 'TechArticle ✓', 'llms.txt Standard ✓']
                  }
              }
          }">

        <!-- Ambient Cyber Background -->
        <div class="fixed inset-0 overflow-hidden pointer-events-none z-0">
            <div class="absolute -top-40 right-1/4 w-[32rem] h-[32rem] bg-indigo-600/20 rounded-full blur-[128px]"></div>
            <div class="absolute top-1/3 -left-20 w-[28rem] h-[28rem] bg-cyan-500/15 rounded-full blur-[128px]"></div>
            <div class="absolute bottom-10 left-1/3 w-[36rem] h-[36rem] bg-violet-600/15 rounded-full blur-[140px]"></div>
        </div>

        <!-- Super Admin Impersonation Alert Banner -->
        @if (session('impersonating_admin_id') && auth()->check())
            <div class="relative z-[60] bg-gradient-to-r from-amber-600 via-orange-600 to-indigo-600 text-white px-6 py-2.5 text-xs font-bold flex flex-col sm:flex-row items-center justify-between gap-3 shadow-2xl">
                <div class="flex items-center gap-2">
                    <span class="text-base animate-bounce">👤</span>
                    <span>أنت الآن في وضع <strong>تجربة العميل (Client Demo Mode)</strong> بحساب: <code class="bg-black/30 px-2 py-0.5 rounded text-amber-200">{{ auth()->user()?->email }}</code> — الرصيد: {{ auth()->user()?->ai_credits_balance }} نقطة.</span>
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('dashboard') }}" class="text-xs bg-white/20 hover:bg-white/30 text-white px-3 py-1 rounded-lg transition">
                        📊 لوحة تحكم العميل
                    </a>
                    <form action="{{ route('admin.switch-back') }}" method="POST">
                        @csrf
                        <button type="submit" class="bg-white text-slate-950 px-3.5 py-1 rounded-lg text-xs font-black hover:bg-amber-100 transition shadow cursor-pointer">
                            🛡️ إنهاء والعودة لحساب السوبر أدمن
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <!-- Navigation Bar -->
        <header class="relative z-50 border-b border-slate-800/80 bg-slate-950/75 backdrop-blur-xl sticky top-0">
            <div class="max-w-7xl mx-auto px-6 h-20 flex items-center justify-between">
                <!-- Brand -->
                <div class="flex items-center gap-8">
                    <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                        <div class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-indigo-500 via-violet-500 to-cyan-400 p-0.5 shadow-lg shadow-indigo-500/25 group-hover:scale-105 transition-transform">
                            <div class="w-full h-full bg-slate-950 rounded-[14px] flex items-center justify-center font-black text-2xl text-indigo-400">
                                👁️
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <span class="text-2xl font-black tracking-tight text-white">Eyes</span>
                                <span class="text-[10px] font-black text-indigo-400 px-2 py-0.5 rounded-full bg-indigo-500/15 border border-indigo-500/30">آيز</span>
                            </div>
                            <span class="text-[10px] text-slate-400 font-medium block">Write, Rank & Be Cited by AI</span>
                        </div>
                    </a>

                    <!-- Nav Links -->
                    <nav class="hidden lg:flex items-center gap-7 text-sm font-bold text-slate-300">
                        <a href="#how-it-works" class="hover:text-white transition">الدايرة المقفولة</a>
                        <a href="{{ route('public.analytics') }}" class="hover:text-white transition text-cyan-300 flex items-center gap-1.5">
                            <span>📊</span>
                            <span>تحليلات موقعك</span>
                        </a>
                        <button type="button" @click="scrollToScanner()" class="hover:text-white transition text-indigo-400 flex items-center gap-1.5 cursor-pointer">
                            <span>⚡</span>
                            <span>الفاحص المجاني</span>
                        </button>
                        <a href="#articles-showcase" class="hover:text-white transition">معرض المقالات</a>
                        <a href="{{ route('pricing') }}" class="hover:text-white transition">الأسعار والباقات</a>
                    </nav>
                </div>

                <!-- Auth / Action Buttons -->
                <div class="flex items-center gap-3">
                    @auth
                        @if (auth()->user()?->is_admin)
                            <form action="{{ route('admin.switch-to-client') }}" method="POST" class="hidden sm:inline">
                                @csrf
                                <button type="submit" title="الانتقال الفوري لتجربة المنصة كعميل عادي"
                                        class="bg-indigo-600/20 hover:bg-indigo-600 text-indigo-300 hover:text-white border border-indigo-500/30 px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer shadow">
                                    <span>👤</span>
                                    <span>تجربة كعميل</span>
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('articles.index') }}" class="text-xs text-indigo-300 bg-indigo-500/10 border border-indigo-500/20 px-3.5 py-2 rounded-xl hover:bg-indigo-500/20 transition font-bold hidden sm:inline-flex items-center gap-1.5">
                            <span>✍️</span>
                            <span>المقالات والمحرر</span>
                        </a>
                        <a href="{{ route('dashboard') }}" class="text-xs text-white bg-indigo-600 hover:bg-indigo-500 px-4 py-2 rounded-xl transition font-black shadow-lg shadow-indigo-600/30 flex items-center gap-1.5">
                            <span>لوحة التحكم</span>
                            <span>←</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="text-xs font-bold text-slate-300 hover:text-white px-3 py-2 rounded-xl transition">
                            تسجيل الدخول
                        </a>
                        <a href="{{ route('register') }}" class="text-xs font-black text-white bg-gradient-to-r from-indigo-600 via-indigo-500 to-cyan-500 hover:from-indigo-500 hover:to-cyan-400 px-4 sm:px-5 py-2.5 rounded-xl shadow-lg shadow-indigo-600/30 transition flex items-center gap-1.5">
                            <span>ابدأ مجاناً</span>
                            <span class="text-[10px] bg-white/20 px-1.5 py-0.5 rounded-full">10 نقاط هدية</span>
                        </a>
                    @endauth
                </div>
            </div>
        </header>

        <!-- Main Content Container -->
        <main class="relative z-10 flex-1">
            <!-- Hero Section -->
            <section class="glow-mesh pt-12 pb-16 lg:pt-20 lg:pb-24 text-center px-4 sm:px-6 max-w-5xl mx-auto">
                <!-- Brand Promo Badge -->
                <div class="inline-flex items-center gap-2.5 px-6 py-2.5 rounded-full bg-slate-900/90 border border-indigo-500/40 text-slate-200 text-sm font-bold mb-8 shadow-xl shadow-indigo-500/10">
                    <span class="w-2.5 h-2.5 rounded-full bg-cyan-400 animate-pulse"></span>
                    <span class="font-black text-cyan-300 text-base tracking-wide">👁️ Eyes — آيز</span>
                    <span class="text-slate-600">|</span>
                    <span class="text-slate-200">المنصة الأولى المتخصصة في الـ SEO والـ GEO الذكي</span>
                </div>

                <!-- Main Brand Headline (Solid High-Contrast Readable Colors & Balanced Flow) -->
                <h1 class="text-3xl sm:text-5xl lg:text-6xl font-black text-white tracking-tight leading-[1.35] sm:leading-[1.3] mb-6 max-w-4xl mx-auto">
                    مع منصة <span class="text-transparent bg-clip-text bg-gradient-to-r from-cyan-300 via-indigo-300 to-amber-300 font-black">Eyes (آيز)</span>..<br class="hidden lg:inline">
                    اجعل محركات الـ AI وجوجل تقتبس موقعك <br class="hidden sm:inline">
                    <span class="text-amber-300">كمصدر أول ومباشر</span> في ChatGPT وPerplexity!
                </h1>

                <!-- Brand Story Subtitle -->
                <p class="max-w-3xl mx-auto text-base sm:text-lg text-slate-200 leading-relaxed sm:leading-loose mb-10 font-normal">
                    منظومة ذكية متكاملة تغلق دائرة النشر بالكامل: تحلل منافسي جوجل وذكاء الـ AI، تصيغ مقالات تتصدر تلقائياً بكتل إجابات مباشرة، تنشرها بنقرة واحدة على WordPress مع مخططات Schema الكاملة، وتصلح فجوات ظهورك على مدار 24 ساعة.
                </p>

                <!-- Primary CTAs -->
                <div class="flex flex-col sm:flex-row items-center justify-center gap-4 mb-16">
                    <button type="button" @click="scrollToScanner()"
                            class="w-full sm:w-auto bg-gradient-to-r from-indigo-500 via-indigo-600 to-cyan-500 hover:from-indigo-400 hover:to-cyan-400 text-white font-black text-base px-8 py-4 rounded-2xl shadow-xl shadow-indigo-600/30 active:scale-[0.98] transition-all flex items-center justify-center gap-3 cursor-pointer">
                        <span class="text-lg">⚡</span>
                        <span>افحص موقعك في الذكاء الاصطناعي مجاناً</span>
                    </button>
                    @auth
                        <a href="{{ route('articles.index') }}"
                           class="w-full sm:w-auto bg-slate-900/90 hover:bg-slate-800 text-slate-100 hover:text-white font-bold text-base px-8 py-4 rounded-2xl border border-slate-700/80 hover:border-indigo-400 active:scale-[0.98] transition-all flex items-center justify-center gap-2 shadow-lg">
                            <span class="text-lg">✍️</span>
                            <span>الدخول لمحرر المقالات</span>
                        </a>
                    @else
                        <a href="{{ route('register') }}"
                           class="w-full sm:w-auto bg-slate-900/90 hover:bg-slate-800 text-slate-100 hover:text-white font-bold text-base px-8 py-4 rounded-2xl border border-slate-700/80 hover:border-indigo-400 active:scale-[0.98] transition-all flex items-center justify-center gap-2 shadow-lg">
                            <span class="text-lg">🚀</span>
                            <span>إنشاء حساب جديد (10 نقاط هدية)</span>
                        </a>
                    @endauth
                </div>

                <!-- Live Interactive Demo Mockup (The Smart Editor & Gauge) -->
                <div id="editor-demo" class="max-w-4xl mx-auto rounded-3xl bg-slate-900/95 border-2 border-indigo-500/40 shadow-2xl shadow-indigo-500/10 overflow-hidden text-right transition">
                    <!-- Window Topbar with Interactive Model/Topic Switcher -->
                    <div class="bg-slate-950 px-6 py-4 border-b border-slate-800/80 flex flex-col sm:flex-row items-center justify-between gap-4">
                        <div class="flex items-center gap-2">
                            <span class="w-3.5 h-3.5 rounded-full bg-rose-500/80 inline-block"></span>
                            <span class="w-3.5 h-3.5 rounded-full bg-amber-500/80 inline-block"></span>
                            <span class="w-3.5 h-3.5 rounded-full bg-emerald-500/80 inline-block"></span>
                            <span class="text-xs sm:text-sm text-slate-400 font-mono mr-2 hidden sm:inline">Eyes Editor — Live Sandbox Demo</span>
                        </div>

                        <!-- Interactive Switcher Tabs -->
                        <div class="flex items-center gap-2 p-1.5 bg-slate-900 rounded-2xl border border-slate-800 text-xs sm:text-sm font-bold">
                            <button type="button" @click="activeTab = 'medical'"
                                    :class="activeTab === 'medical' ? 'bg-indigo-600 text-white shadow-lg' : 'text-slate-400 hover:text-white'"
                                    class="px-4 py-2 rounded-xl transition cursor-pointer active:scale-95">
                                🩺 طبي وتغذية
                            </button>
                            <button type="button" @click="activeTab = 'payment'"
                                    :class="activeTab === 'payment' ? 'bg-indigo-600 text-white shadow-lg' : 'text-slate-400 hover:text-white'"
                                    class="px-4 py-2 rounded-xl transition cursor-pointer active:scale-95">
                                💳 تجارة وبوابات دفع
                            </button>
                            <button type="button" @click="activeTab = 'geo'"
                                    :class="activeTab === 'geo' ? 'bg-indigo-600 text-white shadow-lg' : 'text-slate-400 hover:text-white'"
                                    class="px-4 py-2 rounded-xl transition cursor-pointer active:scale-95">
                                🤖 تقنية و GEO
                            </button>
                        </div>
                    </div>

                    <!-- Window Body Preview (Dynamic Reactive Content) -->
                    <div class="p-6 sm:p-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <!-- Left 2 Cols: Editor Content -->
                        <div class="lg:col-span-2 space-y-4">
                            <div class="p-5 rounded-2xl bg-slate-950 border border-slate-800 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs sm:text-sm text-indigo-400 font-bold block">العنوان المستهدف:</span>
                                    <span class="text-xs px-2.5 py-1 rounded-full bg-indigo-500/10 text-indigo-300 font-bold" x-text="samples[activeTab].badge"></span>
                                </div>
                                <h3 class="text-lg sm:text-xl font-black text-white leading-relaxed" x-text="samples[activeTab].title"></h3>
                            </div>

                            <div class="p-5 rounded-2xl bg-indigo-950/40 border border-indigo-500/40 space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs sm:text-sm text-indigo-300 font-bold flex items-center gap-2">
                                        <span>🎯</span>
                                        <span>كتلة الإجابة المباشرة (Direct-Answer Block للاقتباس في ChatGPT):</span>
                                    </span>
                                    <span class="text-xs text-indigo-400 font-mono"><span x-text="samples[activeTab].words"></span> كلمة (المدى الذهبي 20–80)</span>
                                </div>
                                <p class="text-sm sm:text-base text-slate-200 leading-relaxed font-sans" x-text="'&ldquo;' + samples[activeTab].snippet + '&rdquo;'"></p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2.5 text-xs">
                                <template x-for="sch in samples[activeTab].schemas" :key="sch">
                                    <span class="px-3.5 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-200 font-mono text-xs font-semibold" x-text="sch"></span>
                                </template>
                            </div>
                        </div>

                        <!-- Right 1 Col: Score Gauge & Terms -->
                        <div class="p-6 rounded-2xl bg-slate-950 border border-slate-800 flex flex-col justify-between space-y-5 text-center">
                            <div>
                                <span class="text-sm text-slate-300 font-bold block mb-3">سكور الصدارة اللحظي</span>
                                <div class="w-28 h-28 rounded-full bg-gradient-to-tr from-emerald-500 via-cyan-400 to-indigo-500 p-1 mx-auto shadow-xl shadow-emerald-500/20">
                                    <div class="w-full h-full bg-slate-950 rounded-full flex flex-col items-center justify-center">
                                        <span class="text-4xl font-black text-white" x-text="samples[activeTab].score"></span>
                                        <span class="text-xs text-emerald-400 font-bold mt-0.5" x-text="samples[activeTab].scoreText"></span>
                                    </div>
                                </div>
                            </div>

                            <div class="text-right space-y-2 text-xs sm:text-sm pt-4 border-t border-slate-800">
                                <span class="text-slate-400 font-bold block text-xs mb-2">مصطلحات المنافسين المغطاة:</span>
                                <template x-for="term in samples[activeTab].terms" :key="term.name">
                                    <div class="flex items-center justify-between text-slate-200">
                                        <span x-text="term.name"></span>
                                        <span class="text-emerald-400 font-bold" x-text="term.count"></span>
                                    </div>
                                </template>
                            </div>

                            <!-- Clickable Action Button for WP & Schema Preview -->
                            <button type="button" @click="showWpModal = true"
                                    class="p-3 rounded-2xl bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/30 text-emerald-300 hover:text-white text-xs sm:text-sm font-bold transition flex items-center justify-center gap-2 cursor-pointer shadow-lg shadow-emerald-500/10 active:scale-95">
                                <span>🚀</span>
                                <span>جاهز للنشر الفوري على WordPress (اضغط للمعاينة)</span>
                            </button>
                        </div>
                    </div>

                    <!-- Bottom Bar of the Sandbox -->
                    <div class="bg-slate-950/90 px-6 py-4 border-t border-slate-800/80 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm">
                        <span class="text-slate-300">💡 يمكنك تعديل وتوليد مقالات حية بنفسك من داخل لوحة التحكم.</span>
                        <div class="flex items-center gap-4">
                            <button type="button" @click="activeArticleModal = activeTab"
                                    class="text-indigo-400 hover:text-indigo-300 font-bold underline cursor-pointer text-sm">
                                قراءة المقال الكامل ومخطط Schema ↗
                            </button>
                            @auth
                                <a href="{{ route('articles.index') }}" class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold px-5 py-2.5 rounded-xl transition text-sm">
                                    ✍️ فتح المحرر الكامل
                                </a>
                            @else
                                <a :href="'{{ route('register') }}?niche=' + (activeTab === 'medical' ? 'medical' : (activeTab === 'payment' ? 'ecommerce' : 'tech'))"
                                   class="bg-gradient-to-r from-indigo-600 via-indigo-500 to-cyan-500 hover:from-indigo-500 hover:to-cyan-400 text-white font-black text-sm px-6 py-2.5 rounded-xl shadow-lg shadow-indigo-600/30 transition flex items-center gap-2">
                                    <span>🚀</span>
                                    <span>اشترك في هذا المجال الآن (10 نقاط هدية)</span>
                                </a>
                            @endauth
                        </div>
                    </div>
                </div>
            </section>

            <!-- Features / The Closed Loop Section (Clean, Readable & Polished) -->
            <section id="how-it-works" class="py-24 border-t border-slate-900 max-w-7xl mx-auto px-6">
                <div class="text-center max-w-3xl mx-auto mb-16">
                    <span class="text-sm font-extrabold text-indigo-400 uppercase tracking-widest block mb-2">معمارية النظام المغلق</span>
                    <h2 class="text-3xl sm:text-5xl font-black text-white leading-tight">كيف تغلق منصة Eyes الدائرة لصالح موقعك؟</h2>
                    <p class="text-sm sm:text-base text-slate-300 mt-3 leading-relaxed">
                        أربع خطوات آلية تضمن عدم ضياع أي زائر أو استفسار يبحث عنه عملاؤك. اضغط على أي خطوة للاطلاع على التفاصيل والتجربة:
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- Step 1 -->
                    <div @click="activeStepModal = 1"
                         class="p-8 rounded-3xl bg-slate-900/80 border border-slate-800 hover:border-indigo-500/60 hover:bg-slate-900 transition-all cursor-pointer transform hover:-translate-y-1 flex flex-col justify-between group shadow-xl">
                        <div>
                            <div class="w-14 h-14 rounded-2xl bg-indigo-500/15 border border-indigo-500/30 text-indigo-400 text-2xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                                ✍️
                            </div>
                            <span class="text-xs sm:text-sm font-extrabold text-indigo-400 block mb-1">الخطوة الأولى</span>
                            <h3 class="text-xl font-bold text-white mb-3 group-hover:text-indigo-300 transition">1. اكتب وافحص السكور</h3>
                            <p class="text-sm text-slate-300 leading-relaxed mb-6 font-normal">
                                محرر ذكي يحلل أول 10 منافسين في جوجل، ويمنحك سكور صدارة لحظي من 0 إلى 100 مع إرشادات بالكلمات الناقصة.
                            </p>
                        </div>
                        <div class="pt-4 border-t border-slate-800 flex items-center justify-between text-sm text-indigo-400 font-bold">
                            <span>جرب المحرر وافحص السكور</span>
                            <span class="group-hover:translate-x-[-4px] transition-transform">←</span>
                        </div>
                    </div>

                    <!-- Step 2 -->
                    <div @click="activeStepModal = 2"
                         class="p-8 rounded-3xl bg-slate-900/80 border border-slate-800 hover:border-cyan-500/60 hover:bg-slate-900 transition-all cursor-pointer transform hover:-translate-y-1 flex flex-col justify-between group shadow-xl">
                        <div>
                            <div class="w-14 h-14 rounded-2xl bg-cyan-500/15 border border-cyan-500/30 text-cyan-400 text-2xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                                🚀
                            </div>
                            <span class="text-xs sm:text-sm font-extrabold text-cyan-400 block mb-1">الخطوة الثانية</span>
                            <h3 class="text-xl font-bold text-white mb-3 group-hover:text-cyan-300 transition">2. انشر بنقرة زر</h3>
                            <p class="text-sm text-slate-300 leading-relaxed mb-6 font-normal">
                                ربط مباشر بـ WordPress REST API، مع حقن تلقائي لمخططات الـ Schema JSON-LD (Article و FAQPage و Organization).
                            </p>
                        </div>
                        <div class="pt-4 border-t border-slate-800 flex items-center justify-between text-sm text-cyan-400 font-bold">
                            <span>معاينة كود النشر و Schema</span>
                            <span class="group-hover:translate-x-[-4px] transition-transform">←</span>
                        </div>
                    </div>

                    <!-- Step 3 -->
                    <div @click="scrollToScanner()"
                         class="p-8 rounded-3xl bg-slate-900/80 border border-slate-800 hover:border-violet-500/60 hover:bg-slate-900 transition-all cursor-pointer transform hover:-translate-y-1 flex flex-col justify-between group shadow-xl">
                        <div>
                            <div class="w-14 h-14 rounded-2xl bg-violet-500/15 border border-violet-500/30 text-violet-400 text-2xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                                📡
                            </div>
                            <span class="text-xs sm:text-sm font-extrabold text-violet-400 block mb-1">الخطوة الثالثة</span>
                            <h3 class="text-xl font-bold text-white mb-3 group-hover:text-violet-300 transition">3. رصد الاستشهاد بالـ AI</h3>
                            <p class="text-sm text-slate-300 leading-relaxed mb-6 font-normal">
                                فحص دوري يومي لأسئلة عملائك في ChatGPT وPerplexity، ومطابقة ما إذا كان موقعك مقتبساً برابط حقيقي (Citation Link).
                            </p>
                        </div>
                        <div class="pt-4 border-t border-slate-800 flex items-center justify-between text-sm text-violet-400 font-bold">
                            <span>افحص استشهاد موقعك الآن ⚡</span>
                            <span class="group-hover:translate-x-[-4px] transition-transform">←</span>
                        </div>
                    </div>

                    <!-- Step 4 -->
                    <div @click="activeStepModal = 4"
                         class="p-8 rounded-3xl bg-slate-900/80 border border-slate-800 hover:border-emerald-500/60 hover:bg-slate-900 transition-all cursor-pointer transform hover:-translate-y-1 flex flex-col justify-between group shadow-xl">
                        <div>
                            <div class="w-14 h-14 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 text-2xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                                🔄
                            </div>
                            <span class="text-xs sm:text-sm font-extrabold text-emerald-400 block mb-1">الخطوة الرابعة</span>
                            <h3 class="text-xl font-bold text-white mb-3 group-hover:text-emerald-300 transition">4. الإصلاح الذاتي التلقائي</h3>
                            <p class="text-sm text-slate-300 leading-relaxed mb-6 font-normal">
                                عند غياب موقعك عن إجابة الـ AI، يولد النظام فقرة الإجابة المباشرة، يحدث المقال على ووردبريس، ويعيد الفحص خلال 48 ساعة.
                            </p>
                        </div>
                        <div class="pt-4 border-t border-slate-800 flex items-center justify-between text-sm text-emerald-400 font-bold">
                            <span>شاهد كيف تُغلق الدائرة</span>
                            <span class="group-hover:translate-x-[-4px] transition-transform">←</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Free Citation Scanner Section -->
            <section id="scanner" class="py-16 bg-slate-900/40 border-y border-slate-800/80 scroll-mt-24">
                <livewire:public.free-citation-scanner />
            </section>

            <!-- Articles Showcase Section (With Full Article Viewers) -->
            <section id="articles-showcase" class="py-24 max-w-7xl mx-auto px-6">
                <div class="text-center max-w-3xl mx-auto mb-16">
                    <span class="text-sm font-extrabold text-indigo-400 uppercase tracking-widest block mb-2">معرض النماذج المتصدرة</span>
                    <h2 class="text-3xl sm:text-5xl font-black text-white leading-tight">كيف تبدو المقالات المصنوعة بتقنية Eyes؟</h2>
                    <p class="text-sm sm:text-base text-slate-300 mt-3 leading-relaxed">
                        نماذج واقعية من مقالات تم تحسينها عبر المنصة، تتصدر نتائج البحث وتقتبسها خوارزميات ChatGPT و Perplexity. اضغط على أي نموذج لقراءته بالكامل مع كود Schema:
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <!-- Showcase Card 1 -->
                    <div @click="activeArticleModal = 'medical'"
                         class="p-8 rounded-3xl bg-slate-900/90 border border-slate-800 hover:border-indigo-500/60 hover:bg-slate-900 transition-all cursor-pointer transform hover:-translate-y-1 flex flex-col justify-between space-y-6 group shadow-xl">
                        <div class="space-y-4 text-right">
                            <div class="flex items-center justify-between">
                                <span class="px-3.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 text-xs font-bold">
                                    طبي / تغذية علاجية
                                </span>
                                <div class="flex items-center gap-1.5 text-sm text-slate-400">
                                    <span class="font-extrabold text-white text-base">96</span> / 100 سكور
                                </div>
                            </div>
                            <h3 class="text-lg sm:text-xl font-black text-white leading-snug group-hover:text-indigo-300 transition">
                                تفتيت الدهون بالتبريد: الدليل الطبي الكامل للنتائج والأسعار
                            </h3>
                            <p class="text-sm text-slate-300 leading-relaxed font-normal">
                                تم تصميمه بكتلة إجابة مباشرة مكونة من 45 كلمة تشرح آلية الـ Cryolipolysis، مع جدول مقارنة مقتبس كلياً في Google AI Overview.
                            </p>
                            <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800/80 text-xs sm:text-sm text-slate-200 leading-relaxed">
                                <span class="text-indigo-400 font-bold block mb-1">الاستشهاد المرصود:</span>
                                "مستشهد به في ChatGPT Search و Perplexity برابط مصدر أول"
                            </div>
                        </div>

                        <div class="pt-5 border-t border-slate-800 flex items-center justify-between text-sm text-indigo-400 font-bold">
                            <span>👁️ قراءة المقال الكامل ومخطط Schema</span>
                            <span class="group-hover:translate-x-[-4px] transition-transform">←</span>
                        </div>
                    </div>

                    <!-- Showcase Card 2 -->
                    <div @click="activeArticleModal = 'payment'"
                         class="p-8 rounded-3xl bg-slate-900/90 border border-slate-800 hover:border-cyan-500/60 hover:bg-slate-900 transition-all cursor-pointer transform hover:-translate-y-1 flex flex-col justify-between space-y-6 group shadow-xl">
                        <div class="space-y-4 text-right">
                            <div class="flex items-center justify-between">
                                <span class="px-3.5 py-1 rounded-full bg-cyan-500/10 text-cyan-400 border border-cyan-500/20 text-xs font-bold">
                                    سيو وتجارة إلكترونية
                                </span>
                                <div class="flex items-center gap-1.5 text-sm text-slate-400">
                                    <span class="font-extrabold text-white text-base">94</span> / 100 سكور
                                </div>
                            </div>
                            <h3 class="text-lg sm:text-xl font-black text-white leading-snug group-hover:text-cyan-300 transition">
                                أفضل بوابات الدفع الإلكتروني في مصر للمتاجر والشركات
                            </h3>
                            <p class="text-sm text-slate-300 leading-relaxed font-normal">
                                تحليل شامل لمقارنة فواتيرك وPaymob وInstaPay والعمولات، منظم بأسلوب المقارنة (X vs Y) المفضل لمحركات الذكاء الاصطناعي.
                            </p>
                            <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800/80 text-xs sm:text-sm text-slate-200 leading-relaxed">
                                <span class="text-cyan-400 font-bold block mb-1">الاستشهاد المرصود:</span>
                                "مقتبس في إجابات أسئلة المقارنة كأفضل ملخص محايد"
                            </div>
                        </div>

                        <div class="pt-5 border-t border-slate-800 flex items-center justify-between text-sm text-cyan-400 font-bold">
                            <span>👁️ قراءة المقال الكامل ومخطط Schema</span>
                            <span class="group-hover:translate-x-[-4px] transition-transform">←</span>
                        </div>
                    </div>

                    <!-- Showcase Card 3 -->
                    <div @click="activeArticleModal = 'geo'"
                         class="p-8 rounded-3xl bg-slate-900/90 border border-slate-800 hover:border-violet-500/60 hover:bg-slate-900 transition-all cursor-pointer transform hover:-translate-y-1 flex flex-col justify-between space-y-6 group shadow-xl">
                        <div class="space-y-4 text-right">
                            <div class="flex items-center justify-between">
                                <span class="px-3.5 py-1 rounded-full bg-violet-500/10 text-violet-400 border border-violet-500/20 text-xs font-bold">
                                    تقنية وبرمجيات
                                </span>
                                <div class="flex items-center gap-1.5 text-sm text-slate-400">
                                    <span class="font-extrabold text-white text-base">95</span> / 100 سكور
                                </div>
                            </div>
                            <h3 class="text-lg sm:text-xl font-black text-white leading-snug group-hover:text-violet-300 transition">
                                ما هو الـ GEO وكيف تؤهل موقعك للظهور في نماذج الـ LLM؟
                            </h3>
                            <p class="text-sm text-slate-300 leading-relaxed font-normal">
                                أول مقال عربي يشرح معايير Generative Engine Optimization، مصمم بتنسيق مستندات llms.txt المدعومة في محركات البحث الذكية.
                            </p>
                            <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800/80 text-xs sm:text-sm text-slate-200 leading-relaxed">
                                <span class="text-violet-400 font-bold block mb-1">الاستشهاد المرصود:</span>
                                "المصدر العربي المعتمد لتعريف مصطلح الـ GEO"
                            </div>
                        </div>

                        <div class="pt-5 border-t border-slate-800 flex items-center justify-between text-sm text-violet-400 font-bold">
                            <span>👁️ قراءة المقال الكامل ومخطط Schema</span>
                            <span class="group-hover:translate-x-[-4px] transition-transform">←</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Niche Selector Section Before Pricing -->
            <section id="choose-niche" class="py-20 border-t border-slate-900 max-w-6xl mx-auto px-6">
                <div class="text-center max-w-3xl mx-auto mb-12">
                    <span class="text-sm font-extrabold text-cyan-400 uppercase tracking-widest block mb-2">تخصيص الذكاء الاصطناعي والـ Schema</span>
                    <h2 class="text-3xl sm:text-4xl font-black text-white leading-tight">🎯 اختر مجال موقعك قبل الاشتراك</h2>
                    <p class="text-sm sm:text-base text-slate-300 mt-3 leading-relaxed">
                        يضبط نظام Eyes قواعد الصياغة، معايير الخبرة والموثوقية (E-E-A-T)، ومخططات البيانات المهيكلة (Schema JSON-LD) تلقائياً وفقاً لتخصص موقعك.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach (\App\Models\Project::NICHES as $key => $n)
                        <button type="button" @click="selectedNiche = '{{ $key }}'"
                                :class="selectedNiche === '{{ $key }}' ? 'bg-indigo-600/25 border-indigo-500 text-white shadow-xl shadow-indigo-500/15' : 'bg-slate-900/70 border-slate-800 text-slate-300 hover:border-slate-700 hover:text-white'"
                                class="p-5 rounded-2xl border text-right transition-all cursor-pointer active:scale-[0.98] flex flex-col justify-between gap-2">
                            <div class="flex items-center justify-between w-full">
                                <div class="flex items-center gap-2.5">
                                    <span class="text-2xl">{{ $n['icon'] }}</span>
                                    <span class="text-base font-black">{{ $n['name'] }}</span>
                                </div>
                                <span x-show="selectedNiche === '{{ $key }}'" class="text-xs bg-indigo-500 text-white px-2.5 py-0.5 rounded-full font-bold">✓ مختار</span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-400 leading-relaxed">{{ $n['desc'] }}</p>
                        </button>
                    @endforeach
                </div>

                <div class="mt-8 text-center">
                    <a :href="'{{ route('pricing') }}?niche=' + selectedNiche"
                       class="inline-flex items-center gap-2.5 bg-gradient-to-r from-indigo-600 via-indigo-500 to-cyan-500 hover:from-indigo-500 hover:to-cyan-400 text-white font-black text-sm sm:text-base px-8 py-4 rounded-2xl shadow-xl shadow-indigo-600/30 active:scale-[0.98] transition-all">
                        <span>🚀</span>
                        <span>متابعة للاشتراك والباقات بهذا المجال</span>
                    </a>
                </div>
            </section>

            <!-- Pricing Preview Section on Homepage -->
            <section id="pricing" class="py-24 border-t border-slate-900 max-w-7xl mx-auto px-6">
                <div class="text-center max-w-3xl mx-auto mb-16">
                    <span class="text-sm font-extrabold text-indigo-400 uppercase tracking-widest block mb-2">خطط الاشتراك المرنة</span>
                    <h2 class="text-3xl sm:text-5xl font-black text-white leading-tight">ابدأ بصدارة مجالك بأقل تكلفة بالجنيه المصري</h2>
                    <p class="text-sm sm:text-base text-slate-300 mt-3 leading-relaxed">
                        دفع محلي عبر فواتيرك، فودافون كاش، الكروت البنكية، أو إنستاباي، دون الحاجة لكروت دولارية.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-stretch">
                    <!-- Basic -->
                    <div class="p-8 rounded-3xl bg-slate-900/70 border border-slate-800 flex flex-col justify-between shadow-xl">
                        <div class="space-y-6 text-right">
                            <div>
                                <h3 class="text-xl font-black text-white mb-1">أساسي (Basic)</h3>
                                <div class="flex items-baseline gap-1.5 mt-3">
                                    <span class="text-5xl font-black text-white">99</span>
                                    <span class="text-sm text-slate-400 font-bold">ج.م / شهرياً</span>
                                </div>
                            </div>
                            <div class="pt-6 border-t border-slate-800 space-y-3.5 text-sm text-slate-200">
                                <div class="flex items-center gap-2.5">✓ <strong>10</strong> مقالات متصدرة شهرياً</div>
                                <div class="flex items-center gap-2.5">✓ <strong>100</strong> نقطة ذكاء اصطناعي</div>
                                <div class="flex items-center gap-2.5">✓ المحرر الذكي وسكور الصدارة اللحظي</div>
                                <div class="flex items-center gap-2.5">✓ موقع ومدونة واحدة متصلة</div>
                            </div>
                        </div>
                        <div class="pt-8">
                            <a href="{{ route('pricing') }}" class="block w-full text-center py-3.5 rounded-2xl bg-slate-800 hover:bg-slate-700 text-white font-bold text-sm border border-slate-700 transition active:scale-95">
                                اشترك في باقة أساسي
                            </a>
                        </div>
                    </div>

                    <!-- Pro (Featured) -->
                    <div class="p-8 rounded-3xl bg-gradient-to-b from-indigo-950/80 to-slate-900 border-2 border-indigo-500 shadow-2xl shadow-indigo-500/20 lg:scale-105 z-10 flex flex-col justify-between relative">
                        <div class="absolute -top-3.5 right-1/2 translate-x-1/2 bg-gradient-to-r from-indigo-500 to-cyan-500 text-white font-black text-xs px-5 py-1 rounded-full shadow-lg">
                            الأكثر طلباً ⭐
                        </div>
                        <div class="space-y-6 text-right">
                            <div>
                                <h3 class="text-xl font-black text-white mb-1">برو (Pro)</h3>
                                <div class="flex items-baseline gap-1.5 mt-3">
                                    <span class="text-5xl font-black text-white">249</span>
                                    <span class="text-sm text-slate-400 font-bold">ج.م / شهرياً</span>
                                </div>
                            </div>
                            <div class="pt-6 border-t border-slate-800 space-y-3.5 text-sm text-slate-200">
                                <div class="flex items-center gap-2.5">✓ <strong>40</strong> مقالاً متصدراً شهرياً</div>
                                <div class="flex items-center gap-2.5">✓ <strong>500</strong> نقطة ذكاء اصطناعي</div>
                                <div class="flex items-center gap-2.5">✓ <strong>25</strong> سؤال رصد GEO يومياً</div>
                                <div class="flex items-center gap-2.5">✓ النشر الفوري على ووردبريس مع Schema</div>
                                <div class="flex items-center gap-2.5">✓ الدايرة المقفولة للإصلاح الذاتي</div>
                                <div class="flex items-center gap-2.5">✓ 3 مواقع متصلة</div>
                            </div>
                        </div>
                        <div class="pt-8">
                            <a href="{{ route('pricing') }}" class="block w-full text-center py-4 rounded-2xl bg-gradient-to-r from-indigo-600 via-indigo-500 to-cyan-500 hover:from-indigo-500 hover:to-cyan-400 text-white font-black text-sm shadow-xl shadow-indigo-600/30 transition active:scale-95">
                                اشترك في باقة برو الآن
                            </a>
                        </div>
                    </div>

                    <!-- Business -->
                    <div class="p-8 rounded-3xl bg-slate-900/70 border border-slate-800 flex flex-col justify-between shadow-xl">
                        <div class="space-y-6 text-right">
                            <div>
                                <h3 class="text-xl font-black text-white mb-1">أعمال ووكالات (Business)</h3>
                                <div class="flex items-baseline gap-1.5 mt-3">
                                    <span class="text-5xl font-black text-white">499</span>
                                    <span class="text-sm text-slate-400 font-bold">ج.م / شهرياً</span>
                                </div>
                            </div>
                            <div class="pt-6 border-t border-slate-800 space-y-3.5 text-sm text-slate-200">
                                <div class="flex items-center gap-2.5">✓ <strong>150</strong> مقالاً متصدراً شهرياً</div>
                                <div class="flex items-center gap-2.5">✓ <strong>2,000</strong> نقطة ذكاء اصطناعي</div>
                                <div class="flex items-center gap-2.5">✓ <strong>100</strong> سؤال رصد GEO يومياً</div>
                                <div class="flex items-center gap-2.5">✓ 10 مواقع ومدونات متصلة</div>
                                <div class="flex items-center gap-2.5">✓ دعم فني مخصص وأولوية في المعالجة</div>
                            </div>
                        </div>
                        <div class="pt-8">
                            <a href="{{ route('pricing') }}" class="block w-full text-center py-3.5 rounded-2xl bg-slate-800 hover:bg-slate-700 text-white font-bold text-sm border border-slate-700 transition active:scale-95">
                                اشترك في باقة الأعمال
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <!-- ============================================================== -->
        <!-- Interactive Modals for Live Engagement                          -->
        <!-- ============================================================== -->

        <!-- 1. Step 1 Modal (The Smart Editor & Real-time Scoring) -->
        <div x-cloak x-show="activeStepModal === 1" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/85 backdrop-blur-md animate-fade-in"
             @keydown.escape.window="activeStepModal = null">
            <div class="w-full max-w-2xl bg-slate-900 border border-indigo-500/40 rounded-3xl p-6 sm:p-8 shadow-2xl relative text-right"
                 @click.outside="activeStepModal = null">
                <button type="button" @click="activeStepModal = null" class="absolute top-6 left-6 text-slate-400 hover:text-white text-lg cursor-pointer">✕</button>

                <div class="flex items-center gap-3 mb-6">
                    <span class="text-3xl">✍️</span>
                    <div>
                        <h3 class="text-xl font-black text-white">الخطوة الأولى: اكتب وافحص السكور اللحظي</h3>
                        <span class="text-xs text-indigo-400 font-semibold">محرر ذكي يعتمد على تحليل أفضل 10 نتائج في Google</span>
                    </div>
                </div>

                <div class="space-y-4 text-sm sm:text-base text-slate-200 leading-relaxed">
                    <p>
                        عند إدخال كلمتك المفتاحية المستهدفة، يسحب محرك **Eyes** فورياً المقالات العشر الأولى في جوجل، ويحلل:
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-5 rounded-2xl bg-slate-950 border border-slate-800 text-slate-200 text-sm">
                        <div class="flex items-center gap-2.5">✓ كثافة وتوزيع المصطلحات الدلالية (LSI)</div>
                        <div class="flex items-center gap-2.5">✓ عدد الكلمات المثالي لتجاوز المنافسين</div>
                        <div class="flex items-center gap-2.5">✓ صياغة كتلة الإجابة المباشرة (Direct-Answer)</div>
                        <div class="flex items-center gap-2.5">✓ مخططات Schema التي يفضلها الذكاء الاصطناعي</div>
                    </div>
                    <p>
                        كل كلمة تكتبها تُحدث سكور الصدارة من <strong>0 إلى 100</strong> باللون الأخضر في الوقت الفعلي حتى تصل لنسبة تفوق مضمونة!
                    </p>
                </div>

                <div class="mt-8 pt-6 border-t border-slate-800 flex items-center justify-end gap-3">
                    <button type="button" @click="activeStepModal = null" class="px-5 py-2.5 rounded-xl bg-slate-800 text-slate-300 hover:text-white text-sm font-bold">إغلاق</button>
                    @auth
                        <a href="{{ route('articles.index') }}" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-bold shadow-lg shadow-indigo-600/30">فتح محرر المقالات الآن ✍️</a>
                    @else
                        <a href="{{ route('register') }}" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-bold shadow-lg shadow-indigo-600/30">ابدأ تجربة المحرر (10 نقاط مجاناً) 🚀</a>
                    @endauth
                </div>
            </div>
        </div>

        <!-- 2. Step 2 Modal & WordPress Publish Preview -->
        <div x-cloak x-show="activeStepModal === 2 || showWpModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/85 backdrop-blur-md animate-fade-in"
             @keydown.escape.window="activeStepModal = null; showWpModal = false">
            <div class="w-full max-w-2xl bg-slate-900 border border-cyan-500/40 rounded-3xl p-6 sm:p-8 shadow-2xl relative text-right"
                 @click.outside="activeStepModal = null; showWpModal = false">
                <button type="button" @click="activeStepModal = null; showWpModal = false" class="absolute top-6 left-6 text-slate-400 hover:text-white text-lg cursor-pointer">✕</button>

                <div class="flex items-center gap-3 mb-6">
                    <span class="text-3xl">🚀</span>
                    <div>
                        <h3 class="text-xl font-black text-white">الخطوة الثانية: انشر بنقرة زر على WordPress</h3>
                        <span class="text-xs text-cyan-400 font-semibold">ربط REST API موثوق مع حقن تلقائي لبيانات الـ Schema JSON-LD</span>
                    </div>
                </div>

                <div class="space-y-4 text-sm sm:text-base text-slate-200 leading-relaxed">
                    <p>
                        لا حاجة لنسخ ولصق المقال يدوياً! بمجرد اكتمال السكور، اضغط <strong>نشر فوري</strong> ليتم إرساله كمسودة أو منشور رسمي في موقع ووردبريس مع حقول الـ Meta ومخططات Schema المترابطة:
                    </p>

                    <div class="relative p-5 rounded-2xl bg-slate-950 border border-slate-800 text-left font-mono text-xs sm:text-sm text-cyan-300 overflow-x-auto" dir="ltr">
                        <button type="button" @click="copyCode(document.getElementById('schema-code').innerText)"
                                class="absolute top-3 right-3 bg-slate-800 hover:bg-slate-700 text-white px-3.5 py-1.5 rounded-lg text-xs font-sans font-bold flex items-center gap-1.5 cursor-pointer">
                            <span x-text="copied ? '✓ تم النسخ' : '📋 نسخ الكود'"></span>
                        </button>
@verbatim
<pre id="schema-code">&lt;script type="application/ld+json"&gt;
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "Article",
      "headline": "الدليل الشامل لأحدث تقنيات تفتيت الدهون بالتبريد",
      "inLanguage": "ar",
      "speakable": {
        "@type": "SpeakableSpecification",
        "cssSelector": [".direct-answer-block"]
      }
    },
    {
      "@type": "FAQPage",
      "mainEntity": [
        {
          "@type": "Question",
          "name": "هل تفتيت الدهون بالتبريد إجراء جراحي؟",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "لا، يعد إجراءً غير جراحي معتمد دون جراحة أو تخدير."
          }
        }
      ]
    }
  ]
}
&lt;/script&gt;</pre>
@endverbatim
                    </div>
                </div>

                <div class="mt-8 pt-6 border-t border-slate-800 flex items-center justify-end gap-3">
                    <button type="button" @click="activeStepModal = null; showWpModal = false" class="px-5 py-2.5 rounded-xl bg-slate-800 text-slate-300 hover:text-white text-xs font-bold">إغلاق</button>
                    @auth
                        <a href="{{ route('dashboard') }}" class="px-6 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold">ربط موقع ووردبريس الآن ⚡</a>
                    @else
                        <a href="{{ route('register') }}" class="px-6 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold">اشترك وابدأ النشر التلقائي 🚀</a>
                    @endauth
                </div>
            </div>
        </div>

        <!-- 4. Step 4 Modal (The 48-Hour Automated Remediation Loop) -->
        <div x-cloak x-show="activeStepModal === 4" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/85 backdrop-blur-md animate-fade-in"
             @keydown.escape.window="activeStepModal = null">
            <div class="w-full max-w-2xl bg-slate-900 border border-emerald-500/40 rounded-3xl p-6 sm:p-8 shadow-2xl relative text-right"
                 @click.outside="activeStepModal = null">
                <button type="button" @click="activeStepModal = null" class="absolute top-6 left-6 text-slate-400 hover:text-white text-lg cursor-pointer">✕</button>

                <div class="flex items-center gap-3 mb-6">
                    <span class="text-3xl">🔄</span>
                    <div>
                        <h3 class="text-xl font-black text-white">الخطوة الرابعة: الإصلاح الذاتي التلقائي (الدايرة المقفولة)</h3>
                        <span class="text-xs text-emerald-400 font-semibold">الميزة التنافسية الحصرية لمنصة Eyes</span>
                    </div>
                </div>

                <div class="space-y-4 text-sm sm:text-base text-slate-200 leading-relaxed">
                    <p>
                        ماذا يحدث عندما لا يستشهد ChatGPT أو Perplexity بموقعك في أحد الأسئلة الحيوية لعملائك؟
                    </p>

                    <div class="space-y-4 p-6 rounded-2xl bg-slate-950 border border-slate-800 text-slate-200 text-sm">
                        <div class="flex items-start gap-3">
                            <span class="w-7 h-7 rounded-full bg-rose-500/20 text-rose-400 flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">1</span>
                            <p>يرصد النظام غياب موقعك عن إجابة الذكاء الاصطناعي ويسجل الاستشهاد لصالح المنافسين.</p>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="w-7 h-7 rounded-full bg-amber-500/20 text-amber-400 flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">2</span>
                            <p>يولد محرك الـ AI تلقائياً فقرة إجابة مباشرة بديلة ومحسنة تفوق صياغة المنافس (Direct-Answer Block).</p>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="w-7 h-7 rounded-full bg-cyan-500/20 text-cyan-400 flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">3</span>
                            <p>يتم تحديث المقال فورياً على ووردبريس مع تصحيح حقول Schema دون أي تدخل بشري.</p>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="w-7 h-7 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">4</span>
                            <p>يعيد النظام فحص السؤال بعد 48 ساعة للتأكد من انتقال الاستشهاد الرسمي إلى موقعك.</p>
                        </div>
                    </div>
                </div>

                <div class="mt-8 pt-6 border-t border-slate-800 flex items-center justify-end gap-3">
                    <button type="button" @click="activeStepModal = null" class="px-5 py-2.5 rounded-xl bg-slate-800 text-slate-300 hover:text-white text-xs font-bold">إغلاق</button>
                    <a href="{{ route('pricing') }}" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold">تفعيل ميزة الإصلاح الذاتي الآن ⚡</a>
                </div>
            </div>
        </div>

        <!-- 5. Full Article Reader Modal (Articles Showcase Viewer) -->
        <div x-cloak x-show="activeArticleModal !== null" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/85 backdrop-blur-md animate-fade-in"
             @keydown.escape.window="activeArticleModal = null">
            <div class="w-full max-w-3xl max-h-[90vh] bg-slate-900 border border-indigo-500/40 rounded-3xl p-6 sm:p-8 shadow-2xl relative text-right flex flex-col justify-between overflow-hidden"
                 @click.outside="activeArticleModal = null">
                <button type="button" @click="activeArticleModal = null" class="absolute top-6 left-6 text-slate-400 hover:text-white text-lg cursor-pointer">✕</button>

                <!-- Modal Header -->
                <div class="mb-4 pb-4 border-b border-slate-800 shrink-0">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="px-3 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 text-xs font-bold"
                              x-text="activeArticleModal ? samples[activeArticleModal].badge : ''"></span>
                        <span class="text-xs text-slate-400">سكور الصدارة: <strong class="text-white" x-text="activeArticleModal ? samples[activeArticleModal].score : ''"></strong> / 100</span>
                    </div>
                    <h3 class="text-lg sm:text-2xl font-black text-white leading-snug"
                        x-text="activeArticleModal ? samples[activeArticleModal].title : ''"></h3>
                </div>

                <!-- Scrollable Article Content -->
                <div class="space-y-6 text-sm sm:text-base text-slate-200 leading-relaxed overflow-y-auto pr-2 pl-4 py-2">
                    <!-- Direct Answer Box -->
                    <div class="p-5 sm:p-6 rounded-2xl bg-indigo-950/60 border border-indigo-500/40 space-y-2.5">
                        <div class="flex items-center justify-between text-indigo-300 font-bold text-sm">
                            <span class="flex items-center gap-2">🎯 كتلة الإجابة المباشرة (Direct-Answer Block):</span>
                            <span class="font-mono text-xs text-indigo-400">مقتبس في إجابات الذكاء الاصطناعي</span>
                        </div>
                        <p class="text-sm sm:text-base text-slate-200 leading-relaxed font-sans"
                           x-text="activeArticleModal ? samples[activeArticleModal].snippet : ''"></p>
                    </div>

                    <!-- Article Body Preview -->
                    <div class="space-y-5 text-sm text-slate-200">
                        <h4 class="text-base font-bold text-white border-r-4 border-indigo-500 pr-3">1. مقدمة وأهمية الموضوع</h4>
                        <p class="leading-relaxed">
                            يعتمد نجاح المقالات في عصر الـ Generative Engine Optimization (GEO) على الإجابة عن استفسار الباحث بشكل مباشر وموجز في أول 50 كلمة، مع تدعيم المقال بالحقائق الموثقة والأرقام التي تبحث عنها خوارزميات محركات البحث الذكية.
                        </p>

                        <h4 class="text-base font-bold text-white border-r-4 border-indigo-500 pr-3">2. الأسئلة الشائعة ومخطط FAQ Schema</h4>
                        <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 space-y-2">
                            <div class="font-bold text-white">س: ما الفارق الأساسي بين السيو التقليدي والـ GEO؟</div>
                            <div class="text-slate-300 leading-relaxed">ج: السيو يركز على ترتيب الروابط الزرقاء في محرك البحث، بينما الـ GEO يركز على أن يُصبح مقالك هو المصدر المباشر الذي يعتمد عليه روبوت الذكاء الاصطناعي في صياغة إجابته.</div>
                        </div>

                        <h4 class="text-base font-bold text-white border-r-4 border-indigo-500 pr-3">3. المخطط الهيكلي (Schema JSON-LD) المحقون تلقائياً</h4>
@verbatim
                        <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 text-left font-mono text-xs sm:text-sm text-indigo-300 overflow-x-auto" dir="ltr">
                            {"@context":"https://schema.org","@type":"Article","speakable":{"cssSelector":[".direct-answer-block"]}}
                        </div>
@endverbatim
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="mt-4 pt-4 border-t border-slate-800 flex items-center justify-between shrink-0">
                    <span class="text-xs text-slate-400">مقال نموذجي مُحسن بتقنية منصة Eyes</span>
                    <div class="flex items-center gap-3">
                        <button type="button" @click="activeArticleModal = null" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 hover:text-white text-xs font-bold">إغلاق</button>
                        @auth
                            <a href="{{ route('articles.index') }}" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold">إنشاء مقال مماثل في حسابك ✍️</a>
                        @else
                            <a href="{{ route('register') }}" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold">ابدأ كتابة مقالك المتصدر 🚀</a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer class="relative z-10 border-t border-slate-900 py-10 bg-slate-950 text-xs text-slate-500">
            <div class="max-w-7xl mx-auto px-6 flex flex-col sm:flex-row items-center justify-between gap-6 text-center sm:text-right">
                <div>
                    <div class="flex items-center justify-center sm:justify-start gap-2 mb-2">
                        <span class="text-lg">👁️</span>
                        <span class="text-base font-black text-white">Eyes — آيز</span>
                        <span class="text-[10px] text-indigo-400 px-2 py-0.5 rounded-full bg-indigo-500/10 border border-indigo-500/20 font-bold">SEO & GEO</span>
                    </div>
                    <p class="text-slate-400 text-xs">منصة السيو وإجابات الذكاء الاصطناعي الأولى في مصر والشرق الأوسط.</p>
                </div>

                <div class="flex items-center gap-6 text-slate-400">
                    <a href="{{ route('pricing') }}" class="hover:text-white transition">الأسعار والباقات</a>
                    <button type="button" @click="scrollToScanner()" class="hover:text-white transition cursor-pointer">الفاحص المجاني</button>
                    <a href="/health" target="_blank" class="hover:text-emerald-400 transition flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        <span>حالة النظام</span>
                    </a>
                    <a href="{{ route('login') }}" class="hover:text-white transition">دخول</a>
                </div>

                <p>© {{ date('Y') }} منصة Eyes (آيز) — جميع الحقوق محفوظة.</p>
            </div>
        </footer>

        @livewireScripts
    </body>
</html>
