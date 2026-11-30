<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Billing\PaymentWebhookController;
use App\Livewire\Admin\GatewaysManager;
use App\Livewire\Articles\ArticleEditor;
use App\Livewire\Articles\ArticlesManager;
use App\Livewire\Billing\PricingPlans;
use App\Livewire\Geo\GeoDashboard;
use App\Livewire\Projects\ProjectsManager;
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

// Health check endpoint for host verification & uptime monitoring
Route::get('/health', function () {
    $dbOk = false;
    $dbError = null;

    try {
        DB::connection()->getPdo();
        $dbOk = true;
    } catch (Throwable $e) {
        $dbError = $e->getMessage();
    }

    $cacheOk = false;
    try {
        Cache::put('health_check', true, 10);
        $cacheOk = Cache::get('health_check') === true;
    } catch (Throwable $e) {
        // Cache error
    }

    $status = $dbOk && $cacheOk ? 'healthy' : 'degraded';

    return response()->json([
        'app' => 'Eyes',
        'status' => $status,
        'database' => $dbOk ? 'connected' : 'error: '.$dbError,
        'cache' => $cacheOk ? 'working' : 'error',
        'php' => PHP_VERSION,
        'laravel' => app()->version(),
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
| Admin Protected Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/gateways', GatewaysManager::class)->name('gateways');
});
