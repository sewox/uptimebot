<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): mixed
    {
        $token = $request->header('X-API-TOKEN');

        if ($token === null) {
            $authorization = $request->header('Authorization');

            if ($authorization !== null && str_starts_with($authorization, 'Bearer ')) {
                $token = substr($authorization, 7);
            }
        }

        if ($token === null || $token === '') {
            return response()->json(['message' => 'Unauthenticated.'], 401, ['WWW-Authenticate' => 'Bearer']);
        }

        $apiToken = ApiToken::query()
            ->where('token_hash', hash('sha256', (string) $token))
            ->first();

        if ($apiToken === null || $apiToken->isExpired()) {
            return response()->json(['message' => 'Invalid API token.'], 401);

        }

        $apiToken->forceFill([
            'last_used_at' => now(),
        ])->save();

        Auth::guard()->setUser($apiToken->user);

        return $next($request);
    }
}
