<?php

use App\Http\Controllers\ApiController;
use App\Http\Controllers\ApiTokenController;
use App\Http\Middleware\AuthenticateApiToken;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware([
    AuthenticateApiToken::class,
])->group(function (): void {
    Route::get('/monitors', [ApiController::class, 'monitors'])->name('api.monitors.index');
    Route::get('/monitors/{monitor}', [ApiController::class, 'monitor'])->name('api.monitors.show');
    Route::get('/incidents', [ApiController::class, 'incidents'])->name('api.incidents.index');

    Route::post('/tokens', [ApiTokenController::class, 'store'])->name('api.tokens.store');
    Route::get('/tokens', [ApiTokenController::class, 'index'])->name('api.tokens.index');
    Route::delete('/tokens/{token}', [ApiTokenController::class, 'destroy'])->name('api.tokens.destroy');
});
