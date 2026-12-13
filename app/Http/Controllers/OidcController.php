<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AuditLogger;
use App\Support\OidcClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class OidcController extends Controller
{
    public function redirect(Request $request, OidcClient $oidc): RedirectResponse
    {
        abort_unless($oidc->isConfigured(), 404);

        $state = Str::random(40);
        $nonce = Str::random(32);

        $request->session()->put('oidc_state', $state);
        $request->session()->put('oidc_nonce', $nonce);

        return redirect()->away($oidc->authorizationUrl($state, $nonce, $this->redirectUri()));
    }

    public function callback(Request $request, OidcClient $oidc): RedirectResponse
    {
        try {
            if (! $oidc->isConfigured()) {
                abort(404);
            }

            $expectedState = $request->session()->pull('oidc_state');
            $nonce = $request->session()->pull('oidc_nonce');
            $state = (string) $request->query('state', '');
            $code = (string) $request->query('code', '');

            if ($code === '' || ! $expectedState || ! hash_equals((string) $expectedState, $state)) {
                throw new RuntimeException('OIDC state mismatch.');
            }

            $tokens = $oidc->exchangeCode($code, $this->redirectUri());
            $claims = $oidc->verifyIdToken((string) ($tokens['id_token'] ?? ''), $nonce);

            $user = $this->resolveUser($claims);

            Auth::login($user);
            $request->session()->regenerate();

            AuditLogger::record('auth.login', $user, 'oidc');

            if ($user->hasEnabledTwoFactor()) {
                return redirect()->route('two-factor.challenge');
            }

            return redirect()->intended(route('dashboard', absolute: false));
        } catch (Throwable) {
            return redirect()->route('login')
                ->with('error', __('OIDC girişi başarısız oldu.'));
        }
    }

    private function redirectUri(): string
    {
        $configured = config('services.oidc.redirect_uri');

        return filled($configured) ? (string) $configured : route('oidc.callback');
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function resolveUser(array $claims): User
    {
        $subject = rtrim((string) ($claims['iss'] ?? ''), '/').'|'.(string) ($claims['sub'] ?? '');
        $email = isset($claims['email']) ? strtolower(trim((string) $claims['email'])) : null;
        $emailVerified = (bool) ($claims['email_verified'] ?? false);

        $user = User::query()->where('oidc_subject', $subject)->first();

        if ($user === null && $email !== null && $emailVerified) {
            $user = User::query()->where('email', $email)->first();

            if ($user !== null) {
                $user->forceFill(['oidc_subject' => $subject])->save();
            }
        }

        if ($user !== null) {
            return $user;
        }

        if ($email === null || $email === '') {
            throw new RuntimeException('OIDC claims missing email.');
        }

        $user = User::create([
            'name' => (string) ($claims['name'] ?? strtok($email, '@')),
            'email' => $email,
            'password' => Str::random(40),
            'oidc_subject' => $subject,
        ]);

        if ($emailVerified) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $user;
    }
}
