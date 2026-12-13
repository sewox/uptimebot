<?php

use App\Http\Controllers\AgentApiController;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\ApiTokenController;
use App\Http\Middleware\AgentAuthenticate;
use App\Http\Middleware\AuthenticateApiToken;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::middleware(AuthenticateApiToken::class.':read')->group(function (): void {
        Route::get('/monitors', [ApiController::class, 'monitors'])->name('api.monitors.index');
        Route::get('/monitors/export', [ApiController::class, 'exportMonitors'])->name('api.monitors.export');
        Route::get('/monitors/{monitor}', [ApiController::class, 'monitor'])->name('api.monitors.show');
        Route::get('/incidents', [ApiController::class, 'incidents'])->name('api.incidents.index');
        Route::get('/projects', [ApiController::class, 'projects'])->name('api.projects.index');
    });

    Route::middleware(AuthenticateApiToken::class.':write')->group(function (): void {
        Route::post('/monitors', [ApiController::class, 'storeMonitor'])->name('api.monitors.store');
        Route::post('/monitors/import', [ApiController::class, 'importMonitors'])->name('api.monitors.import');
        Route::match(['PUT', 'PATCH'], '/monitors/{monitor}', [ApiController::class, 'updateMonitor'])->name('api.monitors.update');
        Route::delete('/monitors/{monitor}', [ApiController::class, 'destroyMonitor'])->name('api.monitors.destroy');
        Route::post('/monitors/{monitor}/check', [ApiController::class, 'checkMonitor'])->name('api.monitors.check');
        Route::post('/projects', [ApiController::class, 'storeProject'])->name('api.projects.store');
    });

    Route::middleware([AgentAuthenticate::class, 'throttle:120,1'])->group(function (): void {
        Route::get('/agent/checks', [AgentApiController::class, 'checks'])->name('api.agent.checks');
        Route::post('/agent/results', [AgentApiController::class, 'results'])->name('api.agent.results');
    });

    Route::middleware(AuthenticateApiToken::class)->group(function (): void {
        Route::post('/tokens', [ApiTokenController::class, 'store'])->name('api.tokens.store');
        Route::get('/tokens', [ApiTokenController::class, 'index'])->name('api.tokens.index');
        Route::delete('/tokens/{token}', [ApiTokenController::class, 'destroy'])->name('api.tokens.destroy');
    });
});
