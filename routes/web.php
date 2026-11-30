<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

Route::get('/', function () {
    return view('welcome');
});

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

