<?php

namespace App\Http\Middleware;

use App\Models\AppVersion;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'appName' => config('app.name', 'UptimeBot'),
            'appVersion' => (string) (AppVersion::current()?->version ?? config('app.version')),
            'preferences' => $request->user()?->preferences ?? [],
            'apiTokenPlain' => $request->session()->pull('api_token_plain'),
            'twoFactorSecret' => $request->session()->pull('two_factor_secret'),
            'twoFactorRecoveryCodes' => $request->session()->pull('two_factor_recovery_codes'),
            'agentTokenPlain' => $request->session()->pull('agent_token_plain'),
            'locale' => app()->getLocale(),
            'availableLocales' => array_values(config('app.available_locales', ['en', 'tr'])),
        ];
    }
}
