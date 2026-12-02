<div class="space-y-8">
    <!-- Header & Owner Access Switchers -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-6 border-b border-slate-800">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-white">🛡️ لوحة الإدارة المركزية (Super Admin)</h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1">نظرة شاملة على المستخدمين، الإيرادات، تكاليف الـ AI، الطوابير، وسجل التدقيق.</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <button wire:click="enterOwnerUnlimitedMode"
                class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black shadow-lg cursor-pointer">
                👑 استخدام المنصة — Owner Unlimited Mode
            </button>
            <a href="{{ route('admin.testing-lab') }}"
                class="px-4 py-2.5 rounded-xl bg-amber-500/15 hover:bg-amber-500/25 text-amber-300 text-xs font-black border border-amber-500/30">
                🧪 محاكاة تجربة العميل — Customer Simulation
            </a>
            <a href="{{ route('admin.gateways') }}"
                class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold border border-slate-700">
                ⚙️ البوابات
            </a>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-xs font-bold">{{ session('success') }}</div>
    @endif

    <!-- Overview KPIs -->
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
        <div class="p-4 rounded-2xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">إجمالي المستخدمين</div>
            <div class="text-2xl font-black text-white mt-1">{{ $totalUsers }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">الاشتراكات النشطة</div>
            <div class="text-2xl font-black text-indigo-400 mt-1">{{ $activeSubsCount }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">MRR الشهري</div>
            <div class="text-2xl font-black text-emerald-400 mt-1">{{ number_format($mrrEgp, 0) }} ج.م</div>
        </div>
        <div class="p-4 rounded-2xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">إجمالي الإيرادات</div>
            <div class="text-2xl font-black text-cyan-400 mt-1">{{ number_format($paidRevenueEgp, 0) }} ج.م</div>
        </div>
        <div class="p-4 rounded-2xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">تكلفة API (EGP)</div>
            <div class="text-2xl font-black text-amber-300 mt-1">{{ number_format($spendStats['total_egp'], 2) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-slate-900 border border-slate-800">
            <div class="text-xs text-slate-400">هامش الربح / الطوابير</div>
            <div class="text-lg font-black text-white mt-1">{{ $grossMarginPct }}% • Q:{{ $pendingJobs }} / F:{{ $failedJobs }}</div>
        </div>
    </div>

    <!-- Users Management -->
    <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="text-base font-black text-white">👥 إدارة المستخدمين والأرصدة</h2>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="ابحث بالاسم أو البريد..."
                class="bg-slate-950 border border-slate-800 rounded-xl px-4 py-2 text-xs text-white w-full sm:w-64">
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
                <thead class="text-slate-400 border-b border-slate-800">
                    <tr>
                        <th class="py-3 px-3">الاسم</th>
                        <th class="py-3 px-3">البريد</th>
                        <th class="py-3 px-3">الدور</th>
                        <th class="py-3 px-3">رصيد AI</th>
                        <th class="py-3 px-3">تعديل الرصيد</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80">
                    @foreach ($users as $u)
                        <tr>
                            <td class="py-3 px-3 font-bold text-white">{{ $u->name }}</td>
                            <td class="py-3 px-3 font-mono text-slate-300">{{ $u->email }}</td>
                            <td class="py-3 px-3">{{ $u->is_admin ? 'Super Admin' : 'Customer' }}</td>
                            <td class="py-3 px-3 font-mono font-bold text-indigo-300">{{ $u->is_admin ? '∞ (غير محدود)' : $u->ai_credits_balance }}</td>
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-2">
                                    <button wire:click="adjustCredits({{ $u->id }}, 10)" class="px-2.5 py-1 rounded-lg bg-emerald-600/20 text-emerald-300 font-bold cursor-pointer">+10</button>
                                    <button wire:click="adjustCredits({{ $u->id }}, -10)" class="px-2.5 py-1 rounded-lg bg-rose-600/20 text-rose-300 font-bold cursor-pointer">-10</button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Audit Trail -->
    <div class="p-6 rounded-3xl bg-slate-900 border border-slate-800 space-y-3">
        <h2 class="text-base font-black text-white">🧾 سجل تدقيق الإدارة</h2>
        @forelse ($auditLogs as $log)
            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 flex items-center justify-between text-xs">
                <span><strong class="text-indigo-300">{{ $log->action }}</strong> • {{ $log->user?->email }} ({{ $log->mode }})</span>
                <span class="font-mono text-slate-500">{{ $log->created_at?->format('Y-m-d H:i') }}</span>
            </div>
        @empty
            <p class="text-xs text-slate-500">لا توجد أحداث مسجلة بعد.</p>
        @endforelse
    </div>
</div>
