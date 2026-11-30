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
        </style>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
        @livewireStyles
    </head>
    <body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col justify-between selection:bg-indigo-500 selection:text-white antialiased">
        <!-- Ambient Cyber Background -->
        <div class="fixed inset-0 overflow-hidden pointer-events-none z-0">
            <div class="absolute -top-40 right-1/4 w-[32rem] h-[32rem] bg-indigo-600/20 rounded-full blur-[128px]"></div>
            <div class="absolute top-1/3 -left-20 w-[28rem] h-[28rem] bg-cyan-500/15 rounded-full blur-[128px]"></div>
            <div class="absolute bottom-10 left-1/3 w-[36rem] h-[36rem] bg-violet-600/15 rounded-full blur-[140px]"></div>
        </div>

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
                    <nav class="hidden lg:flex items-center gap-6 text-xs font-bold text-slate-300">
                        <a href="#features" class="hover:text-white transition">المميزات</a>
                        <a href="#how-it-works" class="hover:text-white transition">الدايرة المقفولة</a>
                        <a href="#scanner" class="hover:text-white transition text-indigo-400 flex items-center gap-1">
                            <span>⚡</span>
                            <span>الفاحص المجاني</span>
                        </a>
                        <a href="#articles-showcase" class="hover:text-white transition">معرض المقالات المتصدرة</a>
                        <a href="{{ route('pricing') }}" class="hover:text-white transition">الأسعار والباقات</a>
                    </nav>
                </div>

                <!-- Auth / Action Buttons -->
                <div class="flex items-center gap-3">
                    @auth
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
            <section class="glow-mesh pt-12 pb-20 lg:pt-20 lg:pb-28 text-center px-6 max-w-6xl mx-auto">
                <!-- Badge -->
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-gradient-to-r from-indigo-500/10 via-cyan-500/10 to-indigo-500/10 border border-indigo-500/30 text-indigo-300 text-xs sm:text-sm font-bold mb-8 shadow-inner animate-fade-in">
                    <span class="w-2 h-2 rounded-full bg-cyan-400 animate-ping"></span>
                    <span>المنصة العربية الأولى المتخصصة في الـ SEO والـ GEO (Generative Engine Optimization)</span>
                </div>

                <!-- Main Title -->
                <h1 class="text-4xl sm:text-6xl lg:text-7xl font-black tracking-tight leading-tight sm:leading-tight lg:leading-tight mb-8">
                    لا تكتفِ بتصدر جوجل.. <br class="hidden sm:inline">
                    اجعل <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 via-cyan-400 to-violet-400">ChatGPT و Perplexity</span> <br>
                    يستشهدان بموقعك <span class="text-transparent bg-clip-text bg-gradient-to-r from-amber-300 via-emerald-400 to-cyan-300">كمصدر أول!</span>
                </h1>

                <!-- Subtitle -->
                <p class="max-w-3xl mx-auto text-base sm:text-lg lg:text-xl text-slate-300 leading-relaxed mb-10 font-normal">
                    منصة ذكية تُغلق الدائرة بالكامل: تحلل منافسي جوجل وذكاء الـ AI، تكتب المقال المتصدر لحظياً، تنشره بضغطة زر على ووردبريس مع بيانات Schema المترابطة، وترصد ظهورك اليومي مع إصلاح الفجوات تلقائياً.
                </p>

                <!-- Primary CTAs -->
                <div class="flex flex-wrap items-center justify-center gap-4 mb-16">
                    <a href="#scanner" class="bg-gradient-to-r from-indigo-600 via-indigo-500 to-cyan-500 hover:from-indigo-500 hover:to-cyan-400 text-white font-black text-sm sm:text-base px-8 py-4 rounded-2xl shadow-2xl shadow-indigo-600/30 transition transform hover:-translate-y-0.5 flex items-center gap-2.5">
                        <span>⚡</span>
                        <span>افحص موقعك في الذكاء الاصطناعي مجاناً</span>
                    </a>
                    <a href="{{ route('register') }}" class="bg-slate-900/90 hover:bg-slate-800 text-white font-bold text-sm sm:text-base px-7 py-4 rounded-2xl border border-slate-700/80 transition flex items-center gap-2">
                        <span>🚀 إنشاء حساب جديد (10 نقاط AI مجاناً)</span>
                    </a>
                </div>

                <!-- Live Interactive Demo Mockup (The Smart Editor & Gauge) -->
                <div class="max-w-4xl mx-auto rounded-3xl bg-slate-900/90 border border-slate-800 shadow-2xl overflow-hidden text-right">
                    <!-- Window Topbar -->
                    <div class="bg-slate-950 px-6 py-3.5 border-b border-slate-800/80 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-rose-500/80 inline-block"></span>
                            <span class="w-3 h-3 rounded-full bg-amber-500/80 inline-block"></span>
                            <span class="w-3 h-3 rounded-full bg-emerald-500/80 inline-block"></span>
                            <span class="text-xs text-slate-400 font-mono mr-2">Eyes Editor — Smart SEO & GEO Engine</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] font-bold text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-2.5 py-0.5 rounded-full">
                                ✓ متصل بـ WordPress ومحركات الذكاء الاصطناعي
                            </span>
                        </div>
                    </div>

                    <!-- Window Body Preview -->
                    <div class="p-6 sm:p-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <!-- Left 2 Cols: Editor Content -->
                        <div class="lg:col-span-2 space-y-4">
                            <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 space-y-2">
                                <span class="text-[11px] text-indigo-400 font-bold block">العنوان المستهدف:</span>
                                <h3 class="text-base sm:text-lg font-black text-white">الدليل الشامل لأحدث تقنيات تفتيت الدهون بالتبريد وتنسيق القوام</h3>
                            </div>

                            <div class="p-4 rounded-2xl bg-indigo-950/30 border border-indigo-500/30 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] text-indigo-300 font-bold flex items-center gap-1.5">
                                        <span>🎯</span>
                                        <span>كتلة الإجابة المباشرة (Direct-Answer Block للاقتباس في ChatGPT):</span>
                                    </span>
                                    <span class="text-[10px] text-indigo-400 font-mono">48 كلمة (المدى الذهبي 20–80)</span>
                                </div>
                                <p class="text-xs text-slate-300 leading-relaxed font-sans">
                                    "تعد تقنية تفتيت الدهون بالتبريد (Cryolipolysis) إجراءً غير جراحي معتمد من هيئة الغذاء والدواء، يعمل على تجميد الخلايا الدهنية عند درجة حرارة محددة وتصريفها طبيعياً عبر الجهاز الليمفاوي، محققاً نسبة انخفاض في سمك الدهون تتراوح بين 20% إلى 25% دون الحاجة إلى فترات نقاهة."
                                </p>
                            </div>

                            <div class="flex items-center gap-2 text-xs">
                                <span class="px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-300 font-mono">Article Schema ✓</span>
                                <span class="px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-300 font-mono">FAQPage Schema ✓</span>
                                <span class="px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 text-slate-300 font-mono">Organization Graph ✓</span>
                            </div>
                        </div>

                        <!-- Right 1 Col: Score Gauge & Terms -->
                        <div class="p-6 rounded-2xl bg-slate-950 border border-slate-800 flex flex-col justify-between space-y-4 text-center">
                            <div>
                                <span class="text-xs text-slate-400 font-bold block mb-2">سكور الصدارة اللحظي</span>
                                <div class="w-24 h-24 rounded-full bg-gradient-to-tr from-emerald-500 via-cyan-400 to-indigo-500 p-1 mx-auto shadow-xl shadow-emerald-500/20">
                                    <div class="w-full h-full bg-slate-950 rounded-full flex flex-col items-center justify-center">
                                        <span class="text-3xl font-black text-white">96</span>
                                        <span class="text-[10px] text-emerald-400 font-bold">متصدر ممتاز</span>
                                    </div>
                                </div>
                            </div>

                            <div class="text-right space-y-1.5 text-[11px] pt-3 border-t border-slate-800">
                                <span class="text-slate-400 font-bold block text-[10px] mb-1">مصطلحات المنافسين المغطاة:</span>
                                <div class="flex items-center justify-between text-slate-300">
                                    <span>تفتيت الدهون بالتبريد</span>
                                    <span class="text-emerald-400 font-bold">✓ مغطى (3x)</span>
                                </div>
                                <div class="flex items-center justify-between text-slate-300">
                                    <span>نسبة انخفاض الدهون</span>
                                    <span class="text-emerald-400 font-bold">✓ مغطى (2x)</span>
                                </div>
                                <div class="flex items-center justify-between text-slate-300">
                                    <span>فترة النقاهة والآثار</span>
                                    <span class="text-emerald-400 font-bold">✓ مغطى (1x)</span>
                                </div>
                            </div>

                            <div class="p-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-[11px] font-bold">
                                جاهز للنشر الفوري على WordPress
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Features / The Closed Loop Section -->
            <section id="how-it-works" class="py-20 border-t border-slate-900 max-w-7xl mx-auto px-6">
                <div class="text-center max-w-3xl mx-auto mb-16">
                    <span class="text-xs font-bold text-indigo-400 uppercase tracking-widest block mb-2">معمارية النظام المغلق</span>
                    <h2 class="text-3xl sm:text-4xl font-black text-white">كيف تغلق منصة Eyes الدائرة لصالح موقعك؟</h2>
                    <p class="text-xs sm:text-sm text-slate-400 mt-2">
                        أربع خطوات آلية تضمن عدم ضياع أي زائر أو استفسار يبحث عنه عملاؤك سواء في محركات البحث التقليدية أو روبوتات الـ AI.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div class="p-8 rounded-3xl bg-slate-900/60 border border-slate-800/80 hover:border-indigo-500/40 transition flex flex-col justify-between">
                        <div>
                            <div class="w-14 h-14 rounded-2xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 text-2xl flex items-center justify-center mb-6">
                                ✍️
                            </div>
                            <span class="text-xs font-bold text-indigo-400 block mb-1">الخطوة الأولى</span>
                            <h3 class="text-lg font-bold text-white mb-2">1. اكتب وافحص السكور</h3>
                            <p class="text-xs text-slate-400 leading-relaxed">
                                محرر ذكي يحلل أول 10 منافسين في جوجل، ويمنحك سكور صدارة لحظي من 0 إلى 100 مع إرشادات بالكلمات الناقصة.
                            </p>
                        </div>
                    </div>

                    <div class="p-8 rounded-3xl bg-slate-900/60 border border-slate-800/80 hover:border-cyan-500/40 transition flex flex-col justify-between">
                        <div>
                            <div class="w-14 h-14 rounded-2xl bg-cyan-500/10 border border-cyan-500/20 text-cyan-400 text-2xl flex items-center justify-center mb-6">
                                🚀
                            </div>
                            <span class="text-xs font-bold text-cyan-400 block mb-1">الخطوة الثانية</span>
                            <h3 class="text-lg font-bold text-white mb-2">2. انشر بنقرة زر</h3>
                            <p class="text-xs text-slate-400 leading-relaxed">
                                ربط مباشر بـ WordPress REST API، مع حقن تلقائي لمخططات الـ Schema JSON-LD (Article و FAQPage و Organization).
                            </p>
                        </div>
                    </div>

                    <div class="p-8 rounded-3xl bg-slate-900/60 border border-slate-800/80 hover:border-violet-500/40 transition flex flex-col justify-between">
                        <div>
                            <div class="w-14 h-14 rounded-2xl bg-violet-500/10 border border-violet-500/20 text-violet-400 text-2xl flex items-center justify-center mb-6">
                                📡
                            </div>
                            <span class="text-xs font-bold text-violet-400 block mb-1">الخطوة الثالثة</span>
                            <h3 class="text-lg font-bold text-white mb-2">3. رصد الاستشهاد بالـ AI</h3>
                            <p class="text-xs text-slate-400 leading-relaxed">
                                فحص دوري يومي لأسئلة عملائك في ChatGPT وPerplexity، ومطابقة ما إذا كان موقعك مقتبساً برابط حقيقي (Citation Link).
                            </p>
                        </div>
                    </div>

                    <div class="p-8 rounded-3xl bg-slate-900/60 border border-slate-800/80 hover:border-emerald-500/40 transition flex flex-col justify-between">
                        <div>
                            <div class="w-14 h-14 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-2xl flex items-center justify-center mb-6">
                                🔄
                            </div>
                            <span class="text-xs font-bold text-emerald-400 block mb-1">الخطوة الرابعة</span>
                            <h3 class="text-lg font-bold text-white mb-2">4. الإصلاح الذاتي التلقائي</h3>
                            <p class="text-xs text-slate-400 leading-relaxed">
                                عند غياب موقعك عن إجابة الـ AI، يولد النظام فقرة الإجابة المباشرة، يحدث المقال على ووردبريس، ويعيد الفحص خلال 48 ساعة.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Free Citation Scanner Section -->
            <section id="scanner" class="py-16 bg-slate-900/40 border-y border-slate-800/80">
                <livewire:public.free-citation-scanner />
            </section>

            <!-- Articles Showcase Section (Where Articles are featured) -->
            <section id="articles-showcase" class="py-20 max-w-7xl mx-auto px-6">
                <div class="text-center max-w-3xl mx-auto mb-16">
                    <span class="text-xs font-bold text-indigo-400 uppercase tracking-widest block mb-2">معرض النماذج المتصدرة</span>
                    <h2 class="text-3xl sm:text-4xl font-black text-white">كيف تبدو المقالات المصنوعة بتقنية Eyes؟</h2>
                    <p class="text-xs sm:text-sm text-slate-400 mt-2">
                        نماذج واقعية من مقالات تم تحسينها عبر المنصة، تتصدر نتائج البحث وتقتبسها خوارزميات ChatGPT و Perplexity.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <!-- Showcase Card 1 -->
                    <div class="p-7 rounded-3xl bg-slate-900/80 border border-slate-800 hover:border-indigo-500/40 transition flex flex-col justify-between space-y-5">
                        <div class="space-y-3 text-right">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 text-[11px] font-bold">
                                    طبي / تغذية علاجية
                                </span>
                                <div class="flex items-center gap-1 text-xs text-slate-400">
                                    <span class="font-bold text-white">96</span> / 100 سكور
                                </div>
                            </div>
                            <h3 class="text-base font-bold text-white leading-snug">
                                تفتيت الدهون بالتبريد: الدليل الطبي الكامل للنتائج والأسعار
                            </h3>
                            <p class="text-xs text-slate-400 leading-relaxed">
                                تم تصميمه بكتلة إجابة مباشرة مكونة من 45 كلمة تشرح آلية الـ Cryolipolysis، مع جدول مقارنة مقتبس كلياً في Google AI Overview.
                            </p>
                            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800/80 text-[11px] text-slate-300">
                                <span class="text-indigo-400 font-bold block mb-1">الاستشهاد المرصود:</span>
                                "مستشهد به في ChatGPT Search و Perplexity برابط مصدر أول"
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-800 flex items-center justify-between text-xs text-slate-400">
                            <span>1,450 كلمة</span>
                            <span class="text-indigo-400 font-bold">Schema: Article + FAQ</span>
                        </div>
                    </div>

                    <!-- Showcase Card 2 -->
                    <div class="p-7 rounded-3xl bg-slate-900/80 border border-slate-800 hover:border-indigo-500/40 transition flex flex-col justify-between space-y-5">
                        <div class="space-y-3 text-right">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-0.5 rounded-full bg-cyan-500/10 text-cyan-400 border border-cyan-500/20 text-[11px] font-bold">
                                    سيو وتجارة إلكترونية
                                </span>
                                <div class="flex items-center gap-1 text-xs text-slate-400">
                                    <span class="font-bold text-white">94</span> / 100 سكور
                                </div>
                            </div>
                            <h3 class="text-base font-bold text-white leading-snug">
                                أفضل بوابات الدفع الإلكتروني في مصر للمتاجر والشركات
                            </h3>
                            <p class="text-xs text-slate-400 leading-relaxed">
                                تحليل شامل لمقارنة فواتيرك وPaymob وInstaPay والعمولات، منظم بأسلوب المقارنة (X vs Y) المفضل لمحركات الذكاء الاصطناعي.
                            </p>
                            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800/80 text-[11px] text-slate-300">
                                <span class="text-indigo-400 font-bold block mb-1">الاستشهاد المرصود:</span>
                                "مقتبس في إجابات أسئلة المقارنة كأفضل ملخص محايد"
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-800 flex items-center justify-between text-xs text-slate-400">
                            <span>1,820 كلمة</span>
                            <span class="text-indigo-400 font-bold">Schema: Article + Product</span>
                        </div>
                    </div>

                    <!-- Showcase Card 3 -->
                    <div class="p-7 rounded-3xl bg-slate-900/80 border border-slate-800 hover:border-indigo-500/40 transition flex flex-col justify-between space-y-5">
                        <div class="space-y-3 text-right">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-0.5 rounded-full bg-violet-500/10 text-violet-400 border border-violet-500/20 text-[11px] font-bold">
                                    تقنية وبرمجيات
                                </span>
                                <div class="flex items-center gap-1 text-xs text-slate-400">
                                    <span class="font-bold text-white">95</span> / 100 سكور
                                </div>
                            </div>
                            <h3 class="text-base font-bold text-white leading-snug">
                                ما هو الـ GEO وكيف تؤهل موقعك للظهور في نماذج الـ LLM؟
                            </h3>
                            <p class="text-xs text-slate-400 leading-relaxed">
                                أول مقال عربي يشرح معايير Generative Engine Optimization، مصمم بتنسيق مستندات llms.txt المدعومة في محركات البحث الذكية.
                            </p>
                            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800/80 text-[11px] text-slate-300">
                                <span class="text-indigo-400 font-bold block mb-1">الاستشهاد المرصود:</span>
                                "المصدر العربي المعتمد لتعريف مصطلح الـ GEO"
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-800 flex items-center justify-between text-xs text-slate-400">
                            <span>2,100 كلمة</span>
                            <span class="text-indigo-400 font-bold">llms.txt Generator</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Pricing Preview Section on Homepage -->
            <section id="pricing" class="py-20 border-t border-slate-900 max-w-7xl mx-auto px-6">
                <div class="text-center max-w-3xl mx-auto mb-16">
                    <span class="text-xs font-bold text-indigo-400 uppercase tracking-widest block mb-2">خطط الاشتراك المرنة</span>
                    <h2 class="text-3xl sm:text-4xl font-black text-white">ابدأ بصدارة مجالك بأقل تكلفة بالجنيه المصري</h2>
                    <p class="text-xs sm:text-sm text-slate-400 mt-2">
                        دفع محلي عبر فواتيرك، فودافون كاش، الكروت البنكية، أو إنستاباي، دون الحاجة لكروت دولارية.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-stretch">
                    <!-- Basic -->
                    <div class="p-8 rounded-3xl bg-slate-900/60 border border-slate-800 flex flex-col justify-between">
                        <div class="space-y-6 text-right">
                            <div>
                                <h3 class="text-lg font-bold text-white mb-1">أساسي (Basic)</h3>
                                <div class="flex items-baseline gap-1 mt-3">
                                    <span class="text-4xl font-black text-white">99</span>
                                    <span class="text-xs text-slate-400">ج.م / شهرياً</span>
                                </div>
                            </div>
                            <div class="pt-4 border-t border-slate-800 space-y-2.5 text-xs text-slate-300">
                                <div class="flex items-center gap-2">✓ <strong>10</strong> مقالات متصدرة شهرياً</div>
                                <div class="flex items-center gap-2">✓ <strong>100</strong> نقطة ذكاء اصطناعي</div>
                                <div class="flex items-center gap-2">✓ المحرر الذكي وسكور الصدارة</div>
                                <div class="flex items-center gap-2">✓ موقع ومدونة واحدة متصلة</div>
                            </div>
                        </div>
                        <div class="pt-8">
                            <a href="{{ route('pricing') }}" class="block w-full text-center py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs border border-slate-700 transition">
                                اشترك في باقة أساسي
                            </a>
                        </div>
                    </div>

                    <!-- Pro (Featured) -->
                    <div class="p-8 rounded-3xl bg-gradient-to-b from-indigo-950/70 to-slate-900 border-2 border-indigo-500 shadow-2xl shadow-indigo-500/10 scale-105 z-10 flex flex-col justify-between relative">
                        <div class="absolute -top-3.5 right-1/2 translate-x-1/2 bg-indigo-600 text-white font-black text-[11px] px-4 py-1 rounded-full shadow-lg">
                            الأكثر طلباً ⭐
                        </div>
                        <div class="space-y-6 text-right">
                            <div>
                                <h3 class="text-lg font-bold text-white mb-1">برو (Pro)</h3>
                                <div class="flex items-baseline gap-1 mt-3">
                                    <span class="text-4xl font-black text-white">249</span>
                                    <span class="text-xs text-slate-400">ج.م / شهرياً</span>
                                </div>
                            </div>
                            <div class="pt-4 border-t border-slate-800 space-y-2.5 text-xs text-slate-300">
                                <div class="flex items-center gap-2">✓ <strong>40</strong> مقالاً متصدراً شهرياً</div>
                                <div class="flex items-center gap-2">✓ <strong>500</strong> نقطة ذكاء اصطناعي</div>
                                <div class="flex items-center gap-2">✓ <strong>25</strong> سؤال رصد GEO يومياً</div>
                                <div class="flex items-center gap-2">✓ النشر الفوري على ووردبريس مع Schema</div>
                                <div class="flex items-center gap-2">✓ الدايرة المقفولة للإصلاح التلقائي</div>
                                <div class="flex items-center gap-2">✓ 3 مواقع متصلة</div>
                            </div>
                        </div>
                        <div class="pt-8">
                            <a href="{{ route('pricing') }}" class="block w-full text-center py-3.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-black text-xs shadow-lg shadow-indigo-600/30 transition">
                                اشترك في باقة برو الآن
                            </a>
                        </div>
                    </div>

                    <!-- Business -->
                    <div class="p-8 rounded-3xl bg-slate-900/60 border border-slate-800 flex flex-col justify-between">
                        <div class="space-y-6 text-right">
                            <div>
                                <h3 class="text-lg font-bold text-white mb-1">أعمال ووكالات (Business)</h3>
                                <div class="flex items-baseline gap-1 mt-3">
                                    <span class="text-4xl font-black text-white">499</span>
                                    <span class="text-xs text-slate-400">ج.م / شهرياً</span>
                                </div>
                            </div>
                            <div class="pt-4 border-t border-slate-800 space-y-2.5 text-xs text-slate-300">
                                <div class="flex items-center gap-2">✓ <strong>150</strong> مقالاً متصدراً شهرياً</div>
                                <div class="flex items-center gap-2">✓ <strong>2,000</strong> نقطة ذكاء اصطناعي</div>
                                <div class="flex items-center gap-2">✓ <strong>100</strong> سؤال رصد GEO يومياً</div>
                                <div class="flex items-center gap-2">✓ 10 مواقع ومدونات متصلة</div>
                                <div class="flex items-center gap-2">✓ دعم فني مخصص وأولوية في معالجة الطوابير</div>
                            </div>
                        </div>
                        <div class="pt-8">
                            <a href="{{ route('pricing') }}" class="block w-full text-center py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs border border-slate-700 transition">
                                اشترك في باقة الأعمال
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        </main>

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
                    <a href="{{ route('pricing') }}" class="hover:text-white transition">الأسعار</a>
                    <a href="#scanner" class="hover:text-white transition">الفاحص المجاني</a>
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
