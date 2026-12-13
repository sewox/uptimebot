<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use App\Support\AppUpdater;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $updater = app(AppUpdater::class);

        return Inertia::render('Settings/Index', [
            'apiTokens' => $request->user()->apiTokens()
                ->latest()
                ->get()
                ->map(fn (ApiToken $token): array => [
                    'id' => $token->id,
                    'name' => $token->name,
                    'scopes' => $token->scopes ?? ['read'],
                    'expires_at' => $token->expires_at?->toIso8601String(),
                    'last_used_at' => $token->last_used_at?->toIso8601String(),
                    'created_at' => $token->created_at?->toIso8601String(),
                ])
                ->values(),
            'update' => $updater->status(),
            'checkInterval' => (string) config('uptime.updates.check_interval'),
            'repository' => (string) config('uptime.updates.repository'),
        ]);
    }
}
