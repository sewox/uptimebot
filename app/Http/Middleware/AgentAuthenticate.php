<?php

namespace App\Http\Middleware;

use App\Models\Agent;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AgentAuthenticate
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->header('X-Agent-Token');

        if ($token === null || $token === '') {
            $authorization = $request->header('Authorization');

            if ($authorization !== null && str_starts_with($authorization, 'Bearer ')) {
                $token = substr($authorization, 7);
            }
        }

        $agent = $token
            ? Agent::query()->where('token_hash', hash('sha256', (string) $token))->first()
            : null;

        if ($agent === null || ! $agent->is_active) {
            return response()->json(['message' => 'Invalid agent token.'], 401);
        }

        $agent->markSeen($request);
        $request->attributes->set('agent', $agent);

        return $next($request);
    }
}
