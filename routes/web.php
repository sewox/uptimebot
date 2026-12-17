<?php

use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\ContainersController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HeartbeatController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\IncidentUpdateController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MaintenanceWindowController;
use App\Http\Controllers\MonitorController;
use App\Http\Controllers\NotificationChannelController;
use App\Http\Controllers\OidcController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilePushSubscriptionController;
use App\Http\Controllers\ProfileTwoFactorController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PublicStatusPageController;
use App\Http\Controllers\SavedMonitorViewController;
use App\Http\Controllers\SettingsAgentController;
use App\Http\Controllers\SettingsApiTokenController;
use App\Http\Controllers\SettingsBackupController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StatusBadgeController;
use App\Http\Controllers\StatusPageController;
use App\Http\Controllers\StatusPageSubscriptionController;
use App\Http\Controllers\StatusPageUnlockController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TwoFactorChallengeController;
use App\Http\Controllers\UpdateController;
use App\Http\Controllers\UserPreferenceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::get('/status/{slug}', PublicStatusPageController::class)->name('status.show');
Route::get('/status/{slug}/unlock', [StatusPageUnlockController::class, 'show'])->name('status.unlock');
Route::post('/status/{slug}/unlock', [StatusPageUnlockController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('status.unlock.store');
Route::get('/status/{slug}/badge', StatusBadgeController::class)->name('status.badge');
Route::get('/status/{slug}/badge/{monitor}', [StatusBadgeController::class, 'monitor'])->name('status.badge.monitor');
Route::post('/status/{slug}/subscribe', [StatusPageSubscriptionController::class, 'subscribe'])
    ->middleware('throttle:10,1')
    ->name('status.subscribe');
Route::get('/status/subscribe/verify/{token}', [StatusPageSubscriptionController::class, 'verify'])
    ->name('status.subscribe.verify');
Route::get('/status/subscribe/unsubscribe/{token}', [StatusPageSubscriptionController::class, 'unsubscribe'])
    ->name('status.subscribe.unsubscribe');
Route::get('/ping/{token}', HeartbeatController::class)->name('heartbeat.ping');

Route::get('/auth/oidc', [OidcController::class, 'redirect'])->name('oidc.redirect');
Route::get('/auth/oidc/callback', [OidcController::class, 'callback'])->name('oidc.callback');

Route::post('/locale', [LocaleController::class, 'update'])
    ->middleware('throttle:30,1')
    ->name('locale.update');

Route::middleware('auth')->group(function (): void {
    Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'show'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('two-factor.verify');
});

Route::middleware(['auth', 'two-factor', 'writable'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/containers', [ContainersController::class, 'index'])->name('containers.index');

    Route::resource('projects', ProjectController::class);
    Route::post('monitors/bulk', [MonitorController::class, 'bulk'])->name('monitors.bulk');
    Route::post('monitors/saved-views', [SavedMonitorViewController::class, 'store'])->name('monitors.saved-views.store');
    Route::delete('monitors/saved-views/{savedView}', [SavedMonitorViewController::class, 'destroy'])->name('monitors.saved-views.destroy');
    Route::post('preferences', UserPreferenceController::class)->name('preferences.update');
    Route::resource('monitors', MonitorController::class);
    Route::resource('maintenance-windows', MaintenanceWindowController::class)
        ->except(['show'])
        ->parameters(['maintenance-windows' => 'maintenanceWindow']);

    Route::post('monitors/{monitor}/toggle', [MonitorController::class, 'toggle'])->name('monitors.toggle');
    Route::post('monitors/{monitor}/check', [MonitorController::class, 'checkNow'])->name('monitors.check');
    Route::post('monitors/{monitor}/clone', [MonitorController::class, 'clone'])->name('monitors.clone');

    Route::get('incidents', [IncidentController::class, 'index'])->name('incidents.index');
    Route::get('incidents/{incident}', [IncidentController::class, 'show'])->name('incidents.show');
    Route::post('incidents/{incident}/updates', [IncidentUpdateController::class, 'store'])
        ->name('incidents.updates.store');
    Route::post('incidents/{incident}/acknowledge', [IncidentController::class, 'acknowledge'])->name('incidents.acknowledge');
    Route::post('incidents/{incident}/assign', [IncidentController::class, 'assign'])->name('incidents.assign');

    Route::get('notifications', [NotificationChannelController::class, 'index'])->name('notifications.index');
    Route::get('notifications/create', [NotificationChannelController::class, 'create'])->name('notifications.create');
    Route::post('notifications', [NotificationChannelController::class, 'store'])->name('notifications.store');
    Route::get('notifications/{channel}/edit', [NotificationChannelController::class, 'edit'])->name('notifications.edit');
    Route::put('notifications/{channel}', [NotificationChannelController::class, 'update'])->name('notifications.update');
    Route::delete('notifications/{channel}', [NotificationChannelController::class, 'destroy'])->name('notifications.destroy');
    Route::post('notifications/{channel}/test', [NotificationChannelController::class, 'test'])->name('notifications.test');

    Route::post('status-pages/{statusPage}/verify-domain', [StatusPageController::class, 'verifyDomain'])->name('status-pages.verify-domain');
    Route::resource('status-pages', StatusPageController::class)->except(['show']);

    Route::get('/communication', CommunicationController::class)->name('communication.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/two-factor', [ProfileTwoFactorController::class, 'store'])->name('profile.two-factor.store');
    Route::post('/profile/two-factor/confirm', [ProfileTwoFactorController::class, 'confirm'])->name('profile.two-factor.confirm');
    Route::post('/profile/two-factor/disable', [ProfileTwoFactorController::class, 'disable'])->name('profile.two-factor.disable');
    Route::post('/profile/push-subscriptions', [ProfilePushSubscriptionController::class, 'store'])->name('profile.push.store');
    Route::delete('/profile/push-subscriptions', [ProfilePushSubscriptionController::class, 'destroy'])->name('profile.push.destroy');

    Route::middleware('admin')->group(function (): void {
        Route::get('team', [TeamController::class, 'index'])->name('team.index');
        Route::post('team', [TeamController::class, 'store'])->name('team.store');
        Route::patch('team/{user}', [TeamController::class, 'update'])->name('team.update');
        Route::delete('team/{user}', [TeamController::class, 'destroy'])->name('team.destroy');

        Route::get('settings', SettingsController::class)->name('settings.index');
        Route::post('settings/api-tokens', [SettingsApiTokenController::class, 'store'])->name('settings.api-tokens.store');
        Route::delete('settings/api-tokens/{token}', [SettingsApiTokenController::class, 'destroy'])->name('settings.api-tokens.destroy');
        Route::post('settings/backups', [SettingsBackupController::class, 'store'])->name('settings.backups.store');
        Route::post('settings/agents', [SettingsAgentController::class, 'store'])->name('settings.agents.store');
        Route::delete('settings/agents/{agent}', [SettingsAgentController::class, 'destroy'])->name('settings.agents.destroy');
        Route::get('settings/backups/{backup}/download', [SettingsBackupController::class, 'download'])->name('settings.backups.download');
        Route::delete('settings/backups/{backup}', [SettingsBackupController::class, 'destroy'])->name('settings.backups.destroy');
        Route::post('updates/check', [UpdateController::class, 'check'])->name('updates.check');
        Route::post('updates/apply', [UpdateController::class, 'apply'])->name('updates.apply');
    });
});

require __DIR__.'/auth.php';
