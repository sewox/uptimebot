<?php

namespace App\Http\Middleware;

use App\Http\Controllers\PublicStatusPageController;
use App\Models\StatusPage;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ResolveCustomDomain
{
    /**
     * Serve a verified published status page at the root of its custom
     * domain. All other paths (assets, /status/... links, auth) keep
     * routing normally on that host.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): mixed
    {
        if (! in_array(strtoupper($request->method()), ['GET', 'HEAD'], true)
            || $request->path() !== '/') {
            return $next($request);
        }

        $host = strtolower(rtrim($request->getHost(), '.'));
        $appHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        if ($host === '' || $host === $appHost
            || in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.local')) {
            return $next($request);
        }

        $slug = Cache::remember(
            'custom-domain:'.$host,
            60,
            fn (): ?string => StatusPage::query()
                ->where('custom_domain', $host)
                ->whereNotNull('custom_domain_verified_at')
                ->where('is_published', true)
                ->value('slug'),
        );

        if (! $slug) {
            return $next($request);
        }

        return app(PublicStatusPageController::class)($slug);
    }
}
