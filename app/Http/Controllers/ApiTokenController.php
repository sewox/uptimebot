<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ApiTokenController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tokens = ApiToken::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'data' => $tokens->map(function (ApiToken $token): array {
                return [
                    'id' => $token->id,
                    'name' => $token->name,
                    'scopes' => $token->scopes ?? ['read'],
                    'expires_at' => $token->expires_at?->toIso8601String(),
                    'last_used_at' => $token->last_used_at?->toIso8601String(),
                    'created_at' => $token->created_at?->toIso8601String(),
                ];
            })->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'scopes' => ['nullable', 'array', 'max:2'],
            'scopes.*' => ['string', Rule::in(['read', 'write'])],
            'expires_at' => ['nullable', 'date'],
        ]);

        $token = Str::random(48);

        $apiToken = ApiToken::query()->create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'token_hash' => hash('sha256', $token),
            'scopes' => $validated['scopes'] ?? ['read'],
            'expires_at' => isset($validated['expires_at'])
                ? Carbon::parse($validated['expires_at'])
                : null,
        ]);

        AuditLogger::record('api_token.created', $apiToken, $apiToken->name);

        return response()->json([
            'token' => $token,
            'id' => $apiToken->id,
            'name' => $apiToken->name,
            'scopes' => $apiToken->scopes,
        ], 201);
    }

    public function destroy(Request $request, int $token): JsonResponse
    {
        $apiToken = ApiToken::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($token);

        AuditLogger::record('api_token.deleted', $apiToken, $apiToken->name);

        $apiToken->delete();

        return response()->json(['message' => 'Token deleted.']);
    }
}
