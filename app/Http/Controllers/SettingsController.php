<?php

namespace App\Http\Controllers;

use App\Support\AppUpdater;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function __invoke(): Response
    {
        $updater = app(AppUpdater::class);

        return Inertia::render('Settings/Index', [
            'update' => $updater->status(),
            'checkInterval' => (string) config('uptime.updates.check_interval'),
            'repository' => (string) config('uptime.updates.repository'),
        ]);
    }
}
