<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SettingsAgentController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'regions' => ['nullable', 'string', 'max:255'],
        ]);

        $regions = collect(explode(',', (string) ($validated['regions'] ?? '')))
            ->map(fn (string $code): string => strtolower(trim($code)))
            ->filter(fn (string $code): bool => $code !== '')
            ->unique()
            ->values()
            ->all();

        $token = Str::random(48);

        $agent = Agent::query()->create([
            'name' => $validated['name'],
            'token_hash' => hash('sha256', $token),
            'regions' => $regions !== [] ? $regions : null,
            'is_active' => true,
        ]);

        AuditLogger::record('agent.created', $agent, $agent->name);

        return back()->with([
            'success' => __('Agent oluşturuldu.'),
            'agent_token_plain' => $token,
        ]);
    }

    public function destroy(Agent $agent): RedirectResponse
    {
        AuditLogger::record('agent.deleted', $agent, $agent->name);

        $agent->delete();

        return back()->with('success', __('Agent silindi.'));
    }
}
