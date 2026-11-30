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
            body {
                font-family: 'Cairo', system-ui, -apple-system, sans-serif;
            }
        </style>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
        @livewireStyles
    </head>
    <body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col justify-between selection:bg-indigo-500 selection:text-white antialiased">
        <!-- Glow effects background -->
        <div class="fixed inset-0 overflow-hidden pointer-events-none z-0">
            <div class="absolute -top-40 right-1/4 w-96 h-96 bg-indigo-600/20 rounded-full blur-3xl"></div>
            <div class="absolute top-1/3 -left-20 w-80 h-80 bg-cyan-500/15 rounded-full blur-3xl"></div>
            <div class="absolute bottom-10 left-1/3 w-[30rem] h-[30rem] bg-violet-600/15 rounded-full blur-3xl"></div>
        </div>

        <!-- Navigation Bar -->
        <header class="relative z-10 border-b border-slate-800/80 bg-slate-950/60 backdrop-blur-md">
            <div class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-500 via-violet-500 to-cyan-400 p-0.5 shadow-lg shadow-indigo-500/20">
                        <div class="w-full h-full bg-slate-950 rounded-[10px] flex items-center justify-center font-black text-xl text-indigo-400">
                            👁️
                        </div>
                    </div>
                    <div>
                        <span class="text-xl font-black tracking-tight text-white">Eyes</span>
                        <span class="text-xs font-bold text-indigo-400 mr-1.5 px-2 py-0.5 rounded-full bg-indigo-500/10 border border-indigo-500/20">آيز</span>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <a href="/health" target="_blank" class="text-xs text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-3 py-1.5 rounded-lg flex items-center gap-1.5 hover:bg-emerald-500/20 transition">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>فحص النظام (Health Check)</span>
                    </a>
                    <a href="https://github.com/zokmzokm/ai.egdr" target="_blank" class="text-xs text-slate-300 hover:text-white bg-slate-900 border border-slate-800 px-3 py-1.5 rounded-lg transition flex items-center gap-1.5">
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M12 0C5.37 0 0 5.37 0 12c0 5.31 3.435 9.795 8.205 11.385.6.105.825-.255.825-.57 0-.285-.015-1.23-.015-2.235-3.015.555-3.795-.735-4.035-1.41-.135-.345-.72-1.41-1.23-1.695-.42-.225-1.02-.78-.015-.795.945-.015 1.62.87 1.845 1.23 1.08 1.815 2.805 1.305 3.495.99.105-.78.42-1.305.765-1.605-2.67-.3-5.46-1.335-5.46-5.925 0-1.305.465-2.385 1.23-3.225-.12-.3-.54-1.53.12-3.18 0 0 1.005-.315 3.3 1.23.96-.27 1.98-.405 3-.405s2.04.135 3 .405c2.295-1.56 3.3-1.23 3.3-1.23.66 1.65.24 2.88.12 3.18.765.84 1.23 1.905 1.23 3.225 0 4.605-2.805 5.625-5.475 5.925.435.375.81 1.095.81 2.22 0 1.605-.015 2.895-.015 3.3 0 .315.225.69.825.57A12.02 12.02 0 0024 12c0-6.63-5.37-12-12-12z"/></svg>
                        <span>GitHub</span>
                    </a>
                </div>
            </div>
        </header>

        <!-- Hero Section -->
        <main class="relative z-10 max-w-5xl mx-auto px-6 py-16 lg:py-24 text-center flex-1 flex flex-col justify-center items-center">
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-indigo-500/10 border border-indigo-500/20 text-indigo-300 text-xs sm:text-sm font-semibold mb-8 animate-fade-in">
                <span>🚀 قريباً: منصة السيو والـ GEO المتكاملة الأولى عربياً</span>
            </div>

            <h1 class="text-4xl sm:text-6xl lg:text-7xl font-black tracking-tight leading-tight sm:leading-tight lg:leading-tight mb-6">
                عينك الذكية على <br class="hidden sm:inline">
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 via-cyan-400 to-violet-400">صدارة جوجل</span> و
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-violet-400 via-fuchsia-400 to-pink-400">إجابات الذكاء الاصطناعي</span>
            </h1>

            <p class="max-w-3xl mx-auto text-base sm:text-lg lg:text-xl text-slate-300 leading-relaxed mb-10 font-normal">
                منصة واحدة تغلق الدائرة بالكامل: من استهداف الكلمة المفتاحية، لكتابة مقال ذكي متصدر، لنشره على ووردبريس، وقياس ظهورك كمصدر موثوق في ChatGPT وPerplexity، مع إصلاح الفجوات تلقائياً.
            </p>

            <!-- Feature Pills / The Closed Loop -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 w-full max-w-4xl mb-12 text-right">
                <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-sm hover:border-indigo-500/40 transition">
                    <div class="text-2xl mb-2">✍️</div>
                    <h3 class="font-bold text-white text-base mb-1">1. اكتب وافحص</h3>
                    <p class="text-xs text-slate-400 leading-relaxed">محرر ذكي وسكور لحظي 0–100 يحلل أول 10 منافسين ويوصي بالمصطلحات الناقصة.</p>
                </div>
                <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-sm hover:border-cyan-500/40 transition">
                    <div class="text-2xl mb-2">🚀</div>
                    <h3 class="font-bold text-white text-base mb-1">2. انشر بضغطة</h3>
                    <p class="text-xs text-slate-400 leading-relaxed">ربط مباشر مع WordPress REST API مع حقن تلقائي لـ Schema Article و FAQPage.</p>
                </div>
                <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-sm hover:border-violet-500/40 transition">
                    <div class="text-2xl mb-2">📡</div>
                    <h3 class="font-bold text-white text-base mb-1">3. رصد GEO الذكي</h3>
                    <p class="text-xs text-slate-400 leading-relaxed">قياس يومي لمدى استشهاد ChatGPT وPerplexity بموقعك برابط مباشر (Citation).</p>
                </div>
                <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-sm hover:border-emerald-500/40 transition">
                    <div class="text-2xl mb-2">🔄</div>
                    <h3 class="font-bold text-white text-base mb-1">4. الدايرة المقفولة</h3>
                    <p class="text-xs text-slate-400 leading-relaxed">كشف الفجوات وتوليد الإصلاح ونشره وإعادة فحص النتيجة خلال 48 ساعة آلياً.</p>
                </div>
            </div>

            <!-- Waitlist Form (Mockup ready for Livewire) -->
            <div class="w-full max-w-md bg-slate-900/90 border border-slate-800 p-3 rounded-2xl shadow-2xl flex flex-col sm:flex-row gap-2">
                <input type="email" placeholder="أدخل بريدك الإلكتروني للانضمام لقائمة الانتظار..." class="flex-1 bg-transparent px-4 py-3 text-sm text-white placeholder-slate-500 outline-none focus:ring-0 text-right" disabled value="جاري إعداد بيئة الإطلاق الرسمي (المرحلة 0)...">
                <button class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-sm px-6 py-3 rounded-xl transition shadow-lg shadow-indigo-600/30 whitespace-nowrap cursor-default">
                    قريباً
                </button>
            </div>
            <p class="text-xs text-slate-500 mt-3">دفع محلي بالجنيه المصري (كروت، محافظ إلكترونية، فوري، InstaPay)</p>
        </main>

        <!-- Footer -->
        <footer class="relative z-10 border-t border-slate-900 py-6 text-center text-xs text-slate-500">
            <div class="max-w-7xl mx-auto px-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p>© {{ date('Y') }} منصة Eyes (آيز) — جميع الحقوق محفوظة.</p>
                <div class="flex items-center gap-6">
                    <span>Laravel 13 Full-Stack</span>
                    <span>•</span>
                    <span>Livewire 3 + Tailwind CSS 4</span>
                    <span>•</span>
                    <span>PHP {{ PHP_VERSION }}</span>
                </div>
            </div>
        </footer>

        @livewireScripts
    </body>
</html>
