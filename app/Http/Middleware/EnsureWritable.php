<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWritable
{
    /**
     * Read-only (viewer) users may browse and manage their own profile,
     * locale and preferences, but cannot mutate application data.
     *
     * @var array<int, string>
     */
    private const ALLOWED_MUTATIONS = [
        'locale.update',
        'preferences.update',
        'profile.update',
        'profile.destroy',
        'password.update',
        'profile.two-factor.store',
        'profile.two-factor.confirm',
        'profile.two-factor.disable',
        'profile.push.store',
        'profile.push.destroy',
    ];

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->isViewer()
            && ! in_array(strtoupper($request->method()), ['GET', 'HEAD', 'OPTIONS'], true)
            && ! in_array($request->route()?->getName(), self::ALLOWED_MUTATIONS, true)) {
            abort(403, __('İzleyici kullanıcılar değişiklik yapamaz.'));
        }

        return $next($request);
    }
}
