@extends('layouts.app', ['title' => 'مشاريعي'])

@section('content')
<div class="space-y-8">
    <!-- Top Welcome Card -->
    <div class="p-8 rounded-3xl bg-gradient-to-r from-indigo-900/40 via-slate-900 to-slate-900 border border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <h1 class="text-2xl font-black text-white">مرحباً بك، {{ auth()->user()->name }} 👋</h1>
            <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">
                لديك <span class="font-bold text-indigo-400">{{ auth()->user()->ai_credits_balance }}</span> نقطة ذكاء اصطناعي متاحة لتوليد وتصدير مقالاتك إلى ووردبريس.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('projects.create') }}" class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs px-5 py-3 rounded-xl shadow-lg shadow-indigo-600/30 transition flex items-center gap-1.5">
                <span>➕</span>
                <span>إضافة موقع جديد</span>
            </a>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="p-5 rounded-2xl bg-slate-900/80 border border-slate-800">
            <span class="text-xs text-slate-400">المواقع المتصلة</span>
            <div class="text-2xl font-black text-white mt-1">0</div>
        </div>
        <div class="p-5 rounded-2xl bg-slate-900/80 border border-slate-800">
            <span class="text-xs text-slate-400">المقالات المنشورة</span>
            <div class="text-2xl font-black text-white mt-1">0</div>
        </div>
        <div class="p-5 rounded-2xl bg-slate-900/80 border border-slate-800">
            <span class="text-xs text-slate-400">الظهور في محركات الـ AI</span>
            <div class="text-2xl font-black text-emerald-400 mt-1">0%</div>
        </div>
    </div>

    <!-- Projects List / Empty State -->
    <div class="p-12 rounded-3xl bg-slate-900/50 border border-dashed border-slate-800 text-center">
        <span class="text-4xl block mb-3">🌐</span>
        <h3 class="text-base font-bold text-white mb-1">ابدأ بإضافة أول موقع أو مدونة</h3>
        <p class="text-xs text-slate-400 max-w-md mx-auto mb-6">
            اربط موقعك أو مدونة ووردبريس الخاصة بك، وحدد الكلمات المستهدفة ليبدأ Eyes في فحص المنافسين وتوليد مقالات متصدرة.
        </p>
        <a href="{{ route('projects.create') }}" class="inline-flex items-center gap-2 bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold px-6 py-2.5 rounded-xl border border-slate-700 transition">
            <span>إضافة موقع الآن</span>
        </a>
    </div>
</div>
@endsection
