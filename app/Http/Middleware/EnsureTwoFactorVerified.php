<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorVerified
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $routeName = $request->route()?->getName();

        if ($user !== null
            && $user->hasEnabledTwoFactor()
            && $request->session()->get('two_factor_verified_at') === null
            && ! in_array($routeName, ['two-factor.challenge', 'two-factor.verify', 'logout'], true)) {
            return redirect()->route('two-factor.challenge');
        }

        return $next($request);
    }
}
