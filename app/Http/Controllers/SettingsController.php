<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\ApiToken;
use App\Models\AuditLog;
use App\Support\AppUpdater;
use App\Support\BackupService;
use App\Support\SystemHealth;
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
            'backups' => app(BackupService::class)->list(),
            'agents' => Agent::query()
                ->withCount('checks')
                ->latest()
                ->get()
                ->map(fn (Agent $agent): array => [
                    'id' => $agent->id,
                    'name' => $agent->name,
                    'regions' => $agent->regions ?? [],
                    'last_seen_at' => $agent->last_seen_at?->toIso8601String(),
                    'checks_count' => $agent->checks_count,
                ])
                ->values(),
            'health' => SystemHealth::snapshot(),
            'auditLogs' => AuditLog::query()
                ->with('user')
                ->latest()
                ->limit(30)
                ->get()
                ->map(fn (AuditLog $log): array => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'description' => $log->description,
                    'user_name' => $log->user?->name,
                    'ip_address' => $log->ip_address,
                    'created_at' => $log->created_at?->toIso8601String(),
                ])
                ->values(),
            'update' => $updater->status(),
            'checkInterval' => (string) config('uptime.updates.check_interval'),
            'repository' => (string) config('uptime.updates.repository'),
        ]);
    }
}
