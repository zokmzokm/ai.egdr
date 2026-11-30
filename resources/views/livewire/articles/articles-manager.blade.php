<div class="space-y-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-800">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-2xl">✍️</span>
                <h1 class="text-2xl font-black text-white">مركز المقالات والمحرر الذكي</h1>
                <span class="text-xs font-bold text-indigo-400 bg-indigo-500/10 border border-indigo-500/20 px-2.5 py-0.5 rounded-full">
                    محرر الـ SEO & GEO
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-400">
                اكتب وصمم مقالات متصدرة في محركات البحث ومقتبسة في إجابات ChatGPT، مع سكور الصدارة اللحظي وتوليد الـ Schema والنشر على WordPress.
            </p>
        </div>

        <button wire:click="startNewArticle"
            class="bg-gradient-to-r from-indigo-600 to-cyan-600 hover:from-indigo-500 hover:to-cyan-500 text-white font-black text-xs sm:text-sm px-6 py-3 rounded-2xl shadow-xl shadow-indigo-600/30 transition flex items-center gap-2 w-fit">
            <span>✨</span>
            <span>كتابة مقال ذكي جديد</span>
        </button>
    </div>

    <!-- Quick Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="p-5 rounded-2xl bg-slate-900/80 border border-slate-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-slate-400 font-semibold block mb-1">إجمالي المقالات المكتوبة</span>
                <span class="text-2xl font-black text-white">{{ $totalArticles }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 flex items-center justify-center text-xl">
                📄
            </div>
        </div>

        <div class="p-5 rounded-2xl bg-slate-900/80 border border-slate-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-slate-400 font-semibold block mb-1">المقالات المنشورة على ووردبريس</span>
                <span class="text-2xl font-black text-emerald-400">{{ $publishedArticles }}</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center text-xl">
                🌐
            </div>
        </div>

        <div class="p-5 rounded-2xl bg-slate-900/80 border border-slate-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-slate-400 font-semibold block mb-1">متوسط سكور صدارة السيو (SEO Score)</span>
                <span class="text-2xl font-black text-cyan-400">{{ $avgScore }} <span class="text-xs text-slate-500">/ 100</span></span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-cyan-500/10 border border-cyan-500/20 text-cyan-400 flex items-center justify-center text-xl">
                🎯
            </div>
        </div>
    </div>

    <!-- Flash Messages -->
    @if (session()->has('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif
    @if (session()->has('warning'))
        <div class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/20 text-amber-300 text-xs font-semibold">
            {{ session('warning') }}
        </div>
    @endif

    <!-- Filters and Search Bar -->
    <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-3">
        <div class="w-full sm:w-80">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="ابحث في المقالات بالعنوان..."
                class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-2.5 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-indigo-500">
        </div>

        <div class="flex items-center gap-2 w-full sm:w-auto">
            <select wire:model.live="statusFilter"
                class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-indigo-500">
                <option value="all">جميع الحالات</option>
                <option value="published">منشور على الموقع</option>
                <option value="draft">مسودة</option>
            </select>

            @if ($projects->isNotEmpty())
                <select wire:model.live="projectFilter"
                    class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-indigo-500">
                    <option value="">جميع المواقع</option>
                    @foreach ($projects as $proj)
                        <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                    @endforeach
                </select>
            @endif
        </div>
    </div>

    <!-- Articles Table / List -->
    @if ($articles->isEmpty())
        <div class="p-12 rounded-3xl bg-slate-900/40 border border-dashed border-slate-800 text-center space-y-4">
            <span class="text-5xl block">📝</span>
            <h3 class="text-base font-bold text-white">لا توجد مقالات مسجلة بعد</h3>
            <p class="text-xs text-slate-400 max-w-md mx-auto leading-relaxed">
                ابدأ الآن بكتابة مقالك الأول! سيقوم المحرر الذكي بتحليل المنافسين، واقتراح الكلمات الناقصة، وقياس قابلية الاقتباس في الذكاء الاصطناعي لحظياً.
            </p>
            <button wire:click="startNewArticle" class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs px-6 py-2.5 rounded-xl shadow-lg transition">
                كتابة أول مقال متصدر ⚡
            </button>
        </div>
    @else
        <div class="rounded-3xl bg-slate-900/80 border border-slate-800 overflow-hidden shadow-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-right text-xs text-slate-300">
                    <thead class="bg-slate-950 text-slate-400 font-bold border-b border-slate-800">
                        <tr>
                            <th class="p-4">عنوان المقال</th>
                            <th class="p-4">المشروع / الموقع</th>
                            <th class="p-4">سكور الصدارة</th>
                            <th class="p-4">الحالة</th>
                            <th class="p-4">آخر تحديث</th>
                            <th class="p-4 text-left">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @foreach ($articles as $art)
                            <tr class="hover:bg-slate-800/40 transition">
                                <td class="p-4">
                                    <div class="font-bold text-white text-sm mb-0.5">{{ $art->title }}</div>
                                    <span class="text-[11px] text-slate-500 font-mono">{{ $art->slug }}</span>
                                </td>
                                <td class="p-4">
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-800 text-slate-300 text-[11px] font-semibold">
                                        🌐 {{ $art->project?->name ?? 'عام' }}
                                    </span>
                                </td>
                                <td class="p-4">
                                    <div class="flex items-center gap-2">
                                        <div class="w-10 h-10 rounded-xl flex items-center justify-center font-black text-sm {{ $art->seo_score >= 80 ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : ($art->seo_score >= 50 ? 'bg-amber-500/20 text-amber-400 border border-amber-500/30' : 'bg-rose-500/20 text-rose-400 border border-rose-500/30') }}">
                                            {{ $art->seo_score }}
                                        </div>
                                        <span class="text-[10px] text-slate-500">/ 100</span>
                                    </div>
                                </td>
                                <td class="p-4">
                                    @if ($art->status === 'published')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 text-[11px] font-bold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                            <span>منشور</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-800 text-slate-400 text-[11px] font-semibold">
                                            <span>مسودة</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="p-4 text-[11px] text-slate-400">
                                    {{ $art->updated_at->diffForHumans() }}
                                </td>
                                <td class="p-4 text-left">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('articles.edit', $art->id) }}"
                                            class="bg-indigo-600/20 hover:bg-indigo-600 hover:text-white text-indigo-300 px-3 py-1.5 rounded-xl border border-indigo-500/30 transition text-xs font-bold">
                                            ✏️ فتح المحرر
                                        </a>
                                        <button wire:click="deleteArticle({{ $art->id }})" wire:confirm="هل أنت متأكد من حذف هذا المقال نهائياً؟"
                                            class="bg-slate-800 hover:bg-rose-500/20 text-slate-500 hover:text-rose-400 p-1.5 rounded-xl border border-slate-700/60 transition text-xs" title="حذف">
                                            🗑️
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-slate-800">
                {{ $articles->links() }}
            </div>
        </div>
    @endif

    <!-- Project Selector Modal for New Article -->
    @if ($showNewArticleModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-md">
            <div class="w-full max-w-md bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl relative text-right">
                <button wire:click="$set('showNewArticleModal', false)" class="absolute top-6 left-6 text-slate-400 hover:text-white text-sm">✕</button>

                <h3 class="text-lg font-bold text-white mb-2">اختر الموقع / المشروع المستهدف</h3>
                <p class="text-xs text-slate-400 mb-4">حدد الموقع الذي ترغب في تحليل منافسيه ونشر المقال عليه:</p>

                <div class="space-y-2 mb-6">
                    @foreach ($projects as $proj)
                        <label class="p-3.5 rounded-2xl border cursor-pointer flex items-center justify-between transition {{ $selectedProjectId === $proj->id ? 'bg-indigo-600/20 border-indigo-500 text-white' : 'bg-slate-950 border-slate-800 text-slate-400' }}">
                            <div class="flex items-center gap-3">
                                <input type="radio" wire:model.live="selectedProjectId" value="{{ $proj->id }}" class="hidden">
                                <div>
                                    <span class="text-xs font-bold block text-white">{{ $proj->name }}</span>
                                    <span class="text-[11px] text-slate-500 font-mono">{{ $proj->domain }}</span>
                                </div>
                            </div>
                            <span class="text-xs text-indigo-400 font-bold">اختيار ✓</span>
                        </label>
                    @endforeach
                </div>

                <button wire:click="proceedToEditor"
                    class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-3 rounded-xl shadow-lg transition text-xs">
                    المتابعة للمحرر الذكي 🚀
                </button>
            </div>
        </div>
    @endif
</div>
