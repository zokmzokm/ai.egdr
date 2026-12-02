<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'لوحة التحكم' }} | Eyes (آيز)</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Cairo', sans-serif; }
        html.eyes-light body { background-color: #f8fafc; color: #0f172a; }
        html.eyes-light header { background-color: rgba(255, 255, 255, 0.92); border-color: #e2e8f0; }
        html.eyes-light footer { border-color: #e2e8f0; color: #475569; }
    </style>
    <script>
        if (localStorage.getItem('eyes_theme') === 'light') {
            document.documentElement.classList.add('eyes-light');
        }
    </script>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    @livewireStyles
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col antialiased selection:bg-indigo-500 selection:text-white">
    <!-- Super Admin Customer Simulation Banner (Isolated Session) -->
    @if (auth()->check() && auth()->user()->isSimulatingCustomer())
        @php
            $simState = app(\App\Services\Access\EntitlementService::class)->getSimulationState(auth()->user());
        @endphp
        <div class="bg-gradient-to-r from-amber-600 via-orange-600 to-indigo-600 text-white px-6 py-3 text-sm font-bold flex flex-col sm:flex-row items-center justify-between gap-3 shadow-2xl sticky top-0 z-[60]">
            <div class="flex items-center gap-2.5">
                <span class="text-lg">🧪</span>
                <span>أنت الآن في وضع <strong>محاكاة العميل (Customer Simulation Mode)</strong> — الباقة: <code class="bg-black/30 px-2 py-0.5 rounded text-amber-200">{{ $simState['plan_name'] ?? 'Free' }}</code> — الرصيد المحاكى: {{ $simState['simulated_credits'] ?? 0 }} نقطة (بيانات معزولة).</span>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.testing-lab') }}" class="text-xs sm:text-sm bg-white/20 hover:bg-white/30 text-white px-3.5 py-1.5 rounded-xl transition">
                    🧪 مختبر المالك
                </a>
                <form action="{{ route('admin.mode.exit-simulation') }}" method="POST">
                    @csrf
                    <button type="submit" class="bg-white text-slate-950 px-4 py-1.5 rounded-xl text-xs sm:text-sm font-black hover:bg-amber-100 transition shadow cursor-pointer">
                        👑 العودة لوضع المالك غير المحدود
                    </button>
                </form>
            </div>
        </div>
    @elseif (session('impersonating_admin_id') && auth()->check())
        <div class="bg-gradient-to-r from-amber-600 via-orange-600 to-indigo-600 text-white px-6 py-3 text-sm font-bold flex flex-col sm:flex-row items-center justify-between gap-3 shadow-2xl sticky top-0 z-[60]">
            <div class="flex items-center gap-2.5">
                <span class="text-lg animate-bounce">👤</span>
                <span>أنت الآن في وضع <strong>تجربة العميل (Client Demo Mode)</strong> بحساب: <code class="bg-black/30 px-2 py-0.5 rounded text-amber-200">{{ auth()->user()?->email }}</code> — الرصيد: {{ auth()->user()?->ai_credits_balance }} نقطة.</span>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('home') }}" class="text-xs sm:text-sm bg-white/20 hover:bg-white/30 text-white px-3.5 py-1.5 rounded-xl transition">
                    🌐 تفقد الموقع الرئيسي كعميل
                </a>
                <form action="{{ route('admin.switch-back') }}" method="POST">
                    @csrf
                    <button type="submit" class="bg-white text-slate-950 px-4 py-1.5 rounded-xl text-xs sm:text-sm font-black hover:bg-amber-100 transition shadow cursor-pointer">
                        🛡️ إنهاء والعودة لحساب السوبر أدمن
                    </button>
                </form>
            </div>
        </div>
    @endif

    <!-- Navbar -->
    <header class="border-b border-slate-800 bg-slate-900/90 backdrop-blur-md sticky top-0 z-50"
            x-data="{ mobileNav: false, isLight: document.documentElement.classList.contains('eyes-light'), toggleTheme() { this.isLight = !this.isLight; document.documentElement.classList.toggle('eyes-light', this.isLight); localStorage.setItem('eyes_theme', this.isLight ? 'light' : 'dark'); } }">
        <div class="max-w-7xl mx-auto px-6 h-20 flex items-center justify-between">
            <div class="flex items-center gap-8">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                    <span class="text-3xl">👁️</span>
                    <span class="text-2xl font-black tracking-tight text-white">Eyes</span>
                    <span class="text-xs font-bold text-indigo-400 bg-indigo-500/10 border border-indigo-500/20 px-2.5 py-0.5 rounded-full">آيز</span>
                </a>

                <nav class="hidden md:flex items-center gap-2 text-sm font-bold text-slate-300">
                    <a href="{{ route('home') }}" class="px-3.5 py-2 rounded-xl text-slate-300 hover:text-white hover:bg-slate-800 transition flex items-center gap-1.5">
                        <span>🏠</span>
                        <span>الموقع الرئيسي</span>
                    </a>
                    <a href="{{ route('dashboard') }}" class="px-3.5 py-2 rounded-xl hover:text-white hover:bg-slate-800 transition {{ request()->routeIs('dashboard') ? 'bg-indigo-600/20 text-indigo-400 border border-indigo-500/30' : '' }}">
                        🌐 المشاريع والمواقع
                    </a>
                    <a href="{{ route('articles.index') }}" class="px-3.5 py-2 rounded-xl hover:text-white hover:bg-slate-800 transition {{ request()->routeIs('articles.*') ? 'bg-indigo-600/20 text-indigo-400 border border-indigo-500/30' : '' }}">
                        ✍️ المقالات والمحرر الذكي
                    </a>
                    <a href="{{ route('public.analytics') }}" class="px-3.5 py-2 rounded-xl hover:text-white hover:bg-slate-800 transition {{ request()->routeIs('public.analytics') ? 'bg-cyan-600/20 text-cyan-300 border border-cyan-500/30' : 'text-cyan-300' }}">
                        📊 تحليلات الموقع
                    </a>
                    <a href="{{ route('pricing') }}" class="px-3.5 py-2 rounded-xl hover:text-white hover:bg-slate-800 transition {{ request()->routeIs('pricing') ? 'bg-indigo-600/20 text-indigo-400 border border-indigo-500/30' : '' }}">
                        💳 الباقات والأسعار
                    </a>
                    @if (auth()->user()?->is_admin)
                        <a href="{{ route('admin.dashboard') }}" class="px-3.5 py-2 rounded-xl text-cyan-300 hover:text-white hover:bg-cyan-500/10 transition {{ request()->routeIs('admin.dashboard') ? 'bg-cyan-500/10 text-cyan-200 border border-cyan-500/20' : '' }}">
                            🛡️ الإدارة
                        </a>
                        <a href="{{ route('admin.gateways') }}" class="px-3.5 py-2 rounded-xl text-amber-400 hover:text-amber-300 hover:bg-amber-500/10 transition {{ request()->routeIs('admin.gateways') ? 'bg-amber-500/10 text-amber-300 border border-amber-500/20' : '' }}">
                            ⚙️ البوابات
                        </a>
                        <a href="{{ route('admin.testing-lab') }}" class="px-3.5 py-2 rounded-xl text-emerald-400 hover:text-emerald-300 hover:bg-emerald-500/10 transition {{ request()->routeIs('admin.testing-lab') ? 'bg-emerald-500/10 text-emerald-300 border border-emerald-500/20' : '' }}">
                            🧪 مختبر المالك
                        </a>
                    @endif
                </nav>
            </div>

            <!-- User Credits & Profile -->
            <div class="flex items-center gap-3">
                <button type="button" @click="toggleTheme()" title="تبديل الوضع الليلي / النهاري"
                    class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-bold transition cursor-pointer">
                    <span x-show="!isLight">☀️</span>
                    <span x-show="isLight" x-cloak>🌙</span>
                </button>
                <button type="button" @click="mobileNav = !mobileNav" class="md:hidden p-2 rounded-xl bg-slate-800 text-slate-200 border border-slate-700 text-sm cursor-pointer" aria-label="القائمة">
                    ☰
                </button>
                @auth
                    @if (auth()->user()->isOwnerUnlimited())
                        <!-- Super Admin Unlimited Mode Badge (No Paywall / No Top-up CTA) -->
                        <div class="flex items-center gap-2 bg-emerald-500/15 border border-emerald-500/30 px-4 py-2 rounded-full text-xs sm:text-sm">
                            <span class="text-emerald-300 font-black">👑 وضع المالك: غير محدود</span>
                        </div>
                    @else
                        <!-- Customer / Simulation AI Credits Balance & Top-up -->
                        <div class="flex items-center gap-2.5 bg-slate-950 border border-slate-800 px-4 py-2 rounded-full text-xs sm:text-sm">
                            <span class="text-indigo-400 font-bold">نقاط الـ AI:</span>
                            <span class="font-black text-white text-base">{{ auth()->user()->ai_credits_balance }}</span>
                            <a href="{{ route('pricing') }}" title="شحن رصيد إضافي" class="bg-indigo-600 hover:bg-indigo-500 text-white font-black px-2.5 py-0.5 rounded-full text-xs transition">
                                + شحن
                            </a>
                        </div>
                    @endif

                    @if (auth()->user()?->is_admin)
                        <form action="{{ route('admin.switch-to-client') }}" method="POST" class="hidden sm:inline">
                            @csrf
                            <button type="submit" title="الانتقال الفوري لتجربة المنصة كعميل عادي"
                                    class="bg-indigo-600/20 hover:bg-indigo-600 text-indigo-300 hover:text-white border border-indigo-500/30 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center gap-1.5 cursor-pointer shadow">
                                <span>👤</span>
                                <span>تجربة كعميل</span>
                            </button>
                        </form>
                    @endif

                    <!-- User Dropdown / Logout -->
                    <div class="flex items-center gap-3">
                        <div class="text-right hidden sm:block">
                            <div class="text-sm font-bold text-white flex items-center gap-1.5 justify-end">
                                <span>{{ auth()->user()->name }}</span>
                                @if (auth()->user()?->is_admin)
                                    <span class="text-[10px] bg-amber-500/20 text-amber-300 border border-amber-500/30 px-2 py-0.5 rounded font-black">Admin</span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-400">{{ auth()->user()->email }}</div>
                        </div>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" title="تسجيل الخروج" class="p-2.5 rounded-xl bg-slate-800 hover:bg-rose-500/20 text-slate-300 hover:text-rose-400 border border-slate-700 transition text-sm cursor-pointer active:scale-95">
                                خروج
                            </button>
                        </form>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="text-xs font-bold text-slate-300 hover:text-white px-3 py-2 rounded-xl transition">
                        تسجيل الدخول
                    </a>
                    <a href="{{ route('register') }}" class="text-xs font-black text-white bg-indigo-600 hover:bg-indigo-500 px-4 py-2 rounded-xl shadow-lg transition">
                        ابدأ مجاناً 🚀
                    </a>
                @endauth
            </div>
        </div>

        <!-- Mobile Responsive Navigation Drawer -->
        <div x-show="mobileNav" x-cloak class="md:hidden border-t border-slate-800 bg-slate-900 px-6 py-4 space-y-2 text-sm font-bold text-slate-300">
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-800">🏠 الموقع الرئيسي</a>
            <a href="{{ route('dashboard') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-800">🌐 مشاريعي</a>
            <a href="{{ route('articles.index') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-800">✍️ استوديو المحتوى</a>
            <a href="{{ route('public.analytics') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-800">📊 تحليل الموقع</a>
            <a href="{{ route('pricing') }}" class="block px-3 py-2 rounded-xl hover:bg-slate-800">💳 الباقات والاشتراك</a>
            @if (auth()->user()?->is_admin)
                <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 rounded-xl text-cyan-300 hover:bg-slate-800">🛡️ لوحة الإدارة</a>
                <a href="{{ route('admin.testing-lab') }}" class="block px-3 py-2 rounded-xl text-emerald-300 hover:bg-slate-800">🧪 مختبر المالك</a>
            @endif
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-6 py-8">
        @if (session('status'))
            <div class="mb-6 p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-xs sm:text-sm font-bold flex items-center gap-2 animate-fade-in">
                <span>✓</span>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 p-4 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-300 text-xs sm:text-sm font-bold flex items-center gap-2 animate-fade-in">
                <span>✕</span>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-900 py-6 text-center text-sm text-slate-400">
        <div class="max-w-7xl mx-auto px-6 flex flex-col sm:flex-row items-center justify-between gap-4">
            <p>© {{ date('Y') }} Eyes — منصة السيو والـ GEO العربية الذكية.</p>
            <div class="flex items-center gap-4">
                <a href="{{ route('public.analytics') }}" class="hover:text-white transition">تحليلات الموقع</a>
                <span class="text-slate-600">•</span>
                <a href="{{ route('pricing') }}" class="hover:text-white transition">الباقات والأسعار</a>
            </div>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
