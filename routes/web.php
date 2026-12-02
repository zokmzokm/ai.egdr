<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Billing\PaymentWebhookController;
use App\Livewire\Admin\AdminDashboard;
use App\Livewire\Admin\GatewaysManager;
use App\Livewire\Admin\OwnerTestingLab;
use App\Livewire\Articles\ArticleEditor;
use App\Livewire\Articles\ArticlesManager;
use App\Livewire\Billing\PricingPlans;
use App\Livewire\Geo\GeoDashboard;
use App\Livewire\Projects\AutopilotCenter;
use App\Livewire\Projects\ProjectsManager;
use App\Livewire\Projects\RankTrackerDashboard;
use App\Livewire\Projects\SeoIntelligenceDashboard;
use App\Livewire\Public\PublicAnalyticsDashboard;
use App\Models\Project;
use App\Services\Seo\LlmsTxtGeneratorService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
})->name('home');

// Public Pricing page for visitors and subscribers
Route::get('/pricing', PricingPlans::class)->name('pricing');

// Public Pre-Subscription Analytics & Transactions Dashboard
Route::get('/analytics', PublicAnalyticsDashboard::class)->name('public.analytics');

// Health check endpoint for host verification & uptime monitoring (no internal versions or raw errors leaked)
Route::get('/health', function () {
    $dbOk = false;

    try {
        DB::connection()->getPdo();
        $dbOk = true;
    } catch (Throwable $e) {
        $dbOk = false;
    }

    $cacheOk = false;
    try {
        Cache::put('health_check', true, 10);
        $cacheOk = Cache::get('health_check') === true;
    } catch (Throwable $e) {
        $cacheOk = false;
    }

    $status = $dbOk && $cacheOk ? 'healthy' : 'degraded';

    return response()->json([
        'app' => 'Eyes',
        'status' => $status,
        'database' => $dbOk ? 'connected' : 'error',
        'cache' => $cacheOk ? 'working' : 'error',
        'timestamp' => now()->toIso8601String(),
    ], $status === 'healthy' ? 200 : 503);
});

/*
|--------------------------------------------------------------------------
| Payment Webhooks & Public Billing Callbacks
|--------------------------------------------------------------------------
*/

Route::post('/webhooks/fawaterak', [PaymentWebhookController::class, 'handleFawaterak'])->name('webhooks.fawaterak');
Route::post('/webhooks/paymob', [PaymentWebhookController::class, 'handlePaymob'])->name('webhooks.paymob');
Route::get('/billing/fawaterak/callback', [PaymentWebhookController::class, 'fawaterakCallback'])->name('billing.fawaterak.callback');
Route::match(['get', 'post'], '/billing/mock-fawaterak', [PaymentWebhookController::class, 'mockCheckout'])->name('billing.mock-fawaterak');

/*
|--------------------------------------------------------------------------
| Guest Authentication Routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

/*
|--------------------------------------------------------------------------
| Authenticated User Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', ProjectsManager::class)->name('dashboard');
    Route::get('/projects/create', ProjectsManager::class)->name('projects.create');

    // Articles Central Route
    Route::get('/articles', ArticlesManager::class)->name('articles.index');

    // Article Editor Routes
    Route::get('/projects/{project}/articles/create', ArticleEditor::class)->name('articles.create');
    Route::get('/articles/{article}/edit', ArticleEditor::class)->name('articles.edit');

    // GEO Monitoring & Closed Loop Routes
    Route::get('/projects/{project}/geo', GeoDashboard::class)->name('projects.geo');

    // Rank Tracker Route
    Route::get('/projects/{project}/ranks', RankTrackerDashboard::class)->name('projects.ranks');

    // SEO Intelligence Suite Route
    Route::get('/projects/{project}/seo', SeoIntelligenceDashboard::class)->name('projects.seo');

    // Eyes Autopilot Route
    Route::get('/projects/{project}/autopilot', AutopilotCenter::class)->name('projects.autopilot');

    // Reports & Export Routes (M12)
    Route::get('/projects/{project}/reports/csv', function (Project $project) {
        abort_unless($project->user_id === auth()->id() || auth()->user()->isOwnerUnlimited(), 403);
        $csv = (new \App\Services\Reports\ReportCenterService)->exportCsv($project);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="eyes-report-'.$project->id.'.csv"',
        ]);
    })->name('projects.reports.csv');

    Route::get('/projects/{project}/reports/html', function (Project $project) {
        abort_unless($project->user_id === auth()->id() || auth()->user()->isOwnerUnlimited(), 403);
        $html = (new \App\Services\Reports\ReportCenterService)->exportPrintableHtml($project);

        return response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
    })->name('projects.reports.html');

    // llms.txt & llms-full.txt Generator Route
    Route::get('/projects/{project}/llms.txt', function (Project $project) {
        if ($project->user_id !== auth()->id() && ! auth()->user()->is_admin) {
            abort(403);
        }
        $full = request()->boolean('full');
        $content = LlmsTxtGeneratorService::generate($project, $full);

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Disposition' => 'inline; filename="llms.txt"',
        ]);
    })->name('projects.llmstxt');
});

/*
|--------------------------------------------------------------------------
| Admin Protected Routes & Role Switcher
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {
    // 1-Click Switch from Super Admin to Client Demo Experience
    Route::post('/admin/switch-to-client', function () {
        if (! auth()->user()?->is_admin && ! session()->has('impersonating_admin_id')) {
            abort(403);
        }

        $adminId = session('impersonating_admin_id') ?: auth()->id();
        $client = \App\Models\User::where('email', 'client@ai.egdr.net')->first();
        if ($client) {
            session()->put('impersonating_admin_id', $adminId);
            auth()->login($client);
            return redirect()->route('dashboard')->with('status', 'تم التبديل إلى حساب العميل التجريبي بنجاح! يمكنك الآن تجربة المنصة كعميل.');
        }

        return back()->with('error', 'حساب العميل التجريبي غير متوفر.');
    })->name('admin.switch-to-client');

    // 1-Click Switch back to Super Admin
    Route::post('/admin/switch-back', function () {
        $adminId = session()->pull('impersonating_admin_id');
        if ($adminId) {
            $admin = \App\Models\User::find($adminId);
            if ($admin && $admin->is_admin) {
                auth()->login($admin);
                return redirect()->route('admin.gateways')->with('status', 'تمت العودة لحساب السوبر أدمن بنجاح!');
            }
        }

        return redirect()->route('dashboard');
    })->name('admin.switch-back');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', AdminDashboard::class)->name('dashboard');
    Route::get('/gateways', GatewaysManager::class)->name('gateways');
    Route::get('/testing-lab', OwnerTestingLab::class)->name('testing-lab');
    Route::post('/mode/exit-simulation', function () {
        app(\App\Services\Access\EntitlementService::class)->exitSimulation(auth()->user());

        return back()->with('status', 'تمت العودة إلى وضع المالك غير المحدود بنجاح!');
    })->name('mode.exit-simulation');
});
