<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SettingsApiTokenController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'allow_write' => ['nullable', 'boolean'],
            'expires_in_days' => ['nullable', 'integer', Rule::in([0, 30, 90, 365])],
        ]);

        $token = Str::random(48);
        $scopes = ['read'];

        if ($request->boolean('allow_write')) {
            $scopes[] = 'write';
        }

        $expiresInDays = (int) ($validated['expires_in_days'] ?? 0);

        ApiToken::query()->create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'token_hash' => hash('sha256', $token),
            'scopes' => $scopes,
            'expires_at' => $expiresInDays > 0 ? Carbon::now()->addDays($expiresInDays) : null,
        ]);

        AuditLogger::record('api_token.created', null, $validated['name']);

        return back()->with([
            'success' => __('API token oluşturuldu.'),
            'api_token_plain' => $token,
        ]);
    }

    public function destroy(Request $request, ApiToken $token): RedirectResponse
    {
        abort_unless($token->user_id === $request->user()->id, 404);

        AuditLogger::record('api_token.deleted', $token, $token->name);

        $token->delete();

        return back()->with('success', __('API token silindi.'));
    }
}
