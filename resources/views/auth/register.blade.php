<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>إنشاء حساب جديد | Eyes (آيز)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <style>body { font-family: 'Cairo', sans-serif; }</style>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-6 selection:bg-indigo-500 selection:text-white">
    <div class="fixed inset-0 overflow-hidden pointer-events-none">
        <div class="absolute -top-32 right-1/3 w-80 h-80 bg-indigo-600/20 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-32 left-1/3 w-80 h-80 bg-cyan-600/15 rounded-full blur-3xl"></div>
    </div>

    <div class="relative w-full max-w-xl bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-2xl backdrop-blur-xl">
        <div class="text-center mb-6">
            <a href="/" class="inline-flex items-center gap-2 mb-3">
                <span class="text-3xl">👁️</span>
                <span class="text-2xl font-black tracking-tight text-white">Eyes</span>
                <span class="text-[10px] font-bold text-indigo-400 bg-indigo-500/10 border border-indigo-500/20 px-2 py-0.5 rounded-full">آيز</span>
            </a>
            <h1 class="text-xl sm:text-2xl font-black text-white mb-1">ابدأ باختيار مجالك وتصدر محركات الـ AI</h1>
            <p class="text-xs text-slate-400">احصل على 10 نقاط ذكاء اصطناعي مجانية وخطة مخصصة لمجالك فور التسجيل</p>
        </div>

        @if ($errors->any())
            <div class="mb-6 p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-300 text-xs">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('register') }}" method="POST" class="space-y-4">
            @csrf

            <!-- Choose Your Niche Before Subscribing / Registering -->
            <div class="p-4 rounded-2xl bg-slate-950/80 border border-indigo-500/30">
                <label class="block text-xs font-bold text-indigo-300 mb-2.5">🎯 اختر مجال تخصصك (يحدد قواعد الـ Schema والـ E-E-A-T التلقائية):</label>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    @php
                        $availableNiches = $niches ?? \App\Models\Project::NICHES;
                        $currentNiche = old('niche', $selectedNiche ?? 'general');
                    @endphp
                    @foreach ($availableNiches as $key => $n)
                        <label class="niche-card relative flex flex-col p-2.5 rounded-xl border cursor-pointer transition text-right {{ $currentNiche === $key ? 'bg-indigo-600/25 border-indigo-500 text-white shadow-md' : 'bg-slate-900/80 border-slate-800 text-slate-400 hover:border-slate-700 hover:text-slate-200' }}">
                            <input type="radio" name="niche" value="{{ $key }}" class="sr-only" {{ $currentNiche === $key ? 'checked' : '' }}
                                   onclick="document.querySelectorAll('.niche-card').forEach(el => { el.classList.remove('bg-indigo-600/25', 'border-indigo-500', 'text-white', 'shadow-md'); el.classList.add('bg-slate-900/80', 'border-slate-800', 'text-slate-400'); }); this.closest('label').classList.add('bg-indigo-600/25', 'border-indigo-500', 'text-white', 'shadow-md'); this.closest('label').classList.remove('bg-slate-900/80', 'border-slate-800', 'text-slate-400');">
                            <div class="flex items-center gap-1.5 mb-1">
                                <span class="text-base">{{ $n['icon'] }}</span>
                                <span class="text-xs font-bold leading-tight">{{ $n['name'] }}</span>
                            </div>
                            <span class="text-[10px] text-slate-500 leading-tight line-clamp-1">{{ $n['desc'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">الاسم بالكامل</label>
                    <input type="text" name="name" value="{{ old('name') }}" required autofocus
                        class="w-full bg-slate-950/80 border border-slate-800 rounded-xl px-4 py-3 text-sm text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500 transition">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">البريد الإلكتروني</label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                        class="w-full bg-slate-950/80 border border-slate-800 rounded-xl px-4 py-3 text-sm text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500 transition">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">رقم الهاتف (اختياري)</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="01xxxxxxxxx"
                        class="w-full bg-slate-950/80 border border-slate-800 rounded-xl px-4 py-3 text-sm text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500 transition">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">رابط موقعك (Domain - اختياري)</label>
                    <input type="text" name="domain" value="{{ old('domain') }}" placeholder="example.com"
                        class="w-full bg-slate-950/80 border border-slate-800 rounded-xl px-4 py-3 text-sm text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500 transition">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">كلمة المرور</label>
                    <input type="password" name="password" required
                        class="w-full bg-slate-950/80 border border-slate-800 rounded-xl px-4 py-3 text-sm text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500 transition">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">تأكيد كلمة المرور</label>
                    <input type="password" name="password_confirmation" required
                        class="w-full bg-slate-950/80 border border-slate-800 rounded-xl px-4 py-3 text-sm text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500 transition">
                </div>
            </div>

            <button type="submit"
                class="w-full mt-4 bg-gradient-to-r from-indigo-600 via-indigo-500 to-cyan-500 hover:from-indigo-500 hover:to-cyan-400 text-white font-black py-3.5 px-4 rounded-xl shadow-lg shadow-indigo-600/30 transition text-sm flex items-center justify-center gap-2 cursor-pointer">
                <span>🚀</span>
                <span>إنشاء الحساب وبدء التجربة المجانية</span>
            </button>
        </form>

        <div class="mt-8 pt-6 border-t border-slate-800/80 text-center text-xs text-slate-400">
            لديك حساب بالفعل؟
            <a href="{{ route('login') }}" class="text-indigo-400 hover:text-indigo-300 font-bold mr-1">سجل دخولك الآن</a>
        </div>
    </div>
</body>
</html>
