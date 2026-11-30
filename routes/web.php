<?php

use App\Http\Controllers\Auth\AuthController;
use App\Livewire\Admin\GatewaysManager;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
})->name('home');

// Health check endpoint for host verification & uptime monitoring
Route::get('/health', function () {
    $dbOk = false;
    $dbError = null;

    try {
        DB::connection()->getPdo();
        $dbOk = true;
    } catch (\Throwable $e) {
        $dbError = $e->getMessage();
    }

    $cacheOk = false;
    try {
        Cache::put('health_check', true, 10);
        $cacheOk = Cache::get('health_check') === true;
    } catch (\Throwable $e) {
        // Cache error
    }

    $status = $dbOk && $cacheOk ? 'healthy' : 'degraded';

    return response()->json([
        'app' => 'Eyes',
        'status' => $status,
        'database' => $dbOk ? 'connected' : 'error: ' . $dbError,
        'cache' => $cacheOk ? 'working' : 'error',
        'php' => PHP_VERSION,
        'laravel' => app()->version(),
        'timestamp' => now()->toIso8601String(),
    ], $status === 'healthy' ? 200 : 503);
});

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
    Route::get('/dashboard', \App\Livewire\Projects\ProjectsManager::class)->name('dashboard');
    Route::get('/projects/create', \App\Livewire\Projects\ProjectsManager::class)->name('projects.create');

    // Article Editor Routes
    Route::get('/projects/{project}/articles/create', \App\Livewire\Articles\ArticleEditor::class)->name('articles.create');
    Route::get('/articles/{article}/edit', \App\Livewire\Articles\ArticleEditor::class)->name('articles.edit');

    // GEO Monitoring & Closed Loop Routes
    Route::get('/projects/{project}/geo', \App\Livewire\Geo\GeoDashboard::class)->name('projects.geo');
});

/*
|--------------------------------------------------------------------------
| Admin Protected Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/gateways', GatewaysManager::class)->name('gateways');
});
