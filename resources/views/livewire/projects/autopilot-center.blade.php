<div class="space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-800">
        <div>
            <div class="flex items-center gap-3 mb-2">
                <a href="{{ route('dashboard') }}" class="text-xs text-slate-400 hover:text-white">← العودة للمشاريع</a>
                <span class="text-slate-700">|</span>
                <span class="text-xs font-mono text-indigo-400">{{ $project->domain }}</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-white">🤖 Eyes Autopilot — مركز الموافقات</h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1">متابعة مستمرة واقتراح خطط التحسين مع إيقاف الطوارئ وعدم التنفيذ الخارجي إلا بعد موافقتك.</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <button wire:click="toggleEmergencyPause"
                class="px-4 py-2.5 rounded-xl text-xs font-black border transition cursor-pointer {{ $config->emergency_paused ? 'bg-emerald-600 text-white border-emerald-500' : 'bg-rose-500/15 text-rose-300 border-rose-500/30 hover:bg-rose-500/25' }}">
                {{ $config->emergency_paused ? '▶️ استئناف الأوتوبايلوت' : '🛑 إيقاف الطوارئ (Emergency Pause)' }}
            </button>
            <button wire:click="scanNow" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-black shadow-lg cursor-pointer">
                ⚡ فحص واقتراح مهام الآن
            </button>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-xs font-bold">{{ session('success') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-300 text-xs font-bold">{{ session('error') }}</div>
    @endif

    <!-- Budget -->
    <div class="p-5 rounded-2xl bg-slate-900 border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="text-xs text-slate-300">
            <span class="font-bold text-white">الميزانية الشهرية للأوتوبايلوت:</span>
            <span>المنفق ${{ $config->spent_this_month_usd }} من ${{ $config->monthly_budget_usd }}</span>
        </div>
        <form wire:submit="saveBudget" class="flex items-center gap-2">
            <input type="number" step="1" wire:model="monthlyBudgetUsd" class="w-24 bg-slate-950 border border-slate-800 rounded-xl px-3 py-1.5 text-xs text-white font-mono">
            <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-800 text-xs font-bold text-white border border-slate-700 cursor-pointer">حفظ الميزانية</button>
        </form>
    </div>

    <!-- Approval Center Tasks -->
    <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800 space-y-4">
        <h2 class="text-base font-black text-white">📋 المهام المقترحة ومركز الموافقات ({{ $tasks->count() }})</h2>
        @forelse ($tasks as $task)
            <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-black text-indigo-300">[{{ $task->cadence }}]</span>
                        <span class="text-sm font-bold text-white">{{ $task->title }}</span>
                        <span class="text-[11px] px-2 py-0.5 rounded bg-slate-800 text-slate-300">{{ $task->status }}</span>
                    </div>
                    <p class="text-xs text-slate-400">{{ $task->recommendation }}</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @if ($task->status === 'pending_approval')
                        <button wire:click="approve({{ $task->id }})" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold cursor-pointer">✓ موافقة</button>
                        <button wire:click="reject({{ $task->id }})" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-rose-500/20 text-slate-300 text-xs font-bold cursor-pointer">✕ رفض</button>
                    @elseif ($task->status === 'approved')
                        <button wire:click="executeTask({{ $task->id }})" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold cursor-pointer">🚀 تنفيذ المعتمد</button>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-xs text-slate-500">لا توجد مهام معلقة حالياً. اضغط «⚡ فحص واقتراح مهام الآن».</p>
        @endforelse
    </div>
</div>
